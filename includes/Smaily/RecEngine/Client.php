<?php
/**
 * HTTP client for the Smaily Recommendation Engine REST API.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

use Smaily\Connect\Settings\RecEngineSettings;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are captured to the Event Log / returned to admin-only read models, never echoed to a browser; output-escaping does not apply.

/**
 * Authenticated calls to https://<engine_base_url>/api/v1/... using
 * the Bearer api_key the merchant exchanged during setup.
 *
 * Scope in sub-PR 3.1:
 *   - Constructor + private request() helper with retry policy.
 *   - ping() — GET /api/v1/ingest/ping (the only feature method).
 *
 * Scaffold methods (ingest_catalog, ingest_customers, ingest_orders,
 * ingest_browse, identity_merge, customer_export, customer_delete,
 * customer_opt_out) throw a NotImplementedException so callers see a
 * clear "added later" message. Sub-PRs 3.2+ replace the throw with
 * the real wp_remote_post body for each.
 *
 * Retry policy (RECENGINE_API_CONTRACT.md §6):
 *   - 429 + `retry_after_seconds` (body) or Retry-After header → respect
 *     it (waiting at most
 *     MAX_RETRY_AFTER_SECONDS, PRO-3817), exponential
 *     backoff (1s, 2s, 4s, 8s, 16s), max 5 attempts.
 *   - 5xx (500/502/503/504) → same backoff, max 5 attempts.
 *   - 4xx (non-429) → no retry, throw ApiException with the body's
 *     error_code so the caller can branch on `api_key_revoked` etc.
 *   - Exception: ingest_browse() (the storefront `/relay` forward),
 *     store_uninstall() (Disconnect / uninstall, CON-219; a refused setup
 *     link, CON-503) and
 *     console_entry() (the "Open Campaign Intelligence" button, CON-228)
 *     make ONE short attempt and never retry or wait (PRO-3620).
 *
 * Version handling (contract §3): every response carries
 * `X-Engine-Version`. The client warns (error_log) on a major-version
 * jump beyond what the plugin supports but does NOT refuse to work —
 * graceful degradation is explicit in the contract.
 *
 * Non-final: Bootstrap-injection tests double the class through
 * subclassing the request() method, the same pattern Smaily\Client
 * uses.
 */
class Client {

	/**
	 * Plugin's supported engine major version range. Bumps land in
	 * the same commit that handles a breaking-change migration.
	 */
	public const SUPPORTED_MAJOR = 1;

	/**
	 * The engine's "this account is deactivated" error code (contract §2).
	 * Answered with HTTP 403 by EVERY API-key-authenticated endpoint
	 * (§2–§14) for a suspended OR a purged/offboarded tenant. The `error`
	 * CODE is the only discriminator — the body's `tenant_status` is a fixed
	 * string the contract explicitly forbids branching on.
	 */
	public const ERROR_TENANT_INACTIVE = 'tenant_inactive';

	/**
	 * Fired after every request's last attempt (CON-290): '' or the
	 * engine's error code (`network_error` when no answer came), the HTTP
	 * method, and the URL path when it contains `/ingest/`, else ''.
	 * Report\ConnectionHealth listens. It never carries a customer
	 * identifier: the GDPR customer URLs (§8/§9/§10) hold the email in
	 * their path, so a path outside `/ingest/` is never passed.
	 */
	public const RESULT_HOOK = 'smaily_connect_engine_api_result';

