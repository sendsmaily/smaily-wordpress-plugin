<?php
/**
 * Tests for the Smaily HTTP client — exercises request building, basic-auth
 * header, error mapping. wp_remote_* is mocked through Brain\Monkey so no
 * real HTTP traffic is generated.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\ApiException;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\RefusalReason;

final class ClientTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( 'get_bloginfo' )->alias(
			static fn ( string $what ): string => $what === 'version' ? '6.2.0' : 'https://example.test'
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		// Every non-2xx reads Retry-After (PRO-1685); absent unless a test says otherwise.
		Functions\when( 'wp_remote_retrieve_header' )->justReturn( '' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_check_connection_is_ok_on_2xx_workflows_response(): void {
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( '[]' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '[]' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		self::assertSame( RefusalReason::OK, $client->check_connection() );
	}

	public function test_every_answer_is_announced_for_the_installation_report(): void {
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":101}' );

		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"code":101}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Actions\expectDone( Client::RESULT_HOOK )->once()->with( 'demo', '', 'POST', 'contact' );
		( new Client( 'demo', 'user', 'pass' ) )->upsert_subscribers( array( array( 'email' => 'jane@example.com' ) ) );

		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( '{}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 401 );
		Actions\expectDone( Client::RESULT_HOOK )->once()->with( 'demo', RefusalReason::CREDENTIALS_REJECTED, 'GET', 'autoresponder' );
		( new Client( 'demo', 'user', 'pass' ) )->check_connection();
		$this->addToAssertionCount( 2 ); // The two expectations, checked at tearDown.
	}

	/**
	 * Pre-3.22.0 audit L2: Smaily refuses many writes with HTTP 200 and a
	 * body code other than 101. The installation report must hear a failure
	 * code (read as RetryPolicy reads it, PRO-3862), never Smaily's message,
	 * while the caller still gets the body back to decide on, as before.
	 *
	 * @dataProvider refusing_write_bodies
	 */
	public function test_a_write_refused_in_a_200_body_is_announced_as_a_failure( string $body, string $expected ): void {
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );

		$announced = null;
		Actions\expectDone( Client::RESULT_HOOK )->once()->whenHappen(
			static function ( ...$args ) use ( &$announced ): void {
				$announced = $args;
			}
		);

		$reply = ( new Client( 'demo', 'user', 'pass' ) )->upsert_subscribers( array( array( 'email' => 'jane.doe@example.com' ) ) );

		self::assertSame( array( 'demo', $expected, 'POST', 'contact' ), $announced );
		self::assertNotSame( '', $expected );
		self::assertArrayHasKey( 'code', $reply, 'What the caller sees is unchanged.' );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function refusing_write_bodies(): array {
		return array(
			'invalid data'             => array( '{"code":203,"message":"Invalid data for jane.doe@example.com"}', 'permanent_envelope_203' ),
			'a code a retry can pass'  => array( '{"code":225,"message":"Database insert failed"}', RefusalReason::UNREACHABLE ),
			'paid package in the body' => array( '{"code":227,"message":"A paid package is required."}', RefusalReason::PLAN_BLOCKED ),
		);
	}

	/**
	 * A GET's body code is an answer, not a refused write: 206 is Smaily's
	 * "no such contact", which the cart reminder's consent read meets daily.
	 */
	public function test_a_read_answered_with_a_body_code_is_announced_as_a_success(): void {
		$body = '{"code":206,"message":"Could not find requested email address"}';
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Actions\expectDone( Client::RESULT_HOOK )->once()->with( 'demo', '', 'GET', 'contact' );

		self::assertFalse( ( new Client( 'demo', 'user', 'pass' ) )->has_contact( 'jane.doe@example.com' ) );
	}

	public function test_check_connection_names_rejected_credentials_on_4xx(): void {
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( '{"error":"unauthorized"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 401 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"error":"unauthorized"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		self::assertSame( RefusalReason::CREDENTIALS_REJECTED, $client->check_connection() );
	}

	public function test_check_connection_names_the_package_on_a_freemium_account(): void {
		// The exact live answer from a real freemium account (PRO-1686 probe,
		// 2026-08-04): every endpoint the plugin uses replies 403 {"code":227}.
		$body = '{"code":227,"message":"A paid package is required."}';
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 403 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		self::assertSame( RefusalReason::PLAN_BLOCKED, $client->check_connection() );
	}

	public function test_a_refusal_carries_smailys_own_response_code(): void {
		$body = '{"code":227,"message":"A paid package is required."}';
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 403 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Functions\when( 'is_wp_error' )->justReturn( false );

		try {
			( new Client( 'demo', 'user', 'pass' ) )->upsert_subscribers( array( array( 'email' => 'a@b.c' ) ) );
			self::fail( 'A 403 must throw.' );
		} catch ( ApiException $e ) {
			self::assertSame( 403, $e->getCode() );
			self::assertSame( 227, $e->smaily_code() );
			// The Event Log reason should say why, not only that.
			self::assertStringContainsString( 'Smaily code 227', $e->getMessage() );
		}
	}

	public function test_check_connection_reports_unreachable_on_transport_error(): void {
		$err = new \stdClass();
		Functions\when( 'wp_remote_get' )->justReturn( $err );
		Functions\when( 'is_wp_error' )->justReturn( true );

		Functions\when( 'wp_remote_get' )->justReturn( new \WP_Error( 'http_request_failed', 'cURL exploded' ) );

		$client = new Client( 'demo', 'user', 'pass' );

		self::assertSame( RefusalReason::UNREACHABLE, $client->check_connection() );
	}

	/**
	 * CON-301: a transport failure keeps the WP_Error's code only — its text
	 * stays out of the exception and the Event Log's recorded exchange.
	 */
	public function test_a_transport_error_keeps_its_code_and_drops_its_text(): void {
		Functions\when( 'is_wp_error' )->justReturn( true );
		Functions\when( 'wp_remote_post' )->justReturn( new \WP_Error( 'http_request_failed', 'Failed for jane.doe@example.com' ) );

		$client = new Client( 'demo', 'user', 'pass' );

		try {
			$client->trigger_automation( 42, array( array( 'email' => 'jane.doe@example.com' ) ) );
			self::fail( 'A transport error throws.' );
		} catch ( ApiException $e ) {
			self::assertSame( 'Smaily HTTP transport error: http_request_failed', $e->getMessage() );
		}

		self::assertSame( array( 'error' => 'http_request_failed' ), $client->last_exchange()['response'] );
	}

	/**
	 * CON-301: the recorded reply keeps Smaily's code, never its message,
	 * which can name the contact.
	 */
	public function test_last_exchange_drops_smailys_message(): void {
		$body = '{"code":204,"message":"Invalid email jane.doe@example.com"}';
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );
		$client->trigger_automation( 42, array( array( 'email' => 'jane.doe@example.com' ) ) );

		self::assertSame( array( 'code' => 204 ), $client->last_exchange()['response']['body'] );
	}

	public function test_trigger_automation_throws_api_exception_on_5xx(): void {
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"err":"boom"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 503 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"err":"boom"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		$this->expectException( ApiException::class );
		$this->expectExceptionCode( 503 );

		$client->trigger_automation( 42, array( array( 'email' => 'a@b.c' ) ) );
	}

	public function test_a_rate_limited_response_carries_smailys_retry_after(): void {
		// PRO-1685: "429 honour Retry-After" needs the wait to reach the
		// caller — RetryPolicy parks the row for exactly this many seconds.
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"err":"slow down"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 429 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"err":"slow down"}' );
		Functions\when( 'wp_remote_retrieve_header' )->justReturn( '120' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		try {
			$client->upsert_subscribers( array( array( 'email' => 'a@b.c' ) ) );
			self::fail( 'A 429 must throw.' );
		} catch ( ApiException $e ) {
			self::assertSame( 429, $e->getCode() );
			self::assertSame( 120, $e->retry_after() );
		}
	}

	public function test_a_failure_without_a_retry_after_leaves_the_wait_to_the_caller(): void {
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"err":"boom"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 503 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"err":"boom"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		try {
			( new Client( 'demo', 'user', 'pass' ) )->upsert_subscribers( array( array( 'email' => 'a@b.c' ) ) );
			self::fail( 'A 503 must throw.' );
		} catch ( ApiException $e ) {
			self::assertNull( $e->retry_after() );
		}
	}

	public function test_last_exchange_captures_request_and_response_without_auth(): void {
		// F3-44: request() records the exchange (method/endpoint/body + reply) so
		// the Smaily Flusher can store it in the Event Log — NEVER the auth header.
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"code":101}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":101}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );
		self::assertNull( $client->last_exchange(), 'No exchange before the first request.' );

		$client->trigger_automation( 42, array( array( 'email' => 'a@b.c' ) ) );

		$exchange = $client->last_exchange();
		self::assertIsArray( $exchange );
		self::assertSame( 'POST', $exchange['request']['method'] );
		self::assertSame( 'autoresponder', $exchange['request']['endpoint'] );
		self::assertSame( 42, $exchange['request']['body']['autoresponder'] );
		self::assertSame( 200, $exchange['response']['http'] );
		self::assertSame( array( 'code' => 101 ), $exchange['response']['body'] );

		// The Basic-auth credentials must NEVER appear in the recorded exchange.
		$json = (string) json_encode( $exchange );
		self::assertStringNotContainsString( 'Authorization', $json );
		self::assertStringNotContainsString( base64_encode( 'user:pass' ), $json );
	}

	public function test_last_exchange_records_a_failed_response(): void {
		// On a non-2xx the response is still captured (before the throw), so the
		// Event Log shows what the engine actually replied (F3-44).
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"error":"bad"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 422 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"error":"bad"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'user', 'pass' );

		try {
			$client->trigger_automation( 42, array( array( 'email' => 'a@b.c' ) ) );
		} catch ( ApiException $e ) {
			unset( $e );
		}

		$exchange = $client->last_exchange();
		self::assertSame( 422, $exchange['response']['http'] );
	}

	public function test_request_includes_basic_auth_header(): void {
		$captured_args = null;
		Functions\when( 'wp_remote_get' )->alias(
			static function ( $url, $args ) use ( &$captured_args ) {
				$captured_args = $args;
				return array();
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '[]' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		( new Client( 'demo', 'alice', 's3cret' ) )->list_autoresponders();

		self::assertIsArray( $captured_args );
		self::assertSame(
			'Basic ' . base64_encode( 'alice:s3cret' ),
			$captured_args['headers']['Authorization']
		);
		self::assertStringStartsWith( 'smaily-connect/', $captured_args['user-agent'] );
	}

	public function test_list_autoresponders_hits_the_documented_smaily_endpoint(): void {
		// Sub-PR 2.H.14 — pin the URL so a future refactor can't quietly
		// flip back to the bogus /api/workflows.php that returned empty
		// rows and made the dropdown surface `#{id}` placeholders.
		$captured_url = null;
		Functions\when( 'wp_remote_get' )->alias(
			static function ( $url, $args ) use ( &$captured_url ) {
				$captured_url = $url;
				return array();
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '[]' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		( new Client( 'demo', 'alice', 's3cret' ) )->list_autoresponders();

		self::assertIsString( $captured_url );
		self::assertStringContainsString( '/api/autoresponder.php', $captured_url );
		self::assertStringContainsString( 'status=ACTIVE', $captured_url );
	}

	public function test_get_action_log_hits_history_endpoint_and_parses_rows(): void {
		$captured_url = null;
		Functions\when( 'wp_remote_get' )->alias(
			static function ( $url, $args ) use ( &$captured_url ) {
				$captured_url = $url;
				return array();
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn(
			'[{"seq_id":42,"email":"a@x.test","action":"optout"}]'
		);
		Functions\when( 'is_wp_error' )->justReturn( false );

		$rows = ( new Client( 'demo', 'alice', 's3cret' ) )->get_action_log( 0, array( 'optin', 'optout' ) );

		// CON-522: the action types go as ONE comma-separated value without
		// spaces, as Nocode sends them — never `actions[0]=…&actions[1]=…`.
		self::assertSame(
			'https://demo.sendsmaily.net/api/history.php?since_seq_id=0&limit=10000&actions=optin%2Coptout',
			$captured_url
		);
		self::assertCount( 1, $rows );
		self::assertSame( 'optout', $rows[0]['action'] );
	}

	public function test_an_empty_action_log_is_an_empty_list_and_a_healthy_read(): void {
		Functions\when( 'wp_remote_get' )->justReturn( array() );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '[]' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Actions\expectDone( Client::RESULT_HOOK )->once()->with( 'demo', '', 'GET', 'history' );

		self::assertSame( array(), ( new Client( 'demo', 'u', 'p' ) )->get_action_log( 0, array( 'optout' ) ) );
	}

	/**
	 * CON-522: Smaily answers an invalid action log read with HTTP 200 and a
	 * `{code}` body (203). That is a refused read, not an empty log: it is
	 * thrown with Smaily's code and the plugin's own words (never Smaily's
	 * message, CON-301), and the installation report hears the code.
	 */
	public function test_an_action_log_read_refused_in_a_200_body_throws_and_is_announced(): void {
		Functions\when( 'wp_remote_get' )->justReturn( array() );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":203,"message":"Invalid actions for jane@example.com"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Actions\expectDone( Client::RESULT_HOOK )->once()->with( 'demo', 'history_refused_203', 'GET', 'history' );

		try {
			( new Client( 'demo', 'u', 'p' ) )->get_action_log( 0, array( 'optout' ) );
			self::fail( 'A refused read must not come back as an empty log.' );
		} catch ( ApiException $e ) {
			self::assertSame( 203, $e->smaily_code() );
			self::assertSame( 200, $e->getCode() );
			self::assertStringNotContainsString( 'jane@example.com', $e->getMessage() );
			self::assertStringNotContainsString( 'Invalid', $e->getMessage() );
		}
	}

	public function test_list_contacts_hits_list_1_endpoint(): void {
		$captured_url = null;
		Functions\when( 'wp_remote_get' )->alias(
			static function ( $url, $args ) use ( &$captured_url ) {
				$captured_url = $url;
				return array();
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '[{"email":"a@x.test","is_unsubscribed":"1"}]' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$rows = ( new Client( 'demo', 'alice', 's3cret' ) )->list_contacts( 0 );

		self::assertIsString( $captured_url );
		self::assertStringContainsString( '/api/contact.php', $captured_url );
		self::assertStringContainsString( 'list=1', $captured_url );
		self::assertStringContainsString( 'fields=', $captured_url );
		self::assertCount( 1, $rows );
	}

	public function test_send_message_posts_a_json_body_to_message_send_endpoint(): void {
		// PRO-1504 Stage 2: message/send.php is the one endpoint that takes a
		// JSON body (Content-Type: application/json), not the form encoding
		// every other Client method uses.
		$captured_url  = null;
		$captured_args = null;
		Functions\when( 'wp_remote_post' )->alias(
			static function ( $url, $args ) use ( &$captured_url, &$captured_args ) {
				$captured_url  = $url;
				$captured_args = $args;
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '{"code":101}',
					'headers'  => array(),
				);
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":101}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$response = ( new Client( 'demo', 'alice', 's3cret' ) )->send_message( 4242, 'buyer@example.test', array( 'order_number' => '123' ) );

		self::assertIsString( $captured_url );
		self::assertStringContainsString( '/api/message/send.php', $captured_url );
		self::assertIsArray( $captured_args );
		self::assertSame( 'application/json', $captured_args['headers']['Content-Type'] );
		$body = json_decode( (string) $captured_args['body'], true );
		self::assertSame( 4242, $body['autoresponder_id'] );
		self::assertSame( array( 'buyer@example.test' ), $body['to'] );
		self::assertSame( '123', $body['context']['order_number'] );
		self::assertSame( 101, $response['code'] );
	}

	public function test_send_message_last_exchange_never_carries_the_auth_header(): void {
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"code":101}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":101}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'alice', 's3cret' );
		$client->send_message( 1, 'a@example.test', array() );

		$exchange = $client->last_exchange();
		self::assertSame( 'message/send', $exchange['request']['endpoint'] );
		self::assertStringNotContainsString( 'Authorization', (string) wp_json_encode( $exchange ) );
	}

	public function test_send_message_throws_api_exception_on_5xx(): void {
		Functions\when( 'wp_remote_post' )->justReturn( $this->successful_response( '{"err":"boom"}' ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 503 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"err":"boom"}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$this->expectException( ApiException::class );

		( new Client( 'demo', 'alice', 's3cret' ) )->send_message( 1, 'a@example.test', array() );
	}

	public function test_contact_consent_read_carries_the_preference_timestamp(): void {
		$body = '[{"email":"shopper@example.test","is_unsubscribed":"0","smaily_rec_profiling":"1","smaily_rec_profiling_ts":"2026-09-01T10:00:00Z"}]';
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$consent = ( new Client( 'demo', 'alice', 's3cret' ) )->get_contact_consent( 'shopper@example.test' );

		self::assertSame( '1', $consent['smaily_rec_profiling'] );
		self::assertSame( '2026-09-01T10:00:00Z', $consent['smaily_rec_profiling_ts'] );
	}

	public function test_contact_consent_read_without_a_timestamp_reports_none(): void {
		$body = '{"code":206,"message":"Could not find requested email address"}';
		Functions\when( 'wp_remote_get' )->justReturn( $this->successful_response( $body ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $body );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$consent = ( new Client( 'demo', 'alice', 's3cret' ) )->get_contact_consent( 'shopper@example.test' );

		self::assertFalse( $consent['found'] );
		self::assertNull( $consent['smaily_rec_profiling_ts'] );
	}

	/**
	 * CON-63: a contact read waits Smaily's usual 30 s unless its caller
	 * names a shorter wait — the storefront's reads do.
	 */
	public function test_a_contact_read_waits_as_long_as_its_caller_says(): void {
		$timeouts = array();
		Functions\when( 'wp_remote_get' )->alias(
			function ( $url, $args ) use ( &$timeouts ) {
				$timeouts[] = $args['timeout'];
				return $this->successful_response( '{"code":206}' );
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":206}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		$client = new Client( 'demo', 'alice', 's3cret' );
		$client->get_contact_consent( 'shopper@example.test' );
		$client->get_contact_consent( 'shopper@example.test', 3 );

		self::assertSame( array( 30, 3 ), $timeouts );
	}

	public function test_a_profiling_consent_write_sends_no_subscription_status(): void {
		// CON-196 rule 3: the profiling preference is another field — the
		// write leaves the contact's subscription as Smaily has it.
		$captured = null;
		Functions\when( 'wp_remote_post' )->alias(
			function ( $url, $args ) use ( &$captured ) {
				$captured = $args['body'];
				return $this->successful_response( '{"code":101}' );
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"code":101}' );
		Functions\when( 'is_wp_error' )->justReturn( false );

		( new Client( 'demo', 'alice', 's3cret' ) )->write_profiling_consent( 'shopper@example.test', false, '2026-10-23T10:00:00Z' );

		self::assertIsArray( $captured );
		self::assertSame(
			array( 'email', 'smaily_rec_profiling', 'smaily_rec_profiling_ts' ),
			array_keys( $captured[0] )
		);
	}

	private function successful_response( string $body ): array {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => $body,
			'headers'  => array(),
		);
	}
}
