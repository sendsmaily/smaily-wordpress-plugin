<?php
/**
 * Shared rec-engine backfill: cursor-paginated traversal of existing WC records
 * → the SAME ingest queue + D6 flusher the live hooks use.
 *
 * @package Smaily\Connect\Smaily\RecEngine\Backfill
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine\Backfill;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin tables: interpolated values are $wpdb->prepare()d (dynamic IN() lists build placeholder strings); object-cache is N/A for a write-through queue / cleanup / DDL path.

use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\AbstractD6Flusher;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;

/**
 * One ingest path, two triggers: a live WC hook enqueues a single changed
 * record; a backfill walks the whole table and enqueues each. Both land in the
 * SAME `smly_rec_event_queue` and drain through the SAME `AbstractD6Flusher`
 * (so D6 error-split, retry, and engine dedup are reused, not reimplemented).
 *
 * Resumable: the cursor (last-seen entity id, or a job's own state through
 * initial_cursor() / next_page() — the orders import's window) lives in the
 * `smly_plus_backfill_job` row, so a tick that times out or crashes continues
 * from the saved cursor — never from the start. The `(job_type, target)` UNIQUE
 * key lets the rec-engine rows (target `rec_engine`) coexist with the legacy
 * contacts row (target `smaily`).
 *
 * Backfill→engine path = enqueue a batch, then **flush inline before the next
 * batch** (decision 3.5 (b)): progress reflects records actually SENT (not just
 * queued), and the queue stays bounded (each batch is drained before the next
 * is enqueued) rather than ballooning to thousands of pending rows. One run
 * (run(), CON-236) sends batch after batch at ImportPace's pace until the
 * import ends, its budget is spent, the engine answers 429 or the backlog
 * guard stops it; process_batch() is a single batch. No
 * freshness marker (decision 3.5 (i)) — the engine ingest is an idempotent
 * UPSERT, so re-sending a record is harmless; skipping unchanged records is a
 * future re-run optimisation, not correctness.
 *
 * Not final: tests subclass with in-memory doubles for the WC enumeration.
 */
abstract class AbstractBackfillJob implements BackfillJobInterface {

	public const TARGET = 'rec_engine';

	public const TABLE_SUFFIX = 'smly_plus_backfill_job';

	/**
	 * Safety cap on inline-flush passes per batch. Each pass drains up to the
	 * flusher's batch size; a 100-record batch (even with variation fan-out)
	 * never needs anywhere near this many, so it bounds a pathological loop
	 * without truncating real work.
	 */
	private const MAX_DRAIN_PASSES = 200;

	/**
	 * How long after start() a running import may have no batch queued before
	 * it counts as stalled (PRO-3886). start() and its first batch being queued
	 * are a few lines apart; ten minutes keeps a just-started import from ever
	 * reading as stopped, and is short against a night the manifest would skip.
	 */
	public const STALL_GRACE_SECONDS = 600;

	protected IngestQueue $queue;

	protected AbstractD6Flusher $flusher;

	/**
	 * The mark of the run whose batch is queuing rows now (ImportRows);
	 * empty outside walk_batch().
	 *
	 * @var array<string, string>
	 */
	private array $import_mark = array();

	public function __construct( IngestQueue $queue, AbstractD6Flusher $flusher ) {
		$this->queue   = $queue;
		$this->flusher = $flusher;
	}

	// --- per-domain --------------------------------------------------------

	/** Job type slug — the (job_type, target) key + the REST/UI identifier. */
	abstract public function job_type(): string;

	/** Engine batch cap for this domain (catalog/customers 100, orders 50). */
	abstract protected function batch_size(): int;

	/**
	 * Total records to backfill (for the progress denominator). start() calls
	 * it after initial_cursor(), so a job can count what that cursor covers.
	 */
	abstract protected function count_total(): int;

