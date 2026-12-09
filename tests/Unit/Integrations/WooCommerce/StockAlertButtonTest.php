<?php
/**
 * CON-360: where the "Notify me when it's back" container goes (the stock
 * line of an out-of-stock simple product or variation on the product page,
 * the same HTML for every visitor) and the shopper text (§6c rule 9), which
 * the store may replace.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Integrations\WooCommerce;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\StockAlertButton;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;
use Smaily\Connect\Tests\Unit\Support\FakeStockAlertProduct;

final class StockAlertButtonTest extends TestCase {

	private const STOCK_LINE = '<p class="stock out-of-stock">Out of stock</p>';

	/** @var array<string, string> The store's texts. */
	private array $texts = array();

	private bool $enabled = true;

	private bool $product_page = true;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->texts        = array();
		$this->enabled      = true;
		$this->product_page = true;

		Functions\when( 'get_option' )->alias(
			function ( string $key, $fallback = false ) {
				return $key === StockAlertButton::OPTION_TEXTS ? $this->texts : $fallback;
			}
		);
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_html' )->alias( static fn ( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES ) );
		Functions\when( 'esc_attr' )->alias( static fn ( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES ) );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'is_product' )->alias( fn (): bool => $this->product_page );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'wp_script_is' )->justReturn( true ); // The script is already on the page.
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_an_out_of_stock_simple_product_gets_a_container_under_its_stock_line(): void {
		$html = $this->button()->filter_stock_html( self::STOCK_LINE, new FakeStockAlertProduct( 101 ) );

		self::assertSame( self::STOCK_LINE . '<div class="smaily-connect-stock-alert" data-smaily-connect-stock-alert="101"></div>', $html );
	}

	public function test_the_variation_the_shopper_picks_carries_its_own_container(): void {
		// A variation's stock line rides in its variation data; WooCommerce
		// shows it when the shopper picks the variation.
		$html = $this->button()->filter_stock_html( self::STOCK_LINE, new FakeStockAlertProduct( 501, 'variation', false, 'publish', 500 ) );

		self::assertStringContainsString( 'data-smaily-connect-stock-alert="501"', $html );
	}

	public function test_no_container_where_the_product_can_be_ordered_or_the_feature_is_off(): void {
		$cases = array(
			'in stock or on backorder' => array( new FakeStockAlertProduct( 101, 'simple', true ), true, true ),
			'an in-stock variation'    => array( new FakeStockAlertProduct( 502, 'variation', true, 'publish', 500 ), true, true ),
			'a variable parent'        => array( new FakeStockAlertProduct( 500, 'variable', false ), true, true ),
			'feature off'              => array( new FakeStockAlertProduct( 101 ), false, true ),
			'not a product page'       => array( new FakeStockAlertProduct( 101 ), true, false ),
		);

		foreach ( $cases as $case => list( $product, $enabled, $product_page ) ) {
			$this->enabled      = $enabled;
			$this->product_page = $product_page;
			self::assertSame( self::STOCK_LINE, $this->button()->filter_stock_html( self::STOCK_LINE, $product ), $case );
		}
	}

	public function test_the_default_shopper_texts(): void {
		$button  = $this->button();
		$product = new FakeStockAlertProduct( 101 );

		$ask = $button->html( StockAlerts::STATE_ASK, $product );
		self::assertStringContainsString( 'Notify me when it&#039;s back', $ask );
		self::assertStringContainsString( 'name="action" value="request"', $ask );
		self::assertStringNotContainsString( 'name="email"', $ask, 'A logged-in shopper types no address.' );

		$asked = $button->html( StockAlerts::STATE_ASKED, $product );
		self::assertStringContainsString( 'We&#039;ll email you once when it&#039;s back in stock.', $asked );
		self::assertStringContainsString( 'name="action" value="cancel"', $asked );

		$guest = $button->html( StockAlerts::STATE_GUEST, $product );
		self::assertStringContainsString( 'Your email address', $guest );
		self::assertStringContainsString( 'name="email"', $guest );
		self::assertStringContainsString( 'name="' . StockAlertButton::HONEYPOT_FIELD . '"', $guest );
		self::assertStringNotContainsString( 'consent', $guest, 'No consent checkbox for a guest (rule 3).' );

		self::assertSame( '', $button->html( StockAlerts::STATE_NONE, $product ) );
	}

	public function test_the_guest_answer_offers_the_newsletter_signup(): void {
		$this->texts = array( 'newsletter_url' => 'https://shop.example/newsletter' );

		self::assertSame(
			'<p class="smaily-connect-stock-alert__notice">If this address is on our email list, we&#039;ll email you once when it&#039;s back in stock. Not on our list yet? <a href="https://shop.example/newsletter">Subscribe to our newsletter.</a></p>',
			$this->button()->guest_answer()
		);
	}

	public function test_the_store_replaces_a_text_and_an_empty_field_keeps_the_default(): void {
		$this->texts = array(
			'button' => 'Teavita mind',
			'label'  => '   ',
		);
		$button      = $this->button();

		self::assertSame( 'Teavita mind', $button->text( 'button' ) );
		self::assertSame( 'Your email address', $button->text( 'label' ) );
		self::assertStringContainsString( 'Teavita mind', $button->html( StockAlerts::STATE_ASK, new FakeStockAlertProduct( 101 ) ) );
	}

	public function test_the_texts_are_set_under_the_inventory_settings_only(): void {
		$settings = $this->button()->settings( array(), 'inventory' );

		self::assertSame( array( 'title', 'text', 'text', 'text', 'text', 'text', 'url', 'sectionend' ), array_column( $settings, 'type' ) );
		self::assertSame( StockAlertButton::OPTION_TEXTS . '[button]', $settings[1]['id'] );
		self::assertSame( array(), $this->button()->settings( array(), 'downloadable' ) );
	}

	private function button(): StockAlertButton {
		$enabled = $this->enabled;
		$alerts  = new class( $enabled ) extends StockAlerts {
			private bool $on;

			public function __construct( bool $on ) {
				parent::__construct( new FakeRecEngineSettings(), new IngestQueue(), new StockAlertRequests(), ( new \ReflectionClass( CustomerScope::class ) )->newInstanceWithoutConstructor(), static function () {
					throw new \LogicException( 'no engine call here' );
				} );
				$this->on = $on;
			}

			public function enabled(): bool {
				return $this->on;
			}
		};

		return new StockAlertButton( $alerts );
	}
}