	// ---------------------------------------------------------------
	// Path constants — every URL the plugin sends to the engine flows
	// through these. Single source of truth: sub-PR 3.1.2 split out
	// after an integration bug where SetupExchange called
	// /setup/exchange (wrong) while Client::ping happened to call
	// /api/v1/ingest/ping (right). Different call sites, no shared
	// definition, drift.
	//
	// Engine actually serves SETUP_EXCHANGE under /api/setup/exchange
	// (the /api prefix is consistent across the entire route
	// surface). Spec doc updated in the same commit to match.
	//
	// Where the engine returns its own endpoints map in the
	// setup-exchange response (RECENGINE_API_CONTRACT.md §7.1), Faas
	// 3.2's ingest path should prefer that map; these constants are
	// the fallback / type-safety anchor.
	// ---------------------------------------------------------------
	public const PATH_SETUP_EXCHANGE = '/api/setup/exchange';
	public const PATH_PING           = '/api/v1/ingest/ping';
	public const PATH_INGEST_CATALOG = '/api/v1/ingest/catalog';
	// §3b product-level soft removal (contract v1.3.0). The endpoints map does
	// NOT advertise a key for it yet (the v1.3.0 map is unchanged), so this
	// fallback is load-bearing for EVERY connection today, not just pre-exchange
	// calls — the "Map age" note in §1 is exactly this case.
	public const PATH_INGEST_CATALOG_REMOVE = '/api/v1/ingest/catalog/remove';
	// §3c nightly catalog manifest (contract v1.12.0). The map key is
	// `ingest_catalog_manifest`; this fallback serves a connection whose stored
	// exchange-time map predates it.
	public const PATH_INGEST_CATALOG_MANIFEST = '/api/v1/ingest/catalog/manifest';
	public const PATH_INGEST_CUSTOMERS        = '/api/v1/ingest/customers';
	public const PATH_INGEST_ORDERS           = '/api/v1/ingest/orders';
	public const PATH_INGEST_BROWSE           = '/api/v1/ingest/browse';
	public const PATH_INGEST_STOCK_ALERTS     = '/api/v1/ingest/stock-alerts';
	public const PATH_IDENTITY_MERGE          = '/api/v1/identity/merge';
	// GDPR customer endpoints carry the email in the URL PATH. The engine's
	// endpoints-map advertises these with a literal `{email}` placeholder (see
	// the contract endpoints map), so the substitution convention is `{email}`,
	// NOT sprintf `%s` — feeding a `{email}` URL through sprintf leaves it
	// unchanged and the engine receives the literal string `{email}`. These
	// fallbacks use the same `{email}` placeholder so map-path and fallback-path
	// substitute identically via templated_url().
	public const PATH_CUSTOMER_EXPORT_TMPL  = '/api/v1/customer/{email}/export';
	public const PATH_CUSTOMER_DELETE_TMPL  = '/api/v1/customer/{email}';
	public const PATH_CUSTOMER_OPT_OUT_TMPL = '/api/v1/customer/{email}/opt-out';
	// Automations config API (contract v1.1.0, §11–§13). The endpoints map
	// advertises these under the `automations_*` keys — but a connection
	// exchanged BEFORE v1.1.0 keeps its exchange-time map without them
	// (the "Map age" note in §1), so these fallbacks are load-bearing for
	// every existing connection, not just the rare pre-exchange call.
	public const PATH_AUTOMATIONS_CATALOG = '/api/v1/automations/catalog';
	public const PATH_AUTOMATIONS_CONFIG  = '/api/v1/automations/config';
	// §19 test send and §20 test-mode switch (contract v1.15.0, live since
	// 2026-11-26, CON-455). Map keys `automations_test_send` /
	// `automations_go_live`; a connection set up before the engine returned
	// them has neither, so these fallbacks serve it. `{key}` is a catalogue
	// key, substituted like `{email}` — never sprintf'd.
	public const PATH_AUTOMATIONS_TEST_SEND_TMPL = '/api/v1/automations/{key}/test-send';
	public const PATH_AUTOMATIONS_GO_LIVE_TMPL   = '/api/v1/automations/{key}/go-live';
	// Storefront recommendations (contract v1.9.0, §15). Map key
	// `recommendations_customer`; a connection exchanged before v1.9.0 has no
	// such key, so this fallback serves every existing connection.
	public const PATH_RECOMMENDATIONS_CUSTOMER = '/api/v1/recommendations/customer';
	// Email designs (contract v1.17.0, §22–§23). Map keys `emails_design_link`
	// and `emails_designs`; a connection exchanged before the engine returned
	// them has no such keys, so these fallbacks serve it. `{email_key}` is a
	// placeholder like `{email}` — substituted, never sprintf'd.
	public const PATH_EMAILS_DESIGN_LINK_TMPL = '/api/v1/emails/{email_key}/design-link';
	public const PATH_EMAILS_DESIGNS          = '/api/v1/emails/designs';
	// §16 disconnect (contract v1.14.0; "disconnect" since v1.18.0, CON-219).
	// Map key `store_uninstall`; a connection exchanged before v1.14.0 has no
	// such key, so this fallback serves it.
	public const PATH_STORE_UNINSTALL = '/api/v1/store/uninstall';
	// §24 console entry (v1.19.0, CON-228). Map key `console_entry`, which the
	// engine returns only while console entry is switched on.
	public const PATH_CONSOLE_ENTRY = '/api/v1/console/entry';
	// §25 history progress (v1.20.0, CON-248). Map key
	// `ingest_history_progress`; a connection set up before v1.20.0 has no
	// such key, so this fallback serves it.
	public const PATH_INGEST_HISTORY_PROGRESS = '/api/v1/ingest/history/progress';
	// §21 onboarding (v1.16.0; status v1.34.0, CON-175). No endpoints-map key:
	// the plugin calls both before it has a connection, so they use these.
	public const PATH_ONBOARDING_START  = '/api/v1/onboarding/start';
	public const PATH_ONBOARDING_STATUS = '/api/v1/onboarding/status';

	/** Default in-request retry ceiling — generous for one-shot calls (ping, setup). */
	public const DEFAULT_MAX_ATTEMPTS = 5;

	/**
	 * The whole-request bound, connect included, on a browse forward
	 * (PRO-3620). Browse is sent from inside a shopper's storefront request
	 * (the `/relay` proxy), so it gets one attempt of at most this long — the
	 * same bound the Magento relay uses (PRO-3575). store_uninstall() uses the
	 * same bound: Disconnect and uninstall wait on it (CON-219).
	 */
	public const BROWSE_TIMEOUT_SECONDS = 3;

	/** Default per-request HTTP timeout, in seconds. */
	public const DEFAULT_TIMEOUT_SECONDS = 15;

	/**
	 * The longest wait, in seconds, on an engine Retry-After before the next
	 * attempt (PRO-3817). A longer requested wait would hold the background
	 * worker for as long as the engine asks; the Magento connector uses the
	 * same cap.
	 */
	public const MAX_RETRY_AFTER_SECONDS = 60;

	private string $api_key;
	private string $base_url;

	/** @var array<string, string> Engine-returned endpoint URL map (keys like "ingest_catalog"). */
	private array $endpoints;

	private int $max_attempts;

	private RecEngineSettings $settings;

	private int $timeout_seconds;

	/** False for a client of a connection that is not the store's (CON-503). */
	private bool $announces_results = true;

	/**
	 * @param string                $api_key      Bearer key, e.g. "sk_8f3k2a...".
	 * @param string                $base_url     Engine origin, e.g. "https://intelligence.smaily.com".
	 * @param array<string, string> $endpoints    RecEngineSettings::endpoints() — the engine's own
	 *                                            URL map (source of truth for paths). Empty when a
	 *                                            caller only needs base_url + PATH_* constants (ping).
	 * @param int                   $max_attempts In-request retry ceiling. The flush job passes a
	 *                                            small value (1-2): a long sleep-backoff would block
	 *                                            the Action Scheduler worker, and the durable queue
	 *                                            already retries at the row level via next_retry_at.
	 * @param RecEngineSettings     $settings     Where a refusal is persisted (PRO-1893). Optional so
	 *                                            no call site has to change.
	 * @param int                   $timeout_seconds Per-request HTTP timeout. A storefront render
	 *                                            passes a short one (§15: a slow engine must not
	 *                                            hold up the shopper's page).
	 */
	public function __construct( string $api_key, string $base_url, array $endpoints = array(), int $max_attempts = self::DEFAULT_MAX_ATTEMPTS, ?RecEngineSettings $settings = null, int $timeout_seconds = self::DEFAULT_TIMEOUT_SECONDS ) {
		$this->api_key         = $api_key;
		$this->base_url        = rtrim( $base_url, '/' );
		$this->endpoints       = $endpoints;
		$this->max_attempts    = max( 1, $max_attempts );
		$this->settings        = $settings ?? new RecEngineSettings();
		$this->timeout_seconds = max( 1, $timeout_seconds );
	}

