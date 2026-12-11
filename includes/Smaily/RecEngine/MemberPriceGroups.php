<?php
/**
 * WooCommerce Memberships discount plans → engine price groups (CON-382).
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\Support\SkuResolver;
use Smaily\Connect\Support\DebugLog;

/**
 * The price groups of contract v1.36.0 (§3 `group_prices`, §4
 * `price_group`) on a WooCommerce Memberships store.
 *
 * A member's plan discounts stack, so a customer's group is the SET of the
 * plans they are an active member of that carry an active purchasing
 * discount rule, keyed by the plans' post ids in ascending order:
 * `<prefix>wcm-<id>.<id>`. A product's price for a group is what
 * Memberships gives ONE real active member of exactly that set — the
 * representative, the lowest user id whose plans match — for one unit:
 * `get_discounted_price()`, after the same product exclusion and
 * has-discount checks Memberships' own price filter makes. The
 * representative's id stays here: it is never sent and never logged.
 *
 * Only a group whose price is lower than the public `price` is sent, at
 * most 50 per product, the sets with the most members first. A product that
 * Memberships excludes from member discounts, or that a YITH Dynamic
 * Pricing price rule targets (directly, by category or by tag), carries no
 * group prices — YITH prices only for the current request's user, so the
 * member price there cannot be asked. A YITH rule for all products, or
 * YITH rules that cannot be read, leave out every product's group prices.
 *
 * Called only where the catalogue and customer rows are built — Action
 * Scheduler runs, never a shopper's request: Memberships reads the current
 * cart for a plan the member does not hold when "apply discounts when
 * purchasing a membership" is on, so a request with cart items gets no
 * group prices. Without Memberships every answer is
 * empty, so the rows are unchanged. The plugin is paid and not in wp-env:
 * every read of it is a protected method a test can answer.
 */
class MemberPriceGroups {

	/** The key's platform part: `<prefix>wcm-<plan id>.<plan id>`. */
	public const KEY_PREFIX = 'wcm-';

	/** Contract §3: at most 50 groups per product. */
	public const MAX_GROUPS = 50;

	/** Contract §3: a group name is 1–72 characters. */
	public const MAX_KEY_LENGTH = 72;

	/** How long one read of the plans and their members is reused. */
	private const SNAPSHOT_SECONDS = 60;

	/** The YITH Dynamic Pricing rule modes that change a product's price. */
	private const YITH_PRICE_RULE_MODES = array( 'bulk', 'discount_whole', 'category_discount', 'special_offer', 'bogo', 'gift_products' );

	/**
	 * The discount plans and when they were read; the member sets and the
	 * YITH index are built from them only when a product asks.
	 *
	 * @var array{at: int, plans: array<int, int>, sets?: array<int, array{plans: array<int, int>, key: string, user: int}>, yith?: array{all: bool, products: array<int, int>, categories: array<int, int>, tags: array<int, int>}}|null
	 */
	private ?array $snapshot = null;

	/**
	 * The key of the user's set of discount plans; '' when they hold none,
	 * without Memberships, or when it cannot be read.
	 */
	public function customer_group( int $user_id ): string {
		if ( $user_id <= 0 || ! $this->available() ) {
			return '';
		}
		try {
			return $this->key( $this->active_discount_plans( $user_id, $this->plans() ) );
		} catch ( \Throwable $e ) {
			DebugLog::write( '[smaily-connect price-groups] customer group not read: ' . DebugLog::where( $e ) );
			return '';
		}
	}

	/**
	 * A catalogue unit's group prices for its public price; empty when it
	 * has none, without Memberships, or when they cannot be read (the row
	 * then shows every customer the public price). The price is the one
	 * entered, which Memberships discounts; `$shown` turns an entered price
	 * into the one the row sends (CON-518), for the public price and each
	 * group price alike.
	 *
	 * @param callable(float): float|null $shown
	 * @return array<string, float> Group key => price.
	 */
	public function product_prices( \WC_Product $unit, float $price, ?callable $shown = null ): array {
		if ( ! $this->available() ) {
			return array();
		}
		try {
			// A cart with items is a shopper's request: Memberships would read
			// it for the plans the representative does not hold.
			return $this->request_has_cart_items() ? array() : $this->prices_for( $unit, $price, $shown ?? static fn ( float $amount ): float => $amount );
		} catch ( \Throwable $e ) {
			DebugLog::write( '[smaily-connect price-groups] group prices not read: ' . DebugLog::where( $e ) );
			return array();
		}
	}

