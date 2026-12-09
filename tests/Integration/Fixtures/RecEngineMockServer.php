<?php
/**
 * Spins up `php -S` to host the mock rec-engine router for integration tests.
 *
 * @package Smaily\Connect\Tests\Integration\Fixtures
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Fixtures;

defined( 'ABSPATH' ) || exit;

/**
 * Boots tests/Integration/Fixtures/mock-rec-engine/router.php behind
 * a random local port. Returns the base URL the test should hand to
 * SetupExchange / RecEngineEndpoint.
 *
 * Why a real HTTP server rather than monkey-patching wp_remote_post:
 *   - Brain\Monkey can't touch the integration suite (we boot real
 *     WP). wp_remote_post calls go through curl bindings; the only
 *     way to intercept is at the HTTP transport layer.
 *   - A real server exercises everything from header serialisation
 *     to status-code parsing the way production would — catches
 *     classes of bugs that mock-doubles miss.
 *
 * The router uses a `/tmp/smaily-rec-mock-state.json` state file so
 * one-time-use semantics survive across multiple HTTP requests
 * from the same PHPUnit test method. `RecEngineMockServer::reset()`
 * wipes the file between tests.
 */
final class RecEngineMockServer {

	private static ?self $running = null;

	private int $port;

	/** @var resource|null */
	private $process = null;

	private string $base_url;

	private function __construct( int $port ) {
		$this->port     = $port;
		$this->base_url = sprintf( 'http://127.0.0.1:%d', $port );
	}

	public static function start(): self {
		if ( self::$running !== null ) {
			// Reuse the running process across multiple tests in the
			// same phpunit run — boot cost is ~100ms and there's no
			// point paying it per-test.
			self::reset();
			return self::$running;
		}

		$port      = self::find_open_port();
		$instance  = new self( $port );
		$router    = realpath( __DIR__ . '/mock-rec-engine/router.php' );
		if ( $router === false ) {
			throw new \RuntimeException( 'Mock rec-engine router.php missing from Fixtures/.' );
		}

		// Launch php -S in a child process. proc_open lets us capture
		// the PID for shutdown; stdout/stderr go to /dev/null so the
		// router's notices don't bleed into phpunit output.
		$cmd  = sprintf(
			'exec php -S 127.0.0.1:%d %s > /dev/null 2>&1',
			$port,
			escapeshellarg( $router )
		);
		$proc = proc_open( $cmd, array(), $pipes );
		if ( ! is_resource( $proc ) ) {
			throw new \RuntimeException( 'Failed to start mock rec-engine via php -S.' );
		}
		$instance->process = $proc;

		// Wait up to 5s for the port to accept connections.
		$start = microtime( true );
		while ( microtime( true ) - $start < 5 ) {
			$sock = @fsockopen( '127.0.0.1', $port, $errno, $errstr, 0.1 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_resource( $sock ) ) {
				fclose( $sock );
				self::$running = $instance;
				self::reset();
				register_shutdown_function( array( self::class, 'stop' ) );
				return $instance;
			}
			usleep( 100000 );
		}

		// Server failed to come up.
		$instance->terminate();
		throw new \RuntimeException( "Mock rec-engine on port {$port} did not become reachable within 5s." );
	}

	public static function stop(): void {
		if ( self::$running === null ) {
			return;
		}
		self::$running->terminate();
		self::$running = null;
	}

	public static function reset(): void {
		$state_file = self::state_file();
		if ( file_exists( $state_file ) ) {
			unlink( $state_file );
		}
	}

	public function base_url(): string {
		return $this->base_url;
	}

