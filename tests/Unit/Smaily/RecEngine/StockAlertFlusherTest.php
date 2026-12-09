<?php
/**
 * CON-360: the §6c flusher — the wire items it builds (logged in, cancel,
 * guest), §4 before the requests, the skip reasons kept on the server, the
 * own copy dropped when the engine did not store a request, the guest rows
 * deleted after the answer, the queue order, and a 404 hiding the button.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Multilingual\DetectorFactory;
use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class StockAlertFlusherTest extends TestCase {

	use StubsConnectionPrefix;

	/** @var array<string, mixed> */
	private array $transients = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		DetectorFactory::reset();
		$this->stub_connection_prefix( 'c2-' );
		$this->transients = array();
		Functions\when( 'set_transient' )->alias(
			function ( string $key, $value ): bool {
				$this->transients[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'wp_generate_uuid4' )->justReturn( 'customer-event-id' );
		Functions\when( 'sanitize_key' )->returnArg( 1 );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
	}

	protected function tearDown(): void {
		DetectorFactory::reset();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_it_sends_the_three_item_shapes_in_queue_order(): void {
		$queue  = $this->queue(
			array(
				$this->row( 1, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 101, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true, 'source' => 'product_page' ) ),
				$this->row( 2, StockAlertFlusher::EVENT_CANCEL, array( 'action' => 'cancel', 'user_id' => 42, 'product_id' => 101, 'cancelled_at' => '2025-12-09T10:05:00Z', 'source' => 'account' ) ),
				$this->row( 3, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'request', 'customer_email' => 'guest@example.test', 'product_id' => 102, 'requested_at' => '2025-12-09T10:06:00Z', 'source' => 'product_page' ) ),
			)
		);
		$client = $this->client( self::answer( 3 ) );

		$stats = $this->flusher( $queue, $client )->flush();

		self::assertSame( StockAlertFlusher::EVENT_TYPES, $queue->pending_event_types, 'Requests and cancels drain together, in order (rule 5).' );
		self::assertSame(
			array(
				array(
					'event_id'          => 'uuid-1',
					'action'            => 'request',
					'requester'         => 'logged_in',
					'customer_email'    => 'shopper@example.test',
					'external_id'       => '42',
					'sku'               => 'c2-woo-101',
					'requested_at'      => '2025-12-09T10:00:00Z',
					'marketing_consent' => true,
					'source'            => 'product_page',
				),
				array(
					'event_id'       => 'uuid-2',
					'action'         => 'cancel',
					'requester'      => 'logged_in',
					'customer_email' => 'shopper@example.test',
					'external_id'    => '42',
					'sku'            => 'c2-woo-101',
					'cancelled_at'   => '2025-12-09T10:05:00Z',
					'source'         => 'account',
				),
				array(
					'event_id'       => 'uuid-3',
					'action'         => 'request',
					'requester'      => 'guest',
					'customer_email' => 'guest@example.test',
					'sku'            => 'c2-woo-102',
					'requested_at'   => '2025-12-09T10:06:00Z',
					'source'         => 'product_page',
				),
			),
			$client->requests
		);
		self::assertSame( array( 1, 2, 3 ), $queue->sent );
		self::assertSame( 3, $stats['sent'] );
	}

	public function test_the_logged_in_requester_goes_to_section_4_first_once(): void {
		$queue  = $this->queue(
			array(
				$this->row( 1, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 101, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ),
				$this->row( 2, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 102, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ),
				$this->row( 3, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'request', 'customer_email' => 'guest@example.test', 'product_id' => 102, 'requested_at' => '2025-12-09T10:06:00Z' ) ),
			)
		);
		$client = $this->client( self::answer( 3 ) );

		$this->flusher( $queue, $client )->flush();

		self::assertSame( array( 'customers', 'stock_alerts' ), $client->calls );
		self::assertSame(
			array(
				array(
					'external_id' => '42',
					'event_id'    => 'customer-event-id',
				),
			),
			$client->customers
		);
	}

	public function test_a_failed_customer_send_does_not_hold_the_requests_back(): void {
		$queue  = $this->queue( array( $this->row( 1, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 101, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ) ) );
		$client = $this->client( self::answer( 1 ) );
		$client->customers_error = new ApiException( 503, 'unavailable', 'later' );

		$this->flusher( $queue, $client )->flush();

		self::assertSame( array( 1 ), $queue->sent );
	}

	public function test_a_request_the_engine_did_not_store_loses_the_own_copy_and_the_reasons_stay_on_the_server(): void {
		$queue    = $this->queue(
			array(
				$this->row( 1, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 101, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ),
				$this->row( 2, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 102, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ),
				$this->row( 3, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 42, 'product_id' => 103, 'requested_at' => '2025-12-09T10:00:00Z', 'marketing_consent' => true ) ),
				$this->row( 4, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'request', 'customer_email' => 'guest@example.test', 'product_id' => 102, 'requested_at' => '2025-12-09T10:06:00Z' ) ),
			)
		);
		$answer   = array(
			'ok'            => true,
			'processed'     => 1,
			'deduplicated'  => 0,
			'skipped'       => 2,
			'skipped_items' => array(
				array( 'index' => 1, 'reason' => 'not_offered' ),
				array( 'index' => 3, 'reason' => 'not_subscribed' ),
			),
			'errors'        => array(
				array( 'index' => 2, 'field' => 'customer', 'message' => 'No customer jane@example.test' ),
			),
		);
		$requests = $this->requests();

		$this->flusher( $queue, $this->client( $answer ), $requests )->flush();

		self::assertSame( array( '42|102', '42|103' ), $requests->forgotten, 'Skipped and refused requests are not "You will be notified".' );
		self::assertSame( array( 1, 2, 4 ), $queue->sent, 'A skipped item was accepted.' );
		self::assertSame( array( 3 ), array_column( $queue->failed, 'id' ) );
		self::assertSame( 'd6_item_error field=customer', $queue->failed[0]['error'], 'The field, never the engine message.' );
	}

	public function test_a_guests_rows_are_deleted_after_every_flush_whatever_the_answer(): void {
		$queue = $this->queue( array( $this->row( 1, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'request', 'customer_email' => 'guest@example.test', 'product_id' => 102, 'requested_at' => '2025-12-09T10:06:00Z' ) ) ) );

		$this->flusher( $queue, $this->throwing_client( new ApiException( 400, 'validation_failed', 'bad' ) ) )->flush();

		self::assertSame( array( array( StockAlertFlusher::EVENT_GUEST_REQUEST ) ), $queue->deleted_finished );
	}

	public function test_nothing_newer_is_sent_while_a_row_waits_for_its_retry(): void {
		$queue         = $this->queue( array( $this->row( 2, StockAlertFlusher::EVENT_CANCEL, array( 'action' => 'cancel', 'user_id' => 42, 'product_id' => 101, 'cancelled_at' => '2025-12-09T10:05:00Z' ) ) ) );
		$queue->parked = true;
		$client        = $this->client( self::answer( 1 ) );

		$this->flusher( $queue, $client )->flush();

		self::assertSame( array(), $client->calls, 'A cancel never overtakes its parked request (rule 5).' );
		self::assertSame( array( array( StockAlertFlusher::EVENT_GUEST_REQUEST ) ), $queue->deleted_finished );
	}

	public function test_a_404_hides_the_button(): void {
		$queue = $this->queue( array( $this->row( 1, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'request', 'customer_email' => 'guest@example.test', 'product_id' => 102, 'requested_at' => '2025-12-09T10:06:00Z' ) ) ) );

		$this->flusher( $queue, $this->throwing_client( new ApiException( 404, 'not_found', 'Not found' ) ) )->flush();

		self::assertSame( 1, $this->transients[ StockAlerts::UNAVAILABLE_KEY ] ?? null );
	}

	public function test_a_deleted_user_or_a_broken_row_sends_nothing(): void {
		$queue  = $this->queue(
			array(
				$this->row( 1, StockAlertFlusher::EVENT_REQUEST, array( 'action' => 'request', 'user_id' => 99, 'product_id' => 101 ) ),
				array(
					'id'         => 2,
					'event_type' => StockAlertFlusher::EVENT_GUEST_REQUEST,
					'event_uuid' => 'uuid-2',
					'payload'    => 'not json',
				),
				$this->row( 3, StockAlertFlusher::EVENT_GUEST_REQUEST, array( 'action' => 'cancel', 'customer_email' => 'guest@example.test', 'product_id' => 102 ) ),
			)
		);
		$client = $this->client( self::answer( 0 ) );

		$this->flusher( $queue, $client )->flush();

		self::assertSame( array(), $client->calls );
		self::assertSame( array( 1, 2, 3 ), $queue->sent, 'Terminal skips — a guest never cancels.' );
	}

	// --- helpers -----------------------------------------------------------

	/**
	 * @return array<string, mixed>
	 */
	private static function answer( int $processed ): array {
		return array(
			'ok'           => true,
			'processed'    => $processed,
			'deduplicated' => 0,
			'errors'       => array(),
		);
	}

	/**
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	private function row( int $id, string $type, array $payload ): array {
		return array(
			'id'           => $id,
			'event_type'   => $type,
			'entity_id'    => '42',
			'event_uuid'   => 'uuid-' . $id,
			'payload'      => (string) json_encode( $payload ),
			'attempts'     => 0,
			'max_attempts' => 5,
		);
	}

	private function flusher( IngestQueue $queue, Client $client, ?StockAlertRequests $requests = null ): StockAlertFlusher {
		$builder = new class() extends CustomerPayloadBuilder {
			public function __construct() {
			}

			public function build( \WP_User $user, string $event_uuid ): array {
				return array(
					'external_id' => (string) $user->ID,
					'event_id'    => $event_uuid,
				);
			}
		};

		return new class( $queue, $builder, $requests ?? $this->requests(), new FakeRecEngineSettings(), static fn (): Client => $client ) extends StockAlertFlusher {
			protected function get_user( int $user_id ): ?\WP_User {
				if ( $user_id !== 42 ) {
					return null;
				}
				$user             = new \WP_User();
				$user->ID         = 42;
				$user->user_email = 'Shopper@Example.test ';
				return $user;
			}
		};
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function queue( array $rows ): IngestQueue {
		return new class( $rows ) extends IngestQueue {
			/** @var array<int, array<string, mixed>> */
			private array $rows;
			public bool $parked = false;
			/** @var array<int, string>|null */
			public ?array $pending_event_types = null;
			/** @var array<int, int> */
			public array $sent = array();
			/** @var array<int, array{id: int, error: string}> */
			public array $failed = array();
			/** @var array<int, array<int, string>> */
			public array $deleted_finished = array();

			/** @param array<int, array<string, mixed>> $rows */
			public function __construct( array $rows ) {
				$this->rows = $rows;
			}

			public function has_parked( array $event_types ): bool {
				return $this->parked;
			}

			public function pending( int $limit = 100, ?array $event_types = null ): array {
				$this->pending_event_types = $event_types;
				return $this->rows;
			}

			public function mark_sent( int $id ): void {
				$this->sent[] = $id;
			}

			public function mark_failed( int $id, string $error ): void {
				$this->failed[] = array( 'id' => $id, 'error' => $error );
			}

			public function record_attempt( int $id, string $error, int $retry_in_seconds = 60 ): void {
			}

			public function store_exchange( int $id, ?string $sent_payload, ?string $last_response ): void {
			}

			public function delete_finished( array $event_types ): int {
				$this->deleted_finished[] = $event_types;
				return 0;
			}
		};
	}

	private function requests(): StockAlertRequests {
		return new class() extends StockAlertRequests {
			/** @var array<int, string> */
			public array $forgotten = array();

			public function forget( int $user_id, int $product_id ): void {
				$this->forgotten[] = $user_id . '|' . $product_id;
			}
		};
	}

	/**
	 * @param array<string, mixed> $answer
	 */
	private function client( array $answer ): Client {
		return new class( $answer ) extends Client {
			/** @var array<string, mixed> */
			private array $answer;
			/** @var array<int, string> */
			public array $calls = array();
			/** @var array<int, array<string, mixed>> */
			public array $customers = array();
			/** @var array<int, array<string, mixed>> */
			public array $requests = array();
			public ?ApiException $customers_error = null;

			/** @param array<string, mixed> $answer */
			public function __construct( array $answer ) {
				parent::__construct( 'sk_test', 'https://e.test' );
				$this->answer = $answer;
			}

			public function ingest_customers( array $customers ): array {
				$this->calls[]   = 'customers';
				$this->customers = $customers;
				if ( $this->customers_error !== null ) {
					throw $this->customers_error;
				}
				return array( 'ok' => true );
			}

			public function ingest_stock_alerts( array $requests ): array {
				$this->calls[]  = 'stock_alerts';
				$this->requests = $requests;
				return $this->answer;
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

			public function ingest_stock_alerts( array $requests ): array {
				throw $this->e;
			}
		};
	}
}
