<?php
/**
 * Mock rec-engine router script for `php -S`.
 *
 * Loaded by RecEngineMockServer when an integration test needs the
 * engine but a live deploy isn't available (every CI run, plus
 * local runs without RECENGINE_LIVE=1). Implements just enough of
 * RECENGINE_API_CONTRACT.md to exercise the plugin's connect /
 * ping / disconnect cycle:
 *
 *   POST /setup/exchange       one-time use; first call returns 200
 *                              + tenant config; subsequent calls
 *                              with the same token return 410.
 *   GET  /api/v1/ingest/ping   requires Authorization: Bearer sk_*;
 *                              401 without, 200 + tenant info with.
 *
 * Token state is persisted to /tmp/<state_file> so the "second use
 * returns 410" assertion works across multiple HTTP requests from
 * within a single test method.
 */

// Standard headers per contract §1.
header( 'Content-Type: application/json' );
header( 'Cache-Control: no-store' );
header( 'X-Engine-Version: 1.0.0' );

// Contract v1.20.0 `config.history` (§1 setup exchange, §2 ping, §25).
const MOCK_HISTORY_CONFIG = array(
	'start_months'   => 18,
	'horizon_months' => 60,
	'order'          => 'newest_first',
);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path   = parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) ?? '/';

$state_file = sys_get_temp_dir() . '/smaily-rec-mock-state.json';
$state      = file_exists( $state_file )
	? json_decode( (string) file_get_contents( $state_file ), true )
	: array();
if ( ! is_array( $state ) ) {
	$state = array();
}

function reply( int $status, array $body ): void {
	http_response_code( $status );
	echo json_encode( $body );
	exit;
}

function save_state( string $path, array $state ): void {
	file_put_contents( $path, json_encode( $state ) );
}

/**
 * The calling connection's scope (contract v1.33.0 §1 "Connection prefix",
 * CON-323), mirroring the engine's lib/tenants/connection-prefix.ts: `own` is
 * the connection's prefix ('' = a connection without one), `assigned` every
 * prefix the store has. A test sets them with
 * RecEngineMockServer::set_connection_prefix() / set_assigned_prefixes(), or
 * the setup exchange assigns one.
 *
 * @return array{own: string, assigned: array<int, string>}
 */
function connection_scope( array $state ): array {
	$own      = isset( $state['connection_prefix'] ) ? (string) $state['connection_prefix'] : '';
	$assigned = ( isset( $state['assigned_prefixes'] ) && is_array( $state['assigned_prefixes'] ) ) ? array_map( 'strval', $state['assigned_prefixes'] ) : array();
	if ( $own !== '' && ! in_array( $own, $assigned, true ) ) {
		$assigned[] = $own;
	}
	return array(
		'own'      => $own,
		'assigned' => $assigned,
	);
}

/** The engine's inConnectionScope(): a key of the caller's connection. */
function in_connection_scope( string $key, array $scope ): bool {
	if ( $scope['own'] !== '' ) {
		return strpos( $key, $scope['own'] ) === 0;
	}
	foreach ( $scope['assigned'] as $prefix ) {
		if ( strpos( $key, $prefix ) === 0 ) {
			return false;
		}
	}
	return true;
}

/** The engine's connectionMismatchMessage(). */
function connection_mismatch_message( array $scope, string $field ): string {
	return $scope['own'] !== ''
		? sprintf( "connection_prefix_mismatch: %s must start with this connection's prefix '%s' (config.connection.prefix)", $field, $scope['own'] )
		: sprintf( "connection_prefix_mismatch: %s starts with another connection's prefix", $field );
}

/**
 * Contract v1.36.0 §3/§4 (CON-382): a price group name is 1–72 characters
 * of letters, digits and `_ . : -`, starting with a letter or digit, and
 * in a prefixed connection starts with the connection's prefix. Null when
 * the name is valid, else the error message.
 *
 * @param mixed $name
 */
function price_group_name_error( $name, array $scope, string $field ): ?string {
	if ( ! is_string( $name ) || strlen( $name ) > 72 || ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9_.:-]*$/', $name ) ) {
		return 'Invalid price group name';
	}
	return in_connection_scope( $name, $scope ) ? null : connection_mismatch_message( $scope, $field );
}

/**
 * Contract v1.36.0 §3 `group_prices`: absent, null or {} = none; else at
 * most 50 groups, each a valid name with a number of at least 0.01. Null
 * when valid, else `[field, message]` of the per-item error.
 *
 * @return array{0: string, 1: string}|null
 */
function group_prices_error( array $product, array $scope ): ?array {
	if ( ! array_key_exists( 'group_prices', $product ) || $product['group_prices'] === null ) {
		return null;
	}
	$prices = $product['group_prices'];
	if ( ! is_array( $prices ) ) {
		return array( 'group_prices', 'Expected object, received ' . gettype( $prices ) );
	}
	if ( count( $prices ) > 50 ) {
		return array( 'group_prices', 'At most 50 price groups per product' );
	}
	foreach ( $prices as $group => $price ) {
		$field   = 'group_prices.' . $group;
		$message = price_group_name_error( (string) $group, $scope, $field );
		if ( $message !== null ) {
			return array( $field, $message );
		}
		if ( ! ( is_int( $price ) || is_float( $price ) ) || $price < 0.01 ) {
			return array( $field, 'Number must be greater than or equal to 0.01' );
		}
	}
	return null;
}

// Every request that actually reaches the engine is counted, so a test can
// assert the OPPOSITE: after a `403 tenant_inactive`, the plugin must stop
// sending, and "zero further requests" is only provable from the receiving
// end (PRO-1893).
$state['request_count'] = ( isset( $state['request_count'] ) ? (int) $state['request_count'] : 0 ) + 1;
// The order of the requests (method + path, no body), so a test can prove one
// call came before another — e.g. §4 before §7 at a login (CON-268).
$state['request_paths']   = isset( $state['request_paths'] ) && is_array( $state['request_paths'] ) ? $state['request_paths'] : array();
$state['request_paths'][] = $method . ' ' . $path;
save_state( $state_file, $state );

// Deactivated-tenant switch (contract §2). A test flips `tenant_inactive` in
// the state file; every API-key-authenticated route then answers the §2 body
// — byte-identical for a suspended and a purged tenant, `tenant_status`
// included, which is a FIXED string senders must not branch on. The
// unauthenticated setup-exchange route is deliberately exempt: that is how a
// new connection is established after a deactivation. §16 disconnect is
// exempt too: the contract says a suspended store may still disconnect. The
// §21 onboarding routes take no key, so no tenant either.
if ( ! empty( $state['tenant_inactive'] ) && $path !== '/api/setup/exchange' && $path !== '/api/v1/store/uninstall' && strpos( $path, '/api/v1/onboarding/' ) !== 0 ) {
	reply(
		403,
		array(
			'error'         => 'tenant_inactive',
			'message'       => 'This tenant is currently deactivated. Contact engine administrator.',
			'tenant_status' => 'suspended',
		)
	);
}

// Rate-limit switch (contract §2, CON-236). A test sets `ingest_throttle`
// ({after, retry_after_seconds}); the ingest batch routes (catalog,
// customers, orders) then answer the §2 429 once `after` of them have been
// answered — the wait in the body and no Retry-After header, as the live
// engine does.
if ( isset( $state['ingest_throttle'] ) && is_array( $state['ingest_throttle'] )
	&& $method === 'POST'
	&& in_array( $path, array( '/api/v1/ingest/catalog', '/api/v1/ingest/customers', '/api/v1/ingest/orders' ), true )
) {
	$throttle_seen                  = (int) ( $state['ingest_throttle_seen'] ?? 0 );
	$state['ingest_throttle_seen'] = $throttle_seen + 1;
	save_state( $state_file, $state );
	if ( $throttle_seen >= (int) ( $state['ingest_throttle']['after'] ?? 0 ) ) {
		$wait = (int) ( $state['ingest_throttle']['retry_after_seconds'] ?? 5 );
		header( 'X-RateLimit-Limit: 100' );
		header( 'X-RateLimit-Remaining: 0' );
		reply(
			429,
			array(
				'error'               => 'rate_limit_exceeded',
				'message'             => sprintf( 'Rate limit exceeded. Retry after %d seconds.', $wait ),
				'retry_after_seconds' => $wait,
				'timestamp'           => gmdate( 'Y-m-d\TH:i:s\Z' ),
			)
		);
	}
}

// Privacy-request answers (CON-431). Every §9 delete and §10 opt-out is
// counted (`privacy_request_count`). A test sets `privacy_answers`, a list of
// HTTP statuses: each such request takes the next one — 429 with the wait
// `privacy_retry_after` in the body (no header, as the live engine answers),
// a 401 (`unauthorised`, a revoked key) or any 5xx. With the list empty
// the routes below answer as usual.
if ( ( $method === 'DELETE' && preg_match( '#^/api/v1/customer/[^/]+$#', $path ) )
	|| ( $method === 'POST' && preg_match( '#^/api/v1/customer/[^/]+/opt-out$#', $path ) )
) {
	$state['privacy_request_count'] = (int) ( $state['privacy_request_count'] ?? 0 ) + 1;
	$answers                        = ( isset( $state['privacy_answers'] ) && is_array( $state['privacy_answers'] ) ) ? $state['privacy_answers'] : array();
	$answer                         = $answers !== array() ? (int) array_shift( $answers ) : 0;
	$state['privacy_answers']       = $answers;
	save_state( $state_file, $state );
	if ( $answer === 429 ) {
		$wait = (int) ( $state['privacy_retry_after'] ?? 5 );
		reply(
			429,
			array(
				'error'               => 'rate_limit_exceeded',
				'message'             => sprintf( 'Rate limit exceeded. Retry after %d seconds.', $wait ),
				'retry_after_seconds' => $wait,
			)
		);
	}
	if ( $answer === 401 ) {
		reply( 401, array( 'error' => 'unauthorised', 'message' => 'Invalid API key.' ) );
	}
	if ( $answer >= 500 ) {
		reply( $answer, array( 'error' => 'internal_error', 'message' => 'Mock failure.' ) );
	}
}

/**
 * Automation trigger catalog (§11) — shared by GET /automations/catalog and
 * the PUT /automations/config trigger_key validation ("tundmatu trigger").
 * Mirrors the live shape exactly: all seven per-trigger fields (recipe_en
 * added in contract v1.2.0), plus the v1.38.0 `min_cooldown` engine rule on
 * the win-back trigger (CON-504). Keys are mock-stable so tests
 * can PUT against them; the CONTRACT says render dynamically, so plugin
 * tests must not assert this exact key list as "the" catalog.
 */
function automations_catalog_triggers(): array {
	return array(
		array(
			'key'            => 'replenish_due',
			'name_et'        => 'Taastäitumine',
			'name_en'        => 'Replenishment due',
			'description_et' => 'Käivitub, kui kliendi korduvtoode hakkab ennustuse järgi otsa saama.',
			'description_en' => "Fires when a customer's recurring product is predicted to run out.",
			'recipe_et'      => 'Ehita Smailys "form submitted" trigeriga automatsioon, mille kiri kasutab rec_replenish_sku + soovitusslotte.',
			'recipe_en'      => 'Build a Smaily automation with a "form submitted" trigger; the email uses rec_replenish_sku plus the recommendation slots.',
		),
		array(
			'key'            => 'winback_rescue',
			'name_et'        => 'Lahkumisohus klient',
			'name_en'        => 'Win-back risk',
			'description_et' => 'Käivitub, kui klient on ennustuse järgi lahkumas (ostumuster katkenud).',
			'description_en' => 'Fires when a customer is predicted to churn (purchase pattern broken).',
			'recipe_et'      => 'Ehita Smailys "form submitted" trigeriga win-back automatsioon soovitusslottidega.',
			'recipe_en'      => 'Build a Smaily win-back automation with a "form submitted" trigger and recommendation slots.',
			// §11 v1.38.0: the engine's minimum days between two of these
			// emails to one customer, whatever the stored cooldown_days.
			'engine_rules'   => array(
				array(
					'key'      => 'min_cooldown',
					'label_et' => 'Kaks sellist kirja ühele kliendile on vähemalt 30 päeva vahega.',
					'label_en' => 'Two of these emails to one customer are at least 30 days apart.',
					'params'   => array( 'cooldown_days' => 30 ),
				),
			),
		),
		array(
			'key'            => 'life_stage',
			'name_et'        => 'Elufaasi vahetus',
			'name_en'        => 'Life stage change',
			'description_et' => 'Käivitub, kui lemmiklooma elufaas vahetub (nt kutsikas → täiskasvanu).',
			'description_en' => 'Fires when a pet transitions life stage (e.g. puppy to adult).',
			'recipe_et'      => 'Ehita Smailys elufaasi-automatsioon; mootor enrollib kontakti õigel päeval.',
			'recipe_en'      => 'Build a Smaily life-stage automation; the engine enrols the contact on the right day.',
		),
	);
}

/**
 * Bearer-auth check shared by the automations routes (same regex as ping).
 */
function require_bearer_auth(): void {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}
}

