<?php
/**
 * The rules the store's two back-in-stock request tables share.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table: the interpolated name is $wpdb->prefix + a class constant; every value goes through $wpdb->prepare(). Object-cache is N/A for a write-through record.

/**
 * A request's states, its restock close and its retention, for
 * `smly_rec_stock_alert` (RecEngine\StockAlertRequests, a signed-in
 * shopper's) and `smly_plus_stock_alert_guest` (StockAlertGuests, a guest's
 * on a store without Campaign Intelligence). Both tables carry `id`,
 * `product_id`, `requested_at`, `state` and `closed_at`.
 */
abstract class AbstractStockAlertTable {

	public const STATE_OPEN      = 'open';
	public const STATE_RESTOCKED = 'restocked';
	public const STATE_EXPIRED   = 'expired';

	/** Contract §6c Retention: an open request closes 90 days after requested_at — the store keeps a guest's no longer (Erkki, 2026-12-17). */
	public const OPEN_DAYS = 90;

	/** Contract §6c Retention: a closed request is deleted 30 days after it closed. */
	public const CLOSED_DAYS = 30;

	/** The table's name without the WordPress prefix. */
	abstract protected function table_suffix(): string;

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
	 * Close every open request for the product as restocked — it can be
	 * ordered again (CON-516), or the store's own email is switched off, so
	 * none goes out from here. Nothing is sent. Returns the rows closed.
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
	 * The retention (§6c): expire open rows OPEN_DAYS after the request,
	 * delete closed rows CLOSED_DAYS after they closed. Returns the rows
	 * deleted.
	 */
	public function prune( int $now ): int {
		global $wpdb;
		$table = $this->table();

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET state = %s, closed_at = %s WHERE state = %s AND requested_at < %s",
				self::STATE_EXPIRED,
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

	protected function table(): string {
		global $wpdb;
		return $wpdb->prefix . $this->table_suffix();
	}
}
