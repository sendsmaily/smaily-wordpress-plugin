<?php
/**
 * Shared D6 batch-flush engine for the rec-engine ingest endpoints.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportPace;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportRows;

defined( 'ABSPATH' ) || exit;

/**
 * The D6 per-item contract (RECENGINE_API_CONTRACT.md, DECISIONS F3-18) is
 * identical across the ingest endpoints — only four things differ per
 * endpoint: which event types to drain, the batch cap, the Client call, and
 * how a queue row becomes a wire object. This base holds the shared logic so
 * the three flushers (customers, orders, and — after the N-7 retrofit —
 * catalog) don't triplicate it; each subclass keeps its own Action Scheduler
 * hook/group and recurring tick (independent retry cycles), it just inherits
 * the D6 machinery.
 *
 * Shared (here): the flush() skeleton (gate → drain → build → send → split),
 * the errors[].index → batch_rows[index] split, the
 * processed+deduplicated+skipped+errors==total invariant, and the ApiException
 * terminal-4xx / transient-retry policy.
 *
 * Per-endpoint (subclass): event_types(), batch_size(), endpoint_label(),
 * send(), row_to_object(). The subclass owns its PayloadBuilder + entity
 * loader, and its FLUSH_HOOK / AS_GROUP constants (used by Bootstrap, not
 * here).
 *
 * Not final: tests subclass the concrete flushers to stub the entity loader.
 */
abstract class AbstractD6Flusher {

	/**
	 * Row-level retry backoff per attempt number (seconds): 1m, 5m, 15m,
	 * 1h, 6h. The recurring flush re-ticks; pending() only returns rows
	 * whose next_retry_at has passed.
	 *
	 * @var array<int, int>
	 */
	private const RETRY_BACKOFF = array( 60, 300, 900, 3600, 21600 );

	protected IngestQueue $queue;
	protected RecEngineSettings $settings;

	/** @var callable(): Client */
	protected $client_factory;

	/**
	 * Why the current row_to_object() call returned null — a reason code the
	 * Event Log words for the merchant (CON-330), '' when the skip names none.
	 * Cleared before each row.
	 */
	protected string $skip_reason = '';

	/**
	 * @param callable(): Client $client_factory Builds a rec-engine Client from the stored
	 *                                          tenant config (with a small max_attempts).
	 */
	public function __construct( IngestQueue $queue, RecEngineSettings $settings, callable $client_factory ) {
		$this->queue          = $queue;
		$this->settings       = $settings;
		$this->client_factory = $client_factory;
	}

	/**
	 * Queue event types this flusher drains (so it never consumes another
	 * endpoint's rows from the shared queue).
	 *
	 * @return array<int, string>
	 */
	abstract protected function event_types(): array;

	/** Default batch ceiling (catalog/customers 100; orders 50). */
	abstract protected function batch_size(): int;

	/** Endpoint name for the invariant-violation log line. */
	abstract protected function endpoint_label(): string;

	/**
	 * POST the batch to the endpoint's Client method; returns the decoded D6
	 * response. Throws ApiException on HTTP failure.
	 *
	 * @param array<int, array<string, mixed>> $batch
	 *
	 * @return array<string, mixed>
	 */
	abstract protected function send( array $batch ): array;

	/**
	 * Turn one queue row into its wire object, or null for a terminal skip
	 * (the entity vanished, or is no longer in a sendable state).
	 *
	 * @param array<string, mixed> $row
	 *
	 * @return array<string, mixed>|null
	 */
	abstract protected function row_to_object( array $row ): ?array;

	/** May this flusher talk to the engine at all? (PRO-1893; the backfills ask too.) */
	public function sending_allowed(): bool {
		return $this->settings->sending_allowed();
	}

	/**
	 * Rows of this flusher's event types still waiting to be sent — due now
	 * or parked for a later retry. Read by an import run's backlog guard
	 * (ImportPace::BACKLOG_ROWS, CON-236).
	 */
	public function backlog(): int {
		return $this->queue->pending_count( $this->event_types() );
	}

