<?php
/**
 * Integration: a catalogue row built while WooCommerce Memberships applies
 * a member discount carries the public price (CON-513).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;

/**
 * WooCommerce Memberships is a paid plugin and is not in wp-env. This test
 * plays its price filter the way the plugin does: a `woocommerce_product_
 * get_price` filter at priority 999 that its disable action removes and its
 * enable action adds back. The builder's `applying_member_discounts()` is
 * answered by a subclass, so no global `wc_memberships()` is defined for the
 * rest of the suite. What it proves beyond the unit test: real WooCommerce
 * getters through real WordPress hooks give the public price inside the
 * guard, and the member price again after it.
 */
final class RecEngineCatalogMemberPriceTest extends TestCase {

	private const DISABLE = 'wc_memberships_discounts_disable_price_adjustments';
	private const ENABLE  = 'wc_memberships_discounts_enable_price_adjustments';

	private int $product_id = 0;

	/** @var callable */
	private $member_price;

	/** @var callable */
	private $disable;

	/** @var callable */
	private $enable;

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'WooCommerce not active — catalog build needs WC_Product.' );
		}

		$this->member_price = static function ( $price ) {
			return '' === $price ? $price : (string) ( (float) $price * 0.9 );
		};
		$this->disable      = function (): void {
			remove_filter( 'woocommerce_product_get_price', $this->member_price, 999 );
		};
		$this->enable       = function (): void {
			add_filter( 'woocommerce_product_get_price', $this->member_price, 999 );
		};
		add_action( self::DISABLE, $this->disable );
		add_action( self::ENABLE, $this->enable );
		( $this->enable )();
	}

	protected function tearDown(): void {
		( $this->disable )();
		remove_action( self::DISABLE, $this->disable );
		remove_action( self::ENABLE, $this->enable );
		if ( $this->product_id > 0 ) {
			wp_delete_post( $this->product_id, true );
		}
		parent::tearDown();
	}

	public function test_a_member_request_sends_the_public_price(): void {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Member Price Test' );
		$product->set_regular_price( '20.00' );
		$product->set_price( '20.00' );
		$this->product_id = (int) $product->save();
		$product          = wc_get_product( $this->product_id );
		self::assertInstanceOf( \WC_Product::class, $product );
		self::assertSame( 18.0, (float) $product->get_price(), 'The member sees the discounted price.' );

		$builder = new class() extends CatalogPayloadBuilder {
			protected function applying_member_discounts(): bool {
				return true;
			}
		};
		$payload = $builder->build( $product, 'con-513' );

		self::assertSame( 20.0, $payload['price'], 'The row carries the price a guest sees.' );
		self::assertArrayNotHasKey( 'compare_price', $payload, 'A member discount is no sale.' );
		self::assertSame( 18.0, (float) $product->get_price(), 'The member price applies again after the build.' );
	}
}
