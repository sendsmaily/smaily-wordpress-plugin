<?php
/**
 * Test-support helper — reads and seeds the opt-out table (CON-523).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Support;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\OptOutStore;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- test reads and seeds of the plugin's own table (OptOutStore::table()).

/**
 * The table's rows as the tests check them, and the keyed hash
 * OptOutMemory files an address under — one copy for every opt-out test.
 */
final class OptOutRows {

	/** The keyed hash of an address, as OptOutMemory::key() builds it. */
	public static function key( string $email ): string {
		return md5( wp_hash( strtolower( trim( $email ) ) ) );
	}

	/**
	 * One column of every row.
	 *
	 * @return array<int, string|null>
	 */
	public static function column( string $column ): array {
		global $wpdb;

		return $wpdb->get_col( "SELECT {$column} FROM " . OptOutStore::table() );
	}

	/**
	 * The address's row as the database returns it: [opted_out_at, suppressed].
	 *
	 * @return array{0: string|null, 1: string}|null
	 */
	public static function of( string $email ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT opted_out_at, suppressed FROM ' . OptOutStore::table() . ' WHERE address_hash = %s', self::key( $email ) ),
			ARRAY_N
		);

		return is_array( $row ) ? array( $row[0], (string) $row[1] ) : null;
	}

	/**
	 * Every row, keyed hash => [time or null, suppressed 0|1].
	 *
	 * @return array<string, array{0: int|null, 1: int}>
	 */
	public static function all(): array {
		global $wpdb;
		$rows = array();
		foreach ( (array) $wpdb->get_results( 'SELECT address_hash, opted_out_at, suppressed FROM ' . OptOutStore::table(), ARRAY_A ) as $row ) {
			$rows[ (string) $row['address_hash'] ] = array( $row['opted_out_at'] === null ? null : (int) $row['opted_out_at'], (int) $row['suppressed'] );
		}

		return $rows;
	}

	public static function count(): int {
		global $wpdb;

		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . OptOutStore::table() );
	}

	/**
	 * Insert rows straight into the table, 5,000 a statement.
	 *
	 * @param array<string, array{0: int|null, 1: bool}> $rows Keyed hash => [time or null, suppressed].
	 */
	public static function insert( array $rows ): void {
		global $wpdb;
		foreach ( array_chunk( $rows, 5000, true ) as $chunk ) {
			$values = array();
			foreach ( $chunk as $hash => $row ) {
				$values[] = $wpdb->prepare( '(%s, ', $hash ) . ( $row[0] === null ? 'NULL' : (int) $row[0] ) . ', ' . ( $row[1] ? 1 : 0 ) . ')';
			}
			$wpdb->query( 'INSERT INTO ' . OptOutStore::table() . ' (address_hash, opted_out_at, suppressed) VALUES ' . implode( ', ', $values ) );
		}
	}
}