	/**
	 * Process up to $batch_size due rows (defaults to the endpoint's cap).
	 *
	 * An import run passes its $pace (CON-236): the request waits its turn,
	 * and a request that fails as a whole ends the run (a 429 with the
	 * engine's wait).
	 *
	 * @return array{processed: int, sent: int, failed: int, retried: int, skipped: int}
	 */
	public function flush( ?int $batch_size = null, ?ImportPace $pace = null ): array {
		$stats = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'retried'   => 0,
			'skipped'   => 0,
		);

		if ( ! $this->sending_allowed() ) {
			return $stats;
		}

		$limit = $batch_size ?? $this->batch_size();
		$rows  = $this->queue->pending( $limit, $this->event_types() );
		if ( $rows === array() ) {
			return $stats;
		}

		$objects    = array();
		$batch_rows = array();
		foreach ( $rows as $row ) {
			++$stats['processed'];
			$id = (int) ( $row['id'] ?? 0 );
			$this->skip_reason = '';
			try {
				$object = $this->row_to_object( $row );
			} catch ( \Throwable $e ) {
				// A record whose payload cannot be built (its stored data
				// throws) fails alone: the rest of the batch is sent, and an
				// import or a live flush that meets it goes on (CON-302). Left
				// pending, it would come first in every later flush of its
				// event type and stop each one. Terminal — the same data throws
				// again; Retry in the Event Log runs it again. The error type
				// and where it was thrown, never its text (CON-301).
				$this->queue->mark_failed( $id, \Smaily\Connect\Support\DebugLog::where( $e ) );
				$this->queue->store_exchange( $id, null, (string) wp_json_encode( array( 'outcome' => 'not_built' ) ) );
				++$stats['failed'];
				continue;
			}

			if ( $object === null ) {
				// Terminal skip — mark sent so the row leaves the queue. Record
				// the skip (nothing was POSTed) so the Event Log doesn't read a
				// bare "sent" with no trace of what happened (F3-44).
				$this->queue->mark_sent( $id );
				$this->queue->store_exchange( $id, null, $this->skip_response( $this->skip_reason ) );
				++$stats['skipped'];
				continue;
			}

			$objects[]    = $object;
			$batch_rows[] = $row;
		}

		if ( $objects === array() ) {
			return $stats;
		}

		if ( $pace !== null ) {
			$pace->await_turn();
		}

		try {
			$response = $this->send( $objects );
			$this->apply_response( $response, $batch_rows, $objects, $stats );
		} catch ( ApiException $e ) {
			if ( $pace !== null ) {
				$pace->record_failure( $e );
			}
			$terminal = $this->is_terminal( $e );
			foreach ( $batch_rows as $index => $row ) {
				$this->handle_failure( $row, $objects[ $index ], $e, $terminal, $stats );
			}
		}

