<?php
/**
 * CON-360: the public "Notify me when it's back" route — 404 when off, the
 * one identical answer a guest gets for every outcome (§6c rule 4), the
 * limits, the honeypot, and a logged-in shopper's identity from the session
 * only.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\StockAlertButton;
use Smaily\Connect\REST\StockAlertEndpoint;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily\Connect\Tests\Unit\Support\FakeStockAlertProduct;
use WP_REST_Request;
use WP_REST_Response;

final class StockAlertEndpointTest extends TestCase {

	private const NEUTRAL = '<p>If this address is on our email list…</p>';

	/** @var array<string, mixed> */
	private array $transients = array();

	/** @var object{enabled: bool, live: bool, products: array<int, \WC_Product>, calls: array<int, array<int, mixed>>} */
	private object $world;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->transients = array();
		$_SERVER          = array( 'REMOTE_ADDR' => '203.0.113.7' );
		$this->world      = (object) array(
			'enabled'  => true,
			'live'     => true,
			'products' => array( 101 => new FakeStockAlertProduct( 101 ) ),
			'calls'    => array(),
		);

		Functions\when( 'get_transient' )->alias(
			function ( string $key ) {
				return $this->transients[ $key ] ?? false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( string $key, $value ): bool {
				$this->transients[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'wp_unslash' )->returnArg( 1 );
		Functions\when( 'is_email' )->alias( static fn ( string $email ) => filter_var( $email, FILTER_VALIDATE_EMAIL ) !== false ? $email : false );
		Functions\when( 'wp_hash' )->alias( 'md5' );
		Functions\when( 'home_url' )->justReturn( 'https://shop.example' );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		$_SERVER = array();
		parent::tearDown();
	}

	public function test_the_feature_off_answers_a_bare_404_before_any_work(): void {
		$this->world->enabled = false;

		foreach ( array( $this->endpoint()->state( $this->read( 101 ) ), $this->endpoint()->submit( $this->guest_post( 'shopper@example.test' ) ) ) as $response ) {
			self::assertSame( 404, $response->get_status() );
		}
		self::assertSame( array(), $this->transients, 'Not even a rate-limit counter.' );
		self::assertSame( array(), $this->world->calls );
	}

	public function test_the_state_answers_the_shoppers_html_and_no_shared_cache_keeps_it(): void {
		$response = $this->endpoint( 42 )->state( $this->read( 101 ) );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( array( 'html' => 'html:ask:101' ), $response->get_data() );
		self::assertSame( 'no-store, private', $response->get_headers()['Cache-Control'] );
	}

	public function test_no_button_for_a_product_that_cannot_be_asked_about_or_while_not_live(): void {
		self::assertSame( array( 'html' => '' ), $this->endpoint()->state( $this->read( 999 ) )->get_data() );

		$this->world->live = false;
		self::assertSame( array( 'html' => '' ), $this->endpoint()->state( $this->read( 101 ) )->get_data() );
	}

	public function test_another_site_reads_nothing(): void {
		$request = $this->read( 101 );
		$request->set_header( 'Sec-Fetch-Site', 'cross-site' );

		self::assertSame( array( 'html' => '' ), $this->endpoint( 42 )->state( $request )->get_data() );
	}

	/**
	 * Rule 4: stored, not_subscribed, limit, over the store's own limit,
	 * honeypot, invalid address, engine error — one status, body and text.
	 * The engine's answer never reaches this route; the rest are here.
	 */
	public function test_a_guest_gets_the_same_answer_for_every_outcome(): void {
		$answers = array();

		$answers['queued'] = $this->endpoint()->submit( $this->guest_post( ' shopper@example.test ', array( 'language' => 'et' ) ) );
		self::assertSame( array( array( 'request_guest', 'shopper@example.test', 101, 'et' ) ), $this->world->calls, 'The typed address, trimmed, and the page language (CON-515).' );

		$answers['honeypot']        = $this->endpoint()->submit( $this->guest_post( 'bot@example.test', array( StockAlertButton::HONEYPOT_FIELD => 'https://spam.example' ) ) );
		$answers['invalid address'] = $this->endpoint()->submit( $this->guest_post( 'not an address' ) );
		$answers['no product']      = $this->endpoint()->submit( $this->guest_post( 'shopper2@example.test', array( 'product' => '999' ) ) );
		$answers['a cancel']        = $this->endpoint()->submit( $this->guest_post( 'shopper3@example.test', array( 'action' => 'cancel' ) ) );
		$answers['another site']    = $this->endpoint()->submit( $this->guest_post( 'shopper4@example.test', array(), 'cross-site' ) );
		$this->world->live          = false;
		$answers['not live']        = $this->endpoint()->submit( $this->guest_post( 'shopper5@example.test' ) );

		self::assertCount( 1, $this->world->calls, 'Only the first was queued.' );
		foreach ( $answers as $outcome => $response ) {
			self::assertSame( 200, $response->get_status(), $outcome );
			self::assertSame( array( 'html' => self::NEUTRAL ), $response->get_data(), $outcome );
			self::assertSame( array( 'Cache-Control' => 'no-store, private' ), $response->get_headers(), $outcome );
		}
	}

	public function test_a_typed_address_is_limited_to_three_requests_an_hour(): void {
		for ( $i = 0; $i < 5; $i++ ) {
			$response = $this->endpoint()->submit( $this->guest_post( 'Shopper@Example.test' ) );
			self::assertSame( array( 'html' => self::NEUTRAL ), $response->get_data() );
		}

		self::assertCount( StockAlertEndpoint::RL_GUEST_PER_ADDRESS, $this->world->calls );
		self::assertSame( 3, StockAlertEndpoint::RL_GUEST_PER_ADDRESS );
		foreach ( array_keys( $this->transients ) as $key ) {
			self::assertStringNotContainsStringIgnoringCase( 'shopper', $key, 'No counter is named by the address.' );
		}
	}

	public function test_a_connection_address_is_limited_to_ten_guest_requests_an_hour(): void {
		for ( $i = 0; $i < 12; $i++ ) {
			$response = $this->endpoint()->submit( $this->guest_post( "shopper{$i}@example.test" ) );
			self::assertSame( array( 'html' => self::NEUTRAL ), $response->get_data() );
		}

		self::assertCount( 10, $this->world->calls );
	}

	public function test_a_logged_in_request_takes_the_shopper_from_the_session_never_the_body(): void {
		$request = $this->post( array( 'product' => '101', 'action' => 'request', 'email' => 'someone.else@example.test', 'user_id' => '7' ) );

		$response = $this->endpoint( 42 )->submit( $request );

		self::assertSame( array( array( 'request', 42, 101 ) ), $this->world->calls );
		self::assertSame( array( 'html' => 'html:asked:101' ), $response->get_data(), 'Their own real state (rule 4).' );
	}

	public function test_a_logged_in_cancel(): void {
		$this->endpoint( 42 )->submit( $this->post( array( 'product' => '101', 'action' => 'cancel' ) ) );

		self::assertSame( array( array( 'cancel', 42, 101, 'product_page' ) ), $this->world->calls );
	}

	public function test_a_logged_in_post_from_another_site_is_refused(): void {
		$request = $this->post( array( 'product' => '101', 'action' => 'request' ), 'cross-site' );

		self::assertSame( 403, $this->endpoint( 42 )->submit( $request )->get_status() );
		self::assertSame( array(), $this->world->calls );
	}

	public function test_a_post_without_fetch_metadata_counts_by_its_origin(): void {
		$request = $this->post( array( 'product' => '101', 'action' => 'request' ), '' );
		$request->set_header( 'Origin', 'https://shop.example' );
		$this->endpoint( 42 )->submit( $request );

		$other = $this->post( array( 'product' => '101', 'action' => 'request' ), '' );
		$other->set_header( 'Origin', 'https://evil.example' );

		self::assertSame( 403, $this->endpoint( 42 )->submit( $other )->get_status() );
		self::assertCount( 1, $this->world->calls );
	}

	public function test_a_login_session_is_limited(): void {
		for ( $i = 0; $i < StockAlertEndpoint::RL_PER_SESSION + 2; $i++ ) {
			$last = $this->endpoint( 42 )->submit( $this->post( array( 'product' => '101', 'action' => 'request' ) ) );
		}

		self::assertSame( 429, $last->get_status() );
		self::assertCount( StockAlertEndpoint::RL_PER_SESSION, $this->world->calls );
	}

	/**
	 * 3.30.0 audit CQ L3: a request over a limit is dropped behind the
	 * neutral answer, so each limit that trips writes one debug line per
	 * window — its name, never an address or an IP.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_each_limit_that_trips_writes_one_debug_line_without_an_address(): void {
		define( 'WP_DEBUG', true );
		$log      = (string) tempnam( sys_get_temp_dir(), 'smly-log' );
		$previous = (string) ini_set( 'error_log', $log );
		try {
			for ( $i = 0; $i < 5; $i++ ) {
				$this->endpoint()->submit( $this->guest_post( 'shopper@example.test' ) );
			}
			for ( $i = 0; $i < 12; $i++ ) {
				$this->endpoint()->submit( $this->guest_post( "shopper{$i}@example.test" ) );
			}
			for ( $i = 0; $i < StockAlertEndpoint::RL_PER_SESSION + 2; $i++ ) {
				$this->endpoint( 42 )->submit( $this->post( array( 'product' => '101', 'action' => 'request' ) ) );
			}
			for ( $i = 0; $i < StockAlertEndpoint::RL_READS_PER_IP + 2; $i++ ) {
				$this->endpoint()->state( $this->read( 101 ) );
			}
			$written = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $log );
		}

		foreach ( array( 'guests_per_typed_address', 'guests_per_connection', 'per_login_session', 'reads_per_connection' ) as $limit ) {
			self::assertSame( 1, substr_count( $written, "[smaily-connect stock-alert] limit_reached limit={$limit} " ), $limit );
		}
		self::assertStringNotContainsStringIgnoringCase( 'shopper', $written );
		self::assertStringNotContainsString( '203.0.113.7', $written );
	}

	// --- helpers -----------------------------------------------------------

	private function read( int $product ): WP_REST_Request {
		$request = new WP_REST_Request();
		$request->set_param( 'product', (string) $product );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		return $request;
	}

	/**
	 * @param array<string, string> $fields
	 */
	private function guest_post( string $email, array $fields = array(), string $site = 'same-origin' ): WP_REST_Request {
		return $this->post(
			$fields + array(
				'product'                          => '101',
				'action'                           => 'request',
				'email'                            => $email,
				StockAlertButton::HONEYPOT_FIELD => '',
			),
			$site
		);
	}

	/**
	 * @param array<string, string> $body
	 */
	private function post( array $body, string $site = 'same-origin' ): WP_REST_Request {
		$request = new WP_REST_Request();
		$request->set_body_params( $body );
		if ( $site !== '' ) {
			$request->set_header( 'Sec-Fetch-Site', $site );
		}
		return $request;
	}

	private function endpoint( int $user_id = 0 ): StockAlertEndpoint {
		$alerts = $this->alerts();
		$button = new class( $alerts ) extends StockAlertButton {
			public function html( string $state, \WC_Product $product ): string {
				return 'html:' . $state . ':' . $product->get_id();
			}

			public function guest_answer(): string {
				return '<p>If this address is on our email list…</p>';
			}
		};

		return new class( $alerts, $button, $user_id ) extends StockAlertEndpoint {
			private int $user_id;

			public function __construct( StockAlerts $alerts, StockAlertButton $button, int $user_id ) {
				parent::__construct( $alerts, $button );
				$this->user_id = $user_id;
			}

			protected function logged_in_user_id(): int {
				return $this->user_id;
			}

			protected function session_token(): string {
				return 'session-token';
			}
		};
	}

	private function alerts(): StockAlerts {
		$world = $this->world;
		$scope = $this->createMock( CustomerScope::class );

		return new class( $world, new FakeRecEngineSettings(), $scope ) extends StockAlerts {
			private object $world;

			public function __construct( object $world, RecEngineSettings $settings, CustomerScope $scope ) {
				parent::__construct( $settings, new IngestQueue(), new StockAlertRequests(), $scope, static function () {
					throw new \LogicException( 'no engine call here' );
				} );
				$this->world = $world;
			}

			public function enabled(): bool {
				return $this->world->enabled;
			}

			public function live(): bool {
				return $this->world->live;
			}

			public function product( int $product_id ): ?\WC_Product {
				return $this->world->products[ $product_id ] ?? null;
			}

			public function state( int $user_id, \WC_Product $product ): string {
				$asked = in_array( array( 'request', $user_id, (int) $product->get_id() ), $this->world->calls, true );
				return $user_id > 0 ? ( $asked ? self::STATE_ASKED : self::STATE_ASK ) : self::STATE_GUEST;
			}

			public function request( int $user_id, \WC_Product $product ): bool {
				$this->world->calls[] = array( 'request', $user_id, (int) $product->get_id() );
				return true;
			}

			public function cancel( int $user_id, int $product_id, string $source ): bool {
				$this->world->calls[] = array( 'cancel', $user_id, $product_id, $source );
				return true;
			}

			public function request_guest( string $email, \WC_Product $product, string $storefront_language = '' ): bool {
				$this->world->calls[] = array( 'request_guest', $email, (int) $product->get_id(), $storefront_language );
				return true;
			}
		};
	}
}
