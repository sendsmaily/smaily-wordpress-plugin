<?php
/**
 * A new Campaign Intelligence connection may point only at
 * https://intelligence.smaily.com (PRO-3623): the pasted setup link before
 * any request, and the engine's reply — base URL and every endpoint — before
 * it is stored. The unit suite never defines the test-host constant, so these
 * tests see the production rule.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\ExchangeResult;
use Smaily\Connect\Smaily\RecEngine\SetupExchange;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class SetupExchangeTest extends TestCase {

	use StubsConnectionPrefix;

	private const BASE = 'https://intelligence.smaily.com';

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		// A store that never held a connection: no previous prefix.
		Functions\when( 'get_option' )->justReturn( false );

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'get_site_url' )->justReturn( 'https://shop.example' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( '__' )->returnArg( 1 );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_the_unit_suite_runs_without_the_test_host_seam(): void {
		self::assertFalse( defined( SetupExchange::TEST_ENGINE_HOST_CONSTANT ) );
	}

	/**
	 * @dataProvider allowed_urls
	 */
	public function test_an_https_url_on_the_engine_host_is_allowed( string $url ): void {
		self::assertTrue( SetupExchange::is_allowed_engine_url( $url ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function allowed_urls(): array {
		return array(
			'the base'                    => array( 'https://intelligence.smaily.com' ),
			'an endpoint'                 => array( 'https://intelligence.smaily.com/api/v1/ingest/catalog' ),
			'an {email} endpoint'         => array( 'https://intelligence.smaily.com/api/v1/customer/{email}/export' ),
			'a {key} endpoint'            => array( 'https://intelligence.smaily.com/api/v1/automations/{key}/setup-link' ),
			'an {email_key} endpoint'     => array( 'https://intelligence.smaily.com/api/v1/emails/{email_key}/design-link' ),
			'host in another letter case' => array( 'HTTPS://Intelligence.Smaily.com/api/v1/ingest/orders' ),
		);
	}

	/**
	 * @dataProvider refused_urls
	 */
	public function test_any_other_url_is_refused( string $url ): void {
		self::assertFalse( SetupExchange::is_allowed_engine_url( $url ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function refused_urls(): array {
		return array(
			'empty'                         => array( '' ),
			'plain http'                    => array( 'http://intelligence.smaily.com' ),
			'another scheme'                => array( 'ftp://intelligence.smaily.com' ),
			'no scheme'                     => array( '//intelligence.smaily.com/api' ),
			'a relative path'               => array( '/api/v1/ingest/catalog' ),
			'another host'                  => array( 'https://evil.example' ),
			'a lookalike suffix'            => array( 'https://intelligence.smaily.com.evil.com' ),
			'a lookalike prefix'            => array( 'https://evilintelligence.smaily.com' ),
			'a subdomain of the host'       => array( 'https://x.intelligence.smaily.com' ),
			'a trailing dot'                => array( 'https://intelligence.smaily.com./api' ),
			'user info before another host' => array( 'https://intelligence.smaily.com@evil.com/setup/tok' ),
			'user info on the host'         => array( 'https://user:pass@intelligence.smaily.com/api' ),
			'a backslash parser trick'      => array( 'https://intelligence.smaily.com\\@evil.com/api' ),
			'the host in the fragment'      => array( 'https://evil.com#@intelligence.smaily.com/api' ),
			'the host in the query'         => array( 'https://evil.com/?h=intelligence.smaily.com' ),
			'an explicit port'              => array( 'https://intelligence.smaily.com:8443/api' ),
			'leading whitespace'            => array( ' https://intelligence.smaily.com/api' ),
			'a trailing newline'            => array( "https://intelligence.smaily.com/api\n" ),
			'the integration mock host'     => array( 'http://127.0.0.1:9876' ),
		);
	}

	public function test_a_setup_link_with_user_info_resolves_to_a_refused_base(): void {
		$parsed = SetupExchange::parse_setup_url( 'https://intelligence.smaily.com@evil.com/setup/tok_abc' );

		self::assertSame( 'tok_abc', $parsed['token'] );
		self::assertFalse( SetupExchange::is_allowed_engine_url( $parsed['base'] ) );
	}

	public function test_a_setup_link_on_the_engine_host_resolves_to_an_allowed_base(): void {
		$parsed = SetupExchange::parse_setup_url( 'https://intelligence.smaily.com/setup/tok_abc' );

		self::assertSame( 'tok_abc', $parsed['token'] );
		self::assertTrue( SetupExchange::is_allowed_engine_url( $parsed['base'] ) );
	}

	public function test_a_base_on_another_host_is_refused_before_any_request(): void {
		Functions\expect( 'wp_remote_post' )->never();

		$result = ( new SetupExchange() )->exchange( 'tok_abc', 'https://intelligence.smaily.com.evil.com' );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
	}

	public function test_a_reply_on_the_engine_host_is_a_success(): void {
		$this->engine_replies( $this->reply() );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
		self::assertSame( self::BASE, $result->engine_base_url );
	}

	public function test_a_reply_with_a_base_on_another_host_is_refused(): void {
		$reply                    = $this->reply();
		$reply['engine_base_url'] = 'https://evil.example';
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
		self::assertSame( '', $result->api_key, 'A refused reply must not carry the API key to the caller.' );
	}

	public function test_a_reply_with_an_http_base_is_refused(): void {
		$reply                    = $this->reply();
		$reply['engine_base_url'] = 'http://intelligence.smaily.com';
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
	}

	public function test_a_reply_with_one_endpoint_on_another_host_is_refused(): void {
		$reply                               = $this->reply();
		$reply['endpoints']['ingest_orders'] = 'https://evil.example/api/v1/ingest/orders';
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
	}

	public function test_a_reply_with_a_missing_base_is_refused(): void {
		$reply = $this->reply();
		unset( $reply['engine_base_url'] );
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
	}

	/**
	 * Contract v1.21.0 §1: `store_config.customer_account_scope` is optional and
	 * absent = `global`. A WordPress site is one website with one account per
	 * email, which is `global`, so the exchange sends no `store_config`. v1.33.0
	 * (CON-323): it declares `capabilities: ["connection_prefix"]`, and a store
	 * that never held a connection sends no `connection`.
	 */
	public function test_the_exchange_sends_the_token_the_plugin_info_and_the_capability(): void {
		$sent = $this->sent_body();

		self::assertSame( array( 'setup_token', 'plugin_info', 'capabilities' ), array_keys( $sent ) );
		self::assertSame( 'tok_abc', $sent['setup_token'] );
		self::assertSame( array( 'connection_prefix' ), $sent['capabilities'] );
	}

	/**
	 * A reconnect keeps its prefix (§1 "Connection prefix"): the last
	 * connection's prefix — kept by Disconnect — is reported, '' included.
	 *
	 * @dataProvider previous_prefixes
	 */
	public function test_a_reconnect_reports_the_previous_prefix( string $previous ): void {
		$this->stub_connection_prefix( $previous );

		$sent = $this->sent_body();

		self::assertSame( array( 'previous_prefix' => $previous ), $sent['connection'] );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function previous_prefixes(): array {
		return array(
			'a prefixed connection'  => array( 'c2-' ),
			'an unprefixed one'      => array( '' ),
		);
	}

	/**
	 * @dataProvider prefix_answers
	 *
	 * @param array<string, mixed>|null $connection The reply's `config.connection`, null = absent.
	 */
	public function test_the_reply_prefix_is_taken_when_it_has_the_engine_shape( ?array $connection, string $expected ): void {
		$reply = $this->reply();
		if ( $connection !== null ) {
			$reply['config'] = array( 'connection' => $connection );
		}
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
		self::assertSame( $expected, $result->connection_prefix );
	}

	/**
	 * @return array<string, array{?array<string, mixed>, string}>
	 */
	public static function prefix_answers(): array {
		return array(
			'an engine before v1.33.0' => array( null, '' ),
			'no prefix'                => array( array( 'prefix' => '' ), '' ),
			'c2-'                      => array( array( 'prefix' => 'c2-' ), 'c2-' ),
			'c9999-'                   => array( array( 'prefix' => 'c9999-' ), 'c9999-' ),
		);
	}

	/**
	 * A prefix of the wrong shape is never stored: every key sent under it
	 * would be refused.
	 *
	 * @dataProvider malformed_prefixes
	 *
	 * @param mixed $prefix
	 */
	public function test_a_reply_with_a_malformed_prefix_is_refused( $prefix ): void {
		$reply           = $this->reply();
		$reply['config'] = array( 'connection' => array( 'prefix' => $prefix ) );
		$this->engine_replies( $reply );

		$result = ( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_PREFIX_INVALID, $result->kind );
		self::assertSame( '', $result->api_key, 'A refused reply must not carry the API key to the caller.' );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function malformed_prefixes(): array {
		return array(
			'no dash'      => array( 'c2' ),
			'c0-'          => array( 'c0-' ),
			'five digits'  => array( 'c10000-' ),
			'upper case'   => array( 'C2-' ),
			'a key'        => array( 'woo-' ),
			'a number'     => array( 2 ),
			'null'         => array( null ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function sent_body(): array {
		$sent = null;
		Functions\expect( 'wp_remote_post' )
			->once()
			->andReturnUsing(
				static function ( string $url, array $args ) use ( &$sent ): array {
					$sent = json_decode( (string) $args['body'], true );
					return array( 'reply' );
				}
			);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( (string) json_encode( $this->reply() ) );

		( new SetupExchange() )->exchange( 'tok_abc', self::BASE );

		self::assertIsArray( $sent );
		return $sent;
	}

	/**
	 * Contract v1.25.0 §1 `smaily_subdomain` (CON-289): a link to the engine
	 * store of a Smaily account the store does not hold is refused before
	 * the caller stores anything, and the refusal carries no API key.
	 */
	public function test_a_reply_for_another_smaily_account_is_refused(): void {
		$this->engine_replies( $this->reply( 'otherstore' ) );
		$this->engine_releases();

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_ACCOUNT_MISMATCH, $result->kind );
		self::assertSame( 'otherstore', $result->smaily_subdomain );
		self::assertSame( '', $result->api_key, 'A refused reply must not carry the API key to the caller.' );
	}

	/**
	 * Contract v1.37.3 §1 (CON-503): the exchange has already created the
	 * refused connection, so the plugin releases it with §16 — once, with
	 * that connection's own key, on the reply's engine, no redirect.
	 */
	public function test_a_reply_for_another_smaily_account_releases_the_new_connection(): void {
		$this->engine_replies( $this->reply( 'otherstore' ) );
		$sent = $this->engine_releases();

		( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertCount( 1, $sent );
		self::assertSame( self::BASE . '/api/v1/store/uninstall', $sent[0]['url'] );
		self::assertSame( 'POST', $sent[0]['args']['method'] );
		self::assertSame( 'Bearer sk_test_1', $sent[0]['args']['headers']['Authorization'] );
		self::assertArrayNotHasKey( 'body', $sent[0]['args'] );
		self::assertSame( 0, $sent[0]['args']['redirection'] );
		self::assertSame( 3, $sent[0]['args']['timeout'] );
	}

	/**
	 * The released connection is not the store's: its answer never reaches
	 * the connection health of the installation report (CON-503), like the
	 * key-less §21 calls.
	 */
	public function test_releasing_a_refused_connection_announces_no_result(): void {
		$this->engine_replies( $this->reply( 'otherstore' ) );
		$this->engine_releases();
		Monkey\Actions\expectDone( Client::RESULT_HOOK )->never();

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_ACCOUNT_MISMATCH, $result->kind );
	}

	public function test_a_reply_for_another_smaily_account_is_refused_when_the_release_throws(): void {
		$this->engine_replies( $this->reply( 'otherstore' ) );
		Functions\expect( 'wp_remote_request' )->once()->andThrow( new \RuntimeException( 'transport broke' ) );

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_ACCOUNT_MISMATCH, $result->kind );
		self::assertSame( 'otherstore', $result->smaily_subdomain );
	}

	/**
	 * A reply on another host is refused before the account is compared, so
	 * the release never calls a host the rule does not allow (PRO-3623).
	 */
	public function test_a_reply_on_another_host_for_another_account_calls_nothing_more(): void {
		$reply                    = $this->reply( 'otherstore' );
		$reply['engine_base_url'] = 'https://evil.example';
		$this->engine_replies( $reply );
		Functions\expect( 'wp_remote_request' )->never();

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_HOST_NOT_ALLOWED, $result->kind );
	}

	public function test_a_reply_for_the_stores_own_account_connects_whatever_its_case(): void {
		$this->engine_replies( $this->reply( ' MyStore ' ) );

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
		self::assertSame( 'mystore', $result->smaily_subdomain );
		self::assertSame( 'sk_test_1', $result->api_key );
	}

	public function test_a_reply_for_a_mode_a_language_account_of_the_store_connects(): void {
		$this->engine_replies( $this->reply( 'mystore-en' ) );

		$result = ( new SetupExchange( $this->store_accounts( array( 'mystore', 'mystore-en' ) ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
	}

	/**
	 * An engine before v1.25.0 sends no field, and an engine store without a
	 * Smaily account sends null: there is nothing to compare, so the link
	 * connects as it did before, and the store's accounts are not read.
	 *
	 * @dataProvider replies_that_name_no_account
	 */
	public function test_a_reply_that_names_no_account_connects( ?string $smaily_subdomain, bool $field_present ): void {
		$reply = $this->reply();
		if ( $field_present ) {
			$reply['smaily_subdomain'] = $smaily_subdomain;
		}
		$this->engine_replies( $reply );

		$credentials = $this->createMock( Credentials::class );
		$credentials->expects( self::never() )->method( 'subdomains' );

		$result = ( new SetupExchange( $credentials ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
		self::assertSame( '', $result->smaily_subdomain );
	}

	/**
	 * @return array<string, array{?string, bool}>
	 */
	public static function replies_that_name_no_account(): array {
		return array(
			'no field (engine before v1.25.0)' => array( null, false ),
			'null (no Smaily account yet)'     => array( null, true ),
			'an empty string'                  => array( '', true ),
		);
	}

	public function test_a_store_without_a_smaily_account_connects_to_any_account(): void {
		$this->engine_replies( $this->reply( 'otherstore' ) );

		$result = ( new SetupExchange( $this->store_accounts( array() ) ) )->exchange( 'tok_abc', self::BASE );

		self::assertSame( ExchangeResult::KIND_SUCCESS, $result->kind );
	}

	/**
	 * @param array<int, string> $subdomains
	 */
	private function store_accounts( array $subdomains ): Credentials {
		$credentials = $this->createMock( Credentials::class );
		$credentials->method( 'subdomains' )->willReturn( $subdomains );
		return $credentials;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function reply( ?string $smaily_subdomain = null ): array {
		$reply = array(
			'tenant_id'       => 'ten_1',
			'tenant_name'     => 'Test tenant',
			'api_key'         => 'sk_test_1',
			'engine_base_url' => self::BASE,
			'engine_version'  => '1.0.0',
			'endpoints'       => array(
				'ingest_catalog'  => self::BASE . '/api/v1/ingest/catalog',
				'ingest_orders'   => self::BASE . '/api/v1/ingest/orders',
				'customer_export' => self::BASE . '/api/v1/customer/{email}/export',
			),
		);
		if ( $smaily_subdomain !== null ) {
			$reply['smaily_subdomain'] = $smaily_subdomain;
		}
		return $reply;
	}

	/**
	 * The engine answers the §16 release 200; returns what was sent.
	 *
	 * @return \ArrayObject<int, array{url: string, args: array<string, mixed>}>
	 */
	private function engine_releases(): \ArrayObject {
		$sent = new \ArrayObject();
		Functions\expect( 'wp_remote_request' )
			->once()
			->andReturnUsing(
				static function ( string $url, array $args ) use ( $sent ): array {
					$sent[] = array(
						'url'  => $url,
						'args' => $args,
					);
					return array( 'release' );
				}
			);
		Functions\when( 'wp_remote_retrieve_header' )->justReturn( '' );
		return $sent;
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function engine_replies( array $body ): void {
		Functions\expect( 'wp_remote_post' )
			->once()
			->with( self::BASE . '/api/setup/exchange', \Mockery::type( 'array' ) )
			->andReturn( array( 'reply' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( (string) json_encode( $body ) );
	}
}
