<?php
/**
 * The tax basis a guest sees catalogue prices on in the shop (CON-518).
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

/**
 * A store enters its prices with or without VAT
 * (`woocommerce_prices_include_tax`) and shows them in the shop with or
 * without VAT (`woocommerce_tax_display_shop`). The engine shows the
 * catalogue price in emails and on the storefront, so it gets the price as
 * the shop shows it to a guest: where the two bases differ, the entered
 * price is converted with WooCommerce's own functions. Where they are the
 * same, taxes are off, or the product is not taxable, the price is sent as
 * entered.
 *
 * A guest's tax is the store's base location. A row is built in Action
 * Scheduler — in WP-Cron with no shopper, or in an async run that carries
 * a shopper's cookies and so has that shopper as `WC()->customer` — so
 * shown() takes the current customer out (no VAT exemption, no address)
 * and pins the tax location to the store's base while WooCommerce computes.
 *
 * Not final: tests subclass it.
 */
class ShopPriceBasis {

	/** Whether taxes are on and the shop shows prices on another basis than they are entered on. */
	public function differs(): bool {
		if ( ! function_exists( 'wc_tax_enabled' ) || ! wc_tax_enabled() ) {
			return false;
		}
		return wc_prices_include_tax() !== ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) );
	}

	/** A price of the unit as entered, as the shop shows it to a guest. */
	public function shown( \WC_Product $product, float $price ): float {
		if ( ! $this->differs() || ! $product->is_taxable() ) {
			return $price;
		}

		$woocommerce = WC();
		$customer    = $woocommerce->customer;
		$base        = static function (): array {
			$countries = WC()->countries;
			return array( $countries->get_base_country(), $countries->get_base_state(), $countries->get_base_postcode(), $countries->get_base_city() );
		};

		// @phpstan-ignore-next-line -- WooCommerce leaves it null outside a shopper's request (WP-Cron, WP-CLI) despite the stubs.
		$woocommerce->customer = null;
		add_filter( 'woocommerce_get_tax_location', $base, PHP_INT_MAX );
		try {
			$args  = array(
				'price' => $price,
				'qty'   => 1,
			);
			$shown = wc_prices_include_tax() ? wc_get_price_excluding_tax( $product, $args ) : wc_get_price_including_tax( $product, $args );
			return round( (float) $shown, wc_get_price_decimals() );
		} finally {
			remove_filter( 'woocommerce_get_tax_location', $base, PHP_INT_MAX );
			$woocommerce->customer = $customer;
		}
	}
}
