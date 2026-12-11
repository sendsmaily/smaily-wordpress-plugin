<?php
/**
 * Tests for the WC + WP hook callbacks.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Integrations\WooCommerce;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\GuestVisitorToken;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Integrations\WooCommerce\Hooks;
use Smaily\Connect\Integrations\WooCommerce\LandingCapture;
use Smaily\Connect\Multilingual\DetectorFactory;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\AutomationMarker;
use Smaily\Connect\Smaily\CartFlusher;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\SubscriberPayloadBuilder;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily_Connect\Includes\Options;
use Smaily_Connect\Integrations\WooCommerce\Profile_Settings;

// The legacy tree is not autoloaded (smaily.class.php require_once's it).
require_once __DIR__ . '/../../../../includes/smaily-options.class.php';
require_once __DIR__ . '/../../../../integrations/woocommerce/profile-settings.class.php';

final class HookHandlerTest extends TestCase {

	/** @var array<int, array{type: string, entity_id: string, payload: array<string, mixed>}> */
	private array $enqueued = array();

	/** @var array<int, string> "{event_type}|{email}" pairs the fake queue reports as delivered. */
	private array $delivered = array();

	/** @var array<int, array{type: string, email: string}> withdraw_pending_for() calls. */
	private array $cancelled = array();

	private EventQueue $queue;

	/** @var array<int, array<string, mixed>> user id => meta key => value, for the PRO-3406 cases. */
	private array $user_meta = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		HookHandler::reset_seen();
		// ContactLanguageResolver caches the active detector via DetectorFactory
		// (a process-global static). Reset so each case resolves through the
		// single-language SiteLocale fallback, independent of other tests.
		DetectorFactory::reset();
		$this->enqueued  = array();
		$this->delivered = array();
		$this->cancelled = array();
		$this->user_meta = array();

		// Fake EventQueue that records enqueue() calls in the local array
		// instead of touching $wpdb / Action Scheduler. The PRO-1723 lookup
		// is recorded/answered the same way — it is one SQL read.
		$enqueued    = &$this->enqueued;
		$delivered   = &$this->delivered;
		$cancelled   = &$this->cancelled;
		$this->queue = new class( $enqueued, $delivered, $cancelled ) extends EventQueue {
			private array $sink;
			private array $delivered;
			private array $cancelled;

			public function __construct( array &$sink, array &$delivered, array &$cancelled ) {
				$this->sink      = &$sink;
				$this->delivered = &$delivered;
				$this->cancelled = &$cancelled;
			}

			public function enqueue( string $event_type, string $entity_id, array $payload ): ?int {
				$this->sink[] = array(
					'type'      => $event_type,
					'entity_id' => $entity_id,
					'payload'   => $payload,
				);
				return count( $this->sink );
			}

			public function withdraw_pending_for( string $event_type, string $email ): bool {
				$this->cancelled[] = array(
					'type'  => $event_type,
					'email' => $email,
				);

				return in_array( $event_type . '|' . $email, $this->delivered, true );
			}
		};

		Functions\when( 'get_user_locale' )->justReturn( 'et_EE' );
		Functions\when( 'get_locale' )->justReturn( 'et_EE' );
		// Users are opted-in by default so the default (consent) contact-sync
		// mode lets contact.sync through (F3-48 audience). No preferred-language
		// meta → the resolver falls through to the SiteLocale default
		// ('et_EE' → 'et'). Audience-gating cases override this stub.
		Functions\when( 'get_user_meta' )->alias(
			static function ( int $user_id, string $key, bool $single = false ) {
				return $key === 'user_newsletter' ? '1' : '';
			}
		);
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'wp_unslash' )->returnArg( 1 );
		// The store the automation emails name (CON-495).
		Functions\when( 'get_bloginfo' )->justReturn( 'Kass &amp; Koer' );
		Functions\when( 'home_url' )->justReturn( 'https://shop.example.test/' );
		Functions\when( 'untrailingslashit' )->alias( static fn ( string $value ): string => rtrim( $value, '/\\' ) );
		Functions\when( 'wp_strip_all_tags' )->alias( static fn ( string $value ): string => trim( strip_tags( $value ) ) );
		Functions\when( 'wc_get_price_decimals' )->justReturn( 2 );
		// No account behind an order unless a case says so — the order paths
		// look the buyer's account address up (PRO-1723).
		Functions\when( 'get_userdata' )->justReturn( false );
		// A tick's welcome has the form path's limits (CON-510 audit): no
		// address had a welcome yet, and no posting address used its codes.
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'wp_hash' )->alias( 'md5' );
		// No address is remembered as opted out in Smaily (CON-520).
		Functions\when( 'get_user_by' )->justReturn( false );

		// Default Settings: subscriber sync on, welcome / first_order off.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === 'smly_plus_welcome_enabled' ) {
					return false;
				}
				if ( $key === 'smly_plus_first_order_enabled' ) {
					return false;
				}
				return $default;
			}
		);
	}

	protected function tearDown(): void {
		HookHandler::reset_seen();
		DetectorFactory::reset();
		Monkey\tearDown();
		parent::tearDown();
		$_COOKIE  = array();
		$_POST    = array();
		$_REQUEST = array();
	}

	public function test_gate_closed_suppresses_callbacks_until_setup_completed(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return false;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				return $default;
			}
		);
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 7, 'gated@example.test', 'G', 'X' ) );

		$handler = new HookHandler( $this->queue );
		$handler->on_user_register( 7 );
		$handler->on_profile_update( 7 );

		self::assertSame( array(), $this->enqueued, 'Closed gate (wizard unfinished) must suppress every new callback so legacy owns sync.' );
	}

	public function test_gate_open_allows_enqueue_after_setup_completed(): void {
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 7, 'open@example.test', 'O', 'X' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 7 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $this->enqueued[0]['type'] );
	}

	public function test_user_register_enqueues_contact_sync(): void {
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'alice@example.test', 'Alice', 'A' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 42 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $this->enqueued[0]['type'] );
		self::assertSame( '42', $this->enqueued[0]['entity_id'] );
		self::assertSame( 'alice@example.test', $this->enqueued[0]['payload']['email'] );
		// Resolver normalises to the short content-language code; with no
		// preferred-language meta it lands on the SiteLocale default ('et').
		self::assertSame( 'et', $this->enqueued[0]['payload']['language'] );
		self::assertSame( 'Alice', $this->enqueued[0]['payload']['fields']['first_name'] );
	}

	public function test_consent_mode_skips_contact_sync_for_non_opted_in_user(): void {
		// Default mode is consent → a user without user_newsletter=1 is not in
		// the audience, so no contact.sync (F3-48).
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 42 );

		self::assertSame( array(), array_column( $this->enqueued, 'type' ) );
	}

	public function test_legitimate_interest_mode_syncs_non_opted_in_user(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return ContactSyncMode::MODE_LEGITIMATE_INTEREST;
				}
				return $default;
			}
		);
		// Not opted in — legitimate interest syncs everyone anyway.
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 42 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $this->enqueued[0]['type'] );
	}

	public function test_regular_contact_sync_never_carries_is_unsubscribed(): void {
		// Regression lock (F3-48.6): a routine data sync must NOT send
		// is_unsubscribed — only an explicit opt-state transition does — so a
		// profile edit can't resurrect a Smaily unsubscribe between reconciles.
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 42 );

		self::assertCount( 1, $this->enqueued );
		self::assertArrayNotHasKey( 'is_unsubscribed', $this->enqueued[0]['payload'] );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function account_write_paths(): array {
		return array(
			'user_register'      => array( 'on_user_register' ),
			'created_customer'   => array( 'on_woocommerce_created_customer' ),
			'profile_update'     => array( 'on_profile_update' ),
		);
	}

	/**
	 * CON-196 rule 3: a write that changes other fields never sends a
	 * subscription status, so it cannot re-subscribe a contact who
	 * unsubscribed in Smaily (Smaily keeps the status it has when the key is
	 * absent). Only the shopper's own opt-in or a deliberate change of the
	 * consent field sends one.
	 *
	 * @dataProvider account_write_paths
	 */
	public function test_an_account_write_never_carries_a_subscription_status( string $method ): void {
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', 'Mari', 'Maasikas' ) );

		( new HookHandler( $this->queue ) )->{$method}( 42 );

		self::assertNotSame( array(), $this->enqueued, 'The write must reach the queue for this case to mean anything.' );
		foreach ( $this->enqueued as $row ) {
			self::assertArrayNotHasKey( 'is_unsubscribed', $row['payload'] );
			self::assertArrayNotHasKey( 'is_unsubscribed', $row['payload']['fields'] ?? array() );
		}
	}

	public function test_newsletter_optout_enqueues_unsubscribe_consent_event(): void {
		// Default consent mode; setUp stubs user_newsletter='1' (opted in) → the
		// pre-write old value; new value 0 → opt-out.
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_newsletter_meta_update( 0, 42, 'user_newsletter', 0 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $this->enqueued[0]['type'] );
		self::assertSame( '42:consent', $this->enqueued[0]['entity_id'] );
		self::assertSame( 1, $this->enqueued[0]['payload']['is_unsubscribed'] );
	}

	public function test_newsletter_optin_enqueues_subscribe_consent_event(): void {
		// Add path → old = 0 (no prior meta); new = 1 → opt-in.
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_newsletter_meta_add( 42, 'user_newsletter', 1 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( 0, $this->enqueued[0]['payload']['is_unsubscribed'] );
	}

	public function test_reconcile_write_does_not_echo_a_consent_change_back(): void {
		// Security re-audit fix: the reconciler's own Smaily→WP user_newsletter
		// write fires this hook; it must NOT echo a contact.sync back to Smaily
		// (a mirrored `delete` would otherwise re-create the deleted contact).
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		ContactReconciler::run_suppressed(
			function (): void {
				( new HookHandler( $this->queue ) )->on_user_newsletter_meta_update( 0, 42, 'user_newsletter', 0 );
			}
		);

		self::assertSame( array(), $this->enqueued, 'A reconcile-driven meta write must not echo back to Smaily.' );
	}

	public function test_newsletter_change_ignored_for_other_meta_keys(): void {
		( new HookHandler( $this->queue ) )->on_user_newsletter_meta_update( 0, 42, 'billing_phone', 0 );

		self::assertSame( array(), $this->enqueued );
	}

	public function test_newsletter_change_ignored_outside_consent_mode(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return ContactSyncMode::MODE_LEGITIMATE_INTEREST;
				}
				return $default;
			}
		);
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_newsletter_meta_update( 0, 42, 'user_newsletter', 0 );

		self::assertSame( array(), $this->enqueued, 'Legitimate interest leaves consent to Smaily.' );
	}

	public function test_user_register_skips_contact_sync_when_disabled(): void {
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 42 );

		self::assertCount( 0, $this->enqueued );
	}

	public function test_switching_contact_sync_off_stops_every_contact_path(): void {
		// PRO-1742: the switch the merchant sees, off — the wizard is finished
		// and the store is otherwise a normal legitimate-interest store that
		// also syncs guests, so only the switch can stop these.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return '';
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return ContactSyncMode::MODE_LEGITIMATE_INTEREST;
				}
				if ( $key === ContactSyncMode::OPTION_INCLUDE_GUESTS ) {
					return '1';
				}
				return $default;
			}
		);
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', 'A', 'B' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'guest@example.test', 0, 1 ) );

		$handler = new HookHandler( $this->queue );
		$handler->on_user_register( 42 );
		$handler->on_profile_update( 42 );
		$handler->on_user_newsletter_meta_update( 0, 42, 'user_newsletter', 1 );
		$handler->on_checkout_order_processed( 100, array( 'user_newsletter' => 1 ) );

		self::assertSame( array(), $this->enqueued, 'Contact sync switched off means no contact reaches Smaily, from any path.' );
	}

	public function test_bare_user_register_never_fires_welcome_even_when_option_on(): void {
		// PRO-1682: a staff account created in wp-admin, or an account an
		// unrelated plugin creates, arrives on user_register alone — no customer
		// relationship, so no welcome enrolment.
		$this->enable_welcome();
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 7, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_user_register( 7 );

		self::assertSame(
			array( HookHandler::EVENT_CONTACT_SYNC ),
			array_column( $this->enqueued, 'type' ),
			'A bare registration syncs the contact (audience rules unchanged) but must not enrol them in the welcome automation.'
		);
	}

	public function test_created_customer_does_not_fire_welcome_when_option_off(): void {
		// setUp leaves smly_plus_welcome_enabled false — the merchant's toggle.
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 7, 'a@b.c', '', '' ) );

		( new HookHandler( $this->queue ) )->on_woocommerce_created_customer( 7 );

		self::assertSame( array( HookHandler::EVENT_CONTACT_SYNC ), array_column( $this->enqueued, 'type' ) );
	}

	/**
	 * @dataProvider provide_every_mode
	 */
	public function test_creating_an_account_without_opting_in_sends_no_welcome( string $mode ): void {
		// PRO-4093: an account is not an opt-in. WooCommerce created it (checkout
		// / My Account registration) — user_register fires from inside
		// wp_insert_user, then woocommerce_created_customer — and the shopper
		// ticked nothing.
		$this->welcome_store( $mode );
		$this->known_users( $this->fake_user( 7, 'a@b.c', '', '' ) );

		$handler = new HookHandler( $this->queue );
		$handler->on_user_register( 7 );
		$handler->on_woocommerce_created_customer( 7 );

		self::assertSame( array(), $this->welcomes(), 'Creating an account alone must not start the welcome.' );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function provide_every_mode(): array {
		return array(
			'consent'             => array( ContactSyncMode::MODE_CONSENT ),
			'legitimate interest' => array( ContactSyncMode::MODE_LEGITIMATE_INTEREST ),
			'checkout only'       => array( ContactSyncMode::MODE_CHECKOUT_OPTIN ),
		);
	}

	public function test_welcome_eligibility_filter_receives_the_storefront_act_and_can_veto(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 44, 'registrant@example.test', '', '' ) );
		Monkey\Filters\expectApplied( HookHandler::FILTER_WELCOME_ELIGIBLE )
			->once()
			->with( true, 44, 'registration' )
			->andReturn( false );

		$this->drive_registration( $handler, 44 );

		self::assertNotNull( $this->find_enqueued( '44:consent' ), 'The opt-in itself still reaches Smaily.' );
		self::assertSame( array(), $this->welcomes(), 'A store can still narrow the welcome with the filter.' );
	}

	public function test_user_register_ignores_unknown_user(): void {
		Functions\when( 'get_userdata' )->justReturn( false );

		( new HookHandler( $this->queue ) )->on_user_register( 999 );

		self::assertCount( 0, $this->enqueued );
	}

	public function test_per_request_dedupe_collapses_repeated_profile_updates(): void {
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		$h = new HookHandler( $this->queue );
		$h->on_profile_update( 42 );
		$h->on_profile_update( 42 );
		$h->on_profile_update( 42 );

		self::assertCount(
			1,
			$this->enqueued,
			'Three profile_update fires in one request must collapse into a single enqueue.'
		);
	}

	public function test_reset_seen_re_enables_enqueue_for_same_entity(): void {
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'a@b.c', '', '' ) );

		$h = new HookHandler( $this->queue );
		$h->on_profile_update( 42 );

		HookHandler::reset_seen();
		$h->on_profile_update( 42 );

		self::assertCount( 2, $this->enqueued );
	}

	public function test_checkout_order_processed_skips_when_first_order_disabled(): void {
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'buyer@example.test', 9, 1 ) );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame(
			array(),
			array_column( $this->enqueued, 'type' ),
			'first_order disabled — no event should be enqueued even on a real first order.'
		);
	}

	public function test_checkout_order_processed_fires_automation_first_order_on_first_paid_order(): void {
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $default = null ) =>
				$key === 'smly_plus_setup_completed'
					? true
					: ( $key === 'smly_plus_first_order_enabled' ? true : $default )
		);
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'buyer@example.test', 9, 1 ) );
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, $this->enqueued[0]['type'] );
		self::assertSame( 'buyer@example.test', $this->enqueued[0]['payload']['email'] );
		self::assertSame( '100', $this->enqueued[0]['payload']['fields']['order_id'] );
		// PRO-1681: the run marker rides alongside the order fields, and a
		// trigger only ever marks its own field.
		self::assertMatchesRegularExpression(
			'/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
			$this->enqueued[0]['payload']['fields']['first_order_automation_at']
		);
		self::assertArrayNotHasKey( 'welcome_automation_at', $this->enqueued[0]['payload']['fields'] );
		// CON-386: the consent inputs the flusher reads — the account, and no
		// tick when the box was left empty.
		self::assertSame( 9, $this->enqueued[0]['payload']['user_id'] );
		self::assertArrayNotHasKey( 'newsletter_optin', $this->enqueued[0]['payload'] );
	}

	public function test_the_first_order_email_carries_the_common_email_parameters(): void {
		// CON-495: the common names, with the amount in the common format; the
		// names sent before keep their earlier values.
		$this->enable_first_order();
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'buyer@example.test', 9, 25 ) );
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		$fields = $this->enqueued[0]['payload']['fields'];
		self::assertSame( 'true', $fields['is_first_order'] );
		self::assertSame( 'A-100', $fields['order_number'], 'The number the customer sees, not the id.' );
		self::assertSame( '25.00 EUR', $fields['order_total'] );
		self::assertSame( 'EUR', $fields['currency'] );
		self::assertSame( 'Guest', $fields['first_name'] );
		self::assertSame( 'Buyer', $fields['last_name'] );
		self::assertSame( 'Kass & Koer', $fields['store_name'] );
		self::assertSame( 'https://shop.example.test', $fields['store_url'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fields['first_order_automation_at'] );
		self::assertSame( '', $fields['first_order_coupon_code'] );
		self::assertSame( '', $fields['first_order_coupon_expires_at'] );
		self::assertSame( '100', $fields['order_id'], 'An older name keeps its value.' );
		self::assertSame( 'EUR', $fields['order_currency'] );
	}

	/**
	 * CON-386: the order's own newsletter tick is consent for its first-order
	 * email, so the row carries it — on the classic checkout from the posted
	 * box, on the block checkout from the order meta the request hook wrote.
	 */
	public function test_the_first_order_row_carries_the_classic_checkout_tick(): void {
		$this->first_order_without_contact_sync();
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'buyer@example.test', 9, 1 ) );
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 9, 'buyer@example.test', '', '' ) );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, array( 'user_newsletter' => 1 ) );

		$row = $this->find_enqueued( '100' );
		self::assertNotNull( $row );
		self::assertSame( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, $row['type'] );
		self::assertTrue( $row['payload']['newsletter_optin'] );
		self::assertSame( 9, $row['payload']['user_id'] );
	}

	public function test_the_first_order_row_carries_the_block_checkout_tick(): void {
		$this->first_order_without_contact_sync();
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 9, 'buyer@example.test', '', '' ) );
		$order   = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );

		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		$handler->on_block_checkout_order_processed( $order );

		$row = $this->find_enqueued( '100' );
		self::assertNotNull( $row );
		self::assertSame( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, $row['type'] );
		self::assertTrue( $row['payload']['newsletter_optin'] );
	}

	public function test_checkout_order_processed_skips_on_second_order(): void {
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $default = null ) =>
				$key === 'smly_plus_setup_completed'
					? true
					: ( $key === 'smly_plus_first_order_enabled' ? true : $default )
		);
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'buyer@example.test', 9, 1 ) );
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 2 ); // already had one

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertCount( 0, $this->enqueued );
	}

	public function test_attribution_cookies_are_saved_to_order_meta(): void {
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_anon_sid'] = 'anon-xyz';
		$_COOKIE['smaily_rec_uid']  = 'visitor-abc';

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( 'anon-xyz', $order->get_meta( '_smaily_anon_session_id' ) );
		self::assertSame( 'visitor-abc', $order->get_meta( '_smaily_visitor_token' ) );
	}

	public function test_tenant_overridden_cookie_names_still_land_on_the_order(): void {
		// PRO-1902: the cookie names are tenant config (the beacon, LandingCapture
		// and the identity merge all resolve them from the engine config). A store
		// whose tenant renamed them must still get attribution stamped — and the
		// engine's DEFAULT names must not be read on such a store.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === RecEngineSettings::OPTION_CONFIG ) {
					return '{"session_cookie_name":"acme_sid","tracking_cookie_name":"acme_vt","rec_id_cookie_name":"acme_rec","context_cookie_name":"acme_ctx"}';
				}
				return $default;
			}
		);

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['acme_sid']        = 'anon-xyz';
		$_COOKIE['acme_vt']         = 'visitor-abc';
		$_COOKIE['acme_rec']        = 'rec-uuid-123';
		$_COOKIE['acme_ctx']        = 'newsletter';
		$_COOKIE['smaily_rec_uid']  = 'stale-default-name-value';

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( 'anon-xyz', $order->get_meta( '_smaily_anon_session_id' ) );
		self::assertSame( 'visitor-abc', $order->get_meta( '_smaily_visitor_token' ) );
		self::assertSame( 'rec-uuid-123', $order->get_meta( '_smaily_rec_id' ) );
		self::assertSame( 'newsletter', $order->get_meta( '_smaily_rec_ctx' ) );
	}

	public function test_oversized_attribution_cookies_are_not_stamped_onto_the_order(): void {
		// PRO-1896: a cookie planted by the pre-fix permissive JS writer (or a
		// crafted one) outlives the fixed bundle by its 30/365-day TTL, so the
		// order stamp caps it rather than forwarding it to the §5 wire.
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_rec_ctx'] = str_repeat( 'a', 65 );
		$_COOKIE['smaily_rec_uid'] = 'vt_' . str_repeat( 'b', 62 );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( '', $order->get_meta( '_smaily_rec_ctx' ) );
		self::assertSame( '', $order->get_meta( '_smaily_visitor_token' ) );
	}

	public function test_attribution_cookies_at_the_length_cap_still_ride_the_order(): void {
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$ctx                       = str_repeat( 'a', 64 );
		$vt                        = 'vt_' . str_repeat( 'b', 61 );
		$_COOKIE['smaily_rec_ctx'] = $ctx;
		$_COOKIE['smaily_rec_uid'] = $vt;

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( $ctx, $order->get_meta( '_smaily_rec_ctx' ) );
		self::assertSame( $vt, $order->get_meta( '_smaily_visitor_token' ) );
	}

	public function test_a_store_created_visitor_token_is_not_stamped_without_marketing_consent(): void {
		// PRO-3857 / contract §5: without marketing consent the store sends no
		// `vs_` token. The unit environment has no WP Consent API = no consent.
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_rec_uid'] = 'vs_0123456789ABCDEFabcdef';
		$_COOKIE['smaily_rec_id']  = 'rec-uuid-123';

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( '', $order->get_meta( '_smaily_visitor_token' ) );
		self::assertSame( 'rec-uuid-123', $order->get_meta( '_smaily_rec_id' ), 'The other attribution still rides the order.' );
	}

	public function test_a_store_created_visitor_token_is_stamped_with_marketing_consent(): void {
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_rec_uid'] = 'vs_0123456789ABCDEFabcdef';

		$handler = new class( $this->queue ) extends HookHandler {
			protected function marketing_consent_given(): bool {
				return true;
			}
		};
		$handler->on_checkout_order_processed( 100 );

		self::assertSame( 'vs_0123456789ABCDEFabcdef', $order->get_meta( '_smaily_visitor_token' ) );
	}

	public function test_an_engine_visitor_token_is_stamped_without_marketing_consent(): void {
		// F3-46: the engine's `vt_` token is attribution, consent-ungated.
		Functions\when( 'get_option' )->justReturn( false );

		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_rec_uid'] = 'vt_8f3k2aBz01';

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100 );

		self::assertSame( 'vt_8f3k2aBz01', $order->get_meta( '_smaily_visitor_token' ) );
	}

	/**
	 * PRO-3863: a guest whose browser holds a malformed visitor cookie gets a
	 * fresh store token at checkout (GuestVisitorToken). The attribution stamp
	 * runs on the same checkout hook, so the two callbacks may run in either
	 * order; the order must end up with the fresh token either way, never the
	 * malformed cookie. It holds because the token is written to `$_COOKIE`
	 * in the same request (a stamp after it copies the token) and the issuer
	 * writes the order meta itself (an issue after the stamp overwrites it).
	 *
	 * @dataProvider checkout_callback_orders
	 */
	public function test_a_fresh_guest_token_wins_over_a_malformed_cookie_in_any_hook_order( bool $classic, bool $stamp_first ): void {
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'wp_doing_cron' )->justReturn( false );
		Functions\when( 'is_user_logged_in' )->justReturn( false );

		$order = $this->fake_order( 100, 'guest@example.test', 0, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		$_COOKIE['smaily_rec_uid'] = 'not-a-token';

		$handler = new class( $this->queue ) extends HookHandler {
			protected function marketing_consent_given(): bool {
				return true;
			}
		};
		$cookies = new class( new FakeRecEngineSettings() ) extends LandingCapture {
			protected function headers_already_sent(): bool {
				return false; // PHPUnit's progress output makes the real one true.
			}

			protected function send_cookie( string $name, string $value, int $expires ): void {}
		};
		$issuer = new class( new FakeRecEngineSettings(), $cookies ) extends GuestVisitorToken {
			protected function marketing_consent_given(): bool {
				return true;
			}
		};

		$stamp = $classic
			? static function () use ( $handler ): void {
				$handler->on_checkout_order_processed( 100 );
			}
			: static function () use ( $handler, $order ): void {
				$handler->on_block_checkout_order_processed( $order );
			};
		$issue = $classic
			? static function () use ( $issuer ): void {
				$issuer->on_classic_checkout( 100 );
			}
			: static function () use ( $issuer, $order ): void {
				$issuer->on_block_checkout( $order );
			};

		if ( $stamp_first ) {
			$stamp();
			$issue();
		} else {
			$issue();
			$stamp();
		}

		$token = (string) $order->get_meta( '_smaily_visitor_token' );
		self::assertMatchesRegularExpression( '/^vs_[A-Za-z0-9]{22}$/', $token );
		self::assertSame( $_COOKIE['smaily_rec_uid'], $token, 'The order carries the token the guest received.' );
	}

	/**
	 * @return array<string, array{0: bool, 1: bool}>
	 */
	public static function checkout_callback_orders(): array {
		return array(
			'classic, stamp first' => array( true, true ),
			'classic, issue first' => array( true, false ),
			'block, stamp first'   => array( false, true ),
			'block, issue first'   => array( false, false ),
		);
	}

	public function test_block_checkout_stamps_rec_attribution_onto_order(): void {
		// F3-46 gap fix: block checkout never fires woocommerce_checkout_order_processed,
		// so the smaily_rec cookie must be stamped via the Store-API twin.
		$order                    = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		$_COOKIE['smaily_rec_id'] = 'rec-uuid-123';

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed( $order );

		self::assertSame( 'rec-uuid-123', $order->get_meta( '_smaily_rec_id' ) );
	}

	public function test_block_checkout_fires_automation_first_order_on_first_paid_order(): void {
		// PRO-1679: first-order was left on the classic hook when F3-46 carried
		// attribution across, so it never fired on a block-checkout store.
		$this->enable_first_order();
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'buyer@example.test', 9, 1 )
		);

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, $this->enqueued[0]['type'] );
		self::assertSame( 'buyer@example.test', $this->enqueued[0]['payload']['email'] );
		self::assertSame( '100', $this->enqueued[0]['payload']['fields']['order_id'] );
	}

	public function test_block_checkout_skips_automation_first_order_on_second_order(): void {
		$this->enable_first_order();
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 2 );

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'buyer@example.test', 9, 1 )
		);

		self::assertSame( array(), $this->enqueued );
	}

	public function test_block_checkout_skips_automation_first_order_for_a_guest(): void {
		// Guests have no order history to compare against — unchanged from the
		// classic path (is_first_order() bails on customer_id 0).
		$this->enable_first_order();

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'guest@example.test', 0, 1 )
		);

		self::assertSame( array(), $this->enqueued );
	}

	public function test_block_checkout_skips_automation_first_order_when_disabled(): void {
		// Default get_option stub: smly_plus_first_order_enabled = false.
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'buyer@example.test', 9, 1 )
		);

		self::assertSame( array(), $this->enqueued );
	}

	public function test_first_order_enqueues_once_when_both_checkout_hooks_fire(): void {
		// A store where both the classic and the Store-API hook run for one
		// order must still enqueue a single automation row — both fire in the
		// same request, so the per-request dedupe caps it.
		$this->enable_first_order();
		$order = $this->fake_order( 100, 'buyer@example.test', 9, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'wc_get_customer_order_count' )->justReturn( 1 );

		$handler = new HookHandler( $this->queue );
		$handler->on_checkout_order_processed( 100 );
		$handler->on_block_checkout_order_processed( $order );

		self::assertCount( 1, $this->enqueued );
		self::assertSame( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, $this->enqueued[0]['type'] );
	}

	public function test_purchase_marks_the_contact_when_the_plugin_reminded_this_shopper(): void {
		// PRO-1723: the marker is what lets the merchant's Smaily workflow
		// stop the follow-up letters once the shopper has bought.
		$this->delivered[] = CartFlusher::EVENT_TYPE . '|guest@example.test';
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'guest@example.test', 0, 1 ) );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, array() );

		$marker = $this->find_enqueued( 'order:100:cart-purchase' );
		self::assertNotNull( $marker, 'A reminded shopper who buys must have the purchase written to their contact.' );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $marker['type'], 'The marker is a contact update — it must not trigger an automation.' );
		self::assertSame( 'guest@example.test', $marker['payload']['email'] );
		self::assertMatchesRegularExpression(
			'/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
			$marker['payload']['fields'][ AutomationMarker::FIELD_ABANDONED_CART_PURCHASED ]
		);
		self::assertSame(
			array( AutomationMarker::FIELD_ABANDONED_CART_PURCHASED ),
			array_keys( $marker['payload']['fields'] ),
			'Only the purchase marker rides — the reminder\'s product fields belong to the reminder send (PRO-1680).'
		);
		self::assertArrayNotHasKey( 'is_unsubscribed', $marker['payload'], 'The marker never sends a subscription status (CON-196).' );
	}

	public function test_block_checkout_purchase_marks_the_contact_too(): void {
		$this->delivered[] = CartFlusher::EVENT_TYPE . '|guest@example.test';

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'guest@example.test', 0, 1 )
		);

		$marker = $this->find_enqueued( 'order:100:cart-purchase' );
		self::assertNotNull( $marker, 'Block checkout is the WooCommerce default — the marker must fire there too.' );
		self::assertSame( 'guest@example.test', $marker['payload']['email'] );
	}

	public function test_purchase_without_a_reminder_writes_no_marker(): void {
		// Nothing was ever sent to this shopper, so nothing may be written —
		// the feature must never create a contact of its own.
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'guest@example.test', 0, 1 ) );

		$handler = new HookHandler( $this->queue );
		$handler->on_checkout_order_processed( 100, array() );
		$handler->on_block_checkout_order_processed( $this->fake_order( 101, 'guest@example.test', 0, 1 ) );

		self::assertNull( $this->find_enqueued( 'order:100:cart-purchase' ) );
		self::assertNull( $this->find_enqueued( 'order:101:cart-purchase' ) );
	}

	public function test_purchase_cancels_a_reminder_still_queued_for_the_shopper(): void {
		// The sweeper enqueues up to a minute before the CartFlusher drains,
		// so a purchase inside that window must withdraw the queued reminder.
		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'guest@example.test', 0, 1 )
		);

		self::assertSame(
			array(
				array(
					'type'  => CartFlusher::EVENT_TYPE,
					'email' => 'guest@example.test',
				),
			),
			$this->cancelled
		);
	}

	public function test_purchase_marks_the_account_address_a_registered_shopper_was_reminded_at(): void {
		// The cart tracker records a logged-in shopper's ACCOUNT address, which
		// WooCommerce lets differ from the address they check out with — the
		// marker has to reach the contact the reminder went to.
		$this->delivered[] = CartFlusher::EVENT_TYPE . '|account@example.test';
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 9, 'account@example.test', 'A', 'B' ) );

		( new HookHandler( $this->queue ) )->on_block_checkout_order_processed(
			$this->fake_order( 100, 'billing@example.test', 9, 1 )
		);

		$marker = $this->find_enqueued( 'order:100:cart-purchase' );
		self::assertNotNull( $marker );
		self::assertSame( 'account@example.test', $marker['payload']['email'] );
		self::assertSame(
			array( 'billing@example.test', 'account@example.test' ),
			array_column( $this->cancelled, 'email' ),
			'Both addresses the buyer could have been reminded at are cleared of queued reminders.'
		);
	}

	public function test_checkout_order_syncs_guest_email_in_legitimate_interest(): void {
		// F3-48 F1: the order path is what makes guests + checkout-opt-in work.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return ContactSyncMode::MODE_LEGITIMATE_INTEREST;
				}
				if ( $key === ContactSyncMode::OPTION_INCLUDE_GUESTS ) {
					return '1';
				}
				return $default;
			}
		);
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'guest@example.test', 0, 1 ) );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, array() );

		$contact = $this->find_enqueued( 'order:100' );
		self::assertNotNull( $contact, 'A guest order must enqueue a contact.sync under legit interest + include_guests.' );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $contact['type'] );
		self::assertSame( 'guest@example.test', $contact['payload']['email'] );
		// Enriched with the order's billing name (not email-only).
		self::assertSame( 'Guest', $contact['payload']['fields']['first_name'] );
		self::assertSame( 'Buyer', $contact['payload']['fields']['last_name'] );
		self::assertArrayNotHasKey( 'is_unsubscribed', $contact['payload'], 'Legit interest leaves consent to Smaily.' );
	}

	/**
	 * @dataProvider provide_customer_id
	 */
	public function test_a_legitimate_interest_checkout_tick_subscribes( int $customer_id ): void {
		// CON-442: a tick under legitimate interest is sent as subscribed —
		// a guest's and a registered buyer's, whose account sync sends none.
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST, array( 'smly_plus_welcome_enabled' => false ) );
		$this->known_users( $this->fake_user( 49, 'shopper@example.test', '', '' ) );
		$order = $this->fake_order( 100, 'shopper@example.test', $customer_id, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, $this->posted( 'shopper@example.test', 1 ), $order );

		$contact = $this->find_enqueued( 'order:100' );
		self::assertNotNull( $contact );
		self::assertSame( 'shopper@example.test', $contact['payload']['email'] );
		self::assertSame( 0, $contact['payload']['is_unsubscribed'] );
	}

	/**
	 * @return array<string, array{0: int}>
	 */
	public function provide_customer_id(): array {
		return array(
			'guest'      => array( 0 ),
			'registered' => array( 49 ),
		);
	}

	public function test_a_legitimate_interest_registered_buyer_without_a_tick_is_left_to_the_account_sync(): void {
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST, array( 'smly_plus_welcome_enabled' => false ) );
		$this->known_users( $this->fake_user( 49, 'shopper@example.test', '', '' ) );
		$order = $this->fake_order( 100, 'shopper@example.test', 49, 1 );
		Functions\when( 'wc_get_order' )->justReturn( $order );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, $this->posted( 'shopper@example.test', '' ), $order );

		self::assertNull( $this->find_enqueued( 'order:100' ) );
	}

	public function test_checkout_order_skips_guest_in_default_consent_mode(): void {
		// Default consent + include_guests off → guests are not synced.
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'guest@example.test', 0, 1 ) );

		( new HookHandler( $this->queue ) )->on_checkout_order_processed( 100, array() );

		self::assertNull( $this->find_enqueued( 'order:100' ) );
	}

	public function test_block_checkout_optin_syncs_with_subscribe_in_checkout_mode(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' || $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return ContactSyncMode::MODE_CHECKOUT_OPTIN;
				}
				return $default;
			}
		);

		$order   = $this->fake_order( 100, 'guest@example.test', 0, 1 );
		$request = array( 'extensions' => array( 'smaily-checkout-optin' => array( 'user_newsletter' => true ) ) );

		$handler = new HookHandler( $this->queue );
		$handler->on_checkout_block_optin( $order, $request );
		self::assertNull( $this->find_enqueued( 'order:100' ), 'The request hook only records the tick (CON-439).' );

		$handler->on_block_checkout_order_processed( $order );

		$contact = $this->find_enqueued( 'order:100' );
		self::assertNotNull( $contact );
		self::assertSame( 0, $contact['payload']['is_unsubscribed'], 'A checkout opt-in subscribes.' );
	}

	// ------------------------------------------------------------------
	// PRO-3406: a registered buyer's newsletter tick becomes the store's
	// consent record (user_newsletter = 1), and writing it sends the contact
	// to Smaily subscribed. Each case drives Profile_Settings' real callbacks
	// and HookHandler's real hooks in the order WooCommerce fires them, with
	// the user-meta store wired to the real consent handler the way WordPress
	// fires `add_user_meta` / `update_user_meta` (see wire_user_meta()).
	// ------------------------------------------------------------------

	public function test_consent_mode_logged_in_classic_checkout_tick_subscribes(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 42, 'shopper@example.test', 'Test', 'Shopper' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 100, 'shopper@example.test', 42, 1 ) );
		$posted = array(
			'billing_email'   => 'shopper@example.test',
			'user_newsletter' => 1,
		);

		// WC_Checkout::process_customer() → woocommerce_checkout_update_user_meta( $customer_id, $data ),
		// then woocommerce_checkout_order_processed( $order_id, $posted_data, $order ).
		( new Profile_Settings() )->smaily_save_checkout_newsletter_optin( 42, $posted );
		$handler->on_checkout_order_processed( 100, $posted );

		self::assertSame( array( 42 => array( 'user_newsletter' => '1' ) ), $this->user_meta, 'The tick is saved as the store\'s consent record.' );
		$this->assert_subscribed_once( '42:consent', 'shopper@example.test' );
	}

	public function test_consent_mode_classic_checkout_account_creation_tick_subscribes(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 43, 'new.shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 101, 'new.shopper@example.test', 43, 1 ) );
		// The checkout carries the checkout nonce, not the registration one.
		$_POST    = array(
			'woocommerce-process-checkout-nonce' => 'checkout-nonce',
			'user_newsletter'                    => '1',
		);
		$posted   = array(
			'billing_email'   => 'new.shopper@example.test',
			'user_newsletter' => 1,
		);
		$settings = new Profile_Settings();

		// wc_create_new_customer(): user_register, then woocommerce_created_customer;
		// then process_customer() fires woocommerce_checkout_update_user_meta.
		$handler->on_user_register( 43 );
		$handler->on_woocommerce_created_customer( 43 );
		$settings->smaily_save_registration_newsletter_optin( 43 );
		self::assertSame( array(), $this->user_meta, 'The registration callback must not act on a checkout request.' );

		$settings->smaily_save_checkout_newsletter_optin( 43, $posted );
		$handler->on_checkout_order_processed( 101, $posted );

		self::assertSame( array( 43 => array( 'user_newsletter' => '1' ) ), $this->user_meta );
		$this->assert_subscribed_once( '43:consent', 'new.shopper@example.test' );
	}

	public function test_consent_mode_my_account_registration_tick_subscribes(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 44, 'registrant@example.test', '', '' ) );
		$_POST = array(
			'woocommerce-register-nonce' => 'register-nonce',
			'register'                   => 'Register',
			'email'                      => 'registrant@example.test',
			'user_newsletter'            => '1',
		);

		// WC_Form_Handler::process_registration() → wc_create_new_customer().
		$handler->on_user_register( 44 );
		( new Profile_Settings() )->smaily_save_registration_newsletter_optin( 44 );
		$handler->on_woocommerce_created_customer( 44 );

		self::assertSame( array( 44 => array( 'user_newsletter' => '1' ) ), $this->user_meta );
		$this->assert_subscribed_once( '44:consent', 'registrant@example.test' );
	}

	public function test_registration_tick_without_the_registration_nonce_writes_nothing(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$this->wire_user_meta( new HookHandler( $this->queue ) );
		$_POST = array(
			'woocommerce-register-nonce' => 'forged',
			'user_newsletter'            => '1',
		);

		( new Profile_Settings() )->smaily_save_registration_newsletter_optin( 44 );

		self::assertSame( array(), $this->user_meta );
		self::assertSame( array(), $this->enqueued );
	}

	public function test_consent_mode_logged_in_block_checkout_tick_subscribes(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 45, 'shopper@example.test', '', '' ) );
		$order = $this->fake_order( 102, 'shopper@example.test', 45, 1 );

		// Store API: update_order_from_request → …_update_order_from_request( $order, $request ),
		// then …_checkout_order_processed( $order ).
		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( '1', $order->get_meta( HookHandler::ORDER_META_NEWSLETTER_OPTIN ), 'The tick stays on the order as evidence.' );
		self::assertSame( array( 45 => array( 'user_newsletter' => '1' ) ), $this->user_meta );
		$this->assert_subscribed_once( '45:consent', 'shopper@example.test' );
	}

	public function test_consent_mode_block_checkout_account_creation_tick_subscribes(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 46, 'new.shopper@example.test', '', '' ) );
		$order = $this->fake_order( 103, 'new.shopper@example.test', 0, 1 );

		// The request hook runs while the order is still a guest's …
		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		self::assertSame( array(), $this->user_meta );

		// … process_customer() creates the account and sets the customer id …
		$handler->on_user_register( 46 );
		$handler->on_woocommerce_created_customer( 46 );
		$order->set_customer_id( 46 );

		// … and only then does the processed hook fire.
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( array( 46 => array( 'user_newsletter' => '1' ) ), $this->user_meta );
		$this->assert_subscribed_once( '46:consent', 'new.shopper@example.test' );
	}

	public function test_an_unticked_box_records_nothing_and_subscribes_no_one(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 47, 'shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 104, 'shopper@example.test', 47, 1 ) );
		$settings = new Profile_Settings();

		// Classic checkout: WooCommerce posts '' for an unticked checkbox.
		$posted = array(
			'billing_email'   => 'shopper@example.test',
			'user_newsletter' => '',
		);
		$settings->smaily_save_checkout_newsletter_optin( 47, $posted );
		$handler->on_checkout_order_processed( 104, $posted );

		// My Account registration: an unticked box is simply absent.
		$_POST = array( 'woocommerce-register-nonce' => 'register-nonce' );
		$settings->smaily_save_registration_newsletter_optin( 47 );

		// Block checkout.
		$order = $this->fake_order( 105, 'shopper@example.test', 47, 1 );
		$handler->on_checkout_block_optin( $order, $this->block_request( false ) );
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( array(), $this->user_meta, 'Nothing is recorded — and never a 0: an unticked box is not an opt-out.' );
		self::assertSame( array(), $this->enqueued, 'No subscription (and no unsubscribe) is sent.' );
		self::assertSame( '', $order->get_meta( HookHandler::ORDER_META_NEWSLETTER_OPTIN ) );
	}

	public function test_an_unticked_resubmission_clears_an_earlier_tick_on_the_order(): void {
		// A failed-payment retry updates the same order: only the final choice counts.
		$this->optin_options( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$order = $this->fake_order( 106, 'shopper@example.test', 48, 1 );

		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		$handler->on_checkout_block_optin( $order, $this->block_request( false ) );
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( '', $order->get_meta( HookHandler::ORDER_META_NEWSLETTER_OPTIN ) );
		self::assertSame( array(), $this->user_meta );
	}

	/**
	 * @dataProvider provide_modes_without_a_consent_record
	 */
	public function test_other_modes_are_unaffected_by_the_tick( string $mode ): void {
		$this->optin_options( $mode );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		Functions\when( 'get_userdata' )->justReturn( $this->fake_user( 49, 'shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 107, 'shopper@example.test', 49, 1 ) );
		$settings = new Profile_Settings();
		$posted   = array(
			'billing_email'   => 'shopper@example.test',
			'user_newsletter' => 1,
		);

		$settings->smaily_save_checkout_newsletter_optin( 49, $posted );
		$handler->on_checkout_order_processed( 107, $posted );

		$_POST = array(
			'woocommerce-register-nonce' => 'register-nonce',
			'user_newsletter'            => '1',
		);
		$settings->smaily_save_registration_newsletter_optin( 49 );

		$order = $this->fake_order( 108, 'shopper@example.test', 49, 1 );
		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( array(), $this->user_meta, 'No consent record is written outside consent mode.' );
		self::assertSame(
			array(),
			array_values( array_filter( array_column( $this->enqueued, 'entity_id' ), static fn ( string $id ): bool => str_ends_with( $id, ':consent' ) ) ),
			'No consent event — the order path answers exactly as it did before PRO-3406.'
		);
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function provide_modes_without_a_consent_record(): array {
		return array(
			'legitimate interest' => array( ContactSyncMode::MODE_LEGITIMATE_INTEREST ),
			'checkout only'       => array( ContactSyncMode::MODE_CHECKOUT_OPTIN ),
		);
	}

	public function test_a_tick_before_the_wizard_is_finished_is_left_to_the_legacy_sync(): void {
		$this->optin_options( ContactSyncMode::MODE_CONSENT, false );
		$this->wire_user_meta( new HookHandler( $this->queue ) );

		( new Profile_Settings() )->smaily_save_checkout_newsletter_optin( 50, array( 'user_newsletter' => 1 ) );

		self::assertSame( array(), $this->user_meta );
	}

	public function test_profile_settings_binds_the_optin_callbacks_to_the_woocommerce_hooks(): void {
		$settings = new Profile_Settings();

		$settings->register_hooks();

		self::assertSame( 10, has_action( 'woocommerce_checkout_update_user_meta', array( $settings, 'smaily_save_checkout_newsletter_optin' ) ) );
		self::assertSame( 10, has_action( 'woocommerce_created_customer', array( $settings, 'smaily_save_registration_newsletter_optin' ) ) );
	}

	// ------------------------------------------------------------------
	// PRO-4093: the welcome follows the shopper's own marketing opt-in in the
	// store, within what contact sync sends. Each case drives the real
	// callbacks in the order WooCommerce fires them (as the PRO-3406 cases do).
	// ------------------------------------------------------------------

	public function test_consent_mode_checkout_account_creation_tick_welcomes_once(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 43, 'new.shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 101, 'new.shopper@example.test', 43, 1 ) );

		$this->drive_classic_checkout( $handler, 43, 101, 'new.shopper@example.test', true );

		$this->assert_welcomed( array( '43' => 'new.shopper@example.test' ) );
		$this->assert_welcome_follows_the_subscribe( '43:consent' );
	}

	public function test_consent_mode_registration_tick_welcomes(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 44, 'registrant@example.test', '', '' ) );

		$this->drive_registration( $handler, 44 );

		$this->assert_welcomed( array( '44' => 'registrant@example.test' ) );
		$this->assert_welcome_follows_the_subscribe( '44:consent' );
	}

	public function test_consent_mode_block_checkout_account_creation_tick_welcomes_once(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 46, 'new.shopper@example.test', '', '' ) );

		$this->drive_block_checkout( $handler, 46, 103, 'new.shopper@example.test', true );

		$this->assert_welcomed( array( '46' => 'new.shopper@example.test' ) );
	}

	public function test_consent_mode_my_account_tick_welcomes(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 47, 'shopper@example.test', '', '' ) );

		$this->drive_my_account( 47, '1' );

		$this->assert_welcomed( array( '47' => 'shopper@example.test' ) );
		$this->assert_welcome_follows_the_subscribe( '47:consent' );
	}

	public function test_an_opt_in_recorded_by_staff_or_an_import_sends_no_welcome(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users(
			$this->fake_user( 51, 'staff.added@example.test', '', '' ),
			$this->fake_user( 52, 'imported@example.test', '', '' )
		);

		// Staff tick the box on Users → Edit user in wp-admin.
		Functions\when( 'is_admin' )->justReturn( true );
		Functions\when( 'is_account_page' )->justReturn( false );
		Functions\when( 'is_checkout' )->justReturn( false );
		$_REQUEST = array( '_wpnonce' => 'admin-nonce' );
		$_POST    = array( 'user_newsletter' => '1' );
		( new Profile_Settings() )->smaily_save_account_fields( 51 );

		// An import writes the consent record directly.
		update_user_meta( 52, 'user_newsletter', '1' );

		self::assertNotNull( $this->find_enqueued( '51:consent' ), 'The staff-recorded opt-in still reaches Smaily as a consent change.' );
		self::assertNotNull( $this->find_enqueued( '52:consent' ), 'So does the imported one.' );
		self::assertSame( array(), $this->welcomes(), 'Only the shopper\'s own opt-in in the store starts the welcome.' );
	}

	public function test_consent_mode_a_resubscription_in_the_store_welcomes_again(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 44, 'registrant@example.test', '', '' ) );

		$this->drive_registration( $handler, 44 );

		// Later the shopper unsubscribes in Smaily; the reconciler mirrors it.
		HookHandler::reset_seen();
		ContactReconciler::run_suppressed(
			static function (): void {
				update_user_meta( 44, 'user_newsletter', 0 );
			}
		);

		// Another request: they tick the box at checkout again.
		HookHandler::reset_seen();
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 109, 'registrant@example.test', 44, 1 ) );
		$this->drive_classic_checkout( $handler, 44, 109, 'registrant@example.test', false );

		self::assertCount( 2, $this->welcomes(), 'A re-subscription in the store starts the welcome again.' );
	}

	public function test_consent_mode_a_tick_by_a_subscribed_customer_sends_no_second_welcome(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 45, 'shopper@example.test', '', '' ) );
		$this->user_meta[45]['user_newsletter'] = '1';

		$this->drive_block_checkout( $handler, 45, 102, 'shopper@example.test', false );

		self::assertSame( array(), $this->welcomes(), 'Already subscribed — the store records no new opt-in, so no welcome.' );
	}

	public function test_consent_mode_guest_checkout_tick_welcomes_with_the_guest_switch_off(): void {
		// A guest's tick always reaches Smaily (CON-439), so the welcome follows it.
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		$handler->on_checkout_order_processed( 110, $this->posted( 'guest@example.test', 1 ), $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		$this->assert_welcomed( array( 'order:110' => 'guest@example.test' ) );
	}

	public function test_consent_mode_guest_who_did_not_tick_gets_no_welcome_even_with_the_switch_stored_on(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT, array( ContactSyncMode::OPTION_INCLUDE_GUESTS => '1' ) );
		$handler = new HookHandler( $this->queue );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		$handler->on_checkout_order_processed( 110, $this->posted( 'guest@example.test', '' ), $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		self::assertSame( array(), $this->welcomes() );
		self::assertNull( $this->find_enqueued( 'order:110' ), 'Consent never sends a guest who did not tick.' );
	}

	public function test_legitimate_interest_checkout_tick_welcomes_every_time(): void {
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 49, 'shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 107, 'shopper@example.test', 49, 1 ) );

		$this->drive_classic_checkout( $handler, 49, 107, 'shopper@example.test', false );
		$this->assert_welcomed( array( '49' => 'shopper@example.test' ) );

		// A later order, ticked again: the store keeps no record to tell a
		// repeat from a first opt-in, so the welcome starts again (Erkki).
		HookHandler::reset_seen();
		$this->drive_block_checkout( $handler, 49, 108, 'shopper@example.test', false );

		self::assertCount( 2, $this->welcomes() );
		self::assertSame( array(), $this->user_meta, 'Still no consent record outside consent mode (PRO-3406).' );
	}

	public function test_legitimate_interest_registration_and_my_account_ticks_welcome(): void {
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users(
			$this->fake_user( 44, 'registrant@example.test', '', '' ),
			$this->fake_user( 47, 'shopper@example.test', '', '' )
		);

		$this->drive_registration( $handler, 44 );
		$this->drive_my_account( 47, '1' );

		$this->assert_welcomed(
			array(
				'44' => 'registrant@example.test',
				'47' => 'shopper@example.test',
			)
		);
	}

	/**
	 * CON-520: the shopper's own tick in the store forgets an unsubscribe the
	 * store remembers from Smaily, and — where contact sync sends the
	 * contact without a status — subscribes them again, welcome or not.
	 */
	public function test_a_my_account_tick_forgets_a_smaily_unsubscribe_and_subscribes_again(): void {
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST, array( 'smly_plus_welcome_enabled' => false ) );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->remembered( $this->fake_user( 47, 'shopper@example.test', '', '' ) );

		$this->drive_my_account( 47, '1' );

		self::assertArrayNotHasKey( OptOutMemory::USER_META, $this->user_meta[47] );
		$this->assert_subscribed_once( '47:consent', 'shopper@example.test' );
	}

	public function test_a_registration_tick_forgets_a_smaily_unsubscribe_and_subscribes_again(): void {
		$this->welcome_store( ContactSyncMode::MODE_LEGITIMATE_INTEREST, array( 'smly_plus_welcome_enabled' => false ) );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->remembered( $this->fake_user( 44, 'registrant@example.test', '', '' ) );

		$this->drive_registration( $handler, 44 );

		self::assertArrayNotHasKey( OptOutMemory::USER_META, $this->user_meta[44] );
		$this->assert_subscribed_once( '44:consent', 'registrant@example.test' );
	}

	public function test_a_staff_edit_of_the_newsletter_field_keeps_a_smaily_unsubscribe(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->remembered( $this->fake_user( 47, 'shopper@example.test', '', '' ) );

		// Outside run_as_storefront_optin(): wp-admin's user screen, or an import.
		update_user_meta( 47, 'user_newsletter', '1' );

		self::assertSame( 1700000000, $this->user_meta[47][ OptOutMemory::USER_META ] );
		self::assertSame( array(), $this->welcomes() );
	}

	public function test_checkout_only_mode_welcomes_every_tick_and_subscribes_an_account_tick_itself(): void {
		$this->welcome_store( ContactSyncMode::MODE_CHECKOUT_OPTIN );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users(
			$this->fake_user( 43, 'new.shopper@example.test', '', '' ),
			$this->fake_user( 44, 'registrant@example.test', '', '' ),
			$this->fake_user( 47, 'shopper@example.test', '', '' )
		);
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 111, 'guest@example.test', 0, 1 ) );

		// Accounts are not contacts in this mode, so a My Account opt-in
		// writes the contact itself before its welcome (CON-510).
		$this->drive_registration( $handler, 44 );
		$this->drive_my_account( 47, '1' );
		$this->assert_welcome_follows_the_subscribe( '44:consent' );
		self::assertSame( 0, $this->find_enqueued( '47:consent' )['payload']['is_unsubscribed'] );

		// A guest's classic-checkout tick …
		$handler->on_checkout_order_processed( 111, $this->posted( 'guest@example.test', 1 ), $this->fake_order( 111, 'guest@example.test', 0, 1 ) );
		// … and an account created at a block checkout with the box ticked.
		$this->drive_block_checkout( $handler, 43, 112, 'new.shopper@example.test', true );

		$this->assert_welcomed(
			array(
				'44'        => 'registrant@example.test',
				'47'        => 'shopper@example.test',
				'order:111' => 'guest@example.test',
				'43'        => 'new.shopper@example.test',
			)
		);
		self::assertNull( $this->find_enqueued( '43:consent' ), 'The order path sends a checkout tick in this mode; the welcome writes nothing more.' );
	}

	/**
	 * @dataProvider provide_every_mode
	 */
	public function test_contact_sync_switched_off_still_welcomes_every_storefront_tick( string $mode ): void {
		// CON-510: the welcome follows the shopper's own tick. Contact sync
		// sends nothing, so each tick writes its contact first: subscribed,
		// with its language, to the language's account.
		$this->welcome_store(
			$mode,
			array(
				ContactSyncMode::OPTION_SYNC_ENABLED   => '',
				ContactSyncMode::OPTION_INCLUDE_GUESTS => '1',
			)
		);
		$this->drive_every_storefront_optin();

		$this->assert_welcomed(
			array(
				'43'        => 'new.shopper@example.test',
				'44'        => 'registrant@example.test',
				'46'        => 'block.shopper@example.test',
				'47'        => 'shopper@example.test',
				'order:113' => 'guest@example.test',
				'order:114' => 'block.guest@example.test',
			)
		);
		$rows = array_map( static fn ( array $row ): string => $row['type'] . '|' . $row['entity_id'], $this->enqueued );
		foreach ( array( '43', '44', '46', '47', 'order:113', 'order:114' ) as $entity_id ) {
			$subscribe = ctype_digit( $entity_id ) ? $entity_id . ':consent' : $entity_id;
			self::assertSame(
				array_search( HookHandler::EVENT_AUTOMATION_WELCOME . '|' . $entity_id, $rows, true ) - 1,
				array_search( HookHandler::EVENT_CONTACT_SYNC . '|' . $subscribe, $rows, true ),
				'The contact write comes right before its welcome.'
			);
			$row = $this->find_enqueued( $subscribe );
			self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $row['type'] );
			self::assertSame( 0, $row['payload']['is_unsubscribed'], "The tick subscribes ({$entity_id})." );
			self::assertSame( 'et', $row['payload']['language'], 'The language reaches the contact before the welcome starts.' );
			self::assertSame( array(), $row['payload']['fields'] );
		}
		foreach ( $this->welcomes() as $welcome ) {
			self::assertTrue( $welcome['payload']['force_opt_in'], 'A tick is new consent, as a form signup is.' );
		}
		self::assertCount( 12, $this->enqueued, 'One subscribe and one welcome per tick, nothing else.' );
	}

	public function test_an_unticked_checkout_or_a_plain_account_with_contact_sync_off_starts_nothing(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT, array( ContactSyncMode::OPTION_SYNC_ENABLED => '' ) );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 43, 'new.shopper@example.test', '', '' ) );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 113, 'guest@example.test', 0, 1 ) );

		$handler->on_user_register( 43 );
		$handler->on_woocommerce_created_customer( 43 );
		$handler->on_checkout_order_processed( 113, $this->posted( 'guest@example.test', '' ), $this->fake_order( 113, 'guest@example.test', 0, 1 ) );
		$order = $this->fake_order( 114, 'block.guest@example.test', 0, 1 );
		$handler->on_checkout_block_optin( $order, $this->block_request( false ) );
		$handler->on_block_checkout_order_processed( $order );

		self::assertSame( array(), $this->enqueued );
	}

	/**
	 * @dataProvider provide_every_mode
	 */
	public function test_welcome_switched_off_sends_no_welcome( string $mode ): void {
		$this->welcome_store(
			$mode,
			array(
				'smly_plus_welcome_enabled'            => false,
				ContactSyncMode::OPTION_INCLUDE_GUESTS => '1',
			)
		);
		$this->assert_no_storefront_optin_welcomes();
	}

	public function test_the_welcome_payload_carries_the_run_marker_and_the_contact_sync_does_not(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 44, 'registrant@example.test', '', '' ) );

		$this->drive_registration( $handler, 44 );

		// PRO-1681: the welcome run marks the contact; a contact sync never does.
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $this->welcomes()[0]['payload']['fields']['welcome_automation_at'] );
		self::assertArrayNotHasKey( 'welcome_automation_at', $this->find_enqueued( '44:consent' )['payload']['fields'] );
	}

	public function test_the_welcome_carries_the_common_email_parameters_whatever_the_field_selection(): void {
		// CON-495: the names ride the welcome even when the merchant's contact
		// sync selection leaves them out; a name the account lacks is left out,
		// so Smaily keeps the name it holds.
		$this->welcome_store( ContactSyncMode::MODE_CONSENT, array( SubscriberPayloadBuilder::OPTION_SYNC_FIELDS => array( 'customer_id' ) ) );
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users( $this->fake_user( 44, 'registrant@example.test', 'Mari', '' ) );

		$this->drive_registration( $handler, 44 );

		$fields = $this->welcomes()[0]['payload']['fields'];
		self::assertSame( 'Mari', $fields['first_name'] );
		self::assertArrayNotHasKey( 'last_name', $fields, 'A contact field the store does not know is left out.' );
		self::assertSame( 'Kass & Koer', $fields['store_name'] );
		self::assertSame( 'https://shop.example.test', $fields['store_url'] );
		self::assertSame( '', $fields['welcome_coupon_code'], 'Empty until the flusher issues a code.' );
		self::assertSame( '', $fields['welcome_coupon_expires_at'] );
		self::assertSame( '44', $fields['customer_id'], 'The merchant\'s selected fields still ride along.' );
		self::assertArrayNotHasKey( 'first_name', $this->find_enqueued( '44:consent' )['payload']['fields'], 'Contact sync itself keeps the merchant\'s selection.' );
	}

	public function test_a_guests_welcome_carries_the_common_email_parameters(): void {
		$this->welcome_store( ContactSyncMode::MODE_CONSENT );
		$handler = new HookHandler( $this->queue );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		$handler->on_checkout_order_processed( 110, $this->posted( 'guest@example.test', 1 ), $this->fake_order( 110, 'guest@example.test', 0, 1 ) );

		$fields = $this->welcomes()[0]['payload']['fields'];
		self::assertSame( 'Guest', $fields['first_name'] );
		self::assertSame( 'Buyer', $fields['last_name'] );
		self::assertSame( 'Kass & Koer', $fields['store_name'] );
		self::assertSame( 'https://shop.example.test', $fields['store_url'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fields['welcome_automation_at'] );
		self::assertSame( '', $fields['welcome_coupon_code'] );
		self::assertSame( '', $fields['welcome_coupon_expires_at'] );
	}

	/** Every storefront opt-in path, in every mode — none may start the welcome. */
	private function assert_no_storefront_optin_welcomes(): void {
		$this->drive_every_storefront_optin();

		self::assertSame( array(), $this->welcomes() );
	}

	/** Each storefront tick once: classic and block checkout (account and guest), registration, My Account. */
	private function drive_every_storefront_optin(): void {
		$handler = new HookHandler( $this->queue );
		$this->wire_user_meta( $handler );
		$this->known_users(
			$this->fake_user( 43, 'new.shopper@example.test', '', '' ),
			$this->fake_user( 44, 'registrant@example.test', '', '' ),
			$this->fake_user( 46, 'block.shopper@example.test', '', '' ),
			$this->fake_user( 47, 'shopper@example.test', '', '' )
		);
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 101, 'new.shopper@example.test', 43, 1 ) );

		$this->drive_classic_checkout( $handler, 43, 101, 'new.shopper@example.test', true );
		$this->drive_registration( $handler, 44 );
		$this->drive_block_checkout( $handler, 46, 103, 'block.shopper@example.test', true );
		$this->drive_my_account( 47, '1' );
		Functions\when( 'wc_get_order' )->justReturn( $this->fake_order( 113, 'guest@example.test', 0, 1 ) );
		$handler->on_checkout_order_processed( 113, $this->posted( 'guest@example.test', 1 ), $this->fake_order( 113, 'guest@example.test', 0, 1 ) );
		$this->drive_block_checkout( $handler, 0, 114, 'block.guest@example.test', false );
	}

	/**
	 * Classic checkout as WooCommerce fires it: for a new account
	 * wc_create_new_customer() (user_register, woocommerce_created_customer),
	 * then woocommerce_checkout_update_user_meta, then
	 * woocommerce_checkout_order_processed — the box ticked.
	 */
	private function drive_classic_checkout( HookHandler $handler, int $user_id, int $order_id, string $email, bool $new_account ): void {
		$settings = new Profile_Settings();
		$posted   = $this->posted( $email, 1 );
		$_POST    = array(
			'woocommerce-process-checkout-nonce' => 'checkout-nonce',
			'user_newsletter'                    => '1',
		);
		if ( $new_account ) {
			$handler->on_user_register( $user_id );
			$settings->smaily_save_registration_newsletter_optin( $user_id );
			$handler->on_woocommerce_created_customer( $user_id );
		}
		$settings->smaily_save_checkout_newsletter_optin( $user_id, $posted );
		$handler->on_checkout_order_processed( $order_id, $posted, $this->fake_order( $order_id, $email, $user_id, 1 ) );
	}

	/** My Account registration with the box ticked (WC_Form_Handler::process_registration). */
	private function drive_registration( HookHandler $handler, int $user_id ): void {
		$_POST = array(
			'woocommerce-register-nonce' => 'register-nonce',
			'register'                   => 'Register',
			'user_newsletter'            => '1',
		);
		$handler->on_user_register( $user_id );
		// Profile_Settings' callback runs first: HookHandler listens at a later priority.
		( new Profile_Settings() )->smaily_save_registration_newsletter_optin( $user_id );
		$handler->on_woocommerce_created_customer( $user_id );
	}

	/**
	 * Block checkout with the box ticked: the request hook while the order is
	 * still a guest's, the account (if any) created, then the processed hook.
	 */
	private function drive_block_checkout( HookHandler $handler, int $user_id, int $order_id, string $email, bool $new_account ): void {
		$order = $this->fake_order( $order_id, $email, $new_account ? 0 : $user_id, 1 );
		$handler->on_checkout_block_optin( $order, $this->block_request( true ) );
		if ( $new_account ) {
			$handler->on_user_register( $user_id );
			$handler->on_woocommerce_created_customer( $user_id );
			$order->set_customer_id( $user_id );
		}
		$handler->on_block_checkout_order_processed( $order );
	}

	/** My Account → Account details saved by the logged-in shopper (woocommerce_save_account_details). */
	private function drive_my_account( int $user_id, string $newsletter ): void {
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'is_account_page' )->justReturn( true );
		Functions\when( 'is_user_logged_in' )->justReturn( true );
		Functions\when( 'is_checkout' )->justReturn( false );
		$_REQUEST = array( 'save-account-details-nonce' => 'account-nonce' );
		$_POST    = array(
			'action'          => 'save_account_details',
			'user_newsletter' => $newsletter,
		);
		( new Profile_Settings() )->smaily_save_wc_account_fields( $user_id );
	}

	/**
	 * @param int|string $newsletter
	 *
	 * @return array<string, mixed>
	 */
	private function posted( string $email, $newsletter ): array {
		return array(
			'billing_email'   => $email,
			'user_newsletter' => $newsletter,
		);
	}

	/**
	 * @return array<int, array{type: string, entity_id: string, payload: array<string, mixed>}>
	 */
	private function welcomes(): array {
		return array_values( array_filter( $this->enqueued, static fn ( array $row ): bool => $row['type'] === HookHandler::EVENT_AUTOMATION_WELCOME ) );
	}

	/**
	 * @param array<string, string> $expected entity id => address, in enqueue order.
	 */
	private function assert_welcomed( array $expected ): void {
		$actual = array();
		foreach ( $this->welcomes() as $row ) {
			$actual[ $row['entity_id'] ] = $row['payload']['email'];
		}
		self::assertSame( $expected, $actual, 'Exactly these welcomes, once each.' );
	}

	/** The subscribe reaches the queue before the welcome, so Smaily finds a subscribed contact. */
	private function assert_welcome_follows_the_subscribe( string $consent_entity_id ): void {
		$order = array_column( $this->enqueued, 'entity_id' );
		self::assertLessThan(
			array_search( HookHandler::EVENT_AUTOMATION_WELCOME, array_column( $this->enqueued, 'type' ), true ),
			array_search( $consent_entity_id, $order, true )
		);
	}

	/**
	 * The store remembers this user as unsubscribed in Smaily (CON-520):
	 * get_userdata() and get_user_by() answer for them, and the user meta
	 * wire_user_meta() keeps can be deleted.
	 */
	private function remembered( \WP_User $user ): void {
		$this->known_users( $user );
		Functions\when( 'get_user_by' )->alias(
			static fn ( string $field, string $email ) => $email === $user->user_email ? $user : false
		);
		$meta = &$this->user_meta;
		Functions\when( 'delete_user_meta' )->alias(
			static function ( int $user_id, string $key ) use ( &$meta ): bool {
				unset( $meta[ $user_id ][ $key ] );
				return true;
			}
		);
		$this->user_meta[ (int) $user->ID ][ OptOutMemory::USER_META ] = 1700000000;
	}

	/** get_userdata() answers for exactly these users. */
	private function known_users( \WP_User ...$users ): void {
		$by_id = array();
		foreach ( $users as $user ) {
			$by_id[ (int) $user->ID ] = $user;
		}
		Functions\when( 'get_userdata' )->alias( static fn ( $id ) => $by_id[ (int) $id ] ?? false );
	}

	/**
	 * Store settings for the PRO-4093 cases: the wizard finished, contact sync
	 * on, the given mode, the newsletter checkbox offered and the welcome on —
	 * each overridable.
	 *
	 * @param array<string, mixed> $overrides
	 */
	private function welcome_store( string $mode, array $overrides = array() ): void {
		$values = array_merge(
			array(
				'smly_plus_setup_completed'                   => true,
				ContactSyncMode::OPTION_SYNC_ENABLED          => true,
				ContactSyncMode::OPTION_MODE                  => $mode,
				Options::CHECKOUT_SUBSCRIPTION_ENABLED_OPTION => '1',
				'smly_plus_welcome_enabled'                   => true,
			),
			$overrides
		);
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $default = null ) => array_key_exists( $key, $values ) ? $values[ $key ] : $default
		);
		Functions\stubTranslationFunctions();
		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'wp_verify_nonce' )->alias(
			static fn ( $nonce, $action ) => ( $nonce === 'register-nonce' && $action === 'woocommerce-register' )
				|| ( $nonce === 'checkout-nonce' && $action === 'woocommerce-process_checkout' )
				|| ( $nonce === 'account-nonce' && $action === 'save_account_details' )
				|| ( $nonce === 'admin-nonce' && str_starts_with( (string) $action, 'update-user_' ) ) ? 1 : false
		);
	}

	public function test_the_handler_reads_a_registration_tick_after_profile_settings_records_it(): void {
		$handler = new HookHandler( $this->queue );

		Hooks::register( $handler );

		// Profile_Settings records the tick at priority 10 on the same hook (PRO-4093).
		self::assertGreaterThan( 10, has_action( 'woocommerce_created_customer', array( $handler, 'on_woocommerce_created_customer' ) ) );
	}

	/**
	 * Store settings for the PRO-3406 cases: the wizard finished, contact sync
	 * on, the given mode, and the merchant's newsletter checkbox offered.
	 */
	private function optin_options( string $mode, bool $setup_completed = true ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) use ( $mode, $setup_completed ) {
				if ( $key === 'smly_plus_setup_completed' ) {
					return $setup_completed;
				}
				if ( $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === ContactSyncMode::OPTION_MODE ) {
					return $mode;
				}
				if ( $key === Options::CHECKOUT_SUBSCRIPTION_ENABLED_OPTION ) {
					return '1';
				}
				return $default;
			}
		);
		Functions\stubTranslationFunctions();
		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'wp_verify_nonce' )->alias(
			static fn ( $nonce, $action ) => ( $nonce === 'register-nonce' && $action === 'woocommerce-register' )
				|| ( $nonce === 'checkout-nonce' && $action === 'woocommerce-process_checkout' ) ? 1 : false
		);
	}

	/**
	 * An in-memory user-meta store wired to the handler the way WordPress core
	 * fires the meta actions Hooks::register() binds: `add_user_meta` for the
	 * first write of a key, `update_user_meta` (old value still readable) for
	 * a changed one, nothing for an unchanged one.
	 */
	private function wire_user_meta( HookHandler $handler ): void {
		$meta = &$this->user_meta;
		Functions\when( 'get_user_meta' )->alias(
			static function ( int $user_id, string $key = '', bool $single = false ) use ( &$meta ) {
				return $meta[ $user_id ][ $key ] ?? '';
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			static function ( int $user_id, string $key, $value ) use ( &$meta, $handler ) {
				if ( ! isset( $meta[ $user_id ][ $key ] ) ) {
					$handler->on_user_newsletter_meta_add( $user_id, $key, $value );
				} elseif ( $meta[ $user_id ][ $key ] !== $value ) {
					$handler->on_user_newsletter_meta_update( 0, $user_id, $key, $value );
				} else {
					return false;
				}
				$meta[ $user_id ][ $key ] = $value;
				return true;
			}
		);
	}

	/**
	 * @return array<string, array<string, array<string, bool>>>
	 */
	private function block_request( bool $ticked ): array {
		return array( 'extensions' => array( 'smaily-checkout-optin' => array( 'user_newsletter' => $ticked ) ) );
	}

	private function assert_subscribed_once( string $entity_id, string $email ): void {
		$consent = array_values( array_filter( $this->enqueued, static fn ( array $row ): bool => array_key_exists( 'is_unsubscribed', $row['payload'] ) ) );

		self::assertCount( 1, $consent, 'Exactly one consent change reaches Smaily.' );
		self::assertSame( HookHandler::EVENT_CONTACT_SYNC, $consent[0]['type'] );
		self::assertSame( $entity_id, $consent[0]['entity_id'] );
		self::assertSame( $email, $consent[0]['payload']['email'] );
		self::assertSame( 0, $consent[0]['payload']['is_unsubscribed'], 'Sent to Smaily as subscribed.' );
	}

	/** Wizard finished + subscriber sync + the welcome automation toggled on. */
	private function enable_welcome(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' || $key === ContactSyncMode::OPTION_SYNC_ENABLED ) {
					return true;
				}
				if ( $key === 'smly_plus_welcome_enabled' ) {
					return true;
				}
				return $default;
			}
		);
	}

	/** Wizard finished + the first-order automation toggled on. */
	private function enable_first_order(): void {
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $default = null ) =>
				$key === 'smly_plus_setup_completed'
					? true
					: ( $key === 'smly_plus_first_order_enabled' ? true : $default )
		);
	}

	/** Wizard finished, the first-order automation on, contact sync switched off. */
	private function first_order_without_contact_sync(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				if ( $key === 'smly_plus_setup_completed' || $key === 'smly_plus_first_order_enabled' ) {
					return true;
				}
				return $key === ContactSyncMode::OPTION_SYNC_ENABLED ? '' : $default;
			}
		);
	}

	/**
	 * @return array{type: string, entity_id: string, payload: array<string, mixed>}|null
	 */
	private function find_enqueued( string $entity_id ): ?array {
		foreach ( $this->enqueued as $row ) {
			if ( $row['entity_id'] === $entity_id ) {
				return $row;
			}
		}
		return null;
	}

	private function fake_user( int $id, string $email, string $first, string $last ): \WP_User {
		// WP_User isn't autoloadable in unit tests; build an object with the
		// fields HookHandler reads.
		$user             = new \stdClass();
		$user->ID         = $id;
		$user->user_email = $email;
		$user->first_name = $first;
		$user->last_name  = $last;

		// Cast through a thin shim that pretends to be a WP_User. PHPUnit's
		// type system accepts an anonymous class as the parent's instance,
		// provided we declare it as such.
		return new class( $id, $email, $first, $last ) extends \WP_User {
			public function __construct( int $id, string $email, string $first, string $last ) {
				$this->ID         = $id;
				$this->user_email = $email;
				$this->first_name = $first;
				$this->last_name  = $last;
			}
		};
	}

	private function fake_order( int $id, string $email, int $customer_id, int $total ): \WC_Order {
		return new class( $id, $email, $customer_id, $total ) extends \WC_Order {
			private int $id;
			private string $email;
			private int $customer_id;
			private int $total;
			private array $meta = array();

			public function __construct( int $id, string $email, int $customer_id, int $total ) {
				$this->id          = $id;
				$this->email       = $email;
				$this->customer_id = $customer_id;
				$this->total       = $total;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_billing_email( $context = 'view' ): string {
				return $this->email;
			}

			public function get_billing_first_name( $context = 'view' ): string {
				return 'Guest';
			}

			public function get_billing_last_name( $context = 'view' ): string {
				return 'Buyer';
			}

			public function get_customer_id( $context = 'view' ): int {
				return $this->customer_id;
			}

			public function get_total( $context = 'view' ): string {
				return (string) $this->total;
			}

			public function get_currency( $context = 'view' ): string {
				return 'EUR';
			}

			public function get_order_number(): string {
				return 'A-' . $this->id;
			}

			public function update_meta_data( $key, $value, $unique_id = 0 ): void {
				$this->meta[ $key ] = $value;
			}

			public function get_meta( $key = '', $single = true, $context = 'view' ) {
				return $this->meta[ $key ] ?? '';
			}

			public function delete_meta_data( $key ): void {
				unset( $this->meta[ $key ] );
			}

			public function set_customer_id( $value ): void {
				$this->customer_id = (int) $value;
			}

			public function save() {
				return $this->id;
			}
		};
	}
}

