<?php
/**
 * Public back-in-stock route: GET and POST /wp-json/smaily-connect/v1/stock-alert.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\Integrations\WooCommerce\StockAlertButton;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Support\DebugLog;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The route `sc-stock-alert.js` uses (CON-360, contract §6c rule 4): the
 * browser posts here and the server queues the §6c item; the engine key
 * never reaches the browser. Both answers are `{html}`, built and escaped by
 * StockAlertButton.
 *
 * GET `?product=<id>` — the shopper's state for the product's container:
 * the button, the guest form, "You will be notified" with a cancel, or ''.
 *
 * POST (form fields `product`, `action` request|cancel, and for a guest
 * `email`, the honeypot and the page's `language` — CON-515) — a request
 * or a cancel:
 *   - a logged-in shopper (the `logged_in` auth cookie, validated here; never
 *     an email or an id from the request) gets their real new state;
 *   - a guest gets ONE answer, the same status, body and text, for every
 *     outcome (rule 4): queued, honeypot filled, invalid address, over a
 *     store limit (per connection address or per typed address), a product
 *     that cannot be asked about, a post from another site. It is given at once,
 *     after the queue write and before the engine sees anything.
 *
 * Guards, in order:
 *   1. the feature off (switch or a connection the plugin may not send on)
 *      answers a bare 404 before any work;
 *   2. limits (RequestThrottle, fixed windows): a guest per connection
 *      address (REMOTE_ADDR only) and per typed address (a keyed hash of
 *      it), a logged-in shopper per login session; reads per address;
 *   3. a read another site makes (`Sec-Fetch-Site: cross-site`/`same-site`)
 *      gets '' — WordPress sends credentialed CORS headers for any origin;
 *      a post must come from the store's own pages (PublicRequest, as
 *      SignupEndpoint);
 *   4. a filled honeypot is dropped silently.
 * No nonce: the product page is served from full-page caches. Every answer
 * carries `Cache-Control: no-store, private`. Nothing here logs an address,
 * a customer id or a product id; a limit that trips logs its name only.
 */
class StockAlertEndpoint {

	/** Neutral name — no tracker word a blocker list matches (F3-41). */
	public const ROUTE = '/stock-alert';

	/** Reads per connection address per minute — one per product page view. */
	public const RL_READS_PER_IP = 120;

	/** §6c rule 4: guest requests per connection address per hour. */
	public const RL_GUEST_PER_IP = 10;

	/** §6c rule 4: guest requests per typed address per hour. */
	public const RL_GUEST_PER_ADDRESS = 3;

	/** Logged-in requests and cancels per login session per hour. */
	public const RL_PER_SESSION = 20;

	private StockAlerts $alerts;

	private StockAlertButton $button;

	public function __construct( StockAlerts $alerts, StockAlertButton $button ) {
		$this->alerts = $alerts;
		$this->button = $button;
	}