// Sub-PR 3.1.2 — engine serves setup under /api/setup/exchange.
// The plugin (Client::PATH_SETUP_EXCHANGE) now sends to the same
// path; mock follows suit so integration tests exercise the live
// route shape, not a mock-only convenience.
if ( $method === 'POST' && $path === '/api/setup/exchange' ) {
	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );
	if ( ! is_array( $body ) || ! isset( $body['setup_token'] ) ) {
		reply(
			400,
			array(
				'error'      => 'invalid_request',
				'message'    => 'setup_token required',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	$token = (string) $body['setup_token'];

	// Honour state file: same token twice = 410.
	if ( isset( $state[ 'used_' . $token ] ) ) {
		reply(
			410,
			array(
				'error'          => 'setup_token_expired_or_used',
				'message'        => 'This setup token has already been used.',
				'regenerate_url' => 'https://mock-engine.test/admin/regenerate/' . $token,
				'request_id'     => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'      => gmdate( 'c' ),
			)
		);
	}

	// Tokens that start with "notfound_" simulate the "not found" case.
	if ( strpos( $token, 'notfound_' ) === 0 ) {
		reply(
			404,
			array(
				'error'      => 'setup_token_not_found',
				'message'    => 'Setup token not found.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	// v1.33.0 §1 (CON-323): record what the plugin declared, and give the
	// connection a prefix the way the engine does — only to a plugin with the
	// `connection_prefix` capability; a `previous_prefix` the store assigned
	// is reused, else the test's `setup_connection_prefix` (default '').
	$capabilities    = ( isset( $body['capabilities'] ) && is_array( $body['capabilities'] ) ) ? $body['capabilities'] : array();
	$previous_prefix = ( isset( $body['connection'] ) && is_array( $body['connection'] ) && array_key_exists( 'previous_prefix', $body['connection'] ) )
		? $body['connection']['previous_prefix']
		: null;
	$state['setup_requests'][] = array(
		'capabilities' => isset( $body['capabilities'] ) ? $body['capabilities'] : null,
		'connection'   => isset( $body['connection'] ) ? $body['connection'] : null,
	);
	$assigned = ( isset( $state['assigned_prefixes'] ) && is_array( $state['assigned_prefixes'] ) ) ? $state['assigned_prefixes'] : array();
	$prefix   = '';
	if ( in_array( 'connection_prefix', $capabilities, true ) ) {
		$prefix = is_string( $previous_prefix ) && in_array( $previous_prefix, $assigned, true )
			? $previous_prefix
			: ( isset( $state['setup_connection_prefix'] ) ? (string) $state['setup_connection_prefix'] : '' );
	}
	$state['connection_prefix'] = $prefix;
	if ( $prefix !== '' && ! in_array( $prefix, $assigned, true ) ) {
		$assigned[] = $prefix;
	}
	$state['assigned_prefixes'] = $assigned;

	// Anything else: success. Mark token used.
	$state[ 'used_' . $token ]   = true;
	$state[ 'api_key' ]          = 'sk_mock_' . bin2hex( random_bytes( 16 ) );
	// The connection's site URL — §17/§22 check a `return_url` host against it.
	$state['plugin_site_url'] = (string) ( $body['plugin_info']['site_url'] ?? '' );
	$state[ 'tenant_id' ]        = '00000000-0000-4000-8000-' . bin2hex( random_bytes( 6 ) );
	$state[ 'tenant_name' ]      = 'Mock Tenant';
	save_state( $state_file, $state );

	// Endpoints map MIRRORS the live engine response verified in 3.1.2:
	// keys carry the `ingest_` prefix (NOT bare "catalog") and values are
	// ABSOLUTE URLs (NOT relative paths). The plugin reads
	// endpoints()['ingest_catalog']; a mock serving the old unprefixed/
	// relative shape would pass while production got a null URL — exactly
	// the mock↔engine divergence the path-bug taught us to close. All 14
	// endpoints present (11 from the endpoints-map audit P2 #11, plus the
	// v1.1.0 `automations_*` keys, plus `ingest_catalog_remove` — added to
	// the live map by engine 6b225fb; the Client keeps its absolute-path
	// fallback for pre-6b225fb connections whose stored map lacks the key —
	// plus v1.12.0's `ingest_catalog_manifest`, plus the v1.14.0–v1.17.0
	// keys at the end of the map).
	$engine_base = sprintf( 'http://%s', $_SERVER['HTTP_HOST'] ?? 'localhost:9876' );
	reply(
		200,
		array(
			'tenant_id'       => $state['tenant_id'],
			'tenant_name'     => $state['tenant_name'],
			'api_key'         => $state['api_key'],
			'engine_base_url' => $engine_base,
			'engine_version'  => '1.0.0',
			// v1.25.0 §1: the engine store's Smaily account, or null when it
			// has none — null unless a test sets one, so a store's own
			// credentials never refuse a test's link by accident (CON-289).
			'smaily_subdomain' => isset( $state['setup_smaily_subdomain'] ) ? (string) $state['setup_smaily_subdomain'] : null,
			'endpoints'       => array(
				'ingest_ping'             => $engine_base . '/api/v1/ingest/ping',
				'ingest_catalog'          => $engine_base . '/api/v1/ingest/catalog',
				'ingest_catalog_remove'   => $engine_base . '/api/v1/ingest/catalog/remove',
				'ingest_catalog_manifest' => $engine_base . '/api/v1/ingest/catalog/manifest',
				'ingest_customers'        => $engine_base . '/api/v1/ingest/customers',
				'ingest_orders'           => $engine_base . '/api/v1/ingest/orders',
				'ingest_browse'           => $engine_base . '/api/v1/ingest/browse',
				'ingest_stock_alerts'     => $engine_base . '/api/v1/ingest/stock-alerts',
				// v1.20.0 §25 (CON-248 calls it). §24's `console_entry` is
				// left out: the engine returns it only while console entry
				// is switched on.
				'ingest_history_progress' => $engine_base . '/api/v1/ingest/history/progress',
				'identity_merge'          => $engine_base . '/api/v1/identity/merge',
				// `{email}` placeholder mirrors the LIVE engine endpoints map. A
				// `%s` here would mask a client that fails to substitute `{email}`
				// (the substitution bug a live-walk caught). The customer routes
				// below 404 on a literal-placeholder email to keep this honest.
				'customer_export'         => $engine_base . '/api/v1/customer/{email}/export',
				'customer_delete'         => $engine_base . '/api/v1/customer/{email}',
				'customer_opt_out'        => $engine_base . '/api/v1/customer/{email}/opt-out',
				'recommendations_preview' => $engine_base . '/api/v1/recommendations/preview',
				'recommendations_issue'   => $engine_base . '/api/v1/recommendations/issue',
				'recommendations_customer' => $engine_base . '/api/v1/recommendations/customer',
				'automations_catalog'     => $engine_base . '/api/v1/automations/catalog',
				'automations_config'      => $engine_base . '/api/v1/automations/config',
				// Keys the live engine returns since contract v1.14.0–v1.17.0
				// (the plugin calls `store_uninstall` — §16, CON-219 — and the
				// two `emails_*` keys). `{key}` / `{email_key}`
				// are placeholders like `{email}`; the reply must still pass
				// SetupExchange::is_allowed_reply(). §19/§20's keys are
				// returned since v1.37.2 (2026-11-26); the plugin calls
				// neither endpoint.
				'store_uninstall'         => $engine_base . '/api/v1/store/uninstall',
				'automations_setup_link'  => $engine_base . '/api/v1/automations/{key}/setup-link',
				'automations_test_send'   => $engine_base . '/api/v1/automations/{key}/test-send',
				'automations_go_live'     => $engine_base . '/api/v1/automations/{key}/go-live',
				'store_branding'          => $engine_base . '/api/v1/store/branding',
				'emails_design_link'      => $engine_base . '/api/v1/emails/{email_key}/design-link',
				'emails_designs'          => $engine_base . '/api/v1/emails/designs',
			),
			'config'          => array(
				'tracking_cookie_name' => 'smaily_rec_uid',
				'session_cookie_name'  => 'smaily_anon_sid',
				'rec_id_cookie_name'   => 'smaily_rec_id',
				'context_cookie_name'  => 'smaily_rec_ctx',
				'cookie_ttl_days'      => 365,
				'session_ttl_days'     => 30,
				'rate_limit_browse'    => 500,
				'rate_limit_other'     => 100,
				'batch_size_max'       => 100,
				// v1.20.0: a nested object in `config` — the stored config
				// must still parse and every flat key keep working.
				'history'              => MOCK_HISTORY_CONFIG,
				// v1.33.0 §1: the connection's code prefix (CON-323); a
				// test answers a malformed one with `setup_prefix_answer`.
				'connection'           => array( 'prefix' => array_key_exists( 'setup_prefix_answer', $state ) ? $state['setup_prefix_answer'] : $prefix ),
			),
			'issued_at'       => gmdate( 'c' ),
		)
	);
}

if ( $method === 'GET' && $path === '/api/v1/ingest/ping' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	// Optional: tenant_id from state lets the test correlate.
	$tenant_id   = isset( $state['tenant_id'] ) ? (string) $state['tenant_id'] : '';
	$tenant_name = isset( $state['tenant_name'] ) ? (string) $state['tenant_name'] : 'Mock Tenant';

	$ping = array(
		'ok'                  => true,
		'tenant_id'           => $tenant_id,
		'tenant_name'         => $tenant_name,
		'engine_version'      => '1.0.0',
		'tenant_status'       => 'active',
		'endpoints_available' => array( 'catalog', 'customers', 'orders', 'browse', 'identity_merge' ),
		'server_time'         => gmdate( 'c' ),
		'config'              => array( 'history' => MOCK_HISTORY_CONFIG ),
	);
	// A test sets another history window (`ping_history`), or null for an
	// engine before v1.20.0, whose ping has no `config` (CON-245).
	if ( array_key_exists( 'ping_history', $state ) ) {
		if ( is_array( $state['ping_history'] ) ) {
			$ping['config'] = array( 'history' => $state['ping_history'] );
		} else {
			unset( $ping['config'] );
		}
	}
	// v1.33.0 §2: the calling key's connection prefix (CON-323) — always
	// present on an engine since 1.33.0, also with an old history block.
	if ( isset( $ping['config'] ) ) {
		$ping['config']['connection'] = array( 'prefix' => array_key_exists( 'ping_prefix_answer', $state ) ? $state['ping_prefix_answer'] : connection_scope( $state )['own'] );
	}
	reply( 200, $ping );
}

// §16 disconnect (contract v1.18.0, CON-219). The engine revokes the calling
// connection's key; a store left with no active connection is paused, never
// deleted. No request body; both answers are 200. A test plays a store with
// another connection (`store_other_connections` → `connection_removed`) or a
// failing engine (`store_uninstall_fails` → 500). Every call is recorded with
// the key it carried and its raw body, so a test can prove the plugin sent
// its stored key — i.e. called before it deleted it — and nothing else.
if ( $method === 'POST' && $path === '/api/v1/store/uninstall' ) {
	require_bearer_auth();

	$requests   = ( isset( $state['store_uninstall_requests'] ) && is_array( $state['store_uninstall_requests'] ) )
		? $state['store_uninstall_requests']
		: array();
	$requests[] = array(
		'key'  => (string) preg_replace( '/^Bearer\s+/', '', (string) $_SERVER['HTTP_AUTHORIZATION'] ),
		'body' => (string) file_get_contents( 'php://input' ),
	);
	$state['store_uninstall_requests'] = $requests;
	save_state( $state_file, $state );

	if ( ! empty( $state['store_uninstall_fails'] ) ) {
		reply( 500, array( 'error' => 'internal_error', 'message' => 'Mock engine failure.' ) );
	}

	$others = ! empty( $state['store_other_connections'] );
	reply(
		200,
		array(
			'ok'                       => true,
			'status'                   => $others ? 'connection_removed' : 'store_paused',
			'other_connections_remain' => $others,
		)
	);
}

// Catalog ingest. Mirrors RECENGINE_API_CONTRACT.md §3 + the engine
// team's catalog sanity (6/6): Bearer auth, per-product event_id dedup
// keyed on (tenant, event_id), and a 200 {"deduplicated": true} body when
// the whole batch is a resend. Scenario triggers key on the EVENT_ID prefix
// (auth-401 / retry-429 / retry-500 / d6err), mirroring the other ingest
// endpoints — the `sku` is now the woo-<id> platform key (PRO-1224), never a
// test-controllable string, so triggering on it no longer works.
if ( $method === 'POST' && $path === '/api/v1/ingest/catalog' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	// Wire wrapper key is `products` (§5). W2 (engine `b5b1295`) renamed the
	// catalog wrapper `items` → `products`; the mock must enforce the CURRENT
	// shape, not the pre-W2 one. The mock previously enforced `items` and so
	// hid the plugin's stale `items` send until the N-7.1 catalog live-walk
	// (LESSONS §2.6 — the mock must move to the new shape in the SAME sync,
	// or it masks the drift it exists to catch).
	if ( ! is_array( $body ) || ! isset( $body['products'] ) || ! is_array( $body['products'] ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'products' => array( 'Required' ) ) ),
			)
		);
	}

	$products = $body['products'];

	$first_event_id = ( isset( $products[0]['event_id'] ) ) ? (string) $products[0]['event_id'] : '';

	// Revoked / invalid key — terminal 4xx, the Client must NOT retry.
	if ( strpos( $first_event_id, 'auth-401' ) === 0 ) {
		reply(
			401,
			array(
				'error'      => 'api_key_revoked',
				'message'    => 'This api_key has been revoked.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	// Transient failure on the FIRST attempt only, then succeed on retry.
	// The per-event_id counter survives across the Client's retry HTTP calls via
	// the state file (the Client resends the same event_id on each retry).
	if ( strpos( $first_event_id, 'retry-429' ) === 0 || strpos( $first_event_id, 'retry-500' ) === 0 ) {
		$counter_key = 'attempts_' . $first_event_id;
		$seen_count  = isset( $state[ $counter_key ] ) ? (int) $state[ $counter_key ] : 0;
		$state[ $counter_key ] = $seen_count + 1;
		save_state( $state_file, $state );

		if ( $seen_count === 0 ) {
			if ( strpos( $first_event_id, 'retry-429' ) === 0 ) {
				header( 'Retry-After: 1' );
				reply(
					429,
					array(
						'error'      => 'rate_limited',
						'message'    => 'Too many requests — slow down.',
						'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
						'timestamp'  => gmdate( 'c' ),
					)
				);
			}
			reply(
				500,
				array(
					'error'      => 'internal_error',
					'message'    => 'Transient engine error.',
					'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
					'timestamp'  => gmdate( 'c' ),
				)
			);
		}
		// seen_count >= 1 → fall through to the success path on retry.
	}

	// Per-product D6 (N-7 retrofit): error (by `d6err` EVENT_ID trigger) /
	// deduplicated (event_id seen) / processed. Natural key is sku; transport
	// dedup is per-item event_id. The per-item error trigger keys on event_id
	// (the sku is now the woo-<id> platform key, PRO-1224 — not test-controllable).
	// (The old all-or-nothing + created/updated/skipped/unmapped_attributes shape
	// is gone — the plugin never consumed it.)
	$seen         = ( isset( $state['catalog_event_ids'] ) && is_array( $state['catalog_event_ids'] ) )
		? $state['catalog_event_ids']
		: array();
	$received     = array();
	$processed    = 0;
	$deduplicated = 0;
	$errors       = array();
	foreach ( $products as $index => $product ) {
		$sku        = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		$event_id   = isset( $product['event_id'] ) ? (string) $product['event_id'] : '';
		$received[] = $event_id;

		if ( strpos( $event_id, 'd6err' ) === 0 ) {
			$errors[] = array(
				'index'   => $index,
				'sku'     => $sku,
				'field'   => 'product_url',
				'message' => 'Invalid input (mock per-item trigger)',
			);
			continue;
		}

		// REQUIRED non-empty (PRO-1491 mock-divergence fix): the mock used to
		// accept an empty/blank category_path, which the real engine rejects
		// with exactly this d6_item_error — the MiuMjau 253-row failure burst
		// this mock gap was hiding. `{lang:value}` counts as blank when every
		// language entry is empty (a live upsert can still 400 on this; a
		// removal is force-filled by CatalogPayloadBuilder::ensure_valid_removal()
		// so it's always sent, never blank).
		$category_path = $product['category_path'] ?? '';
		$category_path_blank = is_array( $category_path )
			? $category_path === array()
			: (string) $category_path === '';
		if ( $category_path_blank ) {
			$errors[] = array(
				'index'   => $index,
				'sku'     => $sku,
				'field'   => 'category_path',
				'message' => 'String must contain at least 1 character(s)',
			);
			continue;
		}

		// REQUIRED non-empty (PRO-1498 mock-divergence fix, folds in PRO-1492):
		// the mock used to accept an empty/blank product_url too, which the real
		// engine rejects with exactly this d6_item_error — mirrors the
		// category_path check above (contract §3, "product_url ... Required,
		// non-empty"). `{lang:value}` counts as blank when every language entry
		// is empty.
		$product_url       = $product['product_url'] ?? '';
		$product_url_blank = is_array( $product_url )
			? $product_url === array()
			: (string) $product_url === '';
		if ( $product_url_blank ) {
			$errors[] = array(
				'index'   => $index,
				'sku'     => $sku,
				'field'   => 'product_url',
				'message' => 'String must contain at least 1 character(s)',
			);
			continue;
		}

		// v1.33.0 (CON-323): a key writes only its own connection's sku and
		// parent product id — refused per row, the rest of the batch stored.
		$scope          = connection_scope( $state );
		$tag_product_id = isset( $product['tags']['product_id'] ) && is_scalar( $product['tags']['product_id'] ) ? (string) $product['tags']['product_id'] : null;
		$mismatch       = ! in_connection_scope( $sku, $scope )
			? 'sku'
			: ( $tag_product_id !== null && ! in_connection_scope( $tag_product_id, $scope ) ? 'tags.product_id' : null );
		if ( $mismatch !== null ) {
			$errors[] = array(
				'index'   => $index,
				'sku'     => $sku,
				'field'   => $mismatch,
				'message' => connection_mismatch_message( $scope, $mismatch ),
			);
			continue;
		}

		// v1.36.0 (CON-382): an invalid group_prices refuses the product.
		$group_prices_error = group_prices_error( $product, $scope );
		if ( $group_prices_error !== null ) {
			$errors[] = array(
				'index'   => $index,
				'sku'     => $sku,
				'field'   => $group_prices_error[0],
				'message' => $group_prices_error[1],
			);
			continue;
		}

		if ( $event_id !== '' && in_array( $event_id, $seen, true ) ) {
			++$deduplicated;
			continue;
		}
		if ( $event_id !== '' ) {
			$seen[] = $event_id;
		}
		++$processed;
	}
	$state['catalog_event_ids']     = $seen;
	$state['last_catalog_received'] = $received;
	$state['last_catalog_skus']     = array_map(
		static function ( $product ) {
			return isset( $product['sku'] ) ? (string) $product['sku'] : '';
		},
		$products
	);
	// CC.3: record name as-sent (string OR {lang:value} object) so a test can
	// assert the multilingual shape reached the wire — the mock accepts both
	// forms but must not silently mask which one was sent.
	$state['last_catalog_names'] = array_map(
		static function ( $product ) {
			return $product['name'] ?? null;
		},
		$products
	);
	// Record in_stock per sku so a test can assert a trashed product was sent as
	// in_stock=false (the catalog.delete → in_stock=false stamp), not dropped.
	$in_stock_by_sku = array();
	foreach ( $products as $product ) {
		$sku = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		if ( $sku !== '' ) {
			$in_stock_by_sku[ $sku ] = ! empty( $product['in_stock'] );
		}
	}
	$state['last_catalog_in_stock'] = $in_stock_by_sku;
	// Record tags per sku so a test can assert tags.product_id (the raw
	// canonical parent id) reached the wire — PRO-1224 grouping / §3b removal
	// key. Optional + backward-compatible, but the mock must not mask whether
	// the plugin actually emits it (CC-8).
	$tags_by_sku = array();
	foreach ( $products as $product ) {
		$sku = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		if ( $sku !== '' ) {
			$tags_by_sku[ $sku ] = ( isset( $product['tags'] ) && is_array( $product['tags'] ) ) ? $product['tags'] : array();
		}
	}
	$state['last_catalog_tags'] = $tags_by_sku;
	// Record group_prices per sku as sent (absent → not listed), so a test
	// can assert a member price reached the wire (CON-382).
	$group_prices_by_sku = array();
	foreach ( $products as $product ) {
		$sku = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		if ( $sku !== '' && array_key_exists( 'group_prices', $product ) ) {
			$group_prices_by_sku[ $sku ] = $product['group_prices'];
		}
	}
	$state['last_catalog_group_prices'] = $group_prices_by_sku;
	// Record price and compare_price per sku as sent (an absent
	// compare_price is left out), so a test can assert which tax basis the
	// prices reached the wire on (CON-518).
	$prices_by_sku = array();
	foreach ( $products as $product ) {
		$sku = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		if ( $sku !== '' ) {
			$prices_by_sku[ $sku ] = array_intersect_key( $product, array_flip( array( 'price', 'compare_price' ) ) );
		}
	}
	$state['last_catalog_prices'] = $prices_by_sku;
	// Accumulate sku → tags.product_id across requests so the §3b
	// catalog/remove route can compute removed vs not_found against what was
	// actually ingested (the live engine matches removal on the exact string
	// stored in catalog.tags.product_id).
	$group_by_sku = ( isset( $state['catalog_group_by_sku'] ) && is_array( $state['catalog_group_by_sku'] ) )
		? $state['catalog_group_by_sku']
		: array();
	foreach ( $products as $product ) {
		$sku      = isset( $product['sku'] ) ? (string) $product['sku'] : '';
		$group_id = ( isset( $product['tags']['product_id'] ) ) ? (string) $product['tags']['product_id'] : '';
		if ( $sku !== '' && $group_id !== '' ) {
			$group_by_sku[ $sku ] = $group_id;
		}
	}
	$state['catalog_group_by_sku'] = $group_by_sku;
	// Accumulate sku → in_stock too, so the §3c manifest route can count the
	// stock it would correct.
	$state['catalog_in_stock_by_sku'] = array_merge(
		( isset( $state['catalog_in_stock_by_sku'] ) && is_array( $state['catalog_in_stock_by_sku'] ) ) ? $state['catalog_in_stock_by_sku'] : array(),
		$in_stock_by_sku
	);
	save_state( $state_file, $state );

	$response = array(
		'ok'           => true,
		'processed'    => $processed,
		'deduplicated' => $deduplicated,
		'errors'       => $errors,
	);
	if ( $processed === 0 && $deduplicated > 0 && $errors === array() ) {
		$response['deduplicated_all'] = true;
	}
	reply( 200, $response );
}

// Catalog product-level removal — §3b (contract v1.3.0, PRO-1229/PRO-1230).
// Soft tombstone by parent product id: the wrapper carries RAW un-prefixed
// `product_ids` (the exact `tags.product_id` strings the catalog sync
// emitted — NOT the `woo-`-prefixed sku), 1..1000 per request; a malformed
// wrapper is a 400 validation_failed. Idempotent: ids matching no ingested
// row land in `not_found` (a success). NOT D6 — the response is
// {ok, removed_products, rows_tombstoned, not_found}; v1.33.0 adds errors[]
// for an id outside the calling connection, present only when there is one.
if ( $method === 'POST' && $path === '/api/v1/ingest/catalog/remove' ) {
	require_bearer_auth();

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	$ids = ( is_array( $body ) && isset( $body['product_ids'] ) && is_array( $body['product_ids'] ) )
		? $body['product_ids']
		: null;
	if ( $ids === null || count( $ids ) === 0 || count( $ids ) > 1000 ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'product_ids' => array( 'Array must contain between 1 and 1000 element(s)' ) ) ),
			)
		);
	}
	$ids = array_map( 'strval', $ids );

	// Match against the accumulated tags.product_id of everything ingested via
	// /ingest/catalog — exact-string match, like the live engine.
	$group_by_sku = ( isset( $state['catalog_group_by_sku'] ) && is_array( $state['catalog_group_by_sku'] ) )
		? $state['catalog_group_by_sku']
		: array();
	$tombstoned   = ( isset( $state['catalog_tombstoned'] ) && is_array( $state['catalog_tombstoned'] ) )
		? $state['catalog_tombstoned']
		: array();

	$removed_products = 0;
	$rows_tombstoned  = 0;
	$not_found        = array();
	// v1.33.0 (CON-323): only the calling connection's rows are matched; an
	// id of another connection is answered in errors[] and removes nothing.
	$scope       = connection_scope( $state );
	$scope_errors = array();
	foreach ( array_values( array_unique( $ids ) ) as $product_id ) {
		if ( ! in_connection_scope( $product_id, $scope ) ) {
			$scope_errors[] = array(
				'product_id' => $product_id,
				'field'      => 'product_ids',
				'error'      => 'connection_prefix_mismatch',
				'message'    => connection_mismatch_message( $scope, 'product_id' ),
			);
			continue;
		}
		$matched = 0;
		foreach ( $group_by_sku as $sku => $group_id ) {
			if ( (string) $group_id === $product_id && in_connection_scope( (string) $sku, $scope ) ) {
				++$matched;
				$tombstoned[ (string) $sku ] = true;
			}
		}
		if ( $matched > 0 ) {
			++$removed_products;
			$rows_tombstoned += $matched;
		} else {
			$not_found[] = $product_id;
		}
	}

	$state['catalog_tombstoned']   = $tombstoned;
	$state['last_catalog_removed'] = $ids;
	save_state( $state_file, $state );

	$answer = array(
		'ok'               => true,
		'removed_products' => $removed_products,
		'rows_tombstoned'  => $rows_tombstoned,
		'not_found'        => array_values( $not_found ),
	);
	if ( $scope_errors !== array() ) {
		$answer['errors'] = $scope_errors; // Present only when there is one.
	}
	reply( 200, $answer );
}

// Nightly catalog manifest — §3c (contract v1.12.0, PRO-3859). The store's
// complete product list in ONE request: `{"products":[{"sku","in_stock"}]}`,
// 0–50,000 items. Validation mirrors the contract: a missing / non-array /
// over-50,000 wrapper, or any item without a non-empty sku of at most 72
// characters (v1.33.0; 64 before) or without a boolean in_stock, is a 400 validation_failed for the
// whole list. Unknown item keys are ignored, as on the engine — the received
// items are recorded raw so a test can assert the plugin sends nothing else.
// The answer is computed against what /ingest/catalog accumulated: a known sku
// missing from the list would be tombstoned, a differing in_stock corrected,
// an unknown sku counted; the guard (empty list, or more than 20 % of the live
// rows) removes nothing.
if ( $method === 'POST' && $path === '/api/v1/ingest/catalog/manifest' ) {
	require_bearer_auth();

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	$items = ( is_array( $body ) && isset( $body['products'] ) && is_array( $body['products'] ) ) ? $body['products'] : null;
	$valid = $items !== null && count( $items ) <= 50000;
	foreach ( $valid ? $items : array() as $item ) {
		$sku = is_array( $item ) && isset( $item['sku'] ) && is_string( $item['sku'] ) ? $item['sku'] : '';
		if ( $sku === '' || strlen( $sku ) > 72 || ! is_bool( $item['in_stock'] ?? null ) ) {
			$valid = false;
			break;
		}
	}
	if ( ! $valid ) {
		$state['manifest_rejected_count'] = ( isset( $state['manifest_rejected_count'] ) ? (int) $state['manifest_rejected_count'] : 0 ) + 1;
		save_state( $state_file, $state );
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'products' => array( 'Invalid manifest' ) ) ),
			)
		);
	}

	// v1.33.0 (CON-323): the list covers the calling connection's own
	// products; an item outside its scope rejects the whole list.
	$scope = connection_scope( $state );
	foreach ( $items as $index => $item ) {
		if ( ! in_connection_scope( $item['sku'], $scope ) ) {
			$state['manifest_rejected_count'] = ( isset( $state['manifest_rejected_count'] ) ? (int) $state['manifest_rejected_count'] : 0 ) + 1;
			save_state( $state_file, $state );
			reply(
				400,
				array(
					'error'   => 'connection_prefix_mismatch',
					'message' => connection_mismatch_message( $scope, sprintf( 'products[%d].sku', $index ) ),
				)
			);
		}
	}

	$listed = array();
	foreach ( $items as $item ) {
		$listed[ $item['sku'] ] = $item['in_stock']; // The last occurrence wins.
	}

	$known      = ( isset( $state['catalog_in_stock_by_sku'] ) && is_array( $state['catalog_in_stock_by_sku'] ) ) ? $state['catalog_in_stock_by_sku'] : array();
	$tombstoned = ( isset( $state['catalog_tombstoned'] ) && is_array( $state['catalog_tombstoned'] ) ) ? $state['catalog_tombstoned'] : array();

	// Removes, stock fixes, the missing count and the guard: within the scope.
	$in_scope = array();
	foreach ( $known as $sku => $in_stock ) {
		if ( in_connection_scope( (string) $sku, $scope ) ) {
			$in_scope[ $sku ] = $in_stock;
		}
	}
	$live        = array_diff_key( $in_scope, $tombstoned );
	$to_remove   = array_keys( array_diff_key( $live, $listed ) );
	$stock_fixed = 0;
	foreach ( $listed as $sku => $in_stock ) {
		if ( array_key_exists( $sku, $known ) && (bool) $known[ $sku ] !== $in_stock ) {
			++$stock_fixed;
			$known[ $sku ] = $in_stock;
		}
	}

	$guard_reason = null;
	if ( $to_remove !== array() ) {
		if ( $listed === array() ) {
			$guard_reason = 'empty_list';
		} elseif ( count( $to_remove ) > 0.2 * count( $live ) ) {
			$guard_reason = 'too_many_removals';
		}
	}
	if ( $guard_reason === null ) {
		foreach ( $to_remove as $sku ) {
			$tombstoned[ (string) $sku ] = true;
		}
	}

	$state['catalog_in_stock_by_sku'] = $known;
	$state['catalog_tombstoned']      = $tombstoned;
	$state['manifest_count']          = ( isset( $state['manifest_count'] ) ? (int) $state['manifest_count'] : 0 ) + 1;
	$state['last_manifest_items']     = $items;
	save_state( $state_file, $state );

	reply(
		200,
		array(
			'ok'                   => true,
			'products_in_manifest' => count( $listed ),
			'removed'              => $guard_reason === null ? count( $to_remove ) : 0,
			'stock_fixed'          => $stock_fixed,
			'missing_in_engine'    => count( array_diff_key( $listed, $known ) ),
			'guard_tripped'        => $guard_reason !== null,
			'guard_reason'         => $guard_reason,
			'would_remove'         => count( $to_remove ),
		)
	);
}

