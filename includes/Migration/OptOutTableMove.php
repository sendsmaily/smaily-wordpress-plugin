<?php
/**
 * Schema migration 016: move the CON-520 opt-out options into the table
 * (CON-523).
 *
 * @package Smaily\Connect\Migration
 */

declare(strict_types=1);

namespace Smaily\Connect\Migration;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutStore;

/**
 * Copies `smly_plus_smaily_opt_outs` (keyed hash => time) and
 * `smly_plus_smaily_suppressed` (keyed hash => true) into
 * `smly_plus_opt_out`, OptOutStore::CHUNK rows a statement, and deletes the
 * two options only once every row is in. A hash in both options becomes one
 * row with its time and the suppression flag.
 *
 * Safe to run again: a row already in the table keeps its date and only
 * gains the flag (OptOutStore::upsert()), so a run after a partial copy adds
 * nothing twice. A failed statement leaves both options and returns false —
 * migration 016 then answers Migrator::DEFERRED, and OptOutMemory keeps
 * reading the options beside the table until a later update finishes.
 */
class OptOutTableMove {

	/**
	 * @return bool False when the copy must be retried on the next update.
	 */
	public function run(): bool {
		$rows = array();

		foreach ( self::option( OptOutMemory::OPTION ) as $hash => $at ) {
			if ( self::is_hash( $hash ) && (int) $at > 0 ) {
				$rows[ $hash ] = array( (int) $at, false );
			}
		}
		foreach ( array_keys( self::option( OptOutMemory::OPTION_SUPPRESSED ) ) as $hash ) {
			if ( self::is_hash( $hash ) ) {
				$rows[ $hash ] = array( $rows[ $hash ][0] ?? null, true );
			}
		}

		if ( $rows !== array() && ! OptOutStore::upsert( $rows ) ) {
			return false;
		}

		delete_option( OptOutMemory::OPTION );
		delete_option( OptOutMemory::OPTION_SUPPRESSED );

		return true;
	}

	/**
	 * @return array<mixed, mixed>
	 */
	private static function option( string $name ): array {
		$value = get_option( $name, array() );

		return is_array( $value ) ? $value : array();
	}

	/**
	 * Only the keyed hashes OptOutMemory writes (md5 hex).
	 *
	 * @param mixed $hash
	 *
	 * @phpstan-assert-if-true string $hash
	 */
	private static function is_hash( $hash ): bool {
		return is_string( $hash ) && preg_match( '/^[0-9a-f]{32}$/', $hash ) === 1;
	}
}
