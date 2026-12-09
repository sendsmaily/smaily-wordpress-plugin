<?php
/**
 * Integration (CON-360): "Notify me when it's back" against the mock engine —
 * the public route, the queue and the §6c flush, the store's own copy, the
 * §12 gate, a 404 from §6c, the privacy export and erasure, the
 * retention prune and a restock closing the open requests (CON-516). A real
 * product page in a theme is human acceptance.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Constants;
use Smaily\Connect\Integrations\WooCommerce\StockAlertAccount;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;
use WP_REST_Request;
use WP_REST_Response;

final class RecEngineStockAlertsTest extends TestCase {

	private const GUEST = 'stock-guest@example.test';

	private static ?RecEngineMockServer $engine = null;

	private int $product_id = 0;

	private int $user_id = 0;

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		RecEngineMockServer::reset();
		self::forget_transients();
		$_SERVER['REMOTE_ADDR'] = '198.51.100.36';
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );

		// No endpoint map key: the fallback paths (a connection made before
		// the engine served `ingest_stock_alerts`).
		EnvSeed::connect(
			array(
				'engine_base_url' => self::$engine->base_url(),
				'endpoints'       => array(),
			)
		);
		update_option( StockAlerts::OPTION_ENABLED, '1' );
		self::$engine->set_automation_setup( StockAlerts::TRIGGER_KEY, array( 'setup_state' => 'live' ) );

		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-360 sold out' );
		$product->set_status( 'publish' );
		$product->set_stock_status( 'outofstock' );
		$this->product_id = (int) $product->save();
	}

	protected function tearDown(): void {
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		$_POST = array();
		wp_set_current_user( 0 );
		if ( $this->product_id > 0 ) {
			wp_delete_post( $this->product_id, true );
		}
		if ( $this->user_id > 0 ) {
			if ( ! function_exists( 'wp_delete_user' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}
			\WP_Session_Tokens::get_instance( $this->user_id )->destroy_all();
			wp_delete_user( $this->user_id );
		}
		delete_option( StockAlerts::OPTION_ENABLED );
		self::forget_transients();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_guest_request_reaches_the_engine_and_no_copy_of_the_address_is_kept(): void {
		$response = $this->post( array( 'email' => '  ' . self::GUEST . ' ' ) );

		self::assertSame( 200, $response->get_status() );
		self::assertStringContainsString( 'If this address is on our email list', (string) $response->get_data()['html'] );
		self::assertSame( array(), self::$engine->stock_alert_items(), 'The answer never waits for the engine.' );

		$this->flush();

		$items = self::$engine->stock_alert_items();
		self::assertCount( 1, $items );
		self::assertSame( 'guest', $items[0]['requester'] );
		self::assertSame( self::GUEST, $items[0]['customer_email'] );
		self::assertSame( 'woo-' . $this->product_id, $items[0]['sku'] );
		self::assertArrayNotHasKey( 'external_id', $items[0] );
		self::assertArrayNotHasKey( 'marketing_consent', $items[0] );
		self::assertSame( 0, $this->rows_naming( self::GUEST ), 'Deleted once the engine answered (not_subscribed).' );
	}

	public function test_every_guest_outcome_gets_the_same_answer(): void {
		self::$engine->set_automation_setup( StockAlerts::TRIGGER_KEY, array( 'setup_state' => 'live' ) );
		self::$engine->set_stock_alert_subscribed( array( 'subscribed@example.test' ) );

		$answers = array(
			$this->post( array( 'email' => 'subscribed@example.test' ) ),
			$this->post( array( 'email' => 'not-subscribed@example.test' ) ),
			$this->post( array( 'email' => 'nonsense' ) ),
			$this->post( array( 'email' => 'bot@example.test', 'website' => 'spam' ) ),
		);
		foreach ( $answers as $answer ) {
			self::assertSame( 200, $answer->get_status() );
			self::assertSame( $answers[0]->get_data(), $answer->get_data() );
		}

		$this->flush();

		self::assertSame( array( 'subscribed@example.test', 'not-subscribed@example.test' ), array_column( self::$engine->stock_alert_items(), 'customer_email' ), 'Neither the invalid address nor the bot was queued.' );
		self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_GUEST_REQUEST ), 'Both guest rows deleted after the answer.' );
	}

	public function test_a_logged_in_request_sends_the_customer_first_keeps_a_copy_and_can_be_cancelled(): void {
		$this->log_in( 'stock-shopper@example.test', true );

		$asked = $this->post( array() );
		self::assertStringContainsString( 'Cancel the alert', (string) $asked->get_data()['html'], 'The shopper sees their own state.' );
		self::assertStringContainsString( 'Cancel the alert', (string) $this->state()->get_data()['html'] );

		self::$engine->reset_request_count();
		$this->flush();

		self::assertSame( array( 'POST /api/v1/ingest/customers', 'POST /api/v1/ingest/stock-alerts' ), self::$engine->request_paths(), '§4 first: the engine refuses an unknown customer.' );
		$item = self::$engine->stock_alert_items()[0];
		self::assertSame( 'logged_in', $item['requester'] );
		self::assertSame( 'stock-shopper@example.test', $item['customer_email'] );
		self::assertSame( (string) $this->user_id, $item['external_id'] );
		self::assertTrue( $item['marketing_consent'] );
		self::assertSame( 'product_page', $item['source'] );
		self::assertSame( IngestQueue::STATUS_SENT, $this->last_row( StockAlertFlusher::EVENT_REQUEST )['status'], 'The engine stored it (no item error).' );
		self::assertTrue( ( new StockAlertRequests() )->is_open( $this->user_id, $this->product_id ) );

		$cancelled = $this->post( array( 'action' => 'cancel' ) );
		self::assertStringContainsString( 'Notify me when', (string) $cancelled->get_data()['html'] );
		$this->flush();

		$items = self::$engine->stock_alert_items();
		self::assertSame( 'cancel', $items[1]['action'] );
		self::assertSame( 'logged_in', $items[1]['requester'] );
		self::assertArrayHasKey( 'cancelled_at', $items[1] );
		self::assertFalse( ( new StockAlertRequests() )->is_open( $this->user_id, $this->product_id ) );
	}

	/**
	 * My Account → Stock alerts (3.30.0 audit CQ L4): the list shows only the
	 * shopper's own open requests, and a deleted product by a plain label.
	 */
	public function test_the_account_list_shows_only_the_shoppers_open_requests(): void {
		$this->log_in( 'stock-account@example.test', true );
		wp_set_current_user( $this->user_id );
		$cancelled = new \WC_Product_Simple();
		$cancelled->set_name( 'CON-360 cancelled one' );
		$cancelled->set_status( 'publish' );
		$cancelled_id = (int) $cancelled->save();
		$requests     = new StockAlertRequests();
		$at           = gmdate( 'Y-m-d H:i:s' );
		$requests->open( $this->user_id, $this->product_id, 'woo-' . $this->product_id, true, $at );
		$requests->open( $this->user_id, $cancelled_id, 'woo-' . $cancelled_id, true, $at );
		$requests->cancel( $this->user_id, $cancelled_id, $at );
		$requests->open( $this->user_id, 999999, 'woo-999999', true, $at );
		$requests->open( $this->user_id + 1000, $cancelled_id, 'woo-' . $cancelled_id, true, $at );

		try {
			ob_start();
			$this->account()->render();
			$html = (string) ob_get_clean();
		} finally {
			$requests->delete_for_user( $this->user_id + 1000 );
			wp_delete_post( $cancelled_id, true );
		}

		self::assertStringContainsString( 'CON-360 sold out', $html );
		self::assertStringContainsString( 'A product no longer in the shop', $html );
		self::assertStringNotContainsString( 'CON-360 cancelled one', $html, 'Neither the shopper\'s cancelled request nor another user\'s open one.' );
		self::assertSame( 2, substr_count( $html, 'name="_wpnonce"' ), 'A nonce in each cancel form.' );
	}

	public function test_an_account_cancel_with_a_valid_nonce_closes_the_request_and_queues_the_cancel(): void {
		$this->log_in( 'stock-account-cancel@example.test', true );
		wp_set_current_user( $this->user_id );
		( new StockAlertRequests() )->open( $this->user_id, $this->product_id, 'woo-' . $this->product_id, true, gmdate( 'Y-m-d H:i:s' ) );

		if ( WC()->session === null ) {
			wc_load_cart(); // The success notice needs WooCommerce's session.
		}

		$redirected = $this->account_post( wp_create_nonce( StockAlertAccount::ACTION ) );
		wc_clear_notices();

		self::assertTrue( $redirected, 'Back to the list.' );
		self::assertFalse( ( new StockAlertRequests() )->is_open( $this->user_id, $this->product_id ) );
		$row = $this->last_row( StockAlertFlusher::EVENT_CANCEL );
		self::assertSame( (string) $this->user_id, $row['entity_id'] );
		self::assertSame( StockAlerts::SOURCE_ACCOUNT, json_decode( (string) $row['payload'], true )['source'] );
	}

	public function test_an_account_cancel_with_a_bad_nonce_does_nothing(): void {
		$this->log_in( 'stock-account-nonce@example.test', true );
		wp_set_current_user( $this->user_id );
		( new StockAlertRequests() )->open( $this->user_id, $this->product_id, 'woo-' . $this->product_id, true, gmdate( 'Y-m-d H:i:s' ) );

		self::assertFalse( $this->account_post( 'not-a-nonce' ) );
		self::assertFalse( $this->account_post( '' ) );

		self::assertTrue( ( new StockAlertRequests() )->is_open( $this->user_id, $this->product_id ) );
		self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_CANCEL ) );
	}

	public function test_a_logged_in_shopper_without_marketing_consent_sees_no_button(): void {
		$this->log_in( 'stock-no-consent@example.test', false );

		self::assertSame( '', $this->state()->get_data()['html'] );
		self::assertSame( '', $this->post( array() )->get_data()['html'] );
		self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_REQUEST ) );
	}

	public function test_a_request_the_engine_did_not_store_is_not_shown_as_notified(): void {
		self::$engine->set_stock_alert_skip_reason( 'not_offered' );
		$this->log_in( 'stock-not-offered@example.test', true );

		$this->post( array() );
		$this->flush();

		self::assertFalse( ( new StockAlertRequests() )->is_open( $this->user_id, $this->product_id ) );
		self::assertStringContainsString( 'Notify me when', (string) $this->state()->get_data()['html'] );
	}

	public function test_no_button_while_the_back_in_stock_email_is_not_live(): void {
		self::$engine->set_automation_setup( StockAlerts::TRIGGER_KEY, array( 'setup_state' => 'test' ) );

		self::assertSame( '', $this->state()->get_data()['html'] );
	}

	public function test_a_404_from_the_engine_hides_the_button(): void {
		self::$engine->set_stock_alerts_off( true );
		self::assertNotSame( '', $this->state()->get_data()['html'], 'Shown before the engine answered 404.' );

		$this->post( array( 'email' => self::GUEST ) );
		$this->flush();

		self::assertSame( '', $this->state()->get_data()['html'] );
		self::assertSame( 0, $this->rows_naming( self::GUEST ) );
	}

	public function test_the_switch_off_answers_404(): void {
		update_option( StockAlerts::OPTION_ENABLED, '' );

		self::assertSame( 404, $this->state()->get_status() );
		self::assertSame( 404, $this->post( array( 'email' => self::GUEST ) )->get_status() );
	}

	public function test_the_privacy_export_and_erasure_cover_the_stores_copy(): void {
		$this->log_in( 'stock-erase@example.test', true );
		$this->post( array() );

		$export = $this->gdpr()->export( 'stock-erase@example.test' );
		$labels = array_column( $export['data'], 'group_label' );
		self::assertContains( 'Back-in-stock request', $labels );

		$this->gdpr()->erase( 'stock-erase@example.test' );

		self::assertSame( array(), ( new StockAlertRequests() )->all_for_user( $this->user_id ) );
		self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_REQUEST ), 'The waiting request is not sent after the erasure.' );
	}

	public function test_the_copy_follows_the_engines_retention(): void {
		$requests = new StockAlertRequests();
		$now      = time();
		$requests->open( 9001, 1, 'woo-1', true, gmdate( 'Y-m-d H:i:s', $now - 91 * DAY_IN_SECONDS ) );
		$requests->open( 9001, 2, 'woo-2', true, gmdate( 'Y-m-d H:i:s', $now - 89 * DAY_IN_SECONDS ) );
		$requests->open( 9001, 3, 'woo-3', true, gmdate( 'Y-m-d H:i:s', $now - 60 * DAY_IN_SECONDS ) );
		$requests->cancel( 9001, 3, gmdate( 'Y-m-d H:i:s', $now - 31 * DAY_IN_SECONDS ) );
		$requests->open( 9001, 4, 'woo-4', true, gmdate( 'Y-m-d H:i:s', $now - 60 * DAY_IN_SECONDS ) );
		$requests->cancel( 9001, 4, gmdate( 'Y-m-d H:i:s', $now - 29 * DAY_IN_SECONDS ) );

		$requests->prune( $now );

		$states = array_column( $requests->all_for_user( 9001 ), 'state', 'product_id' );
		self::assertSame(
			array(
				1 => StockAlertRequests::STATE_EXPIRED,
				2 => StockAlertRequests::STATE_OPEN,
				4 => StockAlertRequests::STATE_CANCELLED,
			),
			$states,
			'Open 90 days, closed kept 30 days.'
		);
		$requests->delete_for_user( 9001 );
	}

	public function test_a_product_or_variation_back_in_stock_closes_its_open_requests_and_sends_nothing(): void {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'CON-516 variable' );
		$parent->set_status( 'publish' );
		$parent_id = (int) $parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent_id );
		$variation->set_status( 'publish' );
		$variation->set_stock_status( 'outofstock' );
		$variation_id = (int) $variation->save();
		$other        = new \WC_Product_Simple();
		$other->set_name( 'CON-516 still sold out' );
		$other->set_status( 'publish' );
		$other->set_stock_status( 'outofstock' );
		$other_id = (int) $other->save();

		$requests = new StockAlertRequests();
		$at       = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		try {
			$requests->open( 9002, $this->product_id, 'woo-' . $this->product_id, true, $at );
			$requests->open( 9003, $this->product_id, 'woo-' . $this->product_id, true, $at );
			$requests->open( 9002, $variation_id, 'woo-' . $variation_id, true, $at );
			$requests->open( 9002, $other_id, 'woo-' . $other_id, true, $at );

			$simple = wc_get_product( $this->product_id );
			$simple->set_name( 'CON-516 renamed, still sold out' );
			$simple->save();
			self::assertSame( array( $this->product_id ), $requests->open_for_user( 9003 ), 'A save that keeps it out of stock leaves the request open.' );

			$simple->set_stock_status( 'instock' );
			$simple->save();
			$variation = wc_get_product( $variation_id );
			$variation->set_stock_status( 'onbackorder' );
			$variation->save();

			self::assertSame( array( $other_id ), $requests->open_for_user( 9002 ), 'Only the product that stays out of stock is still open.' );
			self::assertSame( array(), $requests->open_for_user( 9003 ) );
			$states = array_column( $requests->all_for_user( 9002 ), 'state', 'product_id' );
			self::assertSame( StockAlertRequests::STATE_RESTOCKED, $states[ $this->product_id ] );
			self::assertSame( StockAlertRequests::STATE_RESTOCKED, $states[ $variation_id ] );

			self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_CANCEL ), 'No §6c cancel is queued.' );
			self::assertSame( 0, $this->rows_of( StockAlertFlusher::EVENT_REQUEST ) );
			$this->flush();
			self::assertSame( array(), self::$engine->stock_alert_items(), 'Nothing reaches §6c.' );
		} finally {
			$requests->delete_for_user( 9002 );
			$requests->delete_for_user( 9003 );
			wc_get_product( $other_id )->delete( true );
			wc_get_product( $parent_id )->delete( true );
		}
	}

	// --- helpers -----------------------------------------------------------

	/**
	 * @param array<string, string> $fields
	 */
	private function post( array $fields ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/' . Constants::REST_NAMESPACE . '/stock-alert' );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		$request->set_body_params(
			$fields + array(
				'product' => (string) $this->product_id,
				'action'  => 'request',
				'website' => '',
			)
		);
		return rest_do_request( $request );
	}

	private function state(): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/' . Constants::REST_NAMESPACE . '/stock-alert' );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		$request->set_query_params( array( 'product' => (string) $this->product_id ) );
		return rest_do_request( $request );
	}

	private function account(): StockAlertAccount {
		return new StockAlertAccount( Bootstrap::instance()->stock_alerts(), new StockAlertRequests() );
	}

	/**
	 * Post My Account's cancel form for the product; true when the handler
	 * got as far as its redirect (stopped by an exception before its exit).
	 */
	private function account_post( string $nonce ): bool {
		$_POST = array(
			StockAlertAccount::FIELD => (string) $this->product_id,
			'_wpnonce'               => $nonce,
		);
		$stop  = static function (): void {
			throw new \RuntimeException( 'redirected' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			$this->account()->handle_post();
		} catch ( \RuntimeException $e ) {
			self::assertSame( 'redirected', $e->getMessage() );
			return true;
		} finally {
			remove_filter( 'wp_redirect', $stop );
			$_POST = array();
		}
		return false;
	}

	private function flush(): void {
		Bootstrap::instance()->stock_alert_flusher()->flush();
	}

	private function gdpr(): GdprHandler {
		$settings = new RecEngineSettings();
		return new GdprHandler(
			$settings,
			static function () use ( $settings ): Client {
				return new Client( $settings->api_key(), $settings->base_url(), $settings->endpoints(), 1, $settings );
			},
			new CartSessionStore(),
			new EventQueue(),
			new IngestQueue()
		);
	}

	/**
	 * A shopper with a real `logged_in` cookie, as the browser presents it.
	 * Consent: the store's record of it, `user_newsletter` (§6c rule 3).
	 */
	private function log_in( string $email, bool $consent ): void {
		$this->user_id = (int) wp_insert_user(
			array(
				'user_login' => 'con360-' . md5( $email ),
				'user_email' => $email,
				'user_pass'  => wp_generate_password(),
			)
		);
		update_user_meta( $this->user_id, ContactAudience::OPTIN_META, $consent ? '1' : '0' );

		$captured = '';
		$capture  = static function ( $cookie ) use ( &$captured ): void {
			$captured = (string) $cookie;
		};
		add_action( 'set_logged_in_cookie', $capture );
		wp_set_auth_cookie( $this->user_id );
		remove_action( 'set_logged_in_cookie', $capture );
		$_COOKIE[ LOGGED_IN_COOKIE ] = $captured;
	}

	/**
	 * The §12 cache, the 404 mark and the route's counters — transients,
	 * which EnvScrub does not sweep, and the counters outlive a run.
	 */
	private static function forget_transients(): void {
		global $wpdb;
		delete_transient( StockAlerts::LIVE_CACHE_KEY );
		delete_transient( StockAlerts::UNAVAILABLE_KEY );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '\\_transient\\_smly\\_stock\\_rl\\_%', '\\_transient\\_timeout\\_smly\\_stock\\_rl\\_%' ) );
		wp_cache_flush();
	}

	private function rows_of( string $event_type ): int {
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_type = %s", $event_type ) );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function last_row( string $event_type ): array {
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (array) $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE event_type = %s ORDER BY id DESC LIMIT 1", $event_type ), ARRAY_A );
	}

	/** Queue rows with the address in any column. */
	private function rows_naming( string $email ): int {
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		$like  = '%' . $wpdb->esc_like( $email ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE payload LIKE %s OR sent_payload LIKE %s OR last_response LIKE %s", $like, $like, $like ) );
	}
}