	/**
	 * The next page of entity ids strictly after $after_id, ascending, capped
	 * at $limit. MUST be a real `WHERE id > cursor ORDER BY id LIMIT` so the
	 * walk is resumable and can't shift under inserts/deletes (unlike offset).
	 * An id walk implements it; a job with its own cursor overrides
	 * next_page() instead (the orders import).
	 *
	 * @return int[]
	 */
	protected function fetch_ids_after( int $after_id, int $limit ): array {
		throw new \LogicException( static::class . ' implements neither fetch_ids_after() nor next_page().' );
	}

	/**
	 * The cursor a new run starts from; null = the id walk's start.
	 */
	protected function initial_cursor(): ?string {
		return null;
	}

	/**
	 * The next page after $cursor: its entity ids, the cursor after it, and
	 * whether it is the last page. The default walks ids ascending.
	 *
	 * @return array{ids: int[], cursor: string, completed: bool}
	 */
	protected function next_page( string $cursor, int $limit ): array {
		$after = (int) $cursor;
		$ids   = $this->fetch_ids_after( $after, $limit );

		return array(
			'ids'       => $ids,
			'cursor'    => (string) ( empty( $ids ) ? $after : (int) end( $ids ) ),
			'completed' => count( $ids ) < $limit,
		);
	}

	/**
	 * Enqueue one record into the shared ingest queue — mirroring the domain's
	 * live HookHandler (catalog expands variations; customers/orders enqueue
	 * the single id with their flush hook/group).
	 */
	abstract protected function enqueue_record( int $entity_id ): void;

