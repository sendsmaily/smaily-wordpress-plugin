<?php
/**
 * Integration: POST /rec-engine/setup-exchange round-trip.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Report\ConnectionHealth;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;

/**
 * What Faas-2 / 3.0 lessons this catches:
 *
 *   - save/read key-mismatch (Bug 2.H.19#1 + #2 class). The mock
 *     engine's success response carries a tenant_name; this test
 *     POSTs through /rec-engine/setup-exchange, then reads back via
 *     RecEngineSettings + EnvDetector::saved_settings(). If a future
 *     change diverges the option key the writer uses from the one
 *     the reader looks at, the symmetry-assertion fails loudly.
 *
 *   - api_key must be stored ENCRYPTED. The mock-engine returns a
 *     plaintext "sk_..." style token; assertion below pins that the
 *     raw wp_options row is the Cypher cipher-string, not the plain
 *     value. (Bug 2.H.19#3-class: writer encrypts, reader must
 *     decrypt — round-trip integrity).
 *
 *   - One-time-use token semantics per RECENGINE_API_CONTRACT.md
 *     §7.1. Two consecutive exchanges with the same token: first
 *     succeeds, second returns 400 + error=token_expired_or_used.
 *     This was easy to get wrong if the endpoint didn't propagate
 *     the engine's 410 cleanly — the mock makes it deterministic.
 */
final class RecEngineSetupExchangeTest extends TestCase {