// Stubs for the WP_User / WC_Order classes the anonymous fakes extend.
// Brain Monkey doesn't ship these; we declare the minimum public surface
// our HookHandler relies on.
if ( ! class_exists( \WP_User::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval( <<<'PHP'
class WP_User {
	public int $ID = 0;
	public string $user_email = '';
	public string $first_name = '';
	public string $last_name = '';
}
PHP
	);
}

if ( ! class_exists( \WC_Order::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval( <<<'PHP'
class WC_Order {
	public function get_id(): int { return 0; }
	public function get_billing_email( $context = 'view' ): string { return ''; }
	public function get_billing_first_name( $context = 'view' ): string { return ''; }
	public function get_billing_last_name( $context = 'view' ): string { return ''; }
	public function get_customer_id( $context = 'view' ): int { return 0; }
	public function get_total( $context = 'view' ): string { return '0'; }
	public function get_currency( $context = 'view' ): string { return ''; }
	public function get_status( $context = 'view' ): string { return ''; }
	public function get_total_discount( $ex_tax = true ): string { return '0'; }
	public function get_date_created( $context = 'view' ) { return null; }
	public function get_items( $types = 'line_item' ): array { return array(); }
	public function update_meta_data( $key, $value, $unique_id = 0 ): void {}
	public function delete_meta_data( $key ): void {}
	public function get_meta( $key = '', $single = true, $context = 'view' ) { return ''; }
	public function save() { return 0; }
}
PHP
	);
}
