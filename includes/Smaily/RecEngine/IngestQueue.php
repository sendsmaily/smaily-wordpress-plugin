<?php
/**
 * Rec-engine durable ingest queue (backed by smly_rec_event_queue + AS).
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Privacy\AddressMatch;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin tables: interpolated values are $wpdb->prepare()d (dynamic IN() lists build placeholder strings); object-cache is N/A for a write-through queue / cleanup / DDL path.

/**
 * Persistent queue for events headed to the Smaily Recommendation Engine
 * ingest API: catalog (sub-PR 3.2), customers + orders (3.3),
 * identity.merge (3.3+). Browse events deliberately do NOT use this queue
 * — they go to a 30s transient buffer (migration 004 header, PLUGIN.md §3).
 *
 * This is the rec-engine sibling of Smaily\EventQueue (which serves the
 * Smaily marketing API via smly_plus_event_queue). They are separate on
 * purpose: different destination API, different table, and — critically —
 * different idempotency model. The rec queue carries an `event_uuid`
 * (CHAR(36), UNIQUE) that travels to the engine as the wire field
 * `event_id`. The engine deduplicates on (tenant_id, event_id), so a row
 * resent by an Action Scheduler retry — same row, same event_uuid — is
 * recognised as a duplicate and answered 200 {"deduplicated": true}
 * rather than double-applied. queue.event_uuid == HTTP body.event_id is a
 * pinned read/write-symmetry invariant (CatalogPayloadBuilder converts;
 * its test asserts the exact field name).
 *
 * Storage layout: rows in {prefix}smly_rec_event_queue, status
 * pending → sent (terminal happy path, incl. a deduplicated 200) or
 * pending → failed (terminal after max_attempts). A retry parks the row
 * with next_retry_at in the future; pending() skips rows not yet due.
 *
 * enqueue() uses INSERT IGNORE so a duplicate event_uuid (a double-fired
 * hook handing us the same uuid, or a re-enqueue race) is a silent no-op
 * rather than a fatal — idempotency at the DB layer, mirroring the
 * engine's own dedup.
 *
 * Not final: tests subclass to observe generate_uuid() / schedule without
 * standing up $wpdb + Action Scheduler. Same rationale as Smaily\Client
 * and EventQueue.
 */
class IngestQueue {

	public const TABLE_SUFFIX = 'smly_rec_event_queue';

	public const STATUS_PENDING = 'pending';
	public const STATUS_SENT    = 'sent';
	public const STATUS_FAILED  = 'failed';

	public const FLUSH_HOOK = 'smly_rec_flush_ingest';
	public const AS_GROUP   = 'smaily-rec-ingest';

	/** Mirrors the smly_rec_event_queue.max_attempts column default. */
	public const DEFAULT_MAX_ATTEMPTS = 5;

	/** Cap (chars) on each stored exchange field so the queue stays bounded (F3-44). */
	public const EXCHANGE_MAX = 10000;

	/**
	 * Persist an ingest event and ensure a flush is scheduled.
	 *
	 * @param string               $event_type  e.g. "catalog.upsert", "customer.upsert".
	 * @param string               $entity_id   Free-form identifier (product_id, user_id, order_id).
	 * @param array<string, mixed> $payload     JSON-serialisable data the flush job hands to PayloadBuilder.
	 * @param string|null          $event_uuid  Wire idempotency key; auto-generated (UUID v4) when null.
	 * @param string|null          $flush_hook  Action Scheduler hook to schedule for this row's endpoint;
	 *                                           null = the catalog flush hook (backward compatible).
	 * @param string|null          $flush_group AS group for $flush_hook; null = the catalog group.
	 *
	 * @return int|null Inserted row id on success; null when the payload can't be
	 *                  JSON-encoded, the insert errored, or the event_uuid was a
	 *                  duplicate that INSERT IGNORE skipped. Null is intentionally
	 *                  silent — callers are hot WP hooks that must not bail.
	 */
	public function enqueue(
		string $event_type,
		string $entity_id,
		array $payload,
		?string $event_uuid = null,
		?string $flush_hook = null,
		?string $flush_group = null
	): ?int {
		global $wpdb;

		$json = wp_json_encode( $payload );
		if ( $json === false ) {
			return null;
		}

		$uuid  = $event_uuid ?? $this->generate_uuid();
		$table = $this->table_name();

		// INSERT IGNORE: a duplicate event_uuid is a no-op (0 rows), never a
		// fatal. Table name interpolation is unavoidable (MySQL forbids
		// parameterising it); $table is controlled.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$affected = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$table}
					(event_type, entity_id, event_uuid, payload, created_at, attempts, max_attempts, status)
					VALUES (%s, %s, %s, %s, %s, %d, %d, %s)",
				$event_type,
				$entity_id,
				$uuid,
				$json,
				current_time( 'mysql', true ),
				0,
				self::DEFAULT_MAX_ATTEMPTS,
				self::STATUS_PENDING
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		if ( $affected === false || (int) $affected === 0 ) {
			// false = DB error; 0 = duplicate event_uuid ignored. No new row.
			return null;
		}

		$id = (int) $wpdb->insert_id;
		$this->maybe_schedule_flush( $flush_hook ?? self::FLUSH_HOOK, $flush_group ?? self::AS_GROUP );

		return $id;
	}