	/**
	 * Announce no answer on RESULT_HOOK: this client calls for a connection
	 * that is not the store's — the release of a refused setup link
	 * (CON-503) — so ConnectionHealth must not read it as the store's.
	 */
	public function without_result_announcements(): self {
		$this->announces_results = false;
		return $this;
	}

	/**
	 * Health-check the configured tenant. Used by the Settings UI
	 * "Test connection" button.
	 *
	 * Return shape per contract §7.2:
	 *   ok, tenant_id, tenant_name, engine_version, tenant_status,
	 *   endpoints_available, server_time.
	 *
	 * Declared as array<string, mixed> rather than a strict shape so
	 * the caller can defensively isset() each field — the engine
	 * version could change the response shape under minor-bump rules
	 * and we want graceful degradation, not phpstan exceptions.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ping(): array {
		$answer = $this->request( 'GET', self::PATH_PING );
		// §2 `config.connection.prefix` wins over the stored one (CON-323).
		$this->settings->note_ping( $answer );
		return $answer;
	}

	// ---------------------------------------------------------------
	// Scaffold methods — Faas 3.2+ fills these in.
	// ---------------------------------------------------------------

	/**
	 * Batch-upsert catalog products. The engine UPSERTs per SKU and
	 * deduplicates per-product on (tenant_id, event_id), so a row resent
	 * by a flush-job retry — same products[].event_id — comes back 200
	 * {"deduplicated": true} rather than double-applied. That body is a
	 * SUCCESS to the caller (the flush job marks the row sent, never
	 * retries); request() only throws on real 4xx/5xx failures.
	 *
	 * URL comes from the engine's endpoints map (PATH preferred from the
	 * map's "ingest_catalog" key — full absolute URL), falling back to
	 * base_url + PATH_INGEST_CATALOG when the map isn't available.
	 *
	 * Wire wrapper key is `products` (§5). History is a flip-flop: the doc
	 * originally said `products`; the 3.2.4 live probe found the deployed
	 * engine then wanted `items` (we switched); W2 (engine `b5b1295`) renamed
	 * it back to `products` — a clean break, an `items`-wrapped payload now
	 * 400s `validation_failed` (fieldErrors: products Required). The W2 sync
	 * updated the doc but NOT this code; the mock (still enforcing `items`)
	 * hid the drift until the N-7.1 catalog live-walk — the first catalog
	 * live-request after W2 — caught it (LESSONS §2.6, the sync-vs-code gap).
	 *
	 * @param array<int, array<string, mixed>> $products
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ingest_catalog( array $products ): array {
		$url = $this->resolve_url( 'ingest_catalog', self::PATH_INGEST_CATALOG );
		return $this->request_url( 'POST', $url, array( 'products' => $products ) );
	}

	/**
	 * Product-level soft removal (tombstone) — POST /api/v1/ingest/catalog/remove
	 * (contract v1.3.0 §3b, PRO-1230). Tombstones EVERY catalog row whose
	 * `tags.product_id` matches (in_stock=false + recommendable=false; the rows
	 * are kept — the engine never hard-deletes catalog). The path for a platform
	 * HARD-delete, where the product's variants/SKUs are no longer enumerable.
	 *
	 * `$product_ids` carry the RAW (un-prefixed) canonical PARENT product ids —
	 * exactly what the catalog sync emits as `tags.product_id`
	 * (SkuResolver::product_group_id()), NEVER the `woo-`-prefixed `sku`.
	 *
	 * Idempotent: a re-removed or never-ingested id lands in the response's
	 * `not_found` (a success, not an error). Response:
	 * {ok, removed_products, rows_tombstoned, not_found}. A malformed wrapper
	 * (empty / >1000 / non-array) is a 400 → ApiException.
	 *
	 * Endpoint key `ingest_catalog_remove` is in the live setup-exchange map
	 * since engine 6b225fb — the PATH_INGEST_CATALOG_REMOVE fallback serves
	 * connections whose stored exchange-time map predates it.
	 *
	 * @param array<int, string> $product_ids 1..1000 raw parent product ids.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function catalog_remove( array $product_ids ): array {
		$url = $this->resolve_url( 'ingest_catalog_remove', self::PATH_INGEST_CATALOG_REMOVE );
		return $this->request_url( 'POST', $url, array( 'product_ids' => $product_ids ) );
	}

	/**
	 * The store's complete product list — POST /api/v1/ingest/catalog/manifest
	 * (contract v1.12.0 §3c). One request, 0–50,000 `{sku, in_stock}` items;
	 * the engine tombstones every product missing from it, takes the list's
	 * `in_stock` where it differs, and only counts skus it does not have. Its
	 * guard removes nothing for an empty list or one that would remove more
	 * than 20 % of the live catalog. Response: {ok, products_in_manifest,
	 * removed, stock_fixed, missing_in_engine, guard_tripped, guard_reason,
	 * would_remove}. One bad item is a 400 validation_failed for the whole list.
	 *
	 * @param array<int, array{sku: string, in_stock: bool}> $products
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function catalog_manifest( array $products ): array {
		$url = $this->resolve_url( 'ingest_catalog_manifest', self::PATH_INGEST_CATALOG_MANIFEST );
		return $this->request_url( 'POST', $url, array( 'products' => $products ) );
	}

	/**
	 * Batch-upload customers to POST /api/v1/ingest/customers.
	 *
	 * Wrapper key is `customers` (W4 §4 email-first contract), live-verified
	 * against the deployed engine in the 3.3.1 wrapper probe: a single
	 * {customers:[...]} item returned 200 processed:1 — no products→items-style
	 * surprise like catalog had (LESSONS §2.4). Identity is email; the engine
	 * UPSERTs on (tenant_id, email), case-insensitive.
	 *
	 * Per-item D6 partial success: a 2xx body carries
	 * {ok, processed, deduplicated, errors:[{index, email?, field, message}]};
	 * the customer flusher (3.3.2) reads errors[] from this return value and
	 * splits the batch. A wrapper-level failure (non-array / empty / >100) is a
	 * 400 and throws ApiException carrying the body's `details` (F3-18).
	 *
	 * @param array<int, array<string, mixed>> $customers 1..100 customer objects.
	 *
	 * @return array<string, mixed> The decoded engine response (D6 shape).
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ingest_customers( array $customers ): array {
		$url = $this->resolve_url( 'ingest_customers', self::PATH_INGEST_CUSTOMERS );
		return $this->request_url( 'POST', $url, array( 'customers' => $customers ) );
	}

	/**
	 * Batch-upload orders to POST /api/v1/ingest/orders.
	 *
	 * Wrapper key is `orders` (W5 §5); the batch cap is **50** orders per
	 * request (lower than the 100 for catalog/customers — orders carry nested
	 * line items and are heavier). Order natural key is
	 * `(tenant_id, external_order_id)`; the customer is referenced by
	 * `customer_email` and auto-created engine-side. Items are fully replaced
	 * on re-ingest of an existing order.
	 *
	 * Per-item D6 partial success: a 2xx body carries
	 * {ok, processed, deduplicated, errors:[{index, external_order_id?, field,
	 * message}]}; the order flusher (3.3-orders.2) splits the batch from
	 * errors[]. Attribution is async — the response carries no attribution
	 * counts. A wrapper-level failure (non-array / empty / >50) is a 400 and
	 * throws ApiException carrying the body's `details` (F3-18).
	 *
	 * @param array<int, array<string, mixed>> $orders 1..50 order objects.
	 *
	 * @return array<string, mixed> The decoded engine response (D6 shape).
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ingest_orders( array $orders ): array {
		$url = $this->resolve_url( 'ingest_orders', self::PATH_INGEST_ORDERS );
		return $this->request_url( 'POST', $url, array( 'orders' => $orders ) );
	}

	/**
	 * Send shoppers' back-in-stock requests and cancels to POST
	 * /api/v1/ingest/stock-alerts (§6c, CON-360). Wrapper `requests`, 1..100
	 * items, each with its own `event_id`. The 2xx body is D6 plus
	 * `skipped` / `skipped_items[]` ({index, reason}) for items the engine
	 * accepted and did not store; StockAlertFlusher reads it. A connection
	 * set up before the endpoint map carried `ingest_stock_alerts` uses the
	 * fallback path.
	 *
	 * @param array<int, array<string, mixed>> $requests 1..100 request or cancel items.
	 *
	 * @return array<string, mixed> The decoded engine response.
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ingest_stock_alerts( array $requests ): array {
		$url = $this->resolve_url( 'ingest_stock_alerts', self::PATH_INGEST_STOCK_ALERTS );
		return $this->request_url( 'POST', $url, array( 'requests' => $requests ) );
	}

	/**
	 * Batch-upload browse events to POST /api/v1/ingest/browse.
	 *
	 * Wrapper key is `events` (§6); the batch cap is **100** events per
	 * request and the engine rate limit is higher (500 req/sec — browse is the
	 * highest-volume endpoint). Browse has **no Layer-1 natural key**, so a
	 * **missing `event_id` is a per-item error** (not a silent no-dedup insert);
	 * the plugin-side beacon proxy already rejects event_id-less events before
	 * they reach here, but the engine is the strict validator (D6).
	 *
	 * Per-item D6 partial success: a 2xx body carries
	 * {ok, processed, deduplicated, errors:[{index, field, message}]} plus the
	 * informational sub-counts {with_customer_match, anonymous, retroactive_bound,
	 * duplicates_skipped}. Unlike the server-originated ingest domains
	 * (catalog/customers/orders), browse is NOT drained through the
	 * IngestQueue/Flusher — it is client-buffered telemetry forwarded
	 * synchronously by the beacon proxy (best-effort; a lost batch is
	 * acceptable). A wrapper-level failure (non-array / empty / >100) is a 400
	 * and throws ApiException carrying the body's `details` (F3-18).
	 *
	 * PRO-3620: because the beacon proxy forwards from inside a shopper's
	 * request, this is ONE attempt bounded by BROWSE_TIMEOUT_SECONDS, with no
	 * redirect, no retry and no back-off or Retry-After wait — whatever
	 * `$max_attempts` the client was built with. A slow, failing or
	 * throttling engine costs the batch, never a storefront worker. Every
	 * other call keeps the retry policy.
	 *
	 * @param array<int, array<string, mixed>> $events 1..100 browse-event objects.
	 *
	 * @return array<string, mixed> The decoded engine response (D6 shape).
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function ingest_browse( array $events ): array {
		$url = $this->resolve_url( 'ingest_browse', self::PATH_INGEST_BROWSE );

		return $this->request_url( 'POST', $url, array( 'events' => $events ), true );
	}

	/**
	 * Bind an anonymous session's browse history to a known customer (§7) —
	 * the explicit login-driven counterpart to the engine's automatic
	 * browse-event retroactive binding (§6). The body is a single object (NOT a
	 * batch wrapper): `{ anon_session_id?, smaily_visitor_token?, customer_email
	 * (required), customer_external_id?, merge_ts (required), merge_reason? }`,
	 * with at least one of anon_session_id / smaily_visitor_token present.
	 *
	 * The customer must already exist (the A-filter ingests every registered
	 * user) — a 404 `customer_not_found` means it doesn't yet; the caller logs
	 * + skips, since the next email-carrying browse event binds it retroactively
	 * anyway. Idempotent: the same merge twice is a no-op engine-side.
	 *
	 * @param array<string, mixed> $merge
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (incl. 404 customer_not_found) or network failure.
	 */
	public function merge_identity( array $merge ): array {
		$url = $this->resolve_url( 'identity_merge', self::PATH_IDENTITY_MERGE );
		return $this->request_url( 'POST', $url, $merge );
	}

