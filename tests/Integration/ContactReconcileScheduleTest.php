<?php
/**
 * Integration: the unsubscribe sync-back from Smaily runs on its own action
 * every 15 minutes, no longer in the daily contact tick (CON-511).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Report\ConnectionHealth;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;
use Smaily\Connect\Tests\Integration\Support\SmailyActionLog;
use Smaily_Connect\Integrations\WooCommerce\Profile_Settings;

/**
 * The REAL action on its Action Scheduler hook, the REAL ContactReconciler and
 * the REAL registration. Only the Smaily transport is faked, at the
 * pre_http_request seam: an action-log read answers $log (a list of rows,
 * served as Smaily serves them — SmailyActionLog, CON-522 —, a `{code}` body
 * Smaily refuses the read with, or an HTTP status it fails with), and every
 * request is recorded. The
 * account-per-language mode is covered by AccountPerLanguageConsentReadTest,
 * which drives the same action.
 */
final class ContactReconcileScheduleTest extends TestCase {

	/** @var array<int, int> */
	private array $created_users = array();

	/** @var array<int, int> Action ids a test created in Action Scheduler. */
	private array $actions = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			self::markTestSkipped( 'Action Scheduler not loaded.' );
		}
		EnvScrub::reset();

		update_option( 'smly_plus_setup_completed', true );
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '1' );
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::MODE_CONSENT );
		update_option( Router::OPTION_MODE, Router::MODE_SINGLE );
		PipelineFixture::seed_credentials();
		$this->forget_clients();
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->created_users as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->created_users = array();

		foreach ( $this->actions as $action_id ) {
			\ActionScheduler::store()->delete_action( (string) $action_id );
		}
		$this->actions = array();

		// The daily tick starts the contact refresh.
		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array(), EventQueue::AS_GROUP );

		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::DEFAULT_MODE );
		$this->forget_clients();
		EnvScrub::reset();

		// Leave the suite the recurring actions it expects.
		delete_option( Bootstrap::OPTION_AS_JOBS_VERIFIED );
		Bootstrap::instance()->register_action_scheduler_jobs();

		parent::tearDown();
	}

	public function test_the_registration_arms_the_action_every_15_minutes(): void {
		as_unschedule_all_actions( ContactReconciler::HOOK, array(), ContactReconciler::AS_GROUP );
		// The update path: Activation drops the marker, the next init arms the set.
		delete_option( Bootstrap::OPTION_AS_JOBS_VERIFIED );

		Bootstrap::instance()->register_action_scheduler_jobs();

		$actions = as_get_scheduled_actions(
			array(
				'hook'   => ContactReconciler::HOOK,
				'group'  => ContactReconciler::AS_GROUP,
				'status' => \ActionScheduler_Store::STATUS_PENDING,
			)
		);
		self::assertCount( 1, $actions );
		$schedule = reset( $actions )->get_schedule();
		self::assertTrue( $schedule->is_recurring() );
		self::assertSame( 15 * MINUTE_IN_SECONDS, (int) $schedule->get_recurrence() );
	}

	public function test_an_unsubscribe_in_smaily_reaches_the_store(): void {
		$user = $this->make_subscriber();

		$requests = $this->run_action( $this->optout( 7, $user ) );

		self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ), 'The store shows the contact unsubscribed.' );
		self::assertSame( array( '0' ), $this->history_reads( $requests ) );
		self::assertSame( 7, (int) get_option( ContactReconciler::OPTION_CURSOR ) );

		// The next run reads from where this one stopped.
		self::assertSame( array( '7' ), $this->history_reads( $this->run_action( array() ) ) );
	}

	public function test_a_read_smaily_does_not_answer_keeps_the_cursor_and_is_retried(): void {
		update_option( ContactReconciler::OPTION_CURSOR, 5, false );
		$user = $this->make_subscriber();

		$requests = $this->run_action( 500 );

		self::assertNotSame( array(), $this->history_reads( $requests ), 'Smaily was asked.' );
		self::assertSame( 5, (int) get_option( ContactReconciler::OPTION_CURSOR ), 'The cursor does not move.' );
		self::assertSame( 1, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );

		$requests = $this->run_action( $this->optout( 9, $user ) );

		self::assertSame( array( '5' ), $this->history_reads( $requests ), 'The next run reads the same deltas again.' );
		self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );
		self::assertSame( 9, (int) get_option( ContactReconciler::OPTION_CURSOR ) );
	}

	/**
	 * CON-522: Smaily answers an action-log read it refuses with HTTP 200 and
	 * `{"code":203}`. That is not an empty log: the cursor stays, the debug
	 * log and the installation report's health carry the code (never
	 * Smaily's message), and the next run reads the same deltas again.
	 */
	public function test_a_read_smaily_refuses_keeps_the_cursor_is_reported_and_is_retried(): void {
		update_option( ContactReconciler::OPTION_CURSOR, 5, false );
		$user = $this->make_subscriber();

		$log      = (string) tempnam( sys_get_temp_dir(), 'smly-reconcile-log' );
		$previous = (string) ini_set( 'error_log', $log );
		try {
			$requests = $this->run_action(
				array(
					'code'    => 203,
					'message' => 'Invalid actions for refused@example.test',
				)
			);
			$written  = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $log );
		}

		self::assertSame( array( '5' ), $this->history_reads( $requests ), 'Smaily was asked once.' );
		self::assertSame( 5, (int) get_option( ContactReconciler::OPTION_CURSOR ), 'The cursor does not move.' );
		self::assertStringContainsString( '[smaily-connect contact.reconcile] skipped account default: ', $written );
		self::assertStringContainsString( 'smaily_code=203', $written );
		self::assertStringNotContainsString( 'refused@example.test', $written );
		self::assertStringNotContainsString( 'Invalid actions', $written );
		self::assertSame( 'history_refused_203', ( new ConnectionHealth() )->smaily( 'testsub' )['last_error_code'] );

		$requests = $this->run_action( $this->optout( 9, $user ) );

		self::assertSame( array( '5' ), $this->history_reads( $requests ), 'The next run reads the same deltas again.' );
		self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );
		self::assertSame( 9, (int) get_option( ContactReconciler::OPTION_CURSOR ) );
		self::assertNull( ( new ConnectionHealth() )->smaily( 'testsub' )['last_error_code'], 'A read Smaily serves is healthy again.' );
	}

	/**
	 * CON-522: where the filter names no action Smaily knows, Smaily answers
	 * every type. A send, view, click, bounce, create or modify row is no
	 * opt-out: the subscribed customer stays subscribed, nothing is
	 * remembered or queued, and the cursor moves past the page.
	 */
	public function test_actions_outside_the_reconcile_set_change_nothing_but_the_cursor(): void {
		global $wpdb;
		update_option( ContactReconciler::OPTION_CURSOR, 5, false );
		$user  = $this->make_subscriber();
		$email = (string) get_userdata( $user )->user_email;

		$rows = array();
		$seq  = 5;
		foreach ( array( 'send', 'view', 'click', 'bounce', 'create', 'modify' ) as $action ) {
			$rows[] = array(
				'seq_id' => ++$seq,
				'email'  => $email,
				'action' => $action,
			);
		}
		$queued = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}smly_plus_event_queue" );

		// Smaily answering every type, whatever the filter named.
		$every_type = static function ( $pre, $args, $url ) use ( $rows ) {
			if ( strpos( (string) $url, 'history' ) === false ) {
				return $pre;
			}
			$pre['body'] = wp_json_encode( $rows );
			return $pre;
		};
		add_filter( 'pre_http_request', $every_type, 20, 3 );
		try {
			$this->run_action( array() );
		} finally {
			remove_filter( 'pre_http_request', $every_type, 20 );
		}

		self::assertSame( 1, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ), 'The customer stays subscribed.' );
		self::assertSame( 0, OptOutMemory::remembered_at( $email ), 'Nothing is remembered.' );
		self::assertSame( $queued, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}smly_plus_event_queue" ), 'Nothing is queued.' );
		self::assertSame( $seq, (int) get_option( ContactReconciler::OPTION_CURSOR ), 'The cursor moves past the page.' );
	}

	public function test_nothing_is_read_while_contact_sync_and_the_welcome_are_off(): void {
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '' );
		update_option( HookHandler::OPTION_WELCOME_ENABLED, false );
		$user = $this->make_subscriber();

		$requests = $this->run_action( $this->optout( 7, $user ) );

		self::assertSame( array(), $requests );
		self::assertSame( 1, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );
	}

	/**
	 * CON-511 addendum (CQ-L3, Erkki's decision): with contact sync off but
	 * the welcome on, a tick in the store still subscribes the shopper in
	 * Smaily (CON-510), so the sync-back still reads Smaily: an unsubscribe
	 * there clears the store's record, and the checkout shows the box again
	 * so the shopper can subscribe from the store once more.
	 */
	public function test_with_contact_sync_off_and_the_welcome_on_an_unsubscribe_in_smaily_reaches_the_store(): void {
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '' );
		update_option( HookHandler::OPTION_WELCOME_ENABLED, true );
		$user = $this->make_subscriber();
		wp_set_current_user( $user );
		self::assertTrue( Profile_Settings::current_user_subscribed(), 'A subscriber gets no box at checkout.' );

		$requests = $this->run_action( $this->optout( 7, $user ) );

		self::assertSame( array( '0' ), $this->history_reads( $requests ) );
		self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ), 'The store shows the contact unsubscribed.' );
		self::assertFalse( Profile_Settings::current_user_subscribed(), 'The checkout shows the box again.' );
	}

	/**
	 * CON-520: every contact sync mode reads Smaily, so an unsubscribe there
	 * reaches the store and is remembered (OptOutMemory) in each one.
	 */
	public function test_every_mode_reads_unsubscribes(): void {
		foreach ( array( ContactSyncMode::MODE_LEGITIMATE_INTEREST, ContactSyncMode::MODE_CHECKOUT_OPTIN ) as $seq => $mode ) {
			update_option( ContactSyncMode::OPTION_MODE, $mode );
			$user = $this->make_subscriber();

			$requests = $this->run_action( $this->optout( 20 + $seq, $user ) );

			self::assertNotSame( array(), $this->history_reads( $requests ), $mode . ' reads Smaily.' );
			self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ), $mode );
			self::assertGreaterThan( 0, OptOutMemory::remembered_at( (string) get_userdata( $user )->user_email ), $mode );
		}
	}

	public function test_nothing_is_read_before_setup_is_finished(): void {
		update_option( 'smly_plus_setup_completed', false );

		self::assertSame( array(), $this->run_action( array() ) );
	}

	public function test_the_daily_contact_tick_no_longer_reads_unsubscribes(): void {
		$user = $this->make_subscriber();

		$requests = $this->record(
			$this->optout( 7, $user ),
			static function (): void {
				do_action( 'smly_plus_contact_sync' );
			}
		);

		self::assertSame( array(), $this->history_reads( $requests ) );
		self::assertSame( 1, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );
	}

	public function test_a_run_beside_one_still_in_progress_reads_nothing(): void {
		$user = $this->make_subscriber();
		// Two copies of the action marked running, as two queue runners leave them.
		foreach ( array( 1, 2 ) as $copy ) {
			$id = as_schedule_single_action( time() + $copy, ContactReconciler::HOOK, array( 'copy' => $copy ), ContactReconciler::AS_GROUP );
			\ActionScheduler::store()->log_execution( (int) $id );
			$this->actions[] = (int) $id;
		}

		$requests = $this->run_action( $this->optout( 7, $user ) );

		self::assertSame( array(), $requests );
		self::assertSame( 1, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ) );
	}

	// --- helpers -------------------------------------------------------------

	/** A shopper subscribed in the store. */
	private function make_subscriber(): int {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'smly_rc_' . wp_generate_password( 6, false ),
				'user_email' => 'rc-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test',
				'user_pass'  => wp_generate_password( 20 ),
			)
		);
		self::assertIsInt( $user_id );
		$this->created_users[] = $user_id;

		// Stored as the reconciler stores it, so no subscribe is queued.
		ContactReconciler::run_suppressed(
			static function () use ( $user_id ): void {
				update_user_meta( $user_id, ContactAudience::OPTIN_META, 1 );
			}
		);

		return $user_id;
	}

	/**
	 * One action-log row: the contact unsubscribed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function optout( int $seq_id, int $user_id ): array {
		return array(
			array(
				'seq_id' => $seq_id,
				'email'  => (string) get_userdata( $user_id )->user_email,
				'action' => 'optout',
			),
		);
	}

	/**
	 * Run the real sync-back action.
	 *
	 * @param array<int|string, mixed>|int $log
	 *
	 * @return array<int, array{path: string, query: array<string, mixed>}>
	 */
	private function run_action( $log ): array {
		return $this->record(
			$log,
			static function (): void {
				do_action( ContactReconciler::HOOK );
			}
		);
	}

	/**
	 * The cursor each action-log read among $requests sent.
	 *
	 * @param array<int, array{path: string, query: array<string, mixed>}> $requests
	 *
	 * @return array<int, string>
	 */
	private function history_reads( array $requests ): array {
		$reads = array();
		foreach ( $requests as $request ) {
			if ( strpos( $request['path'], 'history' ) !== false ) {
				$reads[] = (string) ( $request['query']['since_seq_id'] ?? '' );
			}
		}

		return $reads;
	}

	/**
	 * Every Smaily request $run makes.
	 *
	 * @param array<int|string, mixed>|int $log
	 *
	 * @return array<int, array{path: string, query: array<string, mixed>}>
	 */
	private function record( $log, callable $run ): array {
		$requests = array();
		$fake     = static function ( $pre, $args, $url ) use ( &$requests, $log ) {
			$path  = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
			$query = array();
			wp_parse_str( (string) wp_parse_url( (string) $url, PHP_URL_QUERY ), $query );

			$requests[] = array(
				'path'  => $path,
				'query' => $query,
			);

			$status = 200;
			$answer = array( 'code' => 101 );
			if ( strpos( $path, 'history' ) !== false ) {
				$status = is_int( $log ) ? $log : 200;
				if ( is_int( $log ) ) {
					$answer = array( 'code' => 0 );
				} elseif ( isset( $log['code'] ) ) {
					$answer = $log;
				} else {
					$answer = SmailyActionLog::answer( $query, $log );
				}
			}

			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( $answer ),
				'response' => array(
					'code'    => $status,
					'message' => '',
				),
				'cookies'  => array(),
				'filename' => '',
			);
		};

		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$run();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		return $requests;
	}

	/** Bootstrap keeps one Smaily client per account key for the process. */
	private function forget_clients(): void {
		$prop = new \ReflectionProperty( Bootstrap::instance(), 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( Bootstrap::instance(), array() );
	}
}
