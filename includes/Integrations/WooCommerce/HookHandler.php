<?php
/**
 * WC + WP hook callbacks for the namespaced Smaily\Connect\* code.
 *
 * @package Smaily\Connect\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace Smaily\Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\REST\RequestThrottle;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Settings\SetupState;
use Smaily\Connect\Smaily\AutomationMarker;
use Smaily\Connect\Smaily\CartFlusher;
use Smaily\Connect\Smaily\ContactAccount;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EmailParameters;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\RecEngine\Support\AttributionShape;
use Smaily\Connect\Support\ContactLanguageResolver;
use Smaily\Connect\Support\MarketingConsent;

/**
 * Hook callbacks that fan WordPress + WooCommerce events into the Smaily
 * event queue (PLUGIN.md §9). Three concerns lived here:
 *
 *   1. Translate WP/WC entities into Smaily event payloads
 *      (event_type + entity_id + key-value array).
 *   2. Skip duplicate fires within one request via a static $seen guard.
 *      profile_update in particular can be called repeatedly during a
 *      single Settings save as WordPress applies the form fields one by
 *      one.
 *   3. Persist the four rec-engine attribution cookies into order meta
 *      as soon as the order is created (PLUGIN.md §9 "Order-meta
 *      attribution"). The cookies aren't reachable from the
 *      woocommerce_order_status_completed hook later — that callback
 *      can fire days later when admin marks the order complete — so
 *      capturing them in woocommerce_checkout_order_processed is the
 *      only safe time. Rec-engine consumption of those values lands in
 *      Phase 3; saving them now means Phase 3 doesn't need to refactor
 *      the hook layer.
 *
 * Settings options gating the actual dispatch (defaults set conservatively
 * so a fresh install doesn't fire workflows until the Settings UI in
 * sub-PR 6 turns them on):
 *
 *   - the "Sync contacts to Smaily" switch — on by default (PLUGIN.md §5
 *     step 2), read through ContactSyncMode::sync_enabled()
 *   - smly_plus_welcome_enabled         — off (opt-in via Settings UI); the
 *     welcome follows the shopper's own opt-in in the store, whatever the
 *     contact sync setting (CON-478 for the forms, CON-510 for the ticks)
 *   - smly_plus_first_order_enabled     — off (opt-in via Settings UI)
 */
class HookHandler {

	public const EVENT_CONTACT_SYNC           = 'contact.sync';
	public const EVENT_AUTOMATION_WELCOME     = 'automation.welcome';
	public const EVENT_AUTOMATION_FIRST_ORDER = 'automation.first_order';

	/**
	 * Filter deciding whether a shopper's marketing opt-in in the store starts
	 * the welcome automation (PRO-4093). Consulted only for an opt-in that
	 * would start it — the welcome toggle on, whatever the contact sync
	 * setting (CON-478, CON-510). Receives
	 * ( bool $eligible = true, int $user_id (0 for a guest), string $source ),
	 * where $source is the storefront act: one of the SOURCE_* constants
	 * below. Return false to start no welcome for it.
	 */
	public const FILTER_WELCOME_ELIGIBLE = 'smaily_connect_welcome_eligible';

	/** The storefront acts a shopper opts in with (PRO-4093) — the filter's $source. */
	public const SOURCE_CHECKOUT       = 'checkout';
	public const SOURCE_BLOCK_CHECKOUT = 'block_checkout';
	public const SOURCE_REGISTRATION   = 'registration';
	public const SOURCE_MY_ACCOUNT     = 'my_account';
	public const SOURCE_NEWSLETTER     = 'newsletter_form';

	/**
	 * At most one welcome per address in this window from a newsletter form
	 * signup (CON-478) or a newsletter tick in the store (CON-510 audit),
	 * the two counted together.
	 */
	public const FORM_WELCOME_COOLDOWN = 86400;

	/** Transient prefix of that window; the rest of the key is wp_hash() of the address. */
	public const FORM_WELCOME_COOLDOWN_PREFIX = 'smly_form_welcome_';

	/**
	 * At most this many welcomes from newsletter form signups and newsletter
	 * ticks of one posting address (REMOTE_ADDR) in FORM_WELCOME_COOLDOWN
	 * carry the welcome's discount code; a later one goes without it (CON-478
	 * audit, Erkki's decision; ticks since the CON-510 audit).
	 */
	public const FORM_WELCOME_CODES_PER_ADDRESS = 3;

	/** Transient prefix of that count; the rest of the key is wp_hash() of the posting address. */
	public const FORM_WELCOME_CODES_PREFIX = 'smly_form_codes_';

	public const OPTION_WELCOME_ENABLED     = 'smly_plus_welcome_enabled';
	public const OPTION_FIRST_ORDER_ENABLED = 'smly_plus_first_order_enabled';

	/**
	 * Order meta recording that the buyer ticked the block-checkout newsletter
	 * box (PRO-3406). Hands the tick from the request hook to the processed
	 * hook — a new account's customer id only exists by then — and stays on
	 * the order as evidence of the consent.
	 */
	public const ORDER_META_NEWSLETTER_OPTIN = '_smaily_newsletter_optin';

	/**
	 * Order meta key => the engine-config key naming the cookie it is read from,
	 * plus the default cookie name the engine ships with.
	 *
	 * The META keys are our own order schema and are fixed. The COOKIE names are
	 * tenant configuration: every writer and reader of them — StorefrontBeacon,
	 * LandingCapture, IdentityHookHandler, BeaconEndpoint — resolves them from
	 * `RecEngineSettings::config()`, so a tenant with overridden names would
	 * otherwise have its cookies written under one name and looked up here under
	 * another, stamping no attribution onto any order at all (PRO-1902).
	 */
	private const ORDER_META_COOKIES = array(
		'_smaily_anon_session_id' => array( 'session_cookie_name', 'smaily_anon_sid' ),
		'_smaily_visitor_token'   => array( 'tracking_cookie_name', 'smaily_rec_uid' ),
		'_smaily_rec_id'          => array( 'rec_id_cookie_name', 'smaily_rec_id' ),
		'_smaily_rec_ctx'         => array( 'context_cookie_name', 'smaily_rec_ctx' ),
	);

