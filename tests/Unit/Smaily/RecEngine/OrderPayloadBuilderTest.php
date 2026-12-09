<?php
/**
 * OrderPayloadBuilder tests — WC_Order → §5 wire object, the WC→enum status
 * mapping (on-hold→processing; pending/failed/draft/trash → not ingested;
 * custom statuses default THROUGH as `processing` — F3-42), line items, the
 * IsoDate `Z` datetime, attribution-from-meta, and the F2-10 omission policy.
 *
 * WC objects are PHPUnit mocks (the woocommerce-stubs are loaded), so the
 * method signatures match without hand-rolled shims.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\RecEngine\OrderPayloadBuilder;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class OrderPayloadBuilderTest extends TestCase {

	use StubsConnectionPrefix;

	/** @var array<string, mixed> The WooCommerce settings get_option() answers. */
	private array $options = array(
		'woocommerce_currency'           => 'EUR',
		'woocommerce_price_num_decimals' => '2',
	);

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->stub_connection_prefix( '' );
		Functions\when( 'get_option' )->alias(
			function ( $key, $fallback = false ) {
				return $this->options[ $key ] ?? $fallback;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/** A genuine engine-issued rec id shape (the engine validates it as a uuid). */
	private const REC_UUID = '11111111-2222-4333-8444-555555555555';

	public function test_build_maps_required_fields_and_event_id(): void {
		$order = $this->mock_order(
			array(
				'id'       => 12345,
				'email'    => 'Mari@Example.com',
				'status'   => 'completed',
				'currency' => 'EUR',
				'total'    => '67.50',
				'date'     => '2026-05-15 14:30:00',
				'items'    => array( $this->mock_item( 'ACA-1', 1, '22.99', '22.99' ) ),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'evt-order-1' );

		self::assertSame( 'evt-order-1', $payload['event_id'] );
		self::assertSame( '12345', $payload['external_order_id'] );
		self::assertSame( 'mari@example.com', $payload['customer_email'], 'Email is lowercased.' );
		self::assertSame( '2026-05-15T14:30:00Z', $payload['ordered_at'], 'IsoDate Z form (F3-21).' );
		self::assertSame( 67.50, $payload['total_amount'] );
		self::assertSame( 'EUR', $payload['currency'] );
		self::assertSame( 'completed', $payload['status'] );
		self::assertCount( 1, $payload['items'] );
	}

	/**
	 * @dataProvider status_cases
	 */
	public function test_map_status( string $wc_status, string $expected ): void {
		self::assertSame( $expected, ( new OrderPayloadBuilder() )->map_status( $wc_status ) );
	}

	/**
	 * @return array<int, array{0:string,1:string}>
	 */
	public function status_cases(): array {
		return array(
			array( 'completed', 'completed' ),
			array( 'processing', 'processing' ),
			array( 'on-hold', '' ),               // payment not captured → NOT a sale (F3-42, was processing)
			array( 'cancelled', 'cancelled' ),
			array( 'refunded', 'refunded' ),
			array( 'pending', '' ),               // not a confirmed purchase → skipped
			array( 'failed', '' ),
			array( 'checkout-draft', '' ),
			array( 'draft', '' ),                 // WP draft → not a sale
			array( 'auto-draft', '' ),            // order being created → not a sale
			array( 'trash', '' ),                 // trashed order → not a sale
			array( 'shipped', 'processing' ),     // custom status DEFAULTS THROUGH as a sale (F3-42)
			array( 'label-printed', 'processing' ), // the pilot's custom fulfilment status → a sale
			array( 'wc-shipped', 'processing' ),  // 'wc-' prefix normalised on a custom status too
			array( 'wc-completed', 'completed' ), // 'wc-' prefix normalised
		);
	}

	public function test_a_cancelled_order_that_was_never_paid_is_not_sent(): void {
		// CON-329: WooCommerce cancels an unpaid order (an unfinished online
		// payment, a bank transfer that never came) — the engine counts it
		// nowhere, so it is not sent at all.
		$order = $this->mock_order( array( 'status' => 'cancelled' ) );

		self::assertSame( '', $this->builder_with_payment( false )->engine_status( $order ) );
	}

	public function test_a_paid_order_that_was_cancelled_is_sent_as_cancelled(): void {
		$order = $this->mock_order( array( 'status' => 'cancelled' ) );

		self::assertSame( 'cancelled', $this->builder_with_payment( true )->engine_status( $order ) );
	}

	public function test_a_cancelled_order_once_sent_as_a_sale_without_a_payment_date_is_sent_as_cancelled(): void {
		// The audit's CQ-L1 (CON-329 addendum): a custom status reached from
		// pending, or a virtual order moved to Processing by hand, was sent as
		// a sale with no payment date — its cancellation must reach the engine.
		$order = $this->mock_order(
			array(
				'status' => 'cancelled',
				'meta'   => array( OrderPayloadBuilder::META_SENT_AS_SALE => '1' ),
			)
		);

		self::assertSame( 'cancelled', $this->builder_with_payment( false )->engine_status( $order ) );
	}

	/**
	 * @dataProvider sale_statuses
	 */
	public function test_an_unpaid_order_sent_as_a_sale_is_remembered( string $sent_status ): void {
		$builder = $this->builder_with_payment( false );

		$builder->remember_sent_as_sale( $this->mock_order( array( 'status' => 'label-printed' ) ), $sent_status );

		self::assertSame( 1, $builder->marked );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function sale_statuses(): array {
		return array(
			'processing' => array( 'processing' ),
			'completed'  => array( 'completed' ),
		);
	}

	/**
	 * @dataProvider not_a_sale_send
	 */
	public function test_a_send_that_is_not_a_sale_is_not_remembered( string $sent_status ): void {
		$builder = $this->builder_with_payment( false );

		$builder->remember_sent_as_sale( $this->mock_order( array( 'status' => $sent_status ) ), $sent_status );

		self::assertSame( 0, $builder->marked );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function not_a_sale_send(): array {
		return array(
			'cancelled' => array( 'cancelled' ),
			'refunded'  => array( 'refunded' ),
			'nothing'   => array( '' ),
		);
	}

	public function test_a_paid_order_needs_no_mark(): void {
		// The payment date already lets its cancellation through.
		$builder = $this->builder_with_payment( true );

		$builder->remember_sent_as_sale( $this->mock_order( array( 'status' => 'processing' ) ), 'processing' );

		self::assertSame( 0, $builder->marked );
	}

	public function test_an_order_already_marked_is_not_written_again(): void {
		$builder = $this->builder_with_payment( false );
		$order   = $this->mock_order(
			array(
				'status' => 'label-printed',
				'meta'   => array( OrderPayloadBuilder::META_SENT_AS_SALE => '1' ),
			)
		);

		$builder->remember_sent_as_sale( $order, 'processing' );

		self::assertSame( 0, $builder->marked );
	}

	/**
	 * @dataProvider other_statuses_without_payment
	 */
	public function test_the_payment_date_decides_only_for_a_cancelled_order( string $wc_status, string $expected ): void {
		// A custom status reached without processing has no payment date in
		// WooCommerce, and must still go through as a sale (F3-42).
		$order = $this->mock_order( array( 'status' => $wc_status ) );

		self::assertSame( $expected, $this->builder_with_payment( false )->engine_status( $order ) );
	}

	/**
	 * @return array<int, array{0:string,1:string}>
	 */
	public function other_statuses_without_payment(): array {
		return array(
			array( 'completed', 'completed' ),
			array( 'processing', 'processing' ),
			array( 'refunded', 'refunded' ),
			array( 'label-printed', 'processing' ),
			array( 'pending', '' ),
		);
	}

	public function test_currency_defaults_to_eur_when_empty(): void {
		$order = $this->mock_order( array( 'currency' => '', 'status' => 'processing' ) );

		self::assertSame( 'EUR', ( new OrderPayloadBuilder() )->build( $order, 'u' )['currency'] );
	}

	/**
	 * CON-422 (contract v1.36.1 §5 "One currency per store"): an order placed
	 * in USD on a EUR store goes out in EUR at the rate its plugin stored on
	 * it — here 1 EUR = 1.25 USD, read in each supported plugin's own shape.
	 *
	 * @dataProvider order_rate_meta
	 * @param array<string, mixed> $meta
	 */
	public function test_an_order_in_another_currency_is_sent_in_the_store_currency_at_its_own_rate( array $meta ): void {
		$payload = ( new OrderPayloadBuilder() )->build( $this->usd_order( $meta ), 'u' );

		self::assertSame( 'EUR', $payload['currency'] );
		self::assertSame( 40.0, $payload['total_amount'] );
		self::assertSame( 5.0, $payload['discount_amount'] );
		self::assertSame( 20.0, $payload['items'][0]['line_total'] );
		self::assertSame( 10.0, $payload['items'][0]['unit_price'] );
		self::assertSame( 5.0, $payload['items'][0]['discount_amount'] );
	}

	/**
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function order_rate_meta(): array {
		return array(
			'WooPayments' => array(
				array(
					'_wcpay_multi_currency_order_exchange_rate'    => '1.25',
					'_wcpay_multi_currency_order_default_currency' => 'EUR',
				),
			),
			'CURCY'       => array(
				array(
					'wmc_order_info' => array(
						'EUR' => array(
							'rate'    => '1',
							'is_main' => 1,
						),
						'USD' => array( 'rate' => '1.25' ),
					),
				),
			),
			'Aelia'       => array( array( '_base_currency_exchange_rate' => '0.8' ) ),
		);
	}

	/**
	 * An order in another currency with no usable rate is sent as charged, in
	 * its own currency (Erkki, CON-422) — never with a rate taken against
	 * another currency, or a rate that is no positive number.
	 *
	 * @dataProvider no_usable_rate
	 * @param array<string, mixed> $meta
	 */
	public function test_an_order_in_another_currency_without_a_usable_rate_is_sent_as_charged( array $meta ): void {
		$payload = ( new OrderPayloadBuilder() )->build( $this->usd_order( $meta ), 'u' );

		self::assertSame( 'USD', $payload['currency'] );
		self::assertSame( 50.0, $payload['total_amount'] );
		self::assertSame( 6.25, $payload['discount_amount'] );
		self::assertSame( 25.0, $payload['items'][0]['line_total'] );
	}

	/**
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function no_usable_rate(): array {
		return array(
			'no rate on the order'                 => array( array() ),
			'WooPayments rate against another one' => array(
				array(
					'_wcpay_multi_currency_order_exchange_rate'    => '1.25',
					'_wcpay_multi_currency_order_default_currency' => 'GBP',
				),
			),
			'CURCY main currency is another one'   => array(
				array(
					'wmc_order_info' => array(
						'GBP' => array(
							'rate'    => '1',
							'is_main' => 1,
						),
						'USD' => array( 'rate' => '1.25' ),
					),
				),
			),
			'CURCY without the order currency'     => array(
				array(
					'wmc_order_info' => array(
						'EUR' => array(
							'rate'    => '1',
							'is_main' => 1,
						),
					),
				),
			),
			'zero rate'                            => array( array( '_base_currency_exchange_rate' => '0' ) ),
			'negative rate'                        => array( array( '_base_currency_exchange_rate' => '-0.8' ) ),
			'not a number'                         => array( array( '_base_currency_exchange_rate' => 'abc' ) ),
			'a rate whose inverse is not finite'   => array(
				array(
					'_wcpay_multi_currency_order_exchange_rate'    => '1e-320',
					'_wcpay_multi_currency_order_default_currency' => 'EUR',
				),
			),
			'a rate above the plausible range'     => array( array( '_base_currency_exchange_rate' => '2e7' ) ),
			'a rate below the plausible range'     => array( array( '_base_currency_exchange_rate' => '5e-8' ) ),
			'an inverse above the plausible range' => array(
				array(
					'_wcpay_multi_currency_order_exchange_rate'    => '5e-8',
					'_wcpay_multi_currency_order_default_currency' => 'EUR',
				),
			),
		);
	}

	public function test_rates_at_the_edges_of_the_plausible_range_convert(): void {
		$payload = ( new OrderPayloadBuilder() )->build( $this->usd_order( array( '_base_currency_exchange_rate' => '1e7' ) ), 'u' );
		self::assertSame( 'EUR', $payload['currency'] );
		self::assertSame( 500000000.0, $payload['total_amount'] );

		$payload = ( new OrderPayloadBuilder() )->build( $this->usd_order( array( '_base_currency_exchange_rate' => '1e-7' ) ), 'u' );
		self::assertSame( 'EUR', $payload['currency'] );
	}

	/**
	 * A converted amount that overflows to INF would make the batch's JSON
	 * fail to encode: the order goes as charged instead (3.30.0 audit I5).
	 */
	public function test_an_order_whose_converted_amount_is_not_finite_is_sent_as_charged(): void {
		$order = $this->mock_order(
			array(
				'currency' => 'USD',
				'total'    => '1e305',
				'meta'     => array( '_base_currency_exchange_rate' => '1e6' ),
				'items'    => array( $this->mock_item( 'H1', 1, '1e305', '1e305', array( 'product_id' => 3 ) ) ),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertSame( 'USD', $payload['currency'] );
		self::assertSame( 1e305, $payload['total_amount'] );
		self::assertSame( 1e305, $payload['items'][0]['line_total'] );
		self::assertNotFalse( wp_json_encode( $payload ) );
	}

	public function test_an_order_in_the_store_currency_is_sent_as_charged_whatever_rate_it_carries(): void {
		$order = $this->mock_order(
			array(
				'currency'             => 'EUR',
				'total'                => '50.00',
				'total_discount_gross' => '6.25',
				'meta'                 => array( '_base_currency_exchange_rate' => '0.8' ),
				'items'                => array(
					$this->mock_item(
						'C1',
						2,
						'25.00',
						'20.00',
						array(
							'product_id'   => 3,
							'subtotal_tax' => '6.25',
							'total_tax'    => '5.00',
						)
					),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertSame( 'EUR', $payload['currency'] );
		self::assertSame( 50.0, $payload['total_amount'] );
		self::assertSame( 6.25, $payload['discount_amount'] );
		self::assertSame( 25.0, $payload['items'][0]['line_total'] );
	}

	public function test_converted_amounts_round_to_the_store_decimals_and_keep_the_sender_invariant(): void {
		// 1 EUR = 1.37 USD. Lines 10.01 + 33.33 + 7.77 USD, shipping 4.89 USD,
		// total 56.00 USD: each converted figure rounds to 2 decimals, so
		// Σ line_total + shipping lands within rounding of total_amount.
		$order = $this->mock_order(
			array(
				'currency' => 'USD',
				'total'    => '56.00',
				'meta'     => array( '_base_currency_exchange_rate' => (string) ( 1 / 1.37 ) ),
				'items'    => array(
					$this->mock_item( 'R1', 1, '10.01', '10.01', array( 'product_id' => 11 ) ),
					$this->mock_item( 'R2', 3, '33.33', '33.33', array( 'product_id' => 12 ) ),
					$this->mock_item( 'R3', 1, '7.77', '7.77', array( 'product_id' => 13 ) ),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertSame( 40.88, $payload['total_amount'], '56.00 / 1.37 = 40.875… → 40.88' );
		self::assertSame( array( 7.31, 24.33, 5.67 ), array_column( $payload['items'], 'line_total' ) );
		self::assertSame( 8.11, $payload['items'][1]['unit_price'], 'The converted line ÷ qty.' );
		$shipping = round( 4.89 / 1.37, 2 );
		self::assertEqualsWithDelta(
			$payload['total_amount'],
			array_sum( array_column( $payload['items'], 'line_total' ) ) + $shipping,
			0.02,
			'Sender invariant (§5) after conversion: Σ line_total + shipping ≈ total_amount.'
		);
	}

	public function test_a_store_with_no_price_decimals_rounds_converted_amounts_to_whole_units(): void {
		$this->options['woocommerce_currency']           = 'JPY';
		$this->options['woocommerce_price_num_decimals'] = '0';

		$payload = ( new OrderPayloadBuilder() )->build( $this->usd_order( array( '_base_currency_exchange_rate' => '151.237' ) ), 'u' );

		self::assertSame( 'JPY', $payload['currency'] );
		self::assertSame( 7562.0, $payload['total_amount'], '50.00 × 151.237 = 7561.85 → 7562' );
	}

	/**
	 * The fallback leaves a debug line with the order id and the two currency
	 * codes only. Its own process: DebugLog writes only under WP_DEBUG, a
	 * constant that would stay on for the rest of the suite.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_order_without_a_usable_rate_leaves_a_debug_line(): void {
		define( 'WP_DEBUG', true );
		if ( ! class_exists( \WC_Order::class ) ) {
			// The suite's WC_Order shims live in other test files, which this
			// process does not load; it dies with the process.
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- test shim.
			eval( 'class WC_Order { public function get_id() { return 0; } public function get_billing_email() { return ""; } public function get_status() { return ""; } public function get_currency() { return ""; } public function get_total() { return "0"; } public function get_total_discount( $ex_tax = true ) { return "0"; } public function get_items() { return array(); } public function get_date_created() { return null; } public function get_meta( $key = "", $single = true ) { return ""; } }' );
		}

		$log      = (string) tempnam( sys_get_temp_dir(), 'smly-log' );
		$previous = (string) ini_set( 'error_log', $log );
		$order    = $this->mock_order(
			array(
				'id'       => 42,
				'currency' => 'USD',
			)
		);
		try {
			( new OrderPayloadBuilder() )->build( $order, 'u' );
			$written = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $log );
		}

		self::assertStringContainsString( "order 42: placed in USD, the store currency is EUR and no exchange rate is stored on the order — sent in the order's currency", $written );
		self::assertStringNotContainsString( 'example.test', $written );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_implausible_rate_leaves_a_debug_line(): void {
		define( 'WP_DEBUG', true );
		if ( ! class_exists( \WC_Order::class ) ) {
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- test shim, as above.
			eval( 'class WC_Order { public function get_id() { return 0; } public function get_billing_email() { return ""; } public function get_status() { return ""; } public function get_currency() { return ""; } public function get_total() { return "0"; } public function get_total_discount( $ex_tax = true ) { return "0"; } public function get_items() { return array(); } public function get_date_created() { return null; } public function get_meta( $key = "", $single = true ) { return ""; } }' );
		}

		$log      = (string) tempnam( sys_get_temp_dir(), 'smly-log' );
		$previous = (string) ini_set( 'error_log', $log );
		try {
			$order = $this->mock_order(
				array(
					'id'       => 42,
					'currency' => 'USD',
					'meta'     => array( '_base_currency_exchange_rate' => '1e300' ),
				)
			);
			( new OrderPayloadBuilder() )->build( $order, 'u' );
			$written = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $log );
		}

		self::assertStringContainsString( "order 42: placed in USD, the store currency is EUR and the exchange rate stored on the order is outside the plausible range — sent in the order's currency", $written );
	}

	/**
	 * A USD order on the EUR store: total 50.00 USD, gross discount 6.25 USD,
	 * one line of 2 — gross subtotal 31.25, gross total 25.00 USD.
	 *
	 * @param array<string, mixed> $meta
	 */
	private function usd_order( array $meta ): \WC_Order {
		return $this->mock_order(
			array(
				'id'                   => 42,
				'currency'             => 'USD',
				'total'                => '50.00',
				'total_discount_gross' => '6.25',
				'meta'                 => $meta,
				'items'                => array(
					$this->mock_item(
						'FX',
						2,
						'25.00',
						'20.00',
						array(
							'product_id'   => 3,
							'subtotal_tax' => '6.25',
							'total_tax'    => '5.00',
						)
					),
				),
			)
		);
	}

	public function test_items_carry_gross_unit_price_line_total_and_per_line_discount(): void {
		// GROSS basis (v1.4.0 §5, PRO-1241): 24% VAT. Net subtotal 50.00
		// (+12.00 tax) discounted to net total 45.00 (+10.80 tax) →
		// line_total = 45.00 + 10.80 = 55.80 (get_total + get_total_tax, NOT
		// bare get_total); unit_price = 55.80 / 2 = 27.90 (gross ÷ qty);
		// discount = (50.00 + 12.00) − 55.80 = 6.20 (incl. the discounted tax).
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array(
					$this->mock_item(
						'POC-DENT',
						2,
						'50.00',
						'45.00',
						array(
							'product_id'   => 500,
							'subtotal_tax' => '12.00',
							'total_tax'    => '10.80',
						)
					),
				),
			)
		);

		$item = ( new OrderPayloadBuilder() )->build( $order, 'u' )['items'][0];

		self::assertSame( 'woo-500', $item['sku'] );
		self::assertSame( 2, $item['qty'] );
		self::assertSame( 27.9, $item['unit_price'] );
		self::assertSame( 55.8, $item['line_total'] );
		self::assertSame( 6.2, $item['discount_amount'] );
	}

	public function test_zero_tax_line_amounts_equal_the_net_amounts(): void {
		// Tax-exempt / taxes-off store: gross == net, so the payload is
		// unchanged from the pre-1.4.0 basis. unit_price is now the
		// POST-discount gross ÷ qty (10.00 → 8.00 over qty 2 → 4.00).
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'NOTAX', 2, '10.00', '8.00', array( 'product_id' => 501 ) ) ),
			)
		);

		$item = ( new OrderPayloadBuilder() )->build( $order, 'u' )['items'][0];

		self::assertSame( 4.0, $item['unit_price'] );
		self::assertSame( 8.0, $item['line_total'] );
		self::assertSame( 2.0, $item['discount_amount'] );
	}

	public function test_gross_sender_invariant_sum_of_lines_plus_shipping_is_total_amount(): void {
		// Contract §5 sender invariant: Σ items[].line_total + shipping ≈
		// total_amount. Taxed (24%) multi-line order, one line discounted,
		// gross shipping 5.00: line1 gross 12.40, line2 gross 18.60
		// (net 20.00→15.00 + tax 4.80→3.60), total 12.40+18.60+5.00 = 36.00.
		$order = $this->mock_order(
			array(
				'status'               => 'completed',
				'total'                => '36.00',
				'total_discount_gross' => '6.20',
				'items'                => array(
					$this->mock_item( 'L1', 1, '10.00', '10.00', array( 'product_id' => 1, 'subtotal_tax' => '2.40', 'total_tax' => '2.40' ) ),
					$this->mock_item( 'L2', 2, '20.00', '15.00', array( 'product_id' => 2, 'subtotal_tax' => '4.80', 'total_tax' => '3.60' ) ),
				),
			)
		);

		$payload  = ( new OrderPayloadBuilder() )->build( $order, 'u' );
		$shipping = 5.00; // gross shipping — inside total_amount, not a wire field.

		$line_sum = array_sum( array_column( $payload['items'], 'line_total' ) );
		self::assertEqualsWithDelta( 31.0, $line_sum, 0.0001 );
		self::assertEqualsWithDelta(
			$payload['total_amount'],
			$line_sum + $shipping,
			0.005,
			'Sender invariant (§5): Σ line_total + shipping ≈ total_amount.'
		);
		self::assertSame( 6.2, $payload['discount_amount'], 'Order discount is gross (incl. its tax share).' );
	}

	public function test_gross_rounding_uneven_unit_price_rounds_to_4_decimals(): void {
		// Gross 12.40 over qty 3 → 4.133333… → 4.1333; line_total stays the
		// exact charged gross (per-line rounding must not corrupt the line sum).
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'R1', 3, '10.00', '10.00', array( 'product_id' => 7, 'subtotal_tax' => '2.40', 'total_tax' => '2.40' ) ) ),
			)
		);

		$item = ( new OrderPayloadBuilder() )->build( $order, 'u' )['items'][0];

		self::assertSame( 4.1333, $item['unit_price'] );
		self::assertSame( 12.4, $item['line_total'] );
		self::assertArrayNotHasKey( 'discount_amount', $item );
	}

	public function test_line_discount_omitted_when_zero(): void {
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'NODISC', 1, '10.00', '10.00' ) ),
			)
		);

		$item = ( new OrderPayloadBuilder() )->build( $order, 'u' )['items'][0];

		self::assertArrayNotHasKey( 'discount_amount', $item );
	}

	public function test_order_discount_present_only_when_nonzero_and_is_gross(): void {
		// The mock returns the NET discount for get_total_discount() /
		// get_total_discount(true) and the GROSS one only for the explicit
		// `false` arg — so this pins that the builder asks for the
		// tax-inclusive discount (v1.4.0 §5), not the ex-tax default.
		$with    = $this->mock_order(
			array(
				'status'               => 'completed',
				'total_discount'       => '5.00',
				'total_discount_gross' => '6.20',
			)
		);
		$without = $this->mock_order( array( 'status' => 'completed', 'total_discount' => '0' ) );

		$builder = new OrderPayloadBuilder();

		self::assertSame( 6.2, $builder->build( $with, 'u' )['discount_amount'], 'Gross (incl. tax), not the ex-tax default.' );
		self::assertArrayNotHasKey( 'discount_amount', $builder->build( $without, 'u' ) );
	}

	public function test_attribution_signals_from_meta_omitted_when_absent(): void {
		$present = $this->mock_order(
			array(
				'status' => 'completed',
				'meta'   => array(
					'_smaily_rec_id'          => self::REC_UUID,
					'_smaily_visitor_token'   => 'vt_xyz',
					'_smaily_rec_ctx'         => 'cart_abandoned',
					'_smaily_anon_session_id' => 'sess_1',
				),
			)
		);
		$absent = $this->mock_order( array( 'status' => 'completed' ) );

		$builder = new OrderPayloadBuilder();
		$p       = $builder->build( $present, 'u' );
		$a       = $builder->build( $absent, 'u' );

		self::assertSame( self::REC_UUID, $p['smaily_rec_id'] );
		self::assertSame( 'vt_xyz', $p['smaily_visitor_token'] );
		self::assertSame( 'cart_abandoned', $p['smaily_rec_ctx'] );
		self::assertSame( 'sess_1', $p['session_id'] );

		self::assertArrayNotHasKey( 'smaily_rec_id', $a );
		self::assertArrayNotHasKey( 'smaily_visitor_token', $a );
		self::assertArrayNotHasKey( 'smaily_rec_ctx', $a );
		self::assertArrayNotHasKey( 'session_id', $a );
	}

	/**
	 * Contract v1.12.1 §5 (PRO-4051): a later sync of the same order keeps an
	 * attribution field it omits. `null` on one of the four rejects the whole
	 * order, and `""` either rejects it (`smaily_rec_id`) or overwrites the
	 * value an earlier sync stored. So meta that is stored but blank must be
	 * omitted, never sent as `""` or `null`.
	 *
	 * @dataProvider blank_meta_values
	 *
	 * @param mixed $blank The stored meta value.
	 */
	public function test_blank_attribution_meta_is_omitted_never_sent_as_null_or_empty( $blank ): void {
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'meta'   => array(
					'_smaily_rec_id'          => $blank,
					'_smaily_visitor_token'   => $blank,
					'_smaily_rec_ctx'         => $blank,
					'_smaily_anon_session_id' => $blank,
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		foreach ( array( 'smaily_rec_id', 'smaily_rec_ctx', 'smaily_visitor_token', 'session_id' ) as $field ) {
			self::assertArrayNotHasKey( $field, $payload, "A blank {$field} is omitted, so a later sync keeps the stored value." );
		}
		self::assertSame( 'completed', $payload['status'], 'The order itself still ships.' );
	}

	/**
	 * @return array<string, array{0:mixed}>
	 */
	public static function blank_meta_values(): array {
		return array(
			'empty string' => array( '' ),
			'whitespace'   => array( "  \t" ),
			'null'         => array( null ),
		);
	}

	public function test_a_non_uuid_rec_id_is_dropped_and_the_order_still_ships(): void {
		// PRO-1710 send-side defence: a store that cookied a junk rec_id BEFORE
		// the capture-side fix still carries it on order meta. The engine
		// validates smaily_rec_id per ORDER (D6) — sending it would reject that
		// order permanently, so the field is dropped and the order goes without
		// attribution. The other attribution signals are untouched (only
		// smaily_rec_id has an engine-enforced shape).
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'meta'   => array(
					'_smaily_rec_id'        => 'not-a-uuid',
					'_smaily_visitor_token' => 'vt_xyz',
					'_smaily_rec_ctx'       => 'cart_abandoned',
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertArrayNotHasKey( 'smaily_rec_id', $payload );
		self::assertSame( 'vt_xyz', $payload['smaily_visitor_token'], 'The opaque visitor token is NOT uuid-typed — untouched.' );
		self::assertSame( 'cart_abandoned', $payload['smaily_rec_ctx'] );
		self::assertSame( 'completed', $payload['status'], 'The order itself still ships.' );
	}

	public function test_off_shape_attribution_signals_are_dropped_and_the_order_still_ships(): void {
		// PRO-1942, the twin of the rec_id case above for the other three
		// signals: a value cookied by a producer that never shape-checked it
		// (the pre-PRO-1896 JS writer, a crafted URL) is already on orders
		// placed before the fix, and those orders retry through the flusher.
		// An off-shape value is OMITTED — never truncated, which would put a
		// plausible-looking wrong value on the §5 wire.
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'meta'   => array(
					'_smaily_rec_id'          => self::REC_UUID,
					'_smaily_visitor_token'   => 'not-a-vt-token',
					'_smaily_rec_ctx'         => 'cart abandoned!',
					'_smaily_anon_session_id' => str_repeat( 'a', 65 ),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertArrayNotHasKey( 'smaily_visitor_token', $payload, 'A token without the vt_ shape is not sent.' );
		self::assertArrayNotHasKey( 'smaily_rec_ctx', $payload, 'A context outside the slug charset is not sent.' );
		self::assertArrayNotHasKey( 'session_id', $payload, 'A session id over the 64-char bound is not sent.' );
		self::assertSame( self::REC_UUID, $payload['smaily_rec_id'], 'A valid signal alongside them is untouched.' );
		self::assertSame( 'completed', $payload['status'], 'The order itself still ships.' );
	}

	public function test_non_product_line_items_are_skipped(): void {
		// get_items() also returns shipping / fee / coupon lines — only
		// product lines become wire items.
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'REAL', 1, '10.00', '10.00', array( 'product_id' => 100 ) ), new \stdClass() ),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertCount( 1, $payload['items'], 'Only WC_Order_Item_Product lines are mapped.' );
		self::assertSame( 'woo-100', $payload['items'][0]['sku'] );
	}

	public function test_every_line_keys_on_woo_id_ignoring_merchant_sku(): void {
		// PRO-1224: §5 requires items[].sku; SkuResolver keys EVERY line on
		// `woo-{product id}` — the merchant SKU field is never emitted, so a
		// line with a SKU and a line without one key the same way (the order-line
		// key must equal the catalog row's key so they join engine-side).
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array(
					$this->mock_item( 'HAS-SKU', 1, '10.00', '10.00', array( 'product_id' => 100 ) ),
					$this->mock_item( '', 1, '5.00', '5.00', array( 'product_id' => 432 ) ),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertCount( 2, $payload['items'] );
		self::assertSame( 'woo-100', $payload['items'][0]['sku'], 'A line WITH a merchant SKU still keys woo-<id>.' );
		self::assertSame( 'woo-432', $payload['items'][1]['sku'] );
	}

	/**
	 * CON-323: on a connection with a prefix, the order id and every line key
	 * start with it (§5 v1.33.0) — the deleted-product fallback key too.
	 */
	public function test_a_prefixed_connection_prefixes_the_order_id_and_every_line(): void {
		$this->stub_connection_prefix( 'c2-' );
		$order = $this->mock_order(
			array(
				'id'     => 1234,
				'status' => 'completed',
				'items'  => array(
					$this->mock_item( 'HAS-SKU', 1, '10.00', '10.00', array( 'product_id' => 100 ) ),
					$this->mock_item( '', 1, '5.00', '5.00', array( 'product' => null, 'item_id' => 88 ) ),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertSame( 'c2-1234', $payload['external_order_id'] );
		self::assertSame( 'c2-woo-100', $payload['items'][0]['sku'] );
		self::assertSame( 'c2-woo-oi-88', $payload['items'][1]['sku'] );
	}

	public function test_deleted_product_line_keys_from_stored_item_ids(): void {
		// The id-SURVIVES case: the product no longer loads but the line item
		// still carries ids (older WC / intact data) — variation id wins over
		// the parent product id, like catalog treats variations as the units.
		// NB: current WC zeroes these ids on permanent deletion (F3-36); that
		// path is integration-tested as a terminal skip.
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array(
					$this->mock_item( '', 1, '5.00', '5.00', array( 'product' => null, 'product_id' => 432 ) ),
					$this->mock_item( '', 2, '8.00', '8.00', array( 'product' => null, 'product_id' => 432, 'variation_id' => 433 ) ),
				),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertCount( 2, $payload['items'] );
		self::assertSame( 'woo-432', $payload['items'][0]['sku'] );
		self::assertSame( 'woo-433', $payload['items'][1]['sku'] );
	}

	public function test_deleted_line_with_zeroed_ids_keys_from_order_item_id_never_dropped(): void {
		// The zeroed-id case (current WC permanent delete): the product doesn't
		// load AND product_id/variation_id are 0. The line MUST NOT be dropped —
		// that would empty items[] and silently lose the whole order (#58922,
		// F3-43). It keys on the order-item id (`woo-oi-{id}`) so the order still
		// ingests; the snapshot qty/total come from the line item.
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( '', 2, '14.00', '14.00', array( 'product' => null, 'item_id' => 5512 ) ) ),
			)
		);

		$payload = ( new OrderPayloadBuilder() )->build( $order, 'u' );

		self::assertCount( 1, $payload['items'], 'A deleted-product line is kept, never dropped — the order is never lost.' );
		self::assertSame( 'woo-oi-5512', $payload['items'][0]['sku'] );
		self::assertSame( 2, $payload['items'][0]['qty'] );
		self::assertSame( 14.0, $payload['items'][0]['line_total'] );
	}

	// --- return signals (§5 v1.8.0, PRO-1633) --------------------------------

	public function test_an_order_with_no_refunds_carries_no_return_fields(): void {
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'KEPT', 1, '10.00', '10.00', array( 'item_id' => 11, 'product_id' => 100 ) ) ),
			)
		);

		$item = ( new OrderPayloadBuilder() )->build( $order, 'u' )['items'][0];

		self::assertArrayNotHasKey( 'returned_at', $item, 'NULL means "kept" — the field is omitted, never sent empty (F2-10).' );
		self::assertArrayNotHasKey( 'return_reason_raw', $item );
		self::assertArrayNotHasKey( 'return_reason_standardised', $item );
	}

	public function test_a_fully_refunded_line_carries_returned_at_and_the_refund_reason(): void {
		$order = $this->mock_order(
			array(
				'status' => 'processing',
				'items'  => array(
					$this->mock_item( 'BACK', 2, '20.00', '20.00', array( 'item_id' => 11, 'product_id' => 100 ) ),
					$this->mock_item( 'KEPT', 1, '10.00', '10.00', array( 'item_id' => 12, 'product_id' => 101 ) ),
				),
			)
		);
		$builder = $this->builder_with_refunds(
			array( $this->mock_refund( '2026-07-02 09:00:00', 'Wrong size', array( 11 => 2 ) ) )
		);

		$items = $builder->build( $order, 'u' )['items'];

		self::assertSame( '2026-07-02T09:00:00Z', $items[0]['returned_at'], 'IsoDate Z form (F3-21) — the refund date, not now().' );
		self::assertSame( 'Wrong size', $items[0]['return_reason_raw'] );
		self::assertArrayNotHasKey(
			'return_reason_standardised',
			$items[0],
			'WooCommerce has no return taxonomy — §5 says do not guess one from free text.'
		);
		self::assertArrayNotHasKey( 'returned_at', $items[1], 'The untouched line stays kept — a PARTIAL refund is per line.' );
	}

	public function test_a_partly_refunded_quantity_leaves_the_line_kept(): void {
		// 1 of 3 back: the contract types returned_at per LINE with no
		// per-quantity mechanism, and its consumers read it as "the customer
		// does not have this". The conservative reading is "still kept".
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'PARTIAL', 3, '30.00', '30.00', array( 'item_id' => 11, 'product_id' => 100 ) ) ),
			)
		);
		$builder = $this->builder_with_refunds(
			array( $this->mock_refund( '2026-07-02 09:00:00', 'One back', array( 11 => 1 ) ) )
		);

		$item = $builder->build( $order, 'u' )['items'][0];

		self::assertArrayNotHasKey( 'returned_at', $item );
		self::assertArrayNotHasKey( 'return_reason_raw', $item, 'No return, no reason.' );
	}

	public function test_quantities_accumulate_across_refunds_and_the_last_one_dates_the_return(): void {
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'PIECEMEAL', 3, '30.00', '30.00', array( 'item_id' => 11, 'product_id' => 100 ) ) ),
			)
		);
		$builder = $this->builder_with_refunds(
			array(
				$this->mock_refund( '2026-07-02 09:00:00', 'First one back', array( 11 => 1 ) ),
				$this->mock_refund( '2026-07-09 15:30:00', 'The rest came back', array( 11 => 2 ) ),
			)
		);

		$item = $builder->build( $order, 'u' )['items'][0];

		self::assertSame( '2026-07-09T15:30:00Z', $item['returned_at'], 'The refund that COMPLETED the return dates it.' );
		self::assertSame( 'The rest came back', $item['return_reason_raw'] );
	}

	public function test_an_amount_only_refund_returns_nothing(): void {
		// A goodwill / price-adjustment refund carries no line quantity: the
		// money moved, the goods did not.
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array( $this->mock_item( 'STILL-HERE', 1, '10.00', '10.00', array( 'item_id' => 11, 'product_id' => 100 ) ) ),
			)
		);
		$builder = $this->builder_with_refunds(
			array( $this->mock_refund( '2026-07-02 09:00:00', 'Goodwill', array() ) )
		);

		self::assertArrayNotHasKey( 'returned_at', $builder->build( $order, 'u' )['items'][0] );
	}

	public function test_a_reasonless_refund_sends_returned_at_alone_and_a_long_reason_is_truncated(): void {
		$order = $this->mock_order(
			array(
				'status' => 'completed',
				'items'  => array(
					$this->mock_item( 'NO-REASON', 1, '10.00', '10.00', array( 'item_id' => 11, 'product_id' => 100 ) ),
					$this->mock_item( 'LONG-REASON', 1, '10.00', '10.00', array( 'item_id' => 12, 'product_id' => 101 ) ),
				),
			)
		);
		$builder = $this->builder_with_refunds(
			array(
				$this->mock_refund( '2026-07-02 09:00:00', '   ', array( 11 => 1 ) ),
				$this->mock_refund( '2026-07-02 09:00:00', str_repeat( 'ä', 700 ), array( 12 => 1 ) ),
			)
		);

		$items = $builder->build( $order, 'u' )['items'];

		self::assertSame( '2026-07-02T09:00:00Z', $items[0]['returned_at'] );
		self::assertArrayNotHasKey( 'return_reason_raw', $items[0], 'A blank reason is omitted, not sent as "".' );
		self::assertSame( 500, mb_strlen( $items[1]['return_reason_raw'] ), '§5 caps return_reason_raw at 500 chars.' );
	}

	// --- doubles -------------------------------------------------------------

	/**
	 * A builder whose order_refunds() seam yields the given refund doubles —
	 * the runtime WC_Order shim the unit suite mocks against has no
	 * get_refunds(). The real WC read is integration-covered.
	 *
	 * @param array<int, \WC_Order_Refund> $refunds
	 */
	private function builder_with_refunds( array $refunds ): OrderPayloadBuilder {
		return new class( $refunds ) extends OrderPayloadBuilder {
			/** @var array<int, \WC_Order_Refund> */
			private array $refunds;

			/**
			 * @param array<int, \WC_Order_Refund> $refunds
			 */
			public function __construct( array $refunds ) {
				$this->refunds = $refunds;
			}

			protected function order_refunds( \WC_Order $order ): array {
				return $this->refunds;
			}
		};
	}

	/**
	 * @param array<int, int> $lines order-item id => refunded quantity (WC stores it negative).
	 */
	private function mock_refund( string $date, string $reason, array $lines ): \WC_Order_Refund {
		$items = array();
		foreach ( $lines as $item_id => $qty ) {
			$line = $this->createMock( \WC_Order_Item_Product::class );
			$line->method( 'get_quantity' )->willReturn( -$qty );
			$line->method( 'get_meta' )->willReturnCallback(
				static function ( $key = '', $single = true, $context = 'view' ) use ( $item_id ) {
					return $key === '_refunded_item_id' ? (string) $item_id : '';
				}
			);
			$items[] = $line;
		}

		$refund = $this->createMock( \WC_Order_Refund::class );
		$refund->method( 'get_items' )->willReturn( $items );
		$refund->method( 'get_reason' )->willReturn( $reason );
		$refund->method( 'get_date_created' )->willReturn(
			new class( (int) strtotime( $date . ' UTC' ) ) {
				private int $ts;
				public function __construct( int $ts ) {
					$this->ts = $ts;
				}
				public function getTimestamp(): int {
					return $this->ts;
				}
			}
		);

		return $refund;
	}

	/**
	 * @param array<string, mixed> $p
	 */
	/**
	 * A builder whose orders were paid or never paid (the WC payment-date read
	 * stubbed), counting the sent-as-sale marks it would write (`marked`).
	 */
	private function builder_with_payment( bool $paid ): OrderPayloadBuilder {
		return new class( $paid ) extends OrderPayloadBuilder {
			private bool $paid;
			public int $marked = 0;
			public function __construct( bool $paid ) {
				$this->paid = $paid;
			}
			protected function was_paid( \WC_Order $order ): bool {
				return $this->paid;
			}
			protected function mark_sent_as_sale( \WC_Order $order ): void {
				++$this->marked;
			}
		};
	}

	private function mock_order( array $p ): \WC_Order {
		$order = $this->createMock( \WC_Order::class );
		$order->method( 'get_id' )->willReturn( (int) ( $p['id'] ?? 1 ) );
		$order->method( 'get_billing_email' )->willReturn( (string) ( $p['email'] ?? 'x@example.test' ) );
		$order->method( 'get_status' )->willReturn( (string) ( $p['status'] ?? 'completed' ) );
		$order->method( 'get_currency' )->willReturn( (string) ( $p['currency'] ?? 'EUR' ) );
		$order->method( 'get_total' )->willReturn( (string) ( $p['total'] ?? '0' ) );
		// Arg-sensitive: the ex-tax default vs the gross (`false`) discount —
		// lets tests pin that the builder requests the GROSS one (v1.4.0 §5).
		$net_discount   = (string) ( $p['total_discount'] ?? '0' );
		$gross_discount = (string) ( $p['total_discount_gross'] ?? $net_discount );
		$order->method( 'get_total_discount' )->willReturnCallback(
			static function ( $ex_taxes = true ) use ( $net_discount, $gross_discount ) {
				return $ex_taxes ? $net_discount : $gross_discount;
			}
		);
		$order->method( 'get_items' )->willReturn( $p['items'] ?? array() );

		if ( isset( $p['date'] ) ) {
			// The builder only needs is_object + getTimestamp(); a plain object
			// avoids mocking WC_DateTime (DateTime subclass) which isn't loaded.
			$date = new class( (int) strtotime( (string) $p['date'] . ' UTC' ) ) {
				private int $ts;
				public function __construct( int $ts ) {
					$this->ts = $ts;
				}
				public function getTimestamp(): int {
					return $this->ts;
				}
			};
			$order->method( 'get_date_created' )->willReturn( $date );
		}

		$meta = $p['meta'] ?? array();
		$order->method( 'get_meta' )->willReturnCallback(
			static function ( $key = '', $single = true, $context = 'view' ) use ( $meta ) {
				return $meta[ $key ] ?? '';
			}
		);

		return $order;
	}

	/**
	 * @param array<string, mixed> $opts 'product' => null simulates a deleted
	 *                                   product; 'product_id'/'variation_id'
	 *                                   are the ids WC stored on the line.
	 */
	private function mock_item( string $sku, int $qty, string $subtotal, string $total, array $opts = array() ): \WC_Order_Item_Product {
		if ( array_key_exists( 'product', $opts ) ) {
			$product = $opts['product'];
		} else {
			$product = $this->createMock( \WC_Product::class );
			$product->method( 'get_sku' )->willReturn( $sku );
			$product->method( 'get_id' )->willReturn( (int) ( $opts['product_id'] ?? 0 ) );
		}

		$item = $this->createMock( \WC_Order_Item_Product::class );
		$item->method( 'get_product' )->willReturn( $product );
		$item->method( 'get_id' )->willReturn( (int) ( $opts['item_id'] ?? 7777 ) );
		$item->method( 'get_product_id' )->willReturn( (int) ( $opts['product_id'] ?? 0 ) );
		$item->method( 'get_variation_id' )->willReturn( (int) ( $opts['variation_id'] ?? 0 ) );
		$item->method( 'get_quantity' )->willReturn( $qty );
		$item->method( 'get_subtotal' )->willReturn( $subtotal );
		$item->method( 'get_total' )->willReturn( $total );
		// Tax shares (v1.4.0 §5 gross basis) — default 0 = a tax-exempt line.
		$item->method( 'get_subtotal_tax' )->willReturn( (string) ( $opts['subtotal_tax'] ?? '0' ) );
		$item->method( 'get_total_tax' )->willReturn( (string) ( $opts['total_tax'] ?? '0' ) );

		return $item;
	}
}

