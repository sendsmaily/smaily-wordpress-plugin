<?php
/**
 * Integration: the extra order fields of the transactional emails (CON-501)
 * — the settings route that lists them from the shop's own recent checkout
 * orders, on the real order storage.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\REST\TransactionalOrderFieldsEndpoint;
use Smaily\Connect\Smaily\TransactionalOrderFields;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use WP_REST_Request;

final class TransactionalOrderFieldsTest extends TestCase {

	/** @var array<int, int> */
	private array $created_orders = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! function_exists( 'wc_create_order' ) ) {
			self::markTestSkipped( 'WooCommerce not active.' );
		}
		EnvScrub::reset();
		RestRequestHelper::login_as_admin();
		$this->delete_checkout_orders();
	}

	protected function tearDown(): void {
		foreach ( $this->created_orders as $order_id ) {
			// NOT wp_delete_post: a no-op for an order under HPOS.
			$order = wc_get_order( $order_id );
			if ( $order instanceof \WC_Order ) {
				$order->delete( true );
			}
		}
		$this->created_orders = array();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_the_route_lists_what_the_shops_checkout_orders_carry_and_nothing_secret(): void {
		$this->make_order( 'checkout', array( '_delivery_time' => '10:00–12:00', '_stripe_customer_id' => 'cus_SECRET1' ), 'Acme OÜ' );
		$this->make_order( 'store-api', array( '_delivery_time' => '14:00–16:00', 'parcel_lockers' => array( 'Tallinn', 'Tartu' ) ) );
		$this->make_order( 'admin', array( '_admin_only_field' => 'x' ) );

		$response = $this->get();
		self::assertSame( 200, $response->get_status() );
		$fields = $response->get_data()['fields'];

		self::assertSame( array( 'meta:_delivery_time', 'billing_company', 'meta:parcel_lockers' ), array_column( $fields, 'id' ) );
		self::assertSame( 'order_meta_delivery_time', $fields[0]['tag'] );
		self::assertSame( '14:00–16:00', $fields[0]['example'], 'The newest order that carries the field.' );
		self::assertSame( 2, $fields[0]['count'] );
		self::assertSame( 'Tallinn, Tartu', $fields[2]['example'] );
		self::assertSame( array( false, false, false ), array_column( $fields, 'ticked' ) );
		self::assertStringNotContainsString( 'cus_SECRET1', (string) wp_json_encode( $response->get_data() ), 'A secret value never reaches the admin.' );
	}

	public function test_only_the_last_50_checkout_orders_are_read(): void {
		$this->make_order( 'checkout', array( '_only_in_the_oldest' => 'old' ) );
		for ( $i = 0; $i < TransactionalOrderFields::SAMPLE_ORDERS; $i++ ) {
			$this->make_order( 'checkout', array( '_in_every_new_one' => 'new' ) );
		}

		$fields = $this->get()->get_data()['fields'];

		self::assertSame( array( 'meta:_in_every_new_one' ), array_column( $fields, 'id' ) );
		self::assertSame( 50, $fields[0]['count'] );
	}

	public function test_a_ticked_field_no_order_carries_is_listed_ticked(): void {
		update_option( TransactionalOrderFields::OPTION, array( 'meta:_gone' ) );
		$this->make_order( 'checkout', array( '_delivery_time' => '10:00' ) );

		$fields = $this->get()->get_data()['fields'];

		self::assertSame( array( 'meta:_gone', 'meta:_delivery_time' ), array_column( $fields, 'id' ) );
		self::assertSame( array( true, false ), array_column( $fields, 'ticked' ) );
		self::assertSame( 0, $fields[0]['count'] );
	}

	public function test_the_route_refuses_a_request_without_a_nonce_or_the_capability(): void {
		$request = new WP_REST_Request( 'GET', '/smaily-connect/v1' . TransactionalOrderFieldsEndpoint::ROUTE );
		self::assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );

		wp_set_current_user( 0 );
		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
		self::assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );
	}

	private function get(): \WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/smaily-connect/v1' . TransactionalOrderFieldsEndpoint::ROUTE );
		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	private function make_order( string $created_via, array $meta, string $billing_company = '' ): int {
		$order = wc_create_order();
		$order->set_created_via( $created_via );
		$order->set_billing_email( 'fields@example.test' );
		$order->set_billing_company( $billing_company );
		foreach ( $meta as $key => $value ) {
			$order->update_meta_data( $key, $value );
		}
		$order->set_status( 'processing' );
		$order_id = (int) $order->save();

		$this->created_orders[] = $order_id;
		return $order_id;
	}

	/**
	 * Checkout orders other tests left behind would join the sample; the
	 * suite's database is shared.
	 */
	private function delete_checkout_orders(): void {
		foreach ( TransactionalOrderFields::recent_orders() as $order ) {
			$order->delete( true );
		}
	}
}
