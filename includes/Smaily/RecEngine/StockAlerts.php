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
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Support\IsoDate;
use Smaily\Connect\Smaily\RecEngine\Support\SkuResolver;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Support\ContactLanguageResolver;
use Smaily\Connect\Support\DebugLog;
use Smaily\Connect\Support\OptionLock;
use Smaily\Connect\Support\ScheduledActions;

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
 * A store NOT connected to Campaign Intelligence (`is_connected()` false —
 * a refused connection is still connected, so a deactivated engine account
 * never quietly restarts the store's own emails) sends the email itself
 * (CON-515, §6c rule 10, route (b)):
 *
 *   - enabled(): the store's own switch (OPTION_OWN, Settings → WooCommerce,
 *     default off), a Smaily marketing account connected, and a workflow
 *     chosen for the `stock_alert` automation — local reads only; live()
 *     reads no engine;
 *   - may_ask(): `user_newsletter` = 1 and a workflow for the shopper's
 *     language (ContactLanguageResolver) — no CustomerScope, an engine rule;
 *   - request() / cancel(): the store's copy only, nothing queued for the
 *     engine;
 *   - request_guest(): a guest sees the form; the request, with a workflow
 *     for the page's language, goes into the Smaily queue
 *     (StockAlertEmail::EVENT_GUEST_REQUEST) and the Flusher keeps it in
 *     StockAlertGuests only when Smaily holds the address as subscribed —
 *     the route answers the same whatever happens (CON-515's second
 *     change);
 *   - on_stock_change(): with the switch on, ONE Action Scheduler job per
 *     product (StockAlertEmail::RESTOCK_HOOK) — never a send in the admin
 *     save or the checkout request; on_restock() closes each open request,
 *     a guest's too, and queues one `automation.stock_alert` email row for
 *     it. With the switch off the requests close as before, nothing sent.
 *
 * A store that connects Campaign Intelligence hands its requests to the
 * engine once its products import completed (StockAlertHandOver, §6c rule
 * 10). Until then a restock still sends the store's email for the requests
 * made before the connection; a request made after it goes the engine's
 * way.
 *
 * Not final: unit tests double the clock and the product lookup.
 */
class StockAlerts {

	/** The merchant's switch, saved by the WooCommerce tab's back-in-stock card (CON-530). Default off. */
	public const OPTION_ENABLED = 'smly_plus_rec_stock_alerts';

	/**
	 * The store's own email's switch (CON-515), saved by Settings →
	 * WooCommerce as '1' / '' (an unsaved option written false writes
	 * nothing). Read only while not connected to Campaign Intelligence.
	 */
	public const OPTION_OWN = 'smly_plus_stock_alert_own';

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

	/** The Smaily queue the store's own emails go into (CON-515); null: built when first needed. */
	private ?EventQueue $email_queue;

	/**
	 * Whether a workflow is chosen for the store's own email, remembered for
	 * the request (enabled() runs once per sold-out stock line); null: not
	 * asked yet. forget_workflow_memo() clears it.
	 */
	private ?bool $workflow_chosen = null;

	/** The workflow lookup of the store's own email; null: built when first needed. */
	private ?Router $router = null;

	/** The shoppers' contact language; null: built when first needed. */
	private ?ContactLanguageResolver $language_resolver = null;

	/** The guests' requests (CON-515); null: built when first needed. */
	private ?StockAlertGuests $guests = null;

	/** Open requests one restock pass reads at most. */
	private int $pass_limit;

	/**
	 * @param callable(): Client $client_factory A single-attempt client with a short timeout.
	 * @param int                $pass_limit     Open requests one restock pass reads (StockAlertHandOver::PASS_LIMIT; tests pass fewer).
	 */
	public function __construct( RecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests, CustomerScope $scope, callable $client_factory, ?EventQueue $email_queue = null, int $pass_limit = StockAlertHandOver::PASS_LIMIT ) {
		$this->settings       = $settings;
		$this->queue          = $queue;
		$this->requests       = $requests;
		$this->scope          = $scope;
		$this->client_factory = $client_factory;
		$this->email_queue    = $email_queue;
		$this->pass_limit     = max( 1, $pass_limit );
	}

	/**
	 * Connected: the switch is on and the plugin may send to the engine.
	 * Not connected: the store's own email can go out (own_enabled()).
	 */
	public function enabled(): bool {
		if ( $this->own() ) {
			return $this->own_enabled();
		}
		return (bool) get_option( self::OPTION_ENABLED, false ) && $this->settings->sending_allowed();
	}

	/**
	 * Rule 1: the store's back-in-stock email is live and §6c is there. The
	 * store's own email reads no engine: enabled() has decided.
	 */
	public function live(): bool {
		if ( $this->own() ) {
			return true;
		}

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
		$product = self::eligible_product( $product_id, fn ( int $id ): ?\WC_Product => $this->load_product( $id ) );
		return $product === null || $product->is_in_stock() ? null : $product;
	}

