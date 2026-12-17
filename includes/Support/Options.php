<?php
/**
 * Read an option past this request's object cache.
 *
 * @package Smaily\Connect\Support
 */

declare(strict_types=1);

namespace Smaily\Connect\Support;

defined( 'ABSPATH' ) || exit;

/**
 * An option another process may have written since this request read it:
 * a one-time marker decided under a lock, a lock row lost to another
 * request. WordPress keeps the first read — the value, or the name in
 * `notoptions` when it was absent — for the rest of the request.
 */
final class Options {

	/** Drop the request's cached value of an option, and its cached absence. */
	public static function forget_cached( string $name ): void {
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * The option as the database holds it now.
	 *
	 * @phpstan-impure
	 *
	 * @param mixed $default_value What an absent option reads as.
	 * @return mixed
	 */
	public static function read_fresh( string $name, $default_value = false ) {
		self::forget_cached( $name );

		return get_option( $name, $default_value );
	}
}
