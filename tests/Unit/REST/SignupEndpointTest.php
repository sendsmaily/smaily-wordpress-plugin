<?php
/**
 * CON-478: the store route the newsletter forms post to — what it refuses
 * before any work, what it hands on, and where it sends the shopper back.
 *
 * @package Smaily\Connect\Tests\Unit\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\REST\SignupEndpoint;
use Smaily\Connect\Smaily\SignupForm;
use WP_REST_Request;
use WP_REST_Response;

final class SignupEndpointTest extends TestCase {

	private const SUCCESS_URL = 'https://shop.example/thanks';
	private const FAILURE_URL = 'https://shop.example/sorry';

	/** @var array<string, mixed> */
	private array $transients = array();

	/** @var array<int, array<int, mixed>> what reached the signup sink */
	private array $signups = array();

	private bool $sink_answer = true;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->transients  = array();
		$this->signups     = array();
		$this->sink_answer = true;
		$_SERVER           = array( 'REMOTE_ADDR' => '203.0.113.7' );

		Functions\when( 'sanitize_text_field' )->alias( static fn ( $value ): string => trim( (string) $value ) );
		Functions\when( 'wp_unslash' )->returnArg( 1 );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_salt' )->justReturn( 'salt' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'esc_url_raw' )->returnArg( 1 );
		// The store's own host, a relative path or nothing passes; another host is the fallback.
		Functions\when( 'wp_validate_redirect' )->alias(
			static function ( string $location, string $fallback = '' ): string {
				$scheme = parse_url( $location, PHP_URL_SCHEME );
				$host   = parse_url( $location, PHP_URL_HOST );
				return in_array( $scheme, array( null, 'http', 'https' ), true ) && in_array( $host, array( null, 'shop.example' ), true ) ? $location : $fallback;
			}
		);
		Functions\when( 'is_email' )->alias( static fn ( string $email ) => filter_var( $email, FILTER_VALIDATE_EMAIL ) !== false ? $email : false );
		Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://shop.example' . $path );
		Functions\when( 'add_query_arg' )->alias(
			static fn ( string $key, string $value, string $url ): string => $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . $key . '=' . $value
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
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		$_SERVER = array();
		parent::tearDown();
	}

	public function test_a_signup_is_handed_on_and_the_shopper_goes_back_to_the_success_page(): void {
		$response = $this->endpoint()->handle(
			$this->post(
				array(
					'email' => ' shopper@example.test ',
					'name'  => 'Mari',
				),
				'et_EE',
				array( 'source' => 'footer' )
			)
		);

		self::assertSame( 303, $response->get_status() );
		self::assertSame( self::SUCCESS_URL . '?code=101', $response->get_headers()['Location'] ?? null );
		self::assertSame(
			array( array( 'shopper@example.test', 'Mari', 'et', array( 'source' => 'footer' ) ) ),
			$this->signups,
			'The address trimmed, the language as the contact sync writes it, the merchant\'s fields.'
		);
	}

	public function test_a_signup_that_could_not_be_queued_goes_back_to_the_failure_page(): void {
		$this->sink_answer = false;

		$response = $this->endpoint()->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) );

		self::assertSame( 303, $response->get_status() );
		self::assertSame( self::FAILURE_URL . '?code=' . SignupEndpoint::CODE_FAILED, $response->get_headers()['Location'] ?? null );
	}

	/**
	 * @dataProvider not_addresses
	 */
	public function test_an_address_that_is_not_one_goes_back_to_the_failure_page_with_smaily_s_code( $email ): void {
		$response = $this->endpoint()->handle( $this->post( array( 'email' => $email ) ) );

		self::assertSame( 303, $response->get_status() );
		self::assertSame( self::FAILURE_URL . '?code=204', $response->get_headers()['Location'] ?? null );
		self::assertSame( array(), $this->signups );
	}

	/**
	 * @return array<string, array<int, mixed>>
	 */
	public static function not_addresses(): array {
		return array(
			'missing'     => array( '' ),
			'no domain'   => array( 'shopper@' ),
			'two'         => array( 'a@example.test, b@example.test' ),
			'a list'      => array( array( 'a@example.test' ) ),
			'over 254'    => array( str_repeat( 'a', 64 ) . '@' . str_repeat( 'b', 186 ) . '.test' ),
			'header line' => array( "a@example.test\r\nBcc: b@example.test" ),
		);
	}

	public function test_a_filled_honeypot_looks_like_success_and_hands_nothing_on(): void {
		$response = $this->endpoint()->handle(
			$this->post(
				array(
					'email'                     => 'bot@example.test',
					SignupForm::FIELD_HONEYPOT => 'https://spam.example',
				)
			)
		);

		self::assertSame( 303, $response->get_status() );
		self::assertSame( self::SUCCESS_URL . '?code=101', $response->get_headers()['Location'] ?? null );
		self::assertSame( array(), $this->signups );
	}

	public function test_a_form_whose_settings_were_changed_is_refused(): void {
		$request = $this->post( array( 'email' => 'shopper@example.test' ) );
		$body    = $request->get_body_params();
		$body[ SignupForm::FIELD_FORM ] = base64_encode(
			(string) json_encode(
				array(
					'language'    => 'et',
					'success_url' => 'https://evil.example/',
					'failure_url' => 'https://evil.example/',
					'fields'      => array(),
				)
			)
		);
		$request->set_body_params( $body );

		$response = $this->endpoint()->handle( $request );

		self::assertSame( 303, $response->get_status() );
		self::assertSame( 'https://shop.example/?code=' . SignupEndpoint::CODE_FAILED, $response->get_headers()['Location'] ?? null, 'No page this site signed: the store\'s front page.' );
		self::assertSame( array(), $this->signups );

		$request->set_header( 'Referer', 'https://shop.example/blog/post' );
		self::assertSame( 'https://shop.example/blog/post?code=' . SignupEndpoint::CODE_FAILED, $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null, 'The form\'s own page, when the browser names it.' );

		$request->set_header( 'Referer', 'https://evil.example/' );
		self::assertSame( 'https://shop.example/?code=' . SignupEndpoint::CODE_FAILED, $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null, 'Never another site.' );
	}

	public function test_a_store_without_a_smaily_account_answers_404_before_any_work(): void {
		$response = $this->endpoint( false )->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) );

		self::assertSame( 404, $response->get_status() );
		self::assertSame( array(), $this->signups );
		self::assertSame( array(), $this->transients, 'Not even a rate-limit counter.' );
	}

	public function test_a_request_that_is_not_from_the_store_s_own_pages_is_refused(): void {
		foreach ( array( 'cross-site', 'same-site', 'none' ) as $site ) {
			$request = $this->post( array( 'email' => 'shopper@example.test' ) );
			$request->set_header( 'Sec-Fetch-Site', $site );

			$response = $this->endpoint()->handle( $request );

			self::assertSame( 303, $response->get_status(), $site );
			self::assertSame( self::FAILURE_URL . '?code=' . SignupEndpoint::CODE_FAILED, $response->get_headers()['Location'] ?? null, $site );
			self::assertSame( 'no-store, private', $response->get_headers()['Cache-Control'] ?? null, $site );
		}
		self::assertSame( array(), $this->signups );
	}

	/**
	 * A browser that sends no Fetch Metadata (Safari before 16.4) still sends
	 * Origin on a form post; nothing at all is refused.
	 */
	public function test_without_fetch_metadata_the_origin_decides(): void {
		$cases = array(
			'the store'     => array( 'https://shop.example', true ),
			'another site'  => array( 'https://evil.example', false ),
			'another port'  => array( 'https://shop.example:8443', false ),
			'a null origin' => array( 'null', false ),
			'none'          => array( '', false ),
		);
		foreach ( $cases as $label => list( $origin, $handed_on ) ) {
			$this->signups = array();
			$request       = $this->post( array( 'email' => 'shopper@example.test' ), 'et', array(), '' );
			if ( $origin !== '' ) {
				$request->set_header( 'Origin', $origin );
			}

			$location = $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null;
			self::assertSame( $handed_on ? self::SUCCESS_URL . '?code=101' : self::FAILURE_URL . '?code=' . SignupEndpoint::CODE_FAILED, $location, $label );
			self::assertCount( $handed_on ? 1 : 0, $this->signups, $label );
		}
	}

	public function test_one_connection_address_is_limited_per_window(): void {
		$endpoint = $this->endpoint();
		for ( $i = 1; $i <= SignupEndpoint::RL_MAX_PER_IP; $i++ ) {
			self::assertSame( 303, $endpoint->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) )->get_status(), "Request {$i} is within the ceiling." );
		}

		$this->signups = array();
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.99';
		$response                        = $endpoint->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) );

		self::assertSame( 303, $response->get_status() );
		self::assertSame( self::FAILURE_URL . '?code=' . SignupEndpoint::CODE_FAILED, $response->get_headers()['Location'] ?? null, 'Back to the form\'s failure page, not a page of JSON.' );
		self::assertSame( array(), $this->signups, 'Nothing past the ceiling was handed on; a forwarding header opens no new window.' );

		$_SERVER['REMOTE_ADDR'] = '198.51.100.20';
		self::assertSame( 303, $endpoint->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) )->get_status(), 'Another address has its own window.' );
	}

	/**
	 * The site signs whatever a block, shortcode or widget renders — a
	 * Contributor's preview included — so the route itself drops the
	 * contact fields the plugin owns (CON-478 audit, S-L1).
	 */
	public function test_a_hidden_field_the_plugin_owns_on_the_contact_never_reaches_the_signup(): void {
		$this->endpoint()->handle(
			$this->post(
				array( 'email' => 'shopper@example.test' ),
				'et',
				array(
					'source'                    => 'footer',
					'smaily_rec_profiling'      => '1',
					'SMAILY_REC_ID'             => 'x',
					'Email'                     => 'victim@example.test',
					'language'                  => 'ru',
					'is_unsubscribed'           => '1',
					'welcome_automation_at'     => '2000-01-01 00:00:00',
					'abandoned_cart_purchased_at' => '2000-01-01 00:00:00',
					'welcome_coupon_code'       => 'FREE',
					'first_order_coupon_expires_at' => '2099-01-01',
				)
			)
		);

		self::assertSame( array( 'source' => 'footer' ), $this->signups[0][3] ?? null );
	}

	public function test_a_return_page_on_another_site_sends_the_shopper_back_to_the_form_s_page(): void {
		$request = $this->post( array( 'email' => 'shopper@example.test' ), 'et', array(), 'same-origin', 'https://evil.example/thanks', '/sorry' );
		$request->set_header( 'Referer', 'https://shop.example/newsletter' );

		self::assertSame( 'https://shop.example/newsletter?code=101', $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null );

		$request = $this->post( array( 'email' => 'not an address' ), 'et', array(), 'same-origin', 'https://evil.example/thanks', '/sorry' );
		self::assertSame( '/sorry?code=204', $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null, 'A page on the store itself is kept.' );

		$request = $this->post( array( 'email' => 'shopper@example.test' ), 'et', array(), 'same-origin', 'javascript:alert(1)', '/sorry' );
		self::assertSame( 'https://shop.example/?code=101', $this->endpoint()->handle( $request )->get_headers()['Location'] ?? null, 'No form page named: the front page.' );
	}

	public function test_every_answer_is_kept_by_no_shared_cache(): void {
		$answers = array(
			$this->endpoint()->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) ),
			$this->endpoint()->handle( $this->post( array( 'email' => 'not an address' ) ) ),
			$this->endpoint( false )->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) ),
		);

		foreach ( $answers as $answer ) {
			self::assertInstanceOf( WP_REST_Response::class, $answer );
			self::assertSame( 'no-store, private', $answer->get_headers()['Cache-Control'] ?? null );
		}
	}

	/**
	 * A form post as a store page sends it: the shopper's input plus the
	 * hidden inputs SignupForm prints.
	 *
	 * @param array<string, mixed>  $input
	 * @param array<string, string> $fields
	 */
	private function post( array $input, string $language = 'et', array $fields = array(), string $sec_fetch_site = 'same-origin', string $success_url = self::SUCCESS_URL, string $failure_url = self::FAILURE_URL ): WP_REST_Request {
		preg_match_all(
			'/<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"/',
			SignupForm::hidden_inputs( $language, $success_url, $failure_url, $fields ),
			$matches,
			PREG_SET_ORDER
		);
		$body = array();
		foreach ( $matches as $match ) {
			$body[ $match[1] ] = $match[2];
		}

		$request = new WP_REST_Request( 'POST', '/smaily-connect/v1/signup' );
		if ( $sec_fetch_site !== '' ) {
			$request->set_header( 'Sec-Fetch-Site', $sec_fetch_site );
		}
		$request->set_body_params( array_merge( $body, $input ) );
		return $request;
	}

	private function endpoint( bool $has_account = true ): SignupEndpoint {
		return new SignupEndpoint(
			static fn (): bool => $has_account,
			function ( string $email, string $name, string $language, array $fields ): bool {
				$this->signups[] = array( $email, $name, $language, $fields );
				return $this->sink_answer;
			}
		);
	}
}
