<?php
/**
 * Builds the Smaily message/send `context` merge-tag payload for an order.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Support\DebugLog;

/**
 * WC_Order → the `context` object POSTed to `message/send.php` (PRO-1504
 * Stage 2). Follows the SAME template-parity shape CartPayloadBuilder
 * established for abandoned-cart merge tags — a `product_<field>_1..10`
 * matrix (prefilled '' per slot) plus `over_10_products`, so a merchant
 * reusing similar Smaily template blocks gets consistent tag names.
 *
 * Differs from CartPayloadBuilder because the source is a placed ORDER, not
 * a live cart:
 *   - product name/quantity come from the frozen WC_Order_Item_Product
 *     snapshot (survives the product being edited/deleted later), not a
 *     live wc_get_product() read;
 *   - prices are what the customer actually PAID (the order line, gross —
 *     PRO-1241), not the product's current live price;
 *   - image/description/url still need a live wc_get_product() lookup (order
 *     items don't snapshot those) and are omitted when the product is gone.
 *
 * Money fields are GROSS (PRO-1241): $order->get_total() is already gross
 * (products + shipping + tax − discounts, as charged) — do NOT add tax
 * again here, unlike an order ITEM's get_total() which is net and needs
 * + get_total_tax() (see product_fields()).
 *
 * Every amount reads in the common email format (CON-495): `99.99 EUR`,
 * the store's price decimals and the order's currency code
 * (EmailParameters::amount()). `store_name` and `store_url` name the shop,
 * and the description is plain text — the common parameters every Connect
 * plugin sends.
 *
 * Not final: unit tests subclass to stub the image seam (needs a real WC
 * media stack), mirroring CartPayloadBuilder.
 */
class TransactionalPayloadBuilder {

	/**
	 * The merchant's switch for the personal-data fields — addresses, phone,
	 * delivery name, order note (PRO-3190). Off by default: none of those
	 * keys is sent until the merchant opts in on the WooCommerce tab.
	 */
	public const OPTION_PERSONAL_DATA = 'smly_plus_transactional_personal_data_enabled';

	/**
	 * The keys that switch governs. Reserved even while it is off, so a
	 * merchant's extra-fields filter can't send them behind its back.
	 */
	public const PERSONAL_DATA_KEYS = array(
		'shipping_first_name',
		'shipping_last_name',
		'billing_address_1',
		'billing_address_2',
		'billing_postcode',
		'billing_city',
		'billing_country',
		'shipping_address_1',
		'shipping_address_2',
		'shipping_postcode',
		'shipping_city',
		'shipping_country',
		'billing_phone',
		'customer_note',
	);

	/**
	 * Merchant extras (PRO-3190). Order-level: ( array $fields = [],
	 * WC_Order $order, string $trigger ); per product line: ( array $fields
	 * = [], WC_Order_Item_Product $item, WC_Order $order ), keys starting
	 * with `product_`, sent as `<key>_1..10`. See clean_extras() for the
	 * rules an entry must meet.
	 */
	public const FILTER_FIELDS         = 'smaily_connect_transactional_email_fields';
	public const FILTER_PRODUCT_FIELDS = 'smaily_connect_transactional_email_product_fields';

	/** The merge-tag rule: a filter's keys and a ticked order field's tag (TransactionalOrderFields) both meet it. */
	public const EXTRA_KEY_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

	private const EXTRA_MAX_KEYS     = 20;
	private const EXTRA_VALUE_LENGTH = 1000;

	/** Every product key is prefilled '' for slots 1..10 (legacy Smaily-template parity, cap: ProductMatrixBuilder::MAX_PRODUCTS). */
	private const PRODUCT_KEYS = array(
		'product_name',
		'product_sku',
		'product_quantity',
		'product_price',
		'product_base_price',
		'product_description',
		'product_image_url',
		'product_url',
		'product_discount_percent',
	);

