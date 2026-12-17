<?php
/**
 * Idempotent backfill of existing WordPress users to Smaily as contacts.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Support\ContactLanguageResolver;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin tables: interpolated values are $wpdb->prepare()d (dynamic IN() lists build placeholder strings); object-cache is N/A for a write-through queue / cleanup / DDL path.

/**
 * Walks the WP user table in batches of 100, marking each user with a
 * _smaily_synced_at meta on successful upsert so re-runs only touch
 * users that have never been synced or whose last sync is older than the
 * "freshness window" (default 7 days).
 *
 * Lifecycle (driven by Action Scheduler — sub-PR 5 wires the recurring
 * tick into the Settings "Start backfill" button + the daily contact-sync
 * cron):
 *
 *   1. start() seeds a smly_plus_backfill_job row with total_count and
 *      status='running' — or, when the sync audience is empty, closes it as
 *      'completed' on the spot, because a walk could not sync anyone (PRO-1715).
 *   2. process_batch() handles up to $batch_size users, then either
 *      schedules the next iteration (when the cursor hasn't reached
 *      total_count) or marks status='completed'.
 *   3. A failed Smaily call — an HTTP error, or a refusing body code in an
 *      HTTP 200 answer (RetryPolicy, PRO-3904) — records error_message,
 *      leaves status='failed' and the cursor before the failing page, and
 *      stops the tick chain, so the UI shows the failure. The merchant
 *      retries with Start import — a new start() — which walks from the
 *      first user again (PRO-3868). Any other error in a batch stops the
 *      import the same way, with the error class and line as its reason
 *      (PRO-3902).
 *   4. A permanent refusing body code (TerminalDispatchException) skips
 *      that contact instead (PRO-3988): it is recorded with its user id and
 *      Smaily's reason in OPTION_REFUSED, not marked or counted as synced,
 *      and the walk goes on. Each upsert carries one contact, so the answer
 *      names the refused contact. The Event Log keeps a row for each one
 *      (EVENT_TYPE_REFUSED, its reason as the note — CON-431), beyond the
 *      MAX_LISTED_REFUSALS the panel lists. A page where Smaily refuses
 *      every contact it sends, two or more, is about the request, and stops
 *      the import as in 3.
 *   5. A contact whose payload cannot be built (it throws) is skipped and
 *      listed in OPTION_UNREADABLE, with the error class and line as its
 *      reason, and the walk goes on (CON-302). It never counts as a Smaily
 *      refusal in 4, and is listed apart from them (CON-305): Smaily never
 *      saw it.
 *   6. A run that ends — completed, failed, cancelled, or found stalled by
 *      the next start() — leaves one Event Log summary (CON-521,
 *      record_summary()): its times and counts, never a contact.
 *
 * The Smaily API call itself is delegated to a Client instance supplied
 * via constructor injection so tests don't need wp_remote_post mocks.
 *
 * Not final: REST endpoint + Bootstrap tests subclass with anonymous
 * doubles to short-circuit start() / process_batch() without exercising
 * the WP user-table read path. Same rationale as Smaily\Client.
 *
 * Implements BackfillJobInterface so it shares the REST endpoint + AS tick with
 * the rec-engine backfills (3.5); its process_batch() keeps its own optional
 * $batch_size, compatible with the no-arg interface method.
 */
class BackfillJob implements BackfillJobInterface {

	public const BACKFILL_TARGET = 'smaily';
	public const BACKFILL_TYPE   = 'contacts';

	public const TABLE_SUFFIX = 'smly_plus_backfill_job';
	public const META_KEY     = '_smaily_synced_at';

	/**
	 * The contacts Smaily refused for good in the current run (PRO-3988):
	 * `{count: int, contacts: list<{user_id: int, reason: string}>}`, the list
	 * capped at MAX_LISTED_REFUSALS. Cleared by start(). Autoload off; the
	 * reason never holds an email address.
	 */
	public const OPTION_REFUSED = 'smly_plus_contact_import_refused';

	/**
	 * The contacts of the current run whose payload could not be built
	 * (CON-302) — Smaily never saw them, so they are counted apart from
	 * OPTION_REFUSED (CON-305). Same shape, cap and rules; the reason is the
	 * error class and line.
	 */
	public const OPTION_UNREADABLE = 'smly_plus_contact_import_unreadable';