	/**
	 * Longest value each attribution cookie can legitimately hold, from the
	 * shapes LandingCapture accepts: a UUID rec_id (Support\RecId), a `vt_`
	 * token of up to 64 characters in all (a store `vs_` token is shorter), a
	 * context slug of up to 64. The anonymous session id
	 * is a UUID in every producer we ship but is shape-checked nowhere, so it
	 * gets the same generous 64 bound rather than an exact one.
	 *
	 * A cookie over its cap cannot be a real signal, so it is dropped rather
	 * than truncated — a trimmed token would be a plausible-looking wrong value
	 * on the §5 orders wire. This is the backstop for a value planted by the
	 * pre-PRO-1896 permissive JS writer, which outlives the fixed bundle by the
	 * cookie's 30/365-day TTL.
	 */
	private const ORDER_META_MAX_LENGTH = array(
		'_smaily_anon_session_id' => 64,
		'_smaily_visitor_token'   => 64,
		'_smaily_rec_id'          => 36,
		'_smaily_rec_ctx'         => 64,
	);

	/** @var array<string, bool> per-request dedupe set keyed by "{event}:{entity_id}". */
	private static array $seen = array();

	/** @var bool Per-request guard so the closed-gate notice logs at most once. */
	private static bool $gate_logged = false;

	/** @var array<int, bool> users WooCommerce's customer eraser is erasing in this request (PRO-3995). */
	private static array $erasing = array();

	/** @var string|null the storefront act writing the consent record right now, else null (PRO-4093). */
	private static ?string $storefront_optin = null;

	/**
	 * @var array<int, string> user id => storefront act: an account's tick in a
	 * mode that keeps no consent record, waiting for the welcome (PRO-4093).
	 */
	private static array $optins_without_record = array();

	/** @var array<string, bool> addresses the welcome was enqueued for in this request (PRO-4093). */
	private static array $welcomed = array();

	private EventQueue $queue;

	private ?\Smaily\Connect\Smaily\SubscriberPayloadBuilder $builder = null;

	private ?ContactLanguageResolver $language_resolver = null;

	private ?ContactAudience $audience = null;

	private ?ContactSyncMode $mode = null;

	private ?RecEngineSettings $rec_settings = null;

	public function __construct( EventQueue $queue ) {
		$this->queue = $queue;
	}