	/**
	 * GDPR Art 15 export (§8) — all engine-held rec data for a customer. The
	 * caller (the WP exporter) selects which sections are personal data to
	 * surface (DATA_MODEL_GDPR.md); this just returns the raw §8 body. A 404
	 * means the customer has no engine record yet — the exporter treats that as
	 * "no engine data", not an error.
	 *
	 * @param array<string, string> $query Optional `format` / `since`.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (incl. 404 not_found) or network failure.
	 */
	public function customer_export( string $email, array $query = array() ): array {
		$url = $this->templated_url( 'customer_export', self::PATH_CUSTOMER_EXPORT_TMPL, '{email}', $email, true );
		if ( $query !== array() ) {
			$url .= '?' . http_build_query( $query );
		}
		return $this->request_url( 'GET', $url );
	}

	/**
	 * GDPR Art 17 erase (§9) — full deletion (CASCADE incl. rec_attribution +
	 * visitor_tokens). Idempotent: a second DELETE returns 404 (already gone),
	 * which the eraser treats as success.
	 *
	 * @param array<string, mixed> $body Optional { confirm, reason }.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (incl. 404) or network failure.
	 */
	public function customer_delete( string $email, array $body = array() ): array {
		$url = $this->templated_url( 'customer_delete', self::PATH_CUSTOMER_DELETE_TMPL, '{email}', $email, true );
		return $this->request_url( 'DELETE', $url, $body !== array() ? $body : null );
	}

