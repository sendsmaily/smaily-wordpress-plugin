<?php
/**
 * A WooCommerce Memberships store played for MemberPriceGroups (CON-382).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Support;

use Smaily\Connect\Smaily\RecEngine\MemberPriceGroups;

/**
 * Memberships is a paid plugin, absent from the test runs: this subclass
 * answers every read of it from public fields, so no global
 * `wc_memberships()` is defined for later tests (CLAUDE.md CON-507).
 */
class PlayedMemberships extends MemberPriceGroups {

	public bool $plugin_active = true;

	/** @var array<int, int> Published plans with an active discount rule. */
	public array $plans = array();

	/** @var array<int, array<int, int>> User id => plans of their access-giving memberships. */
	public array $memberships = array();

	/** @var array<int, array<int, int>>|null User id => plans Memberships confirms active; null = $memberships. */
	public ?array $active = null;

	/** @var array<int, float> User id => the member price get_discounted_price() answers for every product. */
	public array $member_price = array();

	/** @var array<int, int> Product ids Memberships excludes from member discounts. */
	public array $excluded = array();

	/** @var array<int, int> User ids with no discount on any product. */
	public array $no_discount = array();

	/** @var array<int|string, mixed>|null YITH price rules; null = active but unreadable. */
	public ?array $yith = array();

	/** @var array<string, array<int, int>|null> "<product id>:<taxonomy>" => term ids. */
	public array $terms = array();

	/** @var array<int, int> The users asked for a member price, in order. */
	public array $asked = array();

	public bool $cart_items = false;

	protected function request_has_cart_items(): bool {
		return $this->cart_items;
	}

	protected function available(): bool {
		return $this->plugin_active;
	}

	protected function discount_plan_ids(): array {
		return $this->plans;
	}

	protected function member_rows( array $plan_ids ): array {
		$rows = array();
		foreach ( $this->memberships as $user_id => $held ) {
			foreach ( $held as $plan_id ) {
				if ( in_array( $plan_id, $plan_ids, true ) ) {
					$rows[] = array(
						'user_id' => $user_id,
						'plan_id' => $plan_id,
					);
				}
			}
		}
		return $rows;
	}

	protected function is_active_member( int $user_id, int $plan_id ): bool {
		$active = $this->active ?? $this->memberships;
		return in_array( $plan_id, $active[ $user_id ] ?? array(), true );
	}

	protected function excluded_from_member_discounts( \WC_Product $unit ): bool {
		return in_array( (int) $unit->get_id(), $this->excluded, true );
	}

	protected function has_member_discount( \WC_Product $unit, int $user_id ): bool {
		return ! in_array( $user_id, $this->no_discount, true );
	}

	protected function discounted_price( float $price, \WC_Product $unit, int $user_id ): ?float {
		$this->asked[] = $user_id;
		return $this->member_price[ $user_id ] ?? null;
	}

	protected function yith_price_rules(): ?array {
		return $this->yith;
	}

	protected function term_ids( int $product_id, string $taxonomy ): ?array {
		$key = $product_id . ':' . $taxonomy;
		return array_key_exists( $key, $this->terms ) ? $this->terms[ $key ] : array();
	}
}
