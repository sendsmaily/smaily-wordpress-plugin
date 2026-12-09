<?php
/**
 * "Notify me when it's back": who may ask, about what, and the queue items.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\RecEngine\Support\IsoDate;
use Smaily\Connect\Smaily\RecEngine\Support\SkuResolver;
use Smaily\Connect\Support\DebugLog;

/**
 * The rules of contract §6c's "What each connector builds" (CON-360), for a
 * store connected to Campaign Intelligence. The storefront (StockAlertButton),
 * the public route (REST\StockAlertEndpoint) and My Account
 * (StockAlertAccount) all ask this class; none has a rule of its own.
 *
 *   - enabled(): the merchant's switch (OPTION_ENABLED, default off) and a
 *     connection the plugin may send on.
 *   - live() (rule 1): §12 `setup[]` `back_in_stock` is `live` with no
 *     `notice`. Read on the server, cached LIVE_CACHE_TTL (15 minutes, the
 *     contract's ceiling); an error or a timeout hides the button and is
 *     cached FAILURE_CACHE_TTL. §6c answering 404 hides it too
 *     (UNAVAILABLE_KEY, set by StockAlertFlusher).
 *   - product(): a simple product or a variation that is out of stock and
 *     cannot be ordered (no backorders), and published.
 *   - may_ask() (rule 2, 3): a logged-in shopper whose marketing consent the
 *     store records (`user_newsletter` = 1 — the registration, account and
 *     checkout opt-ins write it; never inferred) and whom the plugin sends
 *     with §4 (CustomerScope). Anyone else logged in sees no button.
 *   - request() / cancel() / request_guest(): the queue items (rule 5), each
 *     with a new event_id (IngestQueue). A logged-in request is also kept in
 *     the store's own copy (StockAlertRequests, rule 8); a guest's is not.
 *   - on_stock_change(): a product or variation that can be ordered again
 *     closes its open requests in that copy (CON-516) — the engine tells
 *     the store nothing when it sends the email. Nothing is sent.
 *
 * Not final: unit tests double the clock and the product lookup.
 */
class StockAlerts {

	/** The merchant's switch, saved by the Campaign Intelligence settings. Default off. */
	public const OPTION_ENABLED = 'smly_plus_rec_stock_alerts';

	/** §12 cache: 'live' or 'off'. */
	public const LIVE_CACHE_KEY = 'smly_rec_stock_alerts_live';

	/** Rule 1: §12 is cached for at most 15 minutes. */
	public const LIVE_CACHE_TTL = 15 * MINUTE_IN_SECONDS;

	/** How long a failed §12 read hides the button before the next read. */
	public const FAILURE_CACHE_TTL = 2 * MINUTE_IN_SECONDS;

	/** Set when §6c answers 404: no button while it is there. */
	public const UNAVAILABLE_KEY = 'smly_rec_stock_alerts_unavailable';

	/** The §11 / §12 key of the back-in-stock email. */
	public const TRIGGER_KEY = 'back_in_stock';

	/** The §12 read runs in a shopper's background request: one attempt, this long at most. */
	public const TIMEOUT_SECONDS = 5;

	public const SOURCE_PRODUCT_PAGE = 'product_page';
	public const SOURCE_ACCOUNT      = 'account';

	/** What a shopper sees: nothing, the guest form, the button, or "You will be notified". */
	public const STATE_NONE  = '';
	public const STATE_GUEST = 'guest';
	public const STATE_ASK   = 'ask';
	public const STATE_ASKED = 'asked';

	private RecEngineSettings $settings;

	private IngestQueue $queue;

	private StockAlertRequests $requests;

	private CustomerScope $scope;

	/** @var callable(): Client */
	private $client_factory;

	/**
	 * @param callable(): Client $client_factory A single-attempt client with a short timeout.
	 */
	public function __construct( RecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests, CustomerScope $scope, callable $client_factory ) {
		$this->settings       = $settings;
		$this->queue          = $queue;
		$this->requests       = $requests;
		$this->scope          = $scope;
		$this->client_factory = $client_factory;
	}