// Customers ingest — W4 email-first + D6 per-item errors[]. Wrapper key is
// `customers` (live-verified in the 3.3.1 probe: {customers:[...]} → 200;
// stable — unlike catalog, which flip-flopped items/products, the customers
// wrapper has not changed). Per-item fate: processed / deduplicated / error.
// Scenario triggers on the FIRST customer's email exercise the flusher's
// terminal-4xx and transient-retry paths; a `d6err-` email prefix on ANY item
// forces that item into errors[] so the partial-success split is testable
// (the plugin can't send a malformed email — WP validates on user create — so
// the mock triggers the error by prefix, not by real validation).
if ( $method === 'POST' && $path === '/api/v1/ingest/customers' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	// Wrapper key is `customers` (W4 §4). Non-array / missing → 400 wrapper-level.
	if ( ! is_array( $body ) || ! isset( $body['customers'] ) || ! is_array( $body['customers'] ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'customers' => array( 'Required' ) ) ),
			)
		);
	}

	$customers = $body['customers'];

	// Empty / >100 → 400 (the wrapper is all-or-nothing; only per-ITEM
	// failures use errors[]).
	if ( count( $customers ) === 0 || count( $customers ) > 100 ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'customers' => array( 'Array must contain between 1 and 100 element(s)' ) ) ),
			)
		);
	}

	$first_email = isset( $customers[0]['email'] ) ? (string) $customers[0]['email'] : '';

	// Revoked / invalid key — terminal 4xx, the flusher must NOT retry.
	if ( strpos( $first_email, 'auth-401@' ) === 0 ) {
		reply(
			401,
			array(
				'error'      => 'api_key_revoked',
				'message'    => 'This api_key has been revoked.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	// Transient 500 on the FIRST attempt only, then succeed on retry.
	if ( strpos( $first_email, 'retry-500@' ) === 0 ) {
		$counter_key           = 'cust_attempts_' . md5( $first_email );
		$seen_count            = isset( $state[ $counter_key ] ) ? (int) $state[ $counter_key ] : 0;
		$state[ $counter_key ] = $seen_count + 1;
		save_state( $state_file, $state );
		if ( $seen_count === 0 ) {
			reply(
				500,
				array(
					'error'      => 'internal_error',
					'message'    => 'Transient engine error.',
					'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
					'timestamp'  => gmdate( 'c' ),
				)
			);
		}
	}

	// Per-item D6: error (by `d6err-` trigger) / deduplicated (event_id seen) /
	// processed. Natural key is email; transport dedup is per-item event_id.
	$seen         = ( isset( $state['customer_event_ids'] ) && is_array( $state['customer_event_ids'] ) )
		? $state['customer_event_ids']
		: array();
	$processed       = 0;
	$deduplicated    = 0;
	$errors          = array();
	$known_customers = ( isset( $state['known_customers'] ) && is_array( $state['known_customers'] ) ) ? $state['known_customers'] : array();
	foreach ( $customers as $index => $customer ) {
		$email    = isset( $customer['email'] ) ? (string) $customer['email'] : '';
		$event_id = isset( $customer['event_id'] ) ? (string) $customer['event_id'] : '';

		if ( strpos( $email, 'd6err-' ) === 0 ) {
			$errors[] = array(
				'index'   => $index,
				'email'   => $email,
				'field'   => 'email',
				'message' => 'Invalid email (mock per-item trigger)',
			);
			continue;
		}

		// v1.36.0 (CON-382): price_group is absent, null, or a valid name of
		// this connection.
		if ( array_key_exists( 'price_group', $customer ) && $customer['price_group'] !== null ) {
			$price_group_error = price_group_name_error( $customer['price_group'], connection_scope( $state ), 'price_group' );
			if ( $price_group_error !== null ) {
				$errors[] = array(
					'index'   => $index,
					'email'   => $email,
					'field'   => 'price_group',
					'message' => $price_group_error,
				);
				continue;
			}
		}

		// The customers the engine has (by email, lowercased), so the §7 merge
		// can answer 404 for one it does not (CON-268, `merge_requires_customer`).
		$known_customers[ strtolower( $email ) ] = true;

		if ( $event_id !== '' && in_array( $event_id, $seen, true ) ) {
			++$deduplicated;
			continue;
		}
		if ( $event_id !== '' ) {
			$seen[] = $event_id;
		}
		++$processed;
	}
	$state['known_customers']       = $known_customers;
	$state['customer_event_ids']    = $seen;
	$state['last_customers_received'] = array_map(
		static function ( $customer ) {
			return isset( $customer['event_id'] ) ? (string) $customer['event_id'] : '';
		},
		$customers
	);
	// The whole wire objects, so a test can assert a field reached the engine
	// (e.g. `external_id`, the id §15 looks a shopper up by).
	$state['last_customers_payload'] = $customers;
	save_state( $state_file, $state );

	$response = array(
		'ok'           => true,
		'processed'    => $processed,
		'deduplicated' => $deduplicated,
		'errors'       => $errors,
	);
	// Pure no-op retry (everything deduplicated, nothing errored).
	if ( $processed === 0 && $deduplicated > 0 && $errors === array() ) {
		$response['deduplicated_all'] = true;
	}
	reply( 200, $response );
}

// Orders ingest — W5 batch + email customer-ref + D6 per-item errors[].
// Wrapper key `orders`, 1..50 per request. Scenario triggers on the FIRST
// order's customer_email (auth-401@ / retry-500@); a `d6err-` customer_email
// on ANY order forces a per-item status error so the partial-success split is
// testable (external_order_id is the WC post id, not controllable in a test;
// the billing email is). Attribution is async — no attribution counts here.
// Orders ingest — §5. Amount semantics (v1.4.0, PRO-1241): all money fields
// are GROSS (tax-inclusive). Deliberately NOT validated here because the LIVE
// engine does not reject on the tax basis either (the §5 sender invariant is
// a monitoring signal, not a 4xx) — a mock-side reject would be stricter than
// live (F3-9 inversion). Gross semantics are pinned by the integration tests
// asserting on `last_orders_payload` below and by the PRO-1241 live-walk.
if ( $method === 'POST' && $path === '/api/v1/ingest/orders' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	if ( ! is_array( $body ) || ! isset( $body['orders'] ) || ! is_array( $body['orders'] ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'orders' => array( 'Required' ) ) ),
			)
		);
	}

	$orders = $body['orders'];

	// Wrapper is all-or-nothing: empty / >50 → 400 (only per-ITEM failures use errors[]).
	if ( count( $orders ) === 0 || count( $orders ) > 50 ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'orders' => array( 'Array must contain between 1 and 50 element(s)' ) ) ),
			)
		);
	}

	$first_email = isset( $orders[0]['customer_email'] ) ? (string) $orders[0]['customer_email'] : '';

	if ( strpos( $first_email, 'auth-401@' ) === 0 ) {
		reply(
			401,
			array(
				'error'      => 'api_key_revoked',
				'message'    => 'This api_key has been revoked.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	if ( strpos( $first_email, 'retry-500@' ) === 0 ) {
		$counter_key           = 'order_attempts_' . md5( $first_email );
		$seen_count            = isset( $state[ $counter_key ] ) ? (int) $state[ $counter_key ] : 0;
		$state[ $counter_key ] = $seen_count + 1;
		save_state( $state_file, $state );
		if ( $seen_count === 0 ) {
			reply(
				500,
				array(
					'error'      => 'internal_error',
					'message'    => 'Transient engine error.',
					'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
					'timestamp'  => gmdate( 'c' ),
				)
			);
		}
	}

	$seen         = ( isset( $state['order_event_ids'] ) && is_array( $state['order_event_ids'] ) )
		? $state['order_event_ids']
		: array();
	$processed      = 0;
	$deduplicated   = 0;
	$errors         = array();
	$skipped_orders = array();
	// Contract v1.20.0 §5 history horizon: an order older than
	// now − horizon_months gets 200, is not stored, is not an error and its
	// event_id is not registered.
	$horizon = strtotime( '-' . MOCK_HISTORY_CONFIG['horizon_months'] . ' months' );
	foreach ( $orders as $index => $order ) {
		$external_id = isset( $order['external_order_id'] ) ? (string) $order['external_order_id'] : '';
		$email       = isset( $order['customer_email'] ) ? (string) $order['customer_email'] : '';
		$event_id    = isset( $order['event_id'] ) ? (string) $order['event_id'] : '';

		// Live-engine Zod: items[] is required, min 1. The mock NOT enforcing
		// this hid the pilot's empty-items orders (every line SKU-less or its
		// product deleted) — integration green, live D6-failed (F3-36). Keep
		// this check; the flusher must terminal-skip such orders, never send.
		$order_items = ( isset( $order['items'] ) && is_array( $order['items'] ) ) ? $order['items'] : array();
		if ( count( $order_items ) === 0 ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => 'items',
				'message'           => 'Array must contain at least 1 element(s)',
			);
			continue;
		}

		// Contract v1.12.1 §5 (PRO-4051): the four attribution fields are
		// optional strings, so `null` on any of them fails per-order validation
		// — the order lands in errors[] and is not written. A sender keeps a
		// stored value by OMITTING the field. `isset()` below is false for
		// null, so this check comes first.
		$null_field = '';
		foreach ( array( 'smaily_rec_id', 'smaily_rec_ctx', 'smaily_visitor_token', 'session_id' ) as $attribution_field ) {
			if ( array_key_exists( $attribution_field, $order ) && $order[ $attribution_field ] === null ) {
				$null_field = $attribution_field;
				break;
			}
		}
		if ( $null_field !== '' ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => $null_field,
				'message'           => 'Expected string, received null',
			);
			continue;
		}

		// Live-engine Zod: `smaily_rec_id: z.string().uuid().optional()`, and
		// orders validate PER ORDER (D6) — a non-uuid rejects THAT order while
		// its batch mates go through. The mock not checking it is what let
		// PRO-1710 hide: a junk `?smaily_rec=` landing value was cookied →
		// stamped on the order → the order permanently rejected live, green
		// here. Regex + message mirror zod verbatim (8-4-4-4-12 hex, no
		// version/variant constraint; "Invalid uuid").
		if ( isset( $order['smaily_rec_id'] )
			&& ( ! is_string( $order['smaily_rec_id'] )
				|| ! preg_match( '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $order['smaily_rec_id'] ) ) ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => 'smaily_rec_id',
				'message'           => 'Invalid uuid',
			);
			continue;
		}

		// Live-engine Zod: every wire datetime is a strict `.datetime()` — the
		// `Z` form passes, a `+00:00` offset is "Invalid datetime" (the F3-21
		// IsoDate scar, which only ever surfaced live). §5's return signals
		// (v1.8.0, PRO-1633) put a datetime on the LINE for the first time, so
		// the mock validates it there too. The REASON fields are deliberately
		// NOT validated — §5 is normative that an unrecognised reason is stored
		// as `other` and never rejected.
		$bad_returned_at = false;
		foreach ( $order_items as $order_item ) {
			if ( ! is_array( $order_item ) || ! isset( $order_item['returned_at'] ) ) {
				continue;
			}
			if ( ! is_string( $order_item['returned_at'] )
				|| ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?Z$/', $order_item['returned_at'] ) ) {
				$bad_returned_at = true;
				break;
			}
		}
		if ( $bad_returned_at ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => 'items.returned_at',
				'message'           => 'Invalid datetime',
			);
			continue;
		}

		if ( strpos( $email, 'd6err-' ) === 0 ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => 'status',
				'message'           => 'Invalid enum value (mock per-item trigger)',
			);
			continue;
		}

		$ordered_at = isset( $order['ordered_at'] ) && is_string( $order['ordered_at'] ) ? strtotime( $order['ordered_at'] ) : false;
		if ( $ordered_at !== false && $ordered_at < $horizon ) {
			$skipped_orders[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'reason'            => 'older_than_retention',
			);
			continue;
		}

		// v1.33.0 (CON-323): a prefixed key's order ids start with its
		// prefix. Line skus are not checked (they may name another
		// connection's product).
		$own_prefix = connection_scope( $state )['own'];
		if ( $own_prefix !== '' && strpos( $external_id, $own_prefix ) !== 0 ) {
			$errors[] = array(
				'index'             => $index,
				'external_order_id' => $external_id,
				'field'             => 'external_order_id',
				'message'           => connection_mismatch_message( connection_scope( $state ), 'external_order_id' ),
			);
			continue;
		}

		if ( $event_id !== '' && in_array( $event_id, $seen, true ) ) {
			++$deduplicated;
			continue;
		}
		if ( $event_id !== '' ) {
			$seen[] = $event_id;
		}
		++$processed;
	}
	$state['order_event_ids']     = $seen;
	$state['last_orders_received'] = array_map(
		static function ( $order ) {
			return isset( $order['external_order_id'] ) ? (string) $order['external_order_id'] : '';
		},
		$orders
	);
	// Full wire payloads, so tests can assert items[].sku etc. (PRO-1224 asserts
	// the woo-{id} platform key reached the wire).
	$state['last_orders_payload'] = $orders;
	save_state( $state_file, $state );

	$response = array(
		'ok'           => true,
		'processed'    => $processed,
		'deduplicated' => $deduplicated,
		'errors'       => $errors,
	);
	// Both fields only when the batch held an order past the horizon (§5).
	if ( $skipped_orders !== array() ) {
		$response['skipped']        = count( $skipped_orders );
		$response['skipped_orders'] = $skipped_orders;
	}
	if ( $processed === 0 && $deduplicated > 0 && $errors === array() ) {
		$response['deduplicated_all'] = true;
	}
	reply( 200, $response );
}

