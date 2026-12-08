<?php
/**
 * EmailParameters tests (CON-495) — the common email parameters every
 * Smaily Connect plugin sends with the same name and meaning.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\EmailParameters;

final class EmailParametersTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wc_get_price_decimals' )->justReturn( 2 );
		Functions\when( 'get_bloginfo' )->justReturn( 'Kass &amp; Koer' );
		Functions\when( 'home_url' )->justReturn( 'https://shop.example.test/' );
		Functions\when( 'untrailingslashit' )->alias( static fn ( string $value ): string => rtrim( $value, '/\\' ) );
		Functions\when( 'wp_strip_all_tags' )->alias( static fn ( string $value ): string => trim( strip_tags( $value ) ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @dataProvider amounts
	 */
	public function test_an_amount_reads_with_a_dot_the_store_decimals_and_the_currency_code( float $amount, string $currency, string $expected ): void {
		self::assertSame( $expected, EmailParameters::amount( $amount, $currency ) );
	}

	/**
	 * @return array<string, array{0: float, 1: string, 2: string}>
	 */
	public static function amounts(): array {
		return array(
			'two decimals'          => array( 99.9, 'EUR', '99.90 EUR' ),
			'rounded'               => array( 12.345, 'EUR', '12.35 EUR' ),
			'no thousands grouping' => array( 1234.5, 'USD', '1234.50 USD' ),
			'zero'                  => array( 0.0, 'EUR', '0.00 EUR' ),
			'unknown currency'      => array( 5.0, '', '5.00' ),
		);
	}

	public function test_an_amount_follows_the_stores_decimals_never_its_locale_separators(): void {
		Functions\when( 'wc_get_price_decimals' )->justReturn( 0 );
		$locale = setlocale( LC_NUMERIC, '0' );
		setlocale( LC_NUMERIC, 'et_EE.UTF-8', 'de_DE.UTF-8' );
		try {
			self::assertSame( '1235 EUR', EmailParameters::amount( 1234.6, 'EUR' ) );
		} finally {
			setlocale( LC_NUMERIC, (string) $locale );
		}
	}

	public function test_the_store_is_its_plain_name_and_its_absolute_address(): void {
		self::assertSame(
			array(
				'store_name' => 'Kass & Koer',
				'store_url'  => 'https://shop.example.test',
			),
			EmailParameters::store()
		);
	}

	public function test_an_automation_carries_the_store_its_run_and_an_empty_discount_code(): void {
		$fields = EmailParameters::automation( 'first_order' );

		self::assertSame( 'Kass & Koer', $fields['store_name'] );
		self::assertSame( 'https://shop.example.test', $fields['store_url'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fields['first_order_automation_at'] );
		self::assertSame( '', $fields['first_order_coupon_code'], 'Sent empty until a code is issued at send time.' );
		self::assertSame( '', $fields['first_order_coupon_expires_at'] );
		self::assertArrayNotHasKey( 'welcome_automation_at', $fields, 'An automation carries only its own fields.' );
	}

	public function test_a_name_the_store_does_not_know_is_left_out(): void {
		// A contact field: Smaily wipes one sent empty and keeps one left out.
		self::assertSame( array( 'first_name' => 'Mari' ), EmailParameters::names( ' Mari ', '' ) );
		self::assertSame( array(), EmailParameters::names( '', '  ' ) );
	}

	public function test_text_is_plain(): void {
		self::assertSame( 'Soft & warm. Size M', EmailParameters::plain_text( '<p>Soft &amp; warm.</p> <strong>Size M</strong>' ) );
	}
}
