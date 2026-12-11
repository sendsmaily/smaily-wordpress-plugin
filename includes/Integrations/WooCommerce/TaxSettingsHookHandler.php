<?php
/**
 * A change of the shop's tax display re-sends the catalogue prices (CON-518).
 *
 * @package Smaily\Connect\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace Smaily\Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\ShopPriceBasis;

/**
 * Every catalogue row carries the price the shop shows a guest
 * (`ShopPriceBasis`). When the store changes how it enters or shows prices,
 * or switches taxes on or off, every row the engine holds is on the old
 * basis, and only a full send replaces it (the nightly manifest sends no
 * prices) — so the change restarts the products import, as the update that
 * brought the basis did once (pre-3.31.0 audit CQ L2).
 *
 * Bound to `update_option_<option>` of the three WooCommerce settings
 * (OPTIONS), which WordPress fires only for a value that changed. Restarts
 * only when the change moves the conversion a row gets
 * (`ShopPriceBasis::conversion()`), only while Campaign Intelligence is
 * connected, only for a change made by someone who manages WooCommerce or
 * through WP-CLI — never in a shopper's request — and at most once per
 * request (a settings save writes all three).
 */
final class TaxSettingsHookHandler {

	/** The WooCommerce settings that decide a catalogue row's price basis. */
	public const OPTIONS = array( 'woocommerce_calc_taxes', 'woocommerce_prices_include_tax', 'woocommerce_tax_display_shop' );

	/** Whether this request restarted the products import already. */
	private static bool $restarted = false;

	private RecEngineSettings $settings;

	/** @var callable(string): bool Restarts the import of a job type; whether it started. */
	private $restart_import;

	/**
	 * @param callable(string): bool $restart_import Restarts an import as "Import now" does.
	 */
	public function __construct( RecEngineSettings $settings, callable $restart_import ) {
		$this->settings       = $settings;
		$this->restart_import = $restart_import;
	}

	/**
	 * `update_option_<option>` ($old_value, $value, $option).
	 *
	 * @param mixed $old_value The stored value before the change.
	 * @param mixed $value     The stored value now.
	 * @param mixed $option    The option's name.
	 */
	public function on_tax_option_updated( $old_value, $value, $option ): void {
		$option = is_string( $option ) ? $option : '';
		if ( self::$restarted || ! in_array( $option, self::OPTIONS, true ) || ! $this->may_restart() ) {
			return;
		}

		$after = array();
		foreach ( self::OPTIONS as $name ) {
			$after[ $name ] = self::text( get_option( $name, '' ) );
		}
		$after[ $option ]  = self::text( $value );
		$before            = $after;
		$before[ $option ] = self::text( $old_value );

		if ( ShopPriceBasis::conversion( $before ) === ShopPriceBasis::conversion( $after ) ) {
			return;
		}

		self::$restarted = true;
		( $this->restart_import )( 'products' );
	}

	/**
	 * Forget this request's restart. Tests use it between cases; production
	 * never calls it (the static is request-scoped).
	 */
	public static function reset_restarted(): void {
		self::$restarted = false;
	}

	/** Connected, and the change comes from the store's staff or WP-CLI — never a shopper. */
	private function may_restart(): bool {
		if ( ! $this->settings->is_connected() ) {
			return false;
		}

		return ( defined( 'WP_CLI' ) && WP_CLI ) || current_user_can( 'manage_woocommerce' );
	}

	/** @param mixed $value */
	private static function text( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