	/**
	 * The current run's own counts for its Event Log summary (CON-521):
	 * `{kind: 'refresh'|'import', started_at: string, sent: int, held_back:
	 * int}`. Written by start(), deleted by record_summary() — so each run
	 * leaves one summary. Autoload off; counts only.
	 */
	public const OPTION_RUN = 'smly_plus_contact_import_run';

	/** The Event Log summary of a daily refresh walk, start( false ) (CON-521). */
	public const EVENT_TYPE_REFRESH_SUMMARY = 'contact.refresh.summary';

	/** The Event Log summary of a merchant's contact import, start() (CON-521). */
	public const EVENT_TYPE_IMPORT_SUMMARY = 'contact.import.summary';

	/** A run's summary result when a new start() finds it stalled (PRO-3981). */
	public const RESULT_STALLED = 'stalled';

	/** How many contacts each skip list holds; `count` keeps the total. */
	public const MAX_LISTED_REFUSALS = 20;

	/**
	 * The Event Log row of a contact Smaily refused in the import (CON-431):
	 * a finished `skipped` row with the WordPress user id as its entity,
	 * REASON_REFUSED as its reason and the stored refusal as its note.
	 */
	public const EVENT_TYPE_REFUSED = 'contact.import';

	/** The reason code of that row. */
	public const REASON_REFUSED = 'import_refused';

	/**
	 * Default freshness window — users synced within this many seconds are
	 * skipped on re-run. 7 days, expressed as a literal so the file is
	 * loadable without WordPress's DAY_IN_SECONDS constant being available
	 * (e.g. from unit tests).
	 */
	public const DEFAULT_FRESHNESS_SECONDS = 7 * 86400;

	private Client $client;

	private int $freshness_seconds;

	private ?SubscriberPayloadBuilder $builder = null;

	private ?ContactLanguageResolver $language_resolver = null;

	private ?ContactAudience $audience = null;

	private ?EventQueue $queue;

	/** @var (callable(string): Client)|null */
	private $client_factory;

	/**
	 * @param Client                      $client         The `default` account's client.
	 * @param (callable(string): Client)|null $client_factory The client of an account key — each
	 *                                                    contact goes to its language's account in
	 *                                                    the account-per-language mode (CON-446).
	 *                                                    Null: every contact goes to $client.
	 */
	public function __construct( Client $client, int $freshness_seconds = self::DEFAULT_FRESHNESS_SECONDS, ?EventQueue $queue = null, ?callable $client_factory = null ) {
		$this->client            = $client;
		$this->freshness_seconds = $freshness_seconds;
		$this->queue             = $queue;
		$this->client_factory    = $client_factory;
	}

