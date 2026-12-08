<?php
/**
 * Integration: the storefront's profiling read from Smaily (CON-63). A
 * logged-in shopper's cards request and the My Account dashboard read the
 * shopper's profiling consent from Smaily on a daily-cache miss. That read
 * waits at most ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS, and a
 * Smaily that does not answer (or answers 5xx) pauses those reads for every
 * shopper for READ_PAUSE_TTL — the shopper is then not profiled, and nothing
 * is stored for the failure.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Integrations\WooCommerce\StorefrontRecommendations;
use Smaily\Connect\Privacy\ProfilingConsent;
use Smaily\Connect\Privacy\ProfilingConsentAccount;
use Smaily\Connect\REST\BeaconEndpoint;
use Smaily\Connect\REST\RequestThrottle;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Settings\SetupState;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;

/**
 * The REAL route, StorefrontRecommendations, ProfilingConsent and Smaily
 * Client Bootstrap builds; the engine is the mock server. Only the Smaily
 * transport is faked, at the pre_http_request seam: it answers a contact
 * read by the address, or — "hanging" — waits the request's own timeout
 * (capped, so a regression to the client's 30 s fails fast) and then fails
 * as curl's timeout does.
 */
final class StorefrontSmailyReadPauseTest extends TestCase {

	private const REC_ID = '3fa85f64-5717-4562-b3fc-2c963f66afa6';

	/** The longest the hanging fake waits, in seconds. */
	private const HANG_CAP_SECONDS = 5;

	private static ?RecEngineMockServer $engine = null;

	private int $product_id = 0;

	/** @var array<int, int> */
	private array $users = array();

	/** @var array<int, array{email: string, timeout: mixed}> Every Smaily request, in order. */
	private array $smaily_requests = array();

	/** 'hang', 'timeout' (fails at once, as a timed-out curl does) or 'answer'. */
	private string $smaily_mode = 'answer';

	/** @var array<string, string> Smaily's `smaily_rec_profiling` by address; an address not here is not found (206). */
	private array $contacts = array();