	/**
	 * A published simple product or variation (of a published product) — the
	 * products a back-in-stock request can be about; null otherwise. Its
	 * stock is the caller's test: product() wants it sold out, the store's
	 * own email (StockAlertEmail::product()) back in stock.
	 *
	 * @param (callable(int): ?\WC_Product)|null $load The product lookup; null: wc_get_product().
	 */
	public static function eligible_product( int $product_id, ?callable $load = null ): ?\WC_Product {
		$load    = $load ?? static fn ( int $id ): ?\WC_Product => self::wc_product( $id );
		$product = $load( $product_id );
		if ( $product === null || ! $product->is_type( array( 'simple', 'variation' ) ) || $product->get_status() !== 'publish' ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = $load( (int) $product->get_parent_id() );
			if ( $parent === null || $parent->get_status() !== 'publish' ) {
				return null;
			}
		}
		return $product;
	}

	/** The store's own email's switch (OPTION_OWN) is on. */
	public static function own_switch_on(): bool {
		return get_option( self::OPTION_OWN, '' ) === '1';
	}

	/**
	 * Forget the remembered workflow answer — for a test that changes the
	 * automation mapping on the process's StockAlerts.
	 */
	public function forget_workflow_memo(): void {
		$this->workflow_chosen = null;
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

	/** What this shopper sees for the product. A guest sees the form. */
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
		if ( $this->own() ) {
			return $this->consent( $user_id ) && $this->own_workflow_for_user( $user_id );
		}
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
		if ( $this->own() ) {
			return true; // The store's own email: nothing goes to the engine.
		}

		return $this->enqueue(
			StockAlertFlusher::EVENT_REQUEST,
			(string) $user_id,
			StockAlertFlusher::request_payload( $user_id, $id, IsoDate::to_z( $now ), $consent, self::SOURCE_PRODUCT_PAGE )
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
		if ( $this->own() ) {
			return true;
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

		$id        = (int) $product->get_id();
		$own_until = $this->own_until();
		$guests    = $own_until !== null ? $this->guests() : null;
		if ( $own_until !== null && $this->own_enabled() ) {
			// CON-515: the emails are queued in a job, never in this request.
			if ( $this->requests->open_for_product( $id, 1 ) !== array() || ( $guests !== null && $guests->has_open( $id ) ) ) {
				$this->schedule_restock( $id );
			}
			return;
		}
		$closed_at = gmdate( 'Y-m-d H:i:s', $this->now() );
		$this->requests->close_restocked( $id, $closed_at );
		if ( $guests !== null ) {
			$guests->close_restocked( $id, $closed_at );
		}
	}

	/**
	 * The StockAlertEmail::RESTOCK_HOOK job (CON-515): the product is back,
	 * so each open request closes as restocked, and — while the store's own
	 * email can go out — the call that closed it queues its one email row.
	 * A product sold out again before the job ran keeps its requests open.
	 * The Flusher checks the product again, and the shopper, when it sends.
	 *
	 * Connected to Campaign Intelligence, only a request made before the
	 * connection gets the store's email, and only until the hand-over
	 * (StockAlertHandOver::own_until()) — not one an earlier hand-over pass
	 * sent (handed_over_through()); the job takes the hand-over's lock,
	 * so a request goes one way only. It runs again a minute later when the
	 * hand-over holds the lock.
	 *
	 * One run is one pass of at most $pass_limit requests, signed-in first;
	 * a full pass queues the next pass as a new job, so a run stays well
	 * inside the lock's TTL and a run the host stops leaves the rest open
	 * for a job already queued (3.33.0 audit CQ L1).
	 *
	 * @param int|string $product_id
	 */
	public function on_restock( $product_id ): void {
		if ( ! Migrator::schema_ready() ) {
			return;
		}
		$product = $this->load_product( (int) $product_id );
		if ( $product === null || ! $product->is_in_stock() ) {
			return;
		}

		$lock = $this->hand_over_lock();
		if ( ! $lock->acquire() ) {
			$this->retry_restock( (int) $product->get_id() );
			return;
		}
		try {
			$this->restock( $product );
		} finally {
			$lock->release();
		}
	}

	/** on_restock() inside the lock. */
	private function restock( \WC_Product $product ): void {
		$own_until = $this->own_until( true );
		$send      = $own_until !== null && $this->own_enabled();
		$handed    = $send ? $this->handed_over_through() : 0;
		$closed_at = gmdate( 'Y-m-d H:i:s', $this->now() );
		// The stored times are UTC 'Y-m-d H:i:s', so they compare as strings.
		// PHP_INT_MAX (not connected): every request is the store's own.
		$cutoff = $send && $own_until !== PHP_INT_MAX ? gmdate( 'Y-m-d H:i:s', (int) $own_until ) : null;
		$id     = (int) $product->get_id();
		// Every request read is closed below, so the next pass reads the next ones.
		$users = $this->requests->open_for_product( $id, $this->pass_limit );
		foreach ( $users as $request ) {
			if ( ! $this->requests->close_one_restocked( (int) $request['id'], $closed_at ) || ! $send
				|| ( $cutoff !== null && (string) $request['requested_at'] >= $cutoff )
				|| (int) $request['id'] <= $handed ) {
				continue;
			}
			$user = $this->user( (int) $request['user_id'] );
			if ( $user === null || (string) $user->user_email === '' ) {
				continue;
			}
			$this->email_queue()->enqueue(
				StockAlertEmail::EVENT_TYPE,
				'stock_alert:' . (int) $request['id'],
				StockAlertEmail::payload( (string) $user->user_email, (int) $user->ID, $request, $this->language( $user ) )
			);
		}

		// The guests' requests the same way (CON-515), in the language of the
		// page each was made on.
		$read   = count( $users );
		$guests = $read < $this->pass_limit ? $this->guests() : null;
		foreach ( $guests !== null ? $guests->open_for_product( $id, $this->pass_limit - $read ) : array() as $request ) {
			++$read;
			if ( ! $guests->close_one_restocked( (int) $request['id'], $closed_at ) || ! $send ) {
				continue;
			}
			$this->email_queue()->enqueue(
				StockAlertEmail::EVENT_TYPE,
				'stock_alert_guest:' . (int) $request['id'],
				StockAlertEmail::payload( (string) $request['email'], 0, $request, $this->guest_language( (string) $request['language'] ) )
			);
		}

		if ( $read >= $this->pass_limit ) {
			// More may wait: the next pass, in a new job.
			$this->retry_restock( $id, 0 );
		}
	}

	/**
	 * A guest's request: the typed address, trimmed, in the queue item only
	 * (rule 2, 8). The row is named by a keyed hash of the address, so the
	 * privacy eraser finds it and the Event Log shows no address. Without
	 * the engine it goes to request_own_guest() (CON-515).
	 *
	 * @param string $storefront_language The page's language the form posted; the engine's request ignores it.
	 */
	public function request_guest( string $email, \WC_Product $product, string $storefront_language = '' ): bool {
		$email = trim( $email );
		if ( $this->own() ) {
			return $this->request_own_guest( $email, $product, $storefront_language );
		}

		return $this->enqueue(
			StockAlertFlusher::EVENT_GUEST_REQUEST,
			PrivacyRequests::anonymous_id( $email ),
			StockAlertFlusher::guest_request_payload( $email, (int) $product->get_id(), IsoDate::to_z( $this->now() ), self::SOURCE_PRODUCT_PAGE )
		);
	}

	/**
	 * A guest's request for the store's own email (CON-515): queued for the
	 * Flusher's subscribed check with the page's language (the storefront
	 * language, as the abandoned-cart tracker records it) — only when a
	 * workflow takes the email in that language. The row is named by a keyed
	 * hash of the address, as the engine's guest row is.
	 *
	 * @param string $storefront_language The page's language the form posted, '' when none.
	 */
	private function request_own_guest( string $email, \WC_Product $product, string $storefront_language ): bool {
		// The public form's value: a bare language code or nothing, so the
		// route never stores other characters.
		$storefront = substr( ContactLanguageResolver::normalize( $storefront_language ), 0, 16 );
		$storefront = preg_match( '/^[a-z]{2,3}$/', $storefront ) === 1 ? $storefront : '';
		$language   = $this->guest_language( $storefront );
		if ( ! $this->own_workflow_for_language( $language ) ) {
			return false;
		}

		$payload = array(
			'email'               => $email,
			'product_id'          => (int) $product->get_id(),
			'requested_at'        => gmdate( 'Y-m-d H:i:s', $this->now() ),
			'storefront_language' => $storefront,
		);
		if ( $language !== '' ) {
			// The account the Flusher reads follows it (ContactAccount).
			$payload['language'] = $language;
		}

		return null !== $this->email_queue()->enqueue( StockAlertEmail::EVENT_GUEST_REQUEST, PrivacyRequests::anonymous_id( $email ), $payload );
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
		return StockAlertFlusher::enqueue_row( $this->queue, $event_type, $entity_id, $payload );
	}

	/** CON-515: no Campaign Intelligence connection — the store sends the email itself. */
	private function own(): bool {
		return ! $this->settings->is_connected();
	}

	/**
	 * The store's own email can go out: its switch is on, a Smaily
	 * marketing account is connected and a workflow is chosen for it.
	 */
	private function own_enabled(): bool {
		if ( ! self::own_switch_on() || ! $this->smaily_account_connected() ) {
			return false;
		}
		if ( $this->workflow_chosen === null ) {
			$this->workflow_chosen = $this->own_workflow_chosen();
		}
		return $this->workflow_chosen;
	}

	/**
	 * Requests made before this time are the store's own email's (CON-515,
	 * StockAlertHandOver::own_until()); null: none. Protected for unit tests.
	 */
	protected function own_until( bool $fresh = false ): ?int {
		return StockAlertHandOver::own_until( $this->settings, $fresh );
	}

	/**
	 * The last signed-in request a hand-over pass already sent to the engine
	 * (StockAlertHandOver::handed_over_through()); 0: none. Read after
	 * own_until( true ), inside the lock. Protected for unit tests.
	 */
	protected function handed_over_through(): int {
		return StockAlertHandOver::handed_over_through( $this->settings );
	}

	/** The lock the restock job shares with the hand-over. Protected for unit tests. */
	protected function hand_over_lock(): OptionLock {
		return StockAlertHandOver::lock();
	}

	/** Run the restock job again in $delay seconds, unless a copy waits. Protected for unit tests. */
	protected function retry_restock( int $product_id, int $delay = StockAlertHandOver::RETRY_SECONDS ): void {
		ScheduledActions::schedule_unless_pending( StockAlertEmail::RESTOCK_HOOK, StockAlertEmail::AS_GROUP, array( $product_id ), $delay );
	}

	/** Schedule the restock job once per product. Protected for unit tests. */
	protected function schedule_restock( int $product_id ): void {
		if ( ! function_exists( 'as_enqueue_async_action' ) || ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		if ( ! as_has_scheduled_action( StockAlertEmail::RESTOCK_HOOK, array( $product_id ), StockAlertEmail::AS_GROUP ) ) {
			as_enqueue_async_action( StockAlertEmail::RESTOCK_HOOK, array( $product_id ), StockAlertEmail::AS_GROUP );
		}
	}

	/** Whether a Smaily marketing account is connected. Protected for unit tests. */
	protected function smaily_account_connected(): bool {
		return NotificationManager::smaily_account_connected();
	}

	/** A workflow is chosen for the `stock_alert` automation in some language. Protected for unit tests. */
	protected function own_workflow_chosen(): bool {
		foreach ( $this->router()->mapped_triggers_by_account() as $triggers ) {
			if ( in_array( StockAlertEmail::TRIGGER, $triggers, true ) ) {
				return true;
			}
		}
		return false;
	}

	/** A workflow takes the email in the shopper's language (or the fallback). Protected for unit tests. */
	protected function own_workflow_for_user( int $user_id ): bool {
		$user = $this->user( $user_id );
		return $user !== null && $this->own_workflow_for_language( $this->language( $user ) );
	}

	/** A workflow takes the email in this language (or the fallback). Protected for unit tests. */
	protected function own_workflow_for_language( string $language ): bool {
		return $this->router()->resolve_workflow( StockAlertEmail::TRIGGER, $language ) !== null;
	}

	/** The shopper's contact language (ContactLanguageResolver). Protected for unit tests. */
	protected function language( \WP_User $user ): string {
		return $this->language_resolver()->for_user( $user );
	}

	/** A guest's contact language from the page's language (ContactLanguageResolver). Protected for unit tests. */
	protected function guest_language( string $storefront_language ): string {
		return $this->language_resolver()->for_guest( $storefront_language );
	}

	/** The guests' requests; null before migration 017 made the table. Protected for unit tests. */
	protected function guests(): ?StockAlertGuests {
		return $this->guests ??= StockAlertGuests::when_ready();
	}

	private function language_resolver(): ContactLanguageResolver {
		if ( $this->language_resolver === null ) {
			$this->language_resolver = new ContactLanguageResolver();
		}
		return $this->language_resolver;
	}

	private function router(): Router {
		if ( $this->router === null ) {
			$this->router = new Router();
		}
		return $this->router;
	}

	/** A WordPress user. Protected for unit tests. */
	protected function user( int $user_id ): ?\WP_User {
		$user = $user_id > 0 ? get_userdata( $user_id ) : false;
		return $user instanceof \WP_User ? $user : null;
	}

	private function email_queue(): EventQueue {
		if ( $this->email_queue === null ) {
			$this->email_queue = new EventQueue();
		}
		return $this->email_queue;
	}

	/** Load a product. Protected so unit tests can answer it without WooCommerce. */
	protected function load_product( int $product_id ): ?\WC_Product {
		return self::wc_product( $product_id );
	}

	/** A WooCommerce product by id; null when there is none. */
	private static function wc_product( int $product_id ): ?\WC_Product {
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