	/**
	 * Fetch the next batch of due pending events.
	 *
	 * "Due" = status pending AND (never retried OR next_retry_at has
	 * passed). Ordering by created_at keeps the queue FIFO so a product's
	 * catalog.delete can't overtake an earlier catalog.upsert for the same
	 * SKU. created_at is stored to the second, so the id breaks a tie: two
	 * rows for one product made in the same second still go out in the
	 * order they were created (PRO-3897). The flush job processes the batch
	 * and advances each row with mark_sent() / record_attempt() /
	 * mark_failed().
	 *
	 * The queue is shared across ingest endpoints (catalog, customers,
	 * orders — see the class doc). $event_types scopes a drain to one
	 * endpoint's rows so each flusher only sees rows it can build: the
	 * catalog flusher passes catalog.* and the customer flusher passes
	 * customer.*, and neither silently consumes the other's rows. null (the
	 * default) keeps the original unscoped behaviour — backward compatible.
	 *
	 * @param array<int, string>|null $event_types Restrict to these event
	 *        types; null/empty = every pending row regardless of type.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function pending( int $limit = 100, ?array $event_types = null ): array {
		global $wpdb;

		$table = $this->table_name();

		// Build the optional event_type filter as a placeholder list so the
		// values stay parameterised (never interpolated into the SQL).
		$type_clause = '';
		$type_args   = array();
		if ( is_array( $event_types ) && $event_types !== array() ) {
			$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );
			$type_clause  = " AND event_type IN ( {$placeholders} )";
			$type_args    = array_values( array_map( 'strval', $event_types ) );
		}

		$args = array_merge(
			array( self::STATUS_PENDING, current_time( 'mysql', true ) ),
			$type_args,
			array( $limit )
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		// The placeholder count is dynamic (optional event_type IN-list), so the
		// args are spread; the static replacement-count sniff can't follow that.
		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, event_type, entity_id, event_uuid, payload, created_at, attempts, max_attempts
					FROM {$table}
					WHERE status = %s AND ( next_retry_at IS NULL OR next_retry_at <= %s ){$type_clause}
					ORDER BY created_at ASC, id ASC
					LIMIT %d",
				...$args
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Whether any row of these event types still waits to be sent — due now
	 * or parked for a later retry (pending() leaves the parked ones out).
	 *
	 * @param array<int, string> $event_types
	 */
	public function has_pending( array $event_types ): bool {
		global $wpdb;

		$table        = $this->table_name();
		$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = %s AND event_type IN ( {$placeholders} ) LIMIT 1",
				self::STATUS_PENDING,
				...array_values( $event_types )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return $found !== null;
	}

	/**
	 * How many rows of these event types still wait to be sent — due now or
	 * parked for a later retry. The import run's backlog guard (CON-236).
	 *
	 * @param array<int, string> $event_types
	 */
	public function pending_count( array $event_types ): int {
		global $wpdb;

		if ( $event_types === array() ) {
			return 0;
		}

		$table        = $this->table_name();
		$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE status = %s AND event_type IN ( {$placeholders} )",
				self::STATUS_PENDING,
				...array_values( $event_types )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return (int) $count;
	}

