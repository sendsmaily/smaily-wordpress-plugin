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
 * unanswered request expires after OPEN_DAYS and goes CLOSED_DAYS later
 * (prune(), the daily janitor). GdprHandler exports and erases the rows by
 * the address's digest (EventQueue::contact_key()) — salt-free, so a change
 * of the site's salts never hides a row the address still sits in (3.33.0
 * audit L1).
 *
 * Callers get the table through when_ready(): before migration 017 no query
 * names the table.
 *
 * Not final: unit tests double it.
 */
class StockAlertGuests extends AbstractStockAlertTable {

	public const TABLE_SUFFIX = 'smly_plus_stock_alert_guest';

	/** The migration that creates the table. */
	public const SCHEMA_VERSION = 17;

	/** Whether the update reached migration 017 and the table is there (Migrator::table_ready()). */
	public static function ready(): bool {
		return Migrator::table_ready( self::SCHEMA_VERSION, self::TABLE_SUFFIX );
	}

	/** The table's rows; null before migration 017 made the table. */
	public static function when_ready(): ?self {
		return self::ready() ? new self() : null;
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
				EventQueue::contact_key( $email ),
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

		return $wpdb->get_var(
			$wpdb->prepare( "SELECT 1 FROM {$table} WHERE product_id = %d AND state = %s LIMIT 1", $product_id, self::STATE_OPEN )
		) !== null;
	}

	/**
	 * The open requests for the product, oldest first, at most $limit (a
	 * restock pass).
	 *
	 * @return array<int, array{id: string, email: string, product_id: string, language: string, requested_at: string}>
	 */
	public function open_for_product( int $product_id, int $limit ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, email, product_id, language, requested_at FROM {$table} WHERE product_id = %d AND state = %s ORDER BY id LIMIT %d",
				$product_id,
				self::STATE_OPEN,
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * The oldest open requests, at most $limit — handed to Campaign
	 * Intelligence once when the store connects it, a pass at a time
	 * (CON-515, StockAlertHandOver).
	 *
	 * @return array<int, array{id: string, email: string, product_id: string, requested_at: string}>
	 */
	public function open_all( int $limit ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, email, product_id, requested_at FROM {$table} WHERE state = %s ORDER BY id LIMIT %d", self::STATE_OPEN, $limit ),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Delete the open requests among $ids, in one statement — handed to
	 * Campaign Intelligence, which keeps the only copy (§6c rule 8).
	 *
	 * @param array<int, int> $ids
	 */
	public function delete_open( array $ids ): void {
		global $wpdb;
		$table = $this->table();
		$ids   = array_values( array_map( 'intval', $ids ) );
		if ( $ids === array() ) {
			return;
		}
		$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders}) AND state = %s", array_merge( $ids, array( self::STATE_OPEN ) ) ) );
	}

	/**
	 * Delete the open requests of these addresses, in one statement — Smaily
	 * no longer holds them as subscribed (OptOutMemory::record(), 3.33.0
	 * audit L2): the store keeps a guest's request only for an address it
	 * does (DECISIONS CON-515).
	 *
	 * @param array<int, string> $emails
	 */
	public function delete_open_for_addresses( array $emails ): void {
		global $wpdb;
		$table = $this->table();
		$keys  = array_values( array_unique( array_map( array( EventQueue::class, 'contact_key' ), $emails ) ) );
		if ( $keys === array() ) {
			return;
		}
		$placeholders = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE address_hash IN ({$placeholders}) AND state = %s", array_merge( $keys, array( self::STATE_OPEN ) ) ) );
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
				EventQueue::contact_key( $email )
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
		$result = $wpdb->delete( $this->table(), array( 'address_hash' => EventQueue::contact_key( $email ) ), array( '%s' ) );

		return $result === false ? false : (int) $result;
	}

	protected function table_suffix(): string {
		return self::TABLE_SUFFIX;
	}
}
