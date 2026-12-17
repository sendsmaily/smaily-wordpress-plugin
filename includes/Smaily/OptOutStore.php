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

use Smaily\Connect\Constants;

/**
 * Rows of `smly_plus_opt_out` (migration 015): one per address the store
 * keeps out of Smaily without a WP user — keyed hash, the time the store
 * read the unsubscribe or delete (NULL after an erasure) and the
 * suppression flag an erasure leaves. Only OptOutMemory calls it, and only
 * once table_ready() is true; before that OptOutMemory keeps the CON-520
 * options, and no query names the table.
 */
final class OptOutStore {

	public const TABLE_SUFFIX = 'smly_plus_opt_out';

	/** The migration that creates the table. */
	public const SCHEMA_VERSION = 15;

	/** Rows per INSERT or DELETE statement, so a 10,000-row page is not one giant statement. */
	public const CHUNK = 500;

	/** Whether the table exists, read once a request; null = not read yet. */
	private static ?bool $table_present = null;

	/**
	 * Whether the update reached migration 015 and the table is there. A
	 * background job can run the new code before the update did (CON-282),
	 * and dbDelta() reports nothing, so a refused CREATE is recorded as
	 * applied (CON-291) — hence both checks.
	 */
	public static function table_ready(): bool {
		return (int) get_option( Constants::OPTION_SCHEMA_VERSION, 0 ) >= self::SCHEMA_VERSION && self::table_present() === true;
	}

	/** Read the table's presence again on the next check (Migrator::migrate(), tests). */
	public static function forget_table_check(): void {
		self::$table_present = null;
	}

	/**
	 * The address's row, by its primary key.
	 *
	 * @return array{opted_out_at: int, suppressed: bool}|null Null when there is none (or the read failed).
	 */
	public static function row( string $hash ): ?array {
		global $wpdb;
		$table = self::table();

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT opted_out_at, suppressed FROM {$table} WHERE address_hash = %s", $hash ),
			ARRAY_A
		);
		if ( ! is_array( $row ) ) {
			return null;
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
		global $wpdb;
		$table = self::table();
		$ok    = true;

		foreach ( array_chunk( $rows, self::CHUNK, true ) as $chunk ) {
			$values = array();
			$args   = array();
			foreach ( $chunk as $hash => $row ) {
				$values[] = $row[0] === null ? '(%s, NULL, %d)' : '(%s, %d, %d)';
				$args[]   = (string) $hash;
				if ( $row[0] !== null ) {
					$args[] = $row[0];
				}
				$args[] = $row[1] ? 1 : 0;
			}

			$result = $wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$table} (address_hash, opted_out_at, suppressed) VALUES " . implode( ', ', $values ) . '
						ON DUPLICATE KEY UPDATE opted_out_at = COALESCE(opted_out_at, VALUES(opted_out_at)),
							suppressed = GREATEST(suppressed, VALUES(suppressed))',
					...$args
				)
			);
			if ( $result === false ) {
				$ok = false;
			}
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

	/**
	 * Whether the table exists, read once a request; null when the database
	 * could not answer (not remembered — the next call asks again).
	 */
	private static function table_present(): ?bool {
		if ( self::$table_present !== null ) {
			return self::$table_present;
		}

		global $wpdb;
		$table = self::table();
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $found === null && (string) ( $wpdb->last_error ?? '' ) !== '' ) {
			return null;
		}
		self::$table_present = $found === $table;

		return self::$table_present;
	}

	private static function table(): string {
		global $wpdb;

		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