// Browse ingest — §6 batch + D6 per-item errors[]. Wrapper key `events`,
// 1..100 per request (rate limit 500 req/sec, the highest-volume endpoint).
// Browse has NO Layer-1 natural key, so a missing event_id is a per-item
// error (not a silent no-dedup insert), and an invalid event_type is a
// per-item error. Sub-counts: an event with a customer_email / visitor_token
// identity hint is with_customer_match, UNLESS the resolved customer has
// opted out (§10) — then it's forced anonymous (§6/§10 Art 21 engine-side
// gate, PRO-1517): email is checked directly against the opt-out registry,
// smaily_visitor_token via the visitor_token->email registry learned from a
// prior §7 identity/merge (external_id resolution stays unmodeled — no
// registry for it). Scenario triggers ride the FIRST event's event_id prefix
// (auth-401- / retry-500-). The plugin beacon proxy pre-filters junk (id-less
// / bad-type → 400 before it reaches here), so this route is the engine's
// strict D6 validator that a direct Client::ingest_browse call (and the
// live-walk) exercises.
if ( $method === 'POST' && $path === '/api/v1/ingest/browse' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply(
			401,
			array(
				'error'      => 'unauthorized',
				'message'    => 'Authorization header missing or malformed.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	// Wrapper key is `events` (§6). Non-array / missing → 400 wrapper-level.
	if ( ! is_array( $body ) || ! isset( $body['events'] ) || ! is_array( $body['events'] ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'events' => array( 'Required' ) ) ),
			)
		);
	}

	$events = $body['events'];

	// Empty / >100 → 400 (wrapper all-or-nothing; per-EVENT failures use errors[]).
	if ( count( $events ) === 0 || count( $events ) > 100 ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'events' => array( 'Array must contain between 1 and 100 element(s)' ) ) ),
			)
		);
	}

	$first_id = isset( $events[0]['event_id'] ) ? (string) $events[0]['event_id'] : '';

	// Revoked / invalid key — terminal 4xx, no retry.
	if ( strpos( $first_id, 'auth-401-' ) === 0 ) {
		reply(
			401,
			array(
				'error'      => 'api_key_revoked',
				'message'    => 'This api_key has been revoked.',
				'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
				'timestamp'  => gmdate( 'c' ),
			)
		);
	}

	// A slow engine (PRO-3620): answer only after 5 s, longer than the relay's
	// whole-request bound. Replies WITHOUT saving state — by the time it wakes
	// the next test may already have reset the state file.
	if ( strpos( $first_id, 'slow-' ) === 0 ) {
		sleep( 5 );
		reply( 200, array( 'ok' => true, 'processed' => count( $events ), 'deduplicated' => 0, 'errors' => array() ) );
	}

	// Transient 500 on the FIRST attempt only, then succeed on retry.
	if ( strpos( $first_id, 'retry-500-' ) === 0 ) {
		$counter_key           = 'browse_attempts_' . md5( $first_id );
		$seen_count            = isset( $state[ $counter_key ] ) ? (int) $state[ $counter_key ] : 0;
		$state[ $counter_key ] = $seen_count + 1;
		save_state( $state_file, $state );
		if ( $seen_count === 0 ) {
			reply(
				500,
				array(
					'error'      => 'internal_error',
					'message'    => 'Transient engine error.',
					'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
					'timestamp'  => gmdate( 'c' ),
				)
			);
		}
	}

	$valid_types = array(
		'product_view',
		'category_view',
		'search',
		'cart_add',
		'cart_remove',
		'wishlist_add',
		'wishlist_remove',
		'checkout_start',
		'checkout_complete',
	);

	// Per-event D6: missing event_id / bad event_type → error; seen event_id →
	// deduplicated; else processed (with_customer_match vs anonymous by hint).
	$seen               = ( isset( $state['browse_event_ids'] ) && is_array( $state['browse_event_ids'] ) )
		? $state['browse_event_ids']
		: array();
	// §6/§10 Art 21 engine-side gate: an opted-out customer is never bound on
	// any resolution path — the event is stored anonymous. Email is checked
	// directly against the opt-out registry; smaily_visitor_token is resolved
	// via `visitor_token_emails` (learned from a prior §7 identity/merge),
	// mirroring the real engine's server-side token->customer resolution
	// (PRO-1517). external_id resolution is still unmodeled (no registry).
	$opted_out_emails    = ( isset( $state['opted_out_emails'] ) && is_array( $state['opted_out_emails'] ) )
		? $state['opted_out_emails']
		: array();
	$visitor_token_emails = ( isset( $state['visitor_token_emails'] ) && is_array( $state['visitor_token_emails'] ) )
		? $state['visitor_token_emails']
		: array();
	$processed          = 0;
	$deduplicated       = 0;
	$with_customer      = 0;
	$anonymous          = 0;
	$errors             = array();
	foreach ( $events as $index => $event ) {
		$event_id   = isset( $event['event_id'] ) ? (string) $event['event_id'] : '';
		$event_type = isset( $event['event_type'] ) ? (string) $event['event_type'] : '';

		if ( trim( $event_id ) === '' ) {
			$errors[] = array( 'index' => $index, 'field' => 'event_id', 'message' => 'Required' );
			continue;
		}
		if ( ! in_array( $event_type, $valid_types, true ) ) {
			$errors[] = array( 'index' => $index, 'field' => 'event_type', 'message' => 'Invalid enum value' );
			continue;
		}
		// v1.33.0 (CON-323): a prefixed key's product codes carry its prefix.
		$own_prefix = connection_scope( $state )['own'];
		$event_sku  = isset( $event['sku'] ) ? (string) $event['sku'] : '';
		if ( $own_prefix !== '' && $event_sku !== '' && strpos( $event_sku, $own_prefix ) !== 0 ) {
			$errors[] = array( 'index' => $index, 'field' => 'sku', 'message' => connection_mismatch_message( connection_scope( $state ), 'sku' ) );
			continue;
		}
		if ( in_array( $event_id, $seen, true ) ) {
			++$deduplicated;
			continue;
		}
		$seen[] = $event_id;
		++$processed;
		$email         = isset( $event['customer_email'] ) ? (string) $event['customer_email'] : '';
		$visitor_token = isset( $event['smaily_visitor_token'] ) ? (string) $event['smaily_visitor_token'] : '';
		$token_email   = ( $visitor_token !== '' && isset( $visitor_token_emails[ $visitor_token ] ) )
			? $visitor_token_emails[ $visitor_token ]
			: '';
		$is_opted_out = ( $email !== '' && isset( $opted_out_emails[ $email ] ) )
			|| ( $token_email !== '' && isset( $opted_out_emails[ $token_email ] ) );
		$has_identity = ( $email !== '' || $visitor_token !== '' );
		if ( $has_identity && ! $is_opted_out ) {
			++$with_customer;
		} else {
			++$anonymous;
		}
	}
	$state['browse_event_ids']     = $seen;
	$state['last_browse_received'] = array_map(
		static function ( $event ) {
			return isset( $event['event_id'] ) ? (string) $event['event_id'] : '';
		},
		$events
	);
	// Full projection so a test can assert an identity field survived the proxy
	// whitelist and reached the engine (F3-49 browse visitor_token pass-through;
	// PRO-1389 server-side customer_email injection for a logged-in session).
	// customer_email is omitted from the row entirely (not even as '') when
	// absent, so a test can assert on absence with assertArrayNotHasKey.
	// smaily_visitor_token and the deprecated attribution hints smaily_rec_id /
	// smaily_ctx (PRO-1712) are recorded whenever the key was sent — even as
	// '' — and omitted only when absent, so "absent" differs from "sent
	// empty" (PRO-3818).
	$state['last_browse_events'] = array_map(
		static function ( $event ) {
			$row = array(
				'event_id' => isset( $event['event_id'] ) ? (string) $event['event_id'] : '',
				'sku'      => isset( $event['sku'] ) ? (string) $event['sku'] : null,
			);
			foreach ( array( 'smaily_visitor_token', 'smaily_rec_id', 'smaily_ctx' ) as $field ) {
				if ( is_array( $event ) && array_key_exists( $field, $event ) ) {
					$row[ $field ] = (string) $event[ $field ];
				}
			}
			if ( isset( $event['customer_email'] ) && (string) $event['customer_email'] !== '' ) {
				$row['customer_email'] = (string) $event['customer_email'];
			}
			// Recorded when present so a test can prove the relay strips a
			// browser-supplied one (PRO-3620).
			if ( isset( $event['external_id'] ) ) {
				$row['external_id'] = (string) $event['external_id'];
			}
			return $row;
		},
		$events
	);
	save_state( $state_file, $state );

	$response = array(
		'ok'                 => true,
		'processed'          => $processed,
		'deduplicated'       => $deduplicated,
		'errors'             => $errors,
		'with_customer_match' => $with_customer,
		'anonymous'          => $anonymous,
		'retroactive_bound'  => 0,
		'duplicates_skipped' => $deduplicated,
	);
	if ( $processed === 0 && $deduplicated > 0 && $errors === array() ) {
		$response['deduplicated_all'] = true;
	}
	reply( 200, $response );
}