	/** The switch is on and the plugin may send to the engine. */
	public function enabled(): bool {
		return (bool) get_option( self::OPTION_ENABLED, false ) && $this->settings->sending_allowed();
	}

	/** Rule 1: the store's back-in-stock email is live and §6c is there. */
	public function live(): bool {
		if ( false !== get_transient( self::UNAVAILABLE_KEY ) ) {
			return false;
		}

		$cached = get_transient( self::LIVE_CACHE_KEY );
		if ( is_string( $cached ) ) {
			return $cached === 'live';
		}

		try {
			$live = self::is_live( ( $this->client_factory )()->automations_config() );
		} catch ( \Throwable $e ) {
			DebugLog::write( sprintf( '[smaily-connect stock-alerts] setup read failed (%s) — no button for %d minutes', DebugLog::where( $e ), (int) ( self::FAILURE_CACHE_TTL / MINUTE_IN_SECONDS ) ) );
			set_transient( self::LIVE_CACHE_KEY, 'off', self::FAILURE_CACHE_TTL );
			return false;
		}

		set_transient( self::LIVE_CACHE_KEY, $live ? 'live' : 'off', self::LIVE_CACHE_TTL );
		return $live;
	}

	/** §6c answered 404: no button for LIVE_CACHE_TTL (rule 1). */
	public static function mark_unavailable(): void {
		set_transient( self::UNAVAILABLE_KEY, 1, self::LIVE_CACHE_TTL );
	}

	/**
	 * Whether a §12 answer says the back-in-stock email is `live` with no
	 * `notice` (a missing `notice` is null, §12).
	 *
	 * @param array<string, mixed> $config The §12 response body.
	 */
	public static function is_live( array $config ): bool {
		foreach ( (array) ( $config['setup'] ?? array() ) as $item ) {
			if ( is_array( $item ) && ( $item['trigger_key'] ?? '' ) === self::TRIGGER_KEY ) {
				return ( $item['setup_state'] ?? '' ) === 'live' && ( $item['notice'] ?? null ) === null;
			}
		}
		return false;
	}

	/**
	 * The product a shopper may ask about: a published simple product or
	 * variation (of a published product) that is out of stock — a product on
	 * backorder can be ordered, so it is in stock here. Null otherwise.
	 */
	public function product( int $product_id ): ?\WC_Product {
		$product = $this->load_product( $product_id );
		if ( $product === null || ! $product->is_type( array( 'simple', 'variation' ) ) || $product->get_status() !== 'publish' ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = $this->load_product( (int) $product->get_parent_id() );
			if ( $parent === null || $parent->get_status() !== 'publish' ) {
				return null;
			}
		}
		return $product->is_in_stock() ? null : $product;
	}

	/**
	 * The product() a shopper may ask about while the email is live(); null
	 * when either says no. product() is asked first, so a product that does
	 * not qualify never reads §12.
	 */
	public function askable( int $product_id ): ?\WC_Product {
		$product = $this->product( $product_id );
		return $product !== null && $this->live() ? $product : null;
	}

	/** What this shopper sees for the product. */
	public function state( int $user_id, \WC_Product $product ): string {
		if ( $user_id <= 0 ) {
			return self::STATE_GUEST;
		}
		if ( ! $this->may_ask( $user_id ) ) {
			return self::STATE_NONE;
		}
		return $this->requests->is_open( $user_id, (int) $product->get_id() ) ? self::STATE_ASKED : self::STATE_ASK;
	}

	/**
	 * Rule 2: a logged-in shopper the plugin sends with §4 who has given the
	 * store marketing email consent.
	 */
	public function may_ask( int $user_id ): bool {
		return $this->consent( $user_id ) && $this->scope->includes_user( $user_id );
	}

