<?php
/**
 * Integration (CON-515, the second change): "Notify me when it's back" for a
 * GUEST on a store with NO Campaign Intelligence connection. The guest posts
 * an address through the public route and gets the neutral answer whatever
 * happens; the main flusher keeps the request only when a faked Smaily holds
 * the address as subscribed, and deletes the queue row that held the typed
 * address either way. A restock queues one email with the product as slot 1
 * and a discount code limited to the address; a purchase since the request
 * stops it. The personal-data exporter and eraser cover the requests, and
 * the janitor expires an unanswered one after 90 days and deletes it 30 days
 * later.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\DB\QueueJanitor;
use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\AutomationConsent;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\OwnStockAlertFlow;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use Smaily\Connect\Tests\Integration\Support\SmailyActionLog;
use Smaily\Connect\Tests\Integration\Support\StockAlertRoute;

final class OwnStockAlertGuestsTest extends TestCase {

	use StockAlertRoute;
	use OwnStockAlertFlow;

	private const WORKFLOW = '5152';

	private const GUEST = 'guest-515@example.test';

	private PipelineFixture $fixture;

	private int $product_id = 0;

	private int $template_id = 0;

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'WooCommerce not active.' );
		}
		EnvScrub::reset();
		NotificationManager::forget_smaily_account();
		$this->forget_clients();
		self::forget_transients();
		$_SERVER['REMOTE_ADDR'] = '198.51.100.38';
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		$this->fixture = new PipelineFixture();
		self::assertTrue( StockAlertGuests::ready(), 'The suite runs on the current schema.' );

		PipelineFixture::seed_credentials();
		$this->save_settings();

		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-515 guest sold out' );
		$product->set_regular_price( '14.00' );
		$product->set_sku( 'CON515-GUEST' );
		$product->set_status( 'publish' );
		$product->set_stock_status( 'outofstock' );
		$this->product_id = (int) $product->save();
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array(), StockAlertEmail::AS_GROUP );
		as_unschedule_all_actions( QueueJanitor::HOOK, QueueJanitor::FOLLOW_UP_ARGS, QueueJanitor::AS_GROUP );
		if ( $this->product_id > 0 ) {
			$product = wc_get_product( $this->product_id );
			if ( $product ) {
				$product->delete( true );
			}
		}
		$this->delete_coupons();
		$this->fixture->clean_up();
		$this->forget_clients();
		self::forget_transients();
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		NotificationManager::forget_smaily_account();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_guest_sees_the_form_and_gets_the_neutral_answer_while_the_request_waits_hidden(): void {
		self::assertStringContainsString( 'name="email"', (string) $this->state()->get_data()['html'], 'A guest sees the form.' );

		$answer = $this->post( array( 'email' => ' ' . self::GUEST . ' ' ) );

		self::assertSame( 200, $answer->get_status() );
		self::assertStringContainsString( 'If this address is on our email list', (string) $answer->get_data()['html'] );
		$rows = $this->guest_request_rows();
		self::assertCount( 1, $rows, 'One row for the background check, nothing for an engine.' );
		self::assertSame( PrivacyRequests::anonymous_id( self::GUEST ), $rows[0]['entity_id'], 'No address in the row name.' );
		self::assertSame( 0, $this->ingest_rows(), 'Nothing for an engine.' );
		self::assertSame( array(), $this->guest_rows(), 'Nothing kept before the check.' );

		RestRequestHelper::login_as_admin();
		$detail = RestRequestHelper::get(
			'/events/detail',
			array(
				'source' => 'smaily',
				'id'     => (int) $rows[0]['id'],
			)
		);
		wp_set_current_user( 0 );
		self::assertSame( 200, $detail->get_status() );
		self::assertSame( '', $detail->get_data()['payload'], 'The Event Log never shows the typed address.' );
	}

	public function test_an_address_smaily_holds_as_subscribed_is_kept_and_its_queue_row_deleted(): void {
		$this->ask();

		self::assertSame( array(), $this->flush( '0' ), 'Nothing is posted for a request.' );

		$kept = $this->guest_rows();
		self::assertCount( 1, $kept );
		self::assertSame( self::GUEST, $kept[0]['email'] );
		self::assertSame( EventQueue::contact_key( self::GUEST ), $kept[0]['address_hash'] );
		self::assertSame( (string) $this->product_id, (string) $kept[0]['product_id'] );
		self::assertSame( StockAlertGuests::STATE_OPEN, $kept[0]['state'] );
		self::assertSame( array(), $this->guest_request_rows(), 'The row that held the typed address is gone.' );

		// Asking again keeps one row: one email per shopper per product.
		$this->ask();
		$this->flush( '0' );
		self::assertCount( 1, $this->guest_rows() );
	}

	public function test_an_unsubscribed_unknown_or_remembered_address_is_dropped(): void {
		$this->ask();
		$this->flush( '1' );
		self::assertSame( array(), $this->guest_rows(), 'Unsubscribed in Smaily.' );
		self::assertSame( array(), $this->guest_request_rows() );

		self::forget_transients();
		$this->ask();
		$this->flush( null );
		self::assertSame( array(), $this->guest_rows(), 'Not in Smaily.' );

		self::forget_transients();
		OptOutMemory::record( array( self::GUEST => true ) );
		$this->ask();
		$this->flush( '0' );
		self::assertSame( array(), $this->guest_rows(), 'The store remembers an unsubscribe in Smaily.' );
		self::assertSame( array(), $this->guest_request_rows() );
	}

	public function test_a_restock_sends_one_email_with_the_product_and_a_code_limited_to_the_address(): void {
		$this->template_id = $this->make_template();
		$this->save_settings(
			array(
				StockAlertEmail::TRIGGER => array(
					'enabled'    => true,
					'templateId' => $this->template_id,
					'validDays'  => 5,
				),
			)
		);
		$this->ask_and_keep();

		$this->restock();
		$this->run_job();
		$this->run_job();
		self::assertCount( 1, $this->email_rows(), 'One email per request, however often the job runs.' );
		self::assertSame( StockAlertGuests::STATE_RESTOCKED, $this->guest_rows()[0]['state'] );

		$posts = $this->automation_posts( $this->flush( '0' ) );

		self::assertCount( 1, $posts );
		self::assertSame( (int) self::WORKFLOW, $posts[0]['autoresponder'] );
		$address = $posts[0]['addresses'][0];
		self::assertSame( self::GUEST, $address['email'] );
		self::assertSame( 'CON-515 guest sold out', $address['product_name_1'] );
		self::assertSame( 'CON515-GUEST', $address['product_sku_1'] );
		self::assertSame( get_permalink( $this->product_id ), $address['product_url_1'] );
		self::assertSame( '14.00 ' . get_woocommerce_currency(), $address['product_price_1'] );
		$coupon = new \WC_Coupon( (string) $address['stock_alert_coupon_code'] );
		self::assertGreaterThan( 0, $coupon->get_id() );
		self::assertSame( array( self::GUEST ), $coupon->get_email_restrictions(), 'The code works only for the guest\'s address.' );
		self::assertSame( 'sent', $this->email_rows()[0]['status'] );
		self::assertSame( array(), $this->guest_rows(), 'Sent: the request, address and all, is deleted.' );
	}

	public function test_a_guest_who_bought_the_product_since_asking_gets_no_email(): void {
		$this->ask_and_keep();
		$this->backdate( 'requested_at', HOUR_IN_SECONDS );
		$this->restock();
		$this->run_job();

		add_filter( 'pre_wp_mail', '__return_false' );
		$order = wc_create_order();
		$order->set_billing_email( strtoupper( self::GUEST ) );
		$order->add_product( wc_get_product( $this->product_id ), 1 );
		$order->set_status( 'processing' );
		$order->save();
		remove_filter( 'pre_wp_mail', '__return_false' );
		try {
			self::assertSame( array(), $this->automation_posts( $this->flush( '0' ) ) );
			self::assertSame( StockAlertEmail::REASON_BOUGHT, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
			self::assertSame( array(), $this->guest_rows() );
		} finally {
			$order->delete( true );
		}
	}

	public function test_a_guest_smaily_no_longer_holds_as_subscribed_gets_no_email(): void {
		$this->ask_and_keep();
		$this->restock();
		$this->run_job();

		self::assertSame( array(), $this->automation_posts( $this->flush( '1' ) ) );
		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
		self::assertSame( array(), $this->guest_rows() );
	}

	public function test_the_exporter_lists_and_the_eraser_deletes_a_guests_requests_and_waiting_rows(): void {
		$this->ask_and_keep();
		self::forget_transients();
		$this->ask(); // A second request waits in the queue.

		$handler = new GdprHandler(
			new RecEngineSettings(),
			static function (): \Smaily\Connect\Smaily\RecEngine\Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			Bootstrap::instance()->event_queue(),
			new IngestQueue()
		);

		$export = $handler->export( self::GUEST );
		self::assertIsArray( $export );
		$requests = array_values( array_filter( $export['data'], static fn ( array $item ): bool => $item['group_label'] === 'Back-in-stock request' ) );
		self::assertCount( 1, $requests );
		$names = array_column( $requests[0]['data'], 'name' );
		self::assertContains( 'product_id', $names );
		self::assertContains( 'state', $names );
		self::assertNotContains( 'email', $names, 'The address is the request\'s key.' );

		$result = $handler->erase( self::GUEST );

		self::assertTrue( $result['items_removed'] );
		self::assertFalse( $result['items_retained'] );
		self::assertSame( array(), $this->guest_rows() );
		self::assertSame( array(), $this->guest_request_rows(), 'The waiting request goes too.' );
	}

	public function test_an_unsubscribe_the_sync_back_reads_deletes_the_guests_open_requests(): void {
		// 3.33.0 audit L2: the store keeps a guest's request only for an
		// address Smaily holds as subscribed.
		$this->ask_and_keep();
		$other = 'guest-515-stays@example.test';
		StockAlertGuests::when_ready()->open( $other, $this->product_id, 'en', gmdate( 'Y-m-d H:i:s' ) );

		$log  = array(
			array(
				'seq_id' => 1,
				'email'  => strtoupper( self::GUEST ),
				'action' => 'optout',
			),
			array(
				'seq_id' => 2,
				'email'  => $other,
				'action' => 'optin',
			),
		);
		$fake = static function ( $pre, $args, $url ) use ( $log ) {
			$query = array();
			wp_parse_str( (string) wp_parse_url( (string) $url, PHP_URL_QUERY ), $query );
			$history = strpos( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), 'history' ) !== false;

			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( $history ? SmailyActionLog::answer( $query, $log ) : array( 'code' => 101 ) ),
				'response' => array(
					'code'    => 200,
					'message' => '',
				),
				'cookies'  => array(),
				'filename' => '',
			);
		};
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			( new ContactReconciler( Bootstrap::instance()->smaily_client() ) )->reconcile();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$rows = $this->guest_rows();
		StockAlertGuests::when_ready()->delete_for_address( $other );
		self::assertCount( 1, $rows, 'An opt-in deletes nothing.' );
		self::assertSame( $other, $rows[0]['email'] );
	}

	public function test_a_change_of_the_sites_salts_never_hides_a_guests_request_from_the_exporter_or_the_eraser(): void {
		// 3.33.0 audit L1: the row is keyed by a salt-free digest, so a new
		// salt (a security plugin's "change salts", a host's rotation) still
		// finds the address that sits in the row in clear.
		$this->ask_and_keep();
		$salt = static function (): string {
			return 'a-salt-changed-after-the-request';
		};
		add_filter( 'salt', $salt );
		try {
			$guests = StockAlertGuests::when_ready();
			self::assertCount( 1, (array) $guests->all_for_address( self::GUEST ), 'The exporter finds it.' );

			// Asking again keeps one row.
			$guests->open( self::GUEST, $this->product_id, 'en', gmdate( 'Y-m-d H:i:s' ) );
			self::assertCount( 1, $this->guest_rows() );

			self::assertSame( 1, $guests->delete_for_address( strtoupper( self::GUEST ) ), 'The eraser deletes it.' );
			self::assertSame( array(), $this->guest_rows() );
		} finally {
			remove_filter( 'salt', $salt );
		}
	}

	public function test_the_janitor_expires_an_unanswered_request_after_90_days_and_deletes_it_30_days_later(): void {
		$this->ask_and_keep();
		$this->backdate( 'requested_at', 91 * DAY_IN_SECONDS );

		( new QueueJanitor() )->on_tick();
		$rows = $this->guest_rows();
		self::assertSame( StockAlertGuests::STATE_EXPIRED, $rows[0]['state'] );

		$this->backdate( 'closed_at', 29 * DAY_IN_SECONDS );
		( new QueueJanitor() )->on_tick();
		self::assertCount( 1, $this->guest_rows(), 'Kept for 30 days after it closed.' );

		$this->backdate( 'closed_at', 31 * DAY_IN_SECONDS );
		( new QueueJanitor() )->on_tick();
		self::assertSame( array(), $this->guest_rows() );
	}

	// --- helpers -----------------------------------------------------------

	private function ask(): void {
		$this->post( array( 'email' => self::GUEST ) );
	}

	/** The guest asks and Smaily holds the address as subscribed. */
	private function ask_and_keep(): void {
		$this->ask();
		$this->flush( '0' );
		self::assertCount( 1, $this->guest_rows() );
	}

	/**
	 * Flush the Smaily queue through a faked Smaily: a contact read answers
	 * the guest with this `is_unsubscribed`, or not found (null).
	 *
	 * @return array<int, mixed> The POST bodies.
	 */
	private function flush( ?string $unsubscribed ): array {
		return PipelineFixture::flush( EventQueue::FLUSH_HOOK, PipelineFixture::contact_read( self::GUEST, $unsubscribed ) );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function guest_rows(): array {
		global $wpdb;
		$table = $wpdb->prefix . StockAlertGuests::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id", ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function guest_request_rows(): array {
		return $this->queue_rows( StockAlertEmail::EVENT_GUEST_REQUEST );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function email_rows(): array {
		return $this->queue_rows( StockAlertEmail::EVENT_TYPE );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function queue_rows( string $event_type ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s ORDER BY id", $event_type ),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	private function ingest_rows(): int {
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/** Move a time column of every guest row back by $seconds. */
	private function backdate( string $column, int $seconds ): void {
		global $wpdb;
		$table = $wpdb->prefix . StockAlertGuests::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET {$column} = %s", gmdate( 'Y-m-d H:i:s', time() - $seconds ) ) );
	}

	private function make_template(): int {
		$template = new \WC_Coupon();
		$template->set_props(
			array(
				'code'          => 'con515-guest-template-' . strtolower( wp_generate_password( 6, false ) ),
				'discount_type' => 'percent',
				'amount'        => '10',
			)
		);
		return (int) $template->save();
	}

	private function delete_coupons(): void {
		if ( $this->template_id <= 0 ) {
			return;
		}
		foreach ( get_posts(
			array(
				'post_type'   => 'shop_coupon',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => AutomationDiscount::META_GENERATED_FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => (string) $this->template_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		) as $coupon_id ) {
			wp_delete_post( (int) $coupon_id, true );
		}
		wp_delete_post( $this->template_id, true );
	}
}