	/**
	 * Build the `context` object for one order.
	 *
	 * @param string $trigger The email being built (TransactionalGate::TRIGGER_*),
	 *                        handed to the merchant's extra-fields filter.
	 *
	 * @return array<string, string>
	 */
	public function build( \WC_Order $order, string $trigger = '' ): array {
		$items = $this->product_items( $order );

		// Every order-level money field is GROSS, like order_total (PRO-1241):
		// the subtotal is the product lines after discounts, the shipping
		// carries its tax. CON-506: all of them, and the tax, are added up
		// from the order's lines — product, fee and shipping — each line
		// rounded first, so subtotal + fees + shipping is the total. The
		// stored tax and shipping tax are not read: a fee or shipping plugin
		// can leave them out of step with the lines.
		$total    = (float) $order->get_total();
		$subtotal = 0.0;
		$tax      = 0.0;
		foreach ( $items as $item ) {
			$subtotal += $this->gross( $item );
			$tax      += $this->line_tax( $item );
		}
		$fees = array_values( $order->get_fees() );
		foreach ( $fees as $fee ) {
			$tax += $this->line_tax( $fee );
		}
		$shipping = 0.0;
		foreach ( $order->get_shipping_methods() as $line ) {
			$shipping += $this->gross( $line );
			$tax      += $this->line_tax( $line );
		}
		$status   = (string) $order->get_status();
		$currency = $this->currency( $order );
		$store    = EmailParameters::store();

		$context = array(
			'order_number'       => $this->escape( (string) $order->get_order_number() ),
			// Already gross (products + shipping + tax − discounts, as
			// charged) — do not add get_total_tax() on top (PRO-1241).
			'order_total'        => EmailParameters::amount( $total, $currency ),
			'currency'           => $currency,
			'payment_method'     => $this->escape( (string) $order->get_payment_method_title() ),
			'shipping_method'    => $this->escape( (string) $order->get_shipping_method() ),
			'first_name'         => $this->escape( (string) $order->get_billing_first_name() ),
			'last_name'          => $this->escape( (string) $order->get_billing_last_name() ),
			// PRO-3190: the rest of what a real confirmation shows.
			'order_subtotal'     => EmailParameters::amount( $subtotal, $currency ),
			'order_tax'          => EmailParameters::amount( $tax, $currency ),
			'order_shipping'     => EmailParameters::amount( $shipping, $currency ),
			'order_total_raw'    => $this->raw_amount( $total ),
			'order_subtotal_raw' => $this->raw_amount( $subtotal ),
			'order_tax_raw'      => $this->raw_amount( $tax ),
			'order_shipping_raw' => $this->raw_amount( $shipping ),
			'order_status'       => $this->escape( (string) wc_get_order_status_name( $status ) ),
			'order_status_id'    => $this->escape( $status ),
			'payment_method_id'  => $this->escape( (string) $order->get_payment_method() ),
			'shipping_method_id' => $this->escape( $this->shipping_method_ids( $order ) ),
			// CON-495: the shop, like every Connect plugin names it. A URL,
			// like product_url: not HTML-escaped.
			'store_name'         => $this->escape( $store['store_name'] ),
			'store_url'          => $store['store_url'],
		);

		if ( $trigger === TransactionalGate::TRIGGER_PAYMENT_REMINDER ) {
			// CON-328: the order's own payment page — where the shopper
			// finishes paying. A URL, like product_url: not HTML-escaped.
			$context['payment_url'] = (string) $order->get_checkout_payment_url();
		}

		if ( (bool) get_option( self::OPTION_PERSONAL_DATA, false ) ) {
			$context += $this->personal_data_fields( $order );
		}

		// CON-501: the order fields the merchant ticked in the settings, each
		// under its merge tag, '' when this order lacks it. Escaped and cut
		// like a filter's extras; the filter below cannot overwrite them.
		foreach ( TransactionalOrderFields::values( $order ) as $tag => $value ) {
			$context[ $tag ] ??= $this->escape( mb_substr( $value, 0, self::EXTRA_VALUE_LENGTH ) );
		}

		$context += $this->product_fields( $order, $items, $currency );
		$context += $this->fee_fields( $fees, $currency );

		// Built-in keys always win: an extra may use none of them, nor a
		// personal-data key that is absent right now.
		$reserved = $context + array_fill_keys( self::PERSONAL_DATA_KEYS, '' );
		$accepted = array();

		return $context + $this->clean_extras(
			self::FILTER_FIELDS,
			static function () use ( $order, $trigger ) {
				return apply_filters( self::FILTER_FIELDS, array(), $order, $trigger );
			},
			$reserved,
			'',
			$accepted
		);
	}