	/** @var callable */
	private $fake_smaily;

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'WooCommerce is not active.' );
		}
		EnvScrub::reset();
		RecEngineMockServer::reset();
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		delete_transient( 'smly_recs_rl_ip_' . md5( RequestThrottle::client_ip() ) );
		delete_transient( 'smly_beacon_rl_ip_' . md5( RequestThrottle::client_ip() ) );
		delete_transient( StorefrontRecommendations::PAUSE_KEY );

		$base = (string) self::$engine->base_url();
		EnvSeed::connect(
			array(
				'engine_base_url' => $base,
				'endpoints'       => array(
					'recommendations_customer' => $base . '/api/v1/recommendations/customer',
					'ingest_browse'            => $base . '/api/v1/ingest/browse',
				),
			)
		);

		update_option( SetupState::OPTION_SETUP_COMPLETED, true );
		update_option(
			'smaily_connect_api_credentials',
			array(
				'subdomain' => 'readpausesub',
				'username'  => 'tester',
				'password'  => \Smaily_Connect\Includes\Cypher::encrypt( 'test-password' ),
			)
		);
		$this->forget_clients();

		$product = new \WC_Product_Simple();
		$product->set_name( 'Grain-free adult food 3 kg' );
		$product->set_regular_price( '29.99' );
		$product->set_status( 'publish' );
		$this->product_id = (int) $product->save();

		$this->fake_smaily = function ( $pre, $args, $url ) {
			if ( ! str_ends_with( (string) wp_parse_url( (string) $url, PHP_URL_HOST ), '.sendsmaily.net' ) ) {
				return $pre;
			}
			$query = array();
			wp_parse_str( (string) wp_parse_url( (string) $url, PHP_URL_QUERY ), $query );
			$email                   = (string) ( $query['email'] ?? '' );
			$this->smaily_requests[] = array(
				'email'   => $email,
				'timeout' => $args['timeout'] ?? null,
			);

			if ( 'hang' === $this->smaily_mode ) {
				usleep( (int) ( min( (float) $args['timeout'], self::HANG_CAP_SECONDS ) * 1000000 ) );
			}
			if ( 'answer' !== $this->smaily_mode ) {
				return new \WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
			}

			$answer = isset( $this->contacts[ $email ] )
				? array(
					array(
						'email'                => $email,
						'is_unsubscribed'      => '0',
						'smaily_rec_profiling' => $this->contacts[ $email ],
					),
				)
				: array(
					'code'    => 206,
					'message' => '',
				);
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( $answer ),
				'response' => array(
					'code'    => 200,
					'message' => '',
				),
				'cookies'  => array(),
				'filename' => '',
			);
		};
		add_filter( 'pre_http_request', $this->fake_smaily, 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', $this->fake_smaily, 10 );
		update_option( BeaconEndpoint::OPTION_TRACK_BROWSING, false );
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		wp_set_current_user( 0 );
		delete_transient( StorefrontRecommendations::PAUSE_KEY );
		delete_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' );
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->users as $user_id ) {
			$email = (string) get_userdata( $user_id )->user_email;
			delete_transient( 'smly_profiling_' . md5( $email ) );
			delete_transient( 'smly_profiling_stale_' . md5( $email ) );
			wp_delete_user( $user_id );
		}
		$product = wc_get_product( $this->product_id );
		if ( $product ) {
			$product->delete( true );
		}
		$this->forget_clients();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_hanging_smaily_holds_one_cards_request_at_most_the_short_timeout_and_then_none(): void {
		$first             = $this->make_shopper();
		$second            = $this->make_shopper();
		$this->smaily_mode = 'hang';

		// The page itself never asks Smaily.
		wp_set_current_user( $first );
		$page = do_blocks( '<!-- wp:smaily/recommendations /-->' ) . do_shortcode( '[smaily_recommendations]' );
		self::assertStringContainsString( 'data-smaily-connect-recs', $page );
		self::assertSame( array(), $this->smaily_requests, 'Rendering the block asks Smaily nothing.' );
		wp_set_current_user( 0 );

		self::$engine->reset_request_count();
		$this->log_in( $first );
		$started = microtime( true );
		$html    = $this->cards();
		$waited  = microtime( true ) - $started;

		self::assertSame( '', $html, 'Consent could not be read: no cards.' );
		self::assertSame( array( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS ), array_column( $this->smaily_requests, 'timeout' ), 'One read, with the short timeout.' );
		self::assertLessThan( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS + 1, $waited, 'The request waited the short timeout, not the client\'s 30 s.' );
		self::assertSame( 0, self::$engine->request_count(), 'The engine is not asked about a shopper whose consent is unknown.' );
		self::assertNotFalse( get_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' ), 'Smaily reads pause.' );
		$this->assert_nothing_stored_for( $first );

		// Every shopper's request in the pause: no Smaily call, a quick empty answer.
		foreach ( array( $second, $first ) as $user_id ) {
			$this->log_in( $user_id );
			$started = microtime( true );
			self::assertSame( '', $this->cards() );
			self::assertLessThan( 1.0, microtime( true ) - $started, 'No wait in the pause.' );
		}
		self::assertCount( 1, $this->smaily_requests, 'Smaily was not asked again in the pause.' );
		self::assertSame( 0, self::$engine->request_count() );
		$this->assert_nothing_stored_for( $second );
	}

	public function test_my_account_reads_with_the_short_timeout_and_shows_the_preference_as_not_loaded_in_the_pause(): void {
		$shopper           = $this->make_shopper();
		$this->smaily_mode = 'timeout';
		wp_set_current_user( $shopper );

		$html = $this->my_account();

		self::assertSame( array( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS ), array_column( $this->smaily_requests, 'timeout' ), 'One read, with the short timeout.' );
		self::assertStringContainsString( ProfilingConsentAccount::OPT_OUT_FIELD, $html, 'The preference is shown as not loaded, with the opt-out button.' );
		self::assertStringNotContainsString( 'name="' . ProfilingConsentAccount::FIELD . '"', $html );
		self::assertNotFalse( get_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' ), 'Smaily reads pause.' );
		$this->assert_nothing_stored_for( $shopper );

		// In the pause the dashboard and the cards ask Smaily nothing.
		$started = microtime( true );
		self::assertStringContainsString( ProfilingConsentAccount::OPT_OUT_FIELD, $this->my_account() );
		self::assertLessThan( 1.0, microtime( true ) - $started );
		$this->log_in( $shopper );
		self::assertSame( '', $this->cards() );
		self::assertCount( 1, $this->smaily_requests, 'Smaily was not asked again in the pause.' );
	}

	public function test_with_smaily_answering_consent_decides_as_before_and_nothing_pauses(): void {
		$objected      = $this->make_shopper();
		$allowed       = $this->make_shopper();
		$not_in_smaily = $this->make_shopper();
		$this->contacts  = array(
			(string) get_userdata( $objected )->user_email => '0',
			(string) get_userdata( $allowed )->user_email  => '1',
		);
		foreach ( array( $objected, $allowed, $not_in_smaily ) as $user_id ) {
			self::$engine->set_storefront_slots( (string) $user_id, $this->slots() );
		}

		self::$engine->reset_request_count();
		$this->log_in( $objected );
		self::assertSame( '', $this->cards(), 'A shopper who objected to profiling gets nothing.' );
		self::assertSame( 0, self::$engine->request_count(), 'And the engine is not asked about them.' );

		$this->log_in( $allowed );
		self::assertStringContainsString( 'Grain-free adult food 3 kg', $this->cards() );

		// A contact Smaily does not have (206) is profiled, as before (F3-31).
		$this->log_in( $not_in_smaily );
		self::assertStringContainsString( 'Grain-free adult food 3 kg', $this->cards() );

		self::assertSame( array( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS ), array_values( array_unique( array_column( $this->smaily_requests, 'timeout' ) ) ) );
		self::assertFalse( get_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' ), 'An answer never pauses.' );

		wp_set_current_user( $allowed );
		self::assertStringContainsString( 'checked=\'checked\'', $this->my_account(), 'My Account shows the read preference.' );
	}

	public function test_a_hanging_smaily_holds_one_relay_request_at_most_the_short_timeout_and_the_events_go_on_anonymous(): void {
		update_option( BeaconEndpoint::OPTION_TRACK_BROWSING, true );
		$first             = $this->make_shopper();
		$second            = $this->make_shopper();
		$this->smaily_mode = 'hang';

		$this->log_in( $first );
		$started  = microtime( true );
		$response = $this->relay( 'relay-1' );
		$waited   = microtime( true ) - $started;

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 1, $response->get_data()['processed'] ?? null, 'The event is forwarded, not dropped.' );
		self::assertSame( array( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS ), array_column( $this->smaily_requests, 'timeout' ), 'One read, with the short timeout.' );
		self::assertLessThan( ProfilingConsent::STOREFRONT_READ_TIMEOUT_SECONDS + 1, $waited, 'The relay waited the short timeout, not the client\'s 30 s.' );
		$this->assert_forwarded_anonymous( 'relay-1' );
		self::assertNotFalse( get_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' ), 'Smaily reads pause.' );
		$this->assert_nothing_stored_for( $first );

		// Another shopper in the pause: no Smaily call, no wait, still anonymous.
		$this->log_in( $second );
		$started = microtime( true );
		self::assertSame( 200, $this->relay( 'relay-2' )->get_status() );
		self::assertLessThan( 1.0, microtime( true ) - $started, 'No wait in the pause.' );
		$this->assert_forwarded_anonymous( 'relay-2' );
		self::assertCount( 1, $this->smaily_requests, 'Smaily was not asked again in the pause.' );
		$this->assert_nothing_stored_for( $second );
	}

	public function test_with_smaily_answering_the_relay_names_a_consenting_shopper_and_not_an_objector(): void {
		update_option( BeaconEndpoint::OPTION_TRACK_BROWSING, true );
		$objected       = $this->make_shopper();
		$allowed        = $this->make_shopper();
		$this->contacts = array(
			(string) get_userdata( $objected )->user_email => '0',
			(string) get_userdata( $allowed )->user_email  => '1',
		);

		$this->log_in( $objected );
		self::assertSame( 1, $this->relay( 'relay-objected' )->get_data()['processed'] ?? null );
		$this->assert_forwarded_anonymous( 'relay-objected' );

		$this->log_in( $allowed );
		self::assertSame( 1, $this->relay( 'relay-allowed' )->get_data()['processed'] ?? null );
		$received = self::$engine->state()['last_browse_events'] ?? array();
		self::assertSame( 'relay-allowed', $received[0]['event_id'] ?? null );
		self::assertSame( (string) get_userdata( $allowed )->user_email, $received[0]['customer_email'] ?? null, 'A consenting shopper is named.' );

		self::assertFalse( get_transient( ProfilingConsent::READ_PAUSE_PREFIX . 'default' ), 'An answer never pauses.' );
	}

	private function relay( string $event_id ): \WP_REST_Response {
		return RestRequestHelper::post(
			'/relay',
			array(
				'events' => array(
					array(
						'event_id'   => $event_id,
						'event_type' => 'product_view',
						'sku'        => 'ACA-1',
						'session_id' => 's1',
						'event_ts'   => '2026-12-09T10:00:00Z',
					),
				),
			)
		);
	}

	/** The engine got the event, without the shopper's address. */
	private function assert_forwarded_anonymous( string $event_id ): void {
		$received = self::$engine->state()['last_browse_events'] ?? array();
		self::assertSame( $event_id, $received[0]['event_id'] ?? null, 'The event reached the engine.' );
		self::assertArrayNotHasKey( 'customer_email', $received[0], 'No identity is attached.' );
	}

	/** Nothing stored for a failed read: no daily-cache guess, no last-known state, no durable opt-out. */
	private function assert_nothing_stored_for( int $user_id ): void {
		$email = (string) get_userdata( $user_id )->user_email;
		self::assertFalse( get_transient( 'smly_profiling_' . md5( $email ) ), 'No guess in the daily cache.' );
		self::assertFalse( get_transient( 'smly_profiling_stale_' . md5( $email ) ) );
		self::assertArrayNotHasKey( md5( $email ), (array) get_option( 'smly_profiling_optouts', array() ) );
	}

	private function cards(): string {
		$response = RestRequestHelper::get( '/recommendations', array() );
		self::assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		return is_array( $data ) ? (string) ( $data['html'] ?? '' ) : '';
	}

	private function my_account(): string {
		ob_start();
		( new ProfilingConsentAccount( Bootstrap::instance()->profiling_consent(), new RecEngineSettings() ) )->render();
		return (string) ob_get_clean();
	}

	/** @return array<int, array<string, mixed>> */
	private function slots(): array {
		return array(
			array(
				'position'    => 1,
				'rec_id'      => self::REC_ID,
				'sku'         => 'woo-' . $this->product_id,
				'external_id' => (string) $this->product_id,
				'name'        => 'Grain-free adult food 3 kg',
				'price'       => 29.99,
				'in_stock'    => true,
				'product_url' => 'https://shop.example/product?smaily_rec=' . self::REC_ID . '&smaily_ctx=storefront',
			),
		);
	}

	private function make_shopper(): int {
		$user_id       = (int) wp_insert_user(
			array(
				'user_login' => 'rp_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 16, false ),
				'user_email' => 'shopper-' . strtolower( wp_generate_password( 6, false, false ) ) . '@example.test',
				'role'       => 'customer',
			)
		);
		$this->users[] = $user_id;
		self::$engine->set_storefront_slots( (string) $user_id, $this->slots() );
		return $user_id;
	}

	/** A real `logged_in` auth cookie — the route validates it directly. */
	private function log_in( int $user_id ): void {
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user_id, time() + HOUR_IN_SECONDS, 'logged_in' );
	}

	/** Bootstrap keeps one Smaily client per account key for the process. */
	private function forget_clients(): void {
		$prop = new \ReflectionProperty( Bootstrap::instance(), 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( Bootstrap::instance(), array() );
	}
}