	/**
	 * Read the router's shared state file (the same /tmp file the router
	 * writes during a request). Lets a test assert what the mock engine
	 * actually received — e.g. the per-product event_ids of the last
	 * catalog batch — without the response having to echo them back.
	 *
	 * @return array<string, mixed>
	 */
	public function state(): array {
		$state_file = self::state_file();
		if ( ! file_exists( $state_file ) ) {
			return array();
		}
		$decoded = json_decode( (string) file_get_contents( $state_file ), true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * How many requests have actually reached the engine since the last
	 * reset()/counter reset. The evidence for "the plugin stopped sending":
	 * only the receiving end can prove a request was never made (PRO-1893).
	 */
	public function request_count(): int {
		$state = $this->state();
		return isset( $state['request_count'] ) ? (int) $state['request_count'] : 0;
	}

	/**
	 * Play the engine after a design save (§23): merge these fields into one
	 * email's design item — e.g. a pushed `smaily_workflow_id`.
	 *
	 * @param array<string, mixed> $fields
	 */
	public function set_email_design( string $email_key, array $fields ): void {
		$patches               = (array) ( $this->state()['email_design_patches'] ?? array() );
		$patches[ $email_key ] = array_merge( (array) ( $patches[ $email_key ] ?? array() ), $fields );
		$this->write_state( array( 'email_design_patches' => $patches ) );
	}

	/** Play an engine that does not offer §22/§23 yet: both routes answer 404. */
	public function set_email_designs_unavailable( bool $unavailable ): void {
		$this->write_state( array( 'email_designs_unavailable' => $unavailable ) );
	}

	/**
	 * The last §22 request the engine accepted: `{email_key, body}`.
	 *
	 * @return array<string, mixed>
	 */
	public function last_design_link_request(): array {
		return (array) ( $this->state()['last_design_link_request'] ?? array() );
	}

	/**
	 * The Smaily account the setup exchange names (contract v1.25.0 §1
	 * `smaily_subdomain`); null answers null, an engine store without one.
	 */
	public function set_setup_smaily_subdomain( ?string $subdomain ): void {
		$this->write_state( array( 'setup_smaily_subdomain' => $subdomain ) );
	}

	/**
	 * The prefix the next setup exchange gives a plugin that declares the
	 * `connection_prefix` capability (contract v1.33.0 §1, CON-323) — unless
	 * its `previous_prefix` is one the store already has, which is reused.
	 */
	public function set_setup_connection_prefix( string $prefix ): void {
		$this->write_state( array( 'setup_connection_prefix' => $prefix ) );
	}

	/**
	 * Play the calling key's connection: its own prefix ('' = none), which
	 * the ping answers and every write is checked against. Also how a test
	 * plays an operator moving the key to another prefix, or a second shop's
	 * key of the same store (the earlier prefixes stay assigned).
	 */
	public function set_connection_prefix( string $prefix ): void {
		$assigned = (array) ( $this->state()['assigned_prefixes'] ?? array() );
		if ( $prefix !== '' && ! in_array( $prefix, $assigned, true ) ) {
			$assigned[] = $prefix;
		}
		$this->write_state(
			array(
				'connection_prefix' => $prefix,
				'assigned_prefixes' => $assigned,
			)
		);
	}

	/**
	 * Answer a raw `config.connection.prefix` value — any shape, a broken
	 * engine's too — on the next setup exchange (`setup`) or every ping.
	 *
	 * @param mixed $value
	 */
	public function set_prefix_answer( string $route, $value ): void {
		$this->write_state( array( $route . '_prefix_answer' => $value ) );
	}

	/**
	 * The `capabilities` and `connection` of every setup exchange, in order.
	 *
	 * @return array<int, array{capabilities: mixed, connection: mixed}>
	 */
	public function setup_requests(): array {
		return (array) ( $this->state()['setup_requests'] ?? array() );
	}

	/**
	 * Flip the mock into (or out of) the contract §2 deactivated-tenant state:
	 * every API-key-authenticated route then answers `403 tenant_inactive`.
	 * The setup-exchange route stays open — that is how a merchant connects a
	 * reactivated account.
	 */
	public function set_tenant_inactive( bool $inactive ): void {
		$this->write_state( array( 'tenant_inactive' => $inactive ) );
	}

	/**
	 * Play an engine that rate-limits ingest (contract §2, CON-236): after
	 * $after ingest batch requests are answered, every further one answers
	 * 429 with `retry_after_seconds` in the body. Null switches it off.
	 */
	public function set_ingest_throttle( ?int $after, int $retry_after_seconds = 5 ): void {
		$this->write_state(
			array(
				'ingest_throttle'      => $after === null ? null : array(
					'after'               => $after,
					'retry_after_seconds' => $retry_after_seconds,
				),
				'ingest_throttle_seen' => 0,
			)
		);
	}

	/**
	 * The `config.history` block the ping answers with (contract v1.20.0 §2);
	 * null leaves `config` out, as an engine before v1.20.0 does.
	 *
	 * @param array<string, mixed>|null $history
	 */
	public function set_ping_history( ?array $history ): void {
		$this->write_state( array( 'ping_history' => $history ) );
	}

	/**
	 * Seed the §15 storefront answer for one shopper (the store's customer id).
	 *
	 * @param array<int, array<string, mixed>> $slots
	 */
	public function set_storefront_slots( string $customer_external_id, array $slots ): void {
		$seeded                          = (array) ( $this->state()['storefront_slots'] ?? array() );
		$seeded[ $customer_external_id ] = $slots;
		$this->write_state( array( 'storefront_slots' => $seeded ) );
	}

	/**
	 * Seed the §15 storefront answer for one returning guest, named by the
	 * engine's visitor token (`smaily_visitor_token`, contract v1.10.0).
	 *
	 * @param array<int, array<string, mixed>> $slots
	 */
	public function set_storefront_visitor_slots( string $visitor_token, array $slots ): void {
		$seeded                   = (array) ( $this->state()['storefront_visitor_slots'] ?? array() );
		$seeded[ $visitor_token ] = $slots;
		$this->write_state( array( 'storefront_visitor_slots' => $seeded ) );
	}

	/**
	 * Play an engine that refuses the visitor token (one before contract
	 * v1.10.0): a guest request is answered 400 `validation_failed`.
	 */
	public function set_storefront_visitor_token_unsupported( bool $unsupported ): void {
		$this->write_state( array( 'storefront_visitor_token_unsupported' => $unsupported ) );
	}

	/**
	 * Play the engine's setup page (contract §17) or a Smaily operator:
	 * store these §12 config rows as if they wrote them, so a test can check
	 * that a plugin save leaves their workflow, test mode and test
	 * addresses alone (CON-172).
	 *
	 * @param array<int, array<string, mixed>> $rows Rows in the §12 shape.
	 */
	public function set_automations_configs( array $rows ): void {
		$this->write_state( array( 'automations_configs' => array_column( $rows, null, 'trigger_key' ) ) );
	}

	/**
	 * The `configs` of the last §13 PUT exactly as the engine received them
	 * — the proof of what the plugin sent, not of what the engine stored.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function last_automations_config_put(): array {
		return (array) ( $this->state()['last_automations_config_put'] ?? array() );
	}

	/**
	 * Overlay fields on one email's §12 `setup[]` item (CON-455), e.g.
	 * `['setup_state' => 'stopped', 'go_live_blockers' => ['stopped_needs_review']]`.
	 *
	 * @param array<string, mixed> $fields
	 */
	public function set_automation_setup( string $trigger_key, array $fields ): void {
		$patches                 = (array) ( $this->state()['automations_setup_patches'] ?? array() );
		$patches[ $trigger_key ] = $fields;
		$this->write_state( array( 'automations_setup_patches' => $patches ) );
	}

	/**
	 * Force the answer of every later §19 (`test-send`) or §20 (`go-live`)
	 * call (CON-455): the status and the body, as the engine would send them.
	 * A 429 also carries `Retry-After: 1800`. Null answers normally again.
	 *
	 * @param array<string, mixed> $body
	 */
	public function set_automation_send_answer( string $action, ?int $status, array $body = array() ): void {
		$answers            = (array) ( $this->state()['automation_send_answers'] ?? array() );
		$answers[ $action ] = $status === null ? null : array(
			'status' => $status,
			'body'   => $body,
		);
		$this->write_state( array( 'automation_send_answers' => $answers ) );
	}

	/**
	 * Every §19 / §20 call the engine received, oldest first, each
	 * `{action, trigger_key, body}`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function automation_send_requests(): array {
		return (array) ( $this->state()['automation_send_requests'] ?? array() );
	}

	/**
	 * Every §16 disconnect the engine received, oldest first:
	 * `{key, body}` — the Bearer key it carried and its raw body.
	 *
	 * @return array<int, array{key: string, body: string}>
	 */
	public function store_uninstall_requests(): array {
		return (array) ( $this->state()['store_uninstall_requests'] ?? array() );
	}

	/** Play an engine whose §16 disconnect fails with a 500. */
	public function set_store_uninstall_fails( bool $fails ): void {
		$this->write_state( array( 'store_uninstall_fails' => $fails ) );
	}

	/** Play a store with another active connection: §16 answers `connection_removed`. */
	public function set_store_other_connections( bool $others ): void {
		$this->write_state( array( 'store_other_connections' => $others ) );
	}

	/** Zero the request counter so a test can assert "no request since here". */
	/**
	 * Play an engine §24 refusal (CON-228): 404 (console entry switched off),
	 * 401, 403 (`tenant_inactive`) or 429 (with `Retry-After: 37`); 0 answers
	 * the link again.
	 */
	public function set_console_entry_status( int $status ): void {
		$this->write_state( array( 'console_entry_status' => $status ) );
	}

	/**
	 * Answer §24 with a link on this origin instead of the mock's own
	 * (`https://elsewhere.example`, CON-272); null goes back to the mock's.
	 */
	public function set_console_entry_link_base( ?string $origin ): void {
		$this->write_state( array( 'console_entry_link_base' => $origin ) );
	}

	/**
	 * Every §24 call the engine received, each `{email}`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function console_entry_requests(): array {
		return (array) ( $this->state()['console_entry_requests'] ?? array() );
	}

	/**
	 * Every §25 history progress call the engine received, oldest first, as
	 * decoded (CON-248).
	 *
	 * @return array<int, mixed>
	 */
	public function history_progress_requests(): array {
		return (array) ( $this->state()['history_progress_requests'] ?? array() );
	}

	/** Play an engine whose §25 call fails (500 db_failure); 0 answers normally again. */
	public function set_history_progress_status( int $status ): void {
		$this->write_state( array( 'history_progress_status' => $status ) );
	}

	/**
	 * Play §21 "Is the start open?" (CON-175): true, false (the default, as
	 * in production today) or 'error' (a 500 the plugin reads as false).
	 *
	 * @param bool|string $open
	 */
	public function set_onboarding_open( $open ): void {
		$this->write_state( array( 'onboarding_open' => $open ) );
	}

	/** How many §21 status calls reached the engine. */
	public function onboarding_status_count(): int {
		return (int) ( $this->state()['onboarding_status_count'] ?? 0 );
	}

	/**
	 * Play a §21 start refusal: 400 (frame_origin_not_allowed), 401, 403,
	 * 404, 409 (+ console_url), 429 or 502; 0 answers the start link again.
	 */
	public function set_onboarding_start_status( int $status ): void {
		$this->write_state( array( 'onboarding_start_status' => $status ) );
	}

	/** The `console_url` a 409 names (default: a console on the mock's origin). */
	public function set_onboarding_console_url( string $url ): void {
		$this->write_state( array( 'onboarding_console_url' => $url ) );
	}

	/** Play an engine without the frame mode: no `display` in the answer. */
	public function set_onboarding_frame( bool $frame ): void {
		$this->write_state( array( 'onboarding_frame' => $frame ) );
	}

	/**
	 * Every §21 start the engine received, each `{body, authorization}`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function onboarding_start_requests(): array {
		return (array) ( $this->state()['onboarding_start_requests'] ?? array() );
	}

	public function reset_request_count(): void {
		$this->write_state(
			array(
				'request_count' => 0,
				'request_paths' => array(),
			)
		);
	}

	/**
	 * The answers the next §9 deletes and §10 opt-outs get, one status each
	 * in order: 429 (with $retry_after_seconds in the body), 401 or a 5xx
	 * (CON-431). After the list, they answer as usual.
	 *
	 * @param array<int, int> $statuses
	 */
	public function set_privacy_answers( array $statuses, int $retry_after_seconds = 5 ): void {
		$this->write_state(
			array(
				'privacy_answers'     => array_values( $statuses ),
				'privacy_retry_after' => $retry_after_seconds,
			)
		);
	}

	/** How many §9 deletes and §10 opt-outs reached the engine (CON-431). */
	public function privacy_request_count(): int {
		return (int) ( $this->state()['privacy_request_count'] ?? 0 );
	}

	/**
	 * The requests that reached the engine, in order, as `METHOD /path` —
	 * no bodies (CON-268: §4 before §7).
	 *
	 * @return array<int, string>
	 */
	public function request_paths(): array {
		return array_values( array_map( 'strval', (array) ( $this->state()['request_paths'] ?? array() ) ) );
	}

	/**
	 * Play the live §7 rule (v1.23.0): a merge finds only a customer that §4
	 * has sent; any other email answers `404 customer_not_found`.
	 */
	public function set_merge_requires_customer( bool $requires ): void {
		$this->write_state( array( 'merge_requires_customer' => $requires ) );
	}

	/** How many `404 customer_not_found` merges an email got. */
	public function merge_404_count( string $email ): int {
		return (int) ( $this->state()['merge_404_count'][ $email ] ?? 0 );
	}

	/** §6c (CON-360): the guest addresses the engine has as subscribed customers. */
	public function set_stock_alert_subscribed( array $emails ): void {
		$this->write_state( array( 'stock_alert_subscribed' => array_values( $emails ) ) );
	}

	/** §6c: skip every request with this reason (`not_offered`, `limit`); null = none. */
	public function set_stock_alert_skip_reason( ?string $reason ): void {
		$this->write_state( array( 'stock_alert_skip_reason' => $reason ) );
	}

	/** §6c answers 404, as while the engine has the endpoint switched off. */
	public function set_stock_alerts_off( bool $off ): void {
		$this->write_state( array( 'stock_alerts_off' => $off ) );
	}

	/**
	 * Every §6c item that reached the engine, in order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function stock_alert_items(): array {
		return array_values( (array) ( $this->state()['stock_alert_items'] ?? array() ) );
	}

	/**
	 * Merge keys into the router's shared state file.
	 *
	 * @param array<string, mixed> $patch
	 */
	private function write_state( array $patch ): void {
		file_put_contents( self::state_file(), (string) json_encode( array_merge( $this->state(), $patch ) ) );
	}

	/** The shared state file the router and this class both read and write. */
	private static function state_file(): string {
		return sys_get_temp_dir() . '/smaily-rec-mock-state.json';
	}

	/**
	 * Build a setup URL the same shape the engine renders. Tests pass
	 * this string straight to the REST setup-exchange endpoint.
	 */
	public function setup_url( string $token = 'tok_test_abc' ): string {
		return $this->base_url . '/setup/' . $token;
	}

	private function terminate(): void {
		if ( is_resource( $this->process ) ) {
			$status = proc_get_status( $this->process );
			if ( isset( $status['pid'] ) && $status['pid'] > 0 ) {
				// SIGTERM the constant comes from pcntl, which the wp-env CLI
				// PHP doesn't load — fall back to the numeric signal.
				posix_kill( (int) $status['pid'], defined( 'SIGTERM' ) ? SIGTERM : 15 );
			}
			proc_close( $this->process );
			$this->process = null;
		}
	}

	private static function find_open_port(): int {
		$sock = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $errstr );
		if ( ! is_resource( $sock ) ) {
			throw new \RuntimeException( "Couldn't bind a local port for the mock engine: $errstr" );
		}
		$name = stream_socket_get_name( $sock, false );
		fclose( $sock );
		if ( ! is_string( $name ) || ! preg_match( '/:(\d+)$/', $name, $m ) ) {
			throw new \RuntimeException( "Couldn't parse mock-server port from '$name'." );
		}
		return (int) $m[1];
	}
}