	private static ?RecEngineMockServer $engine = null;

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		RecEngineMockServer::reset();
		RestRequestHelper::login_as_admin();
	}

	public function test_successful_exchange_stores_encrypted_api_key_and_tenant_metadata(): void {
		$setup_url = self::$engine->setup_url( 'tok_success' );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);

		self::assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		self::assertTrue( $data['connected'] );
		self::assertSame( 'Mock Tenant', $data['tenantName'] );
		self::assertNotSame( '', $data['tenantId'] );
		self::assertSame( '1.0.0', $data['engineVersion'] );
		self::assertNotSame( '', $data['issuedAt'] );

		// The endpoint deliberately does NOT echo the api_key into the
		// response body. Even reading the option via wp_options must
		// give us a cipher-string, not the plain sk_* value the engine
		// returned.
		$raw_api_key = get_option( RecEngineSettings::OPTION_API_KEY );
		self::assertIsString( $raw_api_key );
		self::assertNotSame( '', $raw_api_key );
		self::assertStringStartsNotWith(
			'sk_',
			$raw_api_key,
			'api_key stored in wp_options must be encrypted (cipher string), not the plain sk_* token from the engine.'
		);

		// And the value-object decryption path must round-trip back
		// to the original sk_* string the engine returned.
		$settings  = new RecEngineSettings();
		$decrypted = $settings->api_key();
		self::assertStringStartsWith( 'sk_mock_', $decrypted, 'Decryption path did not recover the original api_key.' );

		// connected flag is the gate the boot payload reads.
		self::assertTrue( $settings->is_connected() );

		// Read/write symmetry — the boot payload exposes everything the
		// React layer needs and NOTHING that would leak the key.
		$detector = new \Smaily\Connect\Wizard\EnvDetector();
		$saved    = $detector->saved_settings();
		self::assertArrayHasKey( 'recEngine', $saved );
		self::assertTrue( $saved['recEngine']['connected'] );
		self::assertSame( 'Mock Tenant', $saved['recEngine']['tenantName'] );
		self::assertArrayNotHasKey(
			'apiKey',
			$saved['recEngine'],
			'Boot payload must NOT expose the api_key under any name.'
		);
	}

	public function test_second_use_of_same_token_returns_token_expired(): void {
		$setup_url = self::$engine->setup_url( 'tok_used_twice' );

		// First call — success.
		$first = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);
		self::assertSame( 200, $first->get_status() );
		$stored_api_key_after_first = get_option( RecEngineSettings::OPTION_API_KEY );
		self::assertIsString( $stored_api_key_after_first );
		self::assertNotSame( '', $stored_api_key_after_first );

		// Second call with the same token — engine returns 410, our
		// endpoint translates it to a 400 with the token_expired_or_used
		// code so the React layer can show a tailored "already used"
		// banner.
		$second = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);
		self::assertSame( 400, $second->get_status() );
		$body = $second->get_data();
		self::assertFalse( $body['connected'] );
		self::assertSame( 'token_expired_or_used', $body['error'] );

		// Crucially: the second (failed) call must NOT have wiped the
		// already-stored credential. Persisting state across a failure
		// keeps the merchant working — only an explicit Disconnect
		// clears the api_key.
		$stored_api_key_after_second = get_option( RecEngineSettings::OPTION_API_KEY );
		self::assertSame(
			$stored_api_key_after_first,
			$stored_api_key_after_second,
			'A failed second exchange must not corrupt the stored api_key.'
		);
	}

	public function test_unknown_token_returns_token_not_found(): void {
		$setup_url = self::$engine->setup_url( 'notfound_xyz' );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);
		self::assertSame( 400, $response->get_status() );
		$body = $response->get_data();
		self::assertFalse( $body['connected'] );
		self::assertSame( 'token_not_found', $body['error'] );
		self::assertFalse(
			(bool) get_option( RecEngineSettings::OPTION_CONNECTED, false ),
			'A not-found token must NOT flip the connected flag on.'
		);
	}

	public function test_garbled_setup_url_is_rejected_before_calling_engine(): void {
		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => 'not a url at all' )
		);
		self::assertSame( 400, $response->get_status() );
		$body = $response->get_data();
		self::assertSame( 'invalid_setup_url', $body['error'] );
	}

	public function test_a_setup_link_on_another_host_is_refused_before_any_request(): void {
		// Same mock server, reached under a host name the plugin does not
		// accept: if the refusal ever slipped, the request WOULD land on the
		// mock and bump its counter. PRO-3623.
		$setup_url = str_replace( '://127.0.0.1:', '://localhost:', self::$engine->setup_url( 'tok_success' ) );
		self::$engine->reset_request_count();

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);

		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'invalid_setup_url', $response->get_data()['error'] );
		self::assertSame( 0, self::$engine->request_count(), 'The setup token must not be sent to a host other than the engine.' );
		self::assertFalse( ( new RecEngineSettings() )->is_connected() );
	}

	public function test_a_connection_stored_earlier_on_another_host_survives_a_refused_link(): void {
		// The fixture connection lives on https://re-fixture.test — a host a
		// NEW exchange would refuse. The rule applies at exchange time only.
		EnvSeed::connect();

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => 'https://intelligence.smaily.com.evil.com/setup/tok_abc' )
		);

		self::assertSame( 400, $response->get_status() );
		$settings = new RecEngineSettings();
		self::assertTrue( $settings->is_connected() );
		self::assertSame( EnvSeed::FIXTURE_BASE_URL, $settings->base_url() );
		self::assertSame( EnvSeed::FIXTURE_API_KEY, $settings->api_key() );
	}

	/**
	 * Contract v1.25.0 §1 `smaily_subdomain` (CON-289): a link to the engine
	 * store of another Smaily account is refused, and nothing is stored —
	 * no key, no connection, no import sequence.
	 */
	public function test_a_setup_link_for_another_smaily_account_is_refused_and_nothing_is_stored(): void {
		$this->seed_store_account( 'mystore' );
		self::$engine->set_setup_smaily_subdomain( 'otherstore' );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => self::$engine->setup_url( 'tok_other_account' ) )
		);

		self::assertSame( 400, $response->get_status() );
		$body = $response->get_data();
		self::assertFalse( $body['connected'] );
		self::assertSame( 'smaily_account_mismatch', $body['error'] );
		self::assertStringContainsString( 'otherstore', $body['message'] );

		self::assertFalse( ( new RecEngineSettings() )->is_connected() );
		self::assertFalse( get_option( RecEngineSettings::OPTION_API_KEY, false ) );
		self::assertFalse( get_option( ImportsOnConnect::OPTION, false ), 'A refused link must not start the imports.' );
	}

	/**
	 * Contract v1.37.3 §1 (CON-503): the exchange has already created the
	 * refused connection, so the plugin releases it once with §16 and that
	 * connection's own key — which it never stores.
	 */
	public function test_a_refused_link_for_another_smaily_account_releases_the_new_connection(): void {
		$this->seed_store_account( 'mystore' );
		self::$engine->set_setup_smaily_subdomain( 'otherstore' );

		RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => self::$engine->setup_url( 'tok_release_other' ) )
		);

		$issued_key = (string) self::$engine->state()['api_key'];
		self::assertSame(
			array(
				array(
					'key'  => $issued_key,
					'body' => '',
				),
			),
			self::$engine->store_uninstall_requests(),
			'One §16 call with the refused connection\'s own key.'
		);
		$this->assert_key_not_in_options( $issued_key );
	}

	/**
	 * The merchant sees the same refusal when the §16 call fails (CON-503):
	 * one attempt, nothing stored.
	 */
	public function test_a_refused_link_is_refused_the_same_when_releasing_the_connection_fails(): void {
		$this->seed_store_account( 'mystore' );
		self::$engine->set_setup_smaily_subdomain( 'otherstore' );
		self::$engine->set_store_uninstall_fails( true );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => self::$engine->setup_url( 'tok_release_fails' ) )
		);

		self::assertSame( 400, $response->get_status() );
		$body = $response->get_data();
		self::assertFalse( $body['connected'] );
		self::assertSame( 'smaily_account_mismatch', $body['error'] );
		self::assertStringContainsString( 'otherstore', $body['message'] );

		self::assertCount( 1, self::$engine->store_uninstall_requests(), 'One attempt: no retry holds the merchant\'s click.' );
		self::assertFalse( ( new RecEngineSettings() )->is_connected() );
		self::assertFalse( get_option( RecEngineSettings::OPTION_API_KEY, false ) );
		$this->assert_key_not_in_options( (string) self::$engine->state()['api_key'] );
	}

	/**
	 * The released connection is not the store's (CON-503): a failing §16
	 * call leaves a connected store's engine connection health as it was.
	 */
	public function test_a_failing_release_leaves_the_stored_connection_health_unchanged(): void {
		EnvSeed::connect();
		$this->seed_store_account( 'mystore' );
		$health = array(
			'engine' => array(
				'error_code'   => '',
				'last_sync_at' => 1700000000,
			),
		);
		update_option( ConnectionHealth::OPTION, $health, false );
		self::$engine->set_setup_smaily_subdomain( 'otherstore' );
		self::$engine->set_store_uninstall_fails( true );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => self::$engine->setup_url( 'tok_release_health' ) )
		);

		self::assertSame( 400, $response->get_status() );
		self::assertCount( 1, self::$engine->store_uninstall_requests() );
		self::assertSame( $health, get_option( ConnectionHealth::OPTION ) );
		self::assertSame( EnvSeed::FIXTURE_API_KEY, ( new RecEngineSettings() )->api_key() );
	}

	public function test_a_setup_link_for_the_stores_own_smaily_account_connects(): void {
		$this->seed_store_account( 'MyStore' );
		self::$engine->set_setup_smaily_subdomain( 'mystore' );

		$response = RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => self::$engine->setup_url( 'tok_own_account' ) )
		);

		self::assertSame( 200, $response->get_status() );
		self::assertTrue( $response->get_data()['connected'] );
		self::assertTrue( ( new RecEngineSettings() )->is_connected() );
		self::assertSame( array(), self::$engine->store_uninstall_requests(), 'A connection the store keeps is not released.' );
	}

	private function assert_key_not_in_options( string $key ): void {
		self::assertNotSame( '', $key );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$matches = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s",
				'%' . $wpdb->esc_like( $key ) . '%'
			)
		);
		self::assertSame( '0', (string) $matches, 'The refused connection\'s key leaked into wp_options.' );
	}

	private function seed_store_account( string $subdomain ): void {
		update_option(
			Credentials::LEGACY_OPTION_KEY,
			array(
				'subdomain' => $subdomain,
				'username'  => 'tester',
				'password'  => \Smaily_Connect\Includes\Cypher::encrypt( 'test-password' ),
			)
		);
	}

	public function test_setup_token_does_not_persist_in_wp_options_after_exchange(): void {
		$setup_url = self::$engine->setup_url( 'tok_secret_payload' );

		RestRequestHelper::post(
			'/rec-engine/setup-exchange',
			array( 'setup_url' => $setup_url )
		);

		// Scan wp_options globally — the token must not appear in any
		// row, encrypted or otherwise. RECENGINE_API_CONTRACT.md §7.1:
		// "Plugin peab API-key turvaliselt salvestama esimesest
		// exchange'st" — token is used and discarded.
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$matches = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s",
				'%' . $wpdb->esc_like( 'tok_secret_payload' ) . '%'
			)
		);
		self::assertSame( '0', (string) $matches, 'Setup token leaked into wp_options after exchange.' );
	}
}