	/**
	 * Whether a row of these event types is parked for a later retry — a
	 * flusher that must keep its rows in order (StockAlertFlusher, CON-360)
	 * sends nothing newer while one is.
	 *
	 * @param array<int, string> $event_types
	 */
	public function has_parked( array $event_types ): bool {
		global $wpdb;

		$table        = $this->table_name();
		$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = %s AND next_retry_at > %s AND event_type IN ( {$placeholders} ) LIMIT 1",
				self::STATUS_PENDING,
				current_time( 'mysql', true ),
				...array_values( $event_types )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return $found !== null;
	}

	/**
	 * Is a row of this event type for this entity still pending (due or
	 * retry-parked)? Lets a caller skip queuing a duplicate that the waiting
	 * row will cover — the flusher builds both from current state at send.
	 */
	public function has_pending_for( string $event_type, string $entity_id ): bool {
		global $wpdb;

		$table = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = %s AND event_type = %s AND entity_id = %s LIMIT 1",
				self::STATUS_PENDING,
				$event_type,
				$entity_id
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		return $found !== null;
	}

	/**
	 * Whether a row of these event types queued at or before $created_by
	 * (UTC `Y-m-d H:i:s`) — or, with $max_id, a row with an id up to $max_id
	 * — still waits to be sent, due now or parked for a retry. A row the
	 * engine refused for good is `failed`, not pending, and does not count.
	 * For the history progress report (CON-248): an import's rows are all in
	 * once none of them waits.
	 *
	 * @param array<int, string> $event_types
	 */
	public function has_pending_before( array $event_types, ?string $created_by, ?int $max_id = null ): bool {
		global $wpdb;

		$table        = $this->table_name();
		$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );
		$clause       = '';
		$args         = array_merge( array( self::STATUS_PENDING ), array_values( $event_types ) );
		if ( $created_by !== null ) {
			$clause .= ' AND created_at <= %s';
			$args[]  = $created_by;
		}
		if ( $max_id !== null ) {
			$clause .= ' AND id <= %d';
			$args[]  = $max_id;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = %s AND event_type IN ( {$placeholders} ){$clause} LIMIT 1",
				...$args
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber

		return $found !== null;
	}

