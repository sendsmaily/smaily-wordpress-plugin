<?php
/**
 * Reads + writes rec-engine tenant configuration in wp_options.
 *
 * @package Smaily\Connect\Settings
 */

declare(strict_types=1);

namespace Smaily\Connect\Settings;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\Backfill\HistoryProgress;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;
use Smaily\Connect\Smaily\RecEngine\ExchangeResult;
use Smaily\Connect\Smaily\RecEngine\StockAlertHandOver;
use Smaily\Connect\Support\DebugLog;
use Smaily\Connect\Support\Url;
use Throwable;

/**
 * Storage + accessor for the rec-engine `POST /setup/exchange` response.
 *
 * The exchange returns a bundle that the plugin proxies (api_key never
 * lands in the browser; cookie / endpoint config drives later
 * sub-PRs). This class is the canonical place to read those values
 * back out — RecEngineEndpoint::ping(), the Client constructor in
 * downstream sub-PRs, and EnvDetector::saved_settings() all flow
 * through here.
 *
 * Storage scheme:
 *
 *   smly_rec_connected         bool       autoload=true   gate flag
 *   smly_rec_api_key           string     autoload=false  Cypher-encrypted
 *   smly_rec_engine_base_url   string     autoload=false
 *   smly_rec_engine_version    string     autoload=false
 *   smly_rec_tenant_id         string     autoload=false
 *   smly_rec_tenant_name       string     autoload=false
 *   smly_rec_endpoints         json       autoload=false  endpoint url map
 *   smly_rec_config            json       autoload=false  cookie names + TTLs + rate limits
 *   smly_rec_issued_at         string     autoload=false  ISO 8601
 *   smly_rec_refused_at        int        autoload=true   unix ts of the first refusal
 *   smly_rec_connection_prefix string     autoload=true   the connection's code prefix (CON-323)
 *
 * autoload=false on the api_key (and everything except the gates)
 * keeps the encrypted secret out of the alloptions cache that lands
 * in every page request — small perf win, small surface-reduction
 * win. The merchant-facing UI only ever reads `connected` + tenant
 * display info on first paint; the api_key is re-fetched only when
 * a Client request actually needs it. `refused_at` is autoloaded for
 * the opposite reason: it is a bare int, no secret, and it is read on
 * every `/relay` request, every admin boot payload and every sending
 * path, so it belongs in the cache the gate flag already lives in.
 *
 * Non-final: keeps the class testable through subclass-as-double in
 * unit tests, mirroring Settings\Credentials and Smaily\Client.
 */
class RecEngineSettings {

	public const OPTION_CONNECTED      = 'smly_rec_connected';
	public const OPTION_API_KEY        = 'smly_rec_api_key';
	public const OPTION_BASE_URL       = 'smly_rec_engine_base_url';
	public const OPTION_ENGINE_VERSION = 'smly_rec_engine_version';
	public const OPTION_TENANT_ID      = 'smly_rec_tenant_id';
	public const OPTION_TENANT_NAME    = 'smly_rec_tenant_name';
	public const OPTION_ENDPOINTS      = 'smly_rec_endpoints';
	public const OPTION_CONFIG         = 'smly_rec_config';
	public const OPTION_ISSUED_AT      = 'smly_rec_issued_at';

	/**
	 * The engine refused this connection outright (contract §2 `403
	 * tenant_inactive`): the key is valid, the account is not. Persisted
	 * locally so the plugin stops sending instead of re-discovering the
	 * refusal on every scheduled job (PRO-1893). A bare scalar rather than a
	 * blob so a support read is a plain `wp option get`.
	 */
	public const OPTION_REFUSED_AT = 'smly_rec_refused_at';

	/**
	 * The code prefix the engine gave this connection (contract v1.33.0 §1
	 * `config.connection.prefix`, CON-323): `c<N>-`, or '' for a connection
	 * without one. Put in front of every product and order key the plugin
	 * sends (Support\SkuResolver, OrderPayloadBuilder). Disconnect KEEPS it:
	 * the next setup exchange reports it as `connection.previous_prefix`, so
	 * a reconnect gets the same prefix back. Uninstall deletes it with every
	 * other `smly_rec_*` row. Autoloaded: a bare non-secret string read on
	 * storefront requests (browse keys), like OPTION_REFUSED_AT.
	 */
	public const OPTION_CONNECTION_PREFIX = 'smly_rec_connection_prefix';