// Identity merge — §7 anon-session → known customer. Triggers on customer_email:
// a `notfound@` prefix simulates the 404 (customer not ingested yet); a repeated
// (anon_session_id, email) is the idempotent no-op (already_bound). Records the
// last merge so a test can assert read/write symmetry.
if ( $method === 'POST' && $path === '/api/v1/identity/merge' ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply( 401, array( 'error' => 'unauthorized', 'message' => 'Authorization header missing or malformed.' ) );
	}

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );
	if ( ! is_array( $body ) ) {
		$body = array();
	}

	$email = isset( $body['customer_email'] ) ? (string) $body['customer_email'] : '';
	$anon  = isset( $body['anon_session_id'] ) ? (string) $body['anon_session_id'] : '';

	// Required: customer_email + merge_ts; at least one of anon/token.
	if ( $email === '' || empty( $body['merge_ts'] ) || ( $anon === '' && empty( $body['smaily_visitor_token'] ) ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'customer_email' => array( 'Required' ) ) ),
			)
		);
	}

	// The live engine finds only a customer it already has (§7 "Send the
	// customer first", v1.23.0). Off by default — older tests merge customers
	// they never sent; `set_merge_requires_customer( true )` plays the live
	// rule against the emails §4 took. A `notfound-once@` email answers 404 to
	// its FIRST merge only, the race §7's single retry covers (a merge that
	// arrives before the customer row). Each 404 is counted per email.
	$merge_404 = static function () use ( &$state, $state_file, $email ): void {
		$counts           = ( isset( $state['merge_404_count'] ) && is_array( $state['merge_404_count'] ) ) ? $state['merge_404_count'] : array();
		$counts[ $email ] = (int) ( $counts[ $email ] ?? 0 ) + 1;
		$state['merge_404_count'] = $counts;
		save_state( $state_file, $state );
		reply(
			404,
			array(
				'error'   => 'customer_not_found',
				'message' => 'No customer found with email ' . $email . '. Send via POST /api/v1/ingest/customers first.',
			)
		);
	};
	if ( ! empty( $state['merge_requires_customer'] ) && empty( $state['known_customers'][ strtolower( $email ) ] ) ) {
		$merge_404();
	}
	if ( strpos( $email, 'notfound-once@' ) === 0 && empty( $state['merge_404_count'][ $email ] ) ) {
		$merge_404();
	}

	// Customer not yet ingested → 404 (the caller logs + skips).
	if ( strpos( $email, 'notfound@' ) === 0 ) {
		$merge_404();
	}

	$merge_key   = 'merge_' . md5( $anon . '|' . $email );
	$already     = isset( $state[ $merge_key ] );
	$state[ $merge_key ]          = true;
	$state['last_merge_received'] = array(
		'anon_session_id'      => $anon,
		'smaily_visitor_token' => isset( $body['smaily_visitor_token'] ) ? (string) $body['smaily_visitor_token'] : '',
		'customer_email'       => $email,
		'merge_reason'         => isset( $body['merge_reason'] ) ? (string) $body['merge_reason'] : '',
	);
	// PRO-1517 — record token->email so a later browse event resolved ONLY via
	// smaily_visitor_token (no email on the event) can be checked against §10
	// opt-out state at ingest, mirroring the real engine's server-side
	// visitor_token->customer resolution (§7).
	$visitor_token = isset( $body['smaily_visitor_token'] ) ? (string) $body['smaily_visitor_token'] : '';
	if ( $visitor_token !== '' ) {
		if ( ! isset( $state['visitor_token_emails'] ) || ! is_array( $state['visitor_token_emails'] ) ) {
			$state['visitor_token_emails'] = array();
		}
		$state['visitor_token_emails'][ $visitor_token ] = $email;
	}

	// Contract v1.22.0 §7 "Store-created token at login" (CON-251): the token
	// binds to the merge's customer with an order's rules — an unknown `vs_`
	// token is created for that customer, a token of the same customer is
	// renewed (`merges` counts the renewals), a token of another customer does
	// not move, and a value that starts with `vs_` but is off the format
	// creates nothing. A `vt_` token is played as one the engine issued for
	// this customer (the mock keeps no issue register). A §15 request with a
	// bound token answers that customer's `storefront_slots` (below).
	$external_id = isset( $body['customer_external_id'] ) ? (string) $body['customer_external_id'] : '';
	$bindings    = ( isset( $state['visitor_token_bindings'] ) && is_array( $state['visitor_token_bindings'] ) )
		? $state['visitor_token_bindings']
		: array();
	$token_bound = 0;
	$bindable    = 1 === preg_match( '/^vs_[A-Za-z0-9]{22}$/', $visitor_token ) || 0 === strpos( $visitor_token, 'vt_' );
	if ( $bindable ) {
		$existing = isset( $bindings[ $visitor_token ] ) && is_array( $bindings[ $visitor_token ] ) ? $bindings[ $visitor_token ] : null;
		if ( null === $existing ) {
			$bindings[ $visitor_token ] = array(
				'customer_email'       => strtolower( $email ),
				'customer_external_id' => $external_id,
				'merges'               => 1,
			);
			$token_bound                = 1;
		} elseif ( (string) $existing['customer_email'] === strtolower( $email ) ) {
			$bindings[ $visitor_token ]['merges'] = (int) $existing['merges'] + 1;
			$token_bound                          = 1;
		}
	}
	$state['visitor_token_bindings'] = $bindings;
	$state['merge_count']            = (int) ( $state['merge_count'] ?? 0 ) + 1;
	save_state( $state_file, $state );

	reply(
		200,
		array(
			'ok'          => true,
			'customer_id' => '550e8400-' . md5( $email ),
			'merged'      => array(
				'browse_events_updated' => $already ? 0 : 12,
				'visitor_tokens_bound'  => $token_bound,
				'session_history_days'  => 22,
			),
		)
	);
}

// GDPR export (§8). The email is in the path (rawurlencoded). Returns rec
// activity + a customer record WITH decision-logic fields (so a test can assert
// the plugin strips them) + orders/order_items (so a test can assert the plugin
// does NOT re-export Woo data). A `notfound`-prefixed email → 404.
if ( $method === 'GET' && preg_match( '#^/api/v1/customer/([^/]+)/export$#', $path, $m ) ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply( 401, array( 'error' => 'unauthorized' ) );
	}
	$email = urldecode( $m[1] );
	// A client that fails to substitute the `{email}` placeholder (e.g. sprintf
	// on a `{email}` URL) sends the literal token. The live engine then looks up
	// the literal string; here we make that an explicit 422 so the integration
	// suite fails loudly instead of silently "finding" a placeholder customer.
	if ( $email === '{email}' || strpos( $email, '%s' ) !== false ) {
		reply( 422, array( 'error' => 'unsubstituted_placeholder', 'message' => 'Email path param was not substituted: ' . $email ) );
	}
	if ( strpos( $email, 'notfound' ) === 0 ) {
		reply( 404, array( 'error' => 'not_found', 'message' => 'No customer with email ' . $email ) );
	}
	reply(
		200,
		array(
			'export_metadata' => array( 'customer_email' => $email ),
			'customer'        => array(
				'email'             => $email,
				'first_name'        => 'Mari',
				'country'           => 'EE',
				'segment'           => 'high_value',   // decision logic — plugin must strip
				'rfm_recency'       => 5,              // decision logic
				'engagement_score'  => 0.91,           // decision logic
				'inferred_species'  => 'dog',          // decision logic
			),
			'browse_events'   => array(
				array( 'event_id' => 'be-1', 'event_type' => 'product_view', 'sku' => 'ACA-1' ),
				array( 'event_id' => 'be-2', 'event_type' => 'cart_add', 'sku' => 'ACA-1' ),
			),
			'recommendations' => array( array( 'rec_id' => 'r-1', 'sku' => 'ACA-2' ) ),
			'visitor_tokens'  => array( array( 'token' => 'vt_abc' ) ),
			'email_events'    => array(),
			// Contract v1.32.0 §8: bookings a booking system sent (§6b).
			'outcome_events'  => array(
				array(
					'event_id'      => '0f5e2a8c-3b1d-4c7e-9a2f-6d8b1e4c5a70',
					'type'          => 'booked',
					'subject_id'    => 'bk-1',
					'scheduled_for' => '2026-11-20T14:00:00Z',
					'occurred_at'   => '2026-11-13T09:12:00Z',
					'source'        => 'booking',
				),
			),
			// Contract v1.35.0 §8: back-in-stock requests a connector sent (§6c).
			'stock_alert_requests' => array(
				array(
					'sku'          => 'woo-101',
					'requester'    => 'logged_in',
					'action'       => 'request',
					'requested_at' => '2026-11-20T09:12:00Z',
					'source'       => 'product_page',
				),
			),
			// Contract v1.37.0 §8: the customer's store ids, loyalty numbers and phone.
			'identifiers'     => array(
				array(
					'kind'          => 'store_id',
					'scope'         => '',
					'value'         => '67',
					'first_seen_at' => '2026-11-23T10:00:00Z',
				),
			),
			'orders'        => array( array( 'external_order_id' => 'WC-1', 'total_amount' => '67.50' ) ), // Woo — plugin must NOT export
			'order_items'     => array( array( 'sku' => 'ACA-1', 'line_total' => '67.50' ) ),                // Woo
		)
	);
}

// GDPR delete (§9). Idempotent: a second delete for the same email → 404.
if ( $method === 'DELETE' && preg_match( '#^/api/v1/customer/([^/]+)$#', $path, $m ) ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply( 401, array( 'error' => 'unauthorized' ) );
	}
	$email = urldecode( $m[1] );
	if ( $email === '{email}' || strpos( $email, '%s' ) !== false ) {
		reply( 422, array( 'error' => 'unsubstituted_placeholder', 'message' => 'Email path param was not substituted: ' . $email ) );
	}
	$key   = 'gdpr_deleted_' . md5( $email );
	if ( isset( $state[ $key ] ) ) {
		reply( 404, array( 'error' => 'not_found', 'message' => 'Customer already deleted.' ) );
	}
	$state[ $key ] = true;
	save_state( $state_file, $state );
	reply(
		200,
		array(
			'ok'              => true,
			'deleted'         => true,
			'customer_email'  => $email,
			'records_removed' => array( 'customer' => 1, 'browse_events' => 2, 'outcome_events' => 1, 'stock_alert_requests' => 1, 'identifiers' => 1, 'rec_attribution' => 3, 'visitor_tokens' => 1 ),
			'audit_log_id'    => 'audit_' . bin2hex( random_bytes( 4 ) ),
			'deleted_at'      => gmdate( 'c' ),
		)
	);
}

// GDPR opt-out (§10). A `notfound`-prefixed email → 404 (contract: "Response
// 404 Not Found if the customer doesn't exist"), same trigger convention as
// export/merge above. The contract gives no example 404 body for §10, so this
// mirrors the exact shape already used by the sibling §8/§9 routes in this
// file (and the Shopify reference mock's PRO-1477 fix — commit `cb262c4`,
// ../shopify-connect) rather than inventing one (PRO-1517).
if ( $method === 'POST' && preg_match( '#^/api/v1/customer/([^/]+)/opt-out$#', $path, $m ) ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
	if ( ! preg_match( '/^Bearer\s+sk_[A-Za-z0-9_]+$/', $auth ) ) {
		reply( 401, array( 'error' => 'unauthorized' ) );
	}
	$email = urldecode( $m[1] );
	if ( $email === '{email}' || strpos( $email, '%s' ) !== false ) {
		reply( 422, array( 'error' => 'unsubstituted_placeholder', 'message' => 'Email path param was not substituted: ' . $email ) );
	}
	if ( strpos( $email, 'notfound' ) === 0 ) {
		reply( 404, array( 'error' => 'not_found', 'message' => 'No customer with email ' . $email ) );
	}
	$raw   = (string) file_get_contents( 'php://input' );
	$body  = json_decode( $raw, true );
	$flag  = is_array( $body ) && ! empty( $body['opt_out'] );
	// PRO-1517 — persist opted-out emails so browse ingest (§6) can apply the
	// §10 Art 21 engine-side binding gate (email-direct and visitor-token-
	// resolved), mirroring the real engine's server-side enforcement.
	if ( ! isset( $state['opted_out_emails'] ) || ! is_array( $state['opted_out_emails'] ) ) {
		$state['opted_out_emails'] = array();
	}
	if ( $flag ) {
		$state['opted_out_emails'][ $email ] = true;
	} else {
		unset( $state['opted_out_emails'][ $email ] );
	}
	save_state( $state_file, $state );
	reply(
		200,
		array(
			'ok'              => true,
			'customer_email'  => $email,
			'opt_out_status'  => $flag,
			'previous_status' => false,
		)
	);
}

// Automations trigger catalog (§11, contract v1.1.0). Read-only; sector-
// filtered live (the mock serves a fixed 3-trigger "pet" catalog). Top-level
// shape is {triggers, language_modes, docs} — `docs` is the stable help URL
// the plugin must link from the RESPONSE, never hardcode.
if ( $method === 'GET' && $path === '/api/v1/automations/catalog' ) {
	require_bearer_auth();
	reply(
		200,
		array(
			'triggers'       => automations_catalog_triggers(),
			'language_modes' => array( 'single', 'per_language' ),
			'docs'           => 'https://mock-engine.test/docs/en/smaily-templates',
		)
	);
}