	/**
	 * @param callable(float): float $shown
	 * @return array<string, float>
	 */
	private function prices_for( \WC_Product $unit, float $price, callable $shown ): array {
		$public = round( $shown( $price ), 2 );
		if ( $public < 0.01 ) {
			return array();
		}
		$sets = $this->sets();
		if ( $sets === array() ) {
			return array();
		}
		if ( $this->yith_targets( $unit, $this->yith() ) || $this->excluded_from_member_discounts( $unit ) ) {
			return array();
		}

		$prices = array();
		foreach ( $sets as $set ) {
			if ( count( $prices ) >= self::MAX_GROUPS ) {
				break;
			}
			if ( ! $this->has_member_discount( $unit, $set['user'] ) ) {
				continue;
			}
			$group = $this->discounted_price( $price, $unit, $set['user'] );
			if ( $group === null ) {
				continue;
			}
			$group = round( $shown( $group ), 2 );
			if ( $group >= 0.01 && $group < $public ) {
				$prices[ $set['key'] ] = $group;
			}
		}
		return $prices;
	}

	/**
	 * `<prefix>wcm-<id>.<id>`; '' for no plans or a key over 72 characters
	 * (such a set is not sent).
	 *
	 * @param array<int, int> $plans Ascending plan ids.
	 */
	private function key( array $plans ): string {
		if ( $plans === array() ) {
			return '';
		}
		$key = SkuResolver::prefix() . self::KEY_PREFIX . implode( '.', $plans );
		return strlen( $key ) <= self::MAX_KEY_LENGTH ? $key : '';
	}

	/**
	 * The discount plans in ascending order — read once, reused for
	 * SNAPSHOT_SECONDS with the sets and the YITH index built from them.
	 *
	 * @return array<int, int>
	 */
	private function plans(): array {
		$now = time();
		if ( $this->snapshot === null || $now - $this->snapshot['at'] >= self::SNAPSHOT_SECONDS ) {
			$plans = array_values( array_unique( array_map( 'intval', $this->discount_plan_ids() ) ) );
			sort( $plans );
			$this->snapshot = array(
				'at'    => $now,
				'plans' => $plans,
			);
			DebugLog::write( sprintf( '[smaily-connect price-groups] discount plans=%d', count( $plans ) ) );
		}
		return $this->snapshot['plans'];
	}

	/**
	 * The member sets of the current plans, each with a representative.
	 *
	 * @return array<int, array{plans: array<int, int>, key: string, user: int}>
	 */
	private function sets(): array {
		$plans = $this->plans();
		if ( ! isset( $this->snapshot['sets'] ) ) {
			$this->snapshot['sets'] = $plans === array() ? array() : $this->member_sets( $plans );
			DebugLog::write( sprintf( '[smaily-connect price-groups] groups=%d', count( $this->snapshot['sets'] ) ) );
		}
		return $this->snapshot['sets'];
	}

	/**
	 * What the YITH price rules target, read once per plans read.
	 *
	 * @return array{all: bool, products: array<int, int>, categories: array<int, int>, tags: array<int, int>}
	 */
	private function yith(): array {
		$this->plans();
		if ( ! isset( $this->snapshot['yith'] ) ) {
			$this->snapshot['yith'] = $this->yith_index();
		}
		return $this->snapshot['yith'];
	}

	/**
	 * Each set of discount plans some member holds, the sets with the most
	 * members first, with its key and its representative: the lowest user
	 * id whose active plans Memberships confirms are exactly that set. A set
	 * whose key is over 72 characters is left out (it is not sent).
	 *
	 * @param array<int, int> $plans Ascending discount plan ids.
	 * @return array<int, array{plans: array<int, int>, key: string, user: int}>
	 */
	private function member_sets( array $plans ): array {
		$by_user = array();
		foreach ( $this->member_rows( $plans ) as $row ) {
			$by_user[ (int) $row['user_id'] ][] = (int) $row['plan_id'];
		}
		ksort( $by_user );

		$candidates = array();
		foreach ( $by_user as $user_id => $held ) {
			if ( $user_id <= 0 ) {
				continue;
			}
			$held = array_values( array_unique( $held ) );
			sort( $held );
			$candidates[ implode( '.', $held ) ][] = $user_id;
		}
		uksort(
			$candidates,
			static function ( $a, $b ) use ( $candidates ): int {
				$by_members = count( $candidates[ $b ] ) <=> count( $candidates[ $a ] );
				return $by_members !== 0 ? $by_members : strcmp( (string) $a, (string) $b );
			}
		);

		$sets = array();
		foreach ( $candidates as $set => $users ) {
			$wanted = array_map( 'intval', explode( '.', (string) $set ) );
			$key    = $this->key( $wanted );
			if ( $key === '' ) {
				continue;
			}
			foreach ( $users as $user_id ) {
				if ( $this->active_discount_plans( $user_id, $plans ) === $wanted ) {
					$sets[] = array(
						'plans' => $wanted,
						'key'   => $key,
						'user'  => $user_id,
					);
					break;
				}
			}
		}
		return $sets;
	}

