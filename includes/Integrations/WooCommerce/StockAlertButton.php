<?php
/**
 * The "Notify me when it's back" button on the product page.
 *
 * @package Smaily\Connect\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace Smaily\Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\Multilingual\DetectorFactory;
use Smaily\Connect\REST\StockAlertEndpoint;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;

/**
 * Two steps, as the storefront recommendations (PRO-3835), so a full-page
 * cache stays safe (CON-360):
 *
 *   - the page carries an empty container, the same for every visitor: on
 *     WooCommerce's stock line of an out-of-stock simple product or
 *     variation (the `woocommerce_get_stock_html` filter — the classic
 *     single-product template and the block theme's add-to-cart form both
 *     print it, and a variation's stock line rides in the variation data, so
 *     it appears when the shopper picks an out-of-stock variation), or where
 *     the merchant put the `smaily/stock-alert` block or the
 *     `[smaily_stock_alert]` shortcode (slot());
 *   - after the page has loaded, `sc-stock-alert.js` asks the store's route
 *     (StockAlertEndpoint) for this shopper's state and puts the answer's
 *     HTML in the container: the button, the guest form, "You will be
 *     notified" with a cancel, or nothing (html()).
 *
 * Every text the shopper reads comes from text(): the store's own text from
 * WooCommerce → Settings → Products → Inventory (settings()), else the
 * plugin's default, translated (§6c rule 9).
 */
class StockAlertButton {

	/** Script handle — neutral, like the other storefront bundles (F3-41). */
	public const HANDLE = 'smaily-connect-stock-alert';

	/** Shipped bundle, relative to the plugin root (vite entry key `public/js/sc-stock-alert`). */
	private const SCRIPT_FILE = 'dist/public/js/sc-stock-alert.js';

	/** The store's texts: one option, an array by text key. */
	public const OPTION_TEXTS = 'smly_plus_stock_alert_texts';

	/** The hidden field a person leaves empty (§6c rule 4). */
	public const HONEYPOT_FIELD = 'website';

	private StockAlerts $alerts;

	public function __construct( StockAlerts $alerts ) {
		$this->alerts = $alerts;
	}

	public function register(): void {
		add_filter( 'woocommerce_get_stock_html', array( $this, 'filter_stock_html' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_on_product_page' ) );
		add_filter( 'woocommerce_get_settings_products', array( $this, 'settings' ), 10, 2 );
	}

	/**
	 * Add the container under the stock line of an out-of-stock simple
	 * product or variation on the product page (or in the variation data
	 * WooCommerce loads for it).
	 *
	 * @param mixed $html    The stock line.
	 * @param mixed $product The product.
	 * @return mixed
	 */
	public function filter_stock_html( $html, $product ) {
		if ( ! is_string( $html ) || ! $product instanceof \WC_Product
			|| ! $product->is_type( array( 'simple', 'variation' ) ) || $product->is_in_stock()
			|| ! $this->on_product_page() || ! $this->alerts->enabled() || ! $this->enqueue_script() ) {
			return $html;
		}

		return $html . sprintf(
			'<div class="smaily-connect-stock-alert" data-smaily-connect-stock-alert="%d"></div>',
			(int) $product->get_id()
		);
	}

	/**
	 * The script on every product page while the feature is on: a variable
	 * product's variation data may be loaded after the page.
	 */
	public function enqueue_on_product_page(): void {
		if ( function_exists( 'is_product' ) && is_product() && $this->alerts->enabled() ) {
			$this->enqueue_script();
		}
	}

	/**
	 * What the block and the shortcode print: a container the button moves
	 * into, the same for every visitor. On a simple product's page it names
	 * the product, so it works where the theme prints no stock line. '' when
	 * the feature is off.
	 */
	public function slot(): string {
		if ( ! $this->alerts->enabled() || ! $this->enqueue_script() ) {
			return '';
		}

		$product = $GLOBALS['product'] ?? null;
		$id      = $product instanceof \WC_Product && $product->is_type( 'simple' ) && ! $product->is_in_stock() ? (int) $product->get_id() : 0;

		return sprintf(
			'<div class="smaily-connect-stock-alert" data-smaily-connect-stock-alert-slot="%s"></div>',
			$id > 0 ? (string) $id : ''
		);
	}

	/** The container's content for a shopper's state (StockAlerts::STATE_*). */
	public function html( string $state, \WC_Product $product ): string {
		$id = (int) $product->get_id();

		switch ( $state ) {
			case StockAlerts::STATE_ASK:
				return self::form( $id, 'request', '', self::button( $this->text( 'button' ) ) );

			case StockAlerts::STATE_ASKED:
				return sprintf( '<p class="smaily-connect-stock-alert__notice">%s</p>', esc_html( $this->text( 'asked' ) ) )
					. self::form( $id, 'cancel', '', self::button( __( 'Cancel the alert', 'smaily-connect' ) ) );

			case StockAlerts::STATE_GUEST:
				$field = sprintf( 'smaily-connect-stock-alert-email-%d', $id );
				$email = sprintf(
					'<p class="smaily-connect-stock-alert__field"><label for="%1$s">%2$s</label> <input type="email" id="%1$s" name="email" required maxlength="254" autocomplete="email" /></p>',
					esc_attr( $field ),
					esc_html( $this->text( 'label' ) )
				);
				// Off the screen, not display:none — some bots skip hidden fields.
				$honeypot = sprintf(
					'<p aria-hidden="true" style="position:absolute;left:-9999px;"><label>%1$s <input type="text" name="%2$s" value="" tabindex="-1" autocomplete="off" /></label></p>',
					esc_html__( 'Leave this field empty', 'smaily-connect' ),
					esc_attr( self::HONEYPOT_FIELD )
				);
				return self::form( $id, 'request', $email . $honeypot, self::button( $this->text( 'button' ) ) );

			default:
				return '';
		}
	}

	/**
	 * The one answer a guest gets after every submit (§6c rule 4, 9): the
	 * same text whatever happened, with the store's newsletter link.
	 */
	public function guest_answer(): string {
		$link = $this->text( 'newsletter_link' );
		$url  = $this->text( 'newsletter_url' );

		return sprintf(
			'<p class="smaily-connect-stock-alert__notice">%1$s %2$s</p>',
			esc_html( $this->text( 'guest_answer' ) ),
			$url !== ''
				? sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $link ) )
				: esc_html( $link )
		);
	}

