<?php
/**
 * My Account → "Stock alerts": a logged-in shopper's open back-in-stock requests.
 *
 * @package Smaily\Connect\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace Smaily\Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;

/**
 * Contract §6c rule 7 (CON-360): the shopper's open requests where the
 * platform has an account page, with a cancel per row. A WooCommerce account
 * endpoint (ENDPOINT), shown in the account menu while the feature is on.
 * The list is the store's own copy (StockAlertRequests); a cancel goes
 * through StockAlerts::cancel(), as the product page's does. The account
 * pages are never cached, so the cancel form carries a nonce.
 */
class StockAlertAccount {

	public const ENDPOINT = 'stock-alerts';

	/** The cancel form's product field and nonce action. */
	public const FIELD  = 'smly_stock_alert_cancel';
	public const ACTION = 'smly_stock_alert_cancel';

	private StockAlerts $alerts;

	private StockAlertRequests $requests;

	public function __construct( StockAlerts $alerts, StockAlertRequests $requests ) {
		$this->alerts   = $alerts;
		$this->requests = $requests;
	}

	public function register(): void {
		// The endpoint is always known, so the rewrite rules hold it whether
		// the feature is on or off; only the menu and the page follow it.
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'handle_post' ) );
	}

	/**
	 * @param mixed $vars WooCommerce's account query vars.
	 * @return array<string, string>
	 */
	public function query_vars( $vars ): array {
		$vars                   = is_array( $vars ) ? $vars : array();
		$vars[ self::ENDPOINT ] = self::ENDPOINT;
		return $vars;
	}

	/**
	 * The menu item, before "Log out".
	 *
	 * @param mixed $items WooCommerce's account menu items.
	 * @return array<string, string>
	 */
	public function menu_items( $items ): array {
		$items = is_array( $items ) ? $items : array();
		if ( ! $this->alerts->enabled() ) {
			return $items;
		}

		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		$items[ self::ENDPOINT ] = __( 'Stock alerts', 'smaily-connect' );
		if ( $logout !== null ) {
			$items['customer-logout'] = $logout;
		}
		return $items;
	}

	public function render(): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 || ! $this->alerts->enabled() ) {
			return;
		}

		$product_ids = $this->requests->open_for_user( $user_id );
		if ( $product_ids === array() ) {
			echo '<p>' . esc_html__( 'You have no stock alerts.', 'smaily-connect' ) . '</p>';
			return;
		}

		echo '<p>' . esc_html__( 'We\'ll email you once when one of these products is back in stock.', 'smaily-connect' ) . '</p>';
		echo '<table class="shop_table shop_table_responsive smaily-connect-stock-alerts"><tbody>';
		foreach ( $product_ids as $product_id ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
			$name    = $product instanceof \WC_Product
				? sprintf( '<a href="%1$s">%2$s</a>', esc_url( $product->get_permalink() ), esc_html( $product->get_name() ) )
				: esc_html__( 'A product no longer in the shop', 'smaily-connect' );
			printf(
				'<tr><td>%1$s</td><td><form method="post">%2$s<input type="hidden" name="%3$s" value="%4$d" /><button type="submit" class="button wp-element-button">%5$s</button></form></td></tr>',
				$name, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				wp_nonce_field( self::ACTION, '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress's own field markup.
				esc_attr( self::FIELD ),
				(int) $product_id,
				esc_html__( 'Cancel the alert', 'smaily-connect' )
			);
		}
		echo '</tbody></table>';
	}

	public function handle_post(): void {
		if ( ! isset( $_POST[ self::FIELD ] ) || ! is_user_logged_in() || ! $this->alerts->enabled() ) {
			return;
		}
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			return;
		}

		$product_id = (int) sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
		if ( $this->alerts->cancel( get_current_user_id(), $product_id, StockAlerts::SOURCE_ACCOUNT ) && function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'The stock alert is cancelled.', 'smaily-connect' ), 'success' );
		}

		wp_safe_redirect( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( self::ENDPOINT ) : home_url() );
		exit;
	}
}
