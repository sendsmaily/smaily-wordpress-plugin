<?php
/**
 * MemberPriceGroups tests — WooCommerce Memberships discount plan sets as
 * engine price groups (CON-382, contract v1.36.0 §3/§4).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily\RecEngine;

use Brain\Monkey;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\RecEngine\MemberPriceGroups;
use Smaily\Connect\Tests\Unit\Support\PlayedMemberships;
use Smaily\Connect\Tests\Unit\Support\StubsConnectionPrefix;

final class MemberPriceGroupsTest extends TestCase {

	use StubsConnectionPrefix;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->stub_connection_prefix( '' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_without_memberships_nothing_is_read_and_nothing_is_sent(): void {
		$groups                = $this->store();
		$groups->plugin_active = false;

		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) );
		self::assertSame( '', $groups->customer_group( 3 ) );
		self::assertSame( array(), $groups->asked, 'No member price is asked.' );
	}

	public function test_each_set_of_discount_plans_is_a_group_keyed_by_its_plan_ids(): void {
		$groups = $this->store();

		self::assertSame(
			array(
				'wcm-12'    => 15.3,
				'wcm-12.30' => 11.7,
			),
			$groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a )
		);
		self::assertSame( 'wcm-12.30', $groups->customer_group( 9 ), 'Plan ids ascending, whatever order they were joined in.' );
		self::assertSame( 'wcm-12', $groups->customer_group( 5 ) );
		self::assertSame( '', $groups->customer_group( 4 ), 'A delayed member holds no plan yet.' );
		self::assertSame( '', $groups->customer_group( 77 ), 'A customer without a discount plan has no group.' );
	}

	public function test_a_prefixed_connection_prefixes_the_group_keys(): void {
		$this->stub_connection_prefix( 'c2-' );
		$groups = $this->store();

		self::assertSame( array( 'c2-wcm-12', 'c2-wcm-12.30' ), array_keys( $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) ) );
		self::assertSame( 'c2-wcm-12.30', $groups->customer_group( 2 ) );
	}

	public function test_the_representative_is_the_lowest_member_whose_plans_memberships_confirms(): void {
		$groups = $this->store();
		// User 3's memberships list only plan 12, but Memberships confirms 30
		// too: user 3 is no member of the set {12}, so user 5 answers for it.
		$groups->active = array(
			2 => array( 12, 30 ),
			3 => array( 12, 30 ),
			5 => array( 12 ),
			9 => array( 12, 30 ),
		);

		$prices = $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a );

		self::assertSame( array( 5, 2 ), $groups->asked, 'One member per set, the lowest id confirmed.' );
		self::assertSame( 16.2, $prices['wcm-12'] );
	}

	public function test_only_a_price_below_the_public_price_is_sent(): void {
		$groups                  = $this->store();
		$groups->member_price[2] = 18.0;
		unset( $groups->member_price[3] );

		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ), 'Equal to the price, or no discount: no group.' );

		$groups              = $this->store();
		$groups->no_discount = array( 2 );
		self::assertSame( array( 'wcm-12' ), array_keys( $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) ) );
	}

	public function test_a_product_memberships_excludes_carries_no_group_prices(): void {
		$groups           = $this->store();
		$groups->excluded = array( 101 );

		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) );
		self::assertSame( array(), $groups->asked );
	}

	public function test_a_product_a_yith_price_rule_targets_carries_no_group_prices(): void {
		$variation = $this->product( 202, 200 );

		$groups       = $this->store();
		$groups->yith = array( $this->yith_rule( 'specific_products', array( 200 ) ) );
		self::assertSame( array(), $groups->product_prices( $variation, 18.0, fn ( float $a ): float => $a ), 'A rule on the parent covers its variation.' );

		$groups        = $this->store();
		$groups->yith  = array( $this->yith_rule( 'specific_categories', array( 40 ) ) );
		$groups->terms = array( '200:product_cat' => array( 41, 40 ) );
		self::assertSame( array(), $groups->product_prices( $variation, 18.0, fn ( float $a ): float => $a ), "A rule on the parent's category." );

		$groups        = $this->store();
		$groups->yith  = array( $this->yith_rule( 'specific_tag', array( 50 ) ) );
		$groups->terms = array( '200:product_tag' => array( 50 ) );
		self::assertSame( array(), $groups->product_prices( $variation, 18.0, fn ( float $a ): float => $a ), "A rule on the parent's tag." );

		$groups        = $this->store();
		$groups->yith  = array( $this->yith_rule( 'specific_categories', array( 40 ) ), $this->yith_rule( 'specific_products', array( 999 ) ) );
		$groups->terms = array( '200:product_cat' => array( 41 ) );
		self::assertCount( 2, $groups->product_prices( $variation, 18.0, fn ( float $a ): float => $a ), 'A product no rule targets keeps its group prices.' );
	}

	public function test_yith_rules_for_every_product_or_unreadable_rules_send_no_group_prices_at_all(): void {
		foreach ( array(
			'all products'      => array( $this->yith_rule( 'all_products', array() ) ),
			'an unknown target' => array( $this->yith_rule( 'specific_brands', array( 1 ) ) ),
			'no target'         => array( new \stdClass() ),
			'unreadable rules'  => null,
		) as $case => $rules ) {
			$groups       = $this->store();
			$groups->yith = $rules;
			self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ), $case );
		}

		$groups        = $this->store();
		$groups->yith  = array( $this->yith_rule( 'specific_categories', array( 40 ) ) );
		$groups->terms = array( '101:product_cat' => null );
		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ), "Terms that cannot be read count as targeted." );
	}

	public function test_at_most_fifty_groups_the_sets_with_most_members_first(): void {
		$groups        = new PlayedMemberships();
		$groups->plans = range( 1, 60 );
		$user          = 1;
		foreach ( range( 1, 60 ) as $plan ) {
			// Plan 60 has 2 members, every other plan one.
			foreach ( $plan === 60 ? array( 1, 2 ) : array( 1 ) as $unused ) {
				$groups->memberships[ $user ]  = array( $plan );
				$groups->member_price[ $user ] = 10.0;
				++$user;
			}
		}

		$prices = $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a );

		self::assertCount( MemberPriceGroups::MAX_GROUPS, $prices );
		self::assertSame( 'wcm-60', array_key_first( $prices ), 'The set with most members comes first.' );
		self::assertArrayHasKey( 'wcm-53', $prices, 'Ties in key order: 1, 10–19, 2, 20–29 … 5, 50–53.' );
		self::assertArrayNotHasKey( 'wcm-9', $prices );
	}

	public function test_a_set_whose_key_is_longer_than_72_characters_is_not_sent(): void {
		$long                     = range( 100001, 100012 );
		$groups                   = $this->store();
		$groups->plans            = array_merge( array( 12, 30 ), $long );
		$groups->memberships[60]  = $long;
		$groups->active[60]       = $long;
		$groups->member_price[60] = 5.0;

		self::assertSame( array( 'wcm-12', 'wcm-12.30' ), array_keys( $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) ) );
		self::assertSame( '', $groups->customer_group( 60 ) );
	}

	public function test_a_request_with_cart_items_asks_no_member_price(): void {
		$groups             = $this->store();
		$groups->cart_items = true;

		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) );
		self::assertSame( array(), $groups->asked );
	}

	public function test_a_failing_memberships_read_sends_no_group_prices(): void {
		$groups = new class() extends PlayedMemberships {
			protected function discounted_price( float $price, \WC_Product $unit, int $user_id ): ?float {
				throw new \RuntimeException( 'plugin failed' );
			}
		};
		$groups->plans       = array( 12 );
		$groups->memberships = array( 3 => array( 12 ) );

		self::assertSame( array(), $groups->product_prices( $this->product( 101 ), 18.0, fn ( float $a ): float => $a ) );
	}

	/**
	 * Plans 12 (from registration) and 30 (bought); 7 has one delayed member.
	 * Sets: {12} users 3, 5 — {12, 30} users 2, 9.
	 */
	private function store(): PlayedMemberships {
		$groups               = new PlayedMemberships();
		$groups->plans        = array( 30, 7, 12 );
		$groups->memberships  = array(
			5 => array( 12 ),
			3 => array( 12 ),
			9 => array( 30, 12 ),
			4 => array( 7 ),
			2 => array( 30, 12 ),
		);
		$groups->active       = array(
			5 => array( 12 ),
			3 => array( 12 ),
			9 => array( 12, 30 ),
			2 => array( 12, 30 ),
		);
		$groups->member_price = array(
			2 => 11.7,
			3 => 15.3,
			5 => 16.2,
			9 => 11.7,
		);
		return $groups;
	}

	/**
	 * @param array<int, int> $ids
	 */
	private function yith_rule( string $for, array $ids ): object {
		return new class( $for, $ids ) {
			private string $for;
			/** @var array<int, int> */
			private array $ids;

			/** @param array<int, int> $ids */
			public function __construct( string $for, array $ids ) {
				$this->for = $for;
				$this->ids = $ids;
			}
			public function get_rule_for(): string {
				return $this->for;
			}
			/** @return array<int, int> */
			public function get_rule_for_product_list(): array {
				return $this->ids;
			}
			/** @return array<int, int> */
			public function get_rule_for_categories_list(): array {
				return $this->ids;
			}
			/** @return array<int, int> */
			public function get_rule_for_tags_list(): array {
				return $this->ids;
			}
		};
	}

	private function product( int $id, int $parent_id = 0 ): \WC_Product {
		return new class( $id, $parent_id ) extends \WC_Product {
			private int $product_id;
			private int $parent;

			public function __construct( int $id, int $parent_id ) {
				$this->product_id = $id;
				$this->parent     = $parent_id;
			}
			public function get_id( $context = 'view' ) {
				return $this->product_id;
			}
			public function get_parent_id( $context = 'view' ) {
				return $this->parent;
			}
		};
	}
}