	/** The prefix shape the engine assigns (contract §1, the engine's own CHECK), unanchored. */
	public const CONNECTION_PREFIX_SHAPE = 'c[1-9][0-9]{0,3}-';

	/** The whole-value match of CONNECTION_PREFIX_SHAPE. */
	public const CONNECTION_PREFIX_PATTERN = '/^' . self::CONNECTION_PREFIX_SHAPE . '$/';

	public function is_connected(): bool {
		return (bool) get_option( self::OPTION_CONNECTED, false );
	}

	/**
	 * Has the engine refused this connection outright? Set by
	 * Client::record_tenant_refusal() on a `403 tenant_inactive`, cleared
	 * only by a fresh setup exchange (store()) or disconnect() — never by a
	 * re-probe, because the engine's answer will not change on its own.
	 */
	public function is_refused(): bool {
		return $this->refused_at() > 0;
	}

	/** Unix timestamp of the FIRST refusal, or 0 when not refused. */
	public function refused_at(): int {
		return (int) get_option( self::OPTION_REFUSED_AT, 0 );
	}

	/**
	 * The gate every SENDING path consults: connected AND not refused. The
	 * bare is_connected() stays the gate for everything that only enqueues,
	 * reads or displays — queued rows are kept, not mass-failed, so they
	 * resume the moment a new connection is set up.
	 */
	public function sending_allowed(): bool {
		return $this->is_connected() && ! $this->is_refused();
	}

	/**
	 * Record the refusal. Keeps the FIRST timestamp — the merchant wants to
	 * know when sending stopped, not when we last confirmed it — so repeat
	 * calls from concurrent jobs are a no-op.
	 */
	public function mark_refused(): void {
		if ( $this->is_refused() ) {
			return;
		}
		update_option( self::OPTION_REFUSED_AT, time(), true );
	}

	public function clear_refused(): void {
		delete_option( self::OPTION_REFUSED_AT );
	}

	public function api_key(): string {
		$encrypted = (string) get_option( self::OPTION_API_KEY, '' );
		if ( $encrypted === '' ) {
			return '';
		}
		if ( ! class_exists( '\\Smaily_Connect\\Includes\\Cypher' ) ) {
			// Legacy bootstrap missing — same defensive bail as Settings\Credentials.
			return '';
		}
		return (string) \Smaily_Connect\Includes\Cypher::decrypt( $encrypted );
	}

	public function base_url(): string {
		return (string) get_option( self::OPTION_BASE_URL, '' );
	}

	/**
	 * The stored engine's origin as a browser writes it
	 * (`scheme://host[:port]`), or '' when no engine is stored.
	 */
	public function engine_origin(): string {
		return Url::origin( $this->base_url() );
	}

	public function engine_version(): string {
		return (string) get_option( self::OPTION_ENGINE_VERSION, '' );
	}

	public function tenant_id(): string {
		return (string) get_option( self::OPTION_TENANT_ID, '' );
	}

	public function tenant_name(): string {
		return (string) get_option( self::OPTION_TENANT_NAME, '' );
	}