	/**
	 * Initialise (or reset) the backfill state row.
	 *
	 * Side-effect: clears every `_smaily_synced_at` user_meta so the next
	 * tick processes the full user list, not just the cohort outside the
	 * freshness window. Without this a second merchant-initiated "Start
	 * backfill" would mark itself "completed" after skipping every user
	 * as still-fresh — the actual POST /api/contact.php calls Erkki was
	 * waiting for never ran, so data never reached Smaily. The recurring
	 * background cron still benefits from the freshness optimization;
	 * only the merchant-driven start path resets it.
	 *
	 * @return int The backfill_job row id, or 0 when the row could not be
	 *             written (CON-286): nothing was started.
	 */
	public function start( bool $reset_freshness = true ): int {
		global $wpdb;

		$counts = count_users();
		$total  = (int) $counts['total_users'];

		$table = $this->table_name();

		// A run that nothing drives any more ends here: its summary first,
		// while its counts are still stored (CON-521).
		$previous = $this->current_state();
		if ( $previous !== null && AbstractBackfillJob::is_stalled( self::BACKFILL_TYPE, $previous ) ) {
			$this->record_summary( self::RESULT_STALLED );
		}

		// A new run lists only its own skipped contacts (PRO-3988, CON-305).
		delete_option( self::OPTION_REFUSED );
		delete_option( self::OPTION_UNREADABLE );

		// PRO-1715: with an empty audience the walk has nothing to POST, so the
		// run is recorded as finished right here rather than as 'running' with
		// an Action Scheduler tick as its only way out — on a quiet store that
		// tick can be minutes away, and until then the merchant watched a
		// progress spinner that never moved and cancelled by hand. Every user
		// is accounted for (each one would have been audience-skipped), so the
		// run completes at 100% with zero contacts synced.
		$nothing_to_sync = $this->has_empty_audience();

		// $reset_freshness=false is the daily-refresh path (F3-48.3): keep the
		// _smaily_synced_at markers so the walk re-syncs only users outside the
		// freshness window, not everyone. The merchant-driven "Start backfill"
		// keeps the default (true) — a deliberate full re-sync. A run that syncs
		// no-one has nothing to re-sync either, so it leaves the markers alone.
		//
		// Defensive against unit-test fakes that don't seed $wpdb->usermeta
		// (BackfillJobTest passes an anonymous stand-in). In production $wpdb
		// is always the WP-bootstrapped instance.
		if ( $reset_freshness && ! $nothing_to_sync && $wpdb instanceof \wpdb ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			$cleared = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
					self::META_KEY
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
			\Smaily\Connect\Support\DebugLog::write(
				sprintf(
					'[smaily-connect backfill.start] cleared %d freshness markers',
					is_numeric( $cleared ) ? (int) $cleared : 0
				)
			);
		}

		// Diagnostic logging — sub-PR 2.H.6. Erkki's staging shows AS
		// ticks completing with zero work; these lines let us see in
		// debug.log which decision branch fires. Drop these after the
		// pilot stabilises (Phase 4).
		\Smaily\Connect\Support\DebugLog::write(
			sprintf(
				'[smaily-connect backfill.start] total_users=%d table=%s',
				$total,
				$table
			)
		);

		// Table name interpolation: MySQL forbids parameterising it,
		// $table is composed from controlled values ($wpdb->prefix + a
		// private const). Real arguments are bound via %s / %d placeholders.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$written = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (job_type, target, status, total_count, processed_count, synced_count, started_at) VALUES (%s, %s, %s, %d, %d, 0, %s) ON DUPLICATE KEY UPDATE status = VALUES(status), total_count = VALUES(total_count), processed_count = 0, synced_count = 0, cursor_value = NULL, started_at = VALUES(started_at), completed_at = NULL, error_message = NULL",
				self::BACKFILL_TYPE,
				self::BACKFILL_TARGET,
				'running',
				$total,
				0,
				current_time( 'mysql', true )
			)
		);
		// The state row could not be written (CON-286, as CON-282 for the
		// Campaign Intelligence imports): nothing started. 0 tells the caller
		// to schedule no batch — the REST route answers start_failed.
		if ( $written === false ) {
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect backfill.start] the state row could not be written' );
			return 0;
		}

		update_option(
			self::OPTION_RUN,
			array(
				'kind'       => $reset_freshness ? 'import' : 'refresh',
				'started_at' => current_time( 'mysql', true ),
				'sent'       => 0,
				'held_back'  => 0,
			),
			false
		);

		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE job_type = %s AND target = %s",
				self::BACKFILL_TYPE,
				self::BACKFILL_TARGET
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		// Whether the row-id read failed, never the database's own text: it
		// can quote data, and debug logs are shared with support (CON-337).
		$database_error = isset( $wpdb->last_error ) && (string) $wpdb->last_error !== '';
		\Smaily\Connect\Support\DebugLog::write(
			sprintf(
				'[smaily-connect backfill.start] row_id=%d database_error=%s nothing_to_sync=%s',
				$id,
				$database_error ? 'yes' : 'no',
				$nothing_to_sync ? 'yes' : 'no'
			)
		);

		if ( $nothing_to_sync ) {
			$this->mark_nothing_to_sync( $id, $total );
			$this->record_summary( self::STATUS_COMPLETED );
		}

		return $id;
	}

	/**
	 * True when the contact-sync mode's audience is empty — the switch is off,
	 * the mode syncs no accounts, or nobody has opted in — so a walk cannot
	 * produce a single contact (PRO-1715). Shared by start() and the daily
	 * refresh so neither leaves work scheduled that has nothing to do.
	 */
	public function has_empty_audience(): bool {
		return $this->audience()->count_audience() === 0;
	}

	/**
	 * Close the freshly-seeded row as a finished run that synced no-one. Written
	 * as a second statement rather than folded into the INSERT because
	 * $wpdb->prepare() turns a null %s into an empty string, which a DATETIME
	 * NULL column will not take.
	 */
	private function mark_nothing_to_sync( int $job_id, int $total ): void {
		global $wpdb;

		$wpdb->update(
			$this->table_name(),
			array(
				// Every user is accounted for: with an empty audience each one
				// would have been skipped, so the walk is done before it starts.
				'processed_count' => $total,
				'synced_count'    => 0,
				'status'          => 'completed',
				'completed_at'    => current_time( 'mysql', true ),
			),
			array( 'id' => $job_id ),
			array( '%d', '%d', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Whether the daily refresh (F3-48.3) should (re)start a walk now. False
	 * while a walk is already draining — restarting would reset its cursor — and
	 * for one freshness window after the last completion, so each contact is
	 * re-synced about once per window instead of re-walked every daily tick.
	 * True when no walk has ever run, after a failed walk, and for a `running`
	 * walk that nothing drives any more (AbstractBackfillJob::is_stalled(),
	 * PRO-3981) — re-sending is safe, Smaily updates a contact by email.
	 */
	public function should_start_refresh(): bool {
		$state = $this->current_state();
		if ( $state === null ) {
			return true;
		}

		$status = isset( $state['status'] ) ? (string) $state['status'] : '';
		if ( $status === 'running' ) {
			return AbstractBackfillJob::is_stalled( self::BACKFILL_TYPE, $state );
		}

		if ( $status === 'completed' && ! empty( $state['completed_at'] ) ) {
			$completed = strtotime( (string) $state['completed_at'] . ' UTC' );
			if ( $completed !== false && ( time() - $completed ) < $this->freshness_seconds ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @return array<string, mixed>|null Backfill state row (status, started_at, completed_at), or null.
	 */
	private function current_state(): ?array {
		global $wpdb;

		if ( ! is_object( $wpdb ) ) {
			return null;
		}

		$table = $this->table_name();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT status, started_at, completed_at FROM {$table} WHERE job_type = %s AND target = %s",
				self::BACKFILL_TYPE,
				self::BACKFILL_TARGET
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Process the next chunk of users.
	 *
	 * Picks up where the previous batch left off via the row's cursor field
	 * (stored as the last seen user_id), syncs each user whose
	 * _smaily_synced_at meta is missing or stale, and updates
	 * processed_count + cursor.
	 *
	 * @return array{processed: int, remaining: int, completed: bool}
	 */
	public function process_batch( int $batch_size = 100 ): array {
		global $wpdb;

		$table = $this->table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$state = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status, cursor_value, processed_count, synced_count, total_count FROM {$table} WHERE job_type = %s AND target = %s",
				self::BACKFILL_TYPE,
				self::BACKFILL_TARGET
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		if ( ! is_array( $state ) ) {
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect backfill.batch] state row missing — start() was never run or insert failed' );
			return array(
				'processed' => 0,
				'remaining' => 0,
				'completed' => true,
			);
		}

		// The merchant cancelled the import after Action Scheduler had already
		// claimed this tick (PRO-3821), or an earlier batch failed (PRO-3868):
		// send nothing, leave the row as it is, and stop the tick chain. Only
		// a new start() takes the import out of either state.
		$status = isset( $state['status'] ) ? (string) $state['status'] : '';
		if ( $status === self::STATUS_CANCELLED || $status === self::STATUS_FAILED ) {
			\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect backfill.batch] import is %s — tick sends nothing', $status ) );
			return array(
				'processed' => 0,
				'remaining' => max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				'completed' => true,
			);
		}

		try {
			return $this->walk_batch( $state, $status, $batch_size );
		} catch ( \Throwable $e ) {
			// Anything but a Smaily answer (walk_batch handles those): a
			// database error, a transport that throws. Left to escape, it ends
			// the tick before the next one is scheduled and the row stays
			// `running` forever (PRO-3902, as PRO-3890 for the Campaign
			// Intelligence imports). Stop the import instead — only while it
			// is still running, so a cancel stays a cancel (PRO-3821). The
			// reason is the error class and where it was thrown, never the
			// message: a message can carry a customer's email. Start import
			// runs it again.
			$this->record_error(
				(int) $state['id'],
				\Smaily\Connect\Support\DebugLog::where( $e ),
				self::STATUS_RUNNING
			);
			return array(
				'processed' => 0,
				'remaining' => max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				'completed' => true,
			);
		}
	}

	/**
	 * Sync the next page of users, then write the progress.
	 *
	 * @param array<string, mixed> $state  The job row this batch read.
	 * @param string               $status The status this batch read.
	 * @return array{processed: int, remaining: int, completed: bool}
	 */
	private function walk_batch( array $state, string $status, int $batch_size ): array {
		global $wpdb;

		$table    = $this->table_name();
		$after    = isset( $state['cursor_value'] ) ? (int) $state['cursor_value'] : 0;
		$user_ids = $this->fetch_user_ids_after( $after, $batch_size );
		$users    = $this->hydrate_users( $user_ids );
		$synced   = 0;

		\Smaily\Connect\Support\DebugLog::write(
			sprintf(
				'[smaily-connect backfill.batch] state_id=%s status=%s processed=%s/%s cursor_after=%d fetched_users=%d',
				isset( $state['id'] ) ? (string) $state['id'] : '?',
				isset( $state['status'] ) ? (string) $state['status'] : '?',
				isset( $state['processed_count'] ) ? (string) $state['processed_count'] : '?',
				isset( $state['total_count'] ) ? (string) $state['total_count'] : '?',
				$after,
				count( $user_ids )
			)
		);

		$fresh_skips    = 0;
		$audience_skips = 0;
		$opt_out_skips  = 0;
		$refused        = array();
		$not_built      = array();
		$last_refusal   = '';
		$accounts       = new ContactAccount();
		$carry_over     = $this->client_factory !== null ? new UnsubscribeCarryOver( fn ( string $key ): Client => $this->client_for( $key ) ) : null;
		foreach ( $users as $user ) {
			// F3-48: only sync the mode's audience (consent → opted-in only;
			// legitimate interest → all; checkout-only → none). Walked-past but
			// not POSTed, like a fresh-skip — the cursor still advances.
			if ( ! $this->audience()->should_sync_user( $user ) ) {
				++$audience_skips;
				continue;
			}

			// An unsubscribe or delete in Smaily the store remembers
			// (CON-520): this send carries no status, so Smaily would create
			// the contact subscribed. Not synced, nor counted as synced.
			try {
				$held_back = OptOutMemory::remembers( (string) $user->user_email );
			} catch ( OptOutReadException $e ) {
				// The record could not be read (3.32.0 audit L2): stop here
				// with nothing sent, like a failed Smaily read below — the
				// run is failed and Start import (or the next daily refresh)
				// walks this contact again.
				\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect backfill.batch] user_id=%d %s', (int) $user->ID, $e->getMessage() ) );
				$this->count_run( $synced, $opt_out_skips );
				$this->record_error( (int) $state['id'], $e->getMessage(), $status );
				return array(
					'processed' => $synced,
					'remaining' => max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
					'completed' => true,
				);
			}
			if ( $held_back ) {
				++$opt_out_skips;
				continue;
			}

			if ( $this->is_fresh( (int) $user->ID ) ) {
				++$fresh_skips;
				continue;
			}

			try {
				$payload = $this->build_subscriber_payload( $user );
			} catch ( \Throwable $e ) {
				// A contact whose payload cannot be built (its stored data
				// throws) is skipped and listed like a refused contact, so it
				// cannot stop the import at the same place in every run
				// (CON-302). The error type and where it was thrown, never
				// its text (CON-301).
				$reason = \Smaily\Connect\Support\DebugLog::where( $e );
				\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect backfill.batch] user_id=%d not_built: %s', (int) $user->ID, $reason ) );
				$not_built[] = array(
					'user_id' => (int) $user->ID,
					'reason'  => $reason,
				);
				continue;
			}
			// The contact goes to its language's account (CON-446).
			$account_key = $accounts->for_language( isset( $payload['language'] ) ? (string) $payload['language'] : '' );
			$client      = $this->client_for( $account_key );
			try {
				// Sent without a status, it carries an unsubscribe the contact
				// made in another account (CON-480); a read that fails stops
				// the import below like a failed send, with nothing sent.
				$carried = $carry_over !== null ? $carry_over->unsubscribed_elsewhere( $client, $account_key, (string) $payload['email'] ) : null;
				if ( $carried === true ) {
					$payload['is_unsubscribed'] = 1;
				}
				$client->upsert_subscribers( array( $payload ) );
				// An HTTP 200 can still carry a refusal in Smaily's body code:
				// it throws like the queued sends (PRO-3862), so the contact
				// is not counted as synced (PRO-3904). A permanent code skips
				// the contact (PRO-3988); 225 stops the import.
				RetryPolicy::throw_if_refused_envelope( $client->last_exchange() );
				if ( $carried !== null && $carry_over !== null ) {
					$carry_over->remember( $account_key, (string) $payload['email'] );
				}
				update_user_meta( (int) $user->ID, self::META_KEY, time() );
				++$synced;
			} catch ( TerminalDispatchException $e ) {
				// Smaily refused this contact for good (PRO-3988): skip it and
				// go on, so one contact cannot stop every later one in every
				// run. Whether the refusal is about the request instead is
				// decided once the page is done, below. The reason is stored
				// without the address.
				\Smaily\Connect\Support\DebugLog::write(
					sprintf(
						'[smaily-connect backfill.batch] user_id=%d refused: %s',
						(int) $user->ID,
						$e->getMessage()
					)
				);
				$last_refusal = $e->getMessage();
				$refused[]    = array(
					'user_id' => (int) $user->ID,
					'reason'  => (string) preg_replace( '/[^\s@]+@[^\s@]+/', '[email]', $e->getMessage() ),
				);
			} catch ( ApiException $e ) {
				\Smaily\Connect\Support\DebugLog::write(
					sprintf(
						'[smaily-connect backfill.batch] user_id=%d upsert_failed: %s',
						(int) $user->ID,
						$e->getMessage()
					)
				);
				// Stop here and leave the row failed, its cursor before this
				// page: the progress write below would overwrite the failure
				// with running/completed and move the cursor past the users
				// of this page that were never sent (PRO-3868). Retry is a
				// new start(), which walks from the first user again.
				$this->count_run( $synced, $opt_out_skips );
				$this->record_error( (int) $state['id'], $e->getMessage(), $status );
				return array(
					'processed' => $synced,
					'remaining' => max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
					'completed' => true,
				);
			}
		}

		$this->count_run( $synced, $opt_out_skips );

		// Smaily refused every contact this page sent, and more than one: the
		// refusal is about the request, not about a contact, so the import
		// stops failed as for any other Smaily error (PRO-3988). A single
		// refused contact on a page is that contact's — on the daily refresh
		// it is often the only one a page sends.
		if ( count( $refused ) > 1 && $synced === 0 ) {
			$this->record_error( (int) $state['id'], $last_refusal, $status );
			return array(
				'processed' => 0,
				'remaining' => max( 0, (int) $state['total_count'] - (int) $state['processed_count'] ),
				'completed' => true,
			);
		}
		// A contact that was not built is not Smaily's refusal, so it never
		// counts toward the request-wide refusal above, and it is listed
		// apart from them (CON-305).
		$this->record_skipped( self::OPTION_REFUSED, $refused );
		$this->record_skipped( self::OPTION_UNREADABLE, $not_built );
		$this->log_refused( $refused );

		\Smaily\Connect\Support\DebugLog::write(
			sprintf(
				'[smaily-connect backfill.batch] synced=%d fresh_skipped=%d audience_skipped=%d opted_out_in_smaily=%d',
				$synced,
				$fresh_skips,
				$audience_skips,
				$opt_out_skips
			)
		);

		// Rows WALKED is the page the cursor query returned, not the users that
		// hydrated — so a user deleted between the two can't stall the cursor.
		$processed = (int) $state['processed_count'] + count( $user_ids );
		// F3-55: the cumulative "contacts synced" the UI shows — audience
		// members handled (POSTed now + already-fresh). processed_count keeps
		// counting rows WALKED (drives percent/ETA); the two diverge exactly
		// by the audience skips, which is the number Prike read as "30k
		// contacts go to Smaily".
		$synced_total = ( isset( $state['synced_count'] ) ? (int) $state['synced_count'] : 0 ) + $synced + $fresh_skips;
		$cursor       = empty( $user_ids ) ? $after : (int) end( $user_ids );
		$completed    = count( $user_ids ) < $batch_size;

		$updated = $wpdb->update(
			$table,
			array(
				'processed_count' => $processed,
				'synced_count'    => $synced_total,
				'cursor_value'    => (string) $cursor,
				'status'          => $completed ? 'completed' : 'running',
				'completed_at'    => $completed ? current_time( 'mysql', true ) : null,
			),
			// Written only while the status is still the one this batch read:
			// a cancel that lands while the batch sends stays a cancel
			// (PRO-3821).
			array(
				'id'     => (int) $state['id'],
				'status' => $status,
			),
			array( '%d', '%d', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( $completed && is_int( $updated ) && $updated > 0 ) {
			$this->record_summary( self::STATUS_COMPLETED );
		}

		return array(
			'processed' => $synced,
			'remaining' => max( 0, (int) $state['total_count'] - $processed ),
			'completed' => $completed,
		);
	}

	/**
	 * The next page of user ids after the cursor — the same `WHERE ID > cursor
	 * ORDER BY ID ASC LIMIT n` walk the rec-engine backfills use
	 * (CustomerBackfillJob::fetch_ids_after).
	 *
	 * PRO-1769: this used to ask get_users() for the FIRST $limit users every
	 * time and prune `ID > cursor` in PHP, so the second tick re-read page one,
	 * filtered every row away, and the empty page marked the whole job
	 * 'completed' — a store with more than one page of users imported only its
	 * first 100 while reporting success.
	 *
	 * @return int[]
	 */
	private function fetch_user_ids_after( int $after_id, int $limit ): array {
		global $wpdb;

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->users} WHERE ID > %d ORDER BY ID ASC LIMIT %d",
				$after_id,
				$limit
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( 'intval', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * @param int[] $user_ids
	 *
	 * @return \WP_User[]
	 */
	private function hydrate_users( array $user_ids ): array {
		if ( $user_ids === array() ) {
			return array();
		}

		return get_users(
			array(
				'fields'  => 'all',
				'include' => $user_ids,
				'orderby' => 'ID',
				'order'   => 'ASC',
			)
		);
	}

	private function is_fresh( int $user_id ): bool {
		$synced = (int) get_user_meta( $user_id, self::META_KEY, true );
		if ( $synced <= 0 ) {
			return false;
		}

		return ( time() - $synced ) < $this->freshness_seconds;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function build_subscriber_payload( \WP_User $user ): array {
		$payload = $this->payload_builder()->build( $user );

		// Language is resolved here (not in SubscriberPayloadBuilder) so the
		// single ContactLanguageResolver source — not get_user_locale — drives
		// both live-sync and this backfill. This is what makes the backfill the
		// corrective mass re-sync for a store whose contacts drifted to the WP
		// site locale (F3-47): each user is re-sent with the right language.
		// Omit on empty — absent leaves Smaily's value intact, empty wipes.
		$language = $this->language_resolver()->for_user( $user );
		if ( $language !== '' ) {
			$payload['language'] = $language;
		}

		return $payload;
	}

	private function client_for( string $account_key ): Client {
		if ( $account_key === Credentials::DEFAULT_ACCOUNT_KEY || $this->client_factory === null ) {
			return $this->client;
		}

		return ( $this->client_factory )( $account_key );
	}

	private function payload_builder(): SubscriberPayloadBuilder {
		if ( $this->builder === null ) {
			$this->builder = new SubscriberPayloadBuilder();
		}
		return $this->builder;
	}

	private function language_resolver(): ContactLanguageResolver {
		if ( $this->language_resolver === null ) {
			$this->language_resolver = new ContactLanguageResolver();
		}
		return $this->language_resolver;
	}

	private function audience(): ContactAudience {
		if ( $this->audience === null ) {
			$this->audience = new ContactAudience();
		}
		return $this->audience;
	}

	/**
	 * Add this page's skipped contacts to one of the run's lists:
	 * OPTION_REFUSED (PRO-3988) or OPTION_UNREADABLE (CON-305).
	 *
	 * @param array<int, array{user_id: int, reason: string}> $skipped
	 */
	private function record_skipped( string $option, array $skipped ): void {
		if ( $skipped === array() ) {
			return;
		}

		$stored   = get_option( $option );
		$contacts = is_array( $stored ) && is_array( $stored['contacts'] ?? null ) ? $stored['contacts'] : array();

		update_option(
			$option,
			array(
				'count'    => self::listed_count( $option ) + count( $skipped ),
				'contacts' => array_slice( array_merge( $contacts, $skipped ), 0, self::MAX_LISTED_REFUSALS ),
			),
			false
		);
	}

	/**
	 * One Event Log row per contact Smaily refused (CON-431), so every
	 * reason is kept, not only the first MAX_LISTED_REFUSALS. The reason is
	 * the plugin's own text with Smaily's code, never an address (CON-301).
	 *
	 * @param array<int, array{user_id: int, reason: string}> $refused
	 */
	private function log_refused( array $refused ): void {
		if ( $refused === array() ) {
			return;
		}
		foreach ( $refused as $contact ) {
			$this->queue()->record_skipped( self::EVENT_TYPE_REFUSED, (string) $contact['user_id'], self::REASON_REFUSED, $contact['reason'] );
		}
	}

	/**
	 * Add a page's sent and held-back contacts to the run's counts
	 * (CON-521). A run already summarised — a cancel that landed while the
	 * page was sent — has no counts left to add to.
	 */
	private function count_run( int $sent, int $held_back ): void {
		$run = get_option( self::OPTION_RUN );
		if ( ! is_array( $run ) || ( $sent === 0 && $held_back === 0 ) ) {
			return;
		}
		$run['sent']      = (int) ( $run['sent'] ?? 0 ) + $sent;
		$run['held_back'] = (int) ( $run['held_back'] ?? 0 ) + $held_back;
		update_option( self::OPTION_RUN, $run, false );
	}

	/**
	 * Leave the run's one Event Log summary (CON-521): its result
	 * (completed, failed, cancelled, stalled), when it started and ended,
	 * how many contacts it sent, how many Smaily refused, how many could not
	 * be read and how many an opt-out in Smaily held back (CON-520). Counts
	 * only — never a contact. Writes nothing for a run already summarised or
	 * one started before this version (no OPTION_RUN).
	 */
	public function record_summary( string $result ): void {
		$run = get_option( self::OPTION_RUN );
		if ( ! is_array( $run ) ) {
			return;
		}
		delete_option( self::OPTION_RUN );

		$this->queue()->record_summary(
			( $run['kind'] ?? '' ) === 'refresh' ? self::EVENT_TYPE_REFRESH_SUMMARY : self::EVENT_TYPE_IMPORT_SUMMARY,
			array(
				'result'     => $result,
				'started_at' => (string) ( $run['started_at'] ?? '' ),
				'ended_at'   => current_time( 'mysql', true ),
				'sent'       => (int) ( $run['sent'] ?? 0 ),
				'refused'    => self::listed_count( self::OPTION_REFUSED ),
				'unreadable' => self::listed_count( self::OPTION_UNREADABLE ),
				'held_back'  => (int) ( $run['held_back'] ?? 0 ),
			)
		);
	}

	/**
	 * The merchant cancelled the run (BackfillEndpoint): it leaves its one
	 * Event Log summary (CON-521); a run that already ended has left it and
	 * writes nothing.
	 */
	public function on_cancelled(): void {
		$this->record_summary( self::STATUS_CANCELLED );
	}

	/** The run's total of one skip list (OPTION_REFUSED, OPTION_UNREADABLE). */
	private static function listed_count( string $option ): int {
		$stored = get_option( $option );

		return is_array( $stored ) ? (int) ( $stored['count'] ?? 0 ) : 0;
	}

	private function queue(): EventQueue {
		if ( $this->queue === null ) {
			$this->queue = new EventQueue();
		}
		return $this->queue;
	}

	/**
	 * @param string $expected_status The status the row must still have; a row
	 *                                a cancel changed meanwhile is left alone
	 *                                (PRO-3821).
	 */
	private function record_error( int $job_id, string $message, string $expected_status ): void {
		global $wpdb;
		$updated = $wpdb->update(
			$this->table_name(),
			array(
				'status'        => 'failed',
				'error_message' => $message,
			),
			array(
				'id'     => $job_id,
				'status' => $expected_status,
			),
			array( '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( is_int( $updated ) && $updated > 0 ) {
			$this->record_summary( self::STATUS_FAILED );
		}
	}

	private function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}
}
