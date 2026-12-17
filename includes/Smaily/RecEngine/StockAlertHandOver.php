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
use Smaily\Connect\Support\OptionLock;
use Smaily\Connect\Support\Options;
use Smaily\Connect\Support\ScheduledActions;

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
 *     those requests (StockAlerts::on_restock(), own_until()) — except a
 *     signed-in request an earlier pass already handed over
 *     (handed_over_through()); a request made after the connection goes the
 *     engine's way.
 *   - after_import(): the hand-over waits for a completed products import
 *     (the engine refuses a request for a product it does not know, and the
 *     import on connect is held back first). It then runs in its own Action
 *     Scheduler job (HOOK).
 *   - run(): one pass reads at most PASS_LIMIT open requests. Each open
 *     signed-in request made before the connection goes as a
 *     `stock_alert.request` row, with its own time and consent, and OPTION
 *     records the last one's id (`handed_over_through`); then each open
 *     guest request (StockAlertGuests) as a `stock_alert.guest_request` row,
 *     and the guests' rows are deleted — the engine path keeps no copy of a
 *     typed address (rule 8). StockAlertFlusher sends them as any other. A
 *     full pass queues the next pass as a new job, so a run stays well
 *     inside the lock's TTL. A request the queue does not take stops the
 *     pass there; the next job, a minute later, starts after the last one
 *     queued. The pass that finds fewer: when the store's own
 *     email was switched on, the Campaign Intelligence button switch
 *     (StockAlerts::OPTION_ENABLED) is switched on, and OPTION records the
 *     hand-over — once per connection.
 *   - The restock job and every pass take one lock (lock()), so each
 *     request goes one way only.
 *   - Disconnect deletes OPTION (forget()): the store's own email takes the
 *     open signed-in requests the store still holds, and a new connection
 *     hands over again.
 */
final class StockAlertHandOver {

	/**
	 * `{connected_at}` while the hand-over waits (plus `handed_over_through`
	 * once a pass handed signed-in requests over), `{connected_at,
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

	/** Open requests one pass reads at most. */
	public const PASS_LIMIT = 500;

	/** §6c `source` of a request the store held before it was connected. */
	public const SOURCE_IMPORT = 'import';

	private RecEngineSettings $settings;

	private IngestQueue $queue;

	private StockAlertRequests $requests;

	private int $pass_limit;

	/**
	 * @param int $pass_limit Open requests one pass reads (PASS_LIMIT; tests pass fewer).
	 */
	public function __construct( RecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests, int $pass_limit = self::PASS_LIMIT ) {
		$this->settings   = $settings;
		$this->queue      = $queue;
		$this->requests   = $requests;
		$this->pass_limit = max( 1, $pass_limit );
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
		$state = self::state( $fresh );
		if ( $state === null || isset( $state['handed_over_at'] ) ) {
			return null;
		}
		$connected_at = (int) ( $state['connected_at'] ?? 0 );

		return $connected_at > 0 ? $connected_at : null;
	}

	/**
	 * The highest id of a signed-in request a pass already handed over
	 * (0: none): of the requests own_until() gives the store's email, one
	 * with this id or lower went to the engine. Read after own_until(), in
	 * the same lock.
	 *
	 * @param bool $fresh Read past this request's option cache — inside the lock.
	 */
	public static function handed_over_through( RecEngineSettings $settings, bool $fresh = false ): int {
		if ( ! $settings->is_connected() ) {
			return 0;
		}
		$state = self::state( $fresh );

		return $state !== null ? (int) ( $state['handed_over_through'] ?? 0 ) : 0;
	}

	/** The lock the hand-over and the restock job take (an option row). */
	public static function lock(): OptionLock {
		return new OptionLock( self::LOCK, self::LOCK_TTL );
	}

	/**
	 * An import's tick ended: once a products import completed, the
	 * hand-over job is queued — while one is due.
	 */
	public function after_import( string $job_type ): void {
		if ( $job_type !== 'products' || ! $this->settings->is_connected() || self::own_until( $this->settings ) === null ) {
			return;
		}
		$row = AbstractBackfillJob::read_state( 'products' );
		if ( is_array( $row ) && (string) ( $row['status'] ?? '' ) === BackfillJobInterface::STATUS_COMPLETED ) {
			self::schedule( 0 );
		}
	}

	/** The HOOK job: one pass of the hand-over, once per connection. */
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
			$through = self::handed_over_through( $this->settings );

			// A request the queue does not take stops the pass: nothing after it
			// is queued, so `handed_over_through` is always the last request
			// queued and the retry starts right after it (3.33.0 audit CQ L2).
			$sent   = 0;
			$failed = false;
			$users  = $this->requests->open_before( gmdate( 'Y-m-d H:i:s', $until ), $through, $this->pass_limit );
			foreach ( $users as $request ) {
				$queued = StockAlertFlusher::enqueue_row(
					$this->queue,
					StockAlertFlusher::EVENT_REQUEST,
					(string) (int) $request['user_id'],
					StockAlertFlusher::request_payload(
						(int) $request['user_id'],
						(int) $request['product_id'],
						self::time_z( (string) $request['requested_at'] ),
						(int) $request['marketing_consent'] === 1,
						self::SOURCE_IMPORT
					)
				);
				if ( ! $queued ) {
					$failed = true;
					break;
				}
				++$sent;
				// The next pass, or a retry, starts after it.
				$through = (int) $request['id'];
			}

			$read   = count( $users );
			$guests = ! $failed && $read < $this->pass_limit ? StockAlertGuests::when_ready() : null;
			$handed = array();
			foreach ( $guests !== null ? $guests->open_all( $this->pass_limit - $read ) : array() as $request ) {
				++$read;
				$email  = (string) $request['email'];
				$queued = StockAlertFlusher::enqueue_row(
					$this->queue,
					StockAlertFlusher::EVENT_GUEST_REQUEST,
					PrivacyRequests::anonymous_id( $email ),
					StockAlertFlusher::guest_request_payload( $email, (int) $request['product_id'], self::time_z( (string) $request['requested_at'] ), self::SOURCE_IMPORT )
				);
				if ( ! $queued ) {
					$failed = true;
					break;
				}
				$handed[] = (int) $request['id'];
			}
			if ( $guests !== null && $handed !== array() ) {
				$guests->delete_open( $handed );
				$sent += count( $handed );
			}

			DebugLog::write( sprintf( '[smaily-connect stock-alerts] hand-over: %d requests queued for Campaign Intelligence%s', $sent, $failed ? ', stopped at one the queue did not take' : '' ) );
			if ( $failed || $read >= $this->pass_limit ) {
				// The queue could not take them (the next job tries again), or
				// more may wait (the next pass, in a new job).
				update_option(
					self::OPTION,
					array(
						'connected_at'        => $until,
						'handed_over_through' => $through,
					),
					false
				);
				self::schedule( $failed ? self::RETRY_SECONDS : 0 );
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

	/**
	 * OPTION, null when absent or not an array.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function state( bool $fresh ): ?array {
		$state = $fresh ? Options::read_fresh( self::OPTION, array() ) : get_option( self::OPTION, array() );

		return is_array( $state ) ? $state : null;
	}

	/** Queue the hand-over job unless one waits. */
	private static function schedule( int $delay ): void {
		ScheduledActions::schedule_unless_pending( self::HOOK, StockAlertEmail::AS_GROUP, array(), $delay );
	}

	/** A stored UTC 'Y-m-d H:i:s' as §6c's Z time. */
	private static function time_z( string $stored ): string {
		return IsoDate::to_z( (int) strtotime( $stored . ' UTC' ) );
	}
}
