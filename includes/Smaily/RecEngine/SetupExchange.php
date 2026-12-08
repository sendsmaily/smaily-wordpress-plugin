<?php
/**
 * One-shot `POST /setup/exchange` round-trip against the rec-engine.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Support\DebugLog;
use Throwable;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a freshly-pasted setup URL (or bare token) into a configured
 * tenant. Contract §7.1: the token is one-time use; on the engine
 * side a success-response marks it `used_at=NOW()` and any later
 * exchange returns 410. The plugin keeps the api_key encrypted in
 * wp_options and the token is dropped from memory immediately.
 *
 * URL parsing: the engine renders setup URLs as
 *   https://<engine_host>/setup/<token>
 * — the host doubles as the engine_base_url (no separate
 * `base_url` field exists in v1.0 of the contract because pilot
 * deploys share the engine + setup-page domain). parse_setup_url()
 * splits these so the React layer can just paste the whole URL.
 *
 * Why a dedicated class rather than inlining into the REST endpoint:
 * the exchange has enough branching (URL parse, HTTP error mapping,
 * engine-unreachable, body-not-JSON) that pulling it into a
 * single-responsibility unit keeps RecEngineEndpoint readable.
 * PHPUnit-wise we can also fake `do_exchange()` in the endpoint test
 * without standing up a mock server when we only care about the
 * REST layer.
 */
class SetupExchange {

	/**
	 * The only engine host a NEW connection may point at (PRO-3623). The setup
	 * link, the engine's `engine_base_url` and every URL in its endpoints map
	 * must be https on exactly this host — otherwise a pasted link could send
	 * the store's customer and order data to another server. A connection
	 * stored before this rule keeps working: the check runs only at exchange.
	 */
	public const ENGINE_HOST = 'intelligence.smaily.com';

	/**
	 * Name of the PHP constant that lets ONE extra host through, over http or
	 * https on any port. Only the integration suite defines it (its mock engine
	 * runs on http://127.0.0.1:<port>); the plugin never does, so a store can
	 * only open it by editing PHP code on purpose.
	 */
	public const TEST_ENGINE_HOST_CONSTANT = 'SMAILY_CONNECT_TEST_ENGINE_HOST';

	/**
	 * The §1 `capabilities` value of a plugin that puts the connection's
	 * prefix in front of every key it sends (contract v1.33.0, CON-323).
	 */
	public const CAPABILITY_CONNECTION_PREFIX = 'connection_prefix';

	private Credentials $credentials;

	private RecEngineSettings $settings;

	public function __construct( ?Credentials $credentials = null, ?RecEngineSettings $settings = null ) {
		$this->credentials = $credentials ?? new Credentials();
		$this->settings    = $settings ?? new RecEngineSettings();
	}

	/**
	 * Is this an engine URL a new connection may use? https on
	 * ENGINE_HOST, no port, no user info — or the test host, when defined.
	 *
	 * Whitespace, control characters and backslashes are refused outright:
	 * they are where URL parsers disagree, and the URL is later handed to
	 * the HTTP transport as-is.
	 */
	public static function is_allowed_engine_url( string $url ): bool {
		if ( $url === '' || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) === 1 ) {
			return false;
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return false;
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		$host   = strtolower( (string) $parts['host'] );

		if ( $scheme === 'https' && $host === self::ENGINE_HOST && ! isset( $parts['port'] ) ) {
			return true;
		}

		$test_host = defined( self::TEST_ENGINE_HOST_CONSTANT ) ? strtolower( (string) constant( self::TEST_ENGINE_HOST_CONSTANT ) ) : '';

		return $test_host !== '' && $host === $test_host && ( $scheme === 'https' || $scheme === 'http' );
	}