	/** The newest row id of an event type, 0 when it has none. */
	public function last_id( string $event_type ): int {
		global $wpdb;

		$table = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$id = $wpdb->get_var(
			$wpdb->prepare( "SELECT MAX(id) FROM {$table} WHERE event_type = %s", $event_type )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		return (int) $id;
	}

	public function mark_sent( int $id ): void {
		global $wpdb;
		$wpdb->update(
			$this->table_name(),
			array( 'status' => self::STATUS_SENT ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public function mark_failed( int $id, string $error ): void {
		global $wpdb;
		$wpdb->update(
			$this->table_name(),
			array(
				'status'     => self::STATUS_FAILED,
				'last_error' => $error,
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Increment the attempt counter, record the error, and park the row
	 * for a future retry by stamping next_retry_at = now + $retry_in_seconds
	 * (computed in SQL against UTC_TIMESTAMP() so it stays timezone-correct
	 * without a PHP clock read). The flush job picks the backoff value via
	 * exponential policy and flips the row to STATUS_FAILED once attempts
	 * reaches max_attempts.
	 */
	public function record_attempt( int $id, string $error, int $retry_in_seconds = 60 ): void {
		global $wpdb;

		$table = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
					SET attempts = attempts + 1,
						last_error = %s,
						next_retry_at = ( UTC_TIMESTAMP() + INTERVAL %d SECOND )
					WHERE id = %d",
				$error,
				$retry_in_seconds,
				$id
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Persist the send-time exchange for a row: the exact request body POSTed
	 * (`sent_payload`, null when nothing was sent — e.g. a terminal skip) and a
	 * small JSON summary of the engine reply (`last_response`). Written by the
	 * flusher when a row reaches a terminal/retry state so the Event Log
	 * "Details" can show what we sent and what came back (F3-44). NEVER carries
	 * the Authorization header. Separate from mark_*() so those signatures (and
	 * the test doubles overriding them) stay unchanged.
	 */
	public function store_exchange( int $id, ?string $sent_payload, ?string $last_response ): void {
		global $wpdb;
		$wpdb->update(
			$this->table_name(),
			array(
				'sent_payload'  => $sent_payload,
				'last_response' => $last_response,
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Replace a row's payload with `{}` once nothing needs it — a privacy
	 * request's payload holds the address until the request ends (CON-431,
	 * PrivacyRequests).
	 */
	public function forget_payload( int $id ): void {
		global $wpdb;
		$wpdb->update(
			$this->table_name(),
			array( 'payload' => '{}' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/** Cap a stored exchange field at EXCHANGE_MAX chars, flagging the truncation. */
	public static function cap_exchange( string $text ): string {
		return strlen( $text ) <= self::EXCHANGE_MAX
			? $text
			: substr( $text, 0, self::EXCHANGE_MAX ) . '…[truncated]';
	}

	/** The row's last_error for an engine call that threw. */
	public static function http_error_message( ApiException $e ): string {
		return sprintf( 'http_%d %s', $e->getCode(), $e->error_code() );
	}

	/**
	 * The row's capped `last_response` for an engine call that threw: the
	 * status and the engine's error code, never its message, which can name
	 * the customer (CON-301).
	 */
	public static function http_error_response( ApiException $e ): string {
		return self::cap_exchange(
			(string) wp_json_encode(
				array(
					'http'       => $e->getCode(),
					'outcome'    => 'http_error',
					'error_code' => $e->error_code(),
				)
			)
		);
	}

	/**
	 * Revive terminally-`failed` rows back to `pending` so the recurring flushers
	 * re-attempt them (3.10.1, the recovery half of the Event Log). Resets the
	 * attempt counter + clears the retry-park + last_error so the row starts
	 * fresh. `$ids` null = every failed row; otherwise only the given ids.
	 *
	 * This is the merchant-driven "Retry failed" path — manual by design (3.10.1):
	 * a deterministic 4xx (validation) failure would loop forever under blind
	 * auto-retry, so re-driving is an explicit action. Returns the row count.
	 *
	 * @param int[]|null $ids
	 */
	public function reset_failed( ?array $ids = null ): int {
		global $wpdb;
		$table = $this->table_name();

		$set = 'SET status = %s, attempts = 0, next_retry_at = NULL, last_error = NULL';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		if ( $ids === null ) {
			$sql = $wpdb->prepare(
				"UPDATE {$table} {$set} WHERE status = %s",
				self::STATUS_PENDING,
				self::STATUS_FAILED
			);
		} else {
			$ids = array_values( array_filter( array_map( 'intval', $ids ), static fn ( int $i ): bool => $i > 0 ) );
			if ( $ids === array() ) {
				return 0;
			}
			$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
			$sql          = $wpdb->prepare(
				"UPDATE {$table} {$set} WHERE status = %s AND id IN ( {$placeholders} )",
				array_merge( array( self::STATUS_PENDING, self::STATUS_FAILED ), $ids )
			);
		}

		return (int) $wpdb->query( $sql );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Delete every row whose stored send-time copy carries this address
	 * (Art 17, PRO-2384). Returns the number of rows deleted.
	 *
	 * Rows enqueue an empty payload, so the address lives only in
	 * `sent_payload` (F3-44): a customer update's `email`, an order's
	 * `customer_email` plus its customer fields. `last_response` is the reply
	 * to that same copy, so deleting the row takes it too. The table has no
	 * contact key (Erkki, 2026-10-06: no schema change), so the match is on the
	 * text — the shared AddressMatch::json_string() (PRO-2448, PRO-3909): the
	 * address as a whole JSON string, compared binary. The stored copy is
	 * matched as written; the payload builders lowercase the address.
	 */
	public function delete_for_privacy_request( string $email ): int {
		global $wpdb;

		$where = AddressMatch::json_string( 'sent_payload', $email );
		if ( $where === null ) {
			return 0;
		}

		$table = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE {$where[0]}", $where[1] ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	}

	/**
	 * Delete the rows of one event type for these entities that can still be
	 * sent (Art 17, PRO-3906). Returns the number of rows deleted.
	 *
	 * "Can still be sent" is `pending` — due now, or parked for a retry
	 * (`next_retry_at`) — and `failed`, which the Event Log's Retry revives
	 * (reset_failed()). A `sent` row is never sent again. Customer and order
	 * rows carry no data of their own: the flusher builds them from the
	 * current user or order at send time, so a row left behind would send the
	 * erased customer to the engine again. The ids go out in chunks so one
	 * statement stays bounded for a customer with many orders.
	 *
	 * @param array<int, int|string> $entity_ids
	 */
	public function delete_unsent( string $event_type, array $entity_ids ): int {
		global $wpdb;

		$entity_ids = array_values( array_unique( array_map( 'strval', $entity_ids ) ) );
		$table      = $this->table_name();
		$deleted    = 0;

		foreach ( array_chunk( $entity_ids, 500 ) as $chunk ) {
			$placeholders = implode( ', ', array_fill( 0, count( $chunk ), '%s' ) );

			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			$deleted += (int) $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE status IN ( %s, %s ) AND event_type = %s AND entity_id IN ( {$placeholders} )",
					array_merge( array( self::STATUS_PENDING, self::STATUS_FAILED, $event_type ), $chunk )
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		}

		return $deleted;
	}

	/**
	 * Delete the finished (`sent` or `failed`) rows of these event types.
	 * Returns the number of rows deleted. A guest's back-in-stock request
	 * keeps the typed address only until the engine has answered (§6c rule
	 * 8, CON-360): StockAlertFlusher deletes its rows after every flush,
	 * whatever the answer.
	 *
	 * @param array<int, string> $event_types
	 */
	public function delete_finished( array $event_types ): int {
		global $wpdb;

		if ( $event_types === array() ) {
			return 0;
		}

		$table        = $this->table_name();
		$placeholders = implode( ', ', array_fill( 0, count( $event_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, a write-through cleanup (the file header's reason; reset_failed() re-enabled the last two); the event types go through placeholders.
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE status IN ( %s, %s ) AND event_type IN ( {$placeholders} )",
				array_merge( array( self::STATUS_SENT, self::STATUS_FAILED ), array_values( $event_types ) )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Make sure this queue's flush hooks have a pass queued after a re-drive.
	 * Public so the /events/retry endpoint can call it right after
	 * reset_failed(); the revived rows go out at the next scheduled pass
	 * (PRO-2323), since the deduplication below finds the recurring action
	 * already there.
	 *
	 * @param array<int, array{0: string, 1: string}> $hook_groups [hook, group] pairs.
	 */
	public function schedule_flushes( array $hook_groups ): void {
		foreach ( $hook_groups as $pair ) {
			$this->maybe_schedule_flush( $pair[0], $pair[1] );
		}
	}

	/**
	 * Ensure a flush pass is queued for the given endpoint hook. Deduplicated
	 * so multiple enqueues in one request collapse to a single AS row — and
	 * against the flusher's own recurring action, which is always scheduled,
	 * so the rows go out at the next scheduled pass rather than on a run-now
	 * kick (PRO-2323). The hook + group are passed in because the shared queue
	 * serves several endpoints (catalog, customers, …), each drained by its
	 * own flusher on its own hook.
	 */
	private function maybe_schedule_flush( string $flush_hook, string $flush_group ): void {
		if ( ! function_exists( 'as_enqueue_async_action' ) ) {
			return;
		}

		if ( function_exists( 'as_next_scheduled_action' )
			&& as_next_scheduled_action( $flush_hook, array(), $flush_group ) !== false
		) {
			return;
		}

		as_enqueue_async_action( $flush_hook, array(), $flush_group );
	}

	/**
	 * UUID v4 for the wire idempotency key. Protected so tests can stub a
	 * deterministic value without mocking the global.
	 */
	protected function generate_uuid(): string {
		return wp_generate_uuid4();
	}

	private function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
