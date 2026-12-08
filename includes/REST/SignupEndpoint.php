<?php
/**
 * Public newsletter signup: POST /wp-json/smaily-connect/v1/signup.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\Smaily\SignupForm;
use Smaily\Connect\Support\ContactLanguageResolver;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The route the store's newsletter forms post to (CON-478) — the block, the
 * shortcode, the classic widget and the Elementor widget. They used to post
 * straight to Smaily's opt-in address, each starting a workflow of its own,
 * and the store never saw the signup. Through this route a signup subscribes
 * the contact in Smaily and starts the store's one welcome email
 * (HookHandler::enqueue_form_signup()), whatever the contact sync setting.
 *
 * A plain HTML form post, no script: every answer past the guards is a 303
 * back to the form's success or failure page with the `code` the forms read
 * since they posted to Smaily — 101 for a signup, 204 for an address that is
 * not one (Smaily's codes), CODE_FAILED when the signup could not be queued.
 *
 * Guards, in order:
 *   1. a store without a Smaily account answers a bare 404 before any work;
 *   2. a per-address rate limit (RequestThrottle, REMOTE_ADDR only);
 *   3. only the store's own pages: `Sec-Fetch-Site: same-origin`, or — from
 *      a browser that sends no Fetch Metadata — an `Origin` that is the
 *      store's own; anything else is a 403;
 *   4. only the settings this site signed (SignupForm): a changed language,
 *      return page or hidden field is a 400 — so a request can neither add
 *      a contact field nor send the shopper to another site;
 *   5. a filled honeypot answers like a signup and queues nothing;
 *   6. one valid address of at most 254 characters, else code 204.
 * No nonce: the forms are served from full-page caches. Every answer carries
 * `Cache-Control: no-store, private`. Nothing here logs or stores the address
 * beyond the queue rows the signup writes.
 */
class SignupEndpoint {

	/** Neutral name — no tracker word a blocker list matches (F3-41). */
	public const ROUTE = '/signup';

	/** Rate-limit fixed window, seconds. */
	public const RL_WINDOW_SECONDS = 60;

	/** Signups per connection address per window — a shopper sends one. */
	public const RL_MAX_PER_IP = 5;

	/** The code the forms read for a signup, as Smaily's opt-in answered it. */
	public const CODE_SUBSCRIBED = 101;

	/** The code for an address that is not one, as Smaily's opt-in answered it. */
	public const CODE_INVALID_EMAIL = 204;

	/** The plugin's own code: the signup could not be queued. */
	public const CODE_FAILED = 500;

	private const EMAIL_MAX_LENGTH = 254;

	private const NAME_MAX_LENGTH = 255;

	private const CACHE_CONTROL = 'no-store, private';

	/** @var callable(): bool */
	private $has_account;

	/** @var callable(string, string, string, array<string, string>): bool */
	private $signup;

	/**
	 * @param callable(): bool                                          $has_account Whether the store has a Smaily account.
	 * @param callable(string, string, string, array<string, string>): bool $signup  Queues a signup (address, name,
	 *                                                                               language, fields); false when it could not.
	 */
	public function __construct( callable $has_account, callable $signup ) {
		$this->has_account = $has_account;
		$this->signup      = $signup;
	}

	public function register(): void {
		register_rest_route(
			Constants::REST_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function handle( WP_REST_Request $request ): WP_REST_Response {
		if ( ! ( $this->has_account )() ) {
			return $this->refuse( 'not_found', 404 );
		}

		if ( RequestThrottle::exceeded( 'smly_signup_rl_ip_' . md5( RequestThrottle::client_ip() ), self::RL_MAX_PER_IP, self::RL_WINDOW_SECONDS ) ) {
			return $this->refuse( 'rate_limited', 429 );
		}

		if ( ! $this->from_own_pages( $request ) ) {
			return $this->refuse( 'forbidden', 403 );
		}

		$body = $request->get_body_params();
		$form = SignupForm::read( self::text( $body, SignupForm::FIELD_FORM ), self::text( $body, SignupForm::FIELD_SIGNATURE ) );
		if ( $form === null ) {
			return $this->refuse( 'invalid_form', 400 );
		}

		if ( self::text( $body, SignupForm::FIELD_HONEYPOT ) !== '' ) {
			return $this->back( $form['success_url'], self::CODE_SUBSCRIBED );
		}

		$email = trim( self::text( $body, 'email' ) );
		if ( ! self::is_address( $email ) ) {
			return $this->back( $form['failure_url'], self::CODE_INVALID_EMAIL );
		}

		$name   = mb_substr( sanitize_text_field( self::text( $body, 'name' ) ), 0, self::NAME_MAX_LENGTH );
		$queued = ( $this->signup )( $email, $name, ContactLanguageResolver::normalize( $form['language'] ), $form['fields'] );

		return $queued
			? $this->back( $form['success_url'], self::CODE_SUBSCRIBED )
			: $this->back( $form['failure_url'], self::CODE_FAILED );
	}

	/**
	 * A browser marks a request from the store's own page `same-origin`. One
	 * that sends no Fetch Metadata still sends `Origin` on a form post.
	 */
	private function from_own_pages( WP_REST_Request $request ): bool {
		$site = (string) $request->get_header( 'sec_fetch_site' );
		if ( $site !== '' ) {
			return $site === 'same-origin';
		}

		$origin = (string) $request->get_header( 'origin' );
		return $origin !== '' && $origin === self::store_origin();
	}

	private static function store_origin(): string {
		$home = wp_parse_url( home_url() );
		if ( ! is_array( $home ) || ! isset( $home['scheme'], $home['host'] ) ) {
			return '';
		}

		return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	}

	private static function is_address( string $email ): bool {
		return $email !== ''
			&& strlen( $email ) <= self::EMAIL_MAX_LENGTH
			&& filter_var( $email, FILTER_VALIDATE_EMAIL ) !== false
			&& is_email( $email ) !== false;
	}

	/**
	 * A posted value as text; '' when it is missing or not a single value.
	 * The REST server has unslashed the body already.
	 *
	 * @param array<string, mixed> $body
	 */
	private static function text( array $body, string $key ): string {
		return isset( $body[ $key ] ) && is_string( $body[ $key ] ) ? $body[ $key ] : '';
	}

	/** Back to the form's page with the code it reads. */
	private function back( string $url, int $code ): WP_REST_Response {
		$url = esc_url_raw( $url );
		if ( $url === '' ) {
			$url = home_url( '/' );
		}

		$response = $this->respond( null, 303 );
		$response->header( 'Location', add_query_arg( 'code', (string) $code, $url ) );
		return $response;
	}

	private function refuse( string $error, int $status ): WP_REST_Response {
		return $this->respond(
			array(
				'ok'    => false,
				'error' => $error,
			),
			$status
		);
	}

	/**
	 * @param array<string, mixed>|null $body
	 */
	private function respond( ?array $body, int $status ): WP_REST_Response {
		$response = new WP_REST_Response( $body, $status );
		$response->header( 'Cache-Control', self::CACHE_CONTROL );
		return $response;
	}
}
