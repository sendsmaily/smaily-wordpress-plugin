<?php
/**
 * Integration: a failed read of the store's opt-out record sends nothing
 * and is tried again later (3.32.0 audit L2); a personal-data erasure
 * keeps it and says so, an export fails (CON-529).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJob;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\CartFlusher;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutReadException;
use Smaily\Connect\Smaily\OptOutStore;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\OptOutRows;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;

/**
 * The REAL queue, the REAL Flusher and CartFlusher on their Action
 * Scheduler hooks, the REAL contact import and the REAL personal-data
 * eraser and exporter, against the real opt-out table. The read of the table is made to fail on WordPress's `query`
 * filter (it names a table that does not exist, so MariaDB answers an
 * error); the Smaily transport is faked at the pre_http_request seam and
 * records every request.
 */
final class SmailyOptOutReadFailureTest extends TestCase {

	/** A guest address the store remembers as deleted in Smaily. */
	private const EMAIL = 'deleted-guest@example.test';

	/** @var array<int, int> */
	private array $created_users = array();

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		HookHandler::reset_seen();

		update_option( 'smly_plus_setup_completed', true );
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '1' );
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::MODE_LEGITIMATE_INTEREST );
		update_option( Router::OPTION_MODE, Router::MODE_SINGLE );
		PipelineFixture::seed_credentials();
		$this->forget_clients();

		self::assertTrue( OptOutStore::ready(), 'The suite runs on the current schema.' );
		OptOutMemory::record( array( self::EMAIL => true ) );
	}

	protected function tearDown(): void {
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->created_users as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->created_users = array();

		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK );
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::DEFAULT_MODE );
		HookHandler::reset_seen();
		$this->forget_clients();
		EnvScrub::reset();
		parent::tearDown();
	}

	/**
	 * A contact sync waits: nothing is sent, the row is retried with the
	 * reason; once the record reads again, the row is held back as before.
	 */
	public function test_a_contact_sync_waits_and_is_held_back_once_the_record_reads(): void {
		$id = $this->enqueue( HookHandler::EVENT_CONTACT_SYNC, array( 'email' => self::EMAIL ) );

		$sent = $this->with_failed_reads(
			static function (): void {
				do_action( EventQueue::FLUSH_HOOK );
			}
		);

		self::assertSame( array(), $sent, 'Nothing reaches Smaily.' );
		$row = $this->row( $id );
		self::assertSame( EventQueue::STATUS_PENDING, $row['status'], 'The row waits for its retry.' );
		self::assertSame( OptOutReadException::REASON, (string) $row['last_error'] );
		self::assertSame( '1', (string) $row['attempts'] );

		$this->make_due( $id );
		$sent = $this->recorded(
			static function (): void {
				do_action( EventQueue::FLUSH_HOOK );
			}
		);

		self::assertSame( array(), $sent );
		$row = $this->row( $id );
		self::assertSame( EventQueue::STATUS_SENT, $row['status'] );
		self::assertSame( OptOutMemory::REASON, EventQueue::skip_reason( (string) $row['last_response'] ), 'Held back, never sent.' );
	}

	/**
	 * The first-order email and the cart reminder (AutomationConsent) wait
	 * the same way: no Smaily read, no trigger.
	 *
	 * @dataProvider automations
	 */
	public function test_an_automation_waits_while_the_record_cannot_be_read( string $event_type, string $hook ): void {
		$id = $this->enqueue( $event_type, array( 'email' => self::EMAIL ) );

		$sent = $this->with_failed_reads(
			static function () use ( $hook ): void {
				do_action( $hook );
			}
		);

		self::assertSame( array(), $sent, 'Nothing is read from or sent to Smaily.' );
		$row = $this->row( $id );
		self::assertSame( EventQueue::STATUS_PENDING, $row['status'], 'The row waits for its retry.' );
		self::assertSame( OptOutReadException::REASON, (string) $row['last_error'] );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function automations(): array {
		return array(
			'first-order email' => array( HookHandler::EVENT_AUTOMATION_FIRST_ORDER, EventQueue::FLUSH_HOOK ),
			'cart reminder'     => array( CartFlusher::EVENT_TYPE, CartFlusher::FLUSH_HOOK ),
		);
	}

	/**
	 * The contact import stops failed with nothing sent — the run is
	 * reported, and Start import walks the contact again.
	 */
	public function test_the_contact_import_stops_with_nothing_sent(): void {
		$user = wp_insert_user(
			array(
				'user_login' => 'optout-read-' . wp_generate_password( 6, false ),
				'user_email' => 'optout-read-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test',
				'user_pass'  => wp_generate_password(),
				'role'       => 'customer',
			)
		);
		self::assertIsInt( $user );
		$this->created_users[] = $user;

		$job    = new BackfillJob( new Client( 'testsub', 'tester', 'pw' ) );
		$result = array();
		$sent   = $this->with_failed_reads(
			static function () use ( $job, &$result ): void {
				$job->start();
				$result = $job->process_batch( 50 );
			}
		);

		self::assertSame( array(), $sent, 'Nothing reaches Smaily.' );
		self::assertTrue( $result['completed'] );
		self::assertSame( 0, $result['processed'] );
		$state = $this->import_state();
		self::assertSame( 'failed', $state['status'] );
		self::assertSame( OptOutReadException::REASON, $state['error_message'] );
	}

	/**
	 * CON-529 criteria 1 and 3: an erasure that cannot read the record
	 * changes nothing of it and reports it retained, with a message that
	 * names no address; run again once the record reads, it removes the
	 * date and keeps only the keyed hash on the suppression list, as in
	 * 3.32.0.
	 */
	public function test_an_erasure_keeps_the_record_and_says_so_until_it_is_run_again(): void {
		$result = null;
		$this->with_failed_reads(
			function () use ( &$result ): void {
				$result = $this->privacy( 'erasers' );
			}
		);

		self::assertIsArray( $result );
		self::assertTrue( $result['items_retained'], 'WordPress shows the data as not all erased.' );
		self::assertContains( 'The store\'s record of an unsubscribe in Smaily could not be read, so it was not erased. Run the erasure again later.', $result['messages'] );
		foreach ( $result['messages'] as $message ) {
			self::assertStringNotContainsString( self::EMAIL, $message );
		}
		self::assertTrue( $result['done'] );
		$row = OptOutRows::of( self::EMAIL );
		self::assertNotNull( $row );
		self::assertNotNull( $row[0], 'The dated record is left as it was.' );
		self::assertSame( '0', $row[1] );

		$result = $this->privacy( 'erasers' );

		self::assertFalse( $result['items_retained'] );
		self::assertTrue( $result['items_removed'] );
		self::assertSame( array( null, '1' ), OptOutRows::of( self::EMAIL ), 'No date is left; only the keyed hash, on the suppression list.' );
		self::assertSame( 0, OptOutMemory::remembered_at( self::EMAIL ) );
		self::assertTrue( OptOutMemory::suppressed( self::EMAIL ) );
	}

	/**
	 * CON-529 criteria 2 and 3: an export that cannot read the record
	 * answers an error, never an export without it; once the record reads,
	 * the export lists it as in 3.32.0.
	 */
	public function test_an_export_fails_instead_of_leaving_the_record_out(): void {
		$result = null;
		$this->with_failed_reads(
			function () use ( &$result ): void {
				$result = $this->privacy( 'exporters' );
			}
		);

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( OptOutReadException::REASON, $result->get_error_code() );
		self::assertStringNotContainsString( self::EMAIL, $result->get_error_message() );

		$result = $this->privacy( 'exporters' );

		self::assertIsArray( $result );
		self::assertContains( 'smaily-connect-rec-engine-smaily-opt-out', array_column( $result['data'], 'item_id' ) );
	}

	/**
	 * Run the plugin's exporter or eraser for EMAIL, page 1, as WordPress does.
	 *
	 * @return mixed What the callback answers.
	 */
	private function privacy( string $kind ) {
		$handler = new GdprHandler(
			new RecEngineSettings(),
			static function (): \Smaily\Connect\Smaily\RecEngine\Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			Bootstrap::instance()->event_queue(),
			new IngestQueue()
		);
		$handler->register();

		$callbacks = apply_filters( 'wp_privacy_personal_data_' . $kind, array() );
		self::assertArrayHasKey( 'smaily-connect-rec-engine', $callbacks );

		return call_user_func( $callbacks['smaily-connect-rec-engine']['callback'], self::EMAIL, 1 );
	}

	/**
	 * Run $run with every read of the opt-out table failing.
	 *
	 * @return array<int, array{method: string, url: string}> The Smaily requests.
	 */
	private function with_failed_reads( callable $run ): array {
		global $wpdb;
		$table = OptOutStore::table();
		$break = static function ( string $query ) use ( $table ): string {
			return strpos( $query, 'SELECT opted_out_at, suppressed FROM ' . $table ) === 0
				? str_replace( $table, $table . '_missing', $query )
				: $query;
		};

		add_filter( 'query', $break );
		$was = $wpdb->suppress_errors( true );
		try {
			return $this->recorded( $run );
		} finally {
			$wpdb->suppress_errors( $was );
			remove_filter( 'query', $break );
		}
	}

	/**
	 * Run $run and return every Smaily request it made.
	 *
	 * @return array<int, array{method: string, url: string}>
	 */
	private function recorded( callable $run ): array {
		$requests = array();
		$fake     = static function ( $pre, $args, $url ) use ( &$requests ) {
			$requests[] = array(
				'method' => (string) ( $args['method'] ?? 'GET' ),
				'url'    => (string) $url,
			);
			return array(
				'headers'  => array(),
				'body'     => (string) wp_json_encode( array( 'code' => 101 ) ),
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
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

	/**
	 * @param array<string, mixed> $payload
	 */
	private function enqueue( string $event_type, array $payload ): int {
		$id = ( new EventQueue() )->enqueue( $event_type, 'optout-read:' . $event_type, $payload );
		self::assertIsInt( $id );

		return $id;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function row( int $id ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}smly_plus_event_queue WHERE id = %d", $id ), ARRAY_A );
		self::assertIsArray( $row );

		return $row;
	}

	private function make_due( int $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $wpdb->prefix . 'smly_plus_event_queue', array( 'next_retry_at' => null ), array( 'id' => $id ) );
	}

	/**
	 * The latest contact import's row.
	 *
	 * @return array<string, mixed>
	 */
	private function import_state(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT status, error_message FROM {$wpdb->prefix}" . BackfillJob::TABLE_SUFFIX . ' WHERE job_type = %s ORDER BY id DESC LIMIT 1', BackfillJob::BACKFILL_TYPE ), ARRAY_A );
		self::assertIsArray( $row );

		return $row;
	}

	/** Bootstrap keeps one Smaily client per account key for the process. */
	private function forget_clients(): void {
		$prop = new \ReflectionProperty( Bootstrap::instance(), 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( Bootstrap::instance(), array() );
	}
}