	/**
	 * The discount plans the user is an active member of, as Memberships'
	 * discount rules ask it (`wc_memberships_is_user_active_member()`).
	 *
	 * @param array<int, int> $plans Ascending discount plan ids.
	 * @return array<int, int>
	 */
	private function active_discount_plans( int $user_id, array $plans ): array {
		$held = array();
		foreach ( $plans as $plan_id ) {
			if ( $this->is_active_member( $user_id, $plan_id ) ) {
				$held[] = $plan_id;
			}
		}
		return $held;
	}

	/**
	 * Whether a YITH price rule targets the unit (its id, its parent's id,
	 * or a category or tag of the parent, ancestors included).
	 *
	 * @param array{all: bool, products: array<int, int>, categories: array<int, int>, tags: array<int, int>} $index
	 */
	private function yith_targets( \WC_Product $unit, array $index ): bool {
		if ( $index['all'] ) {
			return true;
		}
		$id     = (int) $unit->get_id();
		$parent = (int) $unit->get_parent_id() > 0 ? (int) $unit->get_parent_id() : $id;
		if ( array_intersect( array( $id, $parent ), $index['products'] ) !== array() ) {
			return true;
		}
		foreach ( array(
			'product_cat' => $index['categories'],
			'product_tag' => $index['tags'],
		) as $taxonomy => $targets ) {
			if ( $targets === array() ) {
				continue;
			}
			$terms = $this->term_ids( $parent, $taxonomy );
			if ( $terms === null || array_intersect( $terms, $targets ) !== array() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * What the YITH price rules target. A rule for all products, a rule
	 * whose target cannot be read, or rules that cannot be read at all set
	 * `all`.
	 *
	 * @return array{all: bool, products: array<int, int>, categories: array<int, int>, tags: array<int, int>}
	 */
	private function yith_index(): array {
		$index = array(
			'all'        => false,
			'products'   => array(),
			'categories' => array(),
			'tags'       => array(),
		);
		$rules = $this->yith_price_rules();
		if ( $rules === null ) {
			$index['all'] = true;
			return $index;
		}

		$lists = array(
			'specific_products'   => array( 'get_rule_for_product_list', 'products' ),
			'specific_categories' => array( 'get_rule_for_categories_list', 'categories' ),
			'specific_tag'        => array( 'get_rule_for_tags_list', 'tags' ),
		);
		foreach ( $rules as $rule ) {
			$for = is_object( $rule ) && method_exists( $rule, 'get_rule_for' ) ? (string) $rule->get_rule_for() : '';
			if ( ! isset( $lists[ $for ] ) || ! method_exists( $rule, $lists[ $for ][0] ) ) {
				$index['all'] = true;
				continue;
			}
			list( $method, $bucket ) = $lists[ $for ];
			foreach ( (array) $rule->$method() as $id ) {
				$index[ $bucket ][] = (int) $id;
			}
		}
		return $index;
	}

	/**
	 * Whether WooCommerce Memberships is active with the parts read here.
	 * Protected so tests can stand in for the paid plugin.
	 */
	protected function available(): bool {
		if ( ! function_exists( 'wc_memberships' ) || ! function_exists( 'wc_memberships_is_user_active_member' ) ) {
			return false;
		}
		$memberships = \wc_memberships();
		return is_object( $memberships )
			&& method_exists( $memberships, 'get_rules_instance' )
			&& method_exists( $memberships, 'get_member_discounts_instance' )
			&& method_exists( $memberships, 'get_user_memberships_instance' );
	}

	/** Whether this request carries a WooCommerce cart with items. */
	protected function request_has_cart_items(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		$cart = \WC()->cart;
		return is_object( $cart ) && ! $cart->is_empty();
	}

	/**
	 * The published plans with an active purchasing discount rule.
	 *
	 * @return array<int, int>
	 */
	protected function discount_plan_ids(): array {
		$plans = array();
		foreach ( (array) \wc_memberships()->get_rules_instance()->get_rules( array( 'rule_type' => 'purchasing_discount' ) ) as $rule ) {
			if ( ! is_object( $rule ) || ! $rule->is_active() ) {
				continue;
			}
			$plan_id = (int) $rule->get_membership_plan_id();
			if ( $plan_id > 0 && get_post_status( $plan_id ) === 'publish' ) {
				$plans[] = $plan_id;
			}
		}
		return $plans;
	}

	/**
	 * The membership statuses that give access (Memberships: active,
	 * complimentary, free trial, pending cancellation), without `wcm-`.
	 *
	 * @return array<int, string>
	 */
	protected function active_access_statuses(): array {
		return array_map( 'strval', (array) \wc_memberships()->get_user_memberships_instance()->get_active_access_membership_statuses() );
	}

	/**
	 * (user, plan) of every user membership of the plans in a status that
	 * gives access. A failed query answers none.
	 *
	 * @param array<int, int> $plan_ids
	 * @return array<int, array{user_id: int|string, plan_id: int|string}>
	 */
	protected function member_rows( array $plan_ids ): array {
		global $wpdb;

		$statuses = array();
		foreach ( $this->active_access_statuses() as $status ) {
			$statuses[] = 'wcm-' . $status;
		}
		if ( $statuses === array() || $plan_ids === array() ) {
			return array();
		}

		$status_in = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$plan_in   = implode( ', ', array_fill( 0, count( $plan_ids ), '%d' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- {$wpdb->posts} is core's table name; {$status_in} / {$plan_in} are placeholder lists, every value goes through $wpdb->prepare().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_author AS user_id, post_parent AS plan_id FROM {$wpdb->posts} WHERE post_type = 'wc_user_membership' AND post_status IN ( {$status_in} ) AND post_parent IN ( {$plan_in} )",
				array_merge( $statuses, $plan_ids )
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter

		return is_array( $rows ) ? $rows : array();
	}

	/** `wc_memberships_is_user_active_member()` — what the discount rules ask. */
	protected function is_active_member( int $user_id, int $plan_id ): bool {
		return function_exists( 'wc_memberships_is_user_active_member' )
			&& (bool) \wc_memberships_is_user_active_member( $user_id, $plan_id );
	}

	/** Memberships' own product exclusion (per product, and on-sale products when set). */
	protected function excluded_from_member_discounts( \WC_Product $unit ): bool {
		return (bool) \wc_memberships()->get_member_discounts_instance()->is_product_excluded_from_member_discounts( $unit );
	}

	/** Whether the user's plans give a discount on the unit (variation: its parent's and categories' rules too). */
	protected function has_member_discount( \WC_Product $unit, int $user_id ): bool {
		return (bool) \wc_memberships()->get_member_discounts_instance()->user_has_member_discount( $unit, $user_id );
	}

	/** The user's member price for one unit; null when no discount applies. */
	protected function discounted_price( float $price, \WC_Product $unit, int $user_id ): ?float {
		$discounted = \wc_memberships()->get_member_discounts_instance()->get_discounted_price( $price, $unit, $user_id );
		return is_numeric( $discounted ) ? (float) $discounted : null;
	}

	/**
	 * The YITH Dynamic Pricing price rules: none when the plugin is not
	 * active, null when it is active and its rules cannot be read.
	 *
	 * @return array<int|string, mixed>|null
	 */
	protected function yith_price_rules(): ?array {
		if ( ! function_exists( 'ywdpd_get_price_rules' ) ) {
			return defined( 'YITH_YWDPD_VERSION' ) ? null : array();
		}
		$rules = \ywdpd_get_price_rules( self::YITH_PRICE_RULE_MODES );
		return is_array( $rules ) ? $rules : null;
	}

	/**
	 * The product's terms of the taxonomy with their ancestors; null when
	 * they cannot be read.
	 *
	 * @return array<int, int>|null
	 */
	protected function term_ids( int $product_id, string $taxonomy ): ?array {
		$terms = wp_get_post_terms( $product_id, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_array( $terms ) ) {
			return null;
		}
		$ids = array();
		foreach ( $terms as $term_id ) {
			$ids[] = (int) $term_id;
			foreach ( get_ancestors( (int) $term_id, $taxonomy, 'taxonomy' ) as $ancestor ) {
				$ids[] = (int) $ancestor;
			}
		}
		return $ids;
	}
}
