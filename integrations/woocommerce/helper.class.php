<?php

namespace Smaily_Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- third-party plugin hooks (WPML / WooCommerce extensions) consumed here, not hooks we define.

class Helper {
	/**
	 * A product's feed prices before the feed address's tax rate is
	 * applied: the price as the shop shows it and without tax, current and
	 * regular, and the Discount Rules for WooCommerce percentage. The feed
	 * keeps these in its cache and applies the tax rate on every request
	 * (prices_on_tax_rate()), so the tax rate is no part of the cache key
	 * (CON-526).
	 *
	 * @param \WC_Product $product
	 * @return array{current: float, current_excl_tax: float, regular: float, regular_excl_tax: float, rules_discount: float}
	 */
	public static function price_parts( $product ) {
		$rules_discount = 0.0;
		if ( self::is_discount_rules_for_woocommerce_active() ) {
			$rules_discount = (float) apply_filters( 'advanced_woo_discount_rules_get_product_discount_percentage', 0, $product );
		}

		return array(
			'current'          => (float) wc_get_price_to_display( $product, array( 'price' => $product->get_price() ) ),
			'current_excl_tax' => (float) wc_get_price_excluding_tax( $product, array( 'price' => $product->get_price() ) ),
			'regular'          => (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ),
			'regular_excl_tax' => (float) wc_get_price_excluding_tax( $product, array( 'price' => $product->get_regular_price() ) ),
			'rules_discount'   => $rules_discount,
		);
	}

	/**
	 * The current and the regular price of price_parts() for a tax rate:
	 * without one, the prices as the shop shows them; with one, the prices
	 * without tax plus that rate. A Discount Rules percentage lowers the
	 * current price.
	 *
	 * @param array{current: float, current_excl_tax: float, regular: float, regular_excl_tax: float, rules_discount: float} $parts
	 * @param float|null $tax_rate Tax rate as percentage.
	 * @return array{0: float, 1: float} The current and the regular price.
	 */
	public static function prices_on_tax_rate( array $parts, $tax_rate ) {
		$current = $parts['current'];
		$regular = $parts['regular'];

		if ( $tax_rate !== null ) {
			$current = self::calculate_price_on_tax_rate( $parts['current_excl_tax'], $tax_rate );
			$regular = self::calculate_price_on_tax_rate( $parts['regular_excl_tax'], $tax_rate );
		}

		if ( $parts['rules_discount'] > 0 ) {
			$current = round( $current * ( 1 - ( $parts['rules_discount'] / 100 ) ), wc_get_price_decimals() );
		}

		return array( $current, $regular );
	}

	/**
	 * Calculates discount percentage between the current price and the regular price.
	 *
	 * @param float $current_price
	 * @param float $regular_price
	 * @return float
	 */
	public static function calculate_discount( $current_price, $regular_price ) {
		if ( $current_price >= $regular_price ) {
			return 0.0;
		}

		if ( $regular_price > 0 ) {
			return round( 100 - ( $current_price / $regular_price * 100 ), 2 );
		}

		return 0.0;
	}

	/**
	 * Check if Discount Rules for WooCommerce is active.
	 *
	 * @return bool True if Discount Rules for WooCommerce is active, false otherwise.
	 */
	private static function is_discount_rules_for_woocommerce_active() {
		if ( function_exists( 'is_plugin_active' ) ) {
			return is_plugin_active( 'woo-discount-rules/woo-discount-rules.php' );
		} else {
			return false;
		}
	}

	/**
	 * Calculates the price price based on the given tax rate.
	 * This is used when the tax rate is provided externally rather than relying on WooCommerce's tax settings.
	 *
	 * @param float $base_price
	 * @param float $tax_rate
	 * @return float
	 */
	private static function calculate_price_on_tax_rate( $base_price, $tax_rate ) {
		$tax_multiplier = 1 + ( $tax_rate / 100 );

		return round( $base_price * $tax_multiplier, wc_get_price_decimals() );
	}
}