	/**
	 * GDPR Art 21 opt-out (§10) — exclude the customer from future
	 * recommendations (data retained, reversible). The body carries
	 * { opt_out, reason?, opted_out_at? }.
	 *
	 * @param array<string, mixed> $body
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx or network failure.
	 */
	public function customer_opt_out( string $email, array $body ): array {
		$url = $this->templated_url( 'customer_opt_out', self::PATH_CUSTOMER_OPT_OUT_TMPL, '{email}', $email, true );
		return $this->request_url( 'POST', $url, $body );
	}

	/**
	 * Trigger catalog for engine-run automations (§11) — the automation
	 * triggers available FOR THIS STORE (sector-filtered per tenant). Returns
	 * `{triggers: [{key, name_et, name_en, description_et, description_en,
	 * recipe_et}], language_modes, docs}`. The list changes with engine
	 * deploys, so callers render it dynamically — never hardcode trigger keys
	 * or a count — and link the merchant to the response's `docs` URL rather
	 * than a hardcoded one. Read-only; never cached plugin-side (F3-51).
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function automations_catalog(): array {
		$url = $this->resolve_url( 'automations_catalog', self::PATH_AUTOMATIONS_CATALOG );
		return $this->request_url( 'GET', $url );
	}

	/**
	 * Current automation configuration rows (§12) — `{configs: [...]}`, each
	 * row the eight §13 fields plus the read-only `configured_via` +
	 * `updated_at` (engine-written; never round-tripped into a PUT). Rows
	 * exist only for triggers configured at least once — an empty `configs`
	 * on a fresh tenant means everything is off (fail-closed). The engine's
	 * GET is the source of truth; the plugin stores no local copy (F3-51).
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (non-429) or unrecoverable network failure.
	 */
	public function automations_config(): array {
		$url = $this->resolve_url( 'automations_config', self::PATH_AUTOMATIONS_CONFIG );
		return $this->request_url( 'GET', $url );
	}

	/**
	 * Save the merchant's automation configuration (§13) — full-selection
	 * UPSERT on `(tenant_id, trigger_key)`, wrapper `{configs: [...]}`,
	 * 1..50 rows, all 8 row fields required on every row. PUT never deletes:
	 * a trigger absent from the body keeps its stored config (disable =
	 * send the row with `enabled: false`). Validation is ALL-OR-NOTHING
	 * (unlike ingest's per-item D6 partial success): a 422 means NOTHING was
	 * written — the thrown ApiException carries the body's indexed D6-style
	 * `errors[]` (`{index?, trigger_key?, field, message}`) via `errors()`,
	 * so the caller can bind each error to its row/field and retry the whole
	 * corrected selection.
	 *
	 * @param array<int, array<string, mixed>> $configs 1..50 config rows.
	 *
	 * @return array<string, mixed> `{ok: true, upserted: N}` on success.
	 *
	 * @throws ApiException On 4xx (non-429, incl. the 422 above) or unrecoverable network failure.
	 */
	public function put_automations_config( array $configs ): array {
		$url = $this->resolve_url( 'automations_config', self::PATH_AUTOMATIONS_CONFIG );
		return $this->request_url( 'PUT', $url, array( 'configs' => $configs ) );
	}

	/**
	 * Send one test email of a catalogue email to one address the shop admin
	 * typed (§19, CON-455). `$body` is `{email, language?}`. The engine adds
	 * the address to the store's Smaily list as a test contact. Each accepted
	 * call sends one email, so the caller builds this client with ONE attempt:
	 * a retried 502 could send a second email.
	 *
	 * @param array<string, string> $body
	 *
	 * @return array<string, mixed> `{ok, trigger_key, accepted_at, sender}`.
	 *
	 * @throws ApiException On 4xx (404 unknown_automation, 409 not_ready /
	 *                      sender_refused, 422, 429) / 5xx or network failure.
	 */
	public function automation_test_send( string $trigger_key, array $body ): array {
		$url = $this->templated_url( 'automations_test_send', self::PATH_AUTOMATIONS_TEST_SEND_TMPL, '{key}', $trigger_key );
		return $this->request_url( 'POST', $url, $body );
	}

	/**
	 * Switch one catalogue email's test mode off (`live: true`, with the
	 * admin's confirmation) or back on (`live: false`) (§20, CON-455).
	 *
	 * @param array<string, mixed> $body `{live, confirmed?, switched_by?}`.
	 *
	 * @return array<string, mixed> `{ok, trigger_key, changed, setup_state, live_since, daily_limit}`.
	 *
	 * @throws ApiException On 4xx (404 unknown_automation, 409 go_live_blocked,
	 *                      422, 429) / 5xx or network failure.
	 */
	public function automation_go_live( string $trigger_key, array $body ): array {
		$url = $this->templated_url( 'automations_go_live', self::PATH_AUTOMATIONS_GO_LIVE_TMPL, '{key}', $trigger_key );
		return $this->request_url( 'POST', $url, $body );
	}