// WC_Order_Item_Product shim for createMock (woocommerce-stubs are PHPStan-only,
// not loaded at runtime; WC_Order lives in HookHandlerTest, WC_Product in
// CatalogPayloadBuilderTest). Guarded so it coexists with any other definition.
if ( ! class_exists( \WC_Order_Item_Product::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval(
		<<<'PHP'
		class WC_Order_Item_Product {
			public function get_id() { return 0; }
			public function get_product() { return null; }
			public function get_product_id( $context = 'view' ) { return 0; }
			public function get_variation_id( $context = 'view' ) { return 0; }
			public function get_quantity( $context = 'view' ) { return 0; }
			public function get_subtotal( $context = 'view' ) { return '0'; }
			public function get_total( $context = 'view' ) { return '0'; }
			public function get_subtotal_tax( $context = 'view' ) { return '0'; }
			public function get_total_tax( $context = 'view' ) { return '0'; }
			public function get_meta( $key = '', $single = true, $context = 'view' ) { return ''; }
		}
PHP
	);
}

// WC_Order_Refund shim — a refund is an order whose line items carry a negative
// quantity plus the `_refunded_item_id` link back to the order line (PRO-1633).
if ( ! class_exists( \WC_Order_Refund::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval(
		<<<'PHP'
		class WC_Order_Refund {
			public function get_items( $types = 'line_item' ) { return array(); }
			public function get_reason( $context = 'view' ) { return ''; }
			public function get_date_created( $context = 'view' ) { return null; }
		}
PHP
	);
}
