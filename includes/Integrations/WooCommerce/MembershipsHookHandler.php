<?php
/**
 * WooCommerce Memberships changes → the price groups the engine holds.
 *
 * @package Smaily\Connect\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace Smaily\Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\RecEngineSettings;

/**
 * Keeps contract v1.36.0's price groups current on a WooCommerce
 * Memberships store (CON-382, see MemberPriceGroups):
 *
 *   - A membership created, saved, moved to another status (activated,
 *     expired, cancelled, paused …), transferred or deleted queues the
 *     customer's row again — the flusher builds it with the customer's
 *     group at send time, or `null` when they left every discount plan.
 *   - A change of the plans' purchasing discount rules (the one option
 *     `wc_memberships_rules`), a discount plan published, unpublished or
 *     deleted, or the "exclude on-sale products" setting changed restarts
 *     the products import, which builds every product again with its
 *     group prices. When the set of plans with a discount changes, every
 *     customer's group key changes, so the customers import restarts too.
 *
 * The hooks fire only with Memberships active; a store without it never
 * reaches this class. Restarts wait for a Campaign Intelligence connection,
 * and each import restarts at most once per request (a plan save can write
 * the rules and change the plan's status in the same request).
 */
final class MembershipsHookHandler {

	/** Memberships' rules option and plan post type. */
	public const RULES_OPTION = 'wc_memberships_rules';
	public const PLAN_POST_TYPE = 'wc_membership_plan';

	/** @var array<string, true> Imports restarted in this request. */
	private static array $restarted = array();

	private CustomerHookHandler $customers;
	private RecEngineSettings $settings;

	/** @var callable(string): bool Restarts the import of a job type; whether it started. */
	private $restart_import;

	/**
	 * @param callable(string): bool $restart_import Restarts an import as "Import now" does.
	 */
	public function __construct( CustomerHookHandler $customers, RecEngineSettings $settings, callable $restart_import ) {
		$this->customers      = $customers;
		$this->settings       = $settings;
		$this->restart_import = $restart_import;
	}

	/**
	 * `wc_memberships_user_membership_created` / `…_saved` ($plan, $args).
	 *
	 * @param mixed $plan Unused.
	 * @param mixed $args {user_id, user_membership_id, is_update}.
	 */
	public function on_membership_saved( $plan, $args = array() ): void {
		if ( is_array( $args ) && isset( $args['user_id'] ) ) {
			$this->customers->on_price_group_change( (int) $args['user_id'] );
		}
	}

	/**
	 * `wc_memberships_user_membership_status_changed` ($membership, $old,
	 * $new) and `…_deleted` ($membership).
	 *
	 * @param mixed $membership The user membership.
	 */
	public function on_membership_changed( $membership ): void {
		if ( is_object( $membership ) && method_exists( $membership, 'get_user_id' ) ) {
			$this->customers->on_price_group_change( (int) $membership->get_user_id() );
		}
	}

	/**
	 * `wc_memberships_user_membership_transferred` ($membership, $new_owner,
	 * $previous_owner): both owners' groups change.
	 *
	 * @param mixed $membership     Unused.
	 * @param mixed $new_owner      WP_User.
	 * @param mixed $previous_owner WP_User.
	 */
	public function on_membership_transferred( $membership, $new_owner = null, $previous_owner = null ): void {
		foreach ( array( $new_owner, $previous_owner ) as $owner ) {
			if ( $owner instanceof \WP_User ) {
				$this->customers->on_price_group_change( (int) $owner->ID );
			}
		}
	}

	/**
	 * `update_option_wc_memberships_rules` ($old, $new).
	 *
	 * @param mixed $old_rules
	 * @param mixed $new_rules
	 */
	public function on_rules_updated( $old_rules, $new_rules ): void {
		$before = self::discount_rules( $old_rules );
		$after  = self::discount_rules( $new_rules );
		if ( $before === $after ) {
			return;
		}
		$this->restart( 'products' );
		if ( self::plan_ids( $before ) !== self::plan_ids( $after ) ) {
			$this->restart( 'customers' );
		}
	}

	/**
	 * `add_option_wc_memberships_rules` ($option, $value).
	 *
	 * @param mixed $option Unused.
	 * @param mixed $rules
	 */
	public function on_rules_added( $option, $rules ): void {
		$this->on_rules_updated( array(), $rules );
	}

	/**
	 * `transition_post_status` ($new, $old, $post): a discount plan that is
	 * published or stops being published.
	 *
	 * @param mixed $new_status
	 * @param mixed $old_status
	 * @param mixed $post
	 */
	public function on_plan_status( $new_status, $old_status, $post ): void {
		if ( ! $post instanceof \WP_Post || $post->post_type !== self::PLAN_POST_TYPE ) {
			return;
		}
		if ( ( $new_status === 'publish' ) === ( $old_status === 'publish' ) ) {
			return;
		}
		$this->plan_changed( (int) $post->ID );
	}

	/**
	 * `before_delete_post` ($post_id): a published discount plan deleted
	 * without the trash.
	 *
	 * @param mixed $post_id
	 */
	public function on_plan_deleted( $post_id ): void {
		$post_id = (int) $post_id;
		if ( get_post_type( $post_id ) === self::PLAN_POST_TYPE && get_post_status( $post_id ) === 'publish' ) {
			$this->plan_changed( $post_id );
		}
	}

	/**
	 * `update_option_wc_memberships_exclude_on_sale_products_from_member_discounts`:
	 * every on-sale product's member price changes.
	 */
	public function on_exclude_on_sale_changed(): void {
		$this->restart( 'products' );
	}

	/**
	 * Forget the imports restarted in this request. Tests use it between
	 * cases; production never calls it (the static is request-scoped).
	 */
	public static function reset_restarted(): void {
		self::$restarted = array();
	}

	private function plan_changed( int $plan_id ): void {
		$plans = self::plan_ids( self::discount_rules( get_option( self::RULES_OPTION, array() ) ) );
		if ( in_array( $plan_id, $plans, true ) ) {
			$this->restart( 'products' );
			$this->restart( 'customers' );
		}
	}

	private function restart( string $job_type ): void {
		if ( isset( self::$restarted[ $job_type ] ) || ! $this->settings->is_connected() ) {
			return;
		}
		self::$restarted[ $job_type ] = true;
		( $this->restart_import )( $job_type );
	}

	/**
	 * The active purchasing discount rules of Memberships' stored rules, in
	 * a stable order.
	 *
	 * @param mixed $rules The `wc_memberships_rules` option value.
	 * @return array<int, array<string, mixed>>
	 */
	private static function discount_rules( $rules ): array {
		$discounts = array();
		foreach ( is_array( $rules ) ? $rules : array() as $rule ) {
			if ( is_array( $rule ) && ( $rule['rule_type'] ?? '' ) === 'purchasing_discount' && ( $rule['active'] ?? '' ) === 'yes' ) {
				ksort( $rule );
				$discounts[ (string) wp_json_encode( $rule ) ] = $rule;
			}
		}
		ksort( $discounts );
		return array_values( $discounts );
	}

	/**
	 * @param array<int, array<string, mixed>> $rules
	 * @return array<int, int>
	 */
	private static function plan_ids( array $rules ): array {
		$plans = array();
		foreach ( $rules as $rule ) {
			$plans[] = (int) ( $rule['membership_plan_id'] ?? 0 );
		}
		$plans = array_values( array_unique( $plans ) );
		sort( $plans );
		return $plans;
	}
}
