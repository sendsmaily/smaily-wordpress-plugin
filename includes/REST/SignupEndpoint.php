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
use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Smaily\AutomationMarker;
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
 * A plain HTML form post, no script: every answer past the account check is
 * a 303 back to the form's success or failure page with the `code` the forms
 * read since they posted to Smaily — 101 for a signup, 204 for an address
 * that is not one (Smaily's codes), CODE_FAILED for a signup that was refused
 * or could not be queued (any code but 101 reads as a failure). A return
 * page must be on the store (wp_validate_redirect(), so the
 * `allowed_redirect_hosts` filter can add a merchant's other domain); else,
 * and for a form whose settings this site did not sign, the shopper goes back
 * to the form's own page (the request's Referer, on the store), else the
 * front page.
 *
 * Guards, in order:
 *   1. a store without a Smaily account answers a bare 404 before any work;
 *   2. a per-address rate limit (RequestThrottle, REMOTE_ADDR only, a fixed
 *      window);
 *   3. only the store's own pages: `Sec-Fetch-Site: same-origin`, or — from
 *      a browser that sends no Fetch Metadata — an `Origin` that is the
 *      store's own;
 *   4. only the settings this site signed (SignupForm), so a request cannot
 *      change the language, the return pages or the hidden fields. The site
 *      signs whatever a block, shortcode or widget renders — a Contributor's
 *      preview included — so the route also drops every hidden field the
 *      plugin owns on the contact (merchant_fields(), compared lower-cased)
 *      and keeps the return pages on the store;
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

	/** Every contact field whose name starts so is the plugin's own (`smaily_rec_profiling`, …). */
	private const RESERVED_FIELD_PREFIX = 'smaily_rec_';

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

		// Read first, decided third: a refusal before it still returns the
		// shopper to the failure page this site signed.
		$body      = $request->get_body_params();
		$form      = SignupForm::read( self::text( $body, SignupForm::FIELD_FORM ), self::text( $body, SignupForm::FIELD_SIGNATURE ) );
		$form_page = self::form_page( $request );
		$failure   = $form === null ? $form_page : $form['failure_url'];

		if ( RequestThrottle::exceeded( 'smly_signup_rl_ip_' . md5( RequestThrottle::client_ip() ), self::RL_MAX_PER_IP, self::RL_WINDOW_SECONDS ) ) {
			return $this->back( $failure, $form_page, self::CODE_FAILED );
		}

		if ( ! $this->from_own_pages( $request ) || $form === null ) {
			return $this->back( $failure, $form_page, self::CODE_FAILED );
		}

		if ( self::text( $body, SignupForm::FIELD_HONEYPOT ) !== '' ) {
			return $this->back( $form['success_url'], $form_page, self::CODE_SUBSCRIBED );
		}

		$email = trim( self::text( $body, 'email' ) );
		if ( ! self::is_address( $email ) ) {
			return $this->back( $form['failure_url'], $form_page, self::CODE_INVALID_EMAIL );
		}

		$name   = mb_substr( sanitize_text_field( self::text( $body, 'name' ) ), 0, self::NAME_MAX_LENGTH );
		$queued = ( $this->signup )( $email, $name, ContactLanguageResolver::normalize( $form['language'] ), self::merchant_fields( $form['fields'] ) );

		return $queued
			? $this->back( $form['success_url'], $form_page, self::CODE_SUBSCRIBED )
			: $this->back( $form['failure_url'], $form_page, self::CODE_FAILED );
	}

	/**
	 * The merchant's hidden fields without the ones the plugin owns on the
	 * contact: the address, its language and subscription status, every
	 * `smaily_rec_*` field (the profiling objection among them), the
	 * automations' date markers — workflow exit conditions — and their
	 * discount code fields.
	 *
	 * @param array<string, string> $fields
	 *
	 * @return array<string, string>
	 */
	private static function merchant_fields( array $fields ): array {
		$reserved = array( 'email', 'language', 'is_unsubscribed', AutomationMarker::FIELD_ABANDONED_CART_PURCHASED );
		foreach ( AutomationDiscount::FIELDS as $trigger => $names ) {
			$reserved[] = AutomationMarker::field( $trigger );
			$reserved   = array_merge( $reserved, $names );
		}

		foreach ( array_keys( $fields ) as $name ) {
			$key = strtolower( trim( (string) $name ) );
			if ( in_array( $key, $reserved, true ) || strpos( $key, self::RESERVED_FIELD_PREFIX ) === 0 ) {
				unset( $fields[ $name ] );
			}
		}

		return $fields;
	}

	/** The page the form was posted from — the Referer, when it is on the store — else the front page. */
	private static function form_page( WP_REST_Request $request ): string {
		$page = wp_validate_redirect( esc_url_raw( (string) $request->get_header( 'referer' ) ), '' );

		return $page !== '' ? $page : home_url( '/' );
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

	/** Back to the form's return page with the code it reads; to $form_page when that page is not on the store. */
	private function back( string $url, string $form_page, int $code ): WP_REST_Response {
		$url = wp_validate_redirect( esc_url_raw( $url ), '' );
		if ( $url === '' ) {
			$url = $form_page;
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