// Automations config read (§12). Rows exist only for triggers configured at
// least once — a fresh tenant returns {configs: []}. Each row carries the
// eight §13 fields PLUS the read-only configured_via + updated_at (engine-
// written; tolerated-but-overwritten if a client round-trips them).
/**
 * §6c stock alerts (v1.35.0, CON-360) — a shopper's back-in-stock request or
 * cancel, as the contract describes it: the wrapper `requests` (1..100), each
 * item validated on its own (`event_id`, `action`, `requester`, the guest's
 * forbidden `external_id` / `marketing_consent`, a guest cancel refused on
 * `requester`, `sku` under the connection's prefix, the time its action
 * needs), `event_id` dedup (a skipped item's id is registered, a refused
 * one's is not), and the answer's `skipped` / `skipped_items[]`:
 *   - a `logged_in` item names a customer §4 sent (`known_customers`, by
 *     email) — else `errors[]` `field: customer`;
 *   - a `guest` address is stored only when it is in `stock_alert_subscribed`
 *     (RecEngineMockServer::set_stock_alert_subscribed()) — else skipped
 *     `not_subscribed`;
 *   - `stock_alert_skip_reason` (set_stock_alert_skip_reason()) skips every
 *     `request` with that reason (`not_offered`, `limit`);
 *   - `stock_alerts_off` (set_stock_alerts_off()) answers 404, as the engine
 *     does while the endpoint is switched off.
 * Every item received is recorded (`stock_alert_items`), so a test can
 * assert the wire shape.
 */
if ( $method === 'POST' && $path === '/api/v1/ingest/stock-alerts' ) {
	require_bearer_auth();
	if ( ! empty( $state['stock_alerts_off'] ) ) {
		reply( 404, array( 'error' => 'not_found', 'message' => 'Not found' ) );
	}

	$body  = json_decode( (string) file_get_contents( 'php://input' ), true );
	$items = is_array( $body ) ? ( $body['requests'] ?? null ) : null;
	if ( ! is_array( $items ) || $items === array() || count( $items ) > 100 || array_keys( $items ) !== range( 0, count( $items ) - 1 ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'message' => 'Invalid request body',
				'details' => array( array( 'field' => 'requests', 'message' => 'Array of 1..100 items required' ) ),
			)
		);
	}

	$scope      = connection_scope( $state );
	$seen       = ( isset( $state['stock_alert_event_ids'] ) && is_array( $state['stock_alert_event_ids'] ) ) ? $state['stock_alert_event_ids'] : array();
	$subscribed = array_map( 'strtolower', (array) ( $state['stock_alert_subscribed'] ?? array() ) );
	$known      = ( isset( $state['known_customers'] ) && is_array( $state['known_customers'] ) ) ? $state['known_customers'] : array();
	$skip_all   = isset( $state['stock_alert_skip_reason'] ) ? (string) $state['stock_alert_skip_reason'] : '';
	$is_time    = static function ( $value ): bool {
		return is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/', $value ) === 1;
	};

	$processed     = 0;
	$deduplicated  = 0;
	$skipped_items = array();
	$errors        = array();
	$recorded      = ( isset( $state['stock_alert_items'] ) && is_array( $state['stock_alert_items'] ) ) ? $state['stock_alert_items'] : array();
	foreach ( $items as $index => $item ) {
		$recorded[] = $item;
		$error      = static function ( string $field, string $message ) use ( &$errors, $index ): void {
			$errors[] = array( 'index' => $index, 'field' => $field, 'message' => $message );
		};
		if ( ! is_array( $item ) ) {
			$error( 'requests', 'Expected object' );
			continue;
		}

		$event_id  = $item['event_id'] ?? null;
		$action    = $item['action'] ?? null;
		$requester = $item['requester'] ?? null;
		$email     = $item['customer_email'] ?? null;
		$sku       = $item['sku'] ?? null;
		if ( ! is_string( $event_id ) || preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $event_id ) !== 1 ) {
			$error( 'event_id', 'Must be a UUID v4' );
			continue;
		}
		if ( $action !== 'request' && $action !== 'cancel' ) {
			$error( 'action', 'Must be request or cancel' );
			continue;
		}
		if ( $requester !== 'logged_in' && $requester !== 'guest' ) {
			$error( 'requester', 'Must be logged_in or guest' );
			continue;
		}
		if ( $action === 'cancel' && $requester === 'guest' ) {
			$error( 'requester', 'A cancel needs requester logged_in' );
			continue;
		}
		if ( $requester === 'guest' && array_key_exists( 'external_id', $item ) ) {
			$error( 'external_id', 'Not allowed for a guest' );
			continue;
		}
		if ( $requester === 'guest' && array_key_exists( 'marketing_consent', $item ) ) {
			$error( 'marketing_consent', 'Not allowed for a guest' );
			continue;
		}
		if ( $requester === 'guest' && ( ! is_string( $email ) || filter_var( $email, FILTER_VALIDATE_EMAIL ) === false ) ) {
			$error( 'customer_email', 'Required for a guest' );
			continue;
		}
		if ( $requester === 'logged_in' && ! is_string( $email ) && ! is_string( $item['external_id'] ?? null ) ) {
			$error( 'customer_email', 'customer_email or external_id required' );
			continue;
		}
		if ( $requester === 'logged_in' && $action === 'request' && ! is_bool( $item['marketing_consent'] ?? null ) ) {
			$error( 'marketing_consent', 'Required for a logged_in request' );
			continue;
		}
		if ( ! is_string( $sku ) || $sku === '' || strlen( $sku ) > 72 ) {
			$error( 'sku', 'Required, at most 72 characters' );
			continue;
		}
		if ( ! in_connection_scope( $sku, $scope ) ) {
			$error( 'sku', connection_mismatch_message( $scope, 'sku' ) );
			continue;
		}
		if ( ! $is_time( $item[ $action === 'request' ? 'requested_at' : 'cancelled_at' ] ?? null ) ) {
			$error( $action === 'request' ? 'requested_at' : 'cancelled_at', 'Must be ISO 8601' );
			continue;
		}
		if ( $requester === 'logged_in' && ! isset( $known[ strtolower( (string) $email ) ] ) ) {
			$error( 'customer', 'Unknown customer' );
			continue;
		}

		if ( in_array( $event_id, $seen, true ) ) {
			++$deduplicated;
			continue;
		}
		$seen[] = $event_id;

		if ( $action === 'request' && $skip_all !== '' ) {
			$skipped_items[] = array( 'index' => $index, 'reason' => $skip_all );
			continue;
		}
		if ( $requester === 'guest' && ! in_array( strtolower( trim( (string) $email ) ), $subscribed, true ) ) {
			$skipped_items[] = array( 'index' => $index, 'reason' => 'not_subscribed' );
			continue;
		}
		++$processed;
	}
	$state['stock_alert_event_ids'] = $seen;
	$state['stock_alert_items']     = $recorded;
	save_state( $state_file, $state );

	$response = array(
		'ok'           => true,
		'processed'    => $processed,
		'deduplicated' => $deduplicated,
		'skipped'      => count( $skipped_items ),
		'errors'       => $errors,
	);
	if ( $skipped_items !== array() ) {
		$response['skipped_items'] = $skipped_items;
	}
	reply( 200, $response );
}

if ( $method === 'GET' && $path === '/api/v1/automations/config' ) {
	require_bearer_auth();
	$rows = ( isset( $state['automations_configs'] ) && is_array( $state['automations_configs'] ) )
		? array_values( $state['automations_configs'] )
		: array();
	reply(
		200,
		array(
			'configs' => $rows,
			'setup'   => automations_setup_items( $state ),
		)
	);
}

/**
 * §12 `setup[]` (v1.15.0): one item per catalogue email. The state comes
 * from the stored config row (`off`, `test` or `live`, with ramp step 1's
 * `daily_limit` 10 once live); a test overlays fields with
 * RecEngineMockServer::set_automation_setup() (e.g. `stopped`,
 * `go_live_blockers`, `notice`).
 */
function automations_setup_items( array $state ): array {
	$configs = ( isset( $state['automations_configs'] ) && is_array( $state['automations_configs'] ) ) ? $state['automations_configs'] : array();
	$patches = ( isset( $state['automations_setup_patches'] ) && is_array( $state['automations_setup_patches'] ) ) ? $state['automations_setup_patches'] : array();
	$items   = array();
	foreach ( automations_catalog_triggers() as $trigger ) {
		$key  = $trigger['key'];
		$row  = $configs[ $key ] ?? null;
		$live = is_array( $row ) && ( $row['enabled'] ?? false ) === true && ( $row['test_mode'] ?? true ) === false;
		$item = array(
			'trigger_key'       => $key,
			'setup_state'       => ! is_array( $row ) || ( $row['enabled'] ?? false ) !== true ? 'off' : ( $live ? 'live' : 'test' ),
			'stop_reason'       => null,
			'go_live_blockers'  => array(),
			'notice'            => null,
			'live_since'        => $live ? ( $state['automations_live_since'][ $key ] ?? null ) : null,
			'daily_limit'       => $live ? 10 : null,
			'last_test_send_at' => $state['automations_last_test_send_at'][ $key ] ?? null,
		);
		$items[] = isset( $patches[ $key ] ) && is_array( $patches[ $key ] ) ? array_merge( $item, $patches[ $key ] ) : $item;
	}
	// An email the mock catalogue leaves out (e.g. `back_in_stock`, CON-360)
	// is in setup[] once a test sets its state.
	foreach ( $patches as $key => $patch ) {
		if ( is_array( $patch ) && ! in_array( $key, array_column( automations_catalog_triggers(), 'key' ), true ) ) {
			$items[] = array_merge(
				array(
					'trigger_key'      => (string) $key,
					'setup_state'      => 'off',
					'stop_reason'      => null,
					'go_live_blockers' => array(),
					'notice'           => null,
				),
				$patch
			);
		}
	}
	return $items;
}

/**
 * §19 test send and §20 test-mode switch (v1.15.0, live since 2026-11-26,
 * CON-455). Every call is recorded with its key and body
 * (`automation_send_requests`, RecEngineMockServer::automation_send_requests()),
 * so a test can prove one press = one call. A test forces an answer per
 * action with RecEngineMockServer::set_automation_send_answer() — e.g. 409
 * `not_ready`, 409 `sender_refused`, 429, 502 `smaily_unavailable`. A
 * non-catalogue key answers 404 `unknown_automation`, as the live engine
 * does for plugin and transactional emails. §20 `live: true` is refused with
 * 409 `go_live_blocked` while the email's §12 `go_live_blockers` is not empty.
 */
if ( $method === 'POST' && preg_match( '#^/api/v1/automations/([^/]+)/(test-send|go-live)$#', $path, $m ) === 1 ) {
	require_bearer_auth();
	$key    = rawurldecode( $m[1] );
	$action = $m[2];
	$body   = json_decode( (string) file_get_contents( 'php://input' ), true );

	$requests   = ( isset( $state['automation_send_requests'] ) && is_array( $state['automation_send_requests'] ) ) ? $state['automation_send_requests'] : array();
	$requests[] = array(
		'action'      => $action,
		'trigger_key' => $key,
		'body'        => $body,
	);
	$state['automation_send_requests'] = $requests;
	save_state( $state_file, $state );

	if ( ! in_array( $key, array_column( automations_catalog_triggers(), 'key' ), true ) ) {
		reply( 404, array( 'error' => 'unknown_automation', 'message' => sprintf( 'No automation %s for this store.', $key ) ) );
	}
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json', 'message' => 'Request body is not valid JSON.' ) );
	}

	$errors = array();
	if ( $action === 'test-send' ) {
		$email = $body['email'] ?? null;
		if ( ! is_string( $email ) || strlen( $email ) > 254 || filter_var( $email, FILTER_VALIDATE_EMAIL ) === false ) {
			$errors[] = array( 'field' => 'email', 'message' => 'Invalid email' );
		}
		if ( array_key_exists( 'language', $body ) && ( ! is_string( $body['language'] ) || preg_match( '/^[a-z]{2}$/', $body['language'] ) !== 1 ) ) {
			$errors[] = array( 'field' => 'language', 'message' => 'Must be an ISO 639-1 code.' );
		}
	} else {
		if ( ! is_bool( $body['live'] ?? null ) ) {
			$errors[] = array( 'field' => 'live', 'message' => 'Required' );
		} elseif ( $body['live'] === true && ( $body['confirmed'] ?? null ) !== true ) {
			$errors[] = array( 'field' => 'confirmed', 'message' => 'Must be true.' );
		}
		if ( array_key_exists( 'switched_by', $body ) && ( ! is_string( $body['switched_by'] ) || strlen( $body['switched_by'] ) > 100 ) ) {
			$errors[] = array( 'field' => 'switched_by', 'message' => 'Must be a string of at most 100 characters.' );
		}
	}
	if ( $errors !== array() ) {
		reply( 422, array( 'error' => 'validation_failed', 'errors' => $errors ) );
	}

	$forced = $state['automation_send_answers'][ $action ] ?? null;
	if ( is_array( $forced ) ) {
		if ( (int) $forced['status'] === 429 ) {
			header( 'Retry-After: 1800' );
		}
		reply( (int) $forced['status'], (array) $forced['body'] );
	}

	$now = gmdate( 'Y-m-d\\TH:i:s.000\\Z' );
	if ( $action === 'test-send' ) {
		$state['automations_last_test_send_at'][ $key ] = $now;
		save_state( $state_file, $state );
		reply(
			200,
			array(
				'ok'          => true,
				'trigger_key' => $key,
				'accepted_at' => $now,
				'sender'      => array( 'from_name' => 'Mock Shop', 'from_address' => 'news@mock-shop.test' ),
			)
		);
	}

	$item = null;
	foreach ( automations_setup_items( $state ) as $candidate ) {
		if ( $candidate['trigger_key'] === $key ) {
			$item = $candidate;
		}
	}
	if ( $body['live'] === true && is_array( $item ) && $item['go_live_blockers'] !== array() ) {
		reply(
			409,
			array(
				'error'   => 'go_live_blocked',
				'message' => 'Real sends cannot be switched on now.',
				'details' => array( 'blockers' => $item['go_live_blockers'] ),
			)
		);
	}

	$row     = $state['automations_configs'][ $key ] ?? array(
		'trigger_key'    => $key,
		'enabled'        => false,
		'language_mode'  => 'single',
		'automation_map' => array(),
		'cooldown_days'  => 7,
		'daily_cap'      => null,
		'test_mode'      => true,
		'test_emails'    => array(),
	);
	$changed = $body['live'] === true
		? ! ( ( $row['enabled'] ?? false ) === true && ( $row['test_mode'] ?? true ) === false )
		: ( ( $row['test_mode'] ?? true ) === false );
	if ( $body['live'] === true ) {
		$row['enabled']   = true;
		$row['test_mode'] = false;
		if ( $changed ) {
			$state['automations_live_since'][ $key ] = $now;
		}
	} else {
		$row['test_mode'] = true;
	}
	$row['configured_via']                = 'plugin';
	$row['updated_at']                    = $now;
	$state['automations_configs'][ $key ] = $row;
	save_state( $state_file, $state );

	$live = $body['live'] === true;
	reply(
		200,
		array(
			'ok'          => true,
			'trigger_key' => $key,
			'changed'     => $changed,
			'setup_state' => $live ? 'live' : ( $row['enabled'] === true ? 'test' : 'off' ),
			'live_since'  => $live ? ( $state['automations_live_since'][ $key ] ?? $now ) : null,
			'daily_limit' => $live ? 10 : null,
		)
	);
}

