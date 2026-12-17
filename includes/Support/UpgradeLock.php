<?php
/**
 * Mutual exclusion for the inline upgrade routine (PRO-2434).
 *
 * @package Smaily\Connect\Support
 */

declare(strict_types=1);

namespace Smaily\Connect\Support;

defined( 'ABSPATH' ) || exit;

/**
 * A one-row lock in wp_options so only ONE request runs Activation::run()
 * when the stored plugin version trails the code.
 *
 * Bootstrap::maybe_run_upgrade fires on admin_init — which every
 * admin-ajax.php request (heartbeat, WooCommerce admin AJAX) also fires — and
 * the version is stamped only at the END of the run. Migration 011's
 * `ALTER TABLE` on a large event queue can outlive max_execution_time; the
 * request dies unstamped and, without this lock, the next N admin requests
 * all start the same DDL concurrently, each holding metadata locks on the
 * queue table every flusher then waits on.
 *
 * A free lock is taken by ONE `INSERT IGNORE` on the unique option_name:
 * of two requests that find no lock, only the first insert adds the row
 * (CQ-L2). Not `add_option()`, which checks first and then upserts, so the
 * second of two such requests overwrote the first's lock and held it too.
 * A lock older than TTL is treated as abandoned (the holder died mid-DDL)
 * and taken over by ONE conditional UPDATE on the value this request read
 * (CON-70): of two requests that read the same stale value, only the first
 * write matches.
 *
 * Another job that needs the same one-holder rule takes its own row: the
 * back-in-stock hand-over and the restock job share one (CON-515,
 * RecEngine\StockAlertHandOver::lock()).
 */
class UpgradeLock {

	public const OPTION = 'smly_plus_upgrade_lock';

	/** Seconds after which an unreleased lock is considered abandoned. */
	public const TTL = 15 * MINUTE_IN_SECONDS;

	/** The lock row's option name. */
	private string $option;

	/** Seconds after which this lock is considered abandoned. */
	private int $ttl;

	public function __construct( string $option = self::OPTION, int $ttl = self::TTL ) {
		$this->option = $option;
		$this->ttl    = $ttl;
	}

	/**
	 * @return bool True when this caller now holds the lock.
	 */
	public function acquire(): bool {
		if ( $this->insert() ) {
			return true;
		}

		$seen = get_option( $this->option, false );
		if ( false === $seen ) {
			// Released since the insert failed: try exactly once more.
			return $this->insert();
		}

		$held_since = (int) $seen;
		if ( $held_since > 0 && ( time() - $held_since ) < $this->ttl ) {
			return false;
		}

		// Abandoned (or unreadable) lock.
		return $this->take_over( (string) $seen );
	}

	/**
	 * Add the lock row unless one exists, in one statement (CQ-L2). The
	 * key's cache entry and `notoptions` are cleared either way, so a lost
	 * insert's following read sees the row another request holds.
	 *
	 * @return bool True when this request's INSERT added the row.
	 */
	protected function insert(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An insert-if-absent the options API has no call for; the cache is cleared below.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$this->option,
				(string) time()
			)
		);
		// Won or lost, the next read must see the row, not a cached absence.
		wp_cache_delete( $this->option, 'options' );
		wp_cache_delete( 'notoptions', 'options' );

		return 1 === $inserted;
	}

	/**
	 * Restamp the lock only if it still holds the value this request read.
	 * A delete followed by add_option() let two requests that both read the
	 * stale value both come away holding the lock (CON-70).
	 *
	 * @param string $seen The stored value this request judged abandoned.
	 * @return bool True when this request's UPDATE changed the row.
	 */
	protected function take_over( string $seen ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A compare-and-set the options API has no call for; the cache is cleared below.
		$changed = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				(string) time(),
				$this->option,
				$seen
			)
		);
		wp_cache_delete( $this->option, 'options' );

		return 1 === $changed;
	}

	public function release(): void {
		delete_option( $this->option );
	}
}