	/**
	 * Addresses, phone, delivery name and the customer's order note — sent
	 * only while the merchant's switch is on (PRO-3190). Every key is present
	 * then, an unknown value as '' (e.g. no delivery address on a pickup
	 * order), so a template can test it. The billing name is already
	 * first_name/last_name.
	 *
	 * @return array<string, string>
	 */
	private function personal_data_fields( \WC_Order $order ): array {
		return array(
			'shipping_first_name' => $this->escape( (string) $order->get_shipping_first_name() ),
			'shipping_last_name'  => $this->escape( (string) $order->get_shipping_last_name() ),
			'billing_address_1'   => $this->escape( (string) $order->get_billing_address_1() ),
			'billing_address_2'   => $this->escape( (string) $order->get_billing_address_2() ),
			'billing_postcode'    => $this->escape( (string) $order->get_billing_postcode() ),
			'billing_city'        => $this->escape( (string) $order->get_billing_city() ),
			'billing_country'     => $this->escape( $this->country_name( (string) $order->get_billing_country() ) ),
			'shipping_address_1'  => $this->escape( (string) $order->get_shipping_address_1() ),
			'shipping_address_2'  => $this->escape( (string) $order->get_shipping_address_2() ),
			'shipping_postcode'   => $this->escape( (string) $order->get_shipping_postcode() ),
			'shipping_city'       => $this->escape( (string) $order->get_shipping_city() ),
			'shipping_country'    => $this->escape( $this->country_name( (string) $order->get_shipping_country() ) ),
			'billing_phone'       => $this->escape( (string) $order->get_billing_phone() ),
			'customer_note'       => $this->escape( (string) $order->get_customer_note() ),
		);
	}