// Automations config save (§13). Full-selection UPSERT on trigger_key —
// PUT never deletes (absent trigger keeps its stored row). Validation is
// ALL-OR-NOTHING (unlike ingest D6 partial success): any invalid row → 422
// with the indexed D6-style errors[] and NOTHING saved. Wrapper violations
// (non-array / empty / >50 configs) use the same 422 shape with NO index and
// field="configs". Custom-check messages are Estonian ("tundmatu trigger",
// "automation_map.id on nõutav"), structural ones English ("Required",
// "Invalid email") — mirror of the live Zod schema, don't loosen it.
if ( $method === 'PUT' && $path === '/api/v1/automations/config' ) {
	require_bearer_auth();

	$raw  = (string) file_get_contents( 'php://input' );
	$body = json_decode( $raw, true );

	// §13: a non-JSON body is a 400 {"error":"invalid_json"} — note: no
	// message/details on this one.
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json' ) );
	}

	// The decode above turns both `{}` and `[]` into an empty PHP array, so
	// the map's JSON type is read from an object decode. §13 types
	// automation_map as an object; the live Zod schema refuses a list.
	$raw_body    = json_decode( $raw );
	$raw_configs = ( $raw_body instanceof \stdClass && isset( $raw_body->configs ) && is_array( $raw_body->configs ) )
		? $raw_body->configs
		: array();

	$configs = isset( $body['configs'] ) ? $body['configs'] : null;
	// What the plugin sent, before any validation — a test reads it back
	// (RecEngineMockServer::last_automations_config_put()).
	$state['last_automations_config_put'] = $configs;
	save_state( $state_file, $state );
	if ( ! is_array( $configs ) || count( $configs ) === 0 || count( $configs ) > 50 ) {
		reply(
			422,
			array(
				'error'  => 'validation_failed',
				'errors' => array(
					array(
						'field'   => 'configs',
						'message' => 'Array must contain between 1 and 50 element(s)',
					),
				),
			)
		);
	}

	$catalog_keys = array_map(
		static function ( array $trigger ): string {
			return $trigger['key'];
		},
		automations_catalog_triggers()
	);
	$modes    = array( 'single', 'per_language' );
	$required = array( 'trigger_key', 'enabled', 'language_mode', 'cooldown_days', 'daily_cap' );
	// Optional since v1.15.0: an omitted key keeps the stored value; a new
	// row is stored with test_mode=true and test_emails=[] (§13, CON-172).
	$defaults = array(
		'automation_map' => array(),
		'test_mode'      => true,
		'test_emails'    => array(),
	);
	$optional = array_keys( $defaults );
	$stored   = ( isset( $state['automations_configs'] ) && is_array( $state['automations_configs'] ) )
		? $state['automations_configs']
		: array();

	$errors       = array();
	$rows_to_save = array();
	foreach ( array_values( $configs ) as $index => $row ) {
		if ( ! is_array( $row ) ) {
			$errors[] = array( 'index' => $index, 'field' => 'unknown', 'message' => 'Expected object' );
			continue;
		}

		$trigger_key = ( isset( $row['trigger_key'] ) && is_string( $row['trigger_key'] ) ) ? $row['trigger_key'] : '';
		$row_error   = static function ( string $field, string $message ) use ( &$errors, $index, $trigger_key ): void {
			$entry = array( 'index' => $index );
			if ( $trigger_key !== '' ) {
				// trigger_key is included when readable from the body — it
				// helps the UI map the error to a row.
				$entry['trigger_key'] = $trigger_key;
			}
			$entry['field']   = $field;
			$entry['message'] = $message;
			$errors[]         = $entry;
		};

		// The 5 required keys on every row (no server-side defaults);
		// daily_cap is nullable but its KEY must be present.
		$missing = false;
		foreach ( $required as $required_key ) {
			if ( ! array_key_exists( $required_key, $row ) ) {
				$row_error( $required_key, 'Required' );
				$missing = true;
			}
		}
		if ( $missing ) {
			continue;
		}

		$errors_before = count( $errors );

		if ( $trigger_key === '' || ! in_array( $trigger_key, $catalog_keys, true ) ) {
			$row_error( 'trigger_key', 'tundmatu trigger' );
		}
		if ( ! is_bool( $row['enabled'] ) ) {
			$row_error( 'enabled', 'Expected boolean' );
		}
		if ( ! is_string( $row['language_mode'] ) || ! in_array( $row['language_mode'], $modes, true ) ) {
			$row_error( 'language_mode', 'Invalid enum value' );
		}
		$stored_row = ( $trigger_key !== '' && isset( $stored[ $trigger_key ] ) && is_array( $stored[ $trigger_key ] ) )
			? $stored[ $trigger_key ]
			: null;
		$raw_row     = $raw_configs[ $index ] ?? null;
		$map_is_list = $raw_row instanceof \stdClass && property_exists( $raw_row, 'automation_map' ) && is_array( $raw_row->automation_map );
		if ( $map_is_list ) {
			$row_error( 'automation_map', 'Expected object, received array' );
		} elseif ( array_key_exists( 'automation_map', $row ) && ! is_array( $row['automation_map'] ) ) {
			$row_error( 'automation_map', 'Expected object' );
		} else {
			// The sent map, else the stored one (an omitted map is kept).
			$map = array_key_exists( 'automation_map', $row )
				? $row['automation_map']
				: ( ( $stored_row !== null && is_array( $stored_row['automation_map'] ?? null ) ) ? $stored_row['automation_map'] : array() );
			foreach ( $map as $map_key => $map_value ) {
				if ( ! is_string( $map_value ) || preg_match( '/^\d+$/', $map_value ) !== 1 ) {
					$row_error( 'automation_map.' . $map_key, 'automatsiooni id peab olema number' );
				}
			}
			// enabled=true binding requirement on the stored-or-sent map:
			// single needs `id`, per_language needs `fallback` (enabled=false
			// may be {}).
			if ( $row['enabled'] === true && $row['language_mode'] === 'single' && ! isset( $map['id'] ) ) {
				$row_error( 'automation_map', 'automation_map.id on nõutav' );
			}
			if ( $row['enabled'] === true && $row['language_mode'] === 'per_language' && ! isset( $map['fallback'] ) ) {
				$row_error( 'automation_map', 'automation_map.fallback on nõutav' );
			}
		}
		if ( ! is_int( $row['cooldown_days'] ) || $row['cooldown_days'] < 1 || $row['cooldown_days'] > 365 ) {
			$row_error( 'cooldown_days', 'Number must be between 1 and 365' );
		}
		if ( $row['daily_cap'] !== null && ( ! is_int( $row['daily_cap'] ) || $row['daily_cap'] < 1 || $row['daily_cap'] > 100000 ) ) {
			$row_error( 'daily_cap', 'Number must be between 1 and 100000, or null' );
		}
		if ( array_key_exists( 'test_mode', $row ) && ! is_bool( $row['test_mode'] ) ) {
			$row_error( 'test_mode', 'Expected boolean' );
		}
		if ( array_key_exists( 'test_emails', $row ) && ! is_array( $row['test_emails'] ) ) {
			$row_error( 'test_emails', 'Expected array' );
		} elseif ( array_key_exists( 'test_emails', $row ) && count( $row['test_emails'] ) > 50 ) {
			$row_error( 'test_emails', 'Array must contain at most 50 element(s)' );
		} elseif ( array_key_exists( 'test_emails', $row ) ) {
			foreach ( array_values( $row['test_emails'] ) as $email_index => $email ) {
				if ( ! is_string( $email ) || filter_var( $email, FILTER_VALIDATE_EMAIL ) === false ) {
					$row_error( 'test_emails.' . $email_index, 'Invalid email' );
				}
			}
		}

		if ( count( $errors ) === $errors_before ) {
			// Unknown keys are STRIPPED, not rejected (standard Zod object
			// behavior) — incl. round-tripped configured_via/updated_at.
			// An omitted optional key keeps the stored value; a new row gets
			// the §13 defaults.
			$clean = array();
			foreach ( $required as $required_key ) {
				$clean[ $required_key ] = $row[ $required_key ];
			}
			foreach ( $optional as $optional_key ) {
				if ( array_key_exists( $optional_key, $row ) ) {
					$clean[ $optional_key ] = $row[ $optional_key ];
				} elseif ( $stored_row !== null && array_key_exists( $optional_key, $stored_row ) ) {
					$clean[ $optional_key ] = $stored_row[ $optional_key ];
				} else {
					$clean[ $optional_key ] = $defaults[ $optional_key ];
				}
			}
			// Real sends are switched on engine-side only (§13): a sent
			// test_mode=false on an enabled row is stored as true unless the
			// stored row already sends to real customers.
			if ( $clean['enabled'] === true && ( $row['test_mode'] ?? null ) === false && ( $stored_row === null || ( $stored_row['test_mode'] ?? true ) !== false ) ) {
				$clean['test_mode'] = true;
			}
			$rows_to_save[] = $clean;
		}
	}

	if ( $errors !== array() ) {
		// All-or-nothing: nothing is written on a 422.
		reply( 422, array( 'error' => 'validation_failed', 'errors' => $errors ) );
	}

	foreach ( $rows_to_save as $clean ) {
		$clean['configured_via']                  = 'plugin';
		$clean['updated_at']                      = gmdate( 'Y-m-d\TH:i:s' ) . '.000Z';
		$stored[ $clean['trigger_key'] ]          = $clean;
	}
	$state['automations_configs'] = $stored;
	save_state( $state_file, $state );

	reply( 200, array( 'ok' => true, 'upserted' => count( $rows_to_save ) ) );
}

// Storefront recommendations (§15, contract v1.9.0 / v1.10.0). Read-only. The
// shopper is named by `customer_external_id` or, for a returning guest,
// `smaily_visitor_token` (each a 1–255 char string; at least one required, else
// 400 reported under `customer_external_id`; with both, the customer id wins and
// the token is ignored). `limit` is an optional positive integer, clamped to 9.
// A test seeds the answers in the state file under `storefront_slots` (external
// id => slots) and `storefront_visitor_slots` (token => slots); anyone else gets
// the same `{slots: []}` the live engine gives an unknown/holdout/opted-out
// customer or an unknown/expired token. The request body is recorded so a test
// can prove no email was sent.
if ( $method === 'POST' && $path === '/api/v1/recommendations/customer' ) {
	require_bearer_auth();

	$body = json_decode( (string) file_get_contents( 'php://input' ), true );
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json', 'message' => 'Request body is not valid JSON.' ) );
	}

	// Play an engine that refuses the visitor token (one before v1.10.0): a
	// guest request gets the 400 a missing `customer_external_id` gets.
	if ( ! empty( $state['storefront_visitor_token_unsupported'] ) && ! array_key_exists( 'customer_external_id', $body ) ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( 'customer_external_id' => array( 'Required' ) ) ),
			)
		);
	}

	$by_visitor  = ! array_key_exists( 'customer_external_id', $body ) && array_key_exists( 'smaily_visitor_token', $body );
	$identifier  = $by_visitor ? 'smaily_visitor_token' : 'customer_external_id';
	$external_id = $body[ $identifier ] ?? null;
	if ( ! is_string( $external_id ) || strlen( $external_id ) < 1 || strlen( $external_id ) > 255 ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( 'fieldErrors' => array( $identifier => array( 'Required' ) ) ),
			)
		);
	}

	$limit = 9;
	if ( array_key_exists( 'limit', $body ) ) {
		if ( ! is_int( $body['limit'] ) || $body['limit'] < 1 ) {
			reply(
				400,
				array(
					'error'   => 'validation_failed',
					'details' => array( 'fieldErrors' => array( 'limit' => array( 'Expected a positive integer' ) ) ),
				)
			);
		}
		$limit = min( 9, $body['limit'] );
	}

	$state['last_recommendations_request'] = $body;
	save_state( $state_file, $state );

	$seed_key = $by_visitor ? 'storefront_visitor_slots' : 'storefront_slots';
	$seeded   = ( isset( $state[ $seed_key ][ $external_id ] ) && is_array( $state[ $seed_key ][ $external_id ] ) )
		? $state[ $seed_key ][ $external_id ]
		: array();
	// A token a §7 merge bound to a customer names that customer (v1.22.0).
	$bound_to = $by_visitor ? (string) ( $state['visitor_token_bindings'][ $external_id ]['customer_external_id'] ?? '' ) : '';
	if ( array() === $seeded && '' !== $bound_to && isset( $state['storefront_slots'][ $bound_to ] ) && is_array( $state['storefront_slots'][ $bound_to ] ) ) {
		$seeded = $state['storefront_slots'][ $bound_to ];
	}

	header( 'Cache-Control: no-store, private', true );
	reply( 200, array( 'slots' => array_slice( array_values( $seeded ), 0, $limit ) ) );
}

/**
 * Email designs (§22–§23, contract v1.17.0). One item per email key the
 * store can design: every §11 catalogue key plus the six v1.17.0 starters.
 * Like the live engine before the Smaily push is live, every item says
 * `smaily_state: "not_available"` with null ids and a null account
 * (`smaily_subdomain`, v1.18.0); a test patches an item
 * (`email_design_patches`, e.g. a pushed workflow id and its account) or plays an engine that
 * does not offer the routes yet (`email_designs_unavailable` → the 404 an
 * unknown route gets).
 */
function email_design_items( array $state ): array {
	$starters = array(
		array( 'plugin.welcome', 'plugin', 'Tervituskiri', 'Welcome email', 'workflow' ),
		array( 'plugin.first_order', 'plugin', 'Esimese tellimuse kiri', 'First order email', 'workflow' ),
		array( 'plugin.abandoned_cart', 'plugin', 'Mahajäetud ostukorv', 'Abandoned cart', 'workflow' ),
		array( 'plugin.follow_up', 'plugin', 'Järelkiri', 'Follow-up email', 'workflow' ),
		array( 'transactional.order_confirmation', 'transactional', 'Tellimuse kinnitus', 'Order confirmation', 'transactional' ),
		array( 'transactional.shipping_confirmation', 'transactional', 'Tarne kinnitus', 'Shipping confirmation', 'transactional' ),
	);
	foreach ( automations_catalog_triggers() as $trigger ) {
		$starters[] = array( $trigger['key'], 'engine', $trigger['name_et'], $trigger['name_en'], 'workflow' );
	}
	$patches = ( isset( $state['email_design_patches'] ) && is_array( $state['email_design_patches'] ) ) ? $state['email_design_patches'] : array();
	$items   = array();
	foreach ( $starters as list( $key, $kind, $name_et, $name_en, $sent_through ) ) {
		$item = array(
			'email_key'          => $key,
			'kind'               => $kind,
			'name_et'            => $name_et,
			'name_en'            => $name_en,
			'sent_through'       => $sent_through,
			'design_state'       => 'none',
			'subject'            => null,
			'sender'             => null,
			'version'            => 0,
			'smaily_state'       => 'not_available',
			'smaily_template_id' => null,
			'smaily_workflow_id' => null,
			'smaily_subdomain'   => null,
			'smaily_pushed_at'   => null,
			'updated_at'         => null,
		);
		$items[ $key ] = isset( $patches[ $key ] ) && is_array( $patches[ $key ] ) ? array_merge( $item, $patches[ $key ] ) : $item;
	}
	return $items;
}

if ( empty( $state['email_designs_unavailable'] ) && $method === 'GET' && $path === '/api/v1/emails/designs' ) {
	require_bearer_auth();
	$items = email_design_items( $state );
	$key   = isset( $_GET['email_key'] ) ? (string) $_GET['email_key'] : null;
	if ( $key !== null ) {
		if ( ! isset( $items[ $key ] ) ) {
			reply( 404, array( 'error' => 'unknown_email', 'email_key' => $key ) );
		}
		$items = array( $items[ $key ] );
	}
	reply( 200, array( 'emails' => array_values( $items ) ) );
}

if ( empty( $state['email_designs_unavailable'] ) && $method === 'POST' && preg_match( '#^/api/v1/emails/([^/]+)/design-link$#', $path, $m ) === 1 ) {
	require_bearer_auth();
	$key = rawurldecode( $m[1] );
	if ( ! isset( email_design_items( $state )[ $key ] ) ) {
		reply( 404, array( 'error' => 'unknown_email', 'message' => sprintf( 'No email %s for this store.', $key ) ) );
	}

	$body = json_decode( (string) file_get_contents( 'php://input' ), true );
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json', 'message' => 'Request body is not a JSON object.' ) );
	}

	// §17 rules, which §22 takes over: `return_url` https on the host of the
	// connection's `plugin_info.site_url`; `language` an ISO 639-1 code.
	$errors = array();
	if ( array_key_exists( 'return_url', $body ) ) {
		$return_url = $body['return_url'];
		$site_host  = (string) parse_url( (string) ( $state['plugin_site_url'] ?? '' ), PHP_URL_HOST );
		if ( ! is_string( $return_url ) || strlen( $return_url ) > 2048
			|| parse_url( $return_url, PHP_URL_SCHEME ) !== 'https'
			|| $site_host === '' || strtolower( (string) parse_url( $return_url, PHP_URL_HOST ) ) !== strtolower( $site_host ) ) {
			$errors[] = array( 'field' => 'return_url', 'message' => 'Must be https on the store site host.' );
		}
	}
	if ( array_key_exists( 'language', $body ) && ( ! is_string( $body['language'] ) || preg_match( '/^[a-z]{2}$/', $body['language'] ) !== 1 ) ) {
		$errors[] = array( 'field' => 'language', 'message' => 'Must be an ISO 639-1 code.' );
	}
	// v1.31.0: `display` is `tab` or `frame`, anything else → 422.
	if ( array_key_exists( 'display', $body ) && ! in_array( $body['display'], array( 'tab', 'frame' ), true ) ) {
		$errors[] = array( 'field' => 'display', 'message' => 'Must be tab or frame.' );
	}
	if ( $errors !== array() ) {
		reply( 422, array( 'error' => 'validation_failed', 'errors' => $errors ) );
	}

	$state['last_design_link_request'] = array( 'email_key' => $key, 'body' => $body );
	save_state( $state_file, $state );

	$engine_base = sprintf( 'http://%s', $_SERVER['HTTP_HOST'] ?? 'localhost:9876' );
	reply(
		200,
		array(
			'url'        => $engine_base . '/design/email/dl_' . bin2hex( random_bytes( 8 ) ),
			'expires_at' => gmdate( 'Y-m-d\\TH:i:s.000\\Z', time() + 300 ),
		)
	);
}

