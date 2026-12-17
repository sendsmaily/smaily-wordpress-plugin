<?php
/**
 * Integration (CON-515): "Notify me when it's back" on a store with NO
 * Campaign Intelligence connection — the store sends the email itself
 * through its own Smaily automation. A signed-in, subscribed shopper asks
 * through the public route, the product comes back in stock, the Action
 * Scheduler job queues one `automation.stock_alert` row, and the main
 * flusher sends it to a faked Smaily — or sends nothing when Smaily does
 * not hold the shopper as subscribed, the store remembers an opt-out, the
 * product is sold out again, or the shopper bought it meanwhile. A guest
 * sees nothing and nothing is stored.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Smaily\AutomationConsent;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\StockAlertEmail;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use Smaily\Connect\Tests\Integration\Support\StockAlertRoute;

final class OwnStockAlertsTest extends TestCase {

	use StockAlertRoute;

	private const WORKFLOW = '5151';

	private PipelineFixture $fixture;

	private int $product_id = 0;

	private int $user_id = 0;

	/** @var array<int, string> The URLs the faked Smaily was asked. */
	private array $urls = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'WooCommerce not active.' );
		}
		EnvScrub::reset();
		NotificationManager::forget_smaily_account();
		$this->forget_clients();
		self::forget_transients();
		$_SERVER['REMOTE_ADDR'] = '198.51.100.37';
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		$this->fixture = new PipelineFixture();

		RestRequestHelper::login_as_admin();
		PipelineFixture::seed_credentials();
		$saved = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => array(
					'stockAlertOwnEnabled' => true,
					'automationMappings'   => array(
						array(
							'triggerType'       => StockAlertEmail::TRIGGER,
							'language'          => 'default',
							'accountKey'        => 'default',
							'workflowId'        => self::WORKFLOW,
							'isDefaultFallback' => true,
						),
					),
				),
			)
		);
		self::assertSame( 200, $saved->get_status() );
		self::assertSame( '1', get_option( StockAlerts::OPTION_OWN ) );
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		wp_set_current_user( 0 );

		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-515 sold out' );
		$product->set_regular_price( '12.00' );
		$product->set_sku( 'CON515-SKU' );
		$product->set_status( 'publish' );
		$product->set_stock_status( 'outofstock' );
		$this->product_id = (int) $product->save();
	}

	protected function tearDown(): void {
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		wp_set_current_user( 0 );
		as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array(), StockAlertEmail::AS_GROUP );
		if ( $this->product_id > 0 ) {
			$product = wc_get_product( $this->product_id );
			if ( $product ) {
				$product->delete( true );
			}
		}
		if ( $this->user_id > 0 ) {
			\WP_Session_Tokens::get_instance( $this->user_id )->destroy_all();
			( new StockAlertRequests() )->delete_for_user( $this->user_id );
		}
		$this->fixture->clean_up();
		$this->forget_clients();
		self::forget_transients();
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		NotificationManager::forget_smaily_account();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_subscribed_shopper_gets_one_email_through_the_stores_own_automation(): void {
		$this->ask();

		$this->restock();
		self::assertTrue( as_has_scheduled_action( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP ), 'The restock queues a job, never an email in the save.' );
		self::assertSame( array(), $this->email_rows() );

		$this->run_job();
		$this->run_job();
		self::assertCount( 1, $this->email_rows(), 'One email per request, however often the job runs.' );
		self::assertSame( StockAlertRequests::STATE_RESTOCKED, $this->request_state() );

		$posts = $this->flush( '0' );

		self::assertCount( 1, $posts );
		$body = $posts[0];
		self::assertSame( (int) self::WORKFLOW, $body['autoresponder'] );
		$address = $body['addresses'][0];
		self::assertSame( PipelineFixture::email_of( $this->user_id ), $address['email'] );
		self::assertSame( 'CON-515 sold out', $address['product_name_1'] );
		self::assertSame( 'CON515-SKU', $address['product_sku_1'] );
		self::assertSame( get_permalink( $this->product_id ), $address['product_url_1'] );
		self::assertSame( '', $address['product_image_url_1'] );
		self::assertSame( '12.00 ' . get_woocommerce_currency(), $address['product_price_1'] );
		self::assertSame( get_woocommerce_currency(), $address['currency'] );
		self::assertSame( untrailingslashit( home_url() ), $address['store_url'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $address['stock_alert_automation_at'] );
		self::assertSame( '', $address['stock_alert_coupon_code'], 'No discount code while its switch is off.' );
		self::assertSame( '', $address['stock_alert_coupon_expires_at'] );
		foreach ( $this->urls as $url ) {
			self::assertStringStartsWith( 'https://testsub.sendsmaily.net/', $url, 'The default account reads and sends.' );
		}
		self::assertSame( 'sent', $this->email_rows()[0]['status'] );
	}

	public function test_the_email_carries_a_single_use_discount_code_when_its_switch_is_on(): void {
		$template = new \WC_Coupon();
		$template->set_props(
			array(
				'code'          => 'con530-template-' . strtolower( wp_generate_password( 6, false ) ),
				'discount_type' => 'percent',
				'amount'        => '10',
			)
		);
		$template_id = (int) $template->save();
		try {
			RestRequestHelper::login_as_admin();
			$saved = RestRequestHelper::post(
				'/settings',
				array(
					'tab'  => 'woocommerce',
					'data' => array(
						'stockAlertOwnEnabled' => true,
						'automationDiscounts'  => array(
							StockAlertEmail::TRIGGER => array(
								'enabled'    => true,
								'templateId' => $template_id,
								'validDays'  => 5,
							),
						),
						'automationMappings'   => array(
							array(
								'triggerType'       => StockAlertEmail::TRIGGER,
								'language'          => 'default',
								'accountKey'        => 'default',
								'workflowId'        => self::WORKFLOW,
								'isDefaultFallback' => true,
							),
						),
					),
				)
			);
			self::assertSame( 200, $saved->get_status() );
			Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
			wp_set_current_user( 0 );

			$this->ask_and_restock();
			$posts = $this->flush( '0' );

			self::assertCount( 1, $posts );
			$address = $posts[0]['addresses'][0];
			$code    = (string) $address['stock_alert_coupon_code'];
			self::assertNotSame( '', $code );
			self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2}$/', (string) $address['stock_alert_coupon_expires_at'] );
			$coupon = new \WC_Coupon( $code );
			self::assertGreaterThan( 0, $coupon->get_id() );
			self::assertSame( (string) $template_id, (string) $coupon->get_meta( AutomationDiscount::META_GENERATED_FROM ) );
			self::assertSame( StockAlertEmail::TRIGGER, (string) $coupon->get_meta( AutomationDiscount::META_TRIGGER ) );
			self::assertSame( array( strtolower( PipelineFixture::email_of( $this->user_id ) ) ), $coupon->get_email_restrictions() );
			self::assertSame( 1, $coupon->get_usage_limit() );
		} finally {
			foreach ( get_posts(
				array(
					'post_type'   => 'shop_coupon',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'meta_key'    => AutomationDiscount::META_GENERATED_FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => (string) $template_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			) as $coupon_id ) {
				wp_delete_post( (int) $coupon_id, true );
			}
			wp_delete_post( $template_id, true );
		}
	}

	public function test_a_shopper_smaily_holds_as_unsubscribed_gets_nothing_and_the_request_is_removed(): void {
		$this->ask_and_restock();

		self::assertSame( array(), $this->flush( '1' ) );
		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
		self::assertNull( $this->request_state(), 'The store keeps no request it will not serve.' );
	}

	public function test_a_shopper_not_in_smaily_gets_nothing_and_the_request_is_removed(): void {
		$this->ask_and_restock();

		self::assertSame( array(), $this->flush( null ) );
		self::assertSame( AutomationConsent::REASON_NOT_SUBSCRIBED, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
		self::assertNull( $this->request_state() );
	}

	public function test_a_shopper_the_store_remembers_as_opted_out_gets_nothing(): void {
		$this->ask_and_restock();
		update_user_meta( $this->user_id, OptOutMemory::USER_META, time() );

		self::assertSame( array(), $this->flush( '0' ) );
		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
		self::assertNull( $this->request_state() );
	}

	public function test_a_product_sold_out_again_before_the_send_gets_no_email(): void {
		$this->ask_and_restock();
		$product = wc_get_product( $this->product_id );
		$product->set_stock_status( 'outofstock' );
		$product->save();

		self::assertSame( array(), $this->flush( '0' ) );
		self::assertSame( StockAlertEmail::REASON_UNAVAILABLE, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
	}

	public function test_a_shopper_who_bought_the_product_meanwhile_gets_no_email(): void {
		$this->ask();
		$this->backdate_request( HOUR_IN_SECONDS );
		$this->restock();
		$this->run_job();

		add_filter( 'pre_wp_mail', '__return_false' );
		$order = wc_create_order();
		$order->set_customer_id( $this->user_id );
		$order->add_product( wc_get_product( $this->product_id ), 1 );
		$order->set_status( 'processing' );
		$order->save();
		remove_filter( 'pre_wp_mail', '__return_false' );
		try {
			self::assertSame( array(), $this->flush( '0' ) );
			self::assertSame( StockAlertEmail::REASON_BOUGHT, EventQueue::skip_reason( (string) $this->email_rows()[0]['last_response'] ) );
		} finally {
			$order->delete( true );
		}
	}

	public function test_a_guest_sees_nothing_and_a_guest_post_stores_nothing(): void {
		self::assertSame( '', $this->state()->get_data()['html'] );

		$answer = $this->post( array( 'email' => 'guest-515@example.test' ) );

		self::assertSame( 200, $answer->get_status() );
		self::assertStringContainsString( 'If this address is on our email list', (string) $answer->get_data()['html'], 'The same neutral answer.' );
		global $wpdb;
		$table = $wpdb->prefix . IngestQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		self::assertSame( 0, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ), 'Nothing queued for an engine.' );
	}

	public function test_without_a_workflow_no_button_shows(): void {
		RestRequestHelper::login_as_admin();
		RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => array(
					'stockAlertOwnEnabled' => true,
					'automationMappings'   => array(),
				),
			)
		);
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		wp_set_current_user( 0 );

		self::assertSame( 404, $this->state()->get_status() );
	}

	// --- helpers -----------------------------------------------------------

	/** A signed-in subscribed shopper asks through the public route. */
	private function ask(): void {
		$this->user_id = $this->fixture->make_customer( 'stock515' );
		update_user_meta( $this->user_id, ContactAudience::OPTIN_META, '1' );

		$captured = '';
		$capture  = static function ( $cookie ) use ( &$captured ): void {
			$captured = (string) $cookie;
		};
		add_action( 'set_logged_in_cookie', $capture );
		wp_set_auth_cookie( $this->user_id );
		remove_action( 'set_logged_in_cookie', $capture );
		$_COOKIE[ LOGGED_IN_COOKIE ] = $captured;

		self::assertStringContainsString( 'Notify me when it', (string) $this->state()->get_data()['html'] );
		$asked = $this->post( array() );
		self::assertStringContainsString( 'Cancel the alert', (string) $asked->get_data()['html'] );
		self::assertSame( StockAlertRequests::STATE_OPEN, $this->request_state() );
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	}

	private function ask_and_restock(): void {
		$this->ask();
		$this->restock();
		$this->run_job();
		self::assertCount( 1, $this->email_rows() );
	}

	private function restock(): void {
		$product = wc_get_product( $this->product_id );
		$product->set_stock_status( 'instock' );
		$product->save();
	}

	/** The job as Action Scheduler runs it; the queued copy is dropped. */
	private function run_job(): void {
		as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP );
		do_action( StockAlertEmail::RESTOCK_HOOK, $this->product_id );
	}

	/**
	 * Flush the Smaily queue through a faked Smaily: a contact read answers
	 * the shopper with this `is_unsubscribed`, or not found (null).
	 *
	 * @return array<int, array<string, mixed>> The automation POST bodies.
	 */
	private function flush( ?string $unsubscribed ): array {
		$contact = $unsubscribed === null
			? array(
				'code'    => 206,
				'message' => 'not found',
			)
			: array(
				'email'           => PipelineFixture::email_of( $this->user_id ),
				'is_unsubscribed' => $unsubscribed,
			);
		$read = static fn (): array => array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( $contact ),
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => '',
		);

		$posts = PipelineFixture::flush(
			EventQueue::FLUSH_HOOK,
			$read,
			function ( string $url ): void {
				$this->urls[] = $url;
			}
		);

		return array_values(
			array_filter(
				array_map( static fn ( $body ) => is_string( $body ) ? json_decode( $body, true ) : $body, $posts ),
				static fn ( $body ): bool => is_array( $body ) && isset( $body['autoresponder'] )
			)
		);
	}

	/** The shopper's request's state, null when there is no row. */
	private function request_state(): ?string {
		foreach ( ( new StockAlertRequests() )->all_for_user( $this->user_id ) as $row ) {
			if ( (int) $row['product_id'] === $this->product_id ) {
				return (string) $row['state'];
			}
		}
		return null;
	}

	private function backdate_request( int $seconds ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->prefix . StockAlertRequests::TABLE_SUFFIX,
			array( 'requested_at' => gmdate( 'Y-m-d H:i:s', time() - $seconds ) ),
			array( 'user_id' => $this->user_id )
		);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function email_rows(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s ORDER BY id", StockAlertEmail::EVENT_TYPE ),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/** Bootstrap keeps one Smaily client per account for the process. */
	private function forget_clients(): void {
		$bootstrap = \Smaily\Connect\Bootstrap::instance();
		$prop      = new \ReflectionProperty( $bootstrap, 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( $bootstrap, array() );
	}
}
