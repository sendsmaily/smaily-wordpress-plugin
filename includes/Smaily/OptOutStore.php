<?php
/**
 * The table behind OptOutMemory (CON-523).
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Custom plugin table: the interpolated name is $wpdb->prefix + a class constant; every value goes through $wpdb->prepare(), the batched statements' %s / %d placeholders built per row beside their arguments. One primary-key row per read; object cache N/A for a write-through record.

use Smaily\Connect\DB\Migrator;

/**
 * Rows of `smly_plus_opt_out` (migration 015): one per address the store
 * keeps out of Smaily without a WP user — keyed hash, the time the store
 * read the unsubscribe or delete (NULL after an erasure) and the
 * suppression flag an erasure leaves. Only OptOutMemory calls it, and only
 * once ready() is true; before that OptOutMemory keeps the CON-520
 * options, and no query names the table.
 */
final class OptOutStore {

	public const TABLE_SUFFIX = 'smly_plus_opt_out';

	/** The migration that creates the table. */
	public const SCHEMA_VERSION = 15;

	/** Rows per INSERT or DELETE statement, so a 10,000-row page is not one giant statement. */
	public const CHUNK = 2000;

	/** Whether the update reached migration 015 and the table is there (Migrator::table_ready()). */
	public static function ready(): bool {
		return Migrator::table_ready( self::SCHEMA_VERSION, self::TABLE_SUFFIX );
	}

	/**
	 * The address's row, by its primary key.
	 *
	 * @return array{opted_out_at: int, suppressed: bool}|null|false Null when there is none,
	 *                                                                false when the read failed (3.32.0 audit L2).
	 */
	public static function row( string $hash ) {
		global $wpdb;
		$table = self::table();

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT opted_out_at, suppressed FROM {$table} WHERE address_hash = %s", $hash ),
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return (string) ( $wpdb->last_error ?? '' ) !== '' ? false : null;
		}

		return array(
			'opted_out_at' => (int) $row['opted_out_at'],
			'suppressed'   => (int) $row['suppressed'] === 1,
		);
	}

	/**
	 * Add rows. An existing row keeps its date (an address is remembered from
	 * the first time the store read it) and its suppression flag; a new date
	 * fills a NULL one, and suppressed only turns on.
	 *
	 * @param array<string, array{0: int|null, 1: bool}> $rows Keyed hash => [time or null, suppressed].
	 *
	 * @return bool False when a statement failed.
	 */
	public static function upsert( array $rows ): bool {
		$ok     = true;
		$values = array();
		$args   = array();

		foreach ( $rows as $hash => $row ) {
			$values[] = $row[0] === null ? '(%s, NULL, %d)' : '(%s, %d, %d)';
			$args[]   = (string) $hash;
			if ( $row[0] !== null ) {
				$args[] = $row[0];
			}
			$args[] = $row[1] ? 1 : 0;

			if ( count( $values ) === self::CHUNK ) {
				$ok     = self::insert( $values, $args ) && $ok;
				$values = array();
				$args   = array();
			}
		}
		if ( $values !== array() ) {
			$ok = self::insert( $values, $args ) && $ok;
		}

		return $ok;
	}

	/** An erasure: keep only the hash, on the suppression list, without a date. */
	public static function suppress( string $hash ): void {
		global $wpdb;
		$table = self::table();

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (address_hash, opted_out_at, suppressed) VALUES (%s, NULL, 1)
					ON DUPLICATE KEY UPDATE opted_out_at = NULL, suppressed = 1",
				$hash
			)
		);
	}

	/**
	 * Delete the rows of these hashes.
	 *
	 * @param string[] $hashes
	 *
	 * @return int The rows deleted.
	 */
	public static function delete( array $hashes ): int {
		global $wpdb;
		$table   = self::table();
		$deleted = 0;

		foreach ( array_chunk( array_values( array_unique( $hashes ) ), self::CHUNK ) as $chunk ) {
			$in       = implode( ', ', array_fill( 0, count( $chunk ), '%s' ) );
			$result   = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE address_hash IN ({$in})", ...$chunk ) );
			$deleted += is_int( $result ) ? $result : 0;
		}

		return $deleted;
	}

	/** The table's name on this site. */
	public static function table(): string {
		global $wpdb;

		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	/**
	 * One batched INSERT of upsert()'s rows.
	 *
	 * @param string[]               $values A placeholder group per row.
	 * @param array<int, int|string> $args   Their arguments, in order.
	 *
	 * @return bool False when the statement failed.
	 */
	private static function insert( array $values, array $args ): bool {
		global $wpdb;
		$table = self::table();

		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (address_hash, opted_out_at, suppressed) VALUES " . implode( ', ', $values ) . '
					ON DUPLICATE KEY UPDATE opted_out_at = COALESCE(opted_out_at, VALUES(opted_out_at)),
						suppressed = GREATEST(suppressed, VALUES(suppressed))',
				...$args
			)
		);

		return $result !== false;
	}
}
