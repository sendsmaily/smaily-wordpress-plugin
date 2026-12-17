<?php
/**
 * Integration (CON-515, 3 of 3): a store with its own back-in-stock alert
 * connects Campaign Intelligence. Its open requests reach the mock engine's
 * §6c once, after the products import completed, and the store's own email
 * stops, so a shopper never gets two; a restock before the hand-over still
 * sends the store's email; a restock that meets the hand-over's lock waits;
 * a request the engine does not store is deleted quietly; a disconnect gives
 * the store's own email the requests the store still holds; a hand-over
 * bigger than one pass goes in passes, each request once; so does a restock
 * bigger than one pass (3.33.0 audit CQ L1); a pass stops at the first
 * request the queue does not take (CQ L2); the guests go at most an hour's
 * budget at a time (CQ L4).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Backfill\HistoryProgress;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertHandOver;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Support\Options;
use Smaily\Connect\Support\ScheduledActions;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\OwnStockAlertFlow;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use Smaily\Connect\Tests\Integration\Support\StockAlertRoute;

final class StockAlertHandOverTest extends TestCase {

	use OwnStockAlertFlow;
	use StockAlertRoute;

	private const WORKFLOW = '5152';

	private const GUEST = 'handover-guest@example.test';

	private const SECOND_GUEST = 'handover-guest-2@example.test';

	/** The pass limit of the chunked tests: 3 signed-in + 2 guest requests take three passes. */
	private const SMALL_PASS = 2;

	private const IMPORTS = array( 'products', 'customers', 'orders' );

	/** Safety cap on the ticks one import may take. */
	private const MAX_TICKS = 50;

	private static ?RecEngineMockServer $engine = null;

	private PipelineFixture $fixture;

	private int $product_id = 0;

	private int $user_id = 0;

	/**
	 * The signed-in shoppers the chunked tests add.
	 *
	 * @var array<int, int>
	 */
	private array $more_users = array();

	/** When both requests were made: an hour before the test. */
	private int $asked_at = 0;

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) || ! function_exists( 'as_has_scheduled_action' ) ) {
			self::markTestSkipped( 'WooCommerce / Action Scheduler not active.' );
		}
		EnvScrub::reset();
		RecEngineMockServer::reset();
		NotificationManager::forget_smaily_account();
		$this->forget_clients();
		self::forget_transients();
		$this->unschedule_all();
		$this->fixture = new PipelineFixture();

		PipelineFixture::seed_credentials();
		$this->save_settings();

		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-515 hand-over' );
		$product->set_regular_price( '9.00' );
		$product->set_status( 'publish' );
		$product->set_stock_status( 'outofstock' );
		$this->product_id = (int) $product->save();

		// The store's own requests, made before Campaign Intelligence.
		$this->user_id = $this->fixture->make_customer( 'handover515' );
		update_user_meta( $this->user_id, ContactAudience::OPTIN_META, '1' );
		$this->asked_at = time() - HOUR_IN_SECONDS;
		$at             = gmdate( 'Y-m-d H:i:s', $this->asked_at );
		self::assertTrue( ( new StockAlertRequests() )->open( $this->user_id, $this->product_id, 'woo-' . $this->product_id, true, $at ) );
		self::assertTrue( StockAlertGuests::when_ready()->open( self::GUEST, $this->product_id, 'en', $at ) );
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		$this->unschedule_all();
		ImportsOnConnect::forget();
		HistoryProgress::forget();
		StockAlertHandOver::lock()->release();
		if ( $this->product_id > 0 ) {
			$product = wc_get_product( $this->product_id );
			if ( $product ) {
				$product->delete( true );
			}
		}
		foreach ( array_merge( array( $this->user_id ), $this->more_users ) as $user_id ) {
			if ( $user_id > 0 ) {
				( new StockAlertRequests() )->delete_for_user( $user_id );
			}
		}
		StockAlertGuests::when_ready()?->delete_for_address( self::GUEST );
		StockAlertGuests::when_ready()?->delete_for_address( self::SECOND_GUEST );
		$this->fixture->clean_up();
		$this->forget_clients();
		self::forget_transients();
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		NotificationManager::forget_smaily_account();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_the_open_requests_reach_the_engine_once_the_products_import_completed_and_the_own_email_stops(): void {
		$this->connect( 'tok_handover_once' );

		self::assertFalse( as_has_scheduled_action( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP ), 'Nothing goes before the engine knows the products.' );

		$this->run_to_end( 'products' );
		self::assertSame( BackfillJobInterface::STATUS_COMPLETED, $this->status( 'products' ) );
		self::assertTrue( as_has_scheduled_action( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP ), 'The completed products import queues the hand-over.' );

		$this->run_hand_over();
		$this->flush_engine();

		$items = self::$engine->stock_alert_items();
		self::assertCount( 2, $items );
		$signed_in = $items[0];
		self::assertSame( 'request', $signed_in['action'] );
		self::assertSame( 'logged_in', $signed_in['requester'] );
		self::assertSame( (string) $this->user_id, $signed_in['external_id'] );
		self::assertSame( 'woo-' . $this->product_id, $signed_in['sku'] );
		self::assertSame( gmdate( 'Y-m-d\TH:i:s\Z', $this->asked_at ), $signed_in['requested_at'], 'The request keeps its own time.' );
		self::assertTrue( $signed_in['marketing_consent'] );
		self::assertSame( 'import', $signed_in['source'] );
		$guest = $items[1];
		self::assertSame( 'guest', $guest['requester'] );
		self::assertSame( self::GUEST, $guest['customer_email'] );
		self::assertSame( gmdate( 'Y-m-d\TH:i:s\Z', $this->asked_at ), $guest['requested_at'] );
		self::assertSame( 'import', $guest['source'] );
		self::assertArrayNotHasKey( 'external_id', $guest );

		self::assertSame( array(), StockAlertGuests::when_ready()->all_for_address( self::GUEST ), 'The engine path keeps no copy of a typed address.' );
		self::assertSame( 0, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ) );
		self::assertSame( StockAlertRequests::STATE_OPEN, $this->request_state(), 'The signed-in shopper still sees "You will be notified".' );
		self::assertTrue( (bool) get_option( StockAlerts::OPTION_ENABLED ), 'The Campaign Intelligence button follows the own alert\'s switch.' );
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );

		// Once per connection.
		$this->run_hand_over();
		$this->flush_engine();
		self::assertSame( 1, $this->queue_rows( StockAlertFlusher::EVENT_REQUEST ), 'A second run queues nothing.' );
		self::assertCount( 2, self::$engine->stock_alert_items() );

		// The store's own email no longer goes out: a restock closes the request (CON-516).
		$this->restock();
		self::assertFalse( as_has_scheduled_action( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP ) );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $this->request_state() );
		self::assertSame( 0, $this->email_rows() );
	}

	public function test_a_restock_before_the_hand_over_sends_the_stores_own_email_and_hands_nothing_over(): void {
		$this->connect( 'tok_handover_restock_first' );

		$this->restock();
		self::assertTrue( as_has_scheduled_action( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP ), 'Until the hand-over the store\'s own email still sends.' );
		$this->run_job();
		self::assertSame( 2, $this->email_rows(), 'One email each: the signed-in shopper and the guest.' );

		$this->run_hand_over();
		$this->flush_engine();

		self::assertSame( array(), self::$engine->stock_alert_items(), 'A request that got the store\'s email is not handed over.' );
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );
	}

	public function test_a_restock_that_meets_the_hand_over_waits_and_then_sends_nothing_itself(): void {
		$this->connect( 'tok_handover_race' );
		$this->restock();

		// The hand-over runs: it holds the lock.
		$lock = StockAlertHandOver::lock();
		self::assertTrue( $lock->acquire() );
		$this->run_job();
		self::assertSame( 0, $this->email_rows() );
		self::assertSame( StockAlertRequests::STATE_OPEN, $this->request_state(), 'The job closed nothing.' );
		self::assertTrue( ScheduledActions::pending( StockAlertEmail::RESTOCK_HOOK, StockAlertEmail::AS_GROUP, array( $this->product_id ) ), 'It runs again later.' );
		$lock->release();

		$this->run_hand_over();
		$this->run_job();
		$this->flush_engine();

		self::assertSame( 0, $this->email_rows(), 'Handed over: the store sends no email.' );
		self::assertCount( 2, self::$engine->stock_alert_items(), 'Each request went one way: to the engine.' );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $this->request_state() );
	}

	public function test_a_request_the_engine_does_not_store_is_deleted_quietly(): void {
		self::$engine->set_stock_alert_skip_reason( 'not_offered' );
		$this->connect( 'tok_handover_refused' );

		$this->run_hand_over();
		$this->flush_engine();

		self::assertCount( 2, self::$engine->stock_alert_items() );
		self::assertNull( $this->request_state(), 'No "You will be notified" the engine will not keep.' );
		self::assertSame( array(), StockAlertGuests::when_ready()->all_for_address( self::GUEST ) );
		self::assertSame( 0, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ) );
	}

	public function test_after_a_disconnect_the_stores_own_email_takes_the_requests_the_store_holds(): void {
		$this->connect( 'tok_handover_disconnect' );
		$this->run_hand_over();
		$this->flush_engine();
		self::assertSame( StockAlertRequests::STATE_OPEN, $this->request_state() );

		RestRequestHelper::login_as_admin();
		self::assertSame( 200, RestRequestHelper::post( '/rec-engine/disconnect' )->get_status() );
		wp_set_current_user( 0 );
		self::assertSame( array(), $this->hand_over_state(), 'A new connection hands over again.' );

		$this->restock();
		$this->run_job();

		self::assertSame( 1, $this->email_rows(), 'The signed-in shopper\'s request gets the store\'s email; the guest\'s lives only in the engine.' );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $this->request_state() );
	}

	public function test_a_hand_over_bigger_than_one_pass_goes_in_passes_and_each_request_reaches_the_engine_once(): void {
		$this->add_requests();
		$this->connect( 'tok_handover_passes' );
		$hand_over = $this->small_hand_over();
		$ids       = $this->request_ids();

		$hand_over->run();
		self::assertTrue( ScheduledActions::pending( StockAlertHandOver::HOOK, StockAlertEmail::AS_GROUP, array() ), 'A full pass queues the next one.' );
		self::assertArrayNotHasKey( 'handed_over_at', $this->hand_over_state() );
		self::assertSame( $ids[1], $this->hand_over_state()['handed_over_through'] ?? null, 'The pass records the last signed-in request it handed over.' );

		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		$hand_over->run();
		self::assertTrue( ScheduledActions::pending( StockAlertHandOver::HOOK, StockAlertEmail::AS_GROUP, array() ), 'The second pass was full too.' );
		self::assertArrayNotHasKey( 'handed_over_at', $this->hand_over_state() );

		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		$hand_over->run();
		self::assertFalse( ScheduledActions::pending( StockAlertHandOver::HOOK, StockAlertEmail::AS_GROUP, array() ), 'A pass that found fewer ends the hand-over.' );
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );

		$hand_over->run();
		$this->flush_engine();

		$signed_in = array();
		$guests    = array();
		foreach ( self::$engine->stock_alert_items() as $item ) {
			if ( $item['requester'] === 'guest' ) {
				$guests[] = $item['customer_email'];
			} else {
				$signed_in[] = $item['external_id'];
			}
		}
		$expected = array_map( 'strval', array_merge( array( $this->user_id ), $this->more_users ) );
		sort( $expected );
		sort( $signed_in );
		sort( $guests );
		self::assertSame( $expected, $signed_in, 'Each signed-in request once.' );
		$expected_guests = array( self::GUEST, self::SECOND_GUEST );
		sort( $expected_guests );
		self::assertSame( $expected_guests, $guests, 'Each guest request once.' );
		self::assertSame( array(), StockAlertGuests::when_ready()->all_for_address( self::GUEST ) );
		self::assertSame( array(), StockAlertGuests::when_ready()->all_for_address( self::SECOND_GUEST ) );
	}

	public function test_a_restock_between_passes_sends_the_stores_email_only_for_the_requests_not_handed_over_yet(): void {
		$this->add_requests();
		$this->connect( 'tok_handover_between_passes' );
		$hand_over = $this->small_hand_over();

		$hand_over->run();
		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );

		$this->restock();
		$this->run_job();
		self::assertSame( 3, $this->email_rows(), 'The third signed-in request and both guests get the store\'s email; the two handed over do not.' );

		$hand_over->run();
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );
		$this->flush_engine();

		$sent = array_map(
			static function ( array $item ): string {
				return (string) ( $item['external_id'] ?? '' );
			},
			self::$engine->stock_alert_items()
		);
		self::assertSame( array( (string) $this->user_id, (string) $this->more_users[0] ), $sent, 'Only the first pass reached the engine.' );
	}

	public function test_a_pass_stops_at_the_first_request_the_queue_does_not_take_and_the_next_resumes_after_the_last_queued(): void {
		// 3.33.0 audit CQ L2: the second signed-in request cannot be queued.
		$this->add_requests();
		$this->connect( 'tok_handover_failed_enqueue' );
		$ids       = $this->request_ids();
		$bootstrap = Bootstrap::instance();
		$failing   = new class() extends IngestQueue {
			private int $calls = 0;

			public function enqueue( string $event_type, string $entity_id, array $payload, ?string $event_uuid = null, ?string $flush_hook = null, ?string $flush_group = null ): ?int {
				return ++$this->calls === 2 ? null : parent::enqueue( $event_type, $entity_id, $payload, $event_uuid, $flush_hook, $flush_group );
			}
		};

		( new StockAlertHandOver( $bootstrap->rec_engine_settings(), $failing, new StockAlertRequests() ) )->run();

		self::assertSame( 1, $this->queue_rows( StockAlertFlusher::EVENT_REQUEST ), 'Nothing after the failed request is queued.' );
		self::assertSame( 0, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ), 'Nor any guest.' );
		self::assertSame( $ids[0], $this->hand_over_state()['handed_over_through'] ?? null, 'Progress stops at the last request queued.' );
		self::assertArrayNotHasKey( 'handed_over_at', $this->hand_over_state() );
		self::assertTrue( ScheduledActions::pending( StockAlertHandOver::HOOK, StockAlertEmail::AS_GROUP, array() ), 'It runs again later.' );
		self::assertCount( 1, StockAlertGuests::when_ready()->all_for_address( self::GUEST ), 'The guests keep their rows.' );

		$this->run_hand_over();
		$this->flush_engine();

		$signed_in = array();
		foreach ( self::$engine->stock_alert_items() as $item ) {
			if ( $item['requester'] !== 'guest' ) {
				$signed_in[] = (int) $item['external_id'];
			}
		}
		$expected = array_merge( array( $this->user_id ), $this->more_users );
		sort( $expected );
		sort( $signed_in );
		self::assertSame( $expected, $signed_in, 'Each signed-in request once.' );
		self::assertCount( 5, self::$engine->stock_alert_items(), 'The guests too, once each.' );
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );
	}

	public function test_the_guests_are_paced_to_the_hours_budget_and_the_signed_in_requests_are_not(): void {
		// 3.33.0 audit CQ L4, on a fake clock: a budget of 1 guest an hour.
		$this->add_requests();
		$this->connect( 'tok_handover_paced' );
		$bootstrap = Bootstrap::instance();
		$hand_over = new class( $bootstrap->rec_engine_settings(), $bootstrap->ingest_queue(), new StockAlertRequests(), StockAlertHandOver::PASS_LIMIT, 1 ) extends StockAlertHandOver {
			public int $clock = 0;

			protected function now(): int {
				return $this->clock;
			}
		};
		$start            = time();
		$hand_over->clock = $start;

		$hand_over->run();
		self::assertSame( 3, $this->queue_rows( StockAlertFlusher::EVENT_REQUEST ), 'Every signed-in request at once.' );
		self::assertSame( 1, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ), 'One guest: the hour\'s budget.' );
		self::assertArrayNotHasKey( 'handed_over_at', $this->hand_over_state() );
		self::assertEqualsWithDelta( HOUR_IN_SECONDS, $this->seconds_to_next_hand_over(), 5, 'The next guest pass waits for the hour.' );

		// A pass ten minutes later queues no guest and waits for the rest of the hour.
		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		$hand_over->clock = $start + 600;
		$hand_over->run();
		self::assertSame( 1, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ) );
		self::assertEqualsWithDelta( HOUR_IN_SECONDS - 600, $this->seconds_to_next_hand_over(), 5 );

		// An hour after the first guest: the second one, and the hand-over ends.
		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		$hand_over->clock = $start + HOUR_IN_SECONDS;
		$hand_over->run();
		self::assertSame( 2, $this->queue_rows( StockAlertFlusher::EVENT_GUEST_REQUEST ) );
		self::assertSame( 3, $this->queue_rows( StockAlertFlusher::EVENT_REQUEST ), 'No signed-in request twice.' );
		self::assertArrayHasKey( 'handed_over_at', $this->hand_over_state() );
		self::assertFalse( ScheduledActions::pending( StockAlertHandOver::HOOK, StockAlertEmail::AS_GROUP, array() ) );
	}

	public function test_a_restock_bigger_than_one_pass_goes_in_passes_and_each_request_gets_one_email(): void {
		// 3.33.0 audit CQ L1: not connected, 3 signed-in + 2 guest requests,
		// passes of 2 — each pass inside the lock, a full one queues the next.
		$this->add_requests();
		$this->restock();
		as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP );
		$bootstrap = Bootstrap::instance();
		$alerts    = new StockAlerts(
			$bootstrap->rec_engine_settings(),
			$bootstrap->ingest_queue(),
			new StockAlertRequests(),
			$bootstrap->customer_scope(),
			static function (): \Smaily\Connect\Smaily\RecEngine\Client {
				throw new \LogicException( 'The own email reads no engine.' );
			},
			$bootstrap->event_queue(),
			self::SMALL_PASS
		);

		foreach ( array( 2, 4 ) as $emails ) {
			$alerts->on_restock( $this->product_id );
			self::assertSame( $emails, $this->email_rows() );
			self::assertTrue( ScheduledActions::pending( StockAlertEmail::RESTOCK_HOOK, StockAlertEmail::AS_GROUP, array( $this->product_id ) ), 'A full pass queues the next one.' );
			$lock = StockAlertHandOver::lock();
			self::assertTrue( $lock->acquire(), 'Each pass releases the lock.' );
			$lock->release();
			as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP );
		}

		$alerts->on_restock( $this->product_id );
		self::assertSame( 5, $this->email_rows(), 'One email per request.' );
		self::assertFalse( ScheduledActions::pending( StockAlertEmail::RESTOCK_HOOK, StockAlertEmail::AS_GROUP, array( $this->product_id ) ), 'A pass that found fewer queues none.' );
	}

	// --- helpers -----------------------------------------------------------

	/** Two more signed-in requests and a second guest's, for the product, before the connection. */
	private function add_requests(): void {
		$at = gmdate( 'Y-m-d H:i:s', $this->asked_at );
		foreach ( array( 'handover515b', 'handover515c' ) as $slug ) {
			$user_id            = $this->fixture->make_customer( $slug );
			$this->more_users[] = $user_id;
			update_user_meta( $user_id, ContactAudience::OPTIN_META, '1' );
			self::assertTrue( ( new StockAlertRequests() )->open( $user_id, $this->product_id, 'woo-' . $this->product_id, true, $at ) );
		}
		self::assertTrue( StockAlertGuests::when_ready()->open( self::SECOND_GUEST, $this->product_id, 'en', $at ) );
	}

	/** The hand-over with a pass of SMALL_PASS requests. */
	private function small_hand_over(): StockAlertHandOver {
		$bootstrap = Bootstrap::instance();

		return new StockAlertHandOver( $bootstrap->rec_engine_settings(), $bootstrap->ingest_queue(), new StockAlertRequests(), self::SMALL_PASS );
	}

	/**
	 * The signed-in requests' ids, in the order they were made.
	 *
	 * @return array<int, int>
	 */
	private function request_ids(): array {
		$ids = array();
		foreach ( array_merge( array( $this->user_id ), $this->more_users ) as $user_id ) {
			foreach ( ( new StockAlertRequests() )->all_for_user( $user_id ) as $row ) {
				$ids[] = (int) $row['id'];
			}
		}
		sort( $ids );

		return $ids;
	}

	private function connect( string $token ): void {
		RestRequestHelper::login_as_admin();
		$response = RestRequestHelper::post( '/rec-engine/setup-exchange', array( 'setup_url' => self::$engine->setup_url( $token ) ) );
		self::assertSame( 200, $response->get_status() );
		wp_set_current_user( 0 );
		// The connection opens the hand-over: the requests made before it wait.
		self::assertGreaterThan( $this->asked_at, $this->hand_over_state()['connected_at'] ?? 0 );
		self::assertArrayNotHasKey( 'handed_over_at', $this->hand_over_state() );
	}

	/** The hand-over job as Action Scheduler runs it; the queued copy is dropped. */
	private function run_hand_over(): void {
		as_unschedule_all_actions( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		do_action( StockAlertHandOver::HOOK );
	}

	private function flush_engine(): void {
		Bootstrap::instance()->stock_alert_flusher()->flush();
	}

	private function run_to_end( string $job_type ): void {
		for ( $i = 0; $i < self::MAX_TICKS && $this->status( $job_type ) === BackfillJobInterface::STATUS_RUNNING; $i++ ) {
			as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => $job_type ), EventQueue::AS_GROUP );
			do_action( BackfillJobInterface::TICK_HOOK, $job_type );
		}
	}

	private function status( string $job_type ): ?string {
		$row = AbstractBackfillJob::read_state( $job_type );

		return is_array( $row ) ? (string) $row['status'] : null;
	}

	/**
	 * @return array<string, int>
	 */
	private function hand_over_state(): array {
		$state = Options::read_fresh( StockAlertHandOver::OPTION, array() );

		return is_array( $state ) ? $state : array();
	}

	/** The signed-in shopper's request's state, null when there is no row. */
	private function request_state(): ?string {
		foreach ( ( new StockAlertRequests() )->all_for_user( $this->user_id ) as $row ) {
			if ( (int) $row['product_id'] === $this->product_id ) {
				return (string) $row['state'];
			}
		}
		return null;
	}

	/** The store's own emails queued (Smaily queue). */
	private function email_rows(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s", StockAlertEmail::EVENT_TYPE ) );
	}

	/** Seconds until the queued hand-over job runs. */
	private function seconds_to_next_hand_over(): int {
		$next = as_next_scheduled_action( StockAlertHandOver::HOOK, array(), StockAlertEmail::AS_GROUP );
		self::assertIsInt( $next );

		return $next - time();
	}

	private function queue_rows( string $event_type ): int {
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_type = %s", $event_type ) );
	}

	private function unschedule_all(): void {
		foreach ( self::IMPORTS as $job_type ) {
			as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => $job_type ), EventQueue::AS_GROUP );
		}
		as_unschedule_all_actions( ImportsOnConnect::HOOK, array(), EventQueue::AS_GROUP );
		as_unschedule_all_actions( HistoryProgress::HOOK );
		as_unschedule_all_actions( '', array(), StockAlertEmail::AS_GROUP );
		as_unschedule_all_actions( '', array(), StockAlertFlusher::AS_GROUP );
	}
}