	/**
	 * The current recommendations of one logged-in shopper, for the store to
	 * show (§15) — `{slots: [...]}`, up to `$limit` slots, possibly empty. The
	 * shopper is named by the store's own customer id (the `external_id` sent
	 * on customers ingest), never by an email. Read-only on the engine side.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx, an exhausted retry budget, or a network failure.
	 */
	public function customer_recommendations( string $customer_external_id, int $limit ): array {
		$url = $this->resolve_url( 'recommendations_customer', self::PATH_RECOMMENDATIONS_CUSTOMER );
		return $this->request_url(
			'POST',
			$url,
			array(
				'customer_external_id' => $customer_external_id,
				'limit'                => $limit,
			)
		);
	}

	/**
	 * The current recommendations of a returning guest, named by the
	 * engine-issued visitor token (the `smaily_rec_uid` cookie) — the same
	 * §15 route as customer_recommendations() (contract v1.10.0): the body
	 * carries `smaily_visitor_token` IN PLACE OF `customer_external_id`. Never
	 * send both — the engine then uses the customer id and ignores the token.
	 * The answer and its empty-answer rules are the customer id's; an unknown,
	 * expired or other-tenant token gets the same `{slots: []}`.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx, an exhausted retry budget, or a network failure.
	 */
	public function visitor_recommendations( string $visitor_token, int $limit ): array {
		$url = $this->resolve_url( 'recommendations_customer', self::PATH_RECOMMENDATIONS_CUSTOMER );
		return $this->request_url(
			'POST',
			$url,
			array(
				'smaily_visitor_token' => $visitor_token,
				'limit'                => $limit,
			)
		);
	}

	/**
	 * A one-time link to the engine's design page for one email (§22) —
	 * `{url, expires_at}`. The link is opened at once in a new tab and never
	 * stored or logged. `$body` carries the optional `return_url` and
	 * `language`; an empty body is sent as `{}`.
	 *
	 * @param array<string, string> $body
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (incl. 404 unknown_email, 422) or network failure.
	 */
	public function email_design_link( string $email_key, array $body ): array {
		$url = $this->templated_url( 'emails_design_link', self::PATH_EMAILS_DESIGN_LINK_TMPL, '{email_key}', $email_key );
		return $this->request_url( 'POST', $url, $body );
	}

	/**
	 * Every email design of the store (§23) — `{emails: [...]}`, one item per
	 * email key the store can design, with its design state and Smaily ids.
	 * Read when the email settings open and on return from the design page,
	 * never before a send run.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException On 4xx (incl. 404 while the engine does not offer it) or network failure.
	 */
	public function email_designs(): array {
		return $this->request_url( 'GET', $this->resolve_url( 'emails_designs', self::PATH_EMAILS_DESIGNS ) );
	}

	/**
	 * Tell the engine this connection ends (§16 "disconnect", CON-219): the
	 * engine revokes the calling key; a store left with no active connection
	 * is paused — no recommendations, no writes to Smaily, no engine emails —
	 * never deleted, and a new setup exchange resumes it. No request body.
	 *
	 * Sent from Disconnect, from uninstall and for a setup link the store
	 * refuses (CON-503) while the admin waits, so it is
	 * ONE attempt bounded by BROWSE_TIMEOUT_SECONDS (the whole request,
	 * connect included), no redirect, no retry and no Retry-After wait.
	 *
	 * @return array<string, mixed> `{ok, status: connection_removed|store_paused, other_connections_remain}`.
	 *
	 * @throws ApiException On 4xx/5xx or network failure.
	 */
	public function store_uninstall(): array {
		return $this->request_url( 'POST', $this->resolve_url( 'store_uninstall', self::PATH_STORE_UNINSTALL ), null, true );
	}

	/**
	 * A one-time link that opens the store's Campaign Intelligence console
	 * (§24 console entry, CON-228) for the shop admin who pressed "Open
	 * Campaign Intelligence". `$email` is that admin's own email, never a
	 * customer's. The answer is `{url, expires_at}` for every valid request:
	 * the console page, not the plugin, decides who gets in.
	 *
	 * The admin waits on it and each press must cost exactly one engine call,
	 * so it is ONE attempt bounded by BROWSE_TIMEOUT_SECONDS, no redirect, no
	 * retry and no Retry-After wait (as store_uninstall()). The link is never
	 * stored or logged here.
	 *
	 * @return array<string, mixed> `{url, expires_at}`.
	 *
	 * @throws ApiException On 4xx (404 while console entry is off) / 5xx or network failure.
	 */
	public function console_entry( string $email ): array {
		return $this->request_url( 'POST', $this->resolve_url( 'console_entry', self::PATH_CONSOLE_ENTRY ), array( 'email' => $email ), true );
	}

	/**
	 * Report where the history import stands (§25 history progress,
	 * CON-248): `{import_id, phase, horizon_start, entities}` — counts and
	 * dates only, never a person's data.
	 *
	 * The report runs on its own Action Scheduler action and must never hold
	 * up the import's batches queued behind it, so it is ONE attempt bounded
	 * by BROWSE_TIMEOUT_SECONDS, no redirect, no retry and no Retry-After
	 * wait. A failed report is tried again 5 minutes later by the caller
	 * (HistoryProgress), with the counts of that moment.
	 *
	 * @param array<string, mixed> $body
	 *
	 * @return array<string, mixed> `{ok, stale, import_id, phase, start_part_complete_at, complete_at, history}`.
	 *
	 * @throws ApiException On 4xx/5xx or network failure.
	 */
	public function history_progress( array $body ): array {
		return $this->request_url( 'POST', $this->resolve_url( 'ingest_history_progress', self::PATH_INGEST_HISTORY_PROGRESS ), $body, true );
	}

