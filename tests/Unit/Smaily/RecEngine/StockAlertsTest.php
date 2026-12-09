<?php
/**
 * CON-360: the rules of "Notify me when it's back" (contract §6c) — when the
 * button may show (§12 live, product out of stock and not orderable), who may
 * ask, and the queue items a request, a cancel and a guest's request make;
 * CON-516: a product that can be ordered again closes its open requests in
 * the store's copy and queues nothing.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Multilingual\DetectorFactory;
use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily\Connect\Tests\Unit\Support\FakeStockAlertProduct;
use Smaily\Connect\Tests\Unit\Support\SchemaColumnWpdb;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class StockAlertsTest extends TestCase {

	use StubsConnectionPrefix;

	/** @var array<string, mixed> */
	private array $transients = array();

	/** @var array<int, mixed> User id => its `user_newsletter` meta. */
	private array $newsletter = array();

	/** @var array<string, mixed> §12 answer, or an ApiException to throw. */
	private $setup = array();

	private int $setup_reads = 0;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		DetectorFactory::reset();
		$this->stub_connection_prefix( 'c2-', array( StockAlerts::OPTION_ENABLED => true ) );
		$this->transients  = array();
		$this->newsletter  = array( 42 => '1' );
		$this->setup       = self::setup_answer( 'live', null );
		$this->setup_reads = 0;

		Functions\when( 'get_transient' )->alias(
			function ( string $key ) {
				return $this->transients[ $key ] ?? false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( string $key, $value, int $ttl ): bool {
				$this->transients[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'get_user_meta' )->alias(
			function ( int $user_id, string $key ) {
				return $key === 'user_newsletter' ? ( $this->newsletter[ $user_id ] ?? '' ) : '';
			}
		);
	}

	protected function tearDown(): void {
		Migrator::forget_schema_check();
		unset( $GLOBALS['wpdb'] );
		DetectorFactory::reset();
		Monkey\tearDown();
		parent::tearDown();
	}

	// --- when the button may show ----------------------------------------

	public function test_the_button_shows_only_while_back_in_stock_is_live_without_a_notice(): void {
		self::assertTrue( StockAlerts::is_live( self::setup_answer( 'live', null ) ) );
		self::assertTrue( StockAlerts::is_live( array( 'setup' => array( array( 'trigger_key' => 'back_in_stock', 'setup_state' => 'live' ) ) ) ), 'A missing notice is null.' );

		foreach ( array( 'off', 'set_up', 'test', 'stopped' ) as $state ) {
			self::assertFalse( StockAlerts::is_live( self::setup_answer( $state, null ) ), $state );
		}
		self::assertFalse( StockAlerts::is_live( self::setup_answer( 'live', 'starts_when_sender_verified' ) ), 'A notice: nobody would get the alert yet.' );
		self::assertFalse( StockAlerts::is_live( array( 'setup' => array( array( 'trigger_key' => 'replenish_due', 'setup_state' => 'live' ) ) ) ), 'Another email being live says nothing.' );
		self::assertFalse( StockAlerts::is_live( array() ) );
	}

	public function test_the_setup_is_read_once_and_kept_for_fifteen_minutes(): void {
		$alerts = $this->alerts();

		self::assertTrue( $alerts->live() );
		self::assertTrue( $alerts->live() );

		self::assertSame( 1, $this->setup_reads );
		self::assertSame( 'live', $this->transients[ StockAlerts::LIVE_CACHE_KEY ] );
		self::assertSame( 15 * 60, StockAlerts::LIVE_CACHE_TTL );
	}

	public function test_an_engine_error_or_timeout_hides_the_button(): void {
		$this->setup = new ApiException( 0, 'network_error', 'timed out' );

		self::assertFalse( $this->alerts()->live() );
		self::assertSame( 'off', $this->transients[ StockAlerts::LIVE_CACHE_KEY ] );
	}

	public function test_a_404_from_the_requests_endpoint_hides_the_button_without_reading_the_setup(): void {
		$this->transients[ StockAlerts::UNAVAILABLE_KEY ] = 1;

		self::assertFalse( $this->alerts()->live() );
		self::assertSame( 0, $this->setup_reads );
	}

	public function test_the_switch_is_off_by_default(): void {
		$this->stub_connection_prefix( '' );

		self::assertFalse( $this->alerts()->enabled() );
	}

	public function test_a_refused_connection_shows_no_button(): void {
		self::assertFalse( $this->alerts( new FakeRecEngineSettings( true, true ) )->enabled() );
		self::assertTrue( $this->alerts()->enabled() );
	}

	public function test_only_an_out_of_stock_published_simple_product_or_variation_may_be_asked_about(): void {
		$alerts = $this->alerts(
			null,
			array(
				1 => new FakeStockAlertProduct( 1, 'simple', false ),
				2 => new FakeStockAlertProduct( 2, 'simple', true ),
				3 => new FakeStockAlertProduct( 3, 'simple', false, 'draft' ),
				4 => new FakeStockAlertProduct( 4, 'variable', false ),
				5 => new FakeStockAlertProduct( 5, 'variable', true ),
				6 => new FakeStockAlertProduct( 6, 'variation', false, 'publish', 5 ),
				7 => new FakeStockAlertProduct( 7, 'variation', true, 'publish', 5 ),
				8 => new FakeStockAlertProduct( 8, 'variation', false, 'private', 5 ),
				9 => new FakeStockAlertProduct( 9, 'variable', true, 'draft' ),
				10 => new FakeStockAlertProduct( 10, 'variation', false, 'publish', 9 ),
			)
		);

		self::assertNotNull( $alerts->product( 1 ), 'Out of stock: the button.' );
		self::assertNull( $alerts->product( 2 ), 'In stock — a product on backorder too, which can be ordered.' );
		self::assertNull( $alerts->product( 3 ), 'Not published.' );
		self::assertNull( $alerts->product( 4 ), 'A variable product asks by its variation.' );
		self::assertNotNull( $alerts->product( 6 ), 'The out-of-stock variation the shopper picked.' );
		self::assertNull( $alerts->product( 7 ), 'An in-stock variation.' );
		self::assertNull( $alerts->product( 8 ), 'A disabled variation.' );
		self::assertNull( $alerts->product( 10 ), 'A variation of an unpublished product.' );
		self::assertNull( $alerts->product( 404 ) );
	}

	// --- who may ask -------------------------------------------------------

	public function test_a_guest_sees_the_form_and_a_logged_in_shopper_with_consent_the_button(): void {
		$alerts  = $this->alerts();
		$product = new FakeStockAlertProduct( 101 );

		self::assertSame( StockAlerts::STATE_GUEST, $alerts->state( 0, $product ) );
		self::assertSame( StockAlerts::STATE_ASK, $alerts->state( 42, $product ) );
	}

	public function test_a_logged_in_shopper_without_marketing_consent_sees_no_button_and_cannot_ask(): void {
		$this->newsletter = array( 42 => '0' );
		$queue            = $this->queue();
		$alerts           = $this->alerts( null, array(), $queue );
		$product          = new FakeStockAlertProduct( 101 );

		self::assertSame( StockAlerts::STATE_NONE, $alerts->state( 42, $product ) );
		self::assertFalse( $alerts->request( 42, $product ) );
		self::assertSame( array(), $queue->rows );
	}

	public function test_a_shopper_outside_the_customer_scope_sees_no_button(): void {
		self::assertSame( StockAlerts::STATE_NONE, $this->alerts( null, array(), null, null, false )->state( 42, new FakeStockAlertProduct( 101 ) ) );
	}

	public function test_an_open_request_shows_you_will_be_notified(): void {
		$requests = $this->requests();
		$requests->open( 42, 101, 'c2-woo-101', true, '2025-12-09 10:00:00' );

		self::assertSame( StockAlerts::STATE_ASKED, $this->alerts( null, array(), null, $requests )->state( 42, new FakeStockAlertProduct( 101 ) ) );
	}

	// --- the queue items ---------------------------------------------------

	public function test_a_logged_in_request_is_kept_and_queued_with_the_user_never_an_address(): void {
		$queue    = $this->queue();
		$requests = $this->requests();

		self::assertTrue( $this->alerts( null, array(), $queue, $requests )->request( 42, new FakeStockAlertProduct( 101 ) ) );

		self::assertSame(
			array(
				array(
					'event_type' => StockAlertFlusher::EVENT_REQUEST,
					'entity_id'  => '42',
					'payload'    => array(
						'action'            => 'request',
						'user_id'           => 42,
						'product_id'        => 101,
						'requested_at'      => '2025-12-09T10:00:00Z',
						'marketing_consent' => true,
						'source'            => 'product_page',
					),
					'flush'      => array( StockAlertFlusher::FLUSH_HOOK, StockAlertFlusher::AS_GROUP ),
				),
			),
			$queue->rows
		);
		self::assertSame(
			array(
				'42|101' => array(
					'sku'       => 'c2-woo-101',
					'consent'   => true,
					'at'        => '2025-12-09 10:00:00',
					'state'     => 'open',
					'closed_at' => '',
				),
			),
			$requests->rows,
			'The own copy keeps the key with the connection prefix, the consent and the time (rule 6, 8).'
		);
	}

	public function test_a_cancel_closes_the_open_request_and_queues_a_cancel(): void {
		$queue    = $this->queue();
		$requests = $this->requests();
		$requests->open( 42, 101, 'c2-woo-101', true, '2025-12-01 10:00:00' );

		self::assertTrue( $this->alerts( null, array(), $queue, $requests )->cancel( 42, 101, StockAlerts::SOURCE_ACCOUNT ) );

		self::assertSame( 'cancelled', $requests->rows['42|101']['state'] );
		self::assertSame(
			array(
				'action'       => 'cancel',
				'user_id'      => 42,
				'product_id'   => 101,
				'cancelled_at' => '2025-12-09T10:00:00Z',
				'source'       => 'account',
			),
			$queue->rows[0]['payload']
		);
		self::assertSame( StockAlertFlusher::EVENT_CANCEL, $queue->rows[0]['event_type'] );
	}

	public function test_a_cancel_without_an_open_request_sends_nothing(): void {
		$queue = $this->queue();

		self::assertFalse( $this->alerts( null, array(), $queue )->cancel( 42, 101, StockAlerts::SOURCE_PRODUCT_PAGE ) );
		self::assertSame( array(), $queue->rows );
	}

	public function test_a_guest_request_carries_the_trimmed_address_and_no_consent_or_customer_id(): void {
		$queue    = $this->queue();
		$requests = $this->requests();
		Functions\when( 'wp_hash' )->alias( static fn ( string $value ): string => md5( 'salt' . $value ) );

		self::assertTrue( $this->alerts( null, array(), $queue, $requests )->request_guest( "  shopper@example.test \n", new FakeStockAlertProduct( 101 ) ) );

		self::assertSame( StockAlertFlusher::EVENT_GUEST_REQUEST, $queue->rows[0]['event_type'] );
		self::assertSame( substr( md5( 'salt' . 'shopper@example.test' ), 0, 16 ), $queue->rows[0]['entity_id'], 'Named by a keyed hash, never the address.' );
		self::assertSame(
			array(
				'action'         => 'request',
				'customer_email' => 'shopper@example.test',
				'product_id'     => 101,
				'requested_at'   => '2025-12-09T10:00:00Z',
				'source'         => 'product_page',
			),
			$queue->rows[0]['payload']
		);
		self::assertSame( array(), $requests->rows, 'No copy of a guest request (rule 8).' );
	}

	// --- back in stock (CON-516) -------------------------------------------

	public function test_a_product_or_variation_that_can_be_ordered_again_closes_its_open_requests_and_sends_nothing(): void {
		$this->schema( true );
		$queue    = $this->queue();
		$requests = $this->requests();
		$requests->open( 42, 101, 'c2-woo-101', true, '2025-12-01 10:00:00' );
		$requests->open( 43, 101, 'c2-woo-101', true, '2025-12-02 10:00:00' );
		$requests->open( 42, 202, 'c2-woo-202', true, '2025-12-01 10:00:00' );
		$alerts = $this->alerts( null, array(), $queue, $requests );

		$alerts->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );
		$alerts->on_stock_change( 202, 'onbackorder', new FakeStockAlertProduct( 202, 'variation', true, 'publish', 200 ) );

		foreach ( array( '42|101', '43|101', '42|202' ) as $key ) {
			self::assertSame( StockAlertRequests::STATE_RESTOCKED, $requests->rows[ $key ]['state'], $key );
			self::assertSame( '2025-12-09 10:00:00', $requests->rows[ $key ]['closed_at'], $key );
		}
		self::assertSame( array(), $queue->rows, 'No §6c cancel: the engine sends its email on its own.' );
	}

	public function test_a_product_that_stays_out_of_stock_or_another_product_leaves_the_requests_open(): void {
		$this->schema( true );
		$requests = $this->requests();
		$requests->open( 42, 101, 'c2-woo-101', true, '2025-12-01 10:00:00' );
		$alerts = $this->alerts( null, array(), null, $requests );

		$alerts->on_stock_change( 101, 'outofstock', new FakeStockAlertProduct( 101, 'simple', false ) );
		$alerts->on_stock_change( 102, 'instock', new FakeStockAlertProduct( 102, 'simple', true ) );
		$alerts->on_stock_change( 101, 'instock', null );

		self::assertTrue( $requests->is_open( 42, 101 ) );
	}

	public function test_nothing_is_closed_before_the_table_is_there(): void {
		$this->schema( false );
		$requests = $this->requests();
		$requests->open( 42, 101, 'c2-woo-101', true, '2025-12-01 10:00:00' );

		$this->alerts( null, array(), null, $requests )->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );

		self::assertTrue( $requests->is_open( 42, 101 ) );
	}

	// --- helpers -----------------------------------------------------------

	/** Migration 014's table is there (or not yet) for Migrator::schema_ready(). */
	private function schema( bool $ready ): void {
		$this->stub_connection_prefix(
			'c2-',
			array(
				StockAlerts::OPTION_ENABLED       => true,
				Constants::OPTION_SCHEMA_VERSION => $ready ? Migrator::REQUIRED_VERSION : Migrator::REQUIRED_VERSION - 1,
			)
		);
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( true );
		Migrator::forget_schema_check();
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function setup_answer( string $state, ?string $notice ): array {
		return array(
			'configs' => array(),
			'setup'   => array(
				array(
					'trigger_key' => 'replenish_due',
					'setup_state' => 'off',
					'notice'      => null,
				),
				array(
					'trigger_key' => 'back_in_stock',
					'setup_state' => $state,
					'notice'      => $notice,
				),
			),
		);
	}

	/**
	 * @param array<int, \WC_Product> $products
	 */
	private function alerts( ?FakeRecEngineSettings $settings = null, array $products = array(), ?IngestQueue $queue = null, ?StockAlertRequests $requests = null, bool $in_scope = true ): StockAlerts {
		$scope = $this->createMock( CustomerScope::class );
		$scope->method( 'includes_user' )->willReturn( $in_scope );

		$test   = $this;
		$client = static function () use ( $test ): Client {
			return new class( $test ) extends Client {
				private StockAlertsTest $test;

				public function __construct( StockAlertsTest $test ) {
					parent::__construct( 'sk_test', 'https://e.test' );
					$this->test = $test;
				}

				public function automations_config(): array {
					return $this->test->read_setup();
				}
			};
		};

		return new class( $settings ?? new FakeRecEngineSettings(), $queue ?? $this->queue(), $requests ?? $this->requests(), $scope, $client, $products ) extends StockAlerts {
			/** @var array<int, \WC_Product> */
			private array $products;

			/**
			 * @param array<int, \WC_Product> $products
			 */
			public function __construct( FakeRecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests, CustomerScope $scope, callable $client, array $products ) {
				parent::__construct( $settings, $queue, $requests, $scope, $client );
				$this->products = $products;
			}

			protected function load_product( int $product_id ): ?\WC_Product {
				return $this->products[ $product_id ] ?? null;
			}

			protected function now(): int {
				return 1765274400; // 2025-12-09T10:00:00Z.
			}
		};
	}

	/**
	 * The §12 read the fake client answers.
	 *
	 * @return array<string, mixed>
	 */
	public function read_setup(): array {
		++$this->setup_reads;
		if ( $this->setup instanceof ApiException ) {
			throw $this->setup;
		}
		return $this->setup;
	}

	private function queue(): IngestQueue {
		return new class() extends IngestQueue {
			/** @var array<int, array<string, mixed>> */
			public array $rows = array();

			public function __construct() {
			}

			public function enqueue( string $event_type, string $entity_id, array $payload, ?string $event_uuid = null, ?string $flush_hook = null, ?string $flush_group = null ): ?int {
				$this->rows[] = array(
					'event_type' => $event_type,
					'entity_id'  => $entity_id,
					'payload'    => $payload,
					'flush'      => array( $flush_hook, $flush_group ),
				);
				return count( $this->rows );
			}
		};
	}

	private function requests(): StockAlertRequests {
		return new class() extends StockAlertRequests {
			/** @var array<string, array{sku: string, consent: bool, at: string, state: string, closed_at: string}> */
			public array $rows = array();

			public function open( int $user_id, int $product_id, string $sku, bool $marketing_consent, string $requested_at ): bool {
				$this->rows[ $user_id . '|' . $product_id ] = array(
					'sku'       => $sku,
					'consent'   => $marketing_consent,
					'at'        => $requested_at,
					'state'     => 'open',
					'closed_at' => '',
				);
				return true;
			}

			public function is_open( int $user_id, int $product_id ): bool {
				return ( $this->rows[ $user_id . '|' . $product_id ]['state'] ?? '' ) === 'open';
			}

			public function cancel( int $user_id, int $product_id, string $closed_at ): bool {
				if ( ! $this->is_open( $user_id, $product_id ) ) {
					return false;
				}
				$this->rows[ $user_id . '|' . $product_id ]['state']     = 'cancelled';
				$this->rows[ $user_id . '|' . $product_id ]['closed_at'] = $closed_at;
				return true;
			}

			public function close_restocked( int $product_id, string $closed_at ): int {
				$closed = 0;
				foreach ( $this->rows as $key => $row ) {
					if ( $row['state'] === 'open' && str_ends_with( $key, '|' . $product_id ) ) {
						$this->rows[ $key ]['state']     = StockAlertRequests::STATE_RESTOCKED;
						$this->rows[ $key ]['closed_at'] = $closed_at;
						++$closed;
					}
				}
				return $closed;
			}
		};
	}
}