	/**
	 * The payload an import row is queued with: $payload plus the running
	 * batch's mark (ImportRows), so the flusher can count it on this run.
	 * Every enqueue_record() puts its payload through here.
	 *
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	protected function import_payload( array $payload = array() ): array {
		return $this->import_mark === array() || $this->import_mark[ ImportRows::KEY_RUN ] === ''
			? $payload
			: array_merge( $payload, $this->import_mark );
	}

	// --- lifecycle ---------------------------------------------------------

	/**
	 * Reset the state row to a new `running` run.
	 *
	 * @return int The row id, or 0 when the row could not be written (a
	 *             database error, e.g. a schema the update has not reached
	 *             yet — CON-282): nothing was started, so the caller
	 *             schedules no batch.
	 */
	public function start(): int {
		global $wpdb;

		$cursor = $this->initial_cursor();
		$total  = $this->count_total();
		$table  = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$written = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (job_type, target, status, total_count, processed_count, sent_count, cursor_value, started_at) VALUES (%s, %s, %s, %d, %d, %d, NULLIF( %s, '' ), %s) ON DUPLICATE KEY UPDATE status = VALUES(status), total_count = VALUES(total_count), processed_count = 0, sent_count = 0, cursor_value = VALUES(cursor_value), started_at = VALUES(started_at), completed_at = NULL, error_message = NULL",
				$this->job_type(),
				self::TARGET,
				'running',
				$total,
				0,
				0,
				$cursor ?? '',
				current_time( 'mysql', true )
			)
		);
		if ( $written === false ) {
			return 0;
		}

		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE job_type = %s AND target = %s",
				$this->job_type(),
				self::TARGET
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		return $id;
	}

	/**
	 * One batch: the next page, enqueued and sent.
	 *
	 * @return array{processed: int, sent: int, failed: int, remaining: int, completed: bool}
	 */
	public function process_batch(): array {
		return $this->batch( null );
	}

	/**
	 * One run of the import (CON-236): batch after batch, each request at
	 * ImportPace::REQUESTS_PER_SECOND at most, until the import ends, the
	 * run's budget is spent, a request fails as a whole (a 429 sets the next
	 * run after the engine's wait), sending is not allowed, or the backlog
	 * guard finds ImportPace::BACKLOG_ROWS of this import's kind waiting.
	 * `next_run_in` is when the tick chain runs again, in seconds from now.
	 *
	 * @return array{processed: int, sent: int, failed: int, remaining: int, completed: bool, next_run_in: int}
	 */
	public function process_run( ?ImportPace $pace = null ): array {
		$pace = $pace ?? new ImportPace();
		$pace->raise_time_limit();
		$pace->start();

		$totals = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'remaining' => 0,
			'completed' => false,
		);

		do {
			if ( $this->flusher->backlog() >= ImportPace::BACKLOG_ROWS ) {
				// The engine is not taking this import's rows as fast as it
				// reads them: read no further page until the queue drains.
				$pace->stop();
				break;
			}

			$result               = $this->batch( $pace );
			$totals['processed'] += $result['processed'];
			$totals['sent']      += $result['sent'];
			$totals['failed']    += $result['failed'];
			$totals['remaining']  = $result['remaining'];
			$totals['completed']  = $result['completed'];
			$read_nothing         = $result['processed'] === 0;
		} while ( ! $totals['completed'] && ! $read_nothing && $pace->may_send() );

		$totals['next_run_in'] = $pace->next_run_in();

		return $totals;
	}

	/**
	 * @return array{processed: int, sent: int, failed: int, remaining: int, completed: bool}
	 */
	private function batch( ?ImportPace $pace ): array {
		global $wpdb;

		$batch_size = $this->batch_size();
		$table      = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$state = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status, cursor_value, processed_count, total_count, started_at FROM {$table} WHERE job_type = %s AND target = %s",
				$this->job_type(),
				self::TARGET
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		if ( ! is_array( $state ) ) {
			return $this->batch_result( 0, 0, 0, 0, true );
		}

		// Only a running import is walked. The merchant cancelled it (Cancel /
		// Hold back) after Action Scheduler had already claimed this tick
		// (PRO-3821), an earlier batch failed (PRO-3890), or it completed and
		// a stray tick came anyway — a start() that could not reset the row
		// leaves one (CON-282: walking a completed row re-sent the same page
		// for the whole run, run after run). Send nothing, leave the row as it
		// is, and stop the tick chain. Only a new start() makes it run again.
		if ( (string) ( $state['status'] ?? '' ) !== BackfillJobInterface::STATUS_RUNNING ) {
			return $this->batch_result(
				0,
				0,
				0,
				max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				true
			);
		}

		// The engine refused this account outright (contract §2
		// `403 tenant_inactive`) — every row this batch enqueued would sit
		// unsendable, so stop before enumerating anything. The cursor and the
		// `running` status are left exactly as they are: the import is paused,
		// not lost, and the next tick resumes it once a new connection is set
		// up (PRO-1893).
		if ( ! $this->flusher->sending_allowed() ) {
			return $this->batch_result(
				0,
				0,
				0,
				max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				false
			);
		}

		try {
			return $this->walk_batch( $state, (string) ( $state['cursor_value'] ?? '' ), $batch_size, $pace );
		} catch ( \Throwable $e ) {
			// Anything but the engine's own errors (the flusher handles those):
			// a database error, a product that cannot be built. Left to escape,
			// it ends the tick before the next one is scheduled and the row
			// stays `running` forever (PRO-3890). Stop the import instead —
			// Import now runs it again.
			$this->record_failure( (int) $state['id'], $e );
			return $this->batch_result(
				0,
				0,
				0,
				max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				true
			);
		}
	}

	/**
	 * Enqueue and send the next page, then write the progress.
	 *
	 * @param array<string, mixed> $state The job row this batch read.
	 * @return array{processed: int, sent: int, failed: int, remaining: int, completed: bool}
	 */
	private function walk_batch( array $state, string $cursor, int $batch_size, ?ImportPace $pace ): array {
		global $wpdb;

		$page = $this->next_page( $cursor, $batch_size );
		$ids  = $page['ids'];

		// Every row this batch queues carries the run's mark, so the
		// flushers count the ones the engine accepts on this run (CON-248).
		$this->import_mark = ImportRows::mark( $this->job_type(), (string) ( $state['started_at'] ?? '' ) );
		try {
			foreach ( $ids as $entity_id ) {
				$this->enqueue_record( (int) $entity_id );
			}
		} finally {
			$this->import_mark = array();
		}

		// Inline-flush this batch before advancing — bounds the queue + makes
		// progress mean "sent", not "enqueued".
		$flush = $this->drain_queue( $pace );

		$processed = (int) $state['processed_count'] + count( $ids );
		$completed = $page['completed'];

		// Written only while the row is still running: a cancel that lands
		// while this batch sends stays a cancel (PRO-3821).
		$saved = $wpdb->update(
			$this->table_name(),
			array(
				'processed_count' => $processed,
				'cursor_value'    => $page['cursor'],
				'status'          => $completed ? 'completed' : 'running',
				'completed_at'    => $completed ? current_time( 'mysql', true ) : null,
			),
			array(
				'id'     => (int) $state['id'],
				'status' => BackfillJobInterface::STATUS_RUNNING,
			),
			array( '%d', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);

		// No running row took the cursor (the import was stopped meanwhile, or
		// the write failed): the next batch would read this same page again
		// (CON-282). End the run and the tick chain here.
		if ( ! $saved ) {
			$completed = true;
		}

		return $this->batch_result(
			count( $ids ),
			$flush['sent'],
			$flush['failed'],
			max( 0, (int) $state['total_count'] - $processed ),
			$completed
		);
	}

	/**
	 * Mark the import failed — only while it is still running, so a cancel
	 * that landed meanwhile stays a cancel (PRO-3821). The stored reason is
	 * the error class and where it was thrown, never the message: a message
	 * can carry a customer's email.
	 */
	private function record_failure( int $job_id, \Throwable $e ): void {
		global $wpdb;
		$wpdb->update(
			$this->table_name(),
			array(
				'status'        => BackfillJobInterface::STATUS_FAILED,
				'error_message' => \Smaily\Connect\Support\DebugLog::where( $e ),
			),
			array(
				'id'     => $job_id,
				'status' => BackfillJobInterface::STATUS_RUNNING,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * The one shape process_batch() answers in, whatever happened.
	 *
	 * @return array{processed: int, sent: int, failed: int, remaining: int, completed: bool}
	 */
	private function batch_result( int $processed, int $sent, int $failed, int $remaining, bool $completed ): array {
		return array(
			'processed' => $processed,
			'sent'      => $sent,
			'failed'    => $failed,
			'remaining' => $remaining,
			'completed' => $completed,
		);
	}

	/**
	 * Drain the freshly-enqueued batch through the flusher. Repeats until a
	 * pass processes nothing (queue empty, or only retry-deferred rows remain —
	 * pending() excludes future next_retry_at, so the loop terminates), capped
	 * for safety. Deferred-retry rows are picked up by the recurring flusher.
	 * In a run, each pass waits its turn, and the drain stops when the run's
	 * budget is spent or a request failed: what it leaves goes out on the
	 * next run, or with the recurring flusher (CON-236).
	 *
	 * @return array{sent: int, failed: int, skipped: int}
	 */
	private function drain_queue( ?ImportPace $pace ): array {
		$totals = array(
			'sent'    => 0,
			'failed'  => 0,
			'skipped' => 0,
		);

		for ( $pass = 0; $pass < self::MAX_DRAIN_PASSES; $pass++ ) {
			if ( $pace !== null && ! $pace->may_send() ) {
				break;
			}
			$stats              = $this->flusher->flush( null, $pace );
			$totals['sent']    += $stats['sent'];
			$totals['failed']  += $stats['failed'];
			$totals['skipped'] += $stats['skipped'];
			if ( $stats['processed'] === 0 ) {
				break;
			}
		}

		return $totals;
	}

	/**
	 * The state row of one backfill — any job type, the legacy contacts one
	 * (target `smaily`) included — null before it was ever started, or false
	 * when the database could not read it (CON-282: a query error is not
	 * "never ran").
	 *
	 * @return array<string, mixed>|false|null
	 */
	public static function read_state( string $job_type, string $target = self::TARGET ): array|false|null {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE_SUFFIX;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status, processed_count, synced_count, sent_count, total_count, cursor_value, started_at, completed_at, error_message FROM {$table} WHERE job_type = %s AND target = %s",
				$job_type,
				$target
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		if ( is_array( $row ) ) {
			return $row;
		}

		return (string) ( $wpdb->last_error ?? '' ) !== '' ? false : null;
	}

	/** Whether this import's state row is `running` — queued or mid-walk — and not stalled. */
	public function is_running(): bool {
		return self::is_live( $this->job_type(), self::read_state( $this->job_type() ) );
	}

	/**
	 * Whether a state row is an import that runs now (queued or mid-walk) and
	 * has not stalled.
	 *
	 * @param array<string, mixed>|false|null $row A state row from read_state().
	 */
	public static function is_live( string $job_type, array|false|null $row ): bool {
		return is_array( $row )
			&& ( $row['status'] ?? '' ) === BackfillJobInterface::STATUS_RUNNING
			&& ! self::is_stalled( $job_type, $row );
	}

	/**
	 * A `running` import that nothing drives any more (PRO-3886): no batch of
	 * it is queued or running in Action Scheduler, and it started longer than
	 * STALL_GRACE_SECONDS ago. Deactivation cancels the queued batch, and a
	 * batch that dies on a fatal error schedules none. Read-only: the row is
	 * not rewritten and the import is not restarted — Import now does that.
	 * The status route asks this for the contact import as well (PRO-3902):
	 * it runs on the same tick hook, keyed by its job_type. The daily contact
	 * refresh restarts a stalled contact import (PRO-3981).
	 *
	 * @param array<string, mixed> $row A state row from read_state().
	 */
	public static function is_stalled( string $job_type, array $row ): bool {
		if ( ( $row['status'] ?? '' ) !== BackfillJobInterface::STATUS_RUNNING || ! function_exists( 'as_has_scheduled_action' ) ) {
			return false;
		}

		$started = strtotime( (string) ( $row['started_at'] ?? '' ) . ' UTC' );
		if ( $started === false || $started > time() - self::STALL_GRACE_SECONDS ) {
			return false;
		}

		return ! as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => $job_type ) );
	}

	/**
	 * One tick chain per import, as "Import now" starts it (CON-285): a
	 * batch that waits is replaced by one that runs now; a batch that runs
	 * now reads the restarted row on its next batch and schedules the next
	 * tick itself, so none is added beside it — two chains would send the
	 * same rows twice. Any import on the tick hook, the contact import
	 * included. Does nothing without Action Scheduler.
	 */
	public static function replace_tick_chain( string $job_type ): void {
		if ( ! function_exists( 'as_enqueue_async_action' ) || ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		$args = array( 'job_type' => $job_type );
		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, $args, EventQueue::AS_GROUP );
		if ( ! as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, $args, EventQueue::AS_GROUP ) ) {
			as_enqueue_async_action( BackfillJobInterface::TICK_HOOK, $args, EventQueue::AS_GROUP );
		}
	}

	/**
	 * Whether an action of $hook waits in Action Scheduler — pending, not
	 * the one that runs now (CON-285). A check that re-arms itself asks
	 * this: as_next_scheduled_action() answers `true` both for a running
	 * action and for a pending async one, so it cannot tell "only I run"
	 * from "another copy waits", and a second copy was queued.
	 *
	 * @param array<int|string, mixed>|null $args Only an action with exactly
	 *                                            these args; null = any args.
	 */
	public static function action_pending( string $hook, string $group, ?array $args = null ): bool {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return false;
		}

		$query = array(
			'hook'     => $hook,
			'group'    => $group,
			'status'   => 'pending', // ActionScheduler_Store::STATUS_PENDING.
			'per_page' => 1,
		);
		if ( $args !== null ) {
			$query['args'] = $args;
		}

		$ids = as_get_scheduled_actions( $query, 'ids' );

		return is_array( $ids ) && $ids !== array();
	}

	protected function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