	public function on_user_register( int $user_id ): void {
		if ( $this->gate_closed() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( $user === false ) {
			return;
		}

		if ( ContactSyncMode::sync_enabled() && $this->audience()->should_sync_user( $user ) ) {
			$this->maybe_enqueue(
				self::EVENT_CONTACT_SYNC,
				(string) $user_id,
				$this->build_contact_payload( $user )
			);
		}
	}

	public function on_profile_update( int $user_id ): void {
		// The profile save of a privacy erasure is not a change to send (PRO-3995).
		if ( isset( self::$erasing[ $user_id ] ) ) {
			return;
		}

		if ( $this->gate_closed() ) {
			return;
		}

		if ( ! ContactSyncMode::sync_enabled() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( $user === false ) {
			return;
		}

		if ( ! $this->audience()->should_sync_user( $user ) ) {
			return;
		}

		$this->maybe_enqueue(
			self::EVENT_CONTACT_SYNC,
			(string) $user_id,
			$this->build_contact_payload( $user )
		);
	}

	/**
	 * `woocommerce_privacy_erase_customer_personal_data_props` — WooCommerce's
	 * customer eraser applies it just before it blanks the customer's billing
	 * and shipping data and saves the profile. The save fires profile_update
	 * with the account's unchanged address; sent to Smaily, it would create a
	 * contact the merchant already deleted there again, as subscribed. Remember
	 * the user for this request so on_profile_update() skips it (PRO-3995).
	 *
	 * @param mixed $props The props to erase, returned unchanged.
	 * @param mixed $customer
	 *
	 * @return mixed
	 */
	public function on_customer_erasure( $props, $customer ) {
		if ( $customer instanceof \WC_Customer ) {
			self::$erasing[ (int) $customer->get_id() ] = true;
		}

		return $props;
	}

	/**
	 * Propagate a WP marketing opt-in / opt-out to Smaily (F3-48.6, consent mode
	 * only). Bound to `update_user_meta` (existing meta changes) — the action
	 * fires BEFORE the write, so get_user_meta still returns the OLD value.
	 *
	 * @param int|string $meta_id
	 * @param mixed      $meta_value
	 */
	public function on_user_newsletter_meta_update( $meta_id, int $object_id, string $meta_key, $meta_value ): void {
		if ( $meta_key !== ContactAudience::OPTIN_META ) {
			return;
		}
		$old = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $object_id, ContactAudience::OPTIN_META, true ) : 0;
		$this->handle_newsletter_change( $object_id, $old, (int) $meta_value );
	}

	/**
	 * Same as on_user_newsletter_meta_update but for the FIRST set of the meta
	 * (WordPress routes a never-seen key through `add_user_meta`, not update).
	 * No prior value → old = 0.
	 *
	 * @param mixed $meta_value
	 */
	public function on_user_newsletter_meta_add( int $object_id, string $meta_key, $meta_value ): void {
		if ( $meta_key !== ContactAudience::OPTIN_META ) {
			return;
		}
		$this->handle_newsletter_change( $object_id, 0, (int) $meta_value );
	}

	public function on_woocommerce_created_customer( int $customer_id ): void {
		// Contact sync is the same for any new account, so reuse that path —
		// user_register already fired inside wp_insert_user and maybe_enqueue
		// dedupes, so this doesn't double-enqueue.
		$this->on_user_register( $customer_id );

		// An account is not an opt-in, so creating one starts no welcome
		// (PRO-4093). A tick on the My Account registration form was recorded
		// by Profile_Settings on this same hook, at an earlier priority.
		$this->welcome_optins_without_record();
	}

	/**
	 * Start the welcome for a shopper's own marketing opt-in in the store
	 * (PRO-4093) — the checkout box, the My Account registration form or
	 * Account details. Never for an account alone, a staff edit in wp-admin,
	 * an import or a Smaily-side change: those reach Smaily as consent, but
	 * nobody asked for the welcome. This adds the welcome's own toggle and
	 * filter.
	 *
	 * @param bool $subscribe True when contact sync does not send this contact
	 *                        with the tick: the welcome subscribes it (CON-510).
	 */
	private function maybe_enqueue_welcome( \WP_User $user, string $source, bool $subscribe = false ): void {
		if ( ! $this->welcome_allowed( (int) $user->ID, $source ) ) {
			return;
		}

		$this->enqueue_tick_welcome( (string) $user->ID, $this->build_automation_payload( $user, 'welcome' ), $subscribe ? $user->ID . ':consent' : '' );
	}

	/**
	 * A signup through the store's newsletter form (CON-478) — the block, the
	 * shortcode, the classic widget or the Elementor widget, posted to
	 * SignupEndpoint. The form is new consent: the contact is subscribed in
	 * Smaily — again, after an unsubscribe — whatever the contact sync
	 * setting, as the forms did when they posted straight to Smaily. With
	 * the welcome on it starts the store's welcome after the subscribe,
	 * which carries the language first, so the workflow can branch on it
	 * with contact sync off; the welcome asks Smaily to force the opt-in, so
	 * it reaches a contact whose subscribe has not gone through yet. Not
	 * behind setup_completed for the subscribe: a store that never finished
	 * the wizard kept its forms working.
	 *
	 * @param string                $language Short language code, or '' to leave Smaily's as it is.
	 * @param array<string, string> $fields   The form's hidden fields.
	 *
	 * @return bool Whether the subscribe was queued.
	 */
	public function enqueue_form_signup( string $email, string $name, string $language, array $fields ): bool {
		unset( $fields['email'], $fields['language'], $fields['is_unsubscribed'] );
		if ( $name !== '' ) {
			$fields['name'] = $name;
		}

		$contact = array(
			'email'  => $email,
			'fields' => $fields,
		);
		if ( $language !== '' ) {
			$contact['language'] = $language;
		}

		// A keyed hash: the eraser clears contact_key but keeps the row's
		// name, so an unkeyed one could be matched against an erased address.
		$entity_id = 'form:' . substr( wp_hash( strtolower( trim( $email ) ) ), 0, 16 );
		$subscribe = self::with_account( $contact + array( 'is_unsubscribed' => 0 ), $language );
		if ( $this->queue->enqueue( self::EVENT_CONTACT_SYNC, $entity_id, $subscribe ) === null ) {
			return false;
		}
		// The form is the shopper's opt-in in the store (CON-520).
		OptOutMemory::forget( $email );

		// The subscribe above is never held; the welcome is, by the limits of
		// a welcome anyone can start.
		if ( $this->welcome_allowed( 0, self::SOURCE_NEWSLETTER ) ) {
			$welcome                 = $contact;
			$welcome['fields']       = array_merge( $fields, EmailParameters::automation( 'welcome' ) );
			$welcome['force_opt_in'] = true;
			$this->enqueue_limited_welcome( $entity_id, $welcome );
		}

		return true;
	}

	/**
	 * Queue a welcome anyone can start — a newsletter form signup (CON-478)
	 * or a newsletter tick in the store (CON-510): a public route, a guest
	 * checkout before payment and a registration are open to a script. So
	 * one address gets at most one such welcome in FORM_WELCOME_COOLDOWN,
	 * a form signup and a tick together — else someone with many addresses
	 * could make the store's Smaily account mail one person again and again.
	 * And one posting address (REMOTE_ADDR only; a missing or non-IP one
	 * shares one count) gets at most FORM_WELCOME_CODES_PER_ADDRESS welcome
	 * discount codes in that window; past that the welcome goes without one.
	 * Both keys are keyed hashes, never the address in clear; the finite
	 * TTLs keep the transients out of autoload.
	 *
	 * @param array<string, mixed> $welcome
	 */
	private function enqueue_limited_welcome( string $entity_id, array $welcome ): void {
		$cooldown = self::FORM_WELCOME_COOLDOWN_PREFIX . wp_hash( strtolower( trim( (string) $welcome['email'] ) ) );
		if ( get_transient( $cooldown ) !== false ) {
			return;
		}
		set_transient( $cooldown, 1, self::FORM_WELCOME_COOLDOWN );

		if ( RequestThrottle::exceeded( self::FORM_WELCOME_CODES_PREFIX . wp_hash( RequestThrottle::client_ip() ), self::FORM_WELCOME_CODES_PER_ADDRESS, self::FORM_WELCOME_COOLDOWN ) ) {
			$welcome[ AutomationDiscount::PAYLOAD_WITHHELD ] = true;
		}
		$this->enqueue_welcome( $entity_id, $welcome );
	}

	/** The guest twin of maybe_enqueue_welcome(): the order's billing contact. */
	private function maybe_enqueue_guest_welcome( \WC_Order $order, string $source, bool $subscribe = false ): void {
		if ( (string) $order->get_billing_email() === '' || ! $this->welcome_allowed( 0, $source ) ) {
			return;
		}

		$payload           = $this->build_guest_payload( $order );
		$payload['fields'] = array_merge(
			$payload['fields'],
			self::order_names( $order ),
			EmailParameters::automation( 'welcome' )
		);

		$this->enqueue_tick_welcome( 'order:' . $order->get_id(), $payload, $subscribe ? 'order:' . $order->get_id() : '' );
	}

	private function welcome_allowed( int $user_id, string $source ): bool {
		if ( $this->gate_closed() || ! $this->is_enabled( self::OPTION_WELCOME_ENABLED, false ) ) {
			return false;
		}

		/** This filter is documented on HookHandler::FILTER_WELCOME_ELIGIBLE. */
		return (bool) apply_filters( self::FILTER_WELCOME_ELIGIBLE, true, $user_id, $source );
	}

	/**
	 * The welcome of a shopper's tick in the store (CON-510). A tick is new
	 * consent, like a newsletter form signup (CON-478): the welcome asks
	 * Smaily to force the opt-in. Where contact sync does not send the
	 * contact with the tick — the switch off, or a contact its mode leaves
	 * out — the tick writes the contact first, as the form path does:
	 * subscribed, with its language, to the language's account, so the
	 * workflow can branch on the language. The welcome itself has the form
	 * path's limits (enqueue_limited_welcome()); the contact write has none.
	 *
	 * @param array<string, mixed> $payload
	 * @param string               $subscribe_entity Entity id of that contact write, '' for none.
	 */
	private function enqueue_tick_welcome( string $entity_id, array $payload, string $subscribe_entity ): void {
		if ( isset( self::$welcomed[ strtolower( (string) $payload['email'] ) ] ) ) {
			return;
		}

		if ( $subscribe_entity !== '' ) {
			$contact = array(
				'email'           => (string) $payload['email'],
				'fields'          => array(),
				'is_unsubscribed' => 0,
			);
			if ( isset( $payload['language'] ) ) {
				$contact['language'] = $payload['language'];
			}
			$this->maybe_enqueue( self::EVENT_CONTACT_SYNC, $subscribe_entity, $contact );
		}

		$payload['force_opt_in'] = true;
		$this->enqueue_limited_welcome( $entity_id, $payload );
	}

	/**
	 * One welcome per address per request: an account created at a checkout
	 * with the box ticked reaches the welcome from more than one hook.
	 *
	 * @param array<string, mixed> $payload
	 */
	private function enqueue_welcome( string $entity_id, array $payload ): void {
		$email = strtolower( (string) $payload['email'] );
		if ( isset( self::$welcomed[ $email ] ) ) {
			return;
		}
		self::$welcomed[ $email ] = true;

		$this->maybe_enqueue( self::EVENT_AUTOMATION_WELCOME, $entity_id, $payload );
	}

	/**
	 * A ticked checkout box (PRO-4093): welcome the contact the order path
	 * sends — a guest, or anyone in checkout-only mode — a guest the order
	 * path does not send, with contact sync off (CON-510), and an account
	 * whose tick the store keeps no record of. In consent mode an account's
	 * tick is the consent record's change, which starts the welcome in
	 * handle_newsletter_change().
	 */
	private function maybe_welcome_checkout_optin( \WC_Order $order, string $source ): void {
		if ( ! $this->is_enabled( self::OPTION_WELCOME_ENABLED, false ) ) {
			return;
		}

		$customer_id = (int) $order->get_customer_id();
		$user        = $customer_id > 0 ? get_userdata( $customer_id ) : false;
		if ( $this->audience()->should_sync_order_email( $customer_id, true ) ) {
			if ( $user instanceof \WP_User ) {
				$this->maybe_enqueue_welcome( $user, $source );
			} else {
				$this->maybe_enqueue_guest_welcome( $order, $source );
			}
		} elseif ( ! $user instanceof \WP_User ) {
			$this->maybe_enqueue_guest_welcome( $order, $source, true );
		}

		$this->welcome_optins_without_record();
	}

	/**
	 * Welcome the accounts record_newsletter_optin() noted in a mode that keeps
	 * no consent record. Where the contact sync does not send them (switched
	 * off, or checkout-only, where accounts are not contacts) the welcome
	 * subscribes them (CON-510). Each tick, welcome or not, ends what the
	 * store remembers of an unsubscribe in Smaily (CON-520).
	 */
	private function welcome_optins_without_record(): void {
		$welcome = $this->is_enabled( self::OPTION_WELCOME_ENABLED, false );

		foreach ( self::$optins_without_record as $user_id => $source ) {
			unset( self::$optins_without_record[ $user_id ] );

			$user = get_userdata( $user_id );
			if ( ! $user instanceof \WP_User ) {
				continue;
			}

			$this->forget_smaily_opt_out( $user );
			if ( $welcome ) {
				$this->maybe_enqueue_welcome( $user, $source, ! $this->audience()->should_sync_user( $user ) );
			}
		}
	}

	/**
	 * The shopper's own opt-in in the store ends what the store remembers of
	 * an unsubscribe or delete in Smaily (OptOutMemory, CON-520). Where
	 * contact sync sends this contact without a status, the opt-in goes as a
	 * subscribe too: sent without one, Smaily would keep its unsubscribe.
	 */
	private function forget_smaily_opt_out( \WP_User $user ): void {
		if ( OptOutMemory::forget( (string) $user->user_email, (int) $user->ID ) && $this->audience()->should_sync_user( $user ) ) {
			$this->enqueue_consent_change( $user, 0 );
		}
	}

	/**
	 * @param array<string, mixed> $posted_data Classic-checkout POSTed fields (3-arg hook).
	 */
	public function on_checkout_order_processed( int $order_id, array $posted_data = array() ): void {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Attribution capture is order-meta only — no Smaily call — so it runs
		// regardless of the wizard gate; the rec-engine reads these later.
		$this->save_attribution_cookies_to_order( $order );

		// Gate the sync path (P1 #1): only fire first-order automation once
		// the wizard is finished, so it never doubles the legacy sync.
		if ( $this->gate_closed() ) {
			return;
		}

		// F3-48 F1: order-path contact sync — guests + the checkout-opt-in preset.
		// Classic checkout carries the newsletter checkbox in $posted_data; block
		// checkout uses on_checkout_block_optin instead.
		$opted_in = isset( $posted_data['user_newsletter'] ) && (int) $posted_data['user_newsletter'] === 1;
		if ( $opted_in ) {
			// The tick is the shopper's opt-in in the store (CON-520).
			OptOutMemory::forget( (string) $order->get_billing_email(), (int) $order->get_customer_id() );
		}
		$this->sync_order_contact( $order, $opted_in );
		if ( $opted_in ) {
			$this->maybe_welcome_checkout_optin( $order, self::SOURCE_CHECKOUT );
		}

		$this->maybe_enqueue_first_order( $order, $opted_in );
		$this->maybe_mark_abandoned_cart_purchase( $order );
	}

	/**
	 * Block-checkout opt-in (F3-48 F1). The WC Blocks Store API carries the
	 * subscription checkbox in the request extensions, not in classic POST data.
	 * This hook only records the tick on the order; the processed hook syncs
	 * the contact (CON-439).
	 *
	 * @param mixed $request The store-API request (array-accessible extensions bag).
	 */
	public function on_checkout_block_optin( \WC_Order $order, $request ): void {
		$opted_in = isset( $request['extensions'][ Constants::CHECKOUT_OPTIN_NAMESPACE ]['user_newsletter'] )
			&& true === $request['extensions'][ Constants::CHECKOUT_OPTIN_NAMESPACE ]['user_newsletter'];

		// The order is saved by WooCommerce after this hook. An unticked box
		// clears a tick left by an earlier submission of the same order (a
		// failed-payment retry), so only the final choice counts.
		if ( $opted_in ) {
			$order->update_meta_data( self::ORDER_META_NEWSLETTER_OPTIN, '1' );
		} else {
			$order->delete_meta_data( self::ORDER_META_NEWSLETTER_OPTIN );
		}
	}

	/**
	 * Stamp the rec-attribution cookies onto a BLOCK-checkout order
	 * (`woocommerce_store_api_checkout_order_processed`). The classic-checkout
	 * stamping in on_checkout_order_processed never fires for Store-API orders,
	 * so a block-checkout store captured the `smaily_rec` cookie but the order
	 * never carried `_smaily_rec_id` → `smaily_rec_id` was absent from every
	 * order payload (the F3-46 "classic checkout only" gap; MiuMjau field
	 * regression 2026-06-30). Attribution is rec-engine, not contact sync, so it
	 * runs ungated — exactly like the classic path.
	 *
	 * The first-order automation rides the same twin (PRO-1679): it was left on
	 * the classic hook when F3-46 carried attribution across, so on a
	 * block-checkout store — the WooCommerce default — it never fired for
	 * anyone.
	 *
	 * The order contact sync (F3-48 F1), a registered buyer's tick (PRO-3406)
	 * and the welcome for the tick (PRO-4093) run here, not in the request
	 * hook that reads the Store-API box (on_checkout_block_optin): an account
	 * created at this checkout gets its customer id only after that hook has
	 * run. Synced there, such a buyer went out as a guest too — once a guest's
	 * tick always syncs (CON-439), a second subscribe beside the account's.
	 */
	public function on_block_checkout_order_processed( \WC_Order $order ): void {
		$this->save_attribution_cookies_to_order( $order );

		$opted_in = $order->get_meta( self::ORDER_META_NEWSLETTER_OPTIN ) === '1';
		$this->maybe_enqueue_first_order( $order, $opted_in );
		$this->maybe_mark_abandoned_cart_purchase( $order );

		if ( $opted_in ) {
			// The tick is the shopper's opt-in in the store (CON-520).
			OptOutMemory::forget( (string) $order->get_billing_email(), (int) $order->get_customer_id() );
		}
		$this->sync_order_contact( $order, $opted_in );

		if ( $opted_in ) {
			self::record_newsletter_optin( (int) $order->get_customer_id(), self::SOURCE_BLOCK_CHECKOUT );
			$this->maybe_welcome_checkout_optin( $order, self::SOURCE_BLOCK_CHECKOUT );
		}
	}

	/**
	 * Save a registered customer's explicit newsletter tick as the store's
	 * consent record, `user_newsletter = 1` (PRO-3406). Writing the meta fires
	 * handle_newsletter_change(), which sends the contact to Smaily subscribed
	 * and, as $source is a storefront act, starts the welcome (PRO-4093).
	 * Only ever writes 1 — an unticked box is not an opt-out — and only in
	 * consent mode after the wizard: legitimate interest and checkout-only do
	 * not use the record, and before the wizard the legacy sync owns the tick.
	 * In those two modes the tick is noted for the welcome instead, which the
	 * handler starts later in the same request (welcome_optins_without_record).
	 *
	 * @param string $source The storefront act, one of the SOURCE_* constants.
	 */
	public static function record_newsletter_optin( int $user_id, string $source ): void {
		if ( $user_id <= 0 || ! SetupState::completed() ) {
			return;
		}
		if ( ( new ContactSyncMode() )->mode() !== ContactSyncMode::MODE_CONSENT ) {
			self::$optins_without_record[ $user_id ] = $source;
			return;
		}

		self::run_as_storefront_optin(
			$source,
			static function () use ( $user_id ): void {
				update_user_meta( $user_id, ContactAudience::OPTIN_META, '1' );
			}
		);
	}

	/**
	 * Run $write as the shopper's own opt-in in the store (PRO-4093): a change
	 * of the consent record to opted-in that $write makes starts the welcome.
	 * Restores the previous value after (nesting-safe), like
	 * ContactReconciler::run_suppressed().
	 *
	 * @param string          $source The storefront act, one of the SOURCE_* constants.
	 * @param callable():void $write
	 */
	public static function run_as_storefront_optin( string $source, callable $write ): void {
		$previous               = self::$storefront_optin;
		self::$storefront_optin = $source;
		try {
			$write();
		} finally {
			self::$storefront_optin = $previous;
		}
	}

	/**
	 * A shopper the plugin reminded about their cart has bought (PRO-1723):
	 * a reminder still sitting in the queue is withdrawn, and the purchase is
	 * written to their Smaily contact as `abandoned_cart_purchased_at`, which
	 * is what lets the merchant's workflow exit the follow-up letters. The
	 * marker is written ONLY for an address the queue still proves a reminder
	 * was delivered to — see docs/DECISIONS.md, PRO-1723 — and the Flusher
	 * sends it only to a contact Smaily already has (PRO-3627).
	 */
	private function maybe_mark_abandoned_cart_purchase( \WC_Order $order ): void {
		if ( $this->gate_closed() ) {
			return;
		}

		// Every address the buyer could have been reminded at is withdrawn
		// from; the marker goes to the first one a reminder reached.
		$reminded = '';
		foreach ( $this->buyer_emails( $order ) as $email ) {
			if ( $this->queue->withdraw_pending_for( CartFlusher::EVENT_TYPE, $email ) && $reminded === '' ) {
				$reminded = $email;
			}
		}

		if ( $reminded === '' ) {
			return;
		}

		// The marker sends no language; the account is the order's language's,
		// where contact sync keeps the buyer (CON-446).
		$this->maybe_enqueue(
			self::EVENT_CONTACT_SYNC,
			'order:' . $order->get_id() . ':cart-purchase',
			self::with_account(
				array(
					'email'  => $reminded,
					'fields' => AutomationMarker::purchase_stamp(),
				),
				$this->detect_language_for_order( $order )
			)
		);
	}

	/**
	 * The addresses this order's buyer could have been reminded at, in the
	 * order they are tried: the address they checked out with, then — for a
	 * registered customer whose account address differs — their account
	 * address, which is the one the cart tracker records for a logged-in
	 * shopper. Same belt-and-braces as CartHookHandler's order clearing.
	 *
	 * @return array<int, string>
	 */
	private function buyer_emails( \WC_Order $order ): array {
		$user          = get_userdata( (int) $order->get_customer_id() );
		$account_email = $user instanceof \WP_User ? (string) $user->user_email : '';

		return array_values( array_unique( array_filter( array( (string) $order->get_billing_email(), $account_email ) ) ) );
	}

	/**
	 * Enqueue the first-order automation for an order, if enabled and this is
	 * the customer's first one. Shared by the classic and block checkout hooks;
	 * a store where both fire for one order still enqueues once — the hooks fire
	 * in the same request and maybe_enqueue() dedupes on
	 * "automation.first_order:{order_id}".
	 *
	 * The row carries the consent inputs the flusher's consent rule reads at
	 * send time (AutomationConsent, CON-386): the buyer's account id and,
	 * when ticked, this checkout's newsletter box — the order's own tick is
	 * consent for that order's email.
	 */
	private function maybe_enqueue_first_order( \WC_Order $order, bool $opted_in ): void {
		if ( $this->gate_closed() ) {
			return;
		}

		$email = $order->get_billing_email();
		if ( $email === '' ) {
			return;
		}

		if ( ! $this->is_enabled( self::OPTION_FIRST_ORDER_ENABLED, false ) ) {
			return;
		}

		if ( ! $this->is_first_order( $order ) ) {
			return;
		}

		// The common email parameters (CON-495) beside the older names, which
		// keep their values: `order_id`, `order_currency`.
		$order_id = (string) $order->get_id();
		$currency = (string) $order->get_currency();
		$payload  = array(
			'email'   => $email,
			'fields'  => array_merge(
				array(
					'order_id'       => $order_id,
					'order_total'    => EmailParameters::amount( (float) $order->get_total(), $currency ),
					'order_currency' => $currency,
					'is_first_order' => 'true',
					'order_number'   => (string) $order->get_order_number(),
					'currency'       => $currency,
				),
				self::order_names( $order ),
				EmailParameters::automation( 'first_order' )
			),
			'user_id' => (int) $order->get_customer_id(),
		);
		if ( $opted_in ) {
			$payload['newsletter_optin'] = true;
		}

		$language = $this->detect_language_for_order( $order );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		$this->maybe_enqueue( self::EVENT_AUTOMATION_FIRST_ORDER, $order_id, $payload );
	}

	/**
	 * Enqueue a contact.sync for an order's billing email when the mode's
	 * audience says so (F3-48 F1 — the guest / checkout-opt-in path the account
	 * hooks don't cover). Registered customers in consent / legitimate interest
	 * are handled by the account hooks; checkout-only routes everyone here.
	 *
	 * A ticked box is sent as subscribed in every mode. Under legitimate
	 * interest that includes a registered buyer: the account hooks send that
	 * contact without a status, so without this row a shopper who unsubscribed
	 * earlier would stay unsubscribed despite the tick (CON-442).
	 */
	private function sync_order_contact( \WC_Order $order, bool $opted_in ): void {
		if ( $this->gate_closed() || ! ContactSyncMode::sync_enabled() ) {
			return;
		}

		$customer_id     = (int) $order->get_customer_id();
		$li_account_tick = $opted_in && $customer_id > 0
			&& $this->mode()->mode() === ContactSyncMode::MODE_LEGITIMATE_INTEREST;
		if ( ! $li_account_tick && ! $this->audience()->should_sync_order_email( $customer_id, $opted_in ) ) {
			return;
		}

		$email = (string) $order->get_billing_email();
		if ( $email === '' ) {
			return;
		}

		$user    = $customer_id > 0 ? get_userdata( $customer_id ) : false;
		$payload = $user instanceof \WP_User ? $this->build_contact_payload( $user ) : $this->build_guest_payload( $order );

		// An explicit checkout opt-in subscribes, in every mode (CON-442). An
		// unticked box sends no status: Smaily keeps the contact's own.
		if ( $opted_in ) {
			$payload['is_unsubscribed'] = 0;
		}

		$this->maybe_enqueue( self::EVENT_CONTACT_SYNC, 'order:' . $order->get_id(), $payload );
	}

	/**
	 * Guest (no WP_User): a minimal payload, enriched with the billing name the
	 * order already carries so the contact isn't email-only.
	 *
	 * @return array<string, mixed>
	 */
	private function build_guest_payload( \WC_Order $order ): array {
		$fields = array( 'store' => function_exists( 'get_site_url' ) ? (string) get_site_url() : '' );
		$first  = trim( (string) $order->get_billing_first_name() );
		$last   = trim( (string) $order->get_billing_last_name() );
		if ( $first !== '' ) {
			$fields['first_name'] = $first;
		}
		if ( $last !== '' ) {
			$fields['last_name'] = $last;
		}

		$payload  = array(
			'email'  => (string) $order->get_billing_email(),
			'fields' => $fields,
		);
		$language = $this->detect_language_for_order( $order );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		return $payload;
	}

	/**
	 * The order's billing name as an automation email sends it (CON-495):
	 * each name the order knows; an unknown one is left out.
	 *
	 * @return array<string, string>
	 */
	private static function order_names( \WC_Order $order ): array {
		return EmailParameters::names( (string) $order->get_billing_first_name(), (string) $order->get_billing_last_name() );
	}

	/**
	 * Reset the per-request dedupe sets, erasure marks and noted opt-ins.
	 * Tests use this between cases; production code never calls it — the
	 * statics are request-scoped and PHP discards them at request end.
	 */
	public static function reset_seen(): void {
		self::$seen                  = array();
		self::$gate_logged           = false;
		self::$erasing               = array();
		self::$optins_without_record = array();
		self::$welcomed              = array();
	}

	/**
	 * Master gate (P1 #1). Returns true — callback must no-op — until the
	 * setup wizard is finished. Before Finish the legacy subscriber-sync
	 * owns WooCommerce events; this handler firing too would double-send
	 * the contact (two API calls, risk of double automation). Logs the
	 * first closed-gate touch per request when WP_DEBUG so the dormancy is
	 * visible without spamming production debug.log.
	 */
	private function gate_closed(): bool {
		if ( SetupState::completed() ) {
			return false;
		}

		if ( ! self::$gate_logged && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			self::$gate_logged = true;
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect] Live sync deferred: smly_plus_setup_completed is false; legacy Smaily sync owns WooCommerce events until the setup wizard is finished.' );
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function maybe_enqueue( string $event_type, string $entity_id, array $payload ): void {
		$key = $event_type . ':' . $entity_id;
		if ( isset( self::$seen[ $key ] ) ) {
			return;
		}
		self::$seen[ $key ] = true;

		if ( $event_type === self::EVENT_CONTACT_SYNC && ! isset( $payload[ ContactAccount::PAYLOAD_KEY ] ) ) {
			$payload = self::with_account( $payload, isset( $payload['language'] ) ? (string) $payload['language'] : '' );
		}

		$this->queue->enqueue( $event_type, $entity_id, $payload );
	}

	/**
	 * A contact sync records the Smaily account it goes to, so a retry goes
	 * to the same one (CON-446): in the account-per-language mode the
	 * account of the contact's language. The `default` account is left
	 * unwritten — a row without the key goes there, as every row did before.
	 *
	 * @param array<string, mixed> $payload
	 *
	 * @return array<string, mixed>
	 */
	private static function with_account( array $payload, string $language ): array {
		$account_key = ( new ContactAccount() )->for_language( $language );
		if ( $account_key !== Credentials::DEFAULT_ACCOUNT_KEY ) {
			$payload[ ContactAccount::PAYLOAD_KEY ] = $account_key;
		}

		return $payload;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function build_contact_payload( \WP_User $user ): array {
		$payload = array(
			'email'  => (string) $user->user_email,
			'fields' => $this->payload_builder()->build_fields( $user ),
		);

		// Omit `language` when unresolved — Smaily treats absent as
		// "leave existing intact", empty as "wipe". Never wipe.
		$language = $this->detect_language_for_user( $user );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		return $payload;
	}

	/**
	 * The contact sync's fields plus the common email parameters (CON-495):
	 * the names ride the email whatever the merchant's field selection; a
	 * name the account lacks is left out.
	 *
	 * @param string $trigger AutomationRouter trigger slug — also picks the
	 *                        PRO-1681 marker field recording this run.
	 *
	 * @return array<string, mixed>
	 */
	private function build_automation_payload( \WP_User $user, string $trigger ): array {
		$payload = array(
			'email'  => (string) $user->user_email,
			'fields' => array_merge(
				$this->payload_builder()->build_fields( $user ),
				EmailParameters::names( (string) $user->first_name, (string) $user->last_name ),
				EmailParameters::automation( $trigger )
			),
		);

		$language = $this->detect_language_for_user( $user );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		return $payload;
	}

	private function payload_builder(): \Smaily\Connect\Smaily\SubscriberPayloadBuilder {
		if ( $this->builder === null ) {
			$this->builder = new \Smaily\Connect\Smaily\SubscriberPayloadBuilder();
		}
		return $this->builder;
	}

	private function language_resolver(): ContactLanguageResolver {
		if ( $this->language_resolver === null ) {
			$this->language_resolver = new ContactLanguageResolver();
		}
		return $this->language_resolver;
	}

	private function audience(): ContactAudience {
		if ( $this->audience === null ) {
			$this->audience = new ContactAudience();
		}
		return $this->audience;
	}

	private function mode(): ContactSyncMode {
		if ( $this->mode === null ) {
			$this->mode = new ContactSyncMode();
		}
		return $this->mode;
	}

	private function rec_settings(): RecEngineSettings {
		if ( $this->rec_settings === null ) {
			$this->rec_settings = new RecEngineSettings();
		}
		return $this->rec_settings;
	}

	/**
	 * Turn a user_newsletter transition into a Smaily consent change. Opt-in
	 * (→1) sends is_unsubscribed=0 (subscribe — an explicit re-grant overrides a
	 * prior Smaily unsubscribe); opt-out (1→0) sends is_unsubscribed=1. Only in
	 * consent mode: legitimate interest leaves consent to Smaily, checkout-only
	 * has no accounts. The regular data sync (on_profile_update) never sends
	 * is_unsubscribed — so a routine profile edit can't resurrect a Smaily
	 * unsubscribe between reconciles; only an actual opt-state transition does.
	 *
	 * An opt-in the shopper makes in the store (run_as_storefront_optin) also
	 * starts the welcome, after the subscribe (PRO-4093) — whatever the
	 * contact sync setting: where it sends no consent change (switched off,
	 * or a mode without a consent record) the welcome writes the contact
	 * itself when contact sync does not send it (CON-510).
	 *
	 * Such an opt-in also ends what the store remembers of an unsubscribe or
	 * delete in Smaily (CON-520); a staff edit or an import does not, and
	 * its subscribe is held back at send time (OptOutMemory).
	 */
	private function handle_newsletter_change( int $user_id, int $old_value, int $new_value ): void {
		// The reconciler's own Smaily→WP write fires this hook — don't echo it
		// back to Smaily (a mirrored `delete` would re-create the contact).
		if ( ContactReconciler::is_applying() ) {
			return;
		}
		if ( $old_value === $new_value || $this->gate_closed() ) {
			return;
		}

		$consent_mode = ContactSyncMode::sync_enabled() && $this->mode()->mode() === ContactSyncMode::MODE_CONSENT;
		$storefront   = self::$storefront_optin;
		if ( ! $consent_mode && ( $new_value !== 1 || $storefront === null ) ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( $user === false ) {
			return;
		}

		if ( ! $consent_mode ) {
			// The record is still the old value here (the hook fires before the
			// write), so this asks the mode alone — which only legitimate
			// interest answers yes without an opt-in.
			$this->forget_smaily_opt_out( $user );
			$this->maybe_enqueue_welcome( $user, $storefront, ! $this->audience()->should_sync_user( $user ) );
			return;
		}

		if ( $new_value === 1 ) {
			$this->enqueue_consent_change( $user, 0 );
			if ( $storefront !== null ) {
				OptOutMemory::forget( (string) $user->user_email, (int) $user->ID );
				$this->maybe_enqueue_welcome( $user, $storefront );
			}
		} elseif ( $old_value === 1 ) {
			$this->enqueue_consent_change( $user, 1 );
		}
	}

	private function enqueue_consent_change( \WP_User $user, int $is_unsubscribed ): void {
		$payload                    = $this->build_contact_payload( $user );
		$payload['is_unsubscribed'] = $is_unsubscribed;

		// Distinct entity id so this consent event is a SEPARATE queue row from
		// any same-request data sync (which omits is_unsubscribed = preserve) —
		// the per-request dedupe never swallows the consent change.
		$this->maybe_enqueue( self::EVENT_CONTACT_SYNC, $user->ID . ':consent', $payload );

		if ( $is_unsubscribed !== 1 ) {
			return;
		}

		// An opt-out reaches every Smaily account that can keep the contact,
		// one row each, not only the account of its language now (CON-480):
		// a contact synced before CON-446, or whose language changed, is kept
		// in another one too. Sent to an account that lacks the contact, it
		// creates an unsubscribed record. An opt-in is never carried over.
		$accounts = new ContactAccount();
		$routed   = $accounts->for_language( isset( $payload['language'] ) ? (string) $payload['language'] : '' );
		foreach ( $accounts->other_accounts( $routed ) as $account_key ) {
			$payload[ ContactAccount::PAYLOAD_KEY ] = $account_key;
			$this->maybe_enqueue( self::EVENT_CONTACT_SYNC, $user->ID . ':consent:' . $account_key, $payload );
		}
	}

	private function detect_language_for_user( \WP_User $user ): string {
		return $this->language_resolver()->for_user( $user );
	}

	private function detect_language_for_order( \WC_Order $order ): string {
		return $this->language_resolver()->for_order( $order );
	}

	/**
	 * True when the order is the customer's first paid order. Anonymous
	 * checkouts (guest, no account) never qualify — there's no prior
	 * order history to compare against, so we conservatively skip.
	 */
	private function is_first_order( \WC_Order $order ): bool {
		$customer_id = $order->get_customer_id();
		if ( $customer_id <= 0 || ! function_exists( 'wc_get_customer_order_count' ) ) {
			return false;
		}

		return (int) wc_get_customer_order_count( $customer_id ) === 1;
	}

	private function save_attribution_cookies_to_order( \WC_Order $order ): void {
		$wrote_any = false;
		$config    = $this->rec_settings()->config();

		foreach ( self::ORDER_META_COOKIES as $meta_key => $spec ) {
			list( $config_key, $default_name ) = $spec;

			$cookie_name = isset( $config[ $config_key ] ) ? (string) $config[ $config_key ] : '';
			if ( '' === $cookie_name ) {
				$cookie_name = $default_name;
			}

			if ( ! isset( $_COOKIE[ $cookie_name ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );
			if ( $value === '' ) {
				continue;
			}

			if ( strlen( $value ) > self::ORDER_META_MAX_LENGTH[ $meta_key ] ) {
				// Shape-only log: the value itself is untrusted request input.
				\Smaily\Connect\Support\DebugLog::write(
					sprintf(
						'[smaily-connect] order %d: dropped an oversized %s cookie (%d chars, max %d) — not stamped onto the order.',
						$order->get_id(),
						$cookie_name,
						strlen( $value ),
						self::ORDER_META_MAX_LENGTH[ $meta_key ]
					)
				);
				continue;
			}

			// A store-created `vs_` token is consent-based (contract §5: without
			// marketing consent, send none), so it rides the order only with the
			// shopper's marketing yes. The engine's `vt_` token is attribution
			// and stays ungated (F3-46). PRO-3857.
			if ( '_smaily_visitor_token' === $meta_key
				&& AttributionShape::is_store_visitor_token( $value )
				&& ! $this->marketing_consent_given() ) {
				continue;
			}

			$order->update_meta_data( $meta_key, $value );
			$wrote_any = true;
		}

		if ( $wrote_any ) {
			$order->save();
		}
	}

	/**
	 * Whether the shopper gave an explicit marketing yes. A seam so tests can
	 * answer it: defining the WP Consent API functions in a test would leak
	 * into every later test of the process.
	 */
	protected function marketing_consent_given(): bool {
		return MarketingConsent::given();
	}

	private function is_enabled( string $option_key, bool $fallback ): bool {
		return self::option_on( $option_key, $fallback );
	}

	/**
	 * Whether the welcome or first-order automation is switched on — the
	 * same switch the hooks above read. AutomationDiscount::issue() reads it
	 * too, so no discount code is made for an automation that is off
	 * (CON-255). Any other trigger reads as off.
	 */
	public static function automation_enabled( string $trigger ): bool {
		$options = array(
			'welcome'     => self::OPTION_WELCOME_ENABLED,
			'first_order' => self::OPTION_FIRST_ORDER_ENABLED,
		);

		return isset( $options[ $trigger ] ) && self::option_on( $options[ $trigger ], false );
	}

	private static function option_on( string $option_key, bool $fallback ): bool {
		$value = get_option( $option_key, $fallback );

		if ( is_bool( $value ) ) {
			return $value;
		}

		return $value === 1 || $value === '1' || $value === 'yes' || $value === 'true';
	}
}
