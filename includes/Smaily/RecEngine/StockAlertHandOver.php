<?php
/**
 * A store's own back-in-stock requests go to Campaign Intelligence once it
 * is connected.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Support\IsoDate;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Support\DebugLog;
use Smaily\Connect\Support\UpgradeLock;

/**
 * Contract §6c rule 10 (CON-515, 3 of 3): a store without Campaign
 * Intelligence sends the back-in-stock email itself; when it connects, it
 * sends its open requests to the engine once (`source: import`) and stops
 * its own email, so a shopper never gets two.
 *
 *   - begin(): a connection made while the store was not connected
 *     (RecEngineSettings::store()) records its time in OPTION. Every request
 *     made before it is the store's own.
 *   - Until the hand-over, a restock still sends the store's own email for
 *     those requests (StockAlerts::on_restock(), own_until()); a request made
 *     after the connection goes the engine's way.
 *   - after_products_import(): the hand-over waits for a completed products
 *     import (the engine refuses a request for a product it does not know,
 *     and the import on connect is held back first). It then runs in its own
 *     Action Scheduler job (HOOK).
 *   - run(): each open signed-in request made before the connection goes as
 *     a `stock_alert.request` row, with its own time and consent; each open
 *     guest request (StockAlertGuests) as a `stock_alert.guest_request`
 *     row, and the guest's row is deleted — the engine path keeps no copy of
 *     a typed address (rule 8). StockAlertFlusher sends them as any other.
 *     When the store's own email was switched on, the Campaign Intelligence
 *     button switch (StockAlerts::OPTION_ENABLED) is switched on. OPTION
 *     then records the hand-over: once per connection.
 *   - The restock job and the hand-over take one lock (lock()), so each
 *     request goes one way only.
 *   - Disconnect deletes OPTION (forget()): the store's own email takes the
 *     open signed-in requests the store still holds, and a new connection
 *     hands over again.
 */
final class StockAlertHandOver {

	/**
	 * `{connected_at}` while the hand-over waits, `{connected_at,
	 * handed_over_at}` once done. Absent: not connected, or connected before
	 * this release (nothing to hand over). Autoload off; uninstall deletes it.
	 */
	public const OPTION = 'smly_rec_stock_alert_hand_over';

	/** The hand-over job (Action Scheduler, group StockAlertEmail::AS_GROUP). */
	public const HOOK = 'smly_rec_stock_alert_hand_over';

	/** The lock row the hand-over and the restock job share. */
	public const LOCK = 'smly_rec_stock_alert_lock';

	/** Seconds after which an unreleased lock is taken over. */
	public const LOCK_TTL = 5 * MINUTE_IN_SECONDS;

	/** Seconds before a job that found the lock taken runs again. */
	public const RETRY_SECONDS = 60;

	/** §6c `source` of a request the store held before it was connected. */
	public const SOURCE_IMPORT = 'import';

	private RecEngineSettings $settings;

	private IngestQueue $queue;

	private StockAlertRequests $requests;

	public function __construct( RecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests ) {
		$this->settings = $settings;
		$this->queue    = $queue;
		$this->requests = $requests;
	}

	/** A new connection: the requests made until now wait for the hand-over. */
	public static function begin(): void {
		update_option( self::OPTION, array( 'connected_at' => time() ), false );
	}

