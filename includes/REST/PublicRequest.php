<?php
/**
 * Request checks and answers the public storefront form routes share.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;

/**
 * What the newsletter signup (SignupEndpoint) and the back-in-stock route
 * (StockAlertEndpoint) both do with a post from a cached storefront page:
 * check it came from the store's own pages, read its fields, check an
 * address, and answer with `Cache-Control: no-store, private`. Each route
 * keeps its own guards, limits and answers; this holds the shared rules.
 */
final class PublicRequest {

	/** The longest address either route takes. */
	public const EMAIL_MAX_LENGTH = 254;

	/** Every answer of a public route: never kept by a cache. */
	public const CACHE_CONTROL = 'no-store, private';

	/**
	 * A browser marks a request from the store's own page `same-origin`. One
	 * that sends no Fetch Metadata still sends `Origin` on a post.
	 */
	public static function from_own_pages( WP_REST_Request $request ): bool {
		$site = (string) $request->get_header( 'sec_fetch_site' );
		if ( $site !== '' ) {
			return $site === 'same-origin';
		}

		$origin = (string) $request->get_header( 'origin' );
		return $origin !== '' && $origin === self::store_origin();
	}

	/** One valid address of at most EMAIL_MAX_LENGTH characters. */
	public static function is_address( string $email ): bool {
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
	public static function text( array $body, string $key ): string {
		return isset( $body[ $key ] ) && is_string( $body[ $key ] ) ? $body[ $key ] : '';
	}

	/** `{ok: false, error}` with the status. */
	public static function refuse( string $error, int $status ): WP_REST_Response {
		return self::respond(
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
	public static function respond( ?array $body, int $status ): WP_REST_Response {
		$response = new WP_REST_Response( $body, $status );
		$response->header( 'Cache-Control', self::CACHE_CONTROL );
		return $response;
	}

	private static function store_origin(): string {
		$home = wp_parse_url( home_url() );
		if ( ! is_array( $home ) || ! isset( $home['scheme'], $home['host'] ) ) {
			return '';
		}

		return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	}

	private function __construct() {
		// Static-only.
	}
}
