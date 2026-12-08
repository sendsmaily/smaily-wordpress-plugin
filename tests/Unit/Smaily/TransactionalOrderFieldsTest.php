<?php
/**
 * TransactionalOrderFields tests (CON-501) — which order fields the
 * settings offer, their merge tags, and the values a ticked field sends.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\TransactionalOrderFields;

final class TransactionalOrderFieldsTest extends TestCase {

	/** @var array<string, mixed> */
	private array $options = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		$this->options = array();

		$opts = &$this->options;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $fallback = false ) use ( &$opts ) {
				return $opts[ $key ] ?? $fallback;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @dataProvider tags
	 */
	public function test_the_merge_tag_of_a_field( string $id, string $tag ): void {
		self::assertSame( $tag, TransactionalOrderFields::tag( $id ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public function tags(): array {
		return array(
			'leading underscores go'            => array( 'meta:_delivery_time', 'order_meta_delivery_time' ),
			'upper case is lowered'             => array( 'meta:DeliveryTime', 'order_meta_deliverytime' ),
			'any other run is one underscore'   => array( 'meta:Parcel tracking-code!!', 'order_meta_parcel_tracking_code' ),
			'billing company'                   => array( 'billing_company', 'order_billing_company' ),
			'delivery company'                  => array( 'shipping_company', 'order_shipping_company' ),
			'nothing left after the rule'       => array( 'meta:___', '' ),
			'no ASCII letter or digit'          => array( 'meta:õõ', '' ),
			'an unknown field'                  => array( 'billing_phone', '' ),
			'a tag past 64 characters'          => array( 'meta:' . str_repeat( 'a', 60 ), '' ),
		);
	}

	/**
	 * @dataProvider refused_keys
	 */
	public function test_a_secret_or_internal_key_is_never_kept( string $key ): void {
		self::assertSame( array(), TransactionalOrderFields::sanitize( array( 'meta:' . $key ) ) );
		self::assertSame( array(), $this->discover( array( $this->order( array( $key => 'the-value' ) ) ) ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function refused_keys(): array {
		return array(
			'password'               => array( 'customer_password' ),
			'api key'                => array( 'api_key' ),
			'token'                  => array( '_payment_token' ),
			'secret'                 => array( 'client_secret' ),
			'payment gateway data'   => array( '_stripe_customer_id' ),
			'card'                   => array( '_card_last4' ),
			'bank account'           => array( 'iban' ),
			'nonce'                  => array( 'checkout_nonce' ),
			'hash'                   => array( '_cart_hash' ),
			'session'                => array( 'session_id' ),
			'transaction'            => array( '_transaction_id' ),
			'IP address'             => array( '_customer_ip_address' ),
			'national id'            => array( 'billing_isikukood' ),
			'WooCommerce bookkeeping' => array( '_wc_order_attribution_source_type' ),
			'VAT-exempt flag'        => array( 'is_vat_exempt' ),
			'our own'                => array( '_smly_rec_buyer_queued' ),
			'our own rec id'         => array( '_smaily_rec_id' ),
			'WordPress'              => array( '_edit_lock' ),
			'a field the emails send' => array( '_billing_phone' ),
		);
	}

	public function test_sanitize_keeps_valid_fields_once_per_tag(): void {
		self::assertSame(
			array( 'meta:_delivery_time', 'billing_company' ),
			TransactionalOrderFields::sanitize( array( 'meta:_delivery_time', 'billing_company', 'meta:delivery_time', 'billing_company', 42, 'nonsense' ) )
		);
	}

	public function test_selected_reads_the_stored_list(): void {
		$this->options[ TransactionalOrderFields::OPTION ] = array( 'meta:_delivery_time', 'meta:api_key' );
		self::assertSame( array( 'meta:_delivery_time' ), TransactionalOrderFields::selected() );

		$this->options[ TransactionalOrderFields::OPTION ] = 'broken';
		self::assertSame( array(), TransactionalOrderFields::selected() );
	}

	public function test_discovery_offers_the_meta_and_company_names_the_orders_carry_all_unticked(): void {
		$fields = $this->discover(
			array(
				$this->order( array( '_delivery_time' => '10–12' ), array( 'billing_company' => 'Acme OÜ' ) ),
				$this->order( array( '_delivery_time' => '14–16', '_tracking_code' => 'EE123' ) ),
			)
		);

		self::assertSame(
			array(
				array(
					'id'      => 'meta:_delivery_time',
					'name'    => '_delivery_time',
					'tag'     => 'order_meta_delivery_time',
					'example' => '10–12',
					'count'   => 2,
					'ticked'  => false,
				),
				array(
					'id'      => 'billing_company',
					'name'    => 'Billing company',
					'tag'     => 'order_billing_company',
					'example' => 'Acme OÜ',
					'count'   => 1,
					'ticked'  => false,
				),
				array(
					'id'      => 'meta:_tracking_code',
					'name'    => '_tracking_code',
					'tag'     => 'order_meta_tracking_code',
					'example' => 'EE123',
					'count'   => 1,
					'ticked'  => false,
				),
			),
			$fields
		);
	}

	public function test_a_company_name_no_order_carries_is_not_offered(): void {
		$fields = $this->discover( array( $this->order( array( 'x' => 'y' ) ) ) );

		self::assertSame( array( 'meta:x' ), array_column( $fields, 'id' ) );
	}

	public function test_the_example_comes_from_the_most_recent_order_that_carries_the_field(): void {
		$fields = $this->discover(
			array(
				$this->order( array( '_delivery_time' => '' ) ),
				$this->order( array( '_delivery_time' => 'newest' ) ),
				$this->order( array( '_delivery_time' => 'older' ) ),
			)
		);

		self::assertSame( 'newest', $fields[0]['example'] );
		self::assertSame( 2, $fields[0]['count'], 'An empty value does not count.' );
	}

	public function test_a_long_example_is_shortened_with_an_ellipsis(): void {
		$fields = $this->discover( array( $this->order( array( 'note' => str_repeat( 'ä', 80 ) ) ) ) );

		self::assertSame( str_repeat( 'ä', 60 ) . '…', $fields[0]['example'] );
	}

	public function test_a_field_with_html_or_over_500_characters_in_any_order_is_not_offered(): void {
		$fields = $this->discover(
			array(
				$this->order( array( 'html' => 'plain', 'long' => 'short', 'kept' => 'a' ) ),
				$this->order( array( 'html' => '<p>hi</p>', 'long' => str_repeat( 'x', 501 ), 'kept' => str_repeat( 'x', 500 ) ) ),
			)
		);

		self::assertSame( array( 'meta:kept' ), array_column( $fields, 'id' ) );
	}

	public function test_a_list_is_shown_as_its_items_and_a_map_is_not_offered(): void {
		$fields = $this->discover(
			array(
				$this->order(
					array(
						'slots' => array( 'Mon', 'Tue', '' ),
						'map'   => array( 'from' => '10' ),
						'deep'  => array( array( 'a' ) ),
					)
				),
			)
		);

		self::assertSame( array( 'meta:slots' ), array_column( $fields, 'id' ) );
		self::assertSame( 'Mon, Tue', $fields[0]['example'] );
	}

	public function test_ticked_fields_come_first_then_by_how_many_orders_carry_them(): void {
		$fields = $this->discover(
			array(
				$this->order( array( 'a' => '1', 'b' => '1', 'c' => '1' ) ),
				$this->order( array( 'a' => '1', 'b' => '1' ) ),
				$this->order( array( 'a' => '1' ) ),
			),
			array( 'meta:c' )
		);

		self::assertSame( array( 'meta:c', 'meta:a', 'meta:b' ), array_column( $fields, 'id' ) );
		self::assertSame( array( true, false, false ), array_column( $fields, 'ticked' ) );
	}

	public function test_a_ticked_field_the_shop_stopped_using_stays_listed_and_ticked(): void {
		$fields = $this->discover(
			array( $this->order( array( 'a' => '1', 'gone_html' => '<b>x</b>' ) ) ),
			array( 'meta:gone', 'meta:gone_html' )
		);

		self::assertSame(
			array(
				array(
					'id'      => 'meta:gone',
					'name'    => 'gone',
					'tag'     => 'order_meta_gone',
					'example' => '',
					'count'   => 0,
					'ticked'  => true,
				),
				array(
					'id'      => 'meta:gone_html',
					'name'    => 'gone_html',
					'tag'     => 'order_meta_gone_html',
					'example' => '',
					'count'   => 0,
					'ticked'  => true,
				),
			),
			array_slice( $fields, 0, 2 )
		);
	}

	public function test_two_keys_with_one_tag_offer_only_the_more_common_one(): void {
		$fields = $this->discover(
			array(
				$this->order( array( 'Delivery Time' => '1', '_delivery_time' => '1' ) ),
				$this->order( array( '_delivery_time' => '1' ) ),
			)
		);

		self::assertSame( array( 'meta:_delivery_time' ), array_column( $fields, 'id' ) );
	}

	public function test_values_send_every_ticked_field_and_an_absent_one_empty(): void {
		$this->options[ TransactionalOrderFields::OPTION ] = array( 'meta:_delivery_time', 'meta:slots', 'shipping_company', 'meta:map' );

		$values = TransactionalOrderFields::values(
			$this->order( array( 'slots' => array( 'Mon', 'Tue' ), 'map' => array( 'a' => 'b' ) ), array( 'shipping_company' => 'Acme' ) )
		);

		self::assertSame(
			array(
				'order_meta_delivery_time' => '',
				'order_meta_slots'         => 'Mon, Tue',
				'order_shipping_company'   => 'Acme',
				'order_meta_map'           => '',
			),
			$values
		);
	}

	/**
	 * @param array<int, \WC_Order> $orders
	 * @param string[]              $ticked
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function discover( array $orders, array $ticked = array() ): array {
		return TransactionalOrderFields::discover( $orders, $ticked );
	}

	/**
	 * @param array<string, mixed>  $meta  Key => value, in the order WooCommerce lists them.
	 * @param array<string, string> $props billing_company / shipping_company.
	 */
	private function order( array $meta, array $props = array() ): \WC_Order {
		return new class( $meta, $props ) extends \WC_Order {
			/** @var array<string, mixed> */
			private array $m;
			/** @var array<string, string> */
			private array $p;

			/**
			 * @param array<string, mixed>  $m
			 * @param array<string, string> $p
			 */
			public function __construct( array $m, array $p ) {
				$this->m = $m;
				$this->p = $p;
			}

			/** @return array<int, object> */
			public function get_meta_data() {
				$out = array();
				foreach ( $this->m as $key => $value ) {
					$out[] = (object) array(
						'key'   => (string) $key,
						'value' => $value,
					);
				}
				return $out;
			}

			public function get_meta( $key = '', $single = true, $context = 'view' ) {
				return $this->m[ $key ] ?? '';
			}

			public function get_billing_company( $context = 'view' ) {
				return $this->p['billing_company'] ?? '';
			}

			public function get_shipping_company( $context = 'view' ) {
				return $this->p['shipping_company'] ?? '';
			}
		};
	}
}