// §24 console entry (contract v1.19.0, CON-228). `{email}` body, max 254;
// 200 `{url, expires_at}` for every valid request (`Cache-Control: no-store`,
// sent above). The engine has the route switched off until it announces it;
// a test plays that, and the other refusals, with `console_entry_status`
// (404 not_found, 401 api_key_revoked, 403 tenant_inactive, 429
// rate_limit_exceeded + Retry-After). Every call is counted with the email it
// carried, so a test can prove one press = one call with the admin's email.
// The setup exchange above leaves the `console_entry` map key out (the engine
// returns it only while console entry is on), so the plugin's fallback path
// is what reaches this route.
if ( $method === 'POST' && $path === '/api/v1/console/entry' ) {
	require_bearer_auth();

	$body  = json_decode( (string) file_get_contents( 'php://input' ), true );
	$email = is_array( $body ) && isset( $body['email'] ) ? $body['email'] : null;

	$requests   = ( isset( $state['console_entry_requests'] ) && is_array( $state['console_entry_requests'] ) )
		? $state['console_entry_requests']
		: array();
	$requests[] = array( 'email' => $email );
	$state['console_entry_requests'] = $requests;
	save_state( $state_file, $state );

	$forced = isset( $state['console_entry_status'] ) ? (int) $state['console_entry_status'] : 0;
	if ( $forced === 404 ) {
		reply( 404, array( 'error' => 'not_found', 'message' => 'Not found.' ) );
	}
	if ( $forced === 401 ) {
		reply( 401, array( 'error' => 'api_key_revoked', 'message' => 'API key has been revoked.' ) );
	}
	if ( $forced === 403 ) {
		reply(
			403,
			array(
				'error'         => 'tenant_inactive',
				'message'       => 'This tenant is currently deactivated. Contact engine administrator.',
				'tenant_status' => 'suspended',
			)
		);
	}
	if ( $forced === 429 ) {
		header( 'Retry-After: 37' );
		reply( 429, array( 'error' => 'rate_limit_exceeded', 'message' => 'Too many requests.' ) );
	}

	if ( ! is_string( $email ) || strlen( $email ) > 254 || filter_var( trim( $email ), FILTER_VALIDATE_EMAIL ) === false ) {
		reply(
			400,
			array(
				'error'  => 'validation_failed',
				'errors' => array( array( 'field' => 'email', 'message' => 'Must be an email.' ) ),
			)
		);
	}

	// `console_entry_link_base` plays an engine answer on another host
	// (CON-272); unset, the link is on this mock's own origin.
	$engine_base = isset( $state['console_entry_link_base'] ) && is_string( $state['console_entry_link_base'] )
		? $state['console_entry_link_base']
		: sprintf( 'http://%s', $_SERVER['HTTP_HOST'] ?? 'localhost:9876' );
	reply(
		200,
		array(
			'url'        => $engine_base . '/console-entry#g=seg_' . bin2hex( random_bytes( 8 ) ),
			'expires_at' => gmdate( 'Y-m-d\\TH:i:s.000\\Z', time() + 300 ),
		)
	);
}

// §25 history progress (contract v1.20.0, CON-248). Validates the body the
// way the engine's schema does — `import_id` 1–128 of letters, digits and
// `. _ : -`, `phase` one of the three, `horizon_start` a date, the three
// required entities each with a whole `sent` ≥ 0 and an `expected` that is a
// whole number ≥ 0 or null — and answers `400 validation_failed` otherwise.
// Every call is recorded as received, so a test can read the phases in order
// and their counts. A phase is never moved back (rule 1: an earlier phase is
// `stale` and changes nothing); another `import_id` replaces the import (rule
// 2). A test plays a failing engine with `history_progress_status` (500 →
// db_failure; 0 answers normally again). v1.28.0 "Stopped import" (CON-284):
// `stop_reason` is null or one of `cancelled|failed|stalled`, never with
// `complete` — else `400 validation_failed` naming `stop_reason`; a stop is
// final (every later call for that `import_id` is `stale`), a stop of a
// `complete` import is `stale`, and a stop naming an earlier phase still
// stops without moving the phase back.
if ( $method === 'POST' && $path === '/api/v1/ingest/history/progress' ) {
	require_bearer_auth();

	$body     = json_decode( (string) file_get_contents( 'php://input' ), true );
	$requests = ( isset( $state['history_progress_requests'] ) && is_array( $state['history_progress_requests'] ) )
		? $state['history_progress_requests']
		: array();
	$requests[] = $body;
	$state['history_progress_requests'] = $requests;
	save_state( $state_file, $state );

	$forced = isset( $state['history_progress_status'] ) ? (int) $state['history_progress_status'] : 0;
	if ( $forced === 500 ) {
		reply( 500, array( 'error' => 'db_failure', 'message' => 'The engine did not store the call.' ) );
	}

	$phases = array( 'started', 'start_part_complete', 'complete' );
	$field  = null;
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json', 'message' => 'The body is not JSON.' ) );
	}
	if ( ! is_string( $body['import_id'] ?? null ) || preg_match( '/^[A-Za-z0-9._:-]{1,128}$/', $body['import_id'] ) !== 1 ) {
		$field = 'import_id';
	} elseif ( ! in_array( $body['phase'] ?? null, $phases, true ) ) {
		$field = 'phase';
	} elseif ( ! is_string( $body['horizon_start'] ?? null ) || preg_match( '/^\d{4}-\d{2}-\d{2}/', $body['horizon_start'] ) !== 1 ) {
		$field = 'horizon_start';
	} else {
		foreach ( array( 'catalog', 'customers', 'orders' ) as $entity ) {
			$counts = $body['entities'][ $entity ] ?? null;
			if ( ! is_array( $counts ) || ! is_int( $counts['sent'] ?? null ) || $counts['sent'] < 0 ) {
				$field = 'entities.' . $entity . '.sent';
				break;
			}
			if ( array_key_exists( 'expected', $counts ) && $counts['expected'] !== null && ( ! is_int( $counts['expected'] ) || $counts['expected'] < 0 ) ) {
				$field = 'entities.' . $entity . '.expected';
				break;
			}
		}
	}
	$stop_reason = $body['stop_reason'] ?? null;
	if ( $field === null && $stop_reason !== null
		&& ( ! in_array( $stop_reason, array( 'cancelled', 'failed', 'stalled' ), true ) || $body['phase'] === 'complete' )
	) {
		$field = 'stop_reason';
	}
	if ( $field !== null ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( array( 'field' => $field, 'message' => 'Invalid value.' ) ),
			)
		);
	}

	$held  = ( isset( $state['history_progress_held'] ) && is_array( $state['history_progress_held'] ) ) ? $state['history_progress_held'] : array();
	$stale = false;
	$now   = gmdate( 'Y-m-d\TH:i:s.000\Z' );
	if ( ( $held['import_id'] ?? null ) !== $body['import_id'] ) {
		$held = array(
			'import_id'              => $body['import_id'],
			'phase'                  => $body['phase'],
			'start_part_complete_at' => null,
			'complete_at'            => null,
			'stop_reason'            => null,
			'stopped_at'             => null,
		);
	} elseif ( ( $held['stop_reason'] ?? null ) !== null || ( $stop_reason !== null && $held['phase'] === 'complete' ) ) {
		// Stopped already, or a stop of a complete import: final.
		$stale = true;
	} elseif ( array_search( $body['phase'], $phases, true ) < array_search( $held['phase'], $phases, true ) ) {
		// An earlier phase moves nothing back; a stop naming one still stops.
		$stale = $stop_reason === null;
	} else {
		$held['phase'] = $body['phase'];
	}
	if ( ! $stale && $held['phase'] !== 'started' && $held['start_part_complete_at'] === null ) {
		$held['start_part_complete_at'] = $now;
	}
	if ( ! $stale && $held['phase'] === 'complete' && $held['complete_at'] === null ) {
		$held['complete_at'] = $now;
	}
	if ( ! $stale && $stop_reason !== null ) {
		$held['stop_reason'] = $stop_reason;
		$held['stopped_at']  = $now;
	}
	$state['history_progress_held'] = $held;
	save_state( $state_file, $state );

	reply(
		200,
		array(
			'ok'                     => true,
			'stale'                  => $stale,
			'import_id'              => $held['import_id'],
			'phase'                  => $held['phase'],
			'start_part_complete_at' => $held['start_part_complete_at'],
			'complete_at'            => $held['complete_at'],
			'stop_reason'            => $held['stop_reason'] ?? null,
			'stopped_at'             => $held['stopped_at'] ?? null,
			'history'                => MOCK_HISTORY_CONFIG,
		)
	);
}

// §21 "Is the start open?" (contract v1.34.0, CON-175). No key, no body;
// always `200 {start_open}` on the engine. A test plays the engine with
// `onboarding_open`: true / false (the default — production today) / 'error'
// (a 500 the plugin must read as false). Every call is counted.
if ( $method === 'GET' && $path === '/api/v1/onboarding/status' ) {
	$state['onboarding_status_count'] = (int) ( $state['onboarding_status_count'] ?? 0 ) + 1;
	save_state( $state_file, $state );

	$open = $state['onboarding_open'] ?? false;
	if ( $open === 'error' ) {
		reply( 500, array( 'error' => 'internal_error', 'message' => 'Mock failure.' ) );
	}
	header( 'Cache-Control: public, max-age=300' );
	reply( 200, array( 'start_open' => $open === true ) );
}

// §21 onboarding start (contract v1.16.0 / v1.29.0, CON-175). No key. The
// body is validated as the engine's schema does — `shop_url` an http(s) URL
// ≤ 2048, `platform` one of three, `smaily_subdomain` ≤ 64 of letters,
// digits and `-`, username and password 1–255, `display` window|frame,
// `frame_origin` only with frame, `language` two letters; a malformed
// `admin_email` is ignored — else `400 validation_failed`. Every call is
// recorded as received (password included: this file is the engine's side).
// A test plays the refusals with `onboarding_start_status`: 400
// (frame_origin_not_allowed), 401, 403, 404, 409 (+ console_url, overridable
// with `onboarding_console_url`), 429, 502; 0 answers the start link — with
// `display: "frame"` when asked for it, unless `onboarding_frame` is false
// (an engine without the frame mode).
if ( $method === 'POST' && $path === '/api/v1/onboarding/start' ) {
	$body     = json_decode( (string) file_get_contents( 'php://input' ), true );
	$requests = ( isset( $state['onboarding_start_requests'] ) && is_array( $state['onboarding_start_requests'] ) )
		? $state['onboarding_start_requests']
		: array();
	$requests[] = array(
		'body'          => $body,
		'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
	);
	$state['onboarding_start_requests'] = $requests;
	save_state( $state_file, $state );

	$engine_base = sprintf( 'http://%s', $_SERVER['HTTP_HOST'] ?? 'localhost:9876' );
	$forced      = (int) ( $state['onboarding_start_status'] ?? 0 );
	$refusals    = array(
		400 => array( 'frame_origin_not_allowed', 'frame_origin must be an https origin.' ),
		401 => array( 'smaily_login_refused', 'Smaily refused the API login for api-user@myshop.' ),
		403 => array( 'smaily_paid_package_required', 'Smaily answered code 227.' ),
		404 => array( 'not_found', 'Not found.' ),
		409 => array( 'store_exists', 'This Smaily account already has a store.' ),
		429 => array( 'rate_limit_exceeded', 'Too many requests.' ),
		502 => array( 'smaily_unavailable', 'Smaily did not answer.' ),
	);
	if ( isset( $refusals[ $forced ] ) ) {
		$refusal = array(
			'error'   => $refusals[ $forced ][0],
			'message' => $refusals[ $forced ][1],
		);
		if ( $forced === 409 ) {
			$refusal['console_url'] = $state['onboarding_console_url'] ?? ( $engine_base . '/console/t_mock/home' );
		}
		reply( $forced, $refusal );
	}

	$field = null;
	if ( ! is_array( $body ) ) {
		reply( 400, array( 'error' => 'invalid_json', 'message' => 'The body is not JSON.' ) );
	}
	$shop_url = $body['shop_url'] ?? null;
	if ( ! is_string( $shop_url ) || strlen( $shop_url ) > 2048 || preg_match( '#^https?://[^/\s]+#i', $shop_url ) !== 1 ) {
		$field = 'shop_url';
	} elseif ( ! in_array( $body['platform'] ?? null, array( 'woocommerce', 'shopify', 'magento' ), true ) ) {
		$field = 'platform';
	} elseif ( ! is_string( $body['smaily_subdomain'] ?? null ) || preg_match( '/^[A-Za-z0-9-]{1,64}$/', trim( $body['smaily_subdomain'] ) ) !== 1 ) {
		$field = 'smaily_subdomain';
	} elseif ( ! is_string( $body['smaily_username'] ?? null ) || $body['smaily_username'] === '' || strlen( $body['smaily_username'] ) > 255 ) {
		$field = 'smaily_username';
	} elseif ( ! is_string( $body['smaily_password'] ?? null ) || $body['smaily_password'] === '' || strlen( $body['smaily_password'] ) > 255 ) {
		$field = 'smaily_password';
	} elseif ( isset( $body['display'] ) && ! in_array( $body['display'], array( 'window', 'frame' ), true ) ) {
		$field = 'display';
	} elseif ( isset( $body['frame_origin'] ) && ( $body['display'] ?? 'window' ) !== 'frame' ) {
		$field = 'frame_origin';
	} elseif ( isset( $body['opener_origin'] ) && ( $body['display'] ?? 'window' ) === 'frame' ) {
		$field = 'opener_origin';
	} elseif ( isset( $body['language'] ) && ( ! is_string( $body['language'] ) || preg_match( '/^[a-z]{2}$/', $body['language'] ) !== 1 ) ) {
		$field = 'language';
	}
	if ( $field !== null ) {
		reply(
			400,
			array(
				'error'   => 'validation_failed',
				'details' => array( array( 'field' => $field, 'message' => 'Invalid value.' ) ),
			)
		);
	}

	$frame  = ( $body['display'] ?? 'window' ) === 'frame' && ( $state['onboarding_frame'] ?? true ) !== false;
	$answer = array(
		'start_url'  => $engine_base . '/onboarding/start' . ( $frame ? '/f/AQmock' : '' ) . '#t=AQ' . bin2hex( random_bytes( 8 ) ),
		'expires_at' => gmdate( 'Y-m-d\\TH:i:s.000\\Z', time() + 300 ),
	);
	if ( $frame ) {
		$answer['display'] = 'frame';
	}
	reply( 200, $answer );
}

// Fallback.
reply(
	404,
	array(
		'error'      => 'not_found',
		'message'    => sprintf( 'Mock engine has no route for %s %s', $method, $path ),
		'request_id' => 'req_' . bin2hex( random_bytes( 4 ) ),
		'timestamp'  => gmdate( 'c' ),
	)
);
