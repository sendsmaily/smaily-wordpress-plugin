<?php
/**
 * MembershipsHookHandler tests — WooCommerce Memberships changes that move
 * a price group queue the customer or restart an import (CON-382).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Integrations\WooCommerce;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\CustomerHookHandler;
use Smaily\Connect\Integrations\WooCommerce\MembershipsHookHandler;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Unit\Support\FakeRecEngineSettings;

final class MembershipsHookHandlerTest extends TestCase {

	/** @var array<int, int> Users queued again. */
	private array $queued = array();

	/** @var array<int, string> Imports restarted. */
	private array $restarted = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		MembershipsHookHandler::reset_restarted();
		$this->queued    = array();
		$this->restarted = array();
	}

	protected function tearDown(): void {
		MembershipsHookHandler::reset_restarted();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_every_membership_change_queues_its_customer_again(): void {
		$handler    = $this->handler();
		$membership = new class() {
			public function get_user_id(): int {
				return 42;
			}
		};

		$handler->on_membership_saved( null, array( 'user_id' => 41, 'user_membership_id' => 900, 'is_update' => true ) );
		$handler->on_membership_changed( $membership );
		$handler->on_membership_transferred( $membership, $this->user( 43 ), $this->user( 44 ) );

		self::assertSame( array( 41, 42, 43, 44 ), $this->queued, 'A transfer moves both owners.' );
		self::assertSame( array(), $this->restarted );
	}

	public function test_a_discount_rule_change_restarts_the_products_import(): void {
		$before = array( $this->rule( 12, '15' ), $this->rule( 30, '25' ), $this->restriction( 12 ) );
		$after  = array( $this->rule( 12, '20' ), $this->rule( 30, '25' ), $this->restriction( 12 ) );

		$this->handler()->on_rules_updated( $before, $after );

		self::assertSame( array( 'products' ), $this->restarted, 'Same discount plans: the customers keep their keys.' );
	}

	public function test_a_new_discount_plan_restarts_the_customers_import_too(): void {
		$this->handler()->on_rules_updated( array( $this->rule( 12, '15' ) ), array( $this->rule( 12, '15' ), $this->rule( 30, '25' ) ) );

		self::assertSame( array( 'products', 'customers' ), $this->restarted );
	}

	public function test_a_rule_change_outside_the_discounts_restarts_nothing(): void {
		$rules = array( $this->rule( 12, '15' ), $this->rule( 30, '25' ) );

		$this->handler()->on_rules_updated(
			array_merge( $rules, array( $this->restriction( 12 ) ) ),
			array_merge( array_reverse( $rules ), array( $this->restriction( 30 ) ) )
		);
		$inactive           = $this->rule( 40, '10' );
		$inactive['active'] = 'no';
		$this->handler()->on_rules_added( MembershipsHookHandler::RULES_OPTION, array( $inactive ) );

		self::assertSame( array(), $this->restarted, 'Content rules, rule order and inactive discounts do not move a price.' );
	}

	public function test_a_deleted_discount_plan_restarts_both_imports_once(): void {
		Functions\when( 'get_post_type' )->justReturn( MembershipsHookHandler::PLAN_POST_TYPE );
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Functions\when( 'get_option' )->justReturn( array( $this->rule( 12, '15' ) ) );
		$handler = $this->handler();

		$handler->on_plan_deleted( 30 );
		self::assertSame( array(), $this->restarted, 'A plan without a discount moves no price.' );

		$handler->on_plan_deleted( 12 );
		$handler->on_rules_updated( array( $this->rule( 12, '15' ) ), array() );
		self::assertSame( array( 'products', 'customers' ), $this->restarted, 'Each import restarts once in a request.' );
	}

	public function test_the_exclude_on_sale_setting_restarts_the_products_import(): void {
		$this->handler()->on_exclude_on_sale_changed();

		self::assertSame( array( 'products' ), $this->restarted );
	}

	public function test_nothing_restarts_without_a_connection(): void {
		$this->handler( false )->on_rules_updated( array(), array( $this->rule( 12, '15' ) ) );

		self::assertSame( array(), $this->restarted );
	}

	private function handler( bool $connected = true ): MembershipsHookHandler {
		$queued    =& $this->queued;
		$restarted =& $this->restarted;
		$settings  = new FakeRecEngineSettings( $connected );
		$customers = new class( $settings, $queued ) extends CustomerHookHandler {
			/** @var array<int, int> */
			private array $queued;

			/** @param array<int, int> $queued */
			public function __construct( FakeRecEngineSettings $settings, array &$queued ) {
				parent::__construct( new IngestQueue(), $settings );
				$this->queued =& $queued;
			}

			public function on_price_group_change( int $user_id ): void {
				$this->queued[] = $user_id;
			}
		};

		return new MembershipsHookHandler(
			$customers,
			$settings,
			static function ( string $job_type ) use ( &$restarted ): void {
				$restarted[] = $job_type;
			}
		);
	}

	/**
	 * A stored purchasing discount rule, as Memberships keeps it.
	 *
	 * @return array<string, mixed>
	 */
	private function rule( int $plan_id, string $amount ): array {
		return array(
			'id'                 => 'rule_' . $plan_id,
			'membership_plan_id' => $plan_id,
			'active'             => 'yes',
			'rule_type'          => 'purchasing_discount',
			'content_type'       => 'post_type',
			'content_type_name'  => 'product',
			'object_ids'         => array(),
			'discount_type'      => 'percentage',
			'discount_amount'    => $amount,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function restriction( int $plan_id ): array {
		return array(
			'id'                 => 'restrict_' . $plan_id,
			'membership_plan_id' => $plan_id,
			'rule_type'          => 'content_restriction',
		);
	}

	private function user( int $id ): \WP_User {
		$user     = new \WP_User();
		$user->ID = $id;
		return $user;
	}
}

if ( ! class_exists( \WP_User::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval(
		<<<'PHP'
class WP_User {
	public int $ID = 0;
	public string $user_email = '';
	public string $first_name = '';
	public string $last_name = '';
}
PHP
	);
}
