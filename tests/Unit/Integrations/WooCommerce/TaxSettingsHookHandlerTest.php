<?php
/**
 * TaxSettingsHookHandler tests — a change of the shop's tax display re-sends
 * the catalogue prices once (CON-518, pre-3.31.0 audit CQ L2).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Integrations\WooCommerce;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\TaxSettingsHookHandler;
use Smaily\Connect\Smaily\RecEngine\ShopPriceBasis;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;

final class TaxSettingsHookHandlerTest extends TestCase {

	/** @var array<string, string> The stored WooCommerce settings (after the change). */
	private array $options = array();

	/** @var array<int, string> Imports restarted. */
	private array $restarted = array();

	private bool $can_manage = true;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		TaxSettingsHookHandler::reset_restarted();
		$this->restarted  = array();
		$this->can_manage = true;
		$this->options    = array(
			'woocommerce_calc_taxes'         => 'yes',
			'woocommerce_prices_include_tax' => 'no',
			'woocommerce_tax_display_shop'   => 'excl',
		);

		$options =& $this->options;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $fallback = false ) use ( &$options ) {
				return $options[ $key ] ?? $fallback;
			}
		);
		$can =& $this->can_manage;
		Functions\when( 'current_user_can' )->alias(
			static function ( string $capability ) use ( &$can ): bool {
				return $capability === 'manage_woocommerce' && $can;
			}
		);
	}

	protected function tearDown(): void {
		TaxSettingsHookHandler::reset_restarted();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_showing_prices_with_tax_restarts_the_products_import(): void {
		$this->change( 'woocommerce_tax_display_shop', 'excl', 'incl' );

		self::assertSame( array( 'products' ), $this->restarted );
	}

	public function test_entering_prices_with_tax_and_switching_taxes_on_restart_it(): void {
		$this->change( 'woocommerce_prices_include_tax', 'no', 'yes', true, 'excl' );
		self::assertSame( array( 'products' ), $this->restarted, 'Entered with tax, shown without.' );

		TaxSettingsHookHandler::reset_restarted();
		$this->restarted                         = array();
		$this->options['woocommerce_prices_include_tax'] = 'no';
		$this->options['woocommerce_tax_display_shop']   = 'incl';
		$this->change( 'woocommerce_calc_taxes', 'no', 'yes' );
		self::assertSame( array( 'products' ), $this->restarted, 'Taxes switched on where the bases differ.' );
	}

	public function test_a_change_that_keeps_the_conversion_restarts_nothing(): void {
		// Taxes off: every price goes as entered, whatever the display says.
		$this->options['woocommerce_calc_taxes'] = 'no';
		$this->change( 'woocommerce_tax_display_shop', 'excl', 'incl' );
		// Taxes switched on where the bases are the same.
		$this->options['woocommerce_tax_display_shop'] = 'excl';
		$this->change( 'woocommerce_calc_taxes', 'no', 'yes' );

		self::assertSame( array(), $this->restarted );
	}

	public function test_a_settings_save_restarts_it_once(): void {
		$this->change( 'woocommerce_tax_display_shop', 'excl', 'incl' );
		$this->change( 'woocommerce_prices_include_tax', 'no', 'yes', true, 'incl' );

		self::assertSame( array( 'products' ), $this->restarted );
	}

	public function test_nothing_without_a_connection_or_by_someone_who_does_not_manage_the_shop(): void {
		$this->change( 'woocommerce_tax_display_shop', 'excl', 'incl', false );

		$this->can_manage = false;
		$this->change( 'woocommerce_tax_display_shop', 'excl', 'incl' );

		self::assertSame( array(), $this->restarted );
	}

	public function test_another_option_restarts_nothing(): void {
		$this->handler()->on_tax_option_updated( 'a', 'b', 'woocommerce_currency' );

		self::assertSame( array(), $this->restarted );
	}

	public function test_conversion_reads_the_stored_values(): void {
		self::assertSame( 'add', ShopPriceBasis::conversion( array( 'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'no', 'woocommerce_tax_display_shop' => 'incl' ) ) );
		self::assertSame( 'remove', ShopPriceBasis::conversion( array( 'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'yes', 'woocommerce_tax_display_shop' => 'excl' ) ) );
		self::assertSame( 'none', ShopPriceBasis::conversion( array( 'woocommerce_calc_taxes' => 'yes', 'woocommerce_prices_include_tax' => 'yes', 'woocommerce_tax_display_shop' => 'incl' ) ) );
		self::assertSame( 'none', ShopPriceBasis::conversion( array( 'woocommerce_calc_taxes' => 'no', 'woocommerce_prices_include_tax' => 'no', 'woocommerce_tax_display_shop' => 'incl' ) ) );
		self::assertSame( 'none', ShopPriceBasis::conversion( array() ) );
	}

	/**
	 * Store $new for $option (and the display, when given) and fire the hook
	 * as WordPress does after the write.
	 */
	private function change( string $option, string $old, string $new, bool $connected = true, ?string $display = null ): void {
		$this->options[ $option ] = $new;
		if ( $display !== null ) {
			$this->options['woocommerce_tax_display_shop'] = $display;
		}
		$this->handler( $connected )->on_tax_option_updated( $old, $new, $option );
	}

	private function handler( bool $connected = true ): TaxSettingsHookHandler {
		$restarted =& $this->restarted;

		return new TaxSettingsHookHandler(
			new FakeRecEngineSettings( $connected ),
			static function ( string $job_type ) use ( &$restarted ): bool {
				$restarted[] = $job_type;
				return true;
			}
		);
	}
}