	/**
	 * The country's name as WooCommerce shows it, else the code as stored.
	 * Decoded, because WooCommerce writes some names with HTML entities
	 * (`R&eacute;union`) and the caller escapes the result once.
	 */
	private function country_name( string $code ): string {
		if ( $code === '' ) {
			return '';
		}
		$countries = WC()->countries->get_countries();
		return isset( $countries[ $code ] )
			? html_entity_decode( (string) $countries[ $code ], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' )
			: $code;
	}

	/**
	 * The `product_<field>_1..10` matrix, mirroring CartPayloadBuilder's
	 * legacy-parity shape: every slot prefilled '', filled per order line,
	 * `over_10_products` prefilled '' too and flagged past slot 10 (CON-495).
	 *
	 * A merchant's per-line extras join the matrix: every slot prefilled ''
	 * for each extra key any line returned.
	 *
	 * @param array<int, \WC_Order_Item_Product> $valid_items
	 *
	 * @return array<string, string>
	 */
	private function product_fields( \WC_Order $order, array $valid_items, string $currency ): array {
		$reserved   = array_fill_keys( self::PRODUCT_KEYS, '' );
		$extra_keys = array();
		$extras     = array();
		foreach ( array_slice( $valid_items, 0, ProductMatrixBuilder::MAX_PRODUCTS ) as $item ) {
			$extras[] = $this->clean_extras(
				self::FILTER_PRODUCT_FIELDS,
				static function () use ( $item, $order ) {
					return apply_filters( self::FILTER_PRODUCT_FIELDS, array(), $item, $order );
				},
				$reserved,
				'product_',
				$extra_keys
			);
		}

		$fields = ProductMatrixBuilder::prefill( array_merge( self::PRODUCT_KEYS, array_keys( $extra_keys ) ) ) + array( 'over_10_products' => '' );
		$slot   = 0;

		return ProductMatrixBuilder::fill(
			$fields,
			$valid_items,
			function ( \WC_Order_Item_Product $item ) use ( $extras, &$slot, $currency ): array {
				$line_extras = $extras[ $slot ] ?? array();
				++$slot;

				$qty = (int) $item->get_quantity();
				// GROSS (PRO-1241): the order item's get_total()/get_subtotal()
				// are NET — add the tax share, same basis as OrderPayloadBuilder.
				$total_gross    = (float) $item->get_total() + (float) $item->get_total_tax();
				$subtotal_gross = (float) $item->get_subtotal() + (float) $item->get_subtotal_tax();

				$product = $item->get_product();

				return array(
					'product_name'             => $this->escape( (string) $item->get_name() ),
					'product_sku'              => $product instanceof \WC_Product ? (string) $product->get_sku() : '',
					'product_quantity'         => (string) $qty,
					'product_price'            => $qty > 0 ? EmailParameters::amount( $total_gross / $qty, $currency ) : '',
					'product_base_price'       => $qty > 0 ? EmailParameters::amount( $subtotal_gross / $qty, $currency ) : '',
					'product_description'      => $product instanceof \WC_Product ? $this->escape( EmailParameters::plain_text( (string) $product->get_description() ) ) : '',
					'product_image_url'        => $product instanceof \WC_Product ? $this->product_image_url( $product ) : '',
					'product_url'              => $product instanceof \WC_Product ? ProductMatrixBuilder::product_url( $product, $item ) : '',
					'product_discount_percent' => $this->discount_percent( $total_gross, $subtotal_gross ),
				) + $line_extras;
			}
		);
	}

	/**
	 * The order's fee lines (CON-506) — a deposit, a handling or payment fee,
	 * free shipping given as a negative fee: `order_fee_name_N` and
	 * `order_fee_N` (the fee with its tax, its sign kept) for slots 1..10,
	 * every unused slot '' like the product slots; `order_fees_total` adds
	 * up every fee, those past slot 10 too, which flag `over_10_fees`.
	 *
	 * @param array<int, \WC_Order_Item_Fee> $fees
	 *
	 * @return array<string, string>
	 */
	private function fee_fields( array $fees, string $currency ): array {
		$fields = ProductMatrixBuilder::prefill( array( 'order_fee_name', 'order_fee' ) ) + array( 'over_10_fees' => '' );
		$sum    = 0.0;
		foreach ( $fees as $index => $fee ) {
			$amount = $this->gross( $fee );
			$sum   += $amount;
			$slot   = $index + 1;
			if ( $slot > ProductMatrixBuilder::MAX_PRODUCTS ) {
				$fields['over_10_fees'] = 'true';
				continue;
			}
			$fields[ 'order_fee_name_' . $slot ] = $this->escape( (string) $fee->get_name() );
			$fields[ 'order_fee_' . $slot ]      = EmailParameters::amount( $amount, $currency );
		}
		$fields['order_fees_total'] = EmailParameters::amount( $sum, $currency );

		return $fields;
	}

	/**
	 * A product, fee or shipping line with its tax, rounded to the store's
	 * price decimals (CON-506). WooCommerce keeps a line's net amount
	 * unrounded when prices are entered with tax (10.00 at 24 %: 8.06452 +
	 * 1.94) and charges the rounded line, so the lines are rounded before
	 * they are added — adding them first can read a cent off the total.
	 *
	 * @param \WC_Order_Item_Product|\WC_Order_Item_Fee|\WC_Order_Item_Shipping $line
	 */
	private function gross( $line ): float {
		return round( (float) $line->get_total() + (float) $line->get_total_tax(), $this->price_decimals() );
	}

	/**
	 * A line's tax, rounded like gross().
	 *
	 * @param \WC_Order_Item_Product|\WC_Order_Item_Fee|\WC_Order_Item_Shipping $line
	 */
	private function line_tax( $line ): float {
		return round( (float) $line->get_total_tax(), $this->price_decimals() );
	}

	private function price_decimals(): int {
		return max( 0, (int) wc_get_price_decimals() );
	}

	/**
	 * Run one merchant extra-fields filter and keep only what is safe to
	 * send (PRO-3190). An entry is dropped — and logged — when its key does
	 * not match EXTRA_KEY_PATTERN or lacks $prefix, is a built-in ($reserved),
	 * its value is not a scalar, or the filter has already given
	 * EXTRA_MAX_KEYS keys. A kept value is cut to EXTRA_VALUE_LENGTH
	 * characters and escaped like every other text field. A filter that
	 * throws adds nothing: a broken snippet must not break checkout or the
	 * send.
	 *
	 * @param callable(): mixed    $run      Applies the filter.
	 * @param array<string, mixed> $reserved Keys an extra may not use.
	 * @param array<string, true>  $accepted Keys this filter has given so far (across calls).
	 *
	 * @return array<string, string>
	 */
	private function clean_extras( string $hook, callable $run, array $reserved, string $prefix, array &$accepted ): array {
		try {
			$raw = $run();
		} catch ( \Throwable $e ) {
			DebugLog::write( sprintf( '[smaily-connect transactional] %s failed and was ignored: %s', $hook, $e->getMessage() ) );
			return array();
		}

		if ( ! is_array( $raw ) ) {
			DebugLog::write( sprintf( '[smaily-connect transactional] %s returned %s, not an array; ignored', $hook, gettype( $raw ) ) );
			return array();
		}

		$clean = array();
		foreach ( $raw as $key => $value ) {
			$key    = (string) $key;
			$reason = '';
			if ( preg_match( self::EXTRA_KEY_PATTERN, $key ) !== 1 || strpos( $key, $prefix ) !== 0 ) {
				$reason = 'invalid key';
			} elseif ( isset( $reserved[ $key ] ) ) {
				$reason = 'a built-in field';
			} elseif ( ! is_scalar( $value ) ) {
				$reason = 'value is not a scalar';
			} elseif ( ! isset( $accepted[ $key ] ) && count( $accepted ) >= self::EXTRA_MAX_KEYS ) {
				$reason = 'more than ' . self::EXTRA_MAX_KEYS . ' fields';
			}

			if ( $reason !== '' ) {
				DebugLog::write( sprintf( '[smaily-connect transactional] %s: dropped field "%s" (%s)', $hook, substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '?', $key ), 0, 64 ), $reason ) );
				continue;
			}

			$accepted[ $key ] = true;
			$clean[ $key ]    = $this->escape( mb_substr( (string) $value, 0, self::EXTRA_VALUE_LENGTH ) );
		}

