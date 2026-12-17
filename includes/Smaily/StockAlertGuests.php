<?php
/**
 * A guest's back-in-stock requests on a store without Campaign Intelligence.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table: the interpolated name is $wpdb->prefix + a class constant; every value goes through $wpdb->prepare(). Object-cache is N/A for a write-through record.

use Smaily\Connect\DB\Migrator;

/**
 * Rows of `smly_plus_stock_alert_guest` (migration 017, CON-515): one per
 * (address, product) a guest asked to be told about, kept only after the
 * Flusher found the address subscribed in Smaily
 * (AutomationConsent::subscribed_refusal()). It is personal data: the
 * address is kept to send the email, and only until then — the Flusher
 * deletes the row once its email is done (StockAlertEmail::forget()); an
 * unanswered request closes after OPEN_DAYS and goes CLOSED_DAYS later
 * (prune(), the daily janitor). GdprHandler exports and erases the rows by
 * the address's keyed hash (OptOutMemory::key()).
 *
 * Callers check ready() first: before migration 017 no query names the
 * table.
 *
 * Not final: unit tests double it.
 */
class StockAlertGuests {

	public const TABLE_SUFFIX = 'smly_plus_stock_alert_guest';

	/** The migration that creates the table. */
	public const SCHEMA_VERSION = 17;

	public const STATE_OPEN      = 'open';
	public const STATE_RESTOCKED = 'restocked';
	public const STATE_CLOSED    = 'closed';

	/** An unanswered request closes this long after it was made (Erkki, 2026-12-17). */
	public const OPEN_DAYS = 90;

	/** A closed or restocked request is deleted this long after it closed. */
	public const CLOSED_DAYS = 30;

	/** Whether the update reached migration 017 and the table is there (Migrator::table_ready()). */
	public static function ready(): bool {
		return Migrator::table_ready( self::SCHEMA_VERSION, self::TABLE_SUFFIX );
	}

	/**
	 * Store (or reopen) the address's request for a product.
	 *
	 * @param string $language     The storefront language at the request, '' when none.
	 * @param string $requested_at UTC 'Y-m-d H:i:s'.
	 */
	public function open( string $email, int $product_id, string $language, string $requested_at ): bool {
		global $wpdb;
		$table = $this->table();

		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (address_hash, email, product_id, language, requested_at, state, closed_at)
					VALUES (%s, %s, %d, %s, %s, %s, NULL)
					ON DUPLICATE KEY UPDATE email = VALUES(email), language = VALUES(language),
						requested_at = VALUES(requested_at), state = VALUES(state), closed_at = NULL",
				OptOutMemory::key( $email ),
				trim( $email ),
				$product_id,
				$language,
				$requested_at,
				self::STATE_OPEN
			)
		);

		return $result !== false;
	}

	/** Whether the product has an open request. */
	public function has_open( int $product_id ): bool {
		global $wpdb;
		$table = $this->table();

		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND state = %s", $product_id, self::STATE_OPEN )
		) > 0;
	}

	/**
	 * The open requests for the product, oldest first.
	 *
	 * @return array<int, array{id: string, email: string, product_id: string, language: string, requested_at: string}>
	 */
	public function open_for_product( int $product_id ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, email, product_id, language, requested_at FROM {$table} WHERE product_id = %d AND state = %s ORDER BY id",
				$product_id,
				self::STATE_OPEN
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Close one open request as restocked. True only for the call that
	 * closed it, so a request gets one email however often its job runs.
	 *
	 * @param string $closed_at UTC 'Y-m-d H:i:s'.
	 */
	public function close_one_restocked( int $id, string $closed_at ): bool {
		global $wpdb;

		return (int) $wpdb->update(
			$this->table(),
			array(
				'state'     => self::STATE_RESTOCKED,
				'closed_at' => $closed_at,
			),
			array(
				'id'    => $id,
				'state' => self::STATE_OPEN,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		) === 1;
	}

	/**
	 * Close every open request for the product as restocked — the store's
	 * own email is switched off, so none goes out. Returns the rows closed.
	 *
	 * @param string $closed_at UTC 'Y-m-d H:i:s'.
	 */
	public function close_restocked( int $product_id, string $closed_at ): int {
		global $wpdb;

		return (int) $wpdb->update(
			$this->table(),
			array(
				'state'     => self::STATE_RESTOCKED,
				'closed_at' => $closed_at,
			),
			array(
				'product_id' => $product_id,
				'state'      => self::STATE_OPEN,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * Delete one request whose email is done — unless the guest asked again
	 * meanwhile and it is open.
	 */
	public function delete_closed( int $id ): void {
		global $wpdb;
		$table = $this->table();

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d AND state <> %s", $id, self::STATE_OPEN ) );
	}

	/**
	 * Every row of the address, for the WP Privacy exporter: no address,
	 * it is the request's key.
	 *
	 * @return array<int, array<string, string|null>>|false False when the table could not be read (CON-529).
	 */
	public function all_for_address( string $email ) {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, product_id, requested_at, state, closed_at FROM {$table} WHERE address_hash = %s ORDER BY id",
				OptOutMemory::key( $email )
			),
			ARRAY_A
		);
		if ( ! is_array( $rows ) || (string) ( $wpdb->last_error ?? '' ) !== '' ) {
			return false;
		}

		return $rows;
	}

	/**
	 * Delete every row of the address (the WP Privacy eraser).
	 *
	 * @return int|false The rows deleted; false when the delete failed (CON-529).
	 */
	public function delete_for_address( string $email ) {
		global $wpdb;
		$result = $wpdb->delete( $this->table(), array( 'address_hash' => OptOutMemory::key( $email ) ), array( '%s' ) );

		return $result === false ? false : (int) $result;
	}

	/**
	 * Close open rows OPEN_DAYS after the request, delete closed and
	 * restocked rows CLOSED_DAYS after they closed. Returns the rows deleted.
	 */
	public function prune( int $now ): int {
		global $wpdb;
		$table = $this->table();

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET state = %s, closed_at = %s WHERE state = %s AND requested_at < %s",
				self::STATE_CLOSED,
				gmdate( 'Y-m-d H:i:s', $now ),
				self::STATE_OPEN,
				gmdate( 'Y-m-d H:i:s', $now - self::OPEN_DAYS * DAY_IN_SECONDS )
			)
		);

		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE state <> %s AND closed_at < %s",
				self::STATE_OPEN,
				gmdate( 'Y-m-d H:i:s', $now - self::CLOSED_DAYS * DAY_IN_SECONDS )
			)
		);
	}

	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
