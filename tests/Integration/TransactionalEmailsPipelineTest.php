<?php
/**
 * Integration: transactional emails end to end (PRO-1504 Stage 2) — the
 * sync-first send via message/send.php, native-WC-email suppression, the
 * once-per-order-per-type meta guard, the queue-retry fallback on its own
 * flusher, and fail-open on a terminal Smaily rejection.
 *
 * The Smaily API is mocked at the pre_http_request seam — the same
 * established pattern CartPipelineTest uses for the marketing API. This is
 * NOT the rec-engine mock (message/send.php is the Smaily marketing API).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\DB\QueueJanitor;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\TransactionalFlusher;
use Smaily\Connect\Smaily\TransactionalGate;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\PaymentReminderQueue;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use Smaily\Connect\Wizard\EnvDetector;

final class TransactionalEmailsPipelineTest extends TestCase {

	/** @var array<int, int> */
	private array $created_orders = array();

	/** @var array<int, int> */
	private array $created_products = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! function_exists( 'wc_create_order' ) || ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'WooCommerce not active — transactional emails need WC_Order.' );
		}
		EnvScrub::reset();
		RestRequestHelper::login_as_admin();
	}

	protected function tearDown(): void {
		foreach ( $this->created_orders as $order_id ) {
			// NOT wp_delete_post: under HPOS orders live in wc_orders, so a
			// post-delete is a silent no-op and the order leaks across runs.
			$order = wc_get_order( $order_id );
			if ( $order instanceof \WC_Order ) {
				$order->delete( true );
			}
		}
		foreach ( $this->created_products as $product_id ) {
			wp_delete_post( $product_id, true );
		}
		$this->created_orders    = array();
		$this->created_products  = array();
		PaymentReminderQueue::forget();

		// Drop any Smaily client cached from this test's seeded credentials.
		$bootstrap = \Smaily\Connect\Bootstrap::instance();
		$prop      = new \ReflectionProperty( $bootstrap, 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( $bootstrap, array() );

		parent::tearDown();
	}

	// --- order confirmation once the order is paid (CON-500) -----------------

	/**
	 * @dataProvider store_checkout_hooks
	 */
	public function test_order_confirmation_waits_for_the_payment_and_carries_the_paid_order( string $created_via ): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'E2E Confirmation Product', 19.90 );
		$order_id = $this->make_checkout_order( 'buyer@example.test', $product, $created_via );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );

			self::assertSame( array(), $captured, 'Pressing "Place order" sends no confirmation: the order is not paid yet.' );
			self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );

			// The provider names the payment method when it takes the payment.
			$order = wc_get_order( $order_id );
			$order->set_payment_method( 'smaily-test-card' );
			$order->set_payment_method_title( 'Test card' );
			$order->save();
			$order->payment_complete( 'txn-con-500' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'Exactly one send-message POST, once the order is paid.' );
		self::assertStringContainsString( '/api/message/send.php', $captured[0]['url'] );
		self::assertSame( 4242, $captured[0]['body']['autoresponder_id'] );
		self::assertSame( array( 'buyer@example.test' ), $captured[0]['body']['to'] );
		self::assertSame( 'E2E Confirmation Product', $captured[0]['body']['context']['product_name_1'] );
		self::assertSame( '1', $captured[0]['body']['context']['product_quantity_1'] );
		self::assertSame( 'processing', $captured[0]['body']['context']['order_status_id'], 'The status the paid order holds.' );
		self::assertSame( 'Test card', $captured[0]['body']['context']['payment_method'] );
		self::assertSame( 'smaily-test-card', $captured[0]['body']['context']['payment_method_id'] );
		self::assertSame( '19.90', $captured[0]['body']['context']['order_total_raw'] );
		// CON-495: the common email parameters.
		self::assertSame( '19.90 ' . get_woocommerce_currency(), $captured[0]['body']['context']['order_total'] );
		self::assertSame( '19.90 ' . get_woocommerce_currency(), $captured[0]['body']['context']['product_price_1'] );
		self::assertSame( untrailingslashit( home_url() ), $captured[0]['body']['context']['store_url'] );
		self::assertArrayHasKey( 'store_name', $captured[0]['body']['context'] );
		self::assertSame( '', $captured[0]['body']['context']['over_10_products'] );

		$order = wc_get_order( $order_id );
		self::assertSame( TransactionalFlusher::META_STATUS_SENT, $order->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) ) );
	}

	public function test_an_order_paid_straight_to_completed_gets_one_confirmation(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Straight To Completed Product', 6.00 );
		$order_id = $this->make_checkout_order( 'completed@example.test', $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured );
		self::assertSame( 4242, $captured[0]['body']['autoresponder_id'] );
		self::assertSame( 'completed', $captured[0]['body']['context']['order_status_id'] );
	}

	public function test_an_order_that_is_never_paid_gets_no_confirmation(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Never Paid Product', 8.00 );
		$order_id = $this->make_checkout_order( 'neverpaid@example.test', $product, 'store-api' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			// The shopper leaves the bank link: the payment fails, then
			// WooCommerce cancels the unpaid order.
			wc_get_order( $order_id )->update_status( 'failed' );
			wc_get_order( $order_id )->update_status( 'cancelled' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), $captured );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );
		self::assertSame( '', wc_get_order( $order_id )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) ) );
	}

	public function test_an_on_hold_order_gets_its_confirmation_on_hold_and_none_when_paid_later(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Bank Transfer Product', 30.00 );
		$order_id = $this->make_checkout_order( 'banktransfer@example.test', $product, 'checkout' );
		$order    = wc_get_order( $order_id );
		$order->set_payment_method( 'bacs' );
		$order->set_payment_method_title( 'Direct bank transfer' );
		$order->save();

		$captured = array();
		$emails   = array();
		$stop     = $this->capture_woocommerce_emails( $emails );
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			// What the bank transfer gateway does at "Place order".
			wc_get_order( $order_id )->update_status( 'on-hold', 'Awaiting BACS payment.' );

			self::assertCount( 1, $captured, 'The confirmation goes out when the order is on hold.' );

			// The merchant sees the money arrive and marks the order paid.
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			$stop();
		}

		self::assertCount( 1, $captured, 'No second confirmation when the on-hold order is paid.' );
		self::assertSame( array(), self::confirmation_emails( $emails ), 'Neither WooCommerce\'s On hold nor its Processing email goes out beside it (CON-502).' );
		self::assertSame( 'on-hold', $captured[0]['body']['context']['order_status_id'], 'The values the order holds on hold.' );
		self::assertSame( 'Direct bank transfer', $captured[0]['body']['context']['payment_method'] );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );
	}

	public function test_a_payment_the_provider_confirms_after_the_shopper_left_gets_its_confirmation(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Webhook Paid Product', 14.00 );
		$order_id = $this->make_checkout_order( 'webhook@example.test', $product, 'store-api' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );

			// The shopper closed the browser, so no thank-you page is ever
			// shown and no cart or session takes part. The provider's
			// server-to-server notification loads the order by its id and
			// marks it paid.
			wc_get_order( $order_id )->payment_complete( 'txn-webhook' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured );
		self::assertSame( array( 'webhook@example.test' ), $captured[0]['body']['to'] );
	}

	public function test_an_order_moved_back_and_forth_gets_at_most_one_confirmation(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Back And Forth Product', 3.00 );
		$order_id = $this->make_checkout_order( 'backforth@example.test', $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->payment_complete();
			foreach ( array( 'pending', 'processing', 'on-hold', 'completed', 'processing', 'failed', 'processing' ) as $status ) {
				wc_get_order( $order_id )->update_status( $status );
			}
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );
	}

	public function test_an_order_confirmed_at_the_checkout_before_the_update_is_not_confirmed_again(): void {
		// An order placed under the old rule got its confirmation when the
		// shopper pressed "Place order": that send queued a row and marked
		// the order.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'In Flight Product', 5.00 );
		$order_id = $this->make_checkout_order( 'inflight@example.test', $product, 'checkout' );
		$order    = wc_get_order( $order_id );
		$order->update_meta_data( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ), TransactionalFlusher::META_STATUS_SENT );
		$order->save();
		( new EventQueue() )->enqueue( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION, (string) $order_id, array( 'to' => 'inflight@example.test' ) );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), $captured );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ), 'No second row.' );
	}

	/**
	 * @dataProvider orders_not_placed_at_the_checkout
	 */
	public function test_an_order_not_placed_at_the_checkout_gets_no_confirmation( string $created_via ): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Admin Order Product', 4.00 );
		$order_id = $this->make_checkout_order( 'admin-order@example.test', $product, $created_via );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), $captured );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function orders_not_placed_at_the_checkout(): array {
		return array(
			'made in wp-admin'      => array( 'admin' ),
			'made via the REST API' => array( 'rest-api' ),
		);
	}

	/**
	 * Pre-3.28.0 audit M1: the Smaily confirmation goes only to an order
	 * placed at the checkout, so only such an order loses WooCommerce's own
	 * On hold or Processing email — any other order keeps it.
	 *
	 * @dataProvider woocommerce_confirmation_by_where_the_order_was_placed
	 *
	 * @param array<int, string> $woocommerce_emails
	 */
	public function test_woocommerces_own_confirmation_goes_only_to_an_order_not_placed_at_the_checkout( string $created_via, string $status, int $smaily_sends, array $woocommerce_emails ): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Where Placed Product', 30.00 );
		$order_id = $this->make_checkout_order( 'where-placed@example.test', $product, $created_via );

		$captured = array();
		$emails   = array();
		$stop     = $this->capture_woocommerce_emails( $emails );
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->update_status( $status );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			$stop();
		}

		self::assertCount( $smaily_sends, $captured );
		self::assertSame( $woocommerce_emails, self::confirmation_emails( $emails ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: int, 3: array<int, string>}>
	 */
	public static function woocommerce_confirmation_by_where_the_order_was_placed(): array {
		return array(
			'wp-admin order on hold'       => array( 'admin', 'on-hold', 0, array( 'customer_on_hold_order' ) ),
			'wp-admin order processing'    => array( 'admin', 'processing', 0, array( 'customer_processing_order' ) ),
			'REST API order on hold'       => array( 'rest-api', 'on-hold', 0, array( 'customer_on_hold_order' ) ),
			'REST API order processing'    => array( 'rest-api', 'processing', 0, array( 'customer_processing_order' ) ),
			'checkout order on hold'       => array( 'checkout', 'on-hold', 1, array() ),
			'checkout order processing'    => array( 'checkout', 'processing', 1, array() ),
			'block checkout order on hold' => array( 'store-api', 'on-hold', 1, array() ),
		);
	}

	public function test_shipping_confirmation_sends_once_and_repeated_flips_do_not_resend(): void {
		$this->configure( array( 'shipping_confirmation' => '5151' ) );

		$product  = $this->make_product( 'E2E Shipping Product', 9.00 );
		$order_id = $this->make_order( 'ship@example.test', $product );
		$order    = wc_get_order( $order_id );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );

			// A later flip away and back into the shipped set must not re-send —
			// the once-per-order-per-type meta guard.
			$order->update_status( 'on-hold' );
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'Only the FIRST transition into a shipped status sends.' );
		self::assertSame( 5151, $captured[0]['body']['autoresponder_id'] );
	}

	public function test_ticked_order_fields_go_out_under_their_merge_tags_and_a_missing_one_empty(): void {
		// CON-501: ticked in the settings, saved through the real route.
		$this->configure(
			array( 'shipping_confirmation' => '5151' ),
			array( 'completed' ),
			array( 'transactionalOrderFields' => array( 'meta:_delivery_time', 'shipping_company', 'meta:_tracking_code' ) )
		);

		$order_id = $this->make_order( 'fields@example.test', $this->make_product( 'Order Fields Product', 5.00 ) );
		$order    = wc_get_order( $order_id );
		$order->update_meta_data( '_delivery_time', array( 'Mon', '10:00–12:00' ) );
		$order->set_shipping_company( 'Acme <OÜ>' );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'The email goes out although one ticked field is missing.' );
		$context = $captured[0]['body']['context'];
		self::assertSame( 'Mon, 10:00–12:00', $context['order_meta_delivery_time'] );
		self::assertSame( 'Acme &lt;OÜ&gt;', $context['order_shipping_company'] );
		self::assertSame( '', $context['order_meta_tracking_code'] );
	}

	public function test_the_confirmation_shows_every_fee_and_its_rows_add_up_to_the_total_whatever_the_stored_tax(): void {
		// CON-506 on a real WooCommerce order: two lines priced with tax
		// (10.00 each at 24 %, net stored unrounded), a deposit, free shipping
		// given as a negative fee, and a shipping line with tax — while the
		// order's stored tax lacks the shipping tax, as a fee or shipping
		// plugin left it in the pilot shop.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product = wc_get_product( $this->make_product( 'Fee Order Product', 10.00 ) );
		$order   = wc_create_order();
		$order->set_billing_email( 'fees@example.test' );
		$order->set_created_via( 'checkout' );
		foreach ( array( 'A', 'B' ) as $name ) {
			$line = new \WC_Order_Item_Product();
			$line->set_product( $product );
			$line->set_name( 'Fee Order Product ' . $name );
			$line->set_quantity( 1 );
			$line->set_subtotal( '8.06452' );
			$line->set_total( '8.06452' );
			$line->set_taxes( array( 'total' => array( 1 => '1.94' ), 'subtotal' => array( 1 => '1.94' ) ) );
			$order->add_item( $line );
		}
		foreach ( array( array( 'Pant & deposit', '0.10', '0.02' ), array( 'Free shipping', '-3.00', '-0.72' ) ) as $fee_data ) {
			$fee = new \WC_Order_Item_Fee();
			$fee->set_name( $fee_data[0] );
			$fee->set_total( $fee_data[1] );
			$fee->set_taxes( array( 'total' => array( 1 => $fee_data[2] ) ) );
			$order->add_item( $fee );
		}
		$shipping = new \WC_Order_Item_Shipping();
		$shipping->set_method_title( 'Courier' );
		$shipping->set_method_id( 'flat_rate' );
		$shipping->set_total( '3.00' );
		$shipping->set_taxes( array( 'total' => array( 1 => '0.72' ) ) );
		$order->add_item( $shipping );
		$order->set_shipping_total( '3.00' );
		$order->set_shipping_tax( '0' );
		$order->set_cart_tax( '3.18' );
		$order->set_total( '20.12' );
		$order->set_status( 'pending' );
		$order_id               = (int) $order->save();
		$this->created_orders[] = $order_id;
		self::assertSame( '3.18', (string) wc_get_order( $order_id )->get_total_tax(), 'The stored tax lacks the shipping tax.' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->payment_complete( 'txn-con-506' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured );
		$context  = $captured[0]['body']['context'];
		$currency = ' ' . get_woocommerce_currency();
		self::assertSame( '20.12', $context['order_total_raw'] );
		self::assertSame( '20.00', $context['order_subtotal_raw'], 'Each line is rounded to the charged 10.00 before the lines are added.' );
		self::assertSame( '3.72', $context['order_shipping_raw'], 'The shipping line with its tax; the negative fee is not netted into it.' );
		self::assertSame( '3.90', $context['order_tax_raw'], 'The taxes of the lines, fees and shipping: 3.88 + 0.02 − 0.72 + 0.72.' );
		self::assertSame( 'Pant &amp; deposit', $context['order_fee_name_1'] );
		self::assertSame( '0.12' . $currency, $context['order_fee_1'] );
		self::assertSame( 'Free shipping', $context['order_fee_name_2'] );
		self::assertSame( '-3.72' . $currency, $context['order_fee_2'] );
		self::assertSame( '', $context['order_fee_name_3'] );
		self::assertSame( '', $context['order_fee_10'] );
		self::assertSame( '-3.60' . $currency, $context['order_fees_total'] );
		self::assertSame( '', $context['over_10_fees'] );
		$cents = static fn ( string $amount ): int => (int) round( (float) $amount * 100 );
		self::assertSame(
			$cents( $context['order_total_raw'] ),
			$cents( $context['order_subtotal_raw'] ) + $cents( $context['order_fees_total'] ) + $cents( $context['order_shipping_raw'] ),
			'order_subtotal + order_fees_total + order_shipping = order_total.'
		);
	}

	public function test_a_completed_order_sends_the_shipping_confirmation_at_once_and_the_follow_up_after_the_delay(): void {
		// PRO-4095: one transition into `completed` does both — the shipping
		// confirmation goes out now, the follow-up waits its 3 days.
		$this->configure_follow_up( 3 );

		$product  = $this->make_product( 'Follow-up Product', 11.00 );
		$order_id = $this->make_order( 'follow@example.test', $product );
		$order    = wc_get_order( $order_id );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$before = time();
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'Only the shipping confirmation goes out now.' );
		self::assertSame( 5151, $captured[0]['body']['autoresponder_id'] );

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertNotNull( $row );
		self::assertSame( 'pending', $row['status'] );
		$due = strtotime( (string) $row['next_retry_at'] . ' UTC' );
		self::assertGreaterThanOrEqual( $before + 3 * DAY_IN_SECONDS, $due );
		self::assertLessThanOrEqual( time() + 3 * DAY_IN_SECONDS, $due );

		$listed = $this->listed_row( (int) $row['id'], 'pending' );
		self::assertSame( (string) $row['next_retry_at'], $listed['scheduled_for'], 'The Event Log shows when it will be sent.' );

		// Not due yet: the transactional flusher's pass leaves it waiting.
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}
		self::assertCount( 1, $captured );
		self::assertSame( 'pending', $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP )['status'] );

		// Once the delay has passed, the next pass sends it.
		$this->make_due( (int) $row['id'] );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 2, $captured );
		self::assertSame( 6161, $captured[1]['body']['autoresponder_id'] );
		self::assertSame( array( 'follow@example.test' ), $captured[1]['body']['to'] );
		self::assertSame( 'Follow-up Product', $captured[1]['body']['context']['product_name_1'], 'The merge tags are built when it falls due.' );
		self::assertSame( 'sent', $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP )['status'] );
		self::assertSame( TransactionalFlusher::META_STATUS_SENT, wc_get_order( $order_id )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_FOLLOW_UP ) ) );
	}

	public function test_a_follow_up_sent_after_a_60_day_delay_shows_its_send_time_and_outlives_the_next_cleanup(): void {
		// CON-169: the row was queued 60 days before it went out. Once sent,
		// the Event Log, "Last sent" and the janitor's 30-day retention must
		// all read the send, not the day it was queued.
		$this->configure_follow_up( 60 );

		$product  = $this->make_product( 'Late Product', 9.00 );
		$order_id = $this->make_order( 'late@example.test', $product );
		$order    = wc_get_order( $order_id );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );

			// The 60 days pass.
			$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
			$this->backdate_queue_row( (int) $row['id'], 60 * DAY_IN_SECONDS );
			$this->make_due( (int) $row['id'] );

			$before = gmdate( 'Y-m-d H:i:s' );
			do_action( TransactionalFlusher::FLUSH_HOOK );
			$after = gmdate( 'Y-m-d H:i:s' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( 6161, $captured[1]['body']['autoresponder_id'], 'The follow-up went out.' );

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertSame( 'sent', $row['status'] );
		self::assertGreaterThanOrEqual( $before, $row['created_at'], 'The row shows when it was sent, not when it was queued.' );
		self::assertLessThanOrEqual( $after, $row['created_at'] );
		self::assertSame( $row['created_at'], $this->listed_row( (int) $row['id'], 'sent' )['created_at'], 'The Event Log lists it at its send time.' );

		$status = ( new EnvDetector() )->saved_settings()['transactionalStatus'];
		self::assertSame( $row['created_at'], $status[ TransactionalGate::TRIGGER_FOLLOW_UP ]['lastSentAt'], '"Last sent" is the day it was sent.' );

		( new QueueJanitor() )->run();
		self::assertNotNull( $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP ), 'A follow-up sent today is kept for the normal retention.' );
	}

	public function test_a_refused_follow_up_row_shows_when_it_failed(): void {
		$this->configure_follow_up();

		$product = $this->make_product( 'Refused Product', 4.00 );
		$order   = wc_get_order( $this->make_order( 'refused@example.test', $product ) );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		$this->backdate_queue_row( (int) $row['id'], 7 * DAY_IN_SECONDS );
		$this->make_due( (int) $row['id'] );

		$refuse = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $refuse, 10, 3 );
		try {
			$before = gmdate( 'Y-m-d H:i:s' );
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $refuse, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertSame( 'failed', $row['status'] );
		self::assertGreaterThanOrEqual( $before, $row['created_at'], 'The row shows when the send failed, not when it was queued.' );
	}

	public function test_a_waiting_follow_up_keeps_its_scheduled_time_and_goes_out_when_due(): void {
		$this->configure_follow_up( 3 );

		$product = $this->make_product( 'Waiting Product', 7.00 );
		$order   = wc_get_order( $this->make_order( 'waiting@example.test', $product ) );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$queued = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		$id     = (int) $queued['id'];

		// Not due yet: a pass leaves it waiting, its times untouched.
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}
		$waiting = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertSame( 'pending', $waiting['status'] );
		self::assertSame( $queued['created_at'], $waiting['created_at'] );
		self::assertSame( $queued['next_retry_at'], $waiting['next_retry_at'] );
		self::assertSame( $queued['next_retry_at'], $this->listed_row( $id, 'pending' )['scheduled_for'] );

		// Due, but Smaily answers 5xx: it waits for the next pass and keeps the time it was queued.
		$this->make_due( $id );
		$fail = $this->fake_transport_with_code( 500, 500 );
		add_filter( 'pre_http_request', $fail, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fail, 10 );
		}
		$retried = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertSame( 'pending', $retried['status'] );
		self::assertSame( $queued['created_at'], $retried['created_at'] );

		// The next pass sends it.
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}
		self::assertSame( 6161, end( $captured )['body']['autoresponder_id'] );
		self::assertSame( 'sent', $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP )['status'] );
	}

	public function test_an_order_that_already_had_its_follow_up_gets_no_second_one(): void {
		$this->configure_follow_up();

		$product = $this->make_product( 'Once Product', 6.00 );
		$order   = wc_get_order( $this->make_order( 'once@example.test', $product ) );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
			$order->update_status( 'processing' );
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP ) );
	}

	/**
	 * @dataProvider follow_up_cancelled_meanwhile
	 */
	public function test_a_follow_up_whose_order_changed_meanwhile_is_skipped_with_the_reason( string $status_at_due, string $reason ): void {
		$this->configure_follow_up();

		$product = $this->make_product( 'Changed Product', 6.00 );
		$order   = wc_get_order( $this->make_order( 'changed@example.test', $product ) );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
			$order->update_status( $status_at_due );

			$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
			$this->backdate_queue_row( (int) $row['id'], 7 * DAY_IN_SECONDS );
			$this->make_due( (int) $row['id'] );
			$before = gmdate( 'Y-m-d H:i:s' );
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$sends = array_filter( $captured, static fn ( $c ) => ( $c['body']['autoresponder_id'] ?? 0 ) === 6161 );
		self::assertSame( array(), $sends, 'The follow-up is not sent.' );

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_FOLLOW_UP );
		self::assertSame( 'sent', $row['status'], 'Finished — nothing retries it.' );
		self::assertGreaterThanOrEqual( $before, $row['created_at'], 'The row shows when it was skipped (CON-169).' );
		self::assertNull( $row['sent_payload'] );
		// A skipped row reads "skipped" and is left out of the Sent filter (PRO-4098).
		$listed = $this->listed_row( (int) $row['id'], '' );
		self::assertTrue( $listed['skipped'] );
		self::assertArrayNotHasKey( (int) $row['id'], RestRequestHelper::listed_smaily_events( 'sent' ) );
		self::assertSame( $reason, $listed['skip_reason'], 'The Event Log says why.' );
		self::assertFalse( $listed['can_send_again'] );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function follow_up_cancelled_meanwhile(): array {
		return array(
			'cancelled'          => array( 'cancelled', TransactionalFlusher::REASON_ORDER_CLOSED ),
			'refunded'           => array( 'refunded', TransactionalFlusher::REASON_ORDER_CLOSED ),
			'no longer counting' => array( 'processing', TransactionalFlusher::REASON_STATUS_NOT_COUNTING ),
		);
	}

	// --- payment reminder (CON-328) -------------------------------------------

	/**
	 * @dataProvider store_checkout_hooks
	 */
	public function test_an_order_still_unpaid_when_the_wait_ends_gets_exactly_one_reminder( string $created_via ): void {
		$this->configure_payment_reminder( 20 );

		$product  = $this->make_product( 'Unpaid Product', 9.00 );
		$order_id = $this->make_checkout_order( 'unpaid@example.test', $product, $created_via );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$before = time();
			if ( $created_via === 'store-api' ) {
				$this->fire_block_checkout_order_processed( $order_id );
			} else {
				$this->fire_checkout_order_processed( $order_id );
			}

			// The wait is held in Action Scheduler: no Event Log row yet.
			self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ), 'Nothing in the Event Log while the shopper may still pay.' );
			$waiting = PaymentReminderQueue::pending();
			self::assertCount( 1, $waiting );
			self::assertSame( array( $order_id ), array_values( $waiting[0]->get_args() ), 'The action carries the order id only.' );
			$at = $waiting[0]->get_schedule()->get_date()->getTimestamp();
			self::assertGreaterThanOrEqual( $before + 20 * MINUTE_IN_SECONDS, $at );
			self::assertLessThanOrEqual( time() + 20 * MINUTE_IN_SECONDS, $at );

			// The payment page's own failure moves the order to failed: still one wait.
			wc_get_order( $order_id )->update_status( 'failed' );
			self::assertCount( 1, PaymentReminderQueue::pending() );

			// The wait ends: the order is still unpaid, so its row is queued, due now.
			self::assertSame( 1, PaymentReminderQueue::run_all() );
			self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ) );
			self::assertSame( array(), $captured, 'The flusher sends it, not the action.' );

			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'One reminder, from the transactional account.' );
		self::assertStringContainsString( 'txsub', $captured[0]['url'] );
		self::assertSame( 8181, $captured[0]['body']['autoresponder_id'] );
		self::assertSame( array( 'unpaid@example.test' ), $captured[0]['body']['to'] );
		self::assertSame( wc_get_order( $order_id )->get_checkout_payment_url(), $captured[0]['body']['context']['payment_url'] );
		self::assertSame( 'Unpaid Product', $captured[0]['body']['context']['product_name_1'] );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ) );
		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER );
		self::assertSame( 'sent', $row['status'] );
		self::assertNotEmpty( $row['sent_payload'], 'The Event Log shows the request that went out (F3-44).' );
		self::assertSame( TransactionalFlusher::META_STATUS_SENT, wc_get_order( $order_id )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_PAYMENT_REMINDER ) ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function store_checkout_hooks(): array {
		return array(
			'classic checkout' => array( 'checkout' ),
			'block checkout'   => array( 'store-api' ),
		);
	}

	/**
	 * @dataProvider orders_that_stopped_waiting_for_payment
	 */
	public function test_an_order_that_stopped_waiting_for_payment_leaves_no_event_log_row( string $status_at_the_end ): void {
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'Settled Product', 9.00 );
		$order_id = $this->make_checkout_order( 'settled@example.test', $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->fire_checkout_order_processed( $order_id );
			// Paid at the bank, or set on hold / to processing by the gateway, or cancelled.
			wc_get_order( $order_id )->update_status( $status_at_the_end );

			self::assertSame( 1, PaymentReminderQueue::run_all() );
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), $captured, 'No reminder is sent.' );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ), 'No Event Log row.' );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function orders_that_stopped_waiting_for_payment(): array {
		return array(
			'paid'                    => array( 'processing' ),
			'on hold'                 => array( 'on-hold' ),
			'cancelled'               => array( 'cancelled' ),
			'completed'               => array( 'completed' ),
		);
	}

	/**
	 * @dataProvider orders_never_reminded
	 */
	public function test_an_order_made_in_wp_admin_or_paid_offline_starts_no_wait( string $created_via, string $payment_method ): void {
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'No Wait Product', 9.00 );
		$order_id = $this->make_checkout_order( 'no-wait@example.test', $product, $created_via );
		$order    = wc_get_order( $order_id );
		$order->set_payment_method( $payment_method );
		$order->save();

		$this->fire_checkout_order_processed( $order_id );
		wc_get_order( $order_id )->update_status( 'failed' );

		self::assertSame( array(), PaymentReminderQueue::pending() );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function orders_never_reminded(): array {
		return array(
			'made in wp-admin' => array( 'admin', 'everypay' ),
			'bank transfer'    => array( 'checkout', 'bacs' ),
			'cash on delivery' => array( 'checkout', 'cod' ),
		);
	}

	public function test_a_fresh_checkout_order_the_gateway_fails_starts_one_wait(): void {
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'Gateway Failed Product', 9.00 );
		$order_id = $this->make_checkout_order( 'gateway-failed@example.test', $product, 'checkout' );

		// The gateway's own change: not manual.
		wc_get_order( $order_id )->update_status( 'failed', 'Payment declined.' );

		self::assertCount( 1, PaymentReminderQueue::pending() );
	}

	/**
	 * Audit L3: a change into failed made by a person in wp-admin (WooCommerce
	 * marks it manual — the edit screen and the bulk edit), or one to an
	 * order created over a day ago, starts no wait.
	 *
	 * @dataProvider failed_changes_never_reminded
	 */
	public function test_a_change_into_failed_by_staff_or_of_an_old_order_starts_no_wait( int $age_seconds, bool $manual ): void {
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'Tidied Up Product', 9.00 );
		$order_id = $this->make_checkout_order( 'tidied-up@example.test', $product, 'checkout' );
		$order    = wc_get_order( $order_id );
		$order->set_date_created( time() - $age_seconds );
		$order->save();

		wc_get_order( $order_id )->update_status( 'failed', $manual ? 'Order status changed by bulk edit:' : 'Payment declined.', $manual );

		self::assertSame( array(), PaymentReminderQueue::pending() );
		self::assertSame( '', wc_get_order( $order_id )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_PAYMENT_REMINDER ) ) );
	}

	/**
	 * @return array<string, array{0: int, 1: bool}>
	 */
	public static function failed_changes_never_reminded(): array {
		return array(
			'old order, bulk-marked failed in wp-admin' => array( 30 * DAY_IN_SECONDS, true ),
			'fresh order, marked failed in wp-admin'    => array( 0, true ),
			'old order, failed by the gateway'          => array( 2 * DAY_IN_SECONDS, false ),
		);
	}

	public function test_an_erasure_cancels_the_orders_waiting_payment_reminder(): void {
		// Audit L2: WooCommerce keeps the order's address on erasure by default.
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'Erased Product', 9.00 );
		$order_id = $this->make_checkout_order( 'erased-unpaid@example.test', $product, 'checkout' );
		$this->fire_checkout_order_processed( $order_id );
		self::assertCount( 1, PaymentReminderQueue::pending() );

		$settings = new RecEngineSettings();
		$result   = ( new GdprHandler(
			$settings,
			static function (): Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			new EventQueue(),
			new IngestQueue()
		) )->erase( 'erased-unpaid@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame( array(), PaymentReminderQueue::pending() );
		self::assertSame( 0, PaymentReminderQueue::run_all() );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ) );
	}

	public function test_a_switched_off_payment_reminder_starts_no_wait_and_leaves_no_row(): void {
		$this->configure_payment_reminder();
		update_option( 'smly_plus_payment_reminder_enabled', false );

		$product  = $this->make_product( 'Off Product', 9.00 );
		$order_id = $this->make_checkout_order( 'off@example.test', $product, 'checkout' );
		$this->fire_checkout_order_processed( $order_id );

		self::assertSame( array(), PaymentReminderQueue::pending() );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER ) );
	}

	public function test_a_reminder_without_a_workflow_when_the_wait_ends_says_why_in_the_event_log(): void {
		$this->configure_payment_reminder();

		$product  = $this->make_product( 'No Workflow Product', 9.00 );
		$order_id = $this->make_checkout_order( 'no-workflow@example.test', $product, 'checkout' );
		$this->fire_checkout_order_processed( $order_id );

		// The merchant removes the reminder's workflow during the wait.
		$this->configure(
			array( 'order_confirmation' => '4242' ),
			array( 'completed' ),
			array(
				'orderConfirmationEnabled' => false,
				'paymentReminderEnabled'   => true,
			)
		);
		PaymentReminderQueue::run_all();

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_PAYMENT_REMINDER );
		self::assertNotNull( $row, 'Like the other transactional emails, a reminder that cannot go out says why.' );
		$listed = $this->listed_row( (int) $row['id'], '' );
		self::assertTrue( $listed['skipped'] );
		self::assertSame( TransactionalGate::REASON_NO_WORKFLOW, $listed['skip_reason'] );
	}

	public function test_placing_the_order_withdraws_the_cart_reminder_so_the_shopper_never_gets_both(): void {
		// The cart reminder covers the cart, the payment reminder the placed
		// order: placing the order withdraws a cart reminder still waiting
		// (PRO-1723), while the payment reminder's wait starts for the order.
		update_option( 'smly_plus_setup_completed', true );
		$this->configure_payment_reminder();
		\Smaily\Connect\Integrations\WooCommerce\HookHandler::reset_seen();

		$queue    = new EventQueue();
		$cart_row = $queue->enqueue( 'automation.abandoned_cart', 'cart:both', array( 'email' => 'both-reminders@example.test' ) );
		$product  = $this->make_product( 'Both Reminders Product', 9.00 );
		$order_id = $this->make_checkout_order( 'both-reminders@example.test', $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->fire_checkout_order_processed( $order_id );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			\Smaily\Connect\Integrations\WooCommerce\HookHandler::reset_seen();
		}

		$cart = $this->queue_row( 'automation.abandoned_cart' );
		self::assertSame( $cart_row, (int) $cart['id'] );
		self::assertSame( 'sent', $cart['status'], 'The cart reminder no longer waits to go out.' );
		self::assertTrue( EventQueue::is_cancelled_response( (string) $cart['last_response'] ), 'It was withdrawn, never sent.' );
		self::assertCount( 1, PaymentReminderQueue::pending(), 'The payment reminder waits instead.' );
	}

	public function test_native_processing_order_email_suppressed_only_while_the_gate_holds(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		// Real WC_Email::is_enabled() calls this filter as
		// apply_filters( 'woocommerce_email_enabled_{id}', bool, $order, $email ) —
		// match that shape so any other real listener (e.g. WC core's own
		// POS suppression filter) doesn't choke on a missing arg.
		$product = $this->make_product( 'Suppression Product', 4.00 );
		$order   = wc_get_order( $this->make_checkout_order( 'suppress@example.test', $product, 'checkout' ) );

		self::assertFalse(
			apply_filters( 'woocommerce_email_enabled_customer_processing_order', true, $order, null ),
			'The gate is open (toggle on, mapping present, credentials complete) → suppressed.'
		);
		self::assertFalse( apply_filters( 'woocommerce_email_enabled_customer_on_hold_order', true, $order, null ), 'The On hold email too (CON-502).' );

		update_option( 'smly_plus_transactional_emails_enabled', false );

		self::assertTrue(
			apply_filters( 'woocommerce_email_enabled_customer_processing_order', true, $order, null ),
			'Toggling the master switch off must instantly restore the native email — zero behavior change.'
		);
		self::assertTrue( apply_filters( 'woocommerce_email_enabled_customer_on_hold_order', true, $order, null ) );
	}

	public function test_everything_off_is_zero_behavior_change(): void {
		// No configure() call — every transactional option is at its default
		// (off), matching a fresh install.
		$product  = $this->make_product( 'Untouched Product', 5.00 );
		$order_id = $this->make_checkout_order( 'off@example.test', $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), $captured, 'No transactional send attempted.' );
		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ) );
		self::assertTrue( apply_filters( 'woocommerce_email_enabled_customer_processing_order', true, wc_get_order( $order_id ), null ) );
	}

	public function test_a_shipped_order_with_no_workflow_leaves_a_skipped_row_and_keeps_its_attempt(): void {
		// PRO-4091: shipping confirmation switched on, no workflow chosen.
		// The order reaches a ticked status — nothing goes out, and the
		// Event Log says why, holding the order id and nothing personal.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product = $this->make_product( 'Skipped Product', 9.00 );
		$order   = wc_get_order( $this->make_order( 'skipped@example.test', $product ) );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( array(), array_filter( $captured, static fn ( $c ) => strpos( (string) $c['url'], 'message/send' ) !== false ), 'Nothing is sent.' );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION ) );
		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
		self::assertSame( (string) $order->get_id(), $row['entity_id'] );
		self::assertSame( 'sent', $row['status'], 'Finished — no flusher drains it.' );
		self::assertSame( '[]', $row['payload'] );
		self::assertNull( $row['sent_payload'] );
		self::assertSame( array( 'outcome' => 'skipped', 'reason' => TransactionalGate::REASON_NO_WORKFLOW ), json_decode( (string) $row['last_response'], true ) );
		self::assertStringNotContainsString( 'skipped@example.test', (string) wp_json_encode( $row ), 'No email address in the row.' );

		// A skipped row reads "skipped" and is left out of the Sent filter (PRO-4098).
		$listed = $this->listed_row( (int) $row['id'], '' );
		self::assertTrue( $listed['skipped'] );
		self::assertArrayNotHasKey( (int) $row['id'], RestRequestHelper::listed_smaily_events( 'sent' ) );
		self::assertSame( TransactionalGate::REASON_NO_WORKFLOW, $listed['skip_reason'] );
		self::assertFalse( $listed['can_send_again'], 'Nothing reached the shopper, so there is nothing to send again.' );

		self::assertSame(
			'',
			wc_get_order( $order->get_id() )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_SHIPPING_CONFIRMATION ) ),
			'The skip burns no attempt.'
		);

		// Once the merchant picks a workflow, the next flip into the ticked
		// status sends — the order still had its one attempt.
		$this->configure( array( 'order_confirmation' => '4242', 'shipping_confirmation' => '5151' ) );
		$order = wc_get_order( $order->get_id() );
		$order->update_status( 'processing' );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertSame( 'sent', $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION )['status'] );
		self::assertNotNull( $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION )['sent_payload'] );
	}

	public function test_a_switched_off_shipping_confirmation_leaves_no_row(): void {
		// A store that doesn't use the email gets no row per order.
		$product = $this->make_product( 'Off Product', 9.00 );
		$order   = wc_get_order( $this->make_order( 'off-ship@example.test', $product ) );
		$order->update_status( 'completed' );

		self::assertSame( 0, $this->queue_count( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION ) );
	}

	public function test_terminal_smaily_rejection_marks_the_row_failed_and_fails_open(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Terminal Product', 12.00 );
		$order_id = $this->make_checkout_order( 'terminal@example.test', $product, 'checkout' );

		$fake = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'failed', $row['status'], 'A non-101 body code is deterministic — mark_failed, not an eternal retry.' );
		self::assertStringStartsWith( 'permanent_envelope_203: ', (string) $row['last_error'] );

		$order = wc_get_order( $order_id );
		self::assertSame(
			TransactionalFlusher::META_STATUS_FAILED_OPEN,
			$order->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) ),
			'Fail-open decision recorded on the order — the WC mailer trigger itself is unit-covered.'
		);
	}

	public function test_an_on_hold_order_whose_confirmation_fails_gets_only_the_woocommerce_on_hold_email(): void {
		// CON-502: the fallback used to send WooCommerce's "Processing order"
		// email to a bank-transfer shopper who has not paid yet. WooCommerce's
		// own On hold email is held back at the status change and sent once
		// as the fallback.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Failed On Hold Product', 30.00 );
		$order_id = $this->make_checkout_order( 'failed-on-hold@example.test', $product, 'checkout' );
		$order    = wc_get_order( $order_id );
		$order->set_payment_method( 'bacs' );
		$order->save();

		$emails = array();
		$stop   = $this->capture_woocommerce_emails( $emails );
		$fake   = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->update_status( 'on-hold', 'Awaiting BACS payment.' );

			// The merchant sees the money arrive and marks the order paid.
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			$stop();
		}

		self::assertSame( 'failed', $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION )['status'] );
		self::assertSame(
			TransactionalFlusher::META_STATUS_FAILED_OPEN,
			wc_get_order( $order_id )->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) )
		);
		self::assertSame(
			array( 'customer_on_hold_order' ),
			self::confirmation_emails( $emails ),
			'One confirmation: WooCommerce\'s own On hold email, never the Processing one.'
		);
	}

	public function test_with_the_confirmation_off_an_on_hold_order_gets_woocommerces_own_on_hold_email(): void {
		// No configure() call: the gate is closed, so nothing is held back.
		$product  = $this->make_product( 'Gate Closed On Hold Product', 30.00 );
		$order_id = $this->make_checkout_order( 'closed-on-hold@example.test', $product, 'checkout' );

		$emails = array();
		$stop   = $this->capture_woocommerce_emails( $emails );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->update_status( 'on-hold', 'Awaiting BACS payment.' );
		} finally {
			$stop();
		}

		self::assertSame( array( 'customer_on_hold_order' ), self::confirmation_emails( $emails ) );
	}

	/**
	 * @dataProvider paid_statuses
	 */
	public function test_a_paid_order_whose_confirmation_fails_gets_one_woocommerce_processing_email( string $status ): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Failed Paid Product', 30.00 );
		$order_id = $this->make_checkout_order( 'failed-paid@example.test', $product, 'checkout' );

		$emails = array();
		$stop   = $this->capture_woocommerce_emails( $emails );
		$fake   = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$this->place_order( $order_id );
			wc_get_order( $order_id )->update_status( $status );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			$stop();
		}

		self::assertSame( 'failed', $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION )['status'] );
		self::assertSame( array( 'customer_processing_order' ), self::confirmation_emails( $emails ) );
	}

	/** @return array<string, array{0: string}> */
	public static function paid_statuses(): array {
		return array(
			'processing' => array( 'processing' ),
			'completed'  => array( 'completed' ),
		);
	}

	public function test_transient_failure_lands_in_the_queue_and_only_its_own_flusher_drains_it(): void {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Retry Product', 8.00 );
		$order_id = $this->make_checkout_order( 'retry@example.test', $product, 'checkout' );

		$fake_5xx = $this->fake_transport_with_code( 500, 500 );
		add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake_5xx, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'pending', $row['status'], 'A 5xx is transient — the row stays pending for the dedicated retry flusher.' );

		// The MAIN flusher must never touch it (event-type scoping).
		$fake_ok = $this->fake_transport_with_code( 101, 200 );
		add_filter( 'pre_http_request', $fake_ok, 10, 3 );
		try {
			do_action( EventQueue::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake_ok, 10 );
		}
		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertSame( 'pending', $row['status'], 'The main flusher excludes transactional.* event types.' );

		// TransactionalFlusher's OWN hook drains + retries it successfully.
		add_filter( 'pre_http_request', $fake_ok, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake_ok, 10 );
		}
		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertSame( 'sent', $row['status'] );
	}

	public function test_a_row_stuck_transient_past_the_retry_ceiling_fails_open_instead_of_retrying_forever(): void {
		// PRO-1519: a row that keeps hitting a transient failure (5xx) must
		// stop retrying once it's older than RETRY_CEILING_SECONDS and fail
		// open — the customer's native order-confirmation email, suppressed
		// the whole time this row is pending, must eventually re-fire rather
		// than wait on a Smaily outage that never ends.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'Ceiling Product', 5.00 );
		$order_id = $this->make_checkout_order( 'ceiling@example.test', $product, 'checkout' );

		$fake_5xx = $this->fake_transport_with_code( 500, 500 );
		add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake_5xx, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'pending', $row['status'], 'Still transient at this point — sanity check before backdating.' );

		// Simulate the row having sat in the queue past the ceiling (rather
		// than sleeping for real) by backdating its created_at directly.
		$this->backdate_queue_row( (int) $row['id'], TransactionalFlusher::RETRY_CEILING_SECONDS + 60 );

		$captured = array();
		$fake_5xx_again = $this->fake_transport_with_code( 500, 500 );
		add_filter( 'pre_http_request', $fake_5xx_again, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake_5xx_again, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertSame( 'failed', $row['status'], 'Past the ceiling — the next tick must terminal-fail instead of retrying again.' );
		self::assertStringContainsString( 'retry_ceiling_exceeded', (string) $row['last_error'] );

		$order = wc_get_order( $order_id );
		self::assertSame(
			TransactionalFlusher::META_STATUS_FAILED_OPEN,
			$order->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) ),
			'Fail-open must fire once the ceiling forces the terminal failure.'
		);
	}

	public function test_a_non_transactional_queue_row_ignores_the_retry_ceiling(): void {
		// PRO-1519 scoping: the ceiling is owned entirely by
		// TransactionalFlusher — a marketing-side row (drained by the main
		// Flusher, never by TransactionalFlusher) keeps the existing
		// unbounded-retry convention no matter how old it is.
		$this->seed_default_credentials();

		global $wpdb;

		$table = $wpdb->prefix . 'smly_plus_event_queue';
		$wpdb->insert(
			$table,
			array(
				'event_type' => 'contact.sync',
				'entity_id'  => 'ceiling-scope-test@example.test',
				'payload'    => wp_json_encode( array( 'email' => 'ceiling-scope-test@example.test' ) ),
				'created_at' => gmdate( 'Y-m-d H:i:s', time() - TransactionalFlusher::RETRY_CEILING_SECONDS - ( 10 * DAY_IN_SECONDS ) ),
				'attempts'   => 0,
				'status'     => 'pending',
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		$fake_5xx = $this->fake_transport_with_code( 500, 500 );
		add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
		try {
			do_action( EventQueue::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake_5xx, 10 );
		}

		$row = $this->queue_row( 'contact.sync' );
		self::assertNotNull( $row );
		self::assertSame( 'pending', $row['status'], 'The main Flusher has no retry ceiling — an ancient row is still just a normal transient retry.' );
		self::assertNotSame( 'retry_ceiling_exceeded', $row['last_error'] );
	}

	public function test_retry_is_refused_for_a_failed_row_the_woocommerce_email_already_covered(): void {
		// PRO-1733: this shipping confirmation replaced WC's own
		// customer_completed_order email, so its terminal failure re-fired
		// that email — the shopper HAS a confirmation and a retry would be
		// the second one. The route must refuse it and leave the row alone.
		$this->configure( array( 'shipping_confirmation' => '5151' ) );

		$product = $this->make_product( 'Refused Retry Product', 11.00 );
		$order   = wc_get_order( $this->make_order( 'refused@example.test', $product ) );
		$order->set_status( 'processing' );
		$order->save();

		$fake = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'failed', $row['status'] );

		$response = RestRequestHelper::post(
			'/events/retry',
			array(
				'source' => 'smaily',
				'id'     => (int) $row['id'],
			)
		);

		self::assertSame( 409, $response->get_status() );
		$data = $response->get_data();
		self::assertSame( 'transactional_retry_refused', $data['error'] );
		self::assertSame( 'wc_email_sent', $data['reason'] );
		self::assertStringContainsString( 'standard WooCommerce email', (string) $data['message'] );

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
		self::assertSame( 'failed', $row['status'], 'The refused row must not be re-queued.' );

		// The Event Log itself hides Retry for it — same guard, read side.
		$listed = $this->listed_row( (int) $row['id'] );
		self::assertSame( 'wc_email_sent', $listed['retry_refusal'] );

		// A bulk "Retry all failed" must not sneak it back in either.
		self::assertSame( 200, RestRequestHelper::post( '/events/retry', array( 'source' => 'smaily' ) )->get_status() );
		self::assertSame( 'failed', $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION )['status'] );
	}

	public function test_retry_re_attempts_a_merchant_status_shipping_confirmation_the_shopper_never_got(): void {
		// PRO-1733: WooCommerce has no native email for a merchant-defined
		// shipped status, so fail-open sent nothing — the shopper has no
		// confirmation at all. Retry must therefore be a real re-attempt:
		// the row is revived, its PRO-1519 hour starts over (without which
		// the next tick would terminal-fail it again), and its own flusher
		// drains it to the Smaily API.
		$this->configure( array( 'shipping_confirmation' => '5151' ), array( 'shipped' ) );

		$custom_status = static function ( array $statuses ): array {
			$statuses['wc-shipped'] = 'Shipped';
			return $statuses;
		};
		add_filter( 'wc_order_statuses', $custom_status );

		try {
			$product = $this->make_product( 'Custom Status Product', 21.00 );
			$order   = wc_get_order( $this->make_order( 'custom@example.test', $product ) );
			$order->set_status( 'processing' );
			$order->save();

			$fake_5xx = $this->fake_transport_with_code( 500, 500 );
			add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
			try {
				$order->update_status( 'shipped' );
			} finally {
				remove_filter( 'pre_http_request', $fake_5xx, 10 );
			}

			$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
			self::assertNotNull( $row, 'The custom shipped status must reach the transactional queue.' );
			self::assertSame( 'pending', $row['status'] );

			// Age it past the ceiling and let the next tick terminal-fail it —
			// the exact state a merchant finds in the Event Log.
			$this->backdate_queue_row( (int) $row['id'], TransactionalFlusher::RETRY_CEILING_SECONDS + 60 );
			add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
			try {
				do_action( TransactionalFlusher::FLUSH_HOOK );
			} finally {
				remove_filter( 'pre_http_request', $fake_5xx, 10 );
			}

			$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
			self::assertSame( 'failed', $row['status'] );
			self::assertStringContainsString( 'retry_ceiling_exceeded', (string) $row['last_error'] );
			self::assertSame( '', $this->listed_row( (int) $row['id'] )['retry_refusal'], 'Nothing was sent — the Event Log keeps Retry.' );

			$response = RestRequestHelper::post(
				'/events/retry',
				array(
					'source' => 'smaily',
					'id'     => (int) $row['id'],
				)
			);
			self::assertSame( 200, $response->get_status() );
			self::assertSame( 1, $response->get_data()['reset'] );

			$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
			self::assertSame( 'pending', $row['status'] );

			$captured = array();
			$fake_ok  = $this->fake_transport( $captured );
			add_filter( 'pre_http_request', $fake_ok, 10, 3 );
			try {
				do_action( TransactionalFlusher::FLUSH_HOOK );
			} finally {
				remove_filter( 'pre_http_request', $fake_ok, 10 );
			}

			self::assertCount( 1, $captured, 'The revived row must actually be re-sent, not aged out again.' );
			self::assertSame( 5151, $captured[0]['body']['autoresponder_id'] );
			self::assertSame( array( 'custom@example.test' ), $captured[0]['body']['to'] );
			self::assertSame( 'sent', $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION )['status'] );
		} finally {
			remove_filter( 'wc_order_statuses', $custom_status );
		}
	}

	public function test_a_shipped_status_whose_plugin_is_gone_still_counts_as_an_existing_order(): void {
		// PRO-2326: on legacy order storage the Event Log used to resolve
		// "does this order still exist?" through a status-filtered lookup, so
		// an order left on a merchant-defined shipped status whose plugin has
		// since been deactivated — the status is no longer registered — was
		// reported as gone and its Retry refused. That is precisely the row
		// PRO-1733 keeps Retry for: WooCommerce never had an email for that
		// status, so the shopper has no confirmation at all.
		$this->configure( array( 'shipping_confirmation' => '5151' ), array( 'shipped' ) );

		$custom_status = static function ( array $statuses ): array {
			$statuses['wc-shipped'] = 'Shipped';
			return $statuses;
		};
		add_filter( 'wc_order_statuses', $custom_status );

		$fake_5xx = $this->fake_transport_with_code( 500, 500 );
		$gone_id  = 0;
		$kept_row = 0;
		$gone_row = 0;

		try {
			$product = $this->make_product( 'Deactivated Status Product', 31.00 );

			foreach ( array( 'kept', 'gone' ) as $which ) {
				$order = wc_get_order( $this->make_order( $which . '@example.test', $product ) );
				$order->set_status( 'processing' );
				$order->save();

				add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
				try {
					$order->update_status( 'shipped' );
				} finally {
					remove_filter( 'pre_http_request', $fake_5xx, 10 );
				}

				$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
				self::assertNotNull( $row );
				$this->backdate_queue_row( (int) $row['id'], TransactionalFlusher::RETRY_CEILING_SECONDS + 60 );

				if ( $which === 'kept' ) {
					$kept_row = (int) $row['id'];
				} else {
					$gone_id  = $order->get_id();
					$gone_row = (int) $row['id'];
				}
			}

			// One tick past the ceiling terminal-fails both — the state a
			// merchant finds in the Event Log.
			add_filter( 'pre_http_request', $fake_5xx, 10, 3 );
			try {
				do_action( TransactionalFlusher::FLUSH_HOOK );
			} finally {
				remove_filter( 'pre_http_request', $fake_5xx, 10 );
			}
		} finally {
			// The status plugin is deactivated: nothing registers `wc-shipped`
			// any more, while both orders stay parked on it.
			remove_filter( 'wc_order_statuses', $custom_status );
		}

		// ...and one of the two orders is genuinely deleted.
		wc_get_order( $gone_id )->delete( true );

		$kept = $this->listed_row( $kept_row );
		self::assertSame( 'failed', $kept['status'] );
		self::assertSame( '', $kept['retry_refusal'], 'An order on an unregistered status still exists — Retry stays offered.' );
		self::assertSame( '', $kept['retry_refusal_message'] );

		$gone = $this->listed_row( $gone_row );
		self::assertSame( 'order_missing', $gone['retry_refusal'], 'A deleted order is still reported as gone.' );
		self::assertStringContainsString( 'no longer exists', (string) $gone['retry_refusal_message'] );

		$allowed = RestRequestHelper::post(
			'/events/retry',
			array(
				'source' => 'smaily',
				'id'     => $kept_row,
			)
		);
		self::assertSame( 200, $allowed->get_status() );
		self::assertSame( 1, $allowed->get_data()['reset'] );

		$refused = RestRequestHelper::post(
			'/events/retry',
			array(
				'source' => 'smaily',
				'id'     => $gone_row,
			)
		);
		self::assertSame( 409, $refused->get_status() );
		self::assertSame( 'order_missing', $refused->get_data()['reason'] );
	}

	public function test_send_again_queues_a_second_confirmation_the_status_path_would_never_send(): void {
		// PRO-2324 end to end: a shipping confirmation Smaily sent, then the
		// merchant's explicit "Send again" — a NEW row, a SECOND POST, and
		// the once-per-order guard untouched throughout.
		$this->configure( array( 'shipping_confirmation' => '5151' ) );

		$product = $this->make_product( 'Send Again Product', 25.00 );
		$order   = wc_get_order( $this->make_order( 'again@example.test', $product ) );
		$order->set_status( 'processing' );
		$order->save();

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			$order->update_status( 'completed' );

			// The guard the action deliberately steps around, pinned: moving
			// the order out of and back into the shipped status sends nothing.
			$order->update_status( 'on-hold' );
			$order->update_status( 'completed' );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 1, $captured, 'Status transitions stay once-per-order.' );

		$first = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
		self::assertNotNull( $first );
		self::assertSame( 'sent', $first['status'] );
		self::assertTrue(
			$this->listed_row( (int) $first['id'], 'sent' )['can_send_again'],
			'A confirmation Smaily sent must offer the action in the Event Log.'
		);

		$response = RestRequestHelper::post(
			'/events/resend',
			array(
				'source' => 'smaily',
				'id'     => (int) $first['id'],
			)
		);

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 1, $response->get_data()['queued'] );

		self::assertSame( 2, $this->queue_count( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION ), 'The log shows both sends.' );
		$second = $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION );
		self::assertNotSame( (int) $first['id'], (int) $second['id'] );
		self::assertSame( 'pending', $second['status'], 'It goes out on the flusher\'s next scheduled pass, not now.' );
		self::assertTrue(
			(bool) ( json_decode( (string) $second['payload'], true )[ TransactionalFlusher::PAYLOAD_KEY_RESEND ] ?? false ),
			'The new row records that a merchant asked for it.'
		);

		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		self::assertCount( 2, $captured, 'The second confirmation really reaches Smaily.' );
		self::assertSame( 5151, $captured[1]['body']['autoresponder_id'] );
		self::assertSame( array( 'again@example.test' ), $captured[1]['body']['to'] );
		self::assertSame( 'sent', $this->queue_row( TransactionalFlusher::EVENT_TYPE_SHIPPING_CONFIRMATION )['status'] );

		$order = wc_get_order( $order->get_id() );
		self::assertSame(
			TransactionalFlusher::META_STATUS_SENT,
			$order->get_meta( TransactionalFlusher::meta_key_for( TransactionalGate::TRIGGER_SHIPPING_CONFIRMATION ) ),
			'The once-per-order marker is where it was — the bypass was scoped to that one enqueue.'
		);
	}

	public function test_send_again_is_refused_for_a_row_smaily_never_sent(): void {
		// PRO-2324: the action is offered on — and accepted for — nothing but
		// a confirmation Smaily itself sent. A failed one keeps Retry.
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'No Send Again Product', 6.00 );
		$order_id = $this->make_checkout_order( 'nosendagain@example.test', $product, 'checkout' );

		$fake = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'failed', $row['status'] );
		self::assertFalse( $this->listed_row( (int) $row['id'] )['can_send_again'] );

		$response = RestRequestHelper::post(
			'/events/resend',
			array(
				'source' => 'smaily',
				'id'     => (int) $row['id'],
			)
		);

		self::assertSame( 409, $response->get_status() );
		self::assertSame( 'resend_not_available', $response->get_data()['error'] );
		// PRO-2369: the refusal has to reach the merchant as a sentence — the
		// admin banner has nothing else to show but this.
		self::assertStringContainsString( 'can no longer be sent again', (string) $response->get_data()['message'] );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ), 'Nothing was queued.' );
	}

	public function test_send_again_after_the_feature_was_switched_off_says_why_in_words(): void {
		// PRO-2369, the reported case: the confirmation went out, then the
		// merchant switched transactional emails off. "Send again" is refused
		// — and the banner must read as a reason, not "POST … → 409".
		$row = $this->send_first_confirmation( 'switchedoff@example.test' );

		$off = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => array(
					'orderConfirmationEnabled'    => false,
					'shippingConfirmationEnabled' => false,
					'automationMappings'          => array(),
				),
			)
		);
		self::assertSame( 200, $off->get_status() );

		$response = RestRequestHelper::post(
			'/events/resend',
			array(
				'source' => 'smaily',
				'id'     => (int) $row['id'],
			)
		);

		self::assertSame( 409, $response->get_status() );
		$data = $response->get_data();
		self::assertSame( 'transactional_sending_disabled', $data['error'] );
		self::assertStringContainsString( 'switched off', (string) $data['message'] );
		self::assertStringNotContainsString( '409', (string) $data['message'] );
		self::assertStringNotContainsString( '/events', (string) $data['message'] );
		self::assertSame( 1, $this->queue_count( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION ), 'A refusal queues nothing.' );
	}

	public function test_a_failed_second_confirmation_says_the_first_one_still_stands(): void {
		// PRO-2368: a re-send deliberately does NOT fail open — the customer
		// already has a confirmation. So when the re-send itself fails, the
		// Event Log must not tell the merchant WooCommerce covered it.
		$first = $this->send_first_confirmation( 'failedresend@example.test' );

		self::assertSame(
			200,
			RestRequestHelper::post(
				'/events/resend',
				array(
					'source' => 'smaily',
					'id'     => (int) $first['id'],
				)
			)->get_status()
		);

		// Smaily refuses the second one outright.
		$reject = $this->fake_transport_with_code( 203 );
		add_filter( 'pre_http_request', $reject, 10, 3 );
		try {
			do_action( TransactionalFlusher::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $reject, 10 );
		}

		$resent = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotSame( (int) $first['id'], (int) $resent['id'] );
		self::assertSame( 'failed', $resent['status'] );

		$listed = $this->listed_row( (int) $resent['id'] );
		self::assertSame( 'resend_failed', $listed['retry_refusal'] );
		self::assertStringContainsString( 'second confirmation could not be sent', (string) $listed['retry_refusal_message'] );
		self::assertStringContainsString( 'still stands', (string) $listed['retry_refusal_message'] );
		self::assertStringNotContainsString( 'WooCommerce', (string) $listed['retry_refusal_message'] );

		// The retry route says the same thing — one wording, both surfaces.
		$refused = RestRequestHelper::post(
			'/events/retry',
			array(
				'source' => 'smaily',
				'id'     => (int) $resent['id'],
			)
		);
		self::assertSame( 409, $refused->get_status() );
		self::assertSame( 'resend_failed', $refused->get_data()['reason'] );
		self::assertStringNotContainsString( 'WooCommerce', (string) $refused->get_data()['message'] );
	}

	// --- helpers -------------------------------------------------------------

	/**
	 * @param array<string, string> $mappings         trigger_type => workflow id.
	 * @param array<int, string>    $shipped_statuses The statuses a shipping
	 *                                                confirmation fires on.
	 * @param array<string, mixed>  $woocommerce_extra More WooCommerce-tab fields
	 *                                                (the follow-up email's, PRO-4095).
	 */
	private function configure( array $mappings, array $shipped_statuses = array( 'completed' ), array $woocommerce_extra = array() ): void {
		$rows = array();
		foreach ( $mappings as $trigger => $workflow_id ) {
			$rows[] = array(
				'triggerType'       => $trigger,
				'language'          => 'default',
				'accountKey'        => 'transactional',
				'workflowId'        => $workflow_id,
				'isDefaultFallback' => true,
			);
		}

		// PRO-1540 — the transactional account (toggle + credentials) is
		// persisted via the connection tab's payload now, alongside the main
		// account it's an optional capability on top of.
		$connection_response = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'connection',
				'data' => array(
					'smailyCredentials'          => array(
						'subdomain' => 'testsub',
						'username'  => 'tester',
						'password'  => 'test-password',
					),
					'transactionalEmailsEnabled' => true,
					'transactionalCredentials'   => array(
						'subdomain' => 'txsub',
						'username'  => 'txuser',
						'password'  => 'txpass',
					),
				),
			)
		);
		self::assertSame( 200, $connection_response->get_status() );

		$woocommerce_response = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => array_merge(
					array(
						'orderConfirmationEnabled'    => true,
						'shippingConfirmationEnabled' => true,
						'shippedOrderStatuses'        => $shipped_statuses,
						'automationMappings'          => $rows,
					),
					$woocommerce_extra
				),
			)
		);
		self::assertSame( 200, $woocommerce_response->get_status() );
	}

	private function make_product( string $name, float $price ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( (string) $price );
		$product->set_status( 'publish' );
		$product_id = $product->save();
		self::assertGreaterThan( 0, $product_id );
		$this->created_products[] = $product_id;
		return $product_id;
	}

	private function make_order( string $email, int $product_id ): int {
		$order = wc_create_order();
		$order->set_billing_email( $email );
		$order->add_product( wc_get_product( $product_id ), 1 );
		$order->calculate_totals();
		$order->set_status( 'pending' );
		$order_id = (int) $order->save();

		$this->created_orders[] = $order_id;
		return $order_id;
	}

	/**
	 * Fires the real 3-arg woocommerce_checkout_order_processed hook — WC's
	 * own shape ($order_id, $posted_data, $order). A bare 1-arg do_action()
	 * trips OTHER real listeners still registered on this hook (the legacy
	 * subscriber-sync callback) that declare all 3 params with no defaults.
	 */
	private function fire_checkout_order_processed( int $order_id ): void {
		do_action( 'woocommerce_checkout_order_processed', $order_id, array(), wc_get_order( $order_id ) );
	}

	/**
	 * Fires the real 1-arg woocommerce_store_api_checkout_order_processed
	 * hook — WC's own Store-API shape ($order), unlike the classic 3-arg hook.
	 */
	private function fire_block_checkout_order_processed( int $order_id ): void {
		do_action( 'woocommerce_store_api_checkout_order_processed', wc_get_order( $order_id ) );
	}

	/**
	 * The shopper presses "Place order": the checkout hook of the order's own
	 * checkout fires — the block one for a `store-api` order (CON-500).
	 */
	private function place_order( int $order_id ): void {
		if ( wc_get_order( $order_id )->get_created_via() === 'store-api' ) {
			$this->fire_block_checkout_order_processed( $order_id );
			return;
		}

		$this->fire_checkout_order_processed( $order_id );
	}

	/**
	 * A pre_http_request fake that captures every request and replies with
	 * Smaily {code:101} (success).
	 *
	 * @param array<int, array{url: string, body: array<string, mixed>}> $captured By-ref.
	 */
	private function fake_transport( array &$captured ): callable {
		return static function ( $pre, $args, $url ) use ( &$captured ) {
			$captured[] = array(
				'url'  => $url,
				'body' => json_decode( (string) ( $args['body'] ?? '{}' ), true ),
			);
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( array( 'code' => 101, 'message' => 'OK' ) ),
				'response' => array( 'code' => 200, 'message' => 'OK' ),
				'cookies'  => array(),
				'filename' => '',
			);
		};
	}

	/**
	 * A pre_http_request fake replying with a fixed Smaily body {code} at a
	 * fixed HTTP status.
	 */
	private function fake_transport_with_code( int $smaily_code, int $http_code = 200 ): callable {
		return static function ( $pre, $args, $url ) use ( $smaily_code, $http_code ) {
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode( array( 'code' => $smaily_code ) ),
				'response' => array( 'code' => $http_code, 'message' => 'OK' ),
				'cookies'  => array(),
				'filename' => '',
			);
		};
	}

	/**
	 * Records the id of every WooCommerce email sent until the returned
	 * callable is called, and keeps wp_mail from sending it.
	 *
	 * @param array<int, string> $sent By-ref.
	 */
	private function capture_woocommerce_emails( array &$sent ): callable {
		$record = static function ( $result, $id ) use ( &$sent ): void {
			$sent[] = (string) $id;
		};
		add_filter( 'pre_wp_mail', '__return_true' );
		add_action( 'woocommerce_email_sent', $record, 10, 2 );

		return static function () use ( $record ): void {
			remove_filter( 'pre_wp_mail', '__return_true' );
			remove_action( 'woocommerce_email_sent', $record, 10 );
		};
	}

	/**
	 * The order confirmations among $sent: WooCommerce's Processing order
	 * and Order on hold emails.
	 *
	 * @param array<int, string> $sent
	 *
	 * @return array<int, string>
	 */
	private static function confirmation_emails( array $sent ): array {
		return array_values( array_intersect( $sent, array( 'customer_processing_order', 'customer_on_hold_order' ) ) );
	}

	/** LEGACY_OPTION_KEY / "default" account credentials (Credentials::DEFAULT_ACCOUNT_KEY) — mirrors CartPipelineTest::seed_credentials(). */
	private function seed_default_credentials(): void {
		update_option(
			'smaily_connect_api_credentials',
			array(
				'subdomain' => 'testsub',
				'username'  => 'tester',
				'password'  => \Smaily_Connect\Includes\Cypher::encrypt( 'test-password' ),
			)
		);
	}

	/**
	 * A first order confirmation that really went out — where both "Send
	 * again" cases start: the feature mapped, an order placed, and Smaily
	 * accepting the send.
	 *
	 * @return array<string, mixed> The `sent` queue row.
	 */
	private function send_first_confirmation( string $email ): array {
		$this->configure( array( 'order_confirmation' => '4242' ) );

		$product  = $this->make_product( 'First Confirmation Product', 12.00 );
		$order_id = $this->make_checkout_order( $email, $product, 'checkout' );

		$captured = array();
		$fake     = $this->fake_transport( $captured );
		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			wc_get_order( $order_id )->payment_complete();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		$row = $this->queue_row( TransactionalFlusher::EVENT_TYPE_ORDER_CONFIRMATION );
		self::assertNotNull( $row );
		self::assertSame( 'sent', $row['status'], 'The first confirmation must really have gone out.' );

		return $row;
	}

	/**
	 * One row as the Event Log list renders it (PRO-1733 — retry_refusal is
	 * computed by the read model, not stored).
	 *
	 * @return array<string, mixed>
	 */
	private function listed_row( int $id, string $status = 'failed' ): array {
		$rows = RestRequestHelper::listed_smaily_events( $status );

		if ( ! isset( $rows[ $id ] ) ) {
			self::fail( sprintf( 'Row %d not in the event list.', $id ) );
		}

		return $rows[ $id ];
	}

	/** PRO-4095 test-only: make a waiting follow-up row due now, without waiting days. */
	private function make_due( int $id ): void {
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'smly_plus_event_queue',
			array( 'next_retry_at' => gmdate( 'Y-m-d H:i:s', time() - 60 ) ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Map and switch on the follow-up email (PRO-4095) beside the shipping
	 * confirmation, both on `completed`.
	 */
	private function configure_follow_up( int $delay_days = 7 ): void {
		$this->configure(
			array(
				'shipping_confirmation' => '5151',
				'follow_up'             => '6161',
			),
			array( 'completed' ),
			array(
				'followUpEnabled'       => true,
				'followUpOrderStatuses' => array( 'completed' ),
				'followUpDelayDays'     => $delay_days,
			)
		);
	}

	/**
	 * Map and switch on the payment reminder (CON-328) alone — the order
	 * confirmation stays off, so a checkout hook sends nothing at once.
	 */
	private function configure_payment_reminder( int $delay_minutes = 20 ): void {
		$this->configure(
			array( 'payment_reminder' => '8181' ),
			array( 'completed' ),
			array(
				'orderConfirmationEnabled'    => false,
				'paymentReminderEnabled'      => true,
				'paymentReminderDelayMinutes' => $delay_minutes,
			)
		);
	}

	/** An unpaid order placed the way $created_via says (`checkout`, `store-api`, `admin`). */
	private function make_checkout_order( string $email, int $product_id, string $created_via ): int {
		$order = wc_get_order( $this->make_order( $email, $product_id ) );
		$order->set_created_via( $created_via );
		$order->save();

		return $order->get_id();
	}

	/** PRO-1519 test-only: push a queue row's created_at back by $seconds without sleeping. */
	private function backdate_queue_row( int $id, int $seconds ): void {
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'smly_plus_event_queue',
			array( 'created_at' => gmdate( 'Y-m-d H:i:s', time() - $seconds ) ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	private function queue_count( string $event_type ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s",
				$event_type
			)
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function queue_row( string $event_type ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s ORDER BY id DESC LIMIT 1",
				$event_type
			),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}
}