	public function register(): void {
		register_rest_route(
			Constants::REST_NAMESPACE,
			self::ROUTE,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'state' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'submit' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	public function state( WP_REST_Request $request ): WP_REST_Response {
		if ( ! $this->alerts->enabled() ) {
			return PublicRequest::refuse( 'not_found', 404 );
		}

		if ( $this->over_limit( 'reads_per_connection', 'smly_stock_rl_read_' . md5( RequestThrottle::client_ip() ), self::RL_READS_PER_IP, MINUTE_IN_SECONDS ) ) {
			return PublicRequest::refuse( 'rate_limited', 429 );
		}

		$site = (string) $request->get_header( 'sec_fetch_site' );
		if ( 'cross-site' === $site || 'same-site' === $site ) {
			return $this->html( '' );
		}

		$product = $this->alerts->askable( (int) $request->get_param( 'product' ) );
		if ( $product === null ) {
			return $this->html( '' );
		}

		return $this->html( $this->button->html( $this->alerts->state( $this->logged_in_user_id(), $product ), $product ) );
	}

	public function submit( WP_REST_Request $request ): WP_REST_Response {
		if ( ! $this->alerts->enabled() ) {
			return PublicRequest::refuse( 'not_found', 404 );
		}

		$body    = $request->get_body_params();
		$user_id = $this->logged_in_user_id();

		return $user_id > 0
			? $this->submit_logged_in( $request, $body, $user_id )
			: $this->submit_guest( $request, $body );
	}

	/**
	 * @param array<string, mixed> $body
	 */
	private function submit_logged_in( WP_REST_Request $request, array $body, int $user_id ): WP_REST_Response {
		if ( $this->over_limit( 'per_login_session', 'smly_stock_rl_session_' . md5( $this->session_token() . '|' . $user_id ), self::RL_PER_SESSION, HOUR_IN_SECONDS ) ) {
			return PublicRequest::refuse( 'rate_limited', 429 );
		}

		if ( ! PublicRequest::from_own_pages( $request ) ) {
			return PublicRequest::refuse( 'forbidden', 403 );
		}

		$product = $this->alerts->askable( (int) PublicRequest::text( $body, 'product' ) );
		if ( $product === null ) {
			return $this->html( '' );
		}

		if ( PublicRequest::text( $body, 'action' ) === 'cancel' ) {
			$this->alerts->cancel( $user_id, (int) $product->get_id(), StockAlerts::SOURCE_PRODUCT_PAGE );
		} else {
			$this->alerts->request( $user_id, $product );
		}

		// The shopper's own real state after the change (rule 4).
		return $this->html( $this->button->html( $this->alerts->state( $user_id, $product ), $product ) );
	}

	/**
	 * Every way through answers with neutral(): only the queue write differs.
	 *
	 * @param array<string, mixed> $body
	 */
	private function submit_guest( WP_REST_Request $request, array $body ): WP_REST_Response {
		if ( $this->over_limit( 'guests_per_connection', 'smly_stock_rl_guest_' . md5( RequestThrottle::client_ip() ), self::RL_GUEST_PER_IP, HOUR_IN_SECONDS ) ) {
			return $this->neutral();
		}

		if ( ! PublicRequest::from_own_pages( $request ) || PublicRequest::text( $body, StockAlertButton::HONEYPOT_FIELD ) !== '' || PublicRequest::text( $body, 'action' ) !== 'request' ) {
			return $this->neutral();
		}

		$email = trim( PublicRequest::text( $body, 'email' ) );
		if ( ! PublicRequest::is_address( $email ) ) {
			return $this->neutral();
		}

		// A keyed hash, never the address, names the counter.
		if ( $this->over_limit( 'guests_per_typed_address', 'smly_stock_rl_addr_' . md5( wp_hash( strtolower( $email ) ) ), self::RL_GUEST_PER_ADDRESS, HOUR_IN_SECONDS ) ) {
			return $this->neutral();
		}

		$product = $this->alerts->askable( (int) PublicRequest::text( $body, 'product' ) );
		if ( $product !== null ) {
			$this->alerts->request_guest( $email, $product, PublicRequest::text( $body, 'language' ) );
		}

		return $this->neutral();
	}

	/**
	 * RequestThrottle::exceeded(), with a trace: the first request over a
	 * limit in its window writes one debug line naming the limit — never an
	 * address, an IP or a user id. A guest over a limit gets the neutral
	 * answer, so without it a store whose shoppers share one connection
	 * address behind a proxy could not see why requests vanish.
	 */
	private function over_limit( string $limit, string $counter, int $max, int $window_seconds ): bool {
		if ( ! RequestThrottle::exceeded( $counter, $max, $window_seconds ) ) {
			return false;
		}

		$logged = 'smly_stock_rl_logged_' . $limit;
		if ( false === get_transient( $logged ) ) {
			set_transient( $logged, 1, $window_seconds );
			DebugLog::write( sprintf( '[smaily-connect stock-alert] limit_reached limit=%s max=%d window=%ds; requests over it are dropped (logged once per window)', $limit, $max, $window_seconds ) );
		}
		return true;
	}

	/**
	 * The logged-in shopper from the `logged_in` auth cookie, 0 for a guest.
	 * The REST dispatch never authenticates this public route. Protected so
	 * tests can double it.
	 */
	protected function logged_in_user_id(): int {
		return (int) wp_validate_auth_cookie( '', 'logged_in' );
	}

	/** The login session's token from the `logged_in` cookie. Protected for tests. */
	protected function session_token(): string {
		$cookie = wp_parse_auth_cookie( '', 'logged_in' );
		return is_array( $cookie ) ? (string) $cookie['token'] : '';
	}

	private function neutral(): WP_REST_Response {
		return $this->html( $this->button->guest_answer() );
	}

	private function html( string $html ): WP_REST_Response {
		return PublicRequest::respond( array( 'html' => $html ), 200 );
	}
}
