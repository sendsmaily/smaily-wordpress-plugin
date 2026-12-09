<?php
/**
 * Single source of truth for WP user → rec-engine customer-object mapping.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\Support\IsoDate;
use Smaily\Connect\Support\ContactLanguageResolver;

/**
 * Translates a WP_User into one entry of the
 * `POST /api/v1/ingest/customers` `customers[]` array
 * (RECENGINE_API_CONTRACT.md §4, W4 email-first contract).
 *
 * Identity is `email` (W4 / D1): the engine UPSERTs on (tenant_id, email),
 * lowercasing on ingest and matching case-insensitively. There is no
 * `smaily_contact_id`. The builder lowercases the email itself so the wire
 * value already matches the engine's stored key (cleanliness, not
 * correctness — the engine would lowercase regardless).
 *
 * Unlike CatalogPayloadBuilder there is no expand(): a customer is a single
 * ingestable unit (variable products fan out into variations; users do not).
 * The HookHandler enqueues one row per user, and build() maps that row's
 * WP_User + its queue-row event_uuid into the wire object.
 *
 * event_uuid → event_id is applied here (the same rename CatalogPayloadBuilder
 * does) so queue.event_uuid == HTTP body.event_id holds and the engine can
 * dedup a retried row (F3-7 variant-A idempotency, per-item event_id).
 *
 * Empty-value policy mirrors CatalogPayloadBuilder / SubscriberPayloadBuilder
 * (F2-10): an OPTIONAL field whose source is empty is OMITTED rather than sent
 * as "" / null. The engine UPSERTs on email, so an absent field leaves the
 * engine's existing value intact while an empty one would clobber it —
 * absent != empty. The always-present keys are `email` (identity), `event_id`,
 * and `external_id` (the WP user id, always available).
 *
 * Consent is NOT part of the customers contract (W4 removed it entirely — the
 * engine no longer accepts, stores, or processes any `consent.*` field; Smaily
 * owns consent). The builder deliberately sends no consent data.
 *
 * `language` comes ONLY from ContactLanguageResolver::for_user() — the rule
 * the Smaily contact sync uses (F3-47), so the engine and Smaily get the same
 * code. Never the WP profile locale (get_user_locale): it is the admin-UI
 * language and defaults to the site locale (CON-354).
 *
 * Not final: tests subclass to stub the WooCommerce reads (billing country +
 * phone) without standing up WC_Customer. Same rationale as
 * CatalogPayloadBuilder and Smaily\Client.
 */
class CustomerPayloadBuilder {

	/**
	 * The `price_group` the engine last stored for the user (CON-382): its
	 * presence is what sends `null` once when the user leaves every
	 * discount plan. Deleted when that `null` is stored.
	 */
	public const META_PRICE_GROUP = '_smly_rec_price_group';

	private ?ContactLanguageResolver $language_resolver = null;

	/** WooCommerce Memberships price groups (CON-382); lazily the default one when not injected. */
	private ?MemberPriceGroups $price_groups = null;

	public function __construct( ?ContactLanguageResolver $language_resolver = null, ?MemberPriceGroups $price_groups = null ) {
		$this->language_resolver = $language_resolver;
		$this->price_groups      = $price_groups;
	}

	private function price_groups(): MemberPriceGroups {
		if ( $this->price_groups === null ) {
			$this->price_groups = new MemberPriceGroups();
		}
		return $this->price_groups;
	}

