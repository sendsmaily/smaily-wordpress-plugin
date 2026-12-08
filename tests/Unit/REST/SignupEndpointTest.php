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

		self::assertSame( 400, $response->get_status() );
		self::assertArrayNotHasKey( 'Location', $response->get_headers() );
		self::assertSame( array(), $this->signups );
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

			self::assertSame( 403, $response->get_status(), $site );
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
			'the store'     => array( 'https://shop.example', 303 ),
			'another site'  => array( 'https://evil.example', 403 ),
			'another port'  => array( 'https://shop.example:8443', 403 ),
			'a null origin' => array( 'null', 403 ),
			'none'          => array( '', 403 ),
		);
		foreach ( $cases as $label => list( $origin, $status ) ) {
			$request = $this->post( array( 'email' => 'shopper@example.test' ), 'et', array(), '' );
			if ( $origin !== '' ) {
				$request->set_header( 'Origin', $origin );
			}

			self::assertSame( $status, $this->endpoint()->handle( $request )->get_status(), $label );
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

		self::assertSame( 429, $response->get_status() );
		self::assertSame( array(), $this->signups, 'Nothing past the ceiling was handed on; a forwarding header opens no new window.' );

		$_SERVER['REMOTE_ADDR'] = '198.51.100.20';
		self::assertSame( 303, $endpoint->handle( $this->post( array( 'email' => 'shopper@example.test' ) ) )->get_status(), 'Another address has its own window.' );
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
	private function post( array $input, string $language = 'et', array $fields = array(), string $sec_fetch_site = 'same-origin' ): WP_REST_Request {
		preg_match_all(
			'/<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"/',
			SignupForm::hidden_inputs( $language, self::SUCCESS_URL, self::FAILURE_URL, $fields ),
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
