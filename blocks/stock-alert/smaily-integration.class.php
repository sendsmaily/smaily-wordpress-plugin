<?php

namespace Smaily_Connect\Blocks\Stock_Alert;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Bootstrap;

class Integration {
	/**
	 * Renders the stock alert block: an empty container, the same for every
	 * visitor, that the storefront script fills with the "Notify me when
	 * it's back" button of an out-of-stock product after the page has loaded
	 * (CON-360). With it on the page, the button shows here instead of under
	 * the stock line.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Block content.
	 * @return string
	 */
	public static function render( $attributes, $content ) {
		return Bootstrap::instance()->stock_alert_button()->slot();
	}

	/**
	 * Renders the [smaily_stock_alert] shortcode — the block's other surface,
	 * for page builders that discard blocks (the PRO-2440 pattern).
	 *
	 * @return string
	 */
	public static function render_shortcode() {
		return self::render( array(), '' );
	}
}