	/**
	 * Build the customer wire object for one WP user + its queue event_uuid.
	 *
	 * @return array<string, mixed>
	 */
	public function build( \WP_User $user, string $event_uuid ): array {
		$payload = array(
			// queue.event_uuid → wire body.event_id (the per-customer
			// idempotency key, same rename as catalog).
			'event_id'    => $event_uuid,
			// Identity — lowercased so the wire value matches the engine's
			// case-insensitive (tenant_id, email) key.
			'email'       => $this->email( $user ),
			'external_id' => (string) $user->ID,
		);

		$first_name = trim( (string) ( $user->first_name ?? '' ) );
		if ( $first_name !== '' ) {
			$payload['first_name'] = $first_name;
		}

		$last_name = trim( (string) ( $user->last_name ?? '' ) );
		if ( $last_name !== '' ) {
			$payload['last_name'] = $last_name;
		}

		$wc = $this->woocommerce_fields( $user );
		if ( $wc['country'] !== '' ) {
			$payload['country'] = $wc['country'];
		}
		if ( $wc['phone'] !== '' ) {
			$payload['phone'] = $wc['phone'];
		}

		$language = $this->language( $user );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		$first_seen_at = $this->first_seen_at( $user );
		if ( $first_seen_at !== '' ) {
			$payload['first_seen_at'] = $first_seen_at;
		}

		// Contract §4 v1.36.0 (CON-382): the key of the customer's set of
		// WooCommerce Memberships discount plans on every row; `null` while
		// the engine still holds a group the customer left; else absent.
		$price_group = $this->price_groups()->customer_group( (int) $user->ID );
		if ( $price_group !== '' ) {
			$payload['price_group'] = $price_group;
		} elseif ( (string) get_user_meta( (int) $user->ID, self::META_PRICE_GROUP, true ) !== '' ) {
			$payload['price_group'] = null;
		}

		return $payload;
	}

	/**
	 * After the engine stored a customer row: remember the `price_group` it
	 * holds, or forget it once a `null` is stored, so `null` is sent once.
	 * A row without the field changes nothing.
	 *
	 * @param array<string, mixed> $sent The wire object the engine stored.
	 */
	public function remember_sent_price_group( int $user_id, array $sent ): void {
		if ( $user_id <= 0 || ! array_key_exists( 'price_group', $sent ) ) {
			return;
		}
		if ( is_string( $sent['price_group'] ) && $sent['price_group'] !== '' ) {
			update_user_meta( $user_id, self::META_PRICE_GROUP, $sent['price_group'] );
			return;
		}
		delete_user_meta( $user_id, self::META_PRICE_GROUP );
	}

	private function email( \WP_User $user ): string {
		return strtolower( trim( (string) ( $user->user_email ?? '' ) ) );
	}

	/**
	 * Registration timestamp as ISO 8601 UTC. WP stores user_registered as a
	 * 'Y-m-d H:i:s' string in GMT, parsed as UTC and emitted via IsoDate
	 * (the `Z`-suffix form the engine's strict Zod requires). The engine keeps
	 * the earliest value on update, so sending the true registration time is
	 * safe to repeat.
	 */
	private function first_seen_at( \WP_User $user ): string {
		$registered = trim( (string) ( $user->user_registered ?? '' ) );
		if ( $registered === '' || $registered === '0000-00-00 00:00:00' ) {
			return '';
		}
		$timestamp = strtotime( $registered . ' UTC' );
		if ( $timestamp === false ) {
			return '';
		}
		return IsoDate::to_z( $timestamp );
	}

	/**
	 * Billing country (ISO 3166-1 alpha-2, upper-cased) and phone from the
	 * user's WooCommerce customer record. Protected so tests can stub the
	 * lookup without a real WC_Customer; returns empties when WooCommerce is
	 * absent or the customer can't be loaded.
	 *
	 * @return array{country: string, phone: string}
	 */
	protected function woocommerce_fields( \WP_User $user ): array {
		$empty = array(
			'country' => '',
			'phone'   => '',
		);

		if ( ! class_exists( '\WC_Customer' ) ) {
			return $empty;
		}

		try {
			$customer = new \WC_Customer( (int) $user->ID );
		} catch ( \Exception $e ) {
			return $empty;
		}

		return array(
			'country' => strtoupper( trim( (string) $customer->get_billing_country() ) ),
			'phone'   => trim( (string) $customer->get_billing_phone() ),
		);
	}

	/**
	 * The user's language as the resolver returns it: the two-letter code
	 * (`en_GB` → `en`), clamped to the store's active languages; '' when
	 * nothing resolves, and build() then leaves the field out.
	 */
	private function language( \WP_User $user ): string {
		if ( $this->language_resolver === null ) {
			$this->language_resolver = new ContactLanguageResolver();
		}

		return $this->language_resolver->for_user( $user );
	}
}
