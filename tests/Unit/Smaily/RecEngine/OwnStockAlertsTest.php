<?php
/**
 * CON-515: "Notify me when it's back" on a store NOT connected to Campaign
 * Intelligence — the store's own email: its gate (own switch, a Smaily
 * account, a workflow), who may ask (consent and a workflow for the
 * shopper's language, no engine scope), nothing queued for the engine, a
 * guest's request queued for the Flusher's subscribed check (CON-515's
 * second change), and a restock that queues the emails in a job, one per
 * request, a guest's included.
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
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertHandOver;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Support\OptionLock;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily\Connect\Tests\Unit\Support\FakeStockAlertProduct;
use Smaily\Connect\Tests\Unit\Support\SchemaColumnWpdb;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class OwnStockAlertsTest extends TestCase {

	use StubsConnectionPrefix;

	/** @var array<int, mixed> User id => its `user_newsletter` meta. */
	private array $newsletter = array();

	/** The own gate's three local reads. */
	private bool $account = true;
	private bool $workflow = true;

	/** @var array<int, bool> User id => a workflow takes the email in their language. */
	private array $user_workflow = array();

	/** @var array<string, bool> Language => a workflow takes the email in it (a guest's). */
	private array $language_workflow = array();

	/** @var array<int, int> Product ids the restock job was scheduled for. */
	public array $scheduled = array();

	/** @var array<int, int> Product ids whose restock job runs again (the lock was held). */
	public array $retried = array();

	/** @var array<int, int> Product ids whose restock job queued its next pass. */
	public array $next_pass = array();

	/** Open requests one restock pass reads. */
	public int $pass_limit = StockAlertHandOver::PASS_LIMIT;

	/** Whether the hand-over's lock is free. */
	private bool $lock_free = true;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->options( '1' );
		$this->newsletter    = array( 42 => '1' );
		$this->account       = true;
		$this->workflow      = true;
		$this->user_workflow     = array( 42 => true );
		$this->language_workflow = array( 'et' => true );
		$this->scheduled         = array();
		$this->retried           = array();
		$this->next_pass         = array();
		$this->pass_limit        = StockAlertHandOver::PASS_LIMIT;
		$this->lock_free         = true;

		Functions\when( 'get_user_meta' )->alias(
			function ( int $user_id, string $key ) {
				return $key === 'user_newsletter' ? ( $this->newsletter[ $user_id ] ?? '' ) : '';
			}
		);
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'get_bloginfo' )->justReturn( 'Shop' );
		Functions\when( 'home_url' )->justReturn( 'https://shop.test/' );
		Functions\when( 'untrailingslashit' )->alias( static fn ( string $value ): string => rtrim( $value, '/' ) );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'wp_hash' )->alias( 'md5' ); // A guest's queue row is named by it.
	}

	protected function tearDown(): void {
		Migrator::forget_schema_check();
		unset( $GLOBALS['wpdb'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	// --- the gate ----------------------------------------------------------

	public function test_the_own_email_needs_its_switch_a_smaily_account_and_a_workflow(): void {
		self::assertTrue( $this->alerts()->enabled() );

		$this->options( '' );
		self::assertFalse( $this->alerts()->enabled(), 'Switch off (the default).' );

		$this->options( '1' );
		$this->account = false;
		self::assertFalse( $this->alerts()->enabled(), 'No Smaily marketing account.' );

		$this->account  = true;
		$this->workflow = false;
		self::assertFalse( $this->alerts()->enabled(), 'No workflow chosen for the email.' );
	}

	public function test_a_connected_store_follows_the_engine_switch_never_the_own_one(): void {
		self::assertFalse( $this->alerts( new FakeRecEngineSettings() )->enabled(), 'Own switch on, engine switch off.' );
		self::assertFalse( $this->alerts( new FakeRecEngineSettings( true, true ) )->enabled(), 'A refused connection is still connected: no own email.' );
	}

	public function test_the_own_email_reads_no_engine_setup(): void {
		self::assertTrue( $this->alerts()->live() );
		self::assertNotNull( $this->alerts( null, array( 101 => new FakeStockAlertProduct( 101 ) ) )->askable( 101 ) );
	}

	// --- who may ask -------------------------------------------------------

	public function test_a_guest_sees_the_form_and_the_request_waits_for_the_subscribed_check(): void {
		$queue  = $this->ingest_queue();
		$emails = $this->email_queue();
		$alerts = $this->alerts( null, array(), $queue, null, $emails );

		self::assertSame( StockAlerts::STATE_GUEST, $alerts->state( 0, new FakeStockAlertProduct( 101 ) ) );
		self::assertTrue( $alerts->request_guest( ' guest@example.test ', new FakeStockAlertProduct( 101 ), 'et' ) );

		self::assertSame( array(), $queue->rows, 'Nothing for an engine.' );
		self::assertCount( 1, $emails->rows );
		self::assertSame( StockAlertEmail::EVENT_GUEST_REQUEST, $emails->rows[0]['event_type'] );
		self::assertSame( PrivacyRequests::anonymous_id( 'guest@example.test' ), $emails->rows[0]['entity_id'], 'No address in the row name.' );
		self::assertSame(
			array(
				'email'               => 'guest@example.test',
				'product_id'          => 101,
				'requested_at'        => '2025-12-09 10:00:00',
				'storefront_language' => 'et',
				'language'            => 'et',
			),
			$emails->rows[0]['payload']
		);
	}

	public function test_a_guests_page_language_is_stored_only_as_a_bare_language_code(): void {
		$this->language_workflow = array( 'en' => true );
		$emails                  = $this->email_queue();
		$alerts                  = $this->alerts( null, array(), null, null, $emails );

		foreach ( array( 'et<x>', 'e t', 'en_GB' ) as $posted ) {
			self::assertTrue( $alerts->request_guest( 'guest@example.test', new FakeStockAlertProduct( 101 ), $posted ) );
		}

		self::assertSame( array( '', '', 'en' ), array_map( static fn ( array $row ): string => $row['payload']['storefront_language'], $emails->rows ) );
	}

	public function test_a_guest_on_a_page_whose_language_has_no_workflow_queues_nothing(): void {
		$this->language_workflow = array( 'et' => false );
		$emails                  = $this->email_queue();

		self::assertFalse( $this->alerts( null, array(), null, null, $emails )->request_guest( 'guest@example.test', new FakeStockAlertProduct( 101 ), 'et' ) );
		self::assertSame( array(), $emails->rows );
	}

	public function test_a_subscribed_shopper_with_a_workflow_for_their_language_may_ask_without_the_engine_scope(): void {
		$alerts = $this->alerts();

		self::assertTrue( $alerts->may_ask( 42 ) );
		self::assertSame( StockAlerts::STATE_ASK, $alerts->state( 42, new FakeStockAlertProduct( 101 ) ) );
	}

	public function test_no_consent_or_no_workflow_for_the_shoppers_language_shows_no_button(): void {
		$this->newsletter = array( 42 => '0' );
		self::assertSame( StockAlerts::STATE_NONE, $this->alerts()->state( 42, new FakeStockAlertProduct( 101 ) ) );

		$this->newsletter    = array( 42 => '1' );
		$this->user_workflow = array( 42 => false );
		self::assertSame( StockAlerts::STATE_NONE, $this->alerts()->state( 42, new FakeStockAlertProduct( 101 ) ) );
	}

	public function test_a_request_and_a_cancel_change_the_stores_copy_and_queue_nothing_for_the_engine(): void {
		$queue    = $this->ingest_queue();
		$requests = $this->requests();
		$alerts   = $this->alerts( null, array(), $queue, $requests );

		self::assertTrue( $alerts->request( 42, new FakeStockAlertProduct( 101 ) ) );
		self::assertSame( 'open', $requests->rows[1]['state'] );
		self::assertTrue( $alerts->cancel( 42, 101, StockAlerts::SOURCE_ACCOUNT ) );
		self::assertSame( 'cancelled', $requests->rows[1]['state'] );

		self::assertSame( array(), $queue->rows );
	}

	// --- back in stock -----------------------------------------------------

	public function test_a_restock_schedules_one_job_and_closes_nothing_in_the_request(): void {
		$this->schema( true );
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$alerts = $this->alerts( null, array(), null, $requests );

		$alerts->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );
		$alerts->on_stock_change( 202, 'instock', new FakeStockAlertProduct( 202, 'simple', true ) );

		self::assertSame( array( 101 ), $this->scheduled, 'A product with no open request schedules nothing.' );
		self::assertSame( 'open', $requests->rows[1]['state'] );
	}

	public function test_with_the_own_email_off_a_restock_closes_the_requests_and_sends_nothing(): void {
		$this->schema( true, '' );
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );

		$this->alerts( null, array(), null, $requests )->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );

		self::assertSame( array(), $this->scheduled );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $requests->rows[1]['state'] );
	}

	public function test_the_job_closes_each_request_and_queues_one_email_once(): void {
		$this->schema( true );
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$requests->open( 43, 101, 'woo-101', true, '2025-12-02 10:00:00' );
		$requests->open( 42, 202, 'woo-202', true, '2025-12-01 10:00:00' );
		$emails = $this->email_queue();
		$alerts = $this->alerts( null, array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, $requests, $emails );

		$alerts->on_restock( 101 );
		$alerts->on_restock( 101 );

		self::assertCount( 2, $emails->rows, 'One email per request, however often the job runs.' );
		self::assertSame( StockAlertEmail::EVENT_TYPE, $emails->rows[0]['event_type'] );
		self::assertSame( 'stock_alert:1', $emails->rows[0]['entity_id'] );
		$payload = $emails->rows[0]['payload'];
		self::assertSame( 'shopper42@example.test', $payload['email'] );
		self::assertSame( 42, $payload['user_id'] );
		self::assertSame( 1, $payload['request_id'] );
		self::assertSame( 101, $payload['product_id'] );
		self::assertSame( '2025-12-01 10:00:00', $payload['requested_at'] );
		self::assertSame( 'et', $payload['language'] );
		self::assertSame( 'Shop', $payload['fields']['store_name'] );
		self::assertSame( 'https://shop.test', $payload['fields']['store_url'] );
		self::assertArrayHasKey( 'stock_alert_automation_at', $payload['fields'] );
		self::assertSame( 'shopper43@example.test', $emails->rows[1]['payload']['email'] );

		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $requests->rows[1]['state'] );
		self::assertSame( 'open', $requests->rows[3]['state'], 'Another product stays open.' );
	}

	public function test_a_guests_open_request_alone_schedules_the_job(): void {
		$this->schema( true );
		$guests = $this->guests();
		$guests->add( 'guest@example.test', 101, 'et' );

		$this->alerts( null, array(), null, null, null, $guests )->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );

		self::assertSame( array( 101 ), $this->scheduled );
		self::assertSame( 'open', $guests->rows[1]['state'] );
	}

	public function test_the_job_closes_each_guest_request_and_queues_one_email_in_the_pages_language(): void {
		$this->schema( true );
		$guests = $this->guests();
		$guests->add( 'guest@example.test', 101, 'et' );
		$guests->add( 'guest@example.test', 202, '' );
		$emails = $this->email_queue();
		$alerts = $this->alerts( null, array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, null, $emails, $guests );

		$alerts->on_restock( 101 );
		$alerts->on_restock( 101 );

		self::assertCount( 1, $emails->rows, 'One email per request, however often the job runs.' );
		self::assertSame( StockAlertEmail::EVENT_TYPE, $emails->rows[0]['event_type'] );
		self::assertSame( 'stock_alert_guest:1', $emails->rows[0]['entity_id'] );
		$payload = $emails->rows[0]['payload'];
		self::assertSame( 'guest@example.test', $payload['email'] );
		self::assertSame( 0, $payload['user_id'] );
		self::assertSame( 1, $payload['guest_request_id'] );
		self::assertArrayNotHasKey( 'request_id', $payload );
		self::assertSame( 101, $payload['product_id'] );
		self::assertSame( 'et', $payload['language'] );
		self::assertTrue( StockAlertEmail::for_guest( $payload ) );
		self::assertSame( StockAlertGuests::STATE_RESTOCKED, $guests->rows[1]['state'] );
		self::assertSame( 'open', $guests->rows[2]['state'], 'Another product stays open.' );
	}

	public function test_with_the_own_email_off_a_restock_closes_the_guests_requests_too(): void {
		$this->schema( true, '' );
		$guests = $this->guests();
		$guests->add( 'guest@example.test', 101, 'et' );

		$this->alerts( null, array(), null, null, null, $guests )->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );

		self::assertSame( array(), $this->scheduled );
		self::assertSame( StockAlertGuests::STATE_RESTOCKED, $guests->rows[1]['state'] );
	}

	public function test_a_restock_bigger_than_one_pass_goes_in_passes_each_queuing_the_next(): void {
		// 3.33.0 audit CQ L1: a run reads at most a pass of requests, so it
		// stays inside the lock's TTL; a full pass queues the next one.
		$this->schema( true );
		$this->pass_limit = 2;
		$requests         = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$requests->open( 43, 101, 'woo-101', true, '2025-12-02 10:00:00' );
		$guests = $this->guests();
		$guests->add( 'guest@example.test', 101, 'et' );
		$emails = $this->email_queue();
		$alerts = $this->alerts( null, array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, $requests, $emails, $guests );

		$alerts->on_restock( 101 );
		self::assertCount( 2, $emails->rows, 'The first pass: the two signed-in requests.' );
		self::assertSame( 'open', $guests->rows[1]['state'] );
		self::assertSame( array( 101 ), $this->next_pass, 'A full pass queues the next one at once.' );

		$alerts->on_restock( 101 );
		self::assertCount( 3, $emails->rows, 'The second pass: the guest.' );
		self::assertSame( 'stock_alert_guest:1', $emails->rows[2]['entity_id'] );
		self::assertSame( array( 101 ), $this->next_pass, 'A pass that found fewer queues none.' );
		self::assertSame( array(), $this->retried );
	}

	public function test_a_product_sold_out_again_before_the_job_keeps_its_requests_open(): void {
		$this->schema( true );
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$emails = $this->email_queue();

		$this->alerts( null, array( 101 => new FakeStockAlertProduct( 101, 'simple', false ) ), null, $requests, $emails )->on_restock( 101 );

		self::assertSame( array(), $emails->rows );
		self::assertSame( 'open', $requests->rows[1]['state'] );
	}

	// --- the hand-over to Campaign Intelligence (CON-515, 3 of 3) -----------

	public function test_connected_before_the_hand_over_the_job_emails_only_the_requests_made_before_the_connection(): void {
		$this->connected( array( 'connected_at' => strtotime( '2025-12-05 10:00:00 UTC' ) ) );
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$requests->open( 43, 101, 'woo-101', true, '2025-12-06 10:00:00' );
		$emails = $this->email_queue();
		$alerts = $this->alerts( new FakeRecEngineSettings( true ), array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, $requests, $emails );

		$alerts->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );
		self::assertSame( array( 101 ), $this->scheduled, 'The store\'s own email still waits for a restock.' );

		$alerts->on_restock( 101 );

		self::assertCount( 1, $emails->rows, 'The request made after the connection goes the engine\'s way.' );
		self::assertSame( 42, $emails->rows[0]['payload']['user_id'] );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $requests->rows[2]['state'], 'Closed as before (CON-516).' );
	}

	public function test_after_the_hand_over_a_restock_closes_the_requests_and_sends_nothing(): void {
		$this->connected(
			array(
				'connected_at'   => strtotime( '2025-12-05 10:00:00 UTC' ),
				'handed_over_at' => strtotime( '2025-12-05 10:10:00 UTC' ),
			)
		);
		$requests = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$emails = $this->email_queue();
		$alerts = $this->alerts( new FakeRecEngineSettings( true ), array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, $requests, $emails );

		$alerts->on_stock_change( 101, 'instock', new FakeStockAlertProduct( 101, 'simple', true ) );
		$alerts->on_restock( 101 );

		self::assertSame( array(), $this->scheduled );
		self::assertSame( array(), $emails->rows );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $requests->rows[1]['state'] );
	}

	public function test_while_the_hand_over_holds_the_lock_the_job_closes_nothing_and_runs_again(): void {
		$this->schema( true );
		$this->lock_free = false;
		$requests        = $this->requests();
		$requests->open( 42, 101, 'woo-101', true, '2025-12-01 10:00:00' );
		$emails = $this->email_queue();

		$this->alerts( null, array( 101 => new FakeStockAlertProduct( 101, 'simple', true ) ), null, $requests, $emails )->on_restock( 101 );

		self::assertSame( array( 101 ), $this->retried );
		self::assertSame( array(), $emails->rows );
		self::assertSame( 'open', $requests->rows[1]['state'] );
	}

	// --- helpers -----------------------------------------------------------

	/**
	 * A store connected to Campaign Intelligence with its own email on, the
	 * hand-over in this state.
	 *
	 * @param array<string, int> $hand_over
	 */
	private function connected( array $hand_over ): void {
		$this->options(
			'1',
			array(
				Constants::OPTION_SCHEMA_VERSION => Migrator::REQUIRED_VERSION,
				StockAlertHandOver::OPTION       => $hand_over,
			)
		);
		Functions\when( 'wp_cache_delete' )->justReturn( true );
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( true );
		Migrator::forget_schema_check();
	}

	/**
	 * get_option(): the own switch on or off, the engine switch off.
	 *
	 * @param array<string, mixed> $more
	 */
	private function options( string $own, array $more = array() ): void {
		$this->stub_connection_prefix( '', array( StockAlerts::OPTION_OWN => $own ) + $more );
	}

	private function schema( bool $ready, string $own = '1' ): void {
		$this->options( $own, array( Constants::OPTION_SCHEMA_VERSION => $ready ? Migrator::REQUIRED_VERSION : Migrator::REQUIRED_VERSION - 1 ) );
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( true );
		Migrator::forget_schema_check();
	}

	/**
	 * @param array<int, \WC_Product> $products
	 */
	private function alerts( ?FakeRecEngineSettings $settings = null, array $products = array(), ?IngestQueue $queue = null, ?StockAlertRequests $requests = null, ?EventQueue $emails = null, ?StockAlertGuests $guests = null ): StockAlerts {
		$scope = $this->createMock( CustomerScope::class );
		$scope->expects( $this->never() )->method( 'includes_user' );

		return new class( $settings ?? new FakeRecEngineSettings( false ), $queue ?? $this->ingest_queue(), $requests ?? $this->requests(), $scope, $emails ?? $this->email_queue(), $products, $this, $guests ) extends StockAlerts {
			/** @var array<int, \WC_Product> */
			private array $products;

			private OwnStockAlertsTest $test;

			private ?StockAlertGuests $guest_rows;

			/**
			 * @param array<int, \WC_Product> $products
			 */
			public function __construct( FakeRecEngineSettings $settings, IngestQueue $queue, StockAlertRequests $requests, CustomerScope $scope, EventQueue $emails, array $products, OwnStockAlertsTest $test, ?StockAlertGuests $guests ) {
				parent::__construct(
					$settings,
					$queue,
					$requests,
					$scope,
					static function (): Client {
						throw new \LogicException( 'The own email reads no engine.' );
					},
					$emails,
					$test->pass_limit
				);
				$this->products   = $products;
				$this->test       = $test;
				$this->guest_rows = $guests;
			}

			protected function guests(): ?StockAlertGuests {
				return $this->guest_rows;
			}

			protected function guest_language( string $storefront_language ): string {
				return $storefront_language === '' ? 'en' : $storefront_language;
			}

			protected function own_workflow_for_language( string $language ): bool {
				return $this->test->language_has_workflow( $language );
			}

			protected function load_product( int $product_id ): ?\WC_Product {
				return $this->products[ $product_id ] ?? null;
			}

			protected function now(): int {
				return 1765274400; // 2025-12-09T10:00:00Z.
			}

			protected function smaily_account_connected(): bool {
				return $this->test->answer( 'account' );
			}

			protected function own_workflow_chosen(): bool {
				return $this->test->answer( 'workflow' );
			}

			protected function own_workflow_for_user( int $user_id ): bool {
				return $this->test->answer( 'user_workflow', $user_id );
			}

			protected function language( \WP_User $user ): string {
				return 'et';
			}

			protected function user( int $user_id ): ?\WP_User {
				$user             = new \WP_User();
				$user->ID         = $user_id;
				$user->user_email = 'shopper' . $user_id . '@example.test';
				return $user;
			}

			protected function schedule_restock( int $product_id ): void {
				$this->test->scheduled[] = $product_id;
			}

			protected function hand_over_lock(): OptionLock {
				return $this->test->lock();
			}

			protected function retry_restock( int $product_id, int $delay = StockAlertHandOver::RETRY_SECONDS ): void {
				if ( $delay === 0 ) {
					$this->test->next_pass[] = $product_id;
					return;
				}
				$this->test->retried[] = $product_id;
			}
		};
	}

	/** The hand-over's lock: free, or held by the hand-over (CON-515). */
	public function lock(): OptionLock {
		return new class( $this->lock_free ) extends OptionLock {
			private bool $free;

			public function __construct( bool $free ) {
				$this->free = $free;
			}

			public function acquire(): bool {
				return $this->free;
			}

			public function release(): void {
			}
		};
	}

	/** What the double's seams answer. */
	public function answer( string $seam, int $user_id = 0 ): bool {
		switch ( $seam ) {
			case 'account':
				return $this->account;
			case 'workflow':
				return $this->workflow;
			default:
				return $this->user_workflow[ $user_id ] ?? false;
		}
	}

	/** Whether a workflow takes a guest's email in the language. */
	public function language_has_workflow( string $language ): bool {
		return $this->language_workflow[ $language ] ?? false;
	}

	private function guests(): StockAlertGuests {
		return new class() extends StockAlertGuests {
			/** @var array<int, array{email: string, product_id: int, language: string, state: string}> Row id => row. */
			public array $rows = array();

			public function add( string $email, int $product_id, string $language ): void {
				$this->rows[ count( $this->rows ) + 1 ] = array(
					'email'      => $email,
					'product_id' => $product_id,
					'language'   => $language,
					'state'      => 'open',
				);
			}

			public function has_open( int $product_id ): bool {
				return $this->open_for_product( $product_id, 1 ) !== array();
			}

			public function open_for_product( int $product_id, int $limit ): array {
				$open = array();
				foreach ( $this->rows as $id => $row ) {
					if ( $row['product_id'] === $product_id && $row['state'] === 'open' && count( $open ) < $limit ) {
						$open[] = array(
							'id'           => (string) $id,
							'email'        => $row['email'],
							'product_id'   => (string) $product_id,
							'language'     => $row['language'],
							'requested_at' => '2025-12-01 10:00:00',
						);
					}
				}
				return $open;
			}

			public function close_one_restocked( int $id, string $closed_at ): bool {
				if ( ( $this->rows[ $id ]['state'] ?? '' ) !== 'open' ) {
					return false;
				}
				$this->rows[ $id ]['state'] = StockAlertGuests::STATE_RESTOCKED;
				return true;
			}

			public function close_restocked( int $product_id, string $closed_at ): int {
				$closed = 0;
				foreach ( $this->open_for_product( $product_id, PHP_INT_MAX ) as $row ) {
					$closed += (int) $this->close_one_restocked( (int) $row['id'], $closed_at );
				}
				return $closed;
			}
		};
	}

	private function ingest_queue(): IngestQueue {
		return new class() extends IngestQueue {
			/** @var array<int, array<string, mixed>> */
			public array $rows = array();

			public function __construct() {
			}

			public function enqueue( string $event_type, string $entity_id, array $payload, ?string $event_uuid = null, ?string $flush_hook = null, ?string $flush_group = null ): ?int {
				$this->rows[] = array( $event_type, $entity_id );
				return count( $this->rows );
			}
		};
	}

	private function email_queue(): EventQueue {
		return new class() extends EventQueue {
			/** @var array<int, array<string, mixed>> */
			public array $rows = array();

			public function enqueue( string $event_type, string $entity_id, array $payload ): ?int {
				$this->rows[] = array(
					'event_type' => $event_type,
					'entity_id'  => $entity_id,
					'payload'    => $payload,
				);
				return count( $this->rows );
			}
		};
	}

	private function requests(): StockAlertRequests {
		return new class() extends StockAlertRequests {
			/** @var array<int, array{user_id: int, product_id: int, at: string, state: string}> Row id => row. */
			public array $rows = array();

			public function open( int $user_id, int $product_id, string $sku, bool $marketing_consent, string $requested_at ): bool {
				$this->rows[ count( $this->rows ) + 1 ] = array(
					'user_id'    => $user_id,
					'product_id' => $product_id,
					'at'         => $requested_at,
					'state'      => 'open',
				);
				return true;
			}

			public function cancel( int $user_id, int $product_id, string $closed_at ): bool {
				foreach ( $this->rows as $id => $row ) {
					if ( $row['user_id'] === $user_id && $row['product_id'] === $product_id && $row['state'] === 'open' ) {
						$this->rows[ $id ]['state'] = 'cancelled';
						return true;
					}
				}
				return false;
			}

			public function is_open( int $user_id, int $product_id ): bool {
				return false;
			}

			public function open_for_product( int $product_id, int $limit ): array {
				$open = array();
				foreach ( $this->rows as $id => $row ) {
					if ( $row['product_id'] === $product_id && $row['state'] === 'open' && count( $open ) < $limit ) {
						$open[] = array(
							'id'           => (string) $id,
							'user_id'      => (string) $row['user_id'],
							'product_id'   => (string) $product_id,
							'requested_at' => $row['at'],
						);
					}
				}
				return $open;
			}

			public function close_one_restocked( int $id, string $closed_at ): bool {
				if ( ( $this->rows[ $id ]['state'] ?? '' ) !== 'open' ) {
					return false;
				}
				$this->rows[ $id ]['state'] = StockAlertRequests::STATE_RESTOCKED;
				return true;
			}

			public function close_restocked( int $product_id, string $closed_at ): int {
				$closed = 0;
				foreach ( $this->open_for_product( $product_id, PHP_INT_MAX ) as $row ) {
					$closed += (int) $this->close_one_restocked( (int) $row['id'], $closed_at );
				}
				return $closed;
			}
		};
	}
}

if ( ! class_exists( \WP_User::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval(
		<<<'PHP'
class WP_User {
	public int $ID = 0;
	public string $user_email = '';
	public string $first_name = '';
	public string $last_name = '';
}
PHP
	);
}