		return $clean;
	}

	/**
	 * The line's coupon discount as a whole-number percent (`"10"`) — what
	 * product_price is below product_base_price; `"0"` without a discount
	 * (PRO-3190). Read from the order line only, so a sale price the product
	 * carried at the time is not a discount here.
	 */
	private function discount_percent( float $paid, float $before_discount ): string {
		if ( $before_discount <= 0.0 ) {
			return '0';
		}
		return (string) (int) round( ( 1 - $paid / $before_discount ) * 100 );
	}

	/**
	 * The order's product lines — the only lines that fill a slot or count
	 * toward order_subtotal.
	 *
	 * @return array<int, \WC_Order_Item_Product>
	 */
	private function product_items( \WC_Order $order ): array {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof \WC_Order_Item_Product ) {
				$items[] = $item;
			}
		}
		return $items;
	}

	/**
	 * The shipping lines' method codes (`flat_rate`, `local_pickup`, …),
	 * joined the way WooCommerce joins their titles into shipping_method,
	 * so the two fields list the lines in the same order.
	 */
	private function shipping_method_ids( \WC_Order $order ): string {
		$ids = array();
		foreach ( $order->get_shipping_methods() as $shipping ) {
			$ids[] = (string) $shipping->get_method_id();
		}
		return implode( ', ', $ids );
	}

	/**
	 * An unformatted amount (`24.90`, `0.00`) for a template that formats
	 * money itself — the store's price decimals, no currency sign.
	 */
	private function raw_amount( float $amount ): string {
		return (string) wc_format_decimal( $amount, wc_get_price_decimals() );
	}

	/**
	 * Featured image, else first gallery image (CartPayloadBuilder parity).
	 * Thin wrapper over the shared ProductMatrixBuilder fallback — kept as
	 * its own protected method so unit tests can still stub this exact seam.
	 */
	protected function product_image_url( \WC_Product $product ): string {
		return ProductMatrixBuilder::image_url( $product );
	}

	/**
	 * The order's currency code, else the store's, else '' (CON-495: an
	 * unknown code is never guessed; the amounts then carry none).
	 */
	private function currency( \WC_Order $order ): string {
		$currency = trim( (string) $order->get_currency() );
		return $currency !== '' ? $currency : trim( (string) get_woocommerce_currency() );
	}

	/**
	 * HTML-escape a merge-tag text value before it goes into the `context`
	 * object — same treatment CartPayloadBuilder::product_fields() applies
	 * to its product-derived values (PRO-1537: checkout-attacker-controlled
	 * fields like first_name/last_name reached message/send.php raw).
	 */
	private function escape( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
	}
}