	/** The store's text for a key, else the default (rule 9). */
	public function text( string $key ): string {
		$texts = get_option( self::OPTION_TEXTS, array() );
		$own   = is_array( $texts ) && isset( $texts[ $key ] ) && is_string( $texts[ $key ] ) ? trim( $texts[ $key ] ) : '';

		return $own !== '' ? $own : ( self::defaults()[ $key ] ?? '' );
	}

	/**
	 * The texts' fields under WooCommerce → Settings → Products → Inventory,
	 * beside WooCommerce's own out-of-stock settings. WooCommerce saves them
	 * into OPTION_TEXTS. Empty = the default, shown as the placeholder.
	 *
	 * @param mixed $settings        The section's settings.
	 * @param mixed $current_section The section id.
	 * @return mixed
	 */
	public function settings( $settings, $current_section ) {
		if ( $current_section !== 'inventory' || ! is_array( $settings ) ) {
			return $settings;
		}

		$labels = array(
			'button'          => __( 'Button', 'smaily-connect' ),
			'asked'           => __( 'After a logged-in shopper asks', 'smaily-connect' ),
			'label'           => __( 'Email field label (guests)', 'smaily-connect' ),
			'guest_answer'    => __( 'After a guest asks', 'smaily-connect' ),
			'newsletter_link' => __( 'Newsletter link text', 'smaily-connect' ),
			'newsletter_url'  => __( 'Newsletter signup page address', 'smaily-connect' ),
		);

		$settings[] = array(
			'title' => __( '"Notify me when it\'s back" (Smaily)', 'smaily-connect' ),
			'type'  => 'title',
			'desc'  => __( 'The texts of the button Smaily Connect shows on an out-of-stock product. Leave a field empty for the default text in the shop\'s language. Switch the button on in Smaily Connect → Settings → WooCommerce, on the back-in-stock card.', 'smaily-connect' ),
			'id'    => 'smaily_connect_stock_alert_texts',
		);
		foreach ( $labels as $key => $label ) {
			$settings[] = array(
				'title'       => $label,
				'id'          => self::OPTION_TEXTS . '[' . $key . ']',
				'type'        => $key === 'newsletter_url' ? 'url' : 'text',
				'default'     => '',
				'placeholder' => $key === 'newsletter_url' ? 'https://' : ( self::defaults()[ $key ] ?? '' ),
				'css'         => 'min-width:400px;',
			);
		}
		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'smaily_connect_stock_alert_texts',
		);

		return $settings;
	}

	/**
	 * The default texts (§6c rule 9), in the shop's language.
	 *
	 * @return array<string, string>
	 */
	private static function defaults(): array {
		return array(
			'button'          => __( 'Notify me when it\'s back', 'smaily-connect' ),
			'asked'           => __( 'We\'ll email you once when it\'s back in stock.', 'smaily-connect' ),
			'label'           => __( 'Your email address', 'smaily-connect' ),
			'guest_answer'    => __( 'If this address is on our email list, we\'ll email you once when it\'s back in stock. Not on our list yet?', 'smaily-connect' ),
			'newsletter_link' => __( 'Subscribe to our newsletter.', 'smaily-connect' ),
			'newsletter_url'  => '',
		);
	}

	private static function form( int $product_id, string $action, string $fields, string $button ): string {
		return sprintf(
			'<form class="smaily-connect-stock-alert__form" method="post" data-smaily-connect-stock-alert-form><input type="hidden" name="product" value="%1$d" /><input type="hidden" name="action" value="%2$s" />%3$s%4$s</form>',
			$product_id,
			esc_attr( $action ),
			$fields,
			$button
		);
	}

	private static function button( string $text ): string {
		return sprintf( '<button type="submit" class="button wp-element-button">%s</button>', esc_html( $text ) );
	}

	/** The product page, or WooCommerce's variation request for it. */
	private function on_product_page(): bool {
		return ( function_exists( 'is_product' ) && is_product() ) || wp_doing_ajax();
	}

	/**
	 * Enqueue `sc-stock-alert.js` once, with its one config object: the
	 * store's route and the page's storefront language, which a guest's
	 * request carries to the store's own email (CON-515; '' on a
	 * single-language store — the same for every visitor of the page).
	 * False when the bundle isn't built.
	 */
	private function enqueue_script(): bool {
		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return true;
		}

		$path = SMAILY_CONNECT_PLUGIN_PATH . self::SCRIPT_FILE;
		if ( ! file_exists( $path ) ) {
			return false;
		}

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( self::SCRIPT_FILE, SMAILY_CONNECT_PLUGIN_FILE ),
			array(),
			(string) filemtime( $path ),
			true
		);
		wp_add_inline_script(
			self::HANDLE,
			'window.smailyConnectStockAlert = ' . wp_json_encode(
				array(
					'url'      => esc_url_raw( rest_url( Constants::REST_NAMESPACE . StockAlertEndpoint::ROUTE ) ),
					'language' => DetectorFactory::storefront_language(),
				)
			) . ';',
			'before'
		);

		return true;
	}
}