	/** Disconnect: the store's own email takes over; a new connection hands over again. */
	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Requests made before this time are the store's own email's: every
	 * request (PHP_INT_MAX) while not connected, those made before the
	 * connection until the hand-over, none (null) after it.
	 *
	 * @param bool $fresh Read past this request's option cache — inside the lock.
	 */
	public static function own_until( RecEngineSettings $settings, bool $fresh = false ): ?int {
		if ( ! $settings->is_connected() ) {
			return PHP_INT_MAX;
		}
		if ( $fresh ) {
			wp_cache_delete( self::OPTION, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
		}
		$state = get_option( self::OPTION, array() );
		if ( ! is_array( $state ) || isset( $state['handed_over_at'] ) ) {
			return null;
		}
		$connected_at = (int) ( $state['connected_at'] ?? 0 );

		return $connected_at > 0 ? $connected_at : null;
	}

	/** The lock the hand-over and the restock job take (an option row, as UpgradeLock). */
	public static function lock(): UpgradeLock {
		return new UpgradeLock( self::LOCK, self::LOCK_TTL );
	}

	/**
	 * A products import's tick ended: once it completed, the hand-over job
	 * is queued — while one is due.
	 */
	public function after_products_import(): void {
		if ( ! $this->settings->is_connected() || self::own_until( $this->settings ) === null ) {
			return;
		}
		$row = AbstractBackfillJob::read_state( 'products' );
		if ( is_array( $row ) && (string) ( $row['status'] ?? '' ) === BackfillJobInterface::STATUS_COMPLETED ) {
			self::schedule( 0 );
		}
	}

	/** The HOOK job: hand the store's requests over, once per connection. */
	public function run(): void {
		if ( ! $this->settings->is_connected() ) {
			return;
		}
		$lock = self::lock();
		if ( ! $lock->acquire() ) {
			self::schedule( self::RETRY_SECONDS );
			return;
		}

		try {
			$until = self::own_until( $this->settings, true );
			if ( $until === null ) {
				return;
			}

			$sent   = 0;
			$failed = 0;
			foreach ( $this->requests->open_before( gmdate( 'Y-m-d H:i:s', $until ) ) as $request ) {
				$queued = $this->enqueue(
					StockAlertFlusher::EVENT_REQUEST,
					(string) (int) $request['user_id'],
					array(
						'action'            => StockAlertFlusher::ACTION_REQUEST,
						'user_id'           => (int) $request['user_id'],
						'product_id'        => (int) $request['product_id'],
						'requested_at'      => self::time_z( (string) $request['requested_at'] ),
						'marketing_consent' => (int) $request['marketing_consent'] === 1,
						'source'            => self::SOURCE_IMPORT,
					)
				);
				$queued ? ++$sent : ++$failed;
			}

			$guests = StockAlertGuests::when_ready();
			foreach ( $guests !== null ? $guests->open_all() : array() as $request ) {
				$email  = (string) $request['email'];
				$queued = $this->enqueue(
					StockAlertFlusher::EVENT_GUEST_REQUEST,
					PrivacyRequests::anonymous_id( $email ),
					array(
						'action'         => StockAlertFlusher::ACTION_REQUEST,
						'customer_email' => $email,
						'product_id'     => (int) $request['product_id'],
						'requested_at'   => self::time_z( (string) $request['requested_at'] ),
						'source'         => self::SOURCE_IMPORT,
					)
				);
				if ( $queued ) {
					$guests->delete_open( (int) $request['id'] );
					++$sent;
				} else {
					++$failed;
				}
			}

			DebugLog::write( sprintf( '[smaily-connect stock-alerts] hand-over: %d requests queued for Campaign Intelligence, %d not queued', $sent, $failed ) );
			if ( $failed > 0 ) {
				// The queue could not take them: the next job tries again.
				self::schedule( self::RETRY_SECONDS );
				return;
			}

			if ( StockAlerts::own_switch_on() ) {
				update_option( StockAlerts::OPTION_ENABLED, true );
			}
			update_option(
				self::OPTION,
				array(
					'connected_at'   => $until,
					'handed_over_at' => time(),
				),
				false
			);
		} finally {
			$lock->release();
		}
	}

	/** Queue the hand-over job unless one waits. */
	private static function schedule( int $delay ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) || AbstractBackfillJob::action_pending( self::HOOK, StockAlertEmail::AS_GROUP ) ) {
			return;
		}
		as_schedule_single_action( time() + $delay, self::HOOK, array(), StockAlertEmail::AS_GROUP );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function enqueue( string $event_type, string $entity_id, array $payload ): bool {
		return null !== $this->queue->enqueue( $event_type, $entity_id, $payload, null, StockAlertFlusher::FLUSH_HOOK, StockAlertFlusher::AS_GROUP );
	}

	/** A stored UTC 'Y-m-d H:i:s' as §6c's Z time. */
	private static function time_z( string $stored ): string {
		return IsoDate::to_z( (int) strtotime( $stored . ' UTC' ) );
	}
}
