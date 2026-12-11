<?php
/**
 * BackfillEndpoint tests.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\REST\BackfillEndpoint;
use Smaily\Connect\Smaily\BackfillJob;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\RetryPolicy;
use Smaily\Connect\Tests\Unit\Support\SchemaColumnWpdb;
use WP_REST_Request;

final class BackfillEndpointTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( 'sanitize_key' )->returnArg( 1 );
		Functions\when( 'current_time' )->justReturn( '2026-05-19 12:00:00' );
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'as_enqueue_async_action' )->justReturn( 1 );
		Functions\when( 'as_unschedule_all_actions' )->justReturn( null );
		Functions\when( 'as_has_scheduled_action' )->justReturn( false );
		// F3-55: a non-running contacts status computes the audience estimate
		// (ContactAudience → ContactSyncMode → get_option). checkout_optin
		// short-circuits to 0 before any $wpdb read, keeping the fake wpdb
		// fixtures untouched; the real count paths are integration-tested
		// (ContactBackfillAudienceTest).
		Functions\when( 'get_option' )->alias(
			static fn ( $key, $default = false ) => $key === 'smly_plus_contact_sync_mode' ? 'checkout_optin' : $default
		);
	}

	protected function tearDown(): void {
		Migrator::forget_schema_check();
		Monkey\tearDown();
		parent::tearDown();
		unset( $GLOBALS['wpdb'] );
	}

	public function test_start_returns_400_for_unsupported_job_type(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'magic-job' );

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$response = $endpoint->start( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame( array( 'contacts', 'products', 'customers', 'orders' ), $response->get_data()['supported_types'] );
	}

	public function test_start_persists_row_and_schedules_first_tick(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$wpdb            = $this->fake_wpdb_with_state(
			array(
				'id'              => 77,
				'status'          => BackfillJobInterface::STATUS_RUNNING,
				'processed_count' => '0',
				'total_count'     => '5000',
				'started_at'      => null,
				'completed_at'    => null,
			)
		);
		$GLOBALS['wpdb'] = $wpdb;

		$enqueued = array();
		Functions\when( 'as_enqueue_async_action' )->alias(
			static function ( string $hook, array $args, string $group ) use ( &$enqueued ): int {
				$enqueued[] = compact( 'hook', 'args', 'group' );
				return 1;
			}
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 77 ) );
		$response = $endpoint->start( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 77, $response->get_data()['job_id'] );
		self::assertSame( 5000, $response->get_data()['total'] );

		self::assertCount( 1, $enqueued );
		self::assertSame( BackfillJobInterface::TICK_HOOK, $enqueued[0]['hook'] );
		self::assertSame( 'contacts', $enqueued[0]['args']['job_type'] );
	}

	/**
	 * CON-285: Import now leaves one tick chain per import — a waiting batch
	 * is replaced by one that runs now, and none is added beside a batch
	 * that runs now (it walks the restarted row and re-arms itself).
	 */
	public function test_import_now_leaves_one_tick_chain(): void {
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 9,
				'status'          => BackfillJobInterface::STATUS_RUNNING,
				'processed_count' => '0',
				'total_count'     => '40',
				'started_at'      => '2026-11-02 12:00:00',
				'completed_at'    => null,
			)
		);
		$queued = array();
		Functions\when( 'as_unschedule_all_actions' )->alias(
			static function ( string $hook, array $args ) use ( &$queued ): void {
				$queued = array_values(
					array_filter(
						$queued,
						static fn ( array $tick ): bool => $tick['status'] !== 'pending' || $tick['hook'] !== $hook || $tick['args'] !== $args
					)
				);
			}
		);
		Functions\when( 'as_has_scheduled_action' )->alias(
			static function ( string $hook, array $args ) use ( &$queued ): bool {
				foreach ( $queued as $tick ) {
					if ( $tick['hook'] === $hook && $tick['args'] === $args ) {
						return true;
					}
				}
				return false;
			}
		);
		Functions\when( 'as_enqueue_async_action' )->alias(
			static function ( string $hook, array $args ) use ( &$queued ): int {
				$queued[] = array(
					'hook'   => $hook,
					'args'   => $args,
					'status' => 'pending',
				);
				return count( $queued );
			}
		);
		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 9 ) );
		$request  = new WP_REST_Request();
		$request->set_param( 'job_type', 'products' );
		$args = array( 'job_type' => 'products' );

		// A batch waits (the chain's next tick, or the hold-back's first).
		$queued[] = array(
			'hook'   => BackfillJobInterface::TICK_HOOK,
			'args'   => $args,
			'status' => 'pending',
		);
		$endpoint->start( $request );
		$endpoint->start( $request );
		self::assertCount( 1, $queued, 'Pressed twice: still one waiting batch.' );

		// A batch runs now.
		$queued = array(
			array(
				'hook'   => BackfillJobInterface::TICK_HOOK,
				'args'   => $args,
				'status' => 'in-progress',
			),
		);
		$endpoint->start( $request );
		self::assertCount( 1, $queued, 'None is added beside the running batch.' );
	}

	/**
	 * PRO-1715: when start() already closed the run (an empty contact audience
	 * has nothing to walk) the endpoint must report the terminal status and
	 * leave no tick behind — a tick would reopen the row as 'running' and put
	 * the merchant back in front of a spinner.
	 */
	public function test_start_reports_a_finished_job_without_scheduling_a_tick(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 77,
				'status'          => BackfillJobInterface::STATUS_COMPLETED,
				'processed_count' => '5000',
				'total_count'     => '5000',
				'started_at'      => '2026-05-19 12:00:00',
				'completed_at'    => '2026-05-19 12:00:00',
			)
		);

		$enqueued = array();
		Functions\when( 'as_enqueue_async_action' )->alias(
			static function ( string $hook, array $args, string $group ) use ( &$enqueued ): int {
				$enqueued[] = compact( 'hook', 'args', 'group' );
				return 1;
			}
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 77 ) );
		$response = $endpoint->start( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( BackfillJobInterface::STATUS_COMPLETED, $response->get_data()['status'] );
		self::assertSame( array(), $enqueued );
	}

	public function test_a_start_that_could_not_write_its_row_schedules_no_tick(): void {
		// The contact import reports a failed write the same way (CON-286).
		foreach ( array( 'products', 'contacts' ) as $job_type ) {
			$request = new WP_REST_Request();
			$request->set_param( 'job_type', $job_type );

			$enqueued = array();
			Functions\when( 'as_enqueue_async_action' )->alias(
				static function ( string $hook ) use ( &$enqueued ): int {
					$enqueued[] = $hook;
					return 1;
				}
			);

			$response = ( new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) ) )->start( $request );

			self::assertSame( 500, $response->get_status(), $job_type );
			self::assertSame( 'start_failed', $response->get_data()['error'], $job_type );
			self::assertSame( array(), $enqueued, $job_type . ': CON-282: a tick would walk the row as it was.' );
		}
	}

	/**
	 * CON-291: the update recorded the schema, but the column the import
	 * writes is not there. Import now starts nothing and says why; the card
	 * shows the same reason instead of waiting.
	 */
	public function test_without_the_column_import_now_starts_nothing_and_the_card_says_why(): void {
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( false );
		Migrator::forget_schema_check();
		Functions\when( 'get_option' )->alias(
			static fn ( $key, $default = false ) => $key === Constants::OPTION_SCHEMA_VERSION ? Migrator::REQUIRED_VERSION : $default
		);
		$started = false;
		$job     = $this->createMock( BackfillJobInterface::class );
		$job->method( 'start' )->willReturnCallback(
			static function () use ( &$started ): int {
				$started = true;
				return 5;
			}
		);
		$before = false;
		$route  = new BackfillEndpoint(
			static fn () => $job,
			null,
			static function () use ( &$before ): void {
				$before = true;
			}
		);

		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'orders' );
		$response = $route->start( $request );

		self::assertSame( 500, $response->get_status() );
		self::assertSame( 'schema_incomplete', $response->get_data()['error'] );
		self::assertFalse( $started, 'Nothing starts.' );
		self::assertFalse( $before, 'No history import begins.' );

		$status = $route->status( $request )->get_data();
		self::assertSame( BackfillJobInterface::STATUS_FAILED, $status['status'] );
		self::assertSame( 'This import cannot run: the plugin did not finish its database update. Contact Smaily support.', $status['error'] );
	}

	public function test_import_now_on_the_orders_card_begins_a_history_import_before_the_run_starts(): void {
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 3,
				'status'          => BackfillJobInterface::STATUS_RUNNING,
				'processed_count' => '0',
				'total_count'     => '40',
				'started_at'      => '2026-11-02 12:00:00',
				'completed_at'    => null,
			)
		);
		$log = array();
		$job = new class( $log ) extends BackfillJob {
			/** @var array<int, string> */
			private array $log;
			/** @param array<int, string> $log */
			public function __construct( array &$log ) {
				$this->log = &$log;
			}
			public function start( bool $reset_freshness = true ): int {
				$this->log[] = 'start';
				return 3;
			}
		};
		$endpoint = new BackfillEndpoint(
			static fn (): BackfillJob => $job,
			null,
			static function ( string $job_type ) use ( &$log ): void {
				$log[] = 'before:' . $job_type;
			}
		);

		foreach ( array( 'orders', 'contacts' ) as $job_type ) {
			$request = new WP_REST_Request();
			$request->set_param( 'job_type', $job_type );
			self::assertSame( 200, $endpoint->start( $request )->get_status() );
		}

		self::assertSame( array( 'before:orders', 'start', 'start' ), $log, 'CON-248: begun before the run starts; the contact import begins none.' );
	}

	public function test_status_of_the_orders_import_carries_the_accepted_count_and_the_history_bar(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'orders' );
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 3,
				'status'          => 'running',
				'processed_count' => '1800',
				'sent_count'      => '1500',
				'total_count'     => '4000',
				'started_at'      => gmdate( 'Y-m-d H:i:s', time() - 60 ),
				'completed_at'    => null,
			)
		);
		$bar      = array(
			'part'           => 'start',
			'sent'           => 1500,
			'expected'       => 1700,
			'percent'        => 88,
			'start_months'   => 18,
			'horizon_months' => 60,
		);
		$rows     = array();
		$endpoint = new BackfillEndpoint(
			fn (): BackfillJob => $this->fake_job( 0 ),
			null,
			null,
			static function ( array $row ) use ( $bar, &$rows ): array {
				$rows[] = $row;
				return $bar;
			}
		);

		$data = $endpoint->status( $request )->get_data();

		self::assertSame( 1500, $data['sent'], 'The rows the engine accepted (CON-248), not the queue count.' );
		self::assertSame( $bar, $data['history'] );
		self::assertSame( '1800', $rows[0]['processed_count'], 'The card reads the orders state row.' );
	}

	public function test_status_of_a_run_from_before_the_accepted_count_keeps_the_queue_count_and_no_bar(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'customers' );
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 2,
				'status'          => 'completed',
				'processed_count' => '10',
				'sent_count'      => null,
				'total_count'     => '10',
				'started_at'      => '2026-10-01 12:00:00',
				'completed_at'    => '2026-10-01 12:05:00',
			)
		);
		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ), null, null, static fn (): array => array( 'part' => 'start' ) );

		$data = $endpoint->status( $request )->get_data();

		self::assertSame( 0, $data['sent'], 'The read-time queue count (the fake has none).' );
		self::assertNull( $data['history'], 'Only the Orders card has the history bar.' );
	}

	public function test_status_returns_idle_when_no_row_exists(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state( null );

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$response = $endpoint->status( $request );

		self::assertSame( 'idle', $response->get_data()['status'] );
		self::assertSame( 0, $response->get_data()['total'] );
		self::assertNull( $response->get_data()['eta_seconds'] );
	}

	/**
	 * CON-286: a state row the database cannot read is an error on every
	 * card — never "idle", and never a 500 (the row used to reach
	 * is_stalled() as false).
	 */
	public function test_status_of_a_state_row_the_database_cannot_read_is_an_error_on_every_card(): void {
		foreach ( array( 'contacts', 'products', 'customers', 'orders' ) as $job_type ) {
			$request = new WP_REST_Request();
			$request->set_param( 'job_type', $job_type );
			$GLOBALS['wpdb'] = $this->unreadable_wpdb();

			$response = ( new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) ) )->status( $request );
			$data     = $response->get_data();

			self::assertSame( 200, $response->get_status(), $job_type );
			self::assertSame( BackfillJobInterface::STATUS_FAILED, $data['status'], $job_type );
			self::assertSame( 'The import status could not be read from the database. Try again in a few minutes.', $data['error'], $job_type );
			self::assertNull( $data['refused'], $job_type );
			self::assertNull( $data['unreadable'], $job_type );
			self::assertNull( $data['history'], $job_type );
		}
	}

	public function test_status_computes_percent_and_eta(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 77,
				'status'          => 'running',
				'processed_count' => '50',
				'total_count'     => '200',
				'started_at'      => gmdate( 'Y-m-d H:i:s', time() - 60 ),
				'completed_at'    => null,
			)
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$data     = $endpoint->status( $request )->get_data();

		self::assertSame( 25, $data['percent'] );
		// 50 items in ~60s → ~0.83 items/sec; 150 remaining → ~180s ETA.
		self::assertGreaterThan( 100, $data['eta_seconds'] );
		self::assertLessThan( 300, $data['eta_seconds'] );
		self::assertNull( $data['error'], 'A running import has no failure reason.' );
	}

	/**
	 * PRO-3881: the panel shows why an import failed — the stored reason,
	 * with any email address masked before it leaves the server.
	 */
	public function test_status_returns_the_stored_reason_of_a_failed_import_without_email_addresses(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 77,
				'status'          => BackfillJobInterface::STATUS_FAILED,
				'processed_count' => '100',
				'total_count'     => '200',
				'started_at'      => '2026-10-06 10:00:00',
				'completed_at'    => null,
				'error_message'   => 'Smaily HTTP transport error: cURL error 6 for jane.doe+news@example.com',
			)
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$data     = $endpoint->status( $request )->get_data();

		self::assertSame( BackfillJobInterface::STATUS_FAILED, $data['status'] );
		self::assertSame( 'Smaily HTTP transport error: cURL error 6 for [email]', $data['error'] );
	}

	/**
	 * PRO-3907: a contact import Smaily refused stores the queue's reason,
	 * `permanent_envelope_<code>: …` (PRO-3904). The screen shows Smaily's
	 * answer without that internal prefix, still with addresses masked.
	 */
	public function test_status_shows_a_smaily_refusal_without_the_internal_prefix(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$stored = RetryPolicy::permanent_envelope(
			array(
				'response' => array(
					'http' => 200,
					'body' => array(
						'code'    => 203,
						'message' => 'Invalid data submitted for jane.doe@example.com',
					),
				),
			)
		);
		self::assertSame( 'permanent_envelope_203: Smaily API returned code 203', $stored, 'Smaily\'s message is not stored (CON-301).' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 79,
				'status'          => BackfillJobInterface::STATUS_FAILED,
				'processed_count' => '100',
				'total_count'     => '200',
				'started_at'      => '2026-10-06 10:00:00',
				'completed_at'    => null,
				'error_message'   => $stored,
			)
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$data     = $endpoint->status( $request )->get_data();

		self::assertSame( 'Smaily API returned code 203', $data['error'] );
	}

	/**
	 * PRO-3988: the panel lists the contacts Smaily refused for good, so the
	 * merchant can find them: user id, the address with only its first
	 * character shown, a profile link and Smaily's reason without the
	 * internal prefix. The total counts refusals past the listed ones.
	 */
	public function test_status_lists_the_contacts_smaily_refused(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = false ) {
				if ( $key === BackfillJob::OPTION_REFUSED ) {
					return array(
						'count'    => 21,
						'contacts' => array(
							array(
								'user_id' => 42,
								'reason'  => 'permanent_envelope_204: Smaily API returned code 204: Invalid email [email]',
							),
							array(
								'user_id' => 43,
								'reason'  => 'permanent_envelope_203: Smaily API returned code 203: Invalid data',
							),
						),
					);
				}
				return $key === 'smly_plus_contact_sync_mode' ? 'checkout_optin' : $default;
			}
		);
		Functions\when( 'get_userdata' )->alias(
			static function ( int $user_id ) {
				if ( $user_id !== 42 ) {
					return false; // Deleted since the run.
				}
				$user             = new \WP_User();
				$user->user_email = 'jane.doe@example.com';
				return $user;
			}
		);
		Functions\when( 'get_edit_user_link' )->alias(
			static fn ( int $user_id ) => 'http://example.test/wp-admin/user-edit.php?user_id=' . $user_id
		);

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 80,
				'status'          => BackfillJobInterface::STATUS_COMPLETED,
				'processed_count' => '200',
				'total_count'     => '200',
				'started_at'      => '2026-10-08 10:00:00',
				'completed_at'    => '2026-10-08 10:05:00',
				'error_message'   => null,
			)
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$data     = $endpoint->status( $request )->get_data();

		self::assertSame(
			array(
				'count'    => 21,
				'contacts' => array(
					array(
						'user_id'  => 42,
						'email'    => 'j***@example.com',
						'edit_url' => 'http://example.test/wp-admin/user-edit.php?user_id=42',
						'reason'   => 'Smaily API returned code 204: Invalid email [email]',
					),
					array(
						'user_id'  => 43,
						'email'    => null,
						'edit_url' => null,
						'reason'   => 'Smaily API returned code 203: Invalid data',
					),
				),
			),
			$data['refused']
		);
	}

	/**
	 * CON-305: the contacts the plugin could not read are their own list, not
	 * counted with the ones Smaily refused.
	 */
	public function test_status_lists_the_contacts_that_could_not_be_read_apart_from_the_refused(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		Functions\when( 'get_option' )->alias(
			static function ( $key, $default = false ) {
				if ( $key === BackfillJob::OPTION_REFUSED ) {
					return array(
						'count'    => 2,
						'contacts' => array(
							array(
								'user_id' => 42,
								'reason'  => 'permanent_envelope_204: Smaily API returned code 204',
							),
						),
					);
				}
				if ( $key === BackfillJob::OPTION_UNREADABLE ) {
					return array(
						'count'    => 3,
						'contacts' => array(
							array(
								'user_id' => 51,
								'reason'  => 'TypeError at SubscriberPayloadBuilder.php:88',
							),
						),
					);
				}
				return $key === 'smly_plus_contact_sync_mode' ? 'checkout_optin' : $default;
			}
		);
		Functions\when( 'get_userdata' )->justReturn( false );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 82,
				'status'          => BackfillJobInterface::STATUS_COMPLETED,
				'processed_count' => '200',
				'total_count'     => '200',
				'started_at'      => '2026-11-13 10:00:00',
				'completed_at'    => '2026-11-13 10:05:00',
				'error_message'   => null,
			)
		);

		$data = ( new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) ) )->status( $request )->get_data();

		self::assertSame( 2, $data['refused']['count'] );
		self::assertSame( array( 42 ), array_column( $data['refused']['contacts'], 'user_id' ) );
		self::assertSame(
			array(
				'count'    => 3,
				'contacts' => array(
					array(
						'user_id'  => 51,
						'email'    => null,
						'edit_url' => null,
						'reason'   => 'TypeError at SubscriberPayloadBuilder.php:88',
					),
				),
			),
			$data['unreadable']
		);
	}

	public function test_status_has_no_refused_list_when_smaily_refused_nobody(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 81,
				'status'          => BackfillJobInterface::STATUS_COMPLETED,
				'processed_count' => '200',
				'total_count'     => '200',
				'started_at'      => '2026-10-08 10:00:00',
				'completed_at'    => '2026-10-08 10:05:00',
				'error_message'   => null,
			)
		);

		$data = ( new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) ) )->status( $request )->get_data();

		self::assertNull( $data['refused'] );
		self::assertNull( $data['unreadable'] );
	}

	/**
	 * PRO-3881: a Campaign Intelligence import nothing drives any more reads
	 * as failed (PRO-3886) and says so — its row stores no reason.
	 */
	public function test_status_explains_a_stalled_campaign_intelligence_import(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'products' );

		Functions\when( 'as_has_scheduled_action' )->justReturn( false );
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_state(
			array(
				'id'              => 78,
				'status'          => BackfillJobInterface::STATUS_RUNNING,
				'processed_count' => '100',
				'total_count'     => '200',
				'started_at'      => gmdate( 'Y-m-d H:i:s', time() - 3600 ),
				'completed_at'    => null,
				'error_message'   => null,
			)
		);

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$data     = $endpoint->status( $request )->get_data();

		self::assertSame( BackfillJobInterface::STATUS_FAILED, $data['status'] );
		self::assertSame( 'The import stopped running in the background.', $data['error'] );
	}

	public function test_cancel_writes_cancelled_status_and_unschedules_ticks(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$wpdb            = $this->fake_wpdb_for_cancel( true );
		$GLOBALS['wpdb'] = $wpdb;

		$unscheduled = array();
		Functions\when( 'as_unschedule_all_actions' )->alias(
			static function ( string $hook, array $args, string $group ) use ( &$unscheduled ): int {
				$unscheduled[] = compact( 'hook', 'args', 'group' );
				return 1;
			}
		);

		$job      = $this->fake_job( 0 );
		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $job );
		$response = $endpoint->cancel( $request );

		self::assertTrue( $response->get_data()['cancelled'] );
		self::assertCount( 1, $wpdb->updates );
		self::assertSame( BackfillJobInterface::STATUS_CANCELLED, $wpdb->updates[0]['data']['status'] );
		self::assertCount( 1, $unscheduled );
		self::assertSame( BackfillJobInterface::TICK_HOOK, $unscheduled[0]['hook'] );
		self::assertSame( array( BackfillJobInterface::STATUS_CANCELLED ), $job->summaries, 'CON-521: the cancelled run leaves its Event Log summary.' );
	}

	public function test_cancelling_an_engine_import_ends_the_imports_a_connection_started(): void {
		// CON-247: the merchant stopped an import (Hold back or Cancel), so
		// the customers and orders imports must not start by themselves.
		Functions\when( 'as_unschedule_all_actions' )->justReturn( 1 );
		$GLOBALS['wpdb'] = $this->fake_wpdb_for_cancel( true );

		$ended    = array();
		$endpoint = new BackfillEndpoint(
			fn (): BackfillJob => $this->fake_job( 0 ),
			static function () use ( &$ended ): void {
				$ended[] = true;
			}
		);

		foreach ( array( 'contacts', 'products' ) as $job_type ) {
			$request = new WP_REST_Request();
			$request->set_param( 'job_type', $job_type );
			$endpoint->cancel( $request );
		}

		self::assertCount( 1, $ended, 'Only the Campaign Intelligence cancel ends the sequence, not the contact import\'s.' );
	}

	public function test_cancel_returns_false_when_no_rows_were_updated(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		$GLOBALS['wpdb'] = $this->fake_wpdb_for_cancel( false );

		$job      = $this->fake_job( 0 );
		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $job );
		$response = $endpoint->cancel( $request );

		self::assertFalse( $response->get_data()['cancelled'] );
		self::assertSame( array(), $job->summaries );
	}

	public function test_start_returns_503_when_credentials_factory_returns_null(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'job_type', 'contacts' );

		// Factory returns null — mirrors Bootstrap's behaviour when
		// Smaily credentials aren't yet configured. The endpoint must
		// still surface a structured 503, never a 200 / exception.
		$endpoint = new BackfillEndpoint( static fn (): ?BackfillJob => null );
		$response = $endpoint->start( $request );

		self::assertSame( 503, $response->get_status() );
		$data = $response->get_data();
		self::assertSame( 'not_configured', $data['error'] );
	}

	public function test_permission_check_denies_users_without_manage_options(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		$endpoint = new BackfillEndpoint( fn (): BackfillJob => $this->fake_job( 0 ) );
		$result   = $endpoint->permission_check( new WP_REST_Request() );

		self::assertInstanceOf( \WP_Error::class, $result );
	}

	private function fake_job( int $stamped_id ): BackfillJob {
		return new class( $stamped_id ) extends BackfillJob {
			private int $stamped;
			/** @var string[] The results record_summary() was asked to write (CON-521). */
			public array $summaries = array();
			public function __construct( int $id ) {
				$this->stamped = $id;
			}
			public function record_summary( string $result ): void {
				$this->summaries[] = $result;
			}
			public function start( bool $reset_freshness = true ): int {
				return $this->stamped;
			}
			public function process_batch( int $batch_size = 100 ): array {
				return array(
					'processed' => 0,
					'remaining' => 0,
					'completed' => true,
				);
			}
		};
	}

	/**
	 * @param array<string, mixed>|null $state_row
	 */
	private function fake_wpdb_with_state( ?array $state_row ): object {
		return new class( $state_row ) {
			public string $prefix = 'wp_';
			public array $prepare_calls = array();
			/** @var array<string, mixed>|null */
			private ?array $state;

			public function __construct( ?array $row ) {
				$this->state = $row;
			}
			public function prepare( string $sql, ...$args ): string {
				$this->prepare_calls[] = compact( 'sql', 'args' );
				return $sql;
			}
			public function get_row( string $sql, string $output = ARRAY_A ) {
				return $this->state;
			}
		};
	}

	/**
	 * A $wpdb whose state-row read fails, as on a missing column.
	 */
	private function unreadable_wpdb(): object {
		return new class() {
			public string $prefix     = 'wp_';
			public string $last_error = '';

			public function prepare( string $sql, ...$args ): string {
				return $sql;
			}

			/** @return null */
			public function get_row( string $sql, string $output = ARRAY_A ) {
				$this->last_error = "Unknown column 'sent_count' in 'field list'";
				return null;
			}
		};
	}

	private function fake_wpdb_for_cancel( bool $row_existed ): object {
		return new class( $row_existed ) {
			public string $prefix     = 'wp_';
			public array $updates     = array();
			private bool $row_existed = false;

			public function __construct( bool $existed ) {
				$this->row_existed = $existed;
			}
			public function update( string $table, array $data, array $where, $format = null, $where_format = null ): int {
				$this->updates[] = compact( 'table', 'data', 'where' );
				return $this->row_existed ? 1 : 0;
			}
		};
	}
}