	/**
	 * @return array<string, string>
	 */
	public function endpoints(): array {
		$raw = (string) get_option( self::OPTION_ENDPOINTS, '' );
		if ( $raw === '' ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * @return array<string, mixed>
	 */
	public function config(): array {
		$raw = (string) get_option( self::OPTION_CONFIG, '' );
		if ( $raw === '' ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * The code prefix to put in front of every key this connection sends
	 * (CON-323): '' when not connected, for a connection without a prefix,
	 * and for a stored value of the wrong shape.
	 */
	public function connection_prefix(): string {
		return $this->is_connected() ? ( $this->previous_prefix() ?? '' ) : '';
	}

	/**
	 * The prefix of the store's last connection — kept by disconnect() —
	 * for the setup exchange's `connection.previous_prefix`; null when the
	 * store has none on record (never connected since CON-323).
	 */
	public function previous_prefix(): ?string {
		$prefix = get_option( self::OPTION_CONNECTION_PREFIX, false );
		return self::is_valid_prefix( $prefix ) ? (string) $prefix : null;
	}

	/**
	 * Store the ping's `config.connection.prefix` when it differs from the
	 * stored one (§2: the engine's operator may move a key to another prefix
	 * before its first data, so the ping wins). A ping without the block
	 * changes nothing; a value of the wrong shape is ignored and logged by
	 * name only, never its value (CON-277).
	 *
	 * @param array<string, mixed> $answer The §2 ping response body.
	 */
	public function note_ping( array $answer ): void {
		$config = $answer['config'] ?? null;
		if ( ! is_array( $config ) || ! array_key_exists( 'connection', $config ) || ! $this->is_connected() ) {
			return;
		}
		$prefix = self::config_prefix( $config );
		if ( $prefix === null ) {
			DebugLog::write( '[smaily-connect rec-engine] ping: config.connection.prefix is not a connection prefix; the stored prefix is kept' );
			return;
		}
		update_option( self::OPTION_CONNECTION_PREFIX, $prefix, true );
	}

	/**
	 * The `config.connection.prefix` of an exchange or ping `config` block:
	 * '' when the block has no `connection` (an engine before v1.33.0), the
	 * prefix when it is '' or `c<N>-`, null when it is anything else.
	 *
	 * @param array<string, mixed> $config
	 */
	public static function config_prefix( array $config ): ?string {
		if ( ! isset( $config['connection'] ) ) {
			return '';
		}
		$prefix = is_array( $config['connection'] ) ? ( $config['connection']['prefix'] ?? null ) : null;
		return self::is_valid_prefix( $prefix ) ? (string) $prefix : null;
	}

	/**
	 * @param mixed $prefix
	 */
	private static function is_valid_prefix( $prefix ): bool {
		return is_string( $prefix ) && ( $prefix === '' || preg_match( self::CONNECTION_PREFIX_PATTERN, $prefix ) === 1 );
	}

	public function issued_at(): string {
		return (string) get_option( self::OPTION_ISSUED_AT, '' );
	}

	/**
	 * Persist a successful exchange result. Caller is expected to
	 * pass only ExchangeResult instances with kind=success — other
	 * kinds carry no api_key and would corrupt the stored state.
	 */
	public function store( ExchangeResult $result ): void {
		if ( $result->kind !== ExchangeResult::KIND_SUCCESS ) {
			return;
		}

		update_option( self::OPTION_API_KEY, $this->encrypt( $result->api_key ), false );
		update_option( self::OPTION_BASE_URL, $result->engine_base_url, false );
		update_option( self::OPTION_ENGINE_VERSION, $result->engine_version, false );
		update_option( self::OPTION_TENANT_ID, $result->tenant_id, false );
		update_option( self::OPTION_TENANT_NAME, $result->tenant_name, false );
		update_option( self::OPTION_ENDPOINTS, (string) wp_json_encode( $result->endpoints ), false );
		update_option( self::OPTION_CONFIG, (string) wp_json_encode( $result->config ), false );
		update_option( self::OPTION_ISSUED_AT, $result->issued_at, false );
		// Overwrites the last connection's prefix (CON-323).
		update_option( self::OPTION_CONNECTION_PREFIX, $result->connection_prefix, true );
		// A successful exchange is the ONLY way back from a refused
		// connection (PRO-1893): a new setup token means a live tenant,
		// possibly a different one, so the stale refusal must not survive it.
		$this->clear_refused();
		// The same goes for the workflows another tenant pushed (CON-173):
		// the next read of the new tenant's design list stores its own.
		delete_option( EmailDesignWorkflows::OPTION );
		// A new connection: the back-in-stock requests the store's own
		// email holds go to the engine once (CON-515). A new exchange over a
		// live connection keeps the hand-over as it stands.
		if ( ! $this->is_connected() ) {
			StockAlertHandOver::begin();
		}
		// connected is autoloaded — boot payload reads it on every
		// admin page, so the alloptions cache makes the gate cheap.
		update_option( self::OPTION_CONNECTED, true, true );
	}

	/**
	 * Tell the engine this connection ends (contract §16 "disconnect",
	 * CON-219) while the key is still stored. The engine revokes the key; a
	 * store left with no active connection is paused, never deleted, and a
	 * new setup exchange resumes it. Called by disconnect() and by
	 * uninstall.php, each BEFORE it deletes the key.
	 *
	 * Gate: is_connected() with a stored key and base URL — NOT
	 * sending_allowed(): a refused (suspended) account may still disconnect
	 * (§16 does not answer `403 tenant_inactive`), and a refused or revoked
	 * key at worst costs one answered request. One attempt of at most
	 * Client::BROWSE_TIMEOUT_SECONDS. Nothing is ever thrown: a refused key,
	 * an unreachable engine or any error must not keep the plugin from
	 * deleting its key.
	 *
	 * @return string The engine's answer (`store_paused` or
	 *                `connection_removed`), or '' when nothing was sent or
	 *                the request failed.
	 */
	public function end_engine_connection(): string {
		if ( ! $this->is_connected() ) {
			return '';
		}
		$api_key  = $this->api_key();
		$base_url = $this->base_url();
		if ( $api_key === '' || $base_url === '' ) {
			return '';
		}

		try {
			$answer = ( new Client( $api_key, $base_url, $this->endpoints(), 1, $this ) )->store_uninstall();
		} catch ( ApiException $e ) {
			DebugLog::write( sprintf( '[smaily-connect rec-engine] Disconnect request (§16) failed: HTTP %d %s', $e->getCode(), $e->error_code() ) );
			return '';
		} catch ( Throwable $e ) {
			DebugLog::write( sprintf( '[smaily-connect rec-engine] Disconnect request (§16) failed: %s', get_class( $e ) ) );
			return '';
		}

		return isset( $answer['status'] ) && is_string( $answer['status'] ) ? $answer['status'] : '';
	}

	/**
	 * Wipe every rec-engine option so the next boot reverts to
	 * not-connected. Called by the "Disconnect" button in Step 4.
	 *
	 * First tells the engine the connection ends (end_engine_connection(),
	 * §16, CON-219); whatever the engine answers, the options are deleted —
	 * all but OPTION_CONNECTION_PREFIX, which the next setup exchange sends
	 * as `connection.previous_prefix` (CON-323).
	 */
	public function disconnect(): void {
		$this->end_engine_connection();

		$keys = array(
			self::OPTION_CONNECTED,
			self::OPTION_API_KEY,
			self::OPTION_BASE_URL,
			self::OPTION_ENGINE_VERSION,
			self::OPTION_TENANT_ID,
			self::OPTION_TENANT_NAME,
			self::OPTION_ENDPOINTS,
			self::OPTION_CONFIG,
			self::OPTION_ISSUED_AT,
			self::OPTION_REFUSED_AT,
			// The emails go back to their mapped workflows (CON-173).
			EmailDesignWorkflows::OPTION,
			// The imports this connection started one after another stop
			// starting (CON-247); a new connection starts its own.
			ImportsOnConnect::OPTION,
			ImportsOnConnect::OPTION_START_DUE,
			// Nothing more is reported for the history import this
			// connection began (CON-248).
			HistoryProgress::OPTION,
			// The store's own back-in-stock email takes the requests it
			// still holds; a new connection hands them over again (CON-515).
			StockAlertHandOver::OPTION,
		);
		foreach ( $keys as $key ) {
			delete_option( $key );
		}
	}

	private function encrypt( string $plain ): string {
		if ( $plain === '' ) {
			return '';
		}
		if ( class_exists( '\\Smaily_Connect\\Includes\\Cypher' ) ) {
			return (string) \Smaily_Connect\Includes\Cypher::encrypt( $plain );
		}
		// Same defensive fallback as SettingsEndpoint::encrypt_password —
		// production callers always have Cypher available because
		// smaily-connect.php's require chain runs first.
		return $plain;
	}
}
