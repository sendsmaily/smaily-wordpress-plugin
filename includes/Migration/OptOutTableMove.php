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

use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutStore;

/**
 * Copies `smly_plus_smaily_opt_outs` (keyed hash => time) and then
 * `smly_plus_smaily_suppressed` (keyed hash => true) into
 * `smly_plus_opt_out`, OptOutStore::CHUNK rows a statement, one option in
 * memory at a time, and deletes the two options only once every row is in.
 * A hash in both becomes one row with its time and the suppression flag
 * (the second upsert keeps the date and turns the flag on).
 *
 * Safe to run again: a row already in the table keeps its date and only
 * gains the flag (OptOutStore::upsert()), so a run after a partial copy adds
 * nothing twice. A failed statement leaves both options and returns false —
 * migration 016 then answers Migrator::DEFERRED, and OptOutMemory keeps
 * reading the options beside the table until a later update finishes. It
 * copies nothing while OptOutStore::ready() — the reader's own test — is
 * false, and answers false the same way.
 */
class OptOutTableMove {

	/** The migration that runs it. */
	public const VERSION = 16;

	/**
	 * @return bool False when the copy must be retried on the next update —
	 *              also while OptOutMemory cannot see the table, so the
	 *              options are never deleted before it reads the rows
	 *              (3.32.0 audit L1).
	 */
	public function run(): bool {
		Migrator::forget_schema_check();
		if ( ! OptOutStore::ready() ) {
			return false;
		}

		$ok = self::copy(
			OptOutMemory::OPTION,
			static fn ( $at ): ?array => (int) $at > 0 ? array( (int) $at, false ) : null
		);
		$ok = self::copy(
			OptOutMemory::OPTION_SUPPRESSED,
			static fn (): array => array( null, true )
		) && $ok;

		if ( ! $ok ) {
			return false;
		}

		delete_option( OptOutMemory::OPTION );
		delete_option( OptOutMemory::OPTION_SUPPRESSED );

		return true;
	}

	/**
	 * Upsert one option's hashes, CHUNK at a time.
	 *
	 * @param callable(mixed): (array{0: int|null, 1: bool}|null) $row The row of an entry's value; null skips it.
	 *
	 * @return bool False when a statement failed.
	 */
	private static function copy( string $option, callable $row ): bool {
		$ok    = true;
		$piece = array();
		$map   = OptOutMemory::map( $option );

		foreach ( $map as $hash => $value ) {
			$entry = self::is_hash( $hash ) ? $row( $value ) : null;
			if ( $entry === null ) {
				continue;
			}
			$piece[ $hash ] = $entry;
			if ( count( $piece ) === OptOutStore::CHUNK ) {
				$ok    = OptOutStore::upsert( $piece ) && $ok;
				$piece = array();
			}
		}
		unset( $map );
		if ( $piece !== array() ) {
			$ok = OptOutStore::upsert( $piece ) && $ok;
		}

		return $ok;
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