	/**
	 * Is the self-service start open? (§21 "Is the start open?", CON-175.)
	 * No key and no body: the answer is the same for every store. An admin
	 * page waits on it, so it is ONE attempt bounded by
	 * BROWSE_TIMEOUT_SECONDS, no redirect, no retry.
	 *
	 * @return array<string, mixed> `{start_open}`.
	 *
	 * @throws ApiException On a non-2xx answer or a network failure.
	 */
	public function onboarding_status(): array {
		return $this->request_url( 'GET', $this->base_url . self::PATH_ONBOARDING_STATUS, null, true );
	}

	/**
	 * Start Campaign Intelligence for a store with no engine store (§21,
	 * CON-175). The body carries the Smaily API password, so it is sent from
	 * the server only and never logged; the client is built without a key.
	 * The engine checks the login with one Smaily call before it answers, so
	 * the caller builds this client with one attempt and a longer timeout
	 * than BROWSE_TIMEOUT_SECONDS. No redirect is followed (request_url()).
	 *
	 * @param array<string, string> $body
	 *
	 * @return array<string, mixed> `{start_url, expires_at, display?}`.
	 *
	 * @throws ApiException On 4xx/5xx (401/403/404/409/429/502 per §21) or a network failure.
	 */
	public function onboarding_start( array $body ): array {
		return $this->request_url( 'POST', $this->base_url . self::PATH_ONBOARDING_START, $body );
	}

	// ---------------------------------------------------------------
	// Private request engine.
	// ---------------------------------------------------------------

	/**
	 * Resolve a wire endpoint URL. The engine-returned endpoints map is the
	 * source of truth — its values are full absolute URLs keyed like
	 * "ingest_catalog" (the engine's own naming; the plugin once read the
	 * unprefixed "catalog" and got a null URL, the 3.1.2-class bug). The
	 * PATH_* constant is the fallback for the rare pre-setup-exchange call
	 * where no map is stored. A relative map value (legacy shape) is
	 * defensively re-based on base_url.
	 */
	private function resolve_url( string $endpoint_key, string $fallback_path ): string {
		$mapped = isset( $this->endpoints[ $endpoint_key ] ) ? trim( (string) $this->endpoints[ $endpoint_key ] ) : '';
		if ( $mapped !== '' ) {
			if ( preg_match( '#^https?://#i', $mapped ) === 1 ) {
				return $mapped;
			}
			return $this->base_url . '/' . ltrim( $mapped, '/' );
		}
		return $this->base_url . $fallback_path;
	}

	/**
	 * Build an endpoint URL that carries a value in its PATH by substituting
	 * a `{placeholder}` token (`{email}` for the GDPR customer URLs,
	 * `{email_key}` for the design link, `{key}` for an automation's test send and
	 * test-mode switch). The engine advertises these URLs
	 * with the literal token (in both the endpoints-map value and our
	 * fallback template), so the substitution is a str_replace — NOT sprintf,
	 * which would silently leave a `{email}`-style URL unchanged and send the
	 * literal placeholder to the engine. The value is rawurlencoded for the
	 * path segment. With `$legacy_sprintf` (the GDPR customer URLs only), a
	 * resolved URL that carries no token but still has a legacy `%s` is
	 * handled too, as a defensive fallback.
	 */
	private function templated_url( string $endpoint_key, string $fallback_template, string $placeholder, string $value, bool $legacy_sprintf = false ): string {
		$url = $this->resolve_url( $endpoint_key, $fallback_template );
		$enc = rawurlencode( $value );
		if ( strpos( $url, $placeholder ) !== false ) {
			return str_replace( $placeholder, $enc, $url );
		}
		if ( $legacy_sprintf && strpos( $url, '%s' ) !== false ) {
			return sprintf( $url, $enc );
		}
		return $url;
	}

	/**
	 * Issue a request against a path relative to base_url. Thin wrapper over
	 * request_url() for the constant-path callers (ping).
	 *
	 * @param array<string, mixed>|null $body Request body for non-GET methods.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException
	 */
	protected function request( string $method, string $path, ?array $body = null ): array {
		return $this->request_url( $method, $this->base_url . $path, $body );
	}

