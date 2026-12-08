<?php
/**
 * PRO-1389: the ongoing-session identity signal — BeaconEndpoint resolves a
 * logged-in visitor's email server-side (from the auth cookie) and attaches
 * it to the events actually forwarded to the engine.
 *
 * The full request/rate-limit/gate chain (real WP REST + real cookie
 * validation) is integration-tested (RecEngineBrowseProxyTest). This unit
 * test isolates the injection logic itself: resolve_logged_in_email() is a
 * protected seam (doubled here, mirroring LandingCaptureTest's
 * headers_already_sent() pattern) so the WP auth-cookie mechanics don't need
 * a real WordPress bootstrap.
 *
 * @package Smaily\Connect\Tests\Unit\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Privacy\ProfilingConsent;
use Smaily\Connect\REST\BeaconEndpoint;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use WP_REST_Request;

final class BeaconEndpointIdentityTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'get_option' )->justReturn( true ); // OPTION_TRACK_BROWSING.
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'wp_unslash' )->returnArg( 1 );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		// The per-IP rate-limit counter always runs (PRO-3620) — a fresh window.
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		$_SERVER = array();
		$_COOKIE = array();
		parent::tearDown();
	}

	/**
	 * @param array<int, array<string, mixed>> $events
	 */
	private function request( array $events ): WP_REST_Request {
		$request = new WP_REST_Request();
		$request->set_param( 'events', $events );
		return $request;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function one_event(): array {
		return array(
			array(
				'event_id'   => 'e1',
				'event_type' => 'product_view',
				'sku'        => 'ACA-1',
				'session_id' => 's1',
				'event_ts'   => '2026-07-21T10:00:00Z',
			),
		);
	}

	public function test_logged_in_and_consenting_gets_email_attached(): void {
		$client   = $this->recording_client();
		$endpoint = $this->endpoint( 'mari@example.com', $client, null );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'mari@example.com', $client->received[0]['customer_email'] ?? null );
	}

	public function test_anonymous_visitor_gets_no_email_attached(): void {
		$client   = $this->recording_client();
		$endpoint = $this->endpoint( '', $client, null ); // resolve_logged_in_email() returns '' — no cookie / invalid cookie.

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 200, $response->get_status() );
		self::assertArrayNotHasKey( 'customer_email', $client->received[0] ?? array() );
	}

	public function test_opted_out_logged_in_user_is_forwarded_anonymous_not_dropped(): void {
		$client     = $this->recording_client();
		$profiling  = $this->profiling_stub( array( 'out@example.com' ) );
		$endpoint   = $this->endpoint( 'out@example.com', $client, $profiling );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 1, $response->get_data()['processed'], 'The event still reaches the engine — opt-out means anonymous, not dropped.' );
		self::assertArrayNotHasKey( 'customer_email', $client->received[0] ?? array(), 'No identity hint for an opted-out contact.' );
	}

	public function test_consenting_logged_in_user_still_forwards_with_a_profiling_gate_present(): void {
		// The gate exists (unlike the null-gate tests above) but this contact has
		// NOT opted out — attach must still happen.
		$client    = $this->recording_client();
		$profiling = $this->profiling_stub( array( 'someone-else@example.com' ) );
		$endpoint  = $this->endpoint( 'in@example.com', $client, $profiling );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'in@example.com', $client->received[0]['customer_email'] ?? null );
	}

	public function test_email_never_appears_in_the_response_sent_back_to_the_browser(): void {
		$client   = $this->recording_client();
		$endpoint = $this->endpoint( 'mari@example.com', $client, null );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		$serialised = (string) wp_json_encode( $response->get_data() );
		self::assertStringNotContainsString( 'mari@example.com', $serialised );
		self::assertSame( array( 'ok', 'processed', 'deduplicated', 'errors' ), array_keys( $response->get_data() ) );
	}

	/**
	 * CON-300: a batch the engine refuses comes back to the public browser
	 * as a status and the engine's error code — never the engine's message,
	 * which can name the customer.
	 */
	public function test_a_refused_batch_answers_the_code_and_never_the_engine_message(): void {
		$client = new class( 'sk_unit', 'https://engine.unit' ) extends Client {
			public function ingest_browse( array $events ): array {
				throw new \Smaily\Connect\Smaily\RecEngine\ApiException( 422, 'validation_failed', 'Bad event for mari@example.com' );
			}
		};
		$endpoint = $this->endpoint( 'mari@example.com', $client, null );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 502, $response->get_status() );
		self::assertSame(
			array(
				'ok'    => false,
				'error' => 'validation_failed',
			),
			$response->get_data()
		);
	}

	/**
	 * CON-300: an event the engine refuses comes back as its index and field
	 * only — never the engine's message.
	 */
	public function test_a_refused_event_answers_its_index_and_field_only(): void {
		$client = new class( 'sk_unit', 'https://engine.unit' ) extends Client {
			public function ingest_browse( array $events ): array {
				return array(
					'ok'           => true,
					'processed'    => 0,
					'deduplicated' => 0,
					'errors'       => array(
						array(
							'index'   => 0,
							'field'   => 'customer_email',
							'message' => 'Invalid email mari@example.com',
						),
					),
				);
			}
		};
		$endpoint = $this->endpoint( 'mari@example.com', $client, null );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame(
			array(
				array(
					'index' => 0,
					'field' => 'customer_email',
				),
			),
			$response->get_data()['errors']
		);
		self::assertStringNotContainsString( 'mari@example.com', (string) wp_json_encode( $response->get_data() ) );
	}

	public function test_a_batch_of_multiple_events_all_get_the_same_email(): void {
		$client   = $this->recording_client();
		$endpoint = $this->endpoint( 'mari@example.com', $client, null );

		$events = array(
			array( 'event_id' => 'e1', 'event_type' => 'product_view', 'session_id' => 's1', 'event_ts' => '2026-07-21T10:00:00Z' ),
			array( 'event_id' => 'e2', 'event_type' => 'category_view', 'session_id' => 's1', 'event_ts' => '2026-07-21T10:01:00Z' ),
		);

		$response = $endpoint->handle( $this->request( $events ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'mari@example.com', $client->received[0]['customer_email'] ?? null );
		self::assertSame( 'mari@example.com', $client->received[1]['customer_email'] ?? null );
	}

	/**
	 * PRO-1389 follow-up (efficiency): attach_logged_in_identity() already
	 * verified the resolved email's profiling consent once — filter_by_profiling()
	 * must reuse that decision instead of calling may_profile() again per event.
	 */
	public function test_logged_in_batch_triggers_exactly_one_consent_lookup_for_the_resolved_email(): void {
		$client    = $this->recording_client();
		$profiling = $this->counting_profiling_stub( array() ); // nobody opted out.
		$endpoint  = $this->endpoint( 'mari@example.com', $client, $profiling );

		$events = array(
			array( 'event_id' => 'e1', 'event_type' => 'product_view', 'session_id' => 's1', 'event_ts' => '2026-07-21T10:00:00Z' ),
			array( 'event_id' => 'e2', 'event_type' => 'category_view', 'session_id' => 's1', 'event_ts' => '2026-07-21T10:01:00Z' ),
			array( 'event_id' => 'e3', 'event_type' => 'search', 'session_id' => 's1', 'event_ts' => '2026-07-21T10:02:00Z' ),
		);

		$response = $endpoint->handle( $this->request( $events ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 3, $response->get_data()['processed'] );
		self::assertSame(
			array( 'mari@example.com' ),
			$profiling->calls,
			'One consent lookup for the whole batch, not one per event.'
		);
	}

	/**
	 * PRO-1486: a client-supplied customer_email (spoofed, differing from any
	 * server-resolved identity — here there IS no resolved identity, the
	 * visitor is anonymous) never reaches filter_by_profiling() at all — it is
	 * stripped by validate_batch()'s whitelist before attach_logged_in_identity()
	 * or filter_by_profiling() ever run. No may_profile() lookup happens for it
	 * (there's nothing to check: the event is forwarded anonymous), and the
	 * spoofed email never reaches the engine.
	 */
	public function test_client_supplied_customer_email_is_stripped_and_never_checked(): void {
		$client    = $this->recording_client();
		$profiling = $this->counting_profiling_stub( array() );
		$endpoint  = $this->endpoint( '', $client, $profiling ); // anonymous — nothing resolved server-side.

		$events = array(
			array(
				'event_id'       => 'e1',
				'event_type'     => 'product_view',
				'session_id'     => 's1',
				'event_ts'       => '2026-07-21T10:00:00Z',
				'customer_email' => 'spoofed@example.com',
			),
			array(
				'event_id'       => 'e2',
				'event_type'     => 'category_view',
				'session_id'     => 's1',
				'event_ts'       => '2026-07-21T10:01:00Z',
				'customer_email' => 'spoofed@example.com',
			),
		);

		$response = $endpoint->handle( $this->request( $events ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 2, $response->get_data()['processed'] );
		self::assertArrayNotHasKey( 'customer_email', $client->received[0] ?? array() );
		self::assertArrayNotHasKey( 'customer_email', $client->received[1] ?? array() );
		self::assertSame( array(), $profiling->calls, 'A stripped client-supplied email triggers no profiling lookup at all.' );
	}

	/**
	 * PRO-3860: the visitor token comes from the shopper's own cookie, read on
	 * the server — a token in the request body never reaches the engine.
	 */
	public function test_the_cookie_token_reaches_the_engine_and_a_body_token_does_not(): void {
		$_COOKIE['smaily_rec_uid'] = 'vt_fromthecookie1';
		$client                    = $this->recording_client();
		$endpoint                  = $this->endpoint( '', $client, null );

		$events                            = $this->one_event();
		$events[0]['smaily_visitor_token'] = 'vt_fromthebody1';
		$response                          = $endpoint->handle( $this->request( $events ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'vt_fromthecookie1', $client->received[0]['smaily_visitor_token'] ?? null );
	}

	public function test_a_body_token_without_a_cookie_never_reaches_the_engine(): void {
		$client   = $this->recording_client();
		$endpoint = $this->endpoint( '', $client, null, true );

		$events                            = $this->one_event();
		$events[0]['smaily_visitor_token'] = 'vt_fromthebody1';
		$response                          = $endpoint->handle( $this->request( $events ) );

		self::assertSame( 200, $response->get_status() );
		self::assertArrayNotHasKey( 'smaily_visitor_token', $client->received[0] ?? array() );
	}

	public function test_an_engine_token_is_attached_without_marketing_consent(): void {
		$_COOKIE['smaily_rec_uid'] = 'vt_fromemaillink123';
		$client                    = $this->recording_client();
		$endpoint                  = $this->endpoint( '', $client, null, false );

		$endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 'vt_fromemaillink123', $client->received[0]['smaily_visitor_token'] ?? null );
	}

	public function test_a_store_token_is_not_attached_without_marketing_consent(): void {
		$_COOKIE['smaily_rec_uid'] = 'vs_0123456789ABCDEFabcdef';
		$client                    = $this->recording_client();
		$endpoint                  = $this->endpoint( '', $client, null, false );

		$response = $endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 1, $response->get_data()['processed'], 'The event still forwards — anonymous.' );
		self::assertArrayNotHasKey( 'smaily_visitor_token', $client->received[0] ?? array() );
	}

	public function test_a_store_token_is_attached_with_marketing_consent(): void {
		$_COOKIE['smaily_rec_uid'] = 'vs_0123456789ABCDEFabcdef';
		$client                    = $this->recording_client();
		$endpoint                  = $this->endpoint( '', $client, null, true );

		$endpoint->handle( $this->request( $this->one_event() ) );

		self::assertSame( 'vs_0123456789ABCDEFabcdef', $client->received[0]['smaily_visitor_token'] ?? null );
	}

	public function test_a_cookie_value_in_neither_token_format_is_not_attached(): void {
		$_COOKIE['smaily_rec_uid'] = 'vs_short';
		$client                    = $this->recording_client();
		$endpoint                  = $this->endpoint( '', $client, null, true );

		$endpoint->handle( $this->request( $this->one_event() ) );

		self::assertArrayNotHasKey( 'smaily_visitor_token', $client->received[0] ?? array() );
	}

	// --- doubles ----------------------------------------------------------

	private function endpoint( string $resolved_email, Client $client, ?ProfilingConsent $profiling, bool $consent = false ): BeaconEndpoint {
		$settings = new FakeRecEngineSettings();

		return new class( $settings, $client, $profiling, $resolved_email, $consent ) extends BeaconEndpoint {
			private string $test_email;
			private bool $test_consent;

			public function __construct( RecEngineSettings $settings, Client $client, ?ProfilingConsent $profiling, string $test_email, bool $test_consent ) {
				parent::__construct(
					$settings,
					static function () use ( $client ): Client {
						return $client;
					},
					$profiling
				);
				$this->test_email   = $test_email;
				$this->test_consent = $test_consent;
			}

			protected function resolve_logged_in_email(): string {
				return $this->test_email;
			}

			protected function marketing_consent_given(): bool {
				return $this->test_consent;
			}
		};
	}

	/**
	 * A Client double that records the events it was asked to forward and
	 * replies with a canned all-processed D6 body.
	 */
	private function recording_client(): Client {
		return new class( 'sk_unit', 'https://engine.unit' ) extends Client {
			/** @var array<int, array<string, mixed>> */
			public array $received = array();

			public function ingest_browse( array $events ): array {
				$this->received = $events;
				return array(
					'ok'           => true,
					'processed'    => count( $events ),
					'deduplicated' => 0,
					'errors'       => array(),
				);
			}
		};
	}

	/**
	 * @param array<int, string> $opted_out_emails
	 */
	private function profiling_stub( array $opted_out_emails ): ProfilingConsent {
		return new class( $opted_out_emails ) extends ProfilingConsent {
			/** @var array<int, string> */
			private array $opted_out;

			/** @param array<int, string> $opted_out */
			// phpcs:ignore Squiz.Commenting.FunctionComment.Missing -- test double, skips the real deps.
			public function __construct( array $opted_out ) {
				$this->opted_out = $opted_out;
			}

			public function may_profile_on_storefront( string $email ): bool {
				return ! in_array( $email, $this->opted_out, true );
			}
		};
	}

	/**
	 * Like profiling_stub(), but records every email may_profile_on_storefront() was called
	 * with (in call order) — pins the PRO-1389 follow-up dedup property.
	 *
	 * @param array<int, string> $opted_out_emails
	 */
	private function counting_profiling_stub( array $opted_out_emails ): ProfilingConsent {
		return new class( $opted_out_emails ) extends ProfilingConsent {
			/** @var array<int, string> */
			private array $opted_out;

			/** @var array<int, string> */
			public array $calls = array();

			/** @param array<int, string> $opted_out */
			// phpcs:ignore Squiz.Commenting.FunctionComment.Missing -- test double, skips the real deps.
			public function __construct( array $opted_out ) {
				$this->opted_out = $opted_out;
			}

			public function may_profile_on_storefront( string $email ): bool {
				$this->calls[] = $email;
				return ! in_array( $email, $this->opted_out, true );
			}
		};
	}
}
