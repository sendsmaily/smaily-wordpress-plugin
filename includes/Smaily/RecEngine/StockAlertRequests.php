<?php
/**
 * The store's own copy of a logged-in shopper's back-in-stock requests.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\AbstractStockAlertTable;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table: the interpolated name is $wpdb->prefix + a class constant; every value goes through $wpdb->prepare(). Object-cache is N/A for a write-through record.

/**
 * Rows of `smly_rec_stock_alert` (migration 014, CON-360): one per
 * (WP user, product) the user asked to be told about. Contract §6c rule 8:
 * the engine lists no requests, so the store keeps its own copy to show
 * "You will be notified" on the product page and the open requests in
 * My Account, and to cancel them. It is personal data: GdprHandler exports
 * and erases it, and prune() follows the engine's retention. The restock
 * close and the retention are AbstractStockAlertTable's.
 *
 * Only logged-in requests are stored here; a guest's request never is.
 *
 * Not final: unit tests double it.
 */
class StockAlertRequests extends AbstractStockAlertTable {

	public const TABLE_SUFFIX = 'smly_rec_stock_alert';

	public const STATE_CANCELLED = 'cancelled';

	/**
	 * Store (or reopen) the user's request for a product.
	 *
	 * @param string $requested_at UTC 'Y-m-d H:i:s'.
	 */
	public function open( int $user_id, int $product_id, string $sku, bool $marketing_consent, string $requested_at ): bool {
		global $wpdb;
		$table = $this->table();

		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (user_id, product_id, sku, requested_at, marketing_consent, state, closed_at)
					VALUES (%d, %d, %s, %s, %d, %s, NULL)
					ON DUPLICATE KEY UPDATE sku = VALUES(sku), requested_at = VALUES(requested_at),
						marketing_consent = VALUES(marketing_consent), state = VALUES(state), closed_at = NULL",
				$user_id,
				$product_id,
				$sku,
				$requested_at,
				$marketing_consent ? 1 : 0,
				self::STATE_OPEN
			)
		);

		return $result !== false;
	}

	/** Whether the user has an open request for the product. */
	public function is_open( int $user_id, int $product_id ): bool {
		global $wpdb;
		$table = $this->table();

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND product_id = %d AND state = %s",
				$user_id,
				$product_id,
				self::STATE_OPEN
			)
		) > 0;
	}

	/**
	 * Close the user's open request for the product as cancelled. True when
	 * there was one: only then is a §6c cancel worth sending.
	 *
	 * @param string $closed_at UTC 'Y-m-d H:i:s'.
	 */
	public function cancel( int $user_id, int $product_id, string $closed_at ): bool {
		global $wpdb;

		return (int) $wpdb->update(
			$this->table(),
			array(
				'state'     => self::STATE_CANCELLED,
				'closed_at' => $closed_at,
			),
			array(
				'user_id'    => $user_id,
				'product_id' => $product_id,
				'state'      => self::STATE_OPEN,
			),
			array( '%s', '%s' ),
			array( '%d', '%d', '%s' )
		) > 0;
	}

	/**
	 * The open requests for the product, oldest first, at most $limit
	 * (CON-515: the store's own back-in-stock email, one per request, a
	 * pass at a time).
	 *
	 * @return array<int, array{id: string, user_id: string, product_id: string, requested_at: string}>
	 */
	public function open_for_product( int $product_id, int $limit ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, product_id, requested_at FROM {$table} WHERE product_id = %d AND state = %s ORDER BY id LIMIT %d",
				$product_id,
				self::STATE_OPEN,
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Open requests made before a time, in id order from after an id, at
	 * most $limit — the requests the store's own email held when the store
	 * connected Campaign Intelligence, handed to the engine once, a pass at
	 * a time (CON-515, StockAlertHandOver).
	 *
	 * @param string $before   UTC 'Y-m-d H:i:s'.
	 * @param int    $after_id Only rows with a higher id (the last pass's last row).
	 *
	 * @return array<int, array{id: string, user_id: string, product_id: string, requested_at: string, marketing_consent: string}>
	 */
	public function open_before( string $before, int $after_id, int $limit ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, product_id, requested_at, marketing_consent FROM {$table} WHERE state = %s AND requested_at < %s AND id > %d ORDER BY id LIMIT %d",
				self::STATE_OPEN,
				$before,
				$after_id,
				$limit
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/** Delete one row — a request whose email Smaily's consent refused (CON-515). */
	public function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Delete the user's row for the product — the engine did not store the
	 * request (§6c `not_offered`, `no_email`, or a refused item), so "You
	 * will be notified" would not be true.
	 */
	public function forget( int $user_id, int $product_id ): void {
		global $wpdb;
		$wpdb->delete(
			$this->table(),
			array(
				'user_id'    => $user_id,
				'product_id' => $product_id,
			),
			array( '%d', '%d' )
		);
	}

	/**
	 * The product ids of the user's open requests, newest first.
	 *
	 * @return int[]
	 */
	public function open_for_user( int $user_id ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id FROM {$table} WHERE user_id = %d AND state = %s ORDER BY requested_at DESC, id DESC",
				$user_id,
				self::STATE_OPEN
			),
			ARRAY_A
		);

		$out = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = (int) $row['product_id'];
		}
		return $out;
	}

	/**
	 * Every row of the user, for the WP Privacy exporter.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function all_for_user( int $user_id ): array {
		global $wpdb;
		$table = $this->table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, product_id, sku, requested_at, marketing_consent, state, closed_at FROM {$table} WHERE user_id = %d ORDER BY id",
				$user_id
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/** Delete every row of the user (the WP Privacy eraser). Returns the count. */
	public function delete_for_user( int $user_id ): int {
		global $wpdb;
		return (int) $wpdb->delete( $this->table(), array( 'user_id' => $user_id ), array( '%d' ) );
	}

	protected function table_suffix(): string {
		return self::TABLE_SUFFIX;
	}
}