	/**
	 * Issue a request against a fully-resolved URL, with the retry policy.
	 *
	 * @param array<string, mixed>|null $body           Request body for non-GET methods.
	 * @param bool                      $single_attempt One attempt bounded by BROWSE_TIMEOUT_SECONDS,
	 *                                                  no redirect, no retry and no Retry-After wait
	 *                                                  (ingest_browse(), PRO-3620; store_uninstall(),
	 *                                                  CON-219; console_entry(), CON-228;
	 *                                                  history_progress(), CON-248;
	 *                                                  onboarding_status(), CON-175).
	 *
	 * @return array<string, mixed>
	 *
	 * @throws ApiException
	 */
	protected function request_url( string $method, string $url, ?array $body = null, bool $single_attempt = false ): array {
		$attempts     = 0;
		$backoff      = 1;
		$max_attempts = $single_attempt ? 1 : $this->max_attempts;
		// Encoded once: every attempt sends the same bytes. An empty body is
		// the JSON object `{}` (§22), not the list `[]` wp_json_encode() makes.
		$json = $body !== null ? ( $body === array() ? '{}' : (string) wp_json_encode( $body ) ) : null;
		// The key-less §21 onboarding calls (CON-175) run before any
		// connection exists: they never follow a redirect (the start's body
		// carries the Smaily password, which a 301/307/308 must never resend
		// elsewhere) and never announce a result (there is no engine
		// connection whose health they could describe).
		$onboarding = in_array(
			$url,
			array( $this->base_url . self::PATH_ONBOARDING_START, $this->base_url . self::PATH_ONBOARDING_STATUS ),
			true
		);
		// Neither does a client of a connection that is not the store's.
		$announce = ! $onboarding && $this->announces_results;

		while ( true ) {
			++$attempts;

			$args = array(
				'method'  => $method,
				'timeout' => $single_attempt ? self::BROWSE_TIMEOUT_SECONDS : $this->timeout_seconds,
				'headers' => array(
					'User-Agent' => sprintf(
						'SmailyConnect-WooPlugin/%s',
						defined( 'SMAILY_CONNECT_VERSION' ) ? (string) SMAILY_CONNECT_VERSION : '0.0.0'
					),
				),
			);
			// The §21 onboarding calls have no key (CON-175).
			if ( $this->api_key !== '' ) {
				$args['headers']['Authorization'] = 'Bearer ' . $this->api_key;
			}
			if ( $json !== null ) {
				$args['headers']['Content-Type'] = 'application/json';
				$args['body']                    = $json;
			}
			if ( $single_attempt || $onboarding ) {
				// Each redirect hop would get its own timeout.
				$args['redirection'] = 0;
			}

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				if ( $attempts >= $max_attempts ) {
					if ( $announce ) {
						$this->announce_result( 'network_error', $method, $url );
					}
					// The WP_Error's code, never its text (CON-301).
					throw new ApiException(
						0,
						'network_error',
						sprintf( 'Engine unreachable after %d attempts: %s', $attempts, $response->get_error_code() )
					);
				}
				$this->sleep_with_backoff( $backoff );
				$backoff *= 2;
				continue;
			}

			$status   = (int) wp_remote_retrieve_response_code( $response );
			$raw_body = (string) wp_remote_retrieve_body( $response );
			$decoded  = json_decode( $raw_body, true );
			$decoded  = is_array( $decoded ) ? $decoded : array();

			$this->check_engine_version( wp_remote_retrieve_header( $response, 'x-engine-version' ) );

			if ( $status >= 200 && $status < 300 ) {
				if ( $announce ) {
					$this->announce_result( '', $method, $url );
				}
				return $decoded;
			}

			$is_retryable = ( $status === 429 || ( $status >= 500 && $status < 600 ) );
			if ( $is_retryable && $attempts < $max_attempts ) {
				$retry_after = self::retry_after_of( $decoded, $response );
				$sleep_for   = $retry_after > 0 ? min( $retry_after, self::MAX_RETRY_AFTER_SECONDS ) : $backoff;
				$this->sleep_with_backoff( $sleep_for );
				$backoff *= 2;
				continue;
			}

			$error_code = isset( $decoded['error'] ) ? (string) $decoded['error'] : 'http_' . $status;
			$message    = isset( $decoded['message'] ) ? (string) $decoded['message'] : sprintf( 'Engine returned HTTP %d', $status );

			if ( $status === 403 && $error_code === self::ERROR_TENANT_INACTIVE ) {
				$this->record_tenant_refusal( $error_code );
			}

			$retry_after = $status === 429 ? self::retry_after_of( $decoded, $response ) : 0;

			if ( $announce ) {
				$this->announce_result( $error_code, $method, $url );
			}

			throw new ApiException( $status, $error_code, $message, $decoded, $retry_after > 0 ? $retry_after : null );
		}
	}

	/**
	 * Tell the installation report how this request went (CON-290,
	 * RESULT_HOOK): '' or the error code, the method, and the URL path only
	 * when it is an `/ingest/` path. A code only, never a message text or a
	 * customer identifier. Not called for the §21 onboarding calls.
	 */
	private function announce_result( string $error_code, string $method, string $url ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- wp_parse_url() only adds a PHP < 5.4.7 fallback; the plugin needs PHP 8.0, and this runs on every engine call, unit tests included.
		$path = (string) parse_url( $url, PHP_URL_PATH );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the constant value IS the plugin prefix (smaily_connect_*); PCP can't resolve self::CONST.
		do_action( self::RESULT_HOOK, $error_code, $method, strpos( $path, '/ingest/' ) !== false ? $path : '' );
	}

	/**
	 * The wait, in seconds, an engine answer asks for: the body's
	 * `retry_after_seconds` (contract §2 — the engine's own field; it emits
	 * no `Retry-After` header today), else the `Retry-After` header, else 0.
	 *
	 * @param array<string, mixed> $decoded  The decoded answer body.
	 * @param array<string, mixed> $response The wp_remote_request() answer.
	 */
	private static function retry_after_of( array $decoded, array $response ): int {
		$body = $decoded['retry_after_seconds'] ?? null;
		if ( is_numeric( $body ) && (int) ceil( (float) $body ) > 0 ) {
			return (int) ceil( (float) $body );
		}

		return max( 0, (int) wp_remote_retrieve_header( $response, 'retry-after' ) );
	}

	/**
	 * Engine version compatibility check. Contract §3 instructs us to
	 * NEVER refuse on version mismatch — data loss is a bigger risk
	 * than compatibility issues — so we log and continue. A future
	 * sub-PR can surface admin notices when the gap is too wide.
	 *
	 * @param string|mixed $header_value
	 */
	private function check_engine_version( $header_value ): void {
		$version = is_string( $header_value ) ? trim( $header_value ) : '';
		if ( $version === '' ) {
			return;
		}
		if ( ! preg_match( '/^(\d+)\./', $version, $m ) ) {
			return;
		}
		$major = (int) $m[1];
		if ( $major > self::SUPPORTED_MAJOR ) {
			\Smaily\Connect\Support\DebugLog::write(
				sprintf(
					'[smaily-connect rec-engine] Engine version %s is beyond plugin support range (<=%d.x). Continuing in graceful-degradation mode.',
					$version,
					self::SUPPORTED_MAJOR
				)
			);
		}
	}

	/**
	 * Persist the engine's outright refusal of this connection (contract §2).
	 * Every engine call funnels through request_url(), so this ONE chokepoint
	 * covers the flushers, the backfills' inline drain, the `/relay` proxy
	 * forward, the automations config calls, the health probe and the GDPR
	 * customer calls — no caller has to recognise the code itself.
	 *
	 * Protected so tests can observe it through the subclass-as-double idiom
	 * the rest of this class already uses — which is also why the code that
	 * triggered the refusal is still handed over, though only one code ever
	 * reaches here.
	 *
	 * @param string $error_code The engine error code (contract §2: `tenant_inactive`).
	 */
	protected function record_tenant_refusal( string $error_code ): void {
		$this->settings->mark_refused();
	}

	/**
	 * Real sleep in production; protected so tests can subclass and
	 * fast-forward.
	 */
	protected function sleep_with_backoff( int $seconds ): void {
		if ( $seconds > 0 ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_sleep
			sleep( $seconds );
		}
	}
}