	/**
	 * A logged-in shopper's request: kept in the store's copy and queued.
	 * False when the shopper may not ask or nothing could be stored.
	 */
	public function request( int $user_id, \WC_Product $product ): bool {
		if ( ! $this->may_ask( $user_id ) ) {
			return false;
		}

		$now     = $this->now();
		$consent = true; // may_ask() above required the recorded consent.
		$id      = (int) $product->get_id();
		if ( ! $this->requests->open( $user_id, $id, SkuResolver::resolve( $product ), $consent, gmdate( 'Y-m-d H:i:s', $now ) ) ) {
			return false;
		}

		return $this->enqueue(
			StockAlertFlusher::EVENT_REQUEST,
			(string) $user_id,
			array(
				'action'            => StockAlertFlusher::ACTION_REQUEST,
				'user_id'           => $user_id,
				'product_id'        => $id,
				'requested_at'      => IsoDate::to_z( $now ),
				'marketing_consent' => $consent,
				'source'            => self::SOURCE_PRODUCT_PAGE,
			)
		);
	}

	/**
	 * A logged-in shopper's cancel (rule 7). Only an open request is
	 * cancelled; false when there was none.
	 */
	public function cancel( int $user_id, int $product_id, string $source ): bool {
		$now = $this->now();
		if ( $user_id <= 0 || ! $this->requests->cancel( $user_id, $product_id, gmdate( 'Y-m-d H:i:s', $now ) ) ) {
			return false;
		}

		return $this->enqueue(
			StockAlertFlusher::EVENT_CANCEL,
			(string) $user_id,
			array(
				'action'       => StockAlertFlusher::ACTION_CANCEL,
				'user_id'      => $user_id,
				'product_id'   => $product_id,
				'cancelled_at' => IsoDate::to_z( $now ),
				'source'       => $source,
			)
		);
	}

	/**
	 * woocommerce_product_set_stock_status / woocommerce_variation_set_stock_status
	 * ($product_id, $stock_status, $product), CON-516: once the product can be
	 * ordered again (in stock or on backorder, as product() reads it), its
	 * open requests in the store's copy are closed, so My Account stops
	 * listing them; the closed rows go with the janitor's retention. Nothing
	 * is queued: the engine sends its email from its own stock signal. Waits
	 * for migration 014's table (Migrator::schema_ready()), as the janitor
	 * does.
	 *
	 * @param int|string $product_id
	 * @param string     $stock_status
	 * @param mixed      $product
	 */
	public function on_stock_change( $product_id, $stock_status = '', $product = null ): void {
		if ( ! $product instanceof \WC_Product || ! $product->is_in_stock() || ! Migrator::schema_ready() ) {
			return;
		}
		$this->requests->close_restocked( (int) $product->get_id(), gmdate( 'Y-m-d H:i:s', $this->now() ) );
	}

	/**
	 * A guest's request: the typed address, trimmed, in the queue item only
	 * (rule 2, 8). The row is named by a keyed hash of the address, so the
	 * privacy eraser finds it and the Event Log shows no address.
	 */
	public function request_guest( string $email, \WC_Product $product ): bool {
		$email = trim( $email );

		return $this->enqueue(
			StockAlertFlusher::EVENT_GUEST_REQUEST,
			PrivacyRequests::anonymous_id( $email ),
			array(
				'action'         => StockAlertFlusher::ACTION_REQUEST,
				'customer_email' => $email,
				'product_id'     => (int) $product->get_id(),
				'requested_at'   => IsoDate::to_z( $this->now() ),
				'source'         => self::SOURCE_PRODUCT_PAGE,
			)
		);
	}

	/**
	 * Rule 3: the consent the store records — `user_newsletter` = 1. Never
	 * inferred from a contact sync mode or a cookie banner.
	 */
	private function consent( int $user_id ): bool {
		return $user_id > 0 && (int) get_user_meta( $user_id, ContactAudience::OPTIN_META, true ) === 1;
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function enqueue( string $event_type, string $entity_id, array $payload ): bool {
		return null !== $this->queue->enqueue( $event_type, $entity_id, $payload, null, StockAlertFlusher::FLUSH_HOOK, StockAlertFlusher::AS_GROUP );
	}

	/** Load a product. Protected so unit tests can answer it without WooCommerce. */
	protected function load_product( int $product_id ): ?\WC_Product {
		if ( $product_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$product = wc_get_product( $product_id );
		return $product instanceof \WC_Product ? $product : null;
	}

	/** The clock. Protected for unit tests. */
	protected function now(): int {
		return time();
	}
}