		return $stats;
	}

	/**
	 * Apply a 2xx response to the index-aligned batch. Default = the D6
	 * per-item split below; the one non-D6 ingest endpoint (catalog/remove §3b
	 * — response {ok, removed_products, rows_tombstoned, not_found}, no
	 * per-item errors[]) overrides this so the shared flush skeleton (gate →
	 * drain → build → send) and the ApiException terminal/retry policy stay
	 * inherited, not copied.
	 *
	 * @param array<string, mixed>                                            $response
	 * @param array<int, array<string, mixed>>                                $batch_rows
	 * @param array<int, array<string, mixed>>                                $objects    Wire objects, index-aligned with $batch_rows.
	 * @param array{processed:int,sent:int,failed:int,retried:int,skipped:int} $stats
	 */
	protected function apply_response( array $response, array $batch_rows, array $objects, array &$stats ): void {
		$this->apply_d6_response( $response, $batch_rows, $objects, $stats );
	}

	/**
	 * Split an index-aligned batch by the D6 response: rows named in errors[]
	 * fail, every other row succeeded (processed or deduplicated).
	 *
	 * @param array<string, mixed>                                            $response
	 * @param array<int, array<string, mixed>>                                $batch_rows
	 * @param array<int, array<string, mixed>>                                $objects    Wire objects, index-aligned with $batch_rows.
	 * @param array{processed:int,sent:int,failed:int,retried:int,skipped:int} $stats
	 */
	private function apply_d6_response( array $response, array $batch_rows, array $objects, array &$stats ): void {
		$errors = ( isset( $response['errors'] ) && is_array( $response['errors'] ) ) ? $response['errors'] : array();

		$failed_index = array();
		foreach ( $errors as $error ) {
			if ( ! is_array( $error ) || ! isset( $error['index'] ) ) {
				continue;
			}
			$index = (int) $error['index'];
			if ( ! isset( $batch_rows[ $index ] ) ) {
				continue;
			}
			$failed_index[ $index ] = true;
			$id                     = (int) ( $batch_rows[ $index ]['id'] ?? 0 );
			$this->queue->mark_failed( $id, $this->item_error_message( $error ) );
			$this->queue->store_exchange( $id, $this->trim_json( $objects[ $index ] ?? null ), $this->response_json( 200, 'rejected', $error ) );
			++$stats['failed'];
		}

		$skipped_index = $this->skipped_indexes( $response );
		$accepted      = array();
		foreach ( $batch_rows as $index => $row ) {
			if ( isset( $failed_index[ $index ] ) ) {
				continue;
			}
			$id = (int) ( $row['id'] ?? 0 );
			$this->queue->mark_sent( $id );
			$this->queue->store_exchange( $id, $this->trim_json( $objects[ $index ] ?? null ), $this->response_json( 200, 'accepted' ) );
			++$stats['sent'];

			// An order skipped as older than the horizon was not stored.
			if ( isset( $skipped_index[ $index ] ) ) {
				continue;
			}
			$this->on_stored( $row, $objects[ $index ] ?? array() );

			// An import's row the engine stored counts on its run (CON-248).
			$mark = ImportRows::of( $row );
			if ( $mark !== null ) {
				$accepted[] = $mark;
			}
		}
		ImportRows::record_accepted( $accepted );

		$this->assert_invariant( $response, count( $batch_rows ), count( $errors ) );
	}

	/**
	 * Called for each row the engine stored (accepted, not in errors[] or
	 * skipped_orders[]) after it is marked sent. No-op by default.
	 *
	 * @param array<string, mixed> $row
	 * @param array<string, mixed> $sent The wire object this row sent.
	 */
	protected function on_stored( array $row, array $sent ): void {
	}

	/**
	 * The batch indexes the engine answered 200 and did not store (contract
	 * v1.20.0 §5 `skipped_orders[]`: an order older than the history horizon).
	 * Absent when nothing was skipped.
	 *
	 * @param array<string, mixed> $response
	 * @return array<int, true>
	 */
	private function skipped_indexes( array $response ): array {
		$skipped = array();
		foreach ( (array) ( $response['skipped_orders'] ?? array() ) as $entry ) {
			if ( is_array( $entry ) && isset( $entry['index'] ) && is_numeric( $entry['index'] ) ) {
				$skipped[ (int) $entry['index'] ] = true;
			}
		}

		return $skipped;
	}

	/**
	 * The engine's counts must reconcile with the batch size:
	 * processed + deduplicated + skipped + errors.length == total. `skipped`
	 * (contract v1.20.0 §5) counts orders older than the history horizon that
	 * the engine answered 200 and did not store; it is absent (= 0) when none
	 * were. A mismatch is an engine-side bug; log it (the row states already
	 * followed errors[], which is authoritative).
	 *
	 * @param array<string, mixed> $response
	 */
	private function assert_invariant( array $response, int $total, int $error_count ): void {
		$processed    = isset( $response['processed'] ) ? (int) $response['processed'] : 0;
		$deduplicated = isset( $response['deduplicated'] ) ? (int) $response['deduplicated'] : 0;
		$skipped      = isset( $response['skipped'] ) ? (int) $response['skipped'] : 0;

		if ( $processed + $deduplicated + $skipped + $error_count === $total ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		\Smaily\Connect\Support\DebugLog::write(
			sprintf(
				'[smaily-connect] D6 invariant violation on %s ingest: processed(%d) + deduplicated(%d) + skipped(%d) + errors(%d) != batch(%d). Engine-side bug?',
				$this->endpoint_label(),
				$processed,
				$deduplicated,
				$skipped,
				$error_count,
				$total
			)
		);
	}

	/**
	 * The row's last_error for an item the engine refused: the field it named,
	 * never its message, which can name the customer (CON-301).
	 *
	 * @param array<string, mixed> $error A single errors[] entry.
	 */
	protected function item_error_message( array $error ): string {
		$field = isset( $error['field'] ) ? (string) $error['field'] : '';
		return sprintf( 'd6_item_error field=%s', $field );
	}

	/**
	 * @param array<string, mixed>                                            $row
	 * @param array<string, mixed>                                            $object The wire object this row sent.
	 * @param array{processed:int,sent:int,failed:int,retried:int,skipped:int} $stats
	 */
	private function handle_failure( array $row, array $object, ApiException $e, bool $terminal, array &$stats ): void {
		$id       = (int) ( $row['id'] ?? 0 );
		$attempts = (int) ( $row['attempts'] ?? 0 );
		$max      = (int) ( $row['max_attempts'] ?? IngestQueue::DEFAULT_MAX_ATTEMPTS );
		$message  = IngestQueue::http_error_message( $e );

		$sent     = $this->trim_json( $object );
		$response = IngestQueue::http_error_response( $e );

		if ( $terminal || $attempts + 1 >= $max ) {
			$this->queue->mark_failed( $id, $message );
			$this->queue->store_exchange( $id, $sent, $response );
			++$stats['failed'];
			return;
		}

		// A 429 parks the row for at least the engine's wait (contract §2).
		$retry_in = max( $this->backoff_seconds( $attempts + 1 ), $e->getCode() === 429 ? (int) $e->retry_after() : 0 );
		$this->queue->record_attempt( $id, $message, $retry_in );
		$this->queue->store_exchange( $id, $sent, $response );
		++$stats['retried'];
	}

	private function is_terminal( ApiException $e ): bool {
		$status = $e->getCode();
		return $status >= 400 && $status < 500 && 429 !== $status;
	}

	private function backoff_seconds( int $attempt ): int {
		$index = max( 0, min( $attempt - 1, count( self::RETRY_BACKOFF ) - 1 ) );
		return self::RETRY_BACKOFF[ $index ];
	}

	/**
	 * JSON-encode + cap a value for the stored `sent_payload` (F3-44). Returns
	 * '' for null / unencodable so the column stores an empty string, not a
	 * literal "null". Protected so an apply_response() override stores its
	 * exchanges through the same bounded encoder.
	 *
	 * @param mixed $value
	 */
	protected function trim_json( $value ): string {
		if ( $value === null ) {
			return '';
		}
		$json = wp_json_encode( $value );
		return is_string( $json ) ? $this->trim_text( $json ) : '';
	}

	/** Cap a string at IngestQueue::EXCHANGE_MAX chars, flagging the truncation. */
	protected function trim_text( string $text ): string {
		return IngestQueue::cap_exchange( $text );
	}

	/**
	 * `last_response` for a terminal-skip row — nothing was POSTed. A reason
	 * code, when the skip names one, is stored as `reason`: the key
	 * EventQueue::skip_reason() reads for the Event Log (CON-330).
	 */
	private function skip_response( string $reason ): string {
		$response = array(
			'outcome' => 'skipped',
			'note'    => 'row not in a sendable state (entity gone, no longer a confirmed sale, no product lines, or no customer email) — nothing was POSTed',
		);
		if ( $reason !== '' ) {
			$response['reason'] = $reason;
		}
		return (string) wp_json_encode( $response );
	}

	/**
	 * `last_response` JSON for a per-item D6 outcome (accepted / rejected).
	 *
	 * @param array<string, mixed>|null $error D6 errors[] entry for a rejected row.
	 */
	protected function response_json( int $http, string $outcome, ?array $error = null ): string {
		$payload = array(
			'http'    => $http,
			'outcome' => $outcome,
		);
		if ( $error !== null ) {
			// The field only, never the engine's message (CON-301).
			$payload['error'] = array(
				'field' => isset( $error['field'] ) ? (string) $error['field'] : '',
			);
		}
		return $this->trim_text( (string) wp_json_encode( $payload ) );
	}
}
