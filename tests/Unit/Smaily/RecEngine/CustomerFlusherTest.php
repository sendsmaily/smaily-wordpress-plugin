<?php
/**
 * CustomerFlusher tests — the D6 per-item contract: errors[].index → failed
 * row, every other row sent (processed or deduplicated), plus the
 * terminal-4xx / transient-retry / user-gone paths and the customer.* drain
 * scoping.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportPace;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerFlusher;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;

final class CustomerFlusherTest extends TestCase {

	public function test_returns_early_when_not_connected(): void {
		$queue = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ) ) );
		$flush = $this->fake_flusher( $queue, $this->d6_client( array() ), false );

		$stats = $flush->flush();

		self::assertSame( 0, $stats['processed'] );
		self::assertSame( array(), $queue->sent );
	}

	public function test_flush_scopes_drain_to_customer_event_type(): void {
		$queue = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ) ) );
		$flush = $this->fake_flusher( $queue, $this->d6_client( array( 'processed' => 1 ) ), true, array( 100 => true ) );

		$flush->flush();

		self::assertSame(
			array( CustomerFlusher::EVENT_CUSTOMER_UPSERT ),
			$queue->pending_event_types,
			'Customer flusher must scope pending() to customer.upsert only.'
		);
	}

	public function test_d6_partial_success_fails_errored_row_and_sends_the_rest(): void {
		$queue  = $this->fake_queue(
			array(
				$this->upsert_row( 1, 100, 'u1' ),
				$this->upsert_row( 2, 101, 'u2' ),
				$this->upsert_row( 3, 102, 'u3' ),
			)
		);
		// Engine rejects index 1; indexes 0 + 2 are processed.
		$client = $this->d6_client(
			array(
				'ok'           => true,
				'processed'    => 2,
				'deduplicated' => 0,
				'errors'       => array(
					array( 'index' => 1, 'email' => 'bad', 'field' => 'email', 'message' => 'Invalid email jane.doe@example' ),
				),
			)
		);
		$flush = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true, 102 => true ) );

		$stats = $flush->flush();

		self::assertSame( array( 1, 3 ), $queue->sent, 'Rows 0 and 2 (ids 1,3) succeeded → sent.' );
		self::assertCount( 1, $queue->failed );
		self::assertSame( 2, $queue->failed[0]['id'], 'errors[].index 1 → batch_rows[1] (id 2) → failed.' );
		// The field the engine named, never its message, which can name the
		// customer (CON-301) — in the row's error and in its Event Log reply.
		self::assertSame( 'd6_item_error field=email', $queue->failed[0]['error'] );
		self::assertSame( '{"http":200,"outcome":"rejected","error":{"field":"email"}}', $queue->exchanges[2]['response'] );
		self::assertSame( 2, $stats['sent'] );
		self::assertSame( 1, $stats['failed'] );
	}

	public function test_a_row_whose_payload_throws_fails_alone_and_the_rest_are_sent(): void {
		// CON-302: one record whose data throws while it is built must not
		// stop the batch (nor the import or the live flush that drains it).
		$queue  = $this->fake_queue(
			array(
				$this->upsert_row( 1, 100, 'u1' ),
				$this->upsert_row( 2, 101, 'boom' ),
				$this->upsert_row( 3, 102, 'u3' ),
			)
		);
		$client = $this->d6_client( array( 'ok' => true, 'processed' => 2, 'deduplicated' => 0, 'errors' => array() ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true, 102 => true ) );

		$stats = $flush->flush();

		self::assertSame( array( 1, 3 ), $queue->sent );
		self::assertCount( 2, $client->sent_customers, 'The other two are sent in the same request.' );
		self::assertCount( 1, $queue->failed );
		self::assertSame( 2, $queue->failed[0]['id'] );
		// The error type and where it was thrown, never its text (CON-301).
		self::assertMatchesRegularExpression( '/^RuntimeException at CustomerFlusherTest\.php:\d+$/', $queue->failed[0]['error'] );
		self::assertSame( '{"outcome":"not_built"}', $queue->exchanges[2]['response'] );
		self::assertNull( $queue->exchanges[2]['sent'] );
		self::assertSame( 2, $stats['sent'] );
		self::assertSame( 1, $stats['failed'] );
	}

	/**
	 * CON-382: the price group a stored row carried is remembered for its
	 * user — a refused row's is not, so its `null` or group is sent again.
	 */
	public function test_the_price_group_of_a_stored_row_is_remembered(): void {
		$queue   = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ), $this->upsert_row( 2, 101, 'u2' ) ) );
		$client  = $this->d6_client(
			array(
				'ok'           => true,
				'processed'    => 1,
				'deduplicated' => 0,
				'errors'       => array( array( 'index' => 1, 'field' => 'price_group', 'message' => 'Invalid' ) ),
			)
		);
		$builder = new class() extends CustomerPayloadBuilder {
			/** @var array<int, array{0: int, 1: mixed}> */
			public array $remembered = array();

			public function build( \WP_User $user, string $event_uuid ): array {
				return array( 'email' => 'stub@example.test', 'event_id' => $event_uuid, 'price_group' => 'wcm-' . $event_uuid );
			}

			public function remember_sent_price_group( int $user_id, array $sent ): void {
				$this->remembered[] = array( $user_id, $sent['price_group'] ?? null );
			}
		};

		$this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true ), $builder )->flush();

		self::assertSame( array( array( 100, 'wcm-u1' ) ), $builder->remembered );
	}

	public function test_all_valid_rows_marked_sent(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ), $this->upsert_row( 2, 101, 'u2' ) ) );
		$client = $this->d6_client( array( 'ok' => true, 'processed' => 2, 'deduplicated' => 0, 'errors' => array() ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true ) );

		$stats = $flush->flush();

		self::assertSame( array( 1, 2 ), $queue->sent );
		self::assertSame( array(), $queue->failed );
		self::assertSame( 2, $stats['sent'] );
	}

	public function test_deduplicated_items_are_treated_as_sent(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ), $this->upsert_row( 2, 101, 'u2' ) ) );
		// Pure no-op retry: both already seen → deduplicated, none errored.
		$client = $this->d6_client(
			array( 'ok' => true, 'processed' => 0, 'deduplicated' => 2, 'errors' => array(), 'deduplicated_all' => true )
		);
		$flush = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true ) );

		$stats = $flush->flush();

		self::assertSame( array( 1, 2 ), $queue->sent, 'deduplicated == success → mark sent, never retry.' );
		self::assertSame( array(), $queue->attempts );
		self::assertSame( 2, $stats['sent'] );
	}

	public function test_terminal_4xx_marks_whole_batch_failed(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ), $this->upsert_row( 2, 101, 'u2' ) ) );
		$client = $this->throwing_client( new ApiException( 400, 'validation_failed', 'bad batch for jane.doe@example.com' ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true ) );

		$stats = $flush->flush();

		self::assertCount( 2, $queue->failed, 'A wrapper-level 400 fails the whole batch — no per-item split.' );
		// The status and the engine's code, never its message (CON-301).
		self::assertSame( 'http_400 validation_failed', $queue->failed[0]['error'] );
		self::assertSame( '{"http":400,"outcome":"http_error","error_code":"validation_failed"}', $queue->exchanges[1]['response'] );
		self::assertSame( array(), $queue->attempts );
		self::assertSame( 2, $stats['failed'] );
	}

	public function test_transient_5xx_records_retry_below_max(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1', 0, 5 ) ) );
		$client = $this->throwing_client( new ApiException( 500, 'internal_error', 'boom' ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true ) );

		$stats = $flush->flush();

		self::assertCount( 1, $queue->attempts, 'A 5xx below max_attempts parks the row for retry.' );
		self::assertSame( array(), $queue->failed );
		self::assertSame( 1, $stats['retried'] );
	}

	/**
	 * CON-236: an import run's request waits its turn, and a 429 ends the run
	 * with the engine's wait; the row is parked for at least that wait.
	 */
	public function test_an_import_request_waits_its_turn_and_a_429_ends_the_run_with_the_engines_wait(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1', 0, 5 ) ) );
		$client = $this->throwing_client( new ApiException( 429, 'rate_limit_exceeded', 'slow down', array(), 120 ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true ) );
		$pace   = new class() extends ImportPace {
			public int $turns = 0;

			public function await_turn(): void {
				++$this->turns;
			}
		};
		$pace->start();

		$stats = $flush->flush( null, $pace );

		self::assertSame( 1, $pace->turns, 'The one request waited its turn.' );
		self::assertSame( 1, $stats['retried'], 'A 429 is not terminal: the row stays queued.' );
		self::assertSame( 120, $queue->attempts[0]['retry'], 'Parked for the engine\'s wait, not the 60 s first back-off.' );
		self::assertFalse( $pace->may_send(), 'The run sends nothing more.' );
		self::assertTrue( $pace->throttled() );
		self::assertSame( 120, $pace->next_run_in() );
	}

	public function test_a_429_with_a_shorter_wait_keeps_the_rows_back_off(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1', 0, 5 ) ) );
		$client = $this->throwing_client( new ApiException( 429, 'rate_limit_exceeded', 'slow down', array(), 5 ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true ) );

		$flush->flush();

		self::assertSame( 60, $queue->attempts[0]['retry'] );
	}

	public function test_backlog_counts_the_customer_rows_waiting(): void {
		$queue = new class( array() ) extends IngestQueue {
			/** @var array<int, string> */
			public array $counted = array();

			/** @param array<int, array<string, mixed>> $rows */
			public function __construct( array $rows ) {
				unset( $rows );
			}

			public function pending_count( array $event_types ): int {
				$this->counted = $event_types;
				return 2001;
			}
		};
		$flush = $this->fake_flusher( $queue, $this->d6_client( array() ), true );

		self::assertSame( 2001, $flush->backlog() );
		self::assertSame( array( CustomerFlusher::EVENT_CUSTOMER_UPSERT ), $queue->counted );
	}

	public function test_exhausted_retries_mark_failed(): void {
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1', 4, 5 ) ) );
		$client = $this->throwing_client( new ApiException( 500, 'internal_error', 'boom' ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true ) );

		$stats = $flush->flush();

		self::assertCount( 1, $queue->failed, 'attempts+1 == max → terminal failure, no further retry.' );
		self::assertSame( array(), $queue->attempts );
		self::assertSame( 1, $stats['failed'] );
	}

	public function test_user_gone_is_skipped_and_leaves_queue(): void {
		$queue = $this->fake_queue( array( $this->upsert_row( 1, 999, 'u1' ) ) );
		// 999 not in the users map → get_user returns null (deleted user).
		$flush = $this->fake_flusher( $queue, $this->d6_client( array() ), true, array() );

		$stats = $flush->flush();

		self::assertSame( 1, $stats['skipped'] );
		self::assertSame( array( 1 ), $queue->sent, 'A vanished user is marked sent so the row leaves the queue.' );
	}

	public function test_invariant_mismatch_still_follows_errors_array(): void {
		// Engine returns inconsistent counts (processed 9 for a 2-row batch);
		// the row states must still follow errors[] (authoritative), not counts.
		$queue  = $this->fake_queue( array( $this->upsert_row( 1, 100, 'u1' ), $this->upsert_row( 2, 101, 'u2' ) ) );
		$client = $this->d6_client( array( 'ok' => true, 'processed' => 9, 'deduplicated' => 0, 'errors' => array() ) );
		$flush  = $this->fake_flusher( $queue, $client, true, array( 100 => true, 101 => true ) );

		$stats = $flush->flush();

		self::assertSame( array( 1, 2 ), $queue->sent, 'errors[] is empty → both rows sent regardless of the bogus count.' );
		self::assertSame( 2, $stats['sent'] );
	}

	// --- doubles -------------------------------------------------------------

	/**
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function fake_queue( array $rows ): IngestQueue {
		return new class( $rows ) extends IngestQueue {
			/** @var array<int, array<string, mixed>> */
			public array $pending_rows;
			/** @var array<int, int> */
			public array $sent = array();
			/** @var array<int, array<string, mixed>> */
			public array $failed = array();
			/** @var array<int, array<string, mixed>> */
			public array $attempts = array();
			/** @var array<int, string>|null */
			public ?array $pending_event_types = null;

			/** @param array<int, array<string, mixed>> $rows */
			public function __construct( array $rows ) {
				$this->pending_rows = $rows;
			}

			public function pending( int $limit = 100, ?array $event_types = null ): array {
				$this->pending_event_types = $event_types;
				return $this->pending_rows;
			}
			public function mark_sent( int $id ): void {
				$this->sent[] = $id;
			}
			public function mark_failed( int $id, string $error ): void {
				$this->failed[] = array( 'id' => $id, 'error' => $error );
			}
			public function record_attempt( int $id, string $error, int $retry_in_seconds = 60 ): void {
				$this->attempts[] = array( 'id' => $id, 'error' => $error, 'retry' => $retry_in_seconds );
			}
			/** @var array<int, array{sent: ?string, response: ?string}> */
			public array $exchanges = array();
			public function store_exchange( int $id, ?string $sent_payload, ?string $last_response ): void {
				$this->exchanges[ $id ] = array( 'sent' => $sent_payload, 'response' => $last_response );
			}
		};
	}

	/**
	 * @param array<string, mixed> $response
	 */
	private function d6_client( array $response ): Client {
		return new class( $response ) extends Client {
			/** @var array<int, array<string, mixed>> */
			public array $sent_customers = array();
			/** @var array<string, mixed> */
			private array $response;

			/** @param array<string, mixed> $response */
			public function __construct( array $response ) {
				parent::__construct( 'sk_test', 'https://e.test' );
				$this->response = $response;
			}

			public function ingest_customers( array $customers ): array {
				$this->sent_customers = $customers;
				return $this->response;
			}
		};
	}

	private function throwing_client( ApiException $e ): Client {
		return new class( $e ) extends Client {
			private ApiException $e;

			public function __construct( ApiException $e ) {
				parent::__construct( 'sk_test', 'https://e.test' );
				$this->e = $e;
			}

			public function ingest_customers( array $customers ): array {
				throw $this->e;
			}
		};
	}

	/**
	 * @param array<int, true> $users_by_id Entity ids that resolve to a (stub) WP_User.
	 */
	private function fake_flusher( IngestQueue $queue, Client $client, bool $connected, array $users_by_id = array(), ?CustomerPayloadBuilder $builder = null ): CustomerFlusher {
		$settings = new FakeRecEngineSettings( $connected );

		$builder = $builder ?? new class() extends CustomerPayloadBuilder {
			public function build( \WP_User $user, string $event_uuid ): array {
				if ( $event_uuid === 'boom' ) {
					throw new \RuntimeException( 'cannot read the data of jane.doe@example.com' );
				}
				return array( 'email' => 'stub@example.test', 'event_id' => $event_uuid );
			}
		};

		$factory = static function () use ( $client ): Client {
			return $client;
		};

		return new class( $queue, $builder, $settings, $factory, $users_by_id ) extends CustomerFlusher {
			/** @var array<int, true> */
			private array $users_by_id;

			/**
			 * @param callable(): Client $factory
			 * @param array<int, true>   $users_by_id
			 */
			public function __construct( IngestQueue $queue, CustomerPayloadBuilder $builder, RecEngineSettings $settings, callable $factory, array $users_by_id ) {
				parent::__construct( $queue, $builder, $settings, $factory );
				$this->users_by_id = $users_by_id;
			}

			protected function get_user( int $user_id ): ?\WP_User {
				if ( ! isset( $this->users_by_id[ $user_id ] ) ) {
					return null;
				}
				return new class() extends \WP_User {
					public function __construct() {}
				};
			}
		};
	}

	/**
	 * @return array<string, mixed>
	 */
	private function upsert_row( int $id, int $entity_id, string $uuid, int $attempts = 0, int $max = 5 ): array {
		return array(
			'id'           => $id,
			'event_type'   => CustomerFlusher::EVENT_CUSTOMER_UPSERT,
			'entity_id'    => (string) $entity_id,
			'event_uuid'   => $uuid,
			'payload'      => '',
			'attempts'     => $attempts,
			'max_attempts' => $max,
		);
	}
}
