<?php
/**
 * Fixed-window request counters for the public storefront routes.
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

/**
 * The throttle the public routes share — the browse relay (BeaconEndpoint),
 * the storefront recommendations (RecommendationsEndpoint), the landing
 * capture (LandEndpoint), the newsletter signup (SignupEndpoint) — and the
 * onboarding start and the newsletter forms' discount codes. Each caller
 * keeps its own counter keys and ceilings; this holds the counting and the
 * one address a client cannot choose.
 */
final class RequestThrottle {

	/**
	 * Increment a fixed-window counter; true once it exceeds $max. The window
	 * starts with its first hit and ends $window_seconds later, whatever comes
	 * in between: the transient keeps the count and the window's start, and
	 * every write keeps the expiry the window began with. Re-arming it on each
	 * hit let a trickle of requests keep a full bucket closed for good
	 * (CON-478 audit). A bare count an older version stored starts a new
	 * window. Transients aren't atomic, so the count is approximate — fine
	 * for rate-limiting.
	 */
	public static function exceeded( string $key, int $max, int $window_seconds ): bool {
		$now    = time();
		$stored = get_transient( $key );
		$start  = is_array( $stored ) ? (int) ( $stored['start'] ?? 0 ) : 0;
		$count  = is_array( $stored ) ? (int) ( $stored['count'] ?? 0 ) : 0;
		if ( $start <= 0 || $start > $now || $start + $window_seconds <= $now ) {
			$start = $now;
			$count = 0;
		}

		++$count;
		set_transient(
			$key,
			array(
				'count' => $count,
				'start' => $start,
			),
			max( 1, $start + $window_seconds - $now )
		);
		return $count > $max;
	}

	/**
	 * REMOTE_ADDR only — X-Forwarded-For (and X-Real-IP, Forwarded, Client-IP)
	 * is attacker-spoofable, so trusting it would let one client masquerade as
	 * many IPs and defeat the throttle. A forwarding header counts only where
	 * the web server itself is configured to trust it and rewrites REMOTE_ADDR
	 * from it (e.g. nginx `real_ip`, Apache `mod_remoteip`). '' when the
	 * address is missing or not an IP — callers then use one shared bucket.
	 */
	public static function client_ip(): string {
		if ( ! isset( $_SERVER['REMOTE_ADDR'] ) ) {
			return '';
		}
		$raw = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		$ip  = filter_var( $raw, FILTER_VALIDATE_IP );
		return is_string( $ip ) ? $ip : '';
	}

	private function __construct() {
		// Static-only.
	}
}
