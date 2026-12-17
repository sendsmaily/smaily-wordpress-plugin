<?php
/**
 * AutomationDiscount — the settings shape and a code's last valid day (CON-199).
 *
 * The coupon itself is made by WooCommerce, so creating, retrying and
 * cleaning it up is pinned by the integration suite against real coupons
 * (AutomationDiscountCodeTest). This covers what needs no WooCommerce.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Integrations\WooCommerce;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily_Connect\Includes\Options;

require_once dirname( __DIR__, 4 ) . '/includes/smaily-options.class.php';

final class AutomationDiscountTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_the_contact_field_names_match_the_other_smaily_plugins(): void {
		self::assertSame(
			array(
				'welcome'        => array( 'welcome_coupon_code', 'welcome_coupon_expires_at' ),
				'first_order'    => array( 'first_order_coupon_code', 'first_order_coupon_expires_at' ),
				'abandoned_cart' => array( 'abandoned_cart_coupon_code', 'abandoned_cart_coupon_expires_at' ),
				// CON-530: this plugin names them first; the others follow.
				'stock_alert'    => array( 'stock_alert_coupon_code', 'stock_alert_coupon_expires_at' ),
			),
			AutomationDiscount::FIELDS
		);
	}

	public function test_every_automation_is_off_with_seven_days_until_saved(): void {
		Functions\when( 'get_option' )->justReturn( false );

		$off = array(
			'enabled'     => false,
			'template_id' => 0,
			'valid_days'  => 7,
		);
		self::assertSame(
			array(
				'welcome'        => $off,
				'first_order'    => $off,
				'abandoned_cart' => $off,
				'stock_alert'    => $off,
			),
			AutomationDiscount::settings()
		);
	}

	public function test_a_damaged_stored_value_reads_as_off_or_in_range(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				'welcome' => array(
					'enabled'     => '1',
					'template_id' => '12',
					'valid_days'  => 9000,
				),
				'first_order' => 'garbage',
			)
		);

		$settings = AutomationDiscount::settings();

		self::assertSame(
			array(
				'enabled'     => true,
				'template_id' => 12,
				'valid_days'  => 365,
			),
			$settings['welcome']
		);
		self::assertFalse( $settings['first_order']['enabled'] );
		self::assertSame( 7, $settings['first_order']['valid_days'] );
	}

	/**
	 * CON-255: turning an automation off keeps its saved discount setting,
	 * and issue() then makes no code. Each automation is read through the
	 * switch its own sending reads.
	 *
	 * @dataProvider automation_switches
	 *
	 * @param mixed $off The stored value of the automation's switch while it is off.
	 * @param mixed $on  The stored value while it is on.
	 */
	public function test_no_code_is_made_for_an_automation_that_is_switched_off( string $trigger, string $option, $off, $on ): void {
		$switch = $off;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $fallback = false ) use ( &$switch, $option ) {
				if ( $key === AutomationDiscount::OPTION ) {
					$saved = array(
						'enabled'     => true,
						'template_id' => 12,
						'valid_days'  => 7,
					);
					return array(
						'welcome'        => $saved,
						'first_order'    => $saved,
						'abandoned_cart' => $saved,
						'stock_alert'    => $saved,
					);
				}
				return $key === $option ? $switch : $fallback;
			}
		);
		// Reached only once the gate lets issue() look at the template.
		Functions\when( 'get_post' )->justReturn( null );

		$payload = array(
			'email'  => 'jane@example.test',
			'fields' => array(),
		);
		$issued  = ( new AutomationDiscount() )->issue( $trigger, $payload );

		self::assertFalse( AutomationDiscount::automation_enabled( $trigger ) );
		self::assertSame(
			array(
				'fields' => array(),
				'note'   => '',
			),
			$issued,
			'An automation that is off gets no code and no note — its discount setting is only kept.'
		);

		$switch = $on;
		$issued = ( new AutomationDiscount() )->issue( $trigger, $payload );

		self::assertTrue( AutomationDiscount::automation_enabled( $trigger ) );
		self::assertStringStartsWith( 'Sent without a discount code: ', $issued['note'], 'Switched on, issue() goes on to the template.' );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: mixed, 3: mixed}>
	 */
	public static function automation_switches(): array {
		return array(
			'welcome'        => array( 'welcome', 'smly_plus_welcome_enabled', '', '1' ),
			'first order'    => array( 'first_order', 'smly_plus_first_order_enabled', false, true ),
			'abandoned cart' => array(
				'abandoned_cart',
				Options::ABANDONED_CART_STATUS_OPTION,
				array(
					'enabled'          => false,
					'autoresponder_id' => 0,
				),
				array(
					'enabled'          => true,
					'autoresponder_id' => 0,
				),
			),
			'back-in-stock'  => array( 'stock_alert', StockAlerts::OPTION_OWN, '', '1' ),
		);
	}

	public function test_a_codes_last_day_is_that_many_days_after_today_in_the_store_timezone(): void {
		$tallinn = new \DateTimeZone( 'Europe/Tallinn' );
		// 22:30 UTC on 23 October is already 24 October in Tallinn.
		$now = ( new \DateTimeImmutable( '2026-10-23 22:30:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();

		[ $expires, $last_day ] = AutomationDiscount::expiry( $now, 7, $tallinn, null );

		self::assertSame( '2026-10-31', $last_day );
		self::assertSame(
			( new \DateTimeImmutable( '2026-10-31 23:59:59', $tallinn ) )->getTimestamp(),
			$expires,
			'The code works until the end of its last day.'
		);
	}

	public function test_a_code_never_outlives_its_template(): void {
		$tallinn = new \DateTimeZone( 'Europe/Tallinn' );
		$now     = ( new \DateTimeImmutable( '2026-10-23 12:00:00', $tallinn ) )->getTimestamp();
		// WooCommerce's own expiry date: the coupon expires at 00:00 of that day.
		$template = ( new \DateTimeImmutable( '2026-10-27 00:00:00', $tallinn ) )->getTimestamp();

		[ $expires, $last_day ] = AutomationDiscount::expiry( $now, 30, $tallinn, $template );

		self::assertSame( $template, $expires );
		self::assertSame( '2026-10-26', $last_day, 'The template works through the day before its expiry date.' );
	}

	public function test_a_template_ending_later_leaves_the_codes_own_last_day(): void {
		$utc      = new \DateTimeZone( 'UTC' );
		$now      = ( new \DateTimeImmutable( '2026-10-23 12:00:00', $utc ) )->getTimestamp();
		$template = ( new \DateTimeImmutable( '2027-01-01 00:00:00', $utc ) )->getTimestamp();

		[ $expires, $last_day ] = AutomationDiscount::expiry( $now, 1, $utc, $template );

		self::assertSame( '2026-10-24', $last_day );
		self::assertSame( ( new \DateTimeImmutable( '2026-10-24 23:59:59', $utc ) )->getTimestamp(), $expires );
	}

	public function test_a_code_sent_again_carries_the_last_day_it_was_made_with(): void {
		// Audit M1: an unused code goes out again with the last day read back
		// from its stored expiry — the same day the first email gave.
		$tallinn = new \DateTimeZone( 'Europe/Tallinn' );
		$now     = ( new \DateTimeImmutable( '2026-10-23 22:30:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
		$capped  = ( new \DateTimeImmutable( '2026-10-27 00:00:00', $tallinn ) )->getTimestamp();

		foreach ( array( null, $capped ) as $template_expires ) {
			[ $expires, $last_day ] = AutomationDiscount::expiry( $now, 7, $tallinn, $template_expires );
			self::assertSame( $last_day, AutomationDiscount::last_day( $expires, $tallinn ) );
		}
	}

	public function test_an_erasure_takes_out_only_the_requesters_address_in_any_letter_case(): void {
		// CON-213: a used code keeps every other allowed email.
		self::assertSame(
			array( 'jäne@example.test', 'xjane@example.test', '*@example.test', 'john@example.test' ),
			AutomationDiscount::restrictions_without(
				array( 'jäne@example.test', 'Jane@Example.test', 'xjane@example.test', ' jane@example.test ', '*@example.test', 'john@example.test' ),
				'JANE@example.TEST'
			),
			'An accent, a longer address and a wildcard are someone else.'
		);
		self::assertSame( array(), AutomationDiscount::restrictions_without( array( 'jane@example.test', 7 ), 'jane@example.test' ) );
	}

	public function test_a_code_is_restricted_only_to_exactly_the_shoppers_address(): void {
		// CON-214: what WooCommerce stored must be the address itself, alone.
		self::assertTrue( AutomationDiscount::restricts_to_exactly( array( 'jane@example.test' ), 'jane@example.test' ) );

		self::assertFalse( AutomationDiscount::restricts_to_exactly( array( 'jne@example.test' ), 'jäne@example.test' ), 'Rewritten: another address.' );
		self::assertFalse( AutomationDiscount::restricts_to_exactly( array(), 'ä@example.test' ), 'Nothing left: anyone could use it.' );
		self::assertFalse( AutomationDiscount::restricts_to_exactly( array( 'Jane@example.test' ), 'jane@example.test' ), 'Byte for byte.' );
		self::assertFalse( AutomationDiscount::restricts_to_exactly( array( 'jane@example.test', 'john@example.test' ), 'jane@example.test' ) );
		self::assertFalse( AutomationDiscount::restricts_to_exactly( array( '*@example.test' ), '*@example.test' ), 'A wildcard matches other addresses.' );
		self::assertFalse( AutomationDiscount::restricts_to_exactly( array( '' ), '' ) );
	}
}