	/**
	 * May this exchange reply be stored? Its base URL and every endpoint
	 * in its map must pass is_allowed_engine_url().
	 */
	public static function is_allowed_reply( ExchangeResult $result ): bool {
		if ( ! self::is_allowed_engine_url( $result->engine_base_url ) ) {
			return false;
		}
		foreach ( $result->endpoints as $url ) {
			if ( ! self::is_allowed_engine_url( $url ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * May a link to an engine store of this Smaily account connect this
	 * store? (§1 `smaily_subdomain`, CON-289.) Yes when the engine names no
	 * account ('' — an engine store without one, or an engine before
	 * v1.25.0), when the store holds no Smaily account yet, or when the
	 * account is one of the store's own: the default, a Mode A language or
	 * the transactional account. Both sides are trimmed and lower case.
	 */
	public function is_store_account( string $smaily_subdomain ): bool {
		if ( $smaily_subdomain === '' ) {
			return true;
		}

		$own = $this->credentials->subdomains();

		return $own === array() || in_array( $smaily_subdomain, $own, true );
	}

	/**
	 * End the connection the exchange created for a link this store refuses
	 * (contract v1.37.3 §1 → §16, CON-503), so the engine does not keep a
	 * connection nothing uses. Authenticated with that connection's own key,
	 * which lives only in this request and is never stored. Called only for a
	 * reply that passed is_allowed_reply(), so no other host is ever called.
	 * One attempt of at most Client::BROWSE_TIMEOUT_SECONDS, no redirect
	 * (store_uninstall()). It is not the store's connection, so its answer
	 * never reaches ConnectionHealth. A failure is logged by code and place
	 * and swallowed: the merchant's refusal stays the same.
	 */
	private function release_connection( ExchangeResult $result ): void {
		try {
			( new Client( $result->api_key, $result->engine_base_url, $result->endpoints, 1, $this->settings ) )
				->without_result_announcements()
				->store_uninstall();
		} catch ( ApiException $e ) {
			DebugLog::write( '[smaily-connect rec-engine] Releasing a refused connection (§16) failed: ' . $e->summary() );
		} catch ( Throwable $e ) {
			DebugLog::write( '[smaily-connect rec-engine] Releasing a refused connection (§16) failed: ' . DebugLog::where( $e ) );
		}
	}

	/**
	 * Plugin-info payload echoed back to the engine for the audit log
	 * (`tenant_setup_tokens.used_from_plugin` per contract §7.1).
	 * Builds at runtime so the WP / WC version numbers reflect the
	 * live install.
	 *
	 * @return array<string, string>
	 */
	public static function build_plugin_info(): array {
		global $wp_version;

		$info = array(
			'name'             => 'smaily-connect',
			'version'          => defined( 'SMAILY_CONNECT_VERSION' ) ? (string) SMAILY_CONNECT_VERSION : '0.0.0',
			'platform'         => 'wordpress',
			'platform_version' => is_string( $wp_version ?? null ) ? (string) $wp_version : '',
			'site_url'         => function_exists( 'get_site_url' ) ? (string) get_site_url() : '',
		);

		if ( class_exists( '\\WooCommerce' ) ) {
			$info['ecommerce_platform'] = 'woocommerce';
			if ( defined( '\\WC_VERSION' ) ) {
				$info['ecommerce_platform_version'] = (string) \WC_VERSION;
			}
		}

		return $info;
	}

	/**
	 * Split a pasted setup URL into (base_url, token).
	 *
	 * Accepts:
	 *   - full URL: "https://intelligence.smaily.com/setup/abc123"
	 *   - bare token: "abc123" → returns ['base' => '', 'token' => 'abc123']
	 *
	 * @return array{base: string, token: string}
	 */
	public static function parse_setup_url( string $raw ): array {
		$raw = trim( $raw );
		if ( $raw === '' ) {
			return array(
				'base'  => '',
				'token' => '',
			);
		}

		// Bare token — no protocol, no slash.
		if ( strpos( $raw, '/' ) === false && strpos( $raw, '://' ) === false ) {
			return array(
				'base'  => '',
				'token' => $raw,
			);
		}

		$parsed = wp_parse_url( $raw );
		if ( ! is_array( $parsed ) || ! isset( $parsed['scheme'], $parsed['host'] ) ) {
			return array(
				'base'  => '',
				'token' => '',
			);
		}

		$path = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
		// Expected form: /setup/<token>
		if ( ! preg_match( '#^/setup/([A-Za-z0-9_\-]+)/?$#', $path, $m ) ) {
			return array(
				'base'  => '',
				'token' => '',
			);
		}

		$base = $parsed['scheme'] . '://' . $parsed['host'];
		if ( isset( $parsed['port'] ) ) {
			$base .= ':' . $parsed['port'];
		}

		return array(
			'base'  => $base,
			'token' => $m[1],
		);
	}

	/**
	 * Run the exchange. Returns a discriminated ExchangeResult so
	 * the caller can branch on `kind` without re-parsing HTTP codes.
	 *
	 * Network timeout is set to 10 seconds — the contract advertises
	 * setup as a fast operation, and a long timeout here just blocks
	 * the merchant's "Connect" click waiting for an already-down
	 * engine.
	 */
	public function exchange( string $setup_token, string $engine_base_url ): ExchangeResult {
		if ( $setup_token === '' || $engine_base_url === '' ) {
			return ExchangeResult::engine_unreachable( 'Setup URL is incomplete (missing token or engine host).' );
		}

		// Refused before any request: the token must never reach another host.
		if ( ! self::is_allowed_engine_url( $engine_base_url ) ) {
			return ExchangeResult::host_not_allowed( 'Setup URL is not on https://' . self::ENGINE_HOST . '.' );
		}

		$payload = array(
			'setup_token'  => $setup_token,
			'plugin_info'  => self::build_plugin_info(),
			'capabilities' => array( self::CAPABILITY_CONNECTION_PREFIX ),
		);
		// A reconnect keeps its prefix: report the last connection's (CON-323).
		$previous_prefix = $this->settings->previous_prefix();
		if ( $previous_prefix !== null ) {
			$payload['connection'] = array( 'previous_prefix' => $previous_prefix );
		}

		$response = wp_remote_post(
			rtrim( $engine_base_url, '/' ) . Client::PATH_SETUP_EXCHANGE,
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type' => 'application/json',
					'User-Agent'   => sprintf(
						'SmailyConnect-WooPlugin/%s',
						defined( 'SMAILY_CONNECT_VERSION' ) ? (string) SMAILY_CONNECT_VERSION : '0.0.0'
					),
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return ExchangeResult::engine_unreachable( $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = (string) wp_remote_retrieve_body( $response );
		$json   = json_decode( $body, true );
		if ( ! is_array( $json ) ) {
			return ExchangeResult::engine_unreachable(
				sprintf( 'Engine returned HTTP %d with a non-JSON body.', $status )
			);
		}

		switch ( $status ) {
			case 200:
				$result = ExchangeResult::success( $json );
				if ( ! self::is_allowed_reply( $result ) ) {
					return ExchangeResult::host_not_allowed( 'Engine reply points outside https://' . self::ENGINE_HOST . '.' );
				}
				// A link to another Smaily account's engine store is refused
				// before the caller stores the key or starts an import (§1).
				if ( ! $this->is_store_account( $result->smaily_subdomain ) ) {
					$this->release_connection( $result );
					return ExchangeResult::account_mismatch( $result->smaily_subdomain );
				}
				// Never store a prefix of the wrong shape: every key sent
				// under it would be refused (CON-323).
				if ( RecEngineSettings::config_prefix( $result->config ) === null ) {
					return ExchangeResult::prefix_invalid();
				}
				return $result;

			case 410:
				$regen = isset( $json['regenerate_url'] ) ? (string) $json['regenerate_url'] : '';
				return ExchangeResult::token_expired( $regen );

			case 404:
				return ExchangeResult::token_not_found();

			default:
				return ExchangeResult::engine_unreachable(
					sprintf(
						'Engine returned HTTP %d (%s).',
						$status,
						isset( $json['error'] ) ? (string) $json['error'] : 'unknown'
					)
				);
		}
	}
}
