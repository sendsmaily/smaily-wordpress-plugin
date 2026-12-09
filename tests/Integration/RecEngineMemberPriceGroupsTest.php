<?php
/**
 * Integration: WooCommerce Memberships price groups reach the mock engine
 * (CON-382, contract v1.36.0 §3 `group_prices`, §4 `price_group`).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\CatalogHookHandler;
use Smaily\Connect\Integrations\WooCommerce\CustomerHookHandler;
use Smaily\Connect\Integrations\WooCommerce\MembershipsHookHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerFlusher;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\IngestFlusher;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\MemberPriceGroups;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;

/**
 * WooCommerce Memberships is a paid plugin and is not in wp-env. Its data
 * is played with real posts — `wc_membership_plan` plans and
 * `wc_user_membership` memberships (author = user, parent = plan, status
 * `wcm-<status>`), the shape Memberships stores — so the member query runs
 * for real. Its PHP API is played by a MemberPriceGroups subclass built per
 * test (stacked percent discounts, the `_wc_memberships_exclude_discounts`
 * product flag), so no global `wc_memberships()` is defined for the rest of
 * the suite (CLAUDE.md CON-507).
 */
final class RecEngineMemberPriceGroupsTest extends TestCase {

	private const PREFIX = 'c2-';

	private static ?RecEngineMockServer $engine = null;

	/** @var array<int, int> Plan id => percent off. */
	private array $plans = array();

	/** @var array<int, int> */
	private array $posts = array();

	/** @var array<int, int> */
	private array $users = array();

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) || ! function_exists( 'as_unschedule_all_actions' ) ) {
			self::markTestSkipped( 'WooCommerce / Action Scheduler not active.' );
		}
		EnvScrub::reset();
		RecEngineMockServer::reset();
		CatalogHookHandler::reset_seen();
		CustomerHookHandler::reset_seen();
		MembershipsHookHandler::reset_restarted();
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::MODE_LEGITIMATE_INTEREST );
		$base = (string) self::$engine->base_url();
		EnvSeed::connect(
			array(
				'engine_base_url' => $base,
				'endpoints'       => array(
					'ingest_ping'      => $base . '/api/v1/ingest/ping',
					'ingest_catalog'   => $base . '/api/v1/ingest/catalog',
					'ingest_customers' => $base . '/api/v1/ingest/customers',
				),
			)
		);
		update_option( RecEngineSettings::OPTION_CONNECTION_PREFIX, self::PREFIX );
		self::$engine->set_connection_prefix( self::PREFIX );
		$this->truncate_queue();

		$regular                 = $this->post( MembershipsHookHandler::PLAN_POST_TYPE, 'publish' );
		$vip                     = $this->post( MembershipsHookHandler::PLAN_POST_TYPE, 'publish' );
		$this->plans[ $regular ] = 15;
		$this->plans[ $vip ]     = 25;
	}

	protected function tearDown(): void {
		delete_option( MembershipsHookHandler::RULES_OPTION );
		foreach ( $this->posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->posts = array();
		$this->users = array();
		$this->plans = array();
		delete_option( ContactSyncMode::OPTION_MODE );
		MembershipsHookHandler::reset_restarted();
		foreach ( array( 'products', 'customers' ) as $job_type ) {
			as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => $job_type ), EventQueue::AS_GROUP );
		}
		$this->truncate_queue();
		parent::tearDown();
	}

	public function test_each_product_row_carries_the_price_of_each_set_of_discount_plans(): void {
		list( $regular, $vip ) = array_keys( $this->plans );
		$this->member( array( $regular ) );
		$this->member( array( $regular ) );
		$this->member( array( $vip, $regular ) );
		$this->member( array( $vip ), 'wcm-delayed' );

		$simple    = $this->simple_product( '20.00' );
		$excluded  = $this->simple_product( '20.00' );
		update_post_meta( $excluded, '_wc_memberships_exclude_discounts', 'yes' );
		$variable  = new \WC_Product_Variable();
		$variable->set_name( 'Member Price Groups Variable' );
		$parent_id = (int) $variable->save();
		$this->posts[] = $parent_id;
		$cheap     = $this->variation( $parent_id, '10.00' );
		$dear      = $this->variation( $parent_id, '30.00' );

		$stats = $this->flush_catalog( $this->memberships() );

		self::assertSame( 0, $stats['failed'], 'The mock validates every group the way the engine does.' );
		$sent = self::$engine->state()['last_catalog_group_prices'] ?? array();
		$one  = self::PREFIX . 'wcm-' . $regular;
		$two  = self::PREFIX . 'wcm-' . min( $regular, $vip ) . '.' . max( $regular, $vip );
		self::assertEquals( array( $one => 17.0, $two => 12.75 ), $sent[ self::PREFIX . 'woo-' . $simple ], 'Stacked: 20 × 0.85 × 0.75.' );
		self::assertEquals( array( $one => 8.5, $two => 6.38 ), $sent[ self::PREFIX . 'woo-' . $cheap ] );
		self::assertEquals( array( $one => 25.5, $two => 19.13 ), $sent[ self::PREFIX . 'woo-' . $dear ] );
		self::assertArrayNotHasKey( self::PREFIX . 'woo-' . $excluded, $sent, 'An excluded product carries no group prices.' );
		self::assertCount( 2, $sent[ self::PREFIX . 'woo-' . $simple ], 'A delayed membership makes no group.' );
	}

	public function test_a_customer_row_carries_the_group_then_null_once_when_they_leave_it(): void {
		list( $regular, $vip ) = array_keys( $this->plans );
		list( $user_id, $memberships ) = $this->member( array( $regular, $vip ) );
		$key                           = self::PREFIX . 'wcm-' . min( $regular, $vip ) . '.' . max( $regular, $vip );

		self::assertSame( 0, $this->flush_customers( $this->memberships() )['failed'] );
		self::assertSame( $key, $this->sent_customer( $user_id )['price_group'] );
		self::assertSame( $key, get_user_meta( $user_id, CustomerPayloadBuilder::META_PRICE_GROUP, true ) );

		foreach ( $memberships as $membership_id ) {
			wp_update_post( array( 'ID' => $membership_id, 'post_status' => 'wcm-expired' ) );
		}
		$this->queue_customer( $user_id );
		self::assertSame( 0, $this->flush_customers( $this->memberships() )['failed'] );
		$left = $this->sent_customer( $user_id );
		self::assertArrayHasKey( 'price_group', $left );
		self::assertNull( $left['price_group'], 'Left every discount plan: null.' );
		self::assertSame( '', get_user_meta( $user_id, CustomerPayloadBuilder::META_PRICE_GROUP, true ) );

		$this->queue_customer( $user_id );
		$this->flush_customers( $this->memberships() );
		self::assertArrayNotHasKey( 'price_group', $this->sent_customer( $user_id ), '… once.' );
	}

	public function test_without_memberships_the_rows_are_unchanged(): void {
		list( $regular ) = array_keys( $this->plans );
		list( $user_id ) = $this->member( array( $regular ) );
		$simple          = $this->simple_product( '20.00' );

		$this->flush_customers( new MemberPriceGroups() );
		$this->flush_catalog( new MemberPriceGroups() );

		$state = self::$engine->state();
		self::assertContains( self::PREFIX . 'woo-' . $simple, $state['last_catalog_skus'] );
		self::assertSame( array(), $state['last_catalog_group_prices'] ?? array() );
		self::assertArrayNotHasKey( 'price_group', $this->sent_customer( $user_id ) );
	}

	public function test_the_mock_refuses_a_group_outside_the_contract_like_the_engine(): void {
		$settings = new RecEngineSettings();
		$client   = new Client( $settings->api_key(), $settings->base_url(), $settings->endpoints(), 1 );
		$product  = array(
			'sku'           => self::PREFIX . 'woo-1',
			'name'          => 'P',
			'category_path' => 'c',
			'price'         => 20.0,
			'in_stock'      => true,
			'product_url'   => 'https://shop.test/p',
		);

		$answer = $client->ingest_catalog(
			array(
				$product + array( 'event_id' => 'g1', 'group_prices' => array( 'wcm-12' => 17.0 ) ),
				$product + array( 'event_id' => 'g2', 'group_prices' => array( self::PREFIX . 'wcm-12' => 0 ) ),
				$product + array( 'event_id' => 'g3', 'group_prices' => array( self::PREFIX . 'wcm 12' => 17.0 ) ),
				$product + array( 'event_id' => 'g4', 'group_prices' => array( self::PREFIX . 'wcm-12' => 17.0 ) ),
			)
		);
		self::assertSame(
			array( 'group_prices.wcm-12', 'group_prices.' . self::PREFIX . 'wcm-12', 'group_prices.' . self::PREFIX . 'wcm 12' ),
			array_column( $answer['errors'], 'field' )
		);

		$answer = $client->ingest_customers(
			array(
				array( 'event_id' => 'c1', 'email' => 'pg-a@example.test', 'price_group' => 'wcm-12' ),
				array( 'event_id' => 'c2', 'email' => 'pg-b@example.test', 'price_group' => null ),
			)
		);
		self::assertSame( array( 0 ), array_column( $answer['errors'], 'index' ) );
		self::assertSame( 'price_group', $answer['errors'][0]['field'] );
	}

	/**
	 * The registered hooks: a membership status change queues the customer,
	 * and the first discount rule restarts the products and customers
	 * imports as Import now does.
	 */
	public function test_memberships_changes_queue_the_customer_and_restart_the_imports(): void {
		list( $regular ) = array_keys( $this->plans );
		list( $user_id ) = $this->member( array( $regular ) );
		$this->truncate_queue();
		CustomerHookHandler::reset_seen();
		$membership = new class( $user_id ) {
			private int $user_id;

			public function __construct( int $user_id ) {
				$this->user_id = $user_id;
			}

			public function get_user_id(): int {
				return $this->user_id;
			}
		};

		do_action( 'wc_memberships_user_membership_status_changed', $membership, 'active', 'expired' );

		$pending = ( new IngestQueue() )->pending( 10, array( CustomerFlusher::EVENT_CUSTOMER_UPSERT ) );
		self::assertSame( array( (string) $user_id ), array_column( $pending, 'entity_id' ) );

		update_option(
			MembershipsHookHandler::RULES_OPTION,
			array(
				array(
					'id'                 => 'rule_con382',
					'membership_plan_id' => $regular,
					'active'             => 'yes',
					'rule_type'          => 'purchasing_discount',
					'discount_type'      => 'percentage',
					'discount_amount'    => '15',
				),
			)
		);

		foreach ( array( 'products', 'customers' ) as $job_type ) {
			$row = AbstractBackfillJob::read_state( $job_type );
			self::assertIsArray( $row, $job_type );
			self::assertSame( BackfillJobInterface::STATUS_RUNNING, $row['status'], $job_type );
			self::assertTrue( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => $job_type ), EventQueue::AS_GROUP ), $job_type );
		}
	}

	/**
	 * Memberships played: the plans and their percent off, membership posts
	 * read the way Memberships reads them, discounts stacked.
	 */
	private function memberships(): MemberPriceGroups {
		return new class( $this->plans ) extends MemberPriceGroups {
			/** @var array<int, int> */
			private array $percent;

			/** @param array<int, int> $percent */
			public function __construct( array $percent ) {
				$this->percent = $percent;
			}

			protected function available(): bool {
				return true;
			}

			protected function request_has_cart_items(): bool {
				return false;
			}

			protected function discount_plan_ids(): array {
				return array_keys( $this->percent );
			}

			protected function active_access_statuses(): array {
				return array( 'active', 'complimentary', 'free_trial', 'pending' );
			}

			protected function is_active_member( int $user_id, int $plan_id ): bool {
				foreach ( $this->member_rows( array( $plan_id ) ) as $row ) {
					if ( (int) $row['user_id'] === $user_id ) {
						return true;
					}
				}
				return false;
			}

			protected function excluded_from_member_discounts( \WC_Product $unit ): bool {
				$id = $unit->get_parent_id() > 0 ? $unit->get_parent_id() : $unit->get_id();
				return get_post_meta( $id, '_wc_memberships_exclude_discounts', true ) === 'yes';
			}

			protected function has_member_discount( \WC_Product $unit, int $user_id ): bool {
				return true;
			}

			protected function discounted_price( float $price, \WC_Product $unit, int $user_id ): ?float {
				$discounted = $price;
				foreach ( $this->percent as $plan_id => $percent ) {
					if ( $this->is_active_member( $user_id, $plan_id ) ) {
						$discounted = $discounted * ( 100 - $percent ) / 100;
					}
				}
				return $discounted < $price ? (float) number_format( $discounted, 2, '.', '' ) : null;
			}

			protected function yith_price_rules(): ?array {
				return array();
			}
		};
	}

	/**
	 * A customer holding memberships of the plans.
	 *
	 * @param array<int, int> $plans
	 * @return array{0: int, 1: array<int, int>} User id, membership post ids.
	 */
	private function member( array $plans, string $status = 'wcm-active' ): array {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'con382_' . wp_generate_password( 8, false ),
				'user_email' => 'con382-' . wp_generate_password( 8, false ) . '@example.test',
				'user_pass'  => wp_generate_password( 16 ),
				'role'       => 'customer',
			)
		);
		self::assertIsInt( $user_id );
		$this->users[] = $user_id;

		$memberships = array();
		foreach ( $plans as $plan_id ) {
			$memberships[] = $this->post( 'wc_user_membership', $status, $user_id, $plan_id );
		}
		return array( $user_id, $memberships );
	}

	private function post( string $type, string $status, int $author = 0, int $parent = 0 ): int {
		$post_id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_status' => $status,
				'post_title'  => 'CON-382 ' . $type,
				'post_author' => $author,
				'post_parent' => $parent,
			)
		);
		self::assertIsInt( $post_id );
		self::assertSame( $status, get_post_status( $post_id ), 'The membership status is stored as given.' );
		$this->posts[] = $post_id;
		return $post_id;
	}

	private function simple_product( string $price ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Member Price Groups ' . $price );
		$product->set_regular_price( $price );
		$product->set_price( $price );
		$product_id    = (int) $product->save();
		$this->posts[] = $product_id;
		return $product_id;
	}

	private function variation( int $parent_id, string $price ): int {
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent_id );
		$variation->set_regular_price( $price );
		$variation->set_price( $price );
		$variation_id  = (int) $variation->save();
		$this->posts[] = $variation_id;
		return $variation_id;
	}

	/**
	 * @return array<string, int>
	 */
	private function flush_catalog( MemberPriceGroups $groups ): array {
		$this->truncate_queue();
		$queue = new IngestQueue();
		foreach ( $this->posts as $post_id ) {
			$product = wc_get_product( $post_id );
			if ( $product instanceof \WC_Product && ! $product->is_type( 'variable' ) ) {
				$queue->enqueue( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $post_id, array() );
			}
		}
		$settings = new RecEngineSettings();
		return ( new IngestFlusher( $queue, new CatalogPayloadBuilder( null, $groups ), $settings, $this->client_factory( $settings ) ) )->flush();
	}

	/**
	 * @return array<string, int>
	 */
	private function flush_customers( MemberPriceGroups $groups ): array {
		$settings = new RecEngineSettings();
		return ( new CustomerFlusher( new IngestQueue(), new CustomerPayloadBuilder( null, $groups ), $settings, $this->client_factory( $settings ) ) )->flush();
	}

	private function queue_customer( int $user_id ): void {
		CustomerHookHandler::reset_seen();
		( new CustomerHookHandler( new IngestQueue(), new RecEngineSettings() ) )->on_price_group_change( $user_id );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function sent_customer( int $user_id ): array {
		foreach ( self::$engine->state()['last_customers_payload'] ?? array() as $customer ) {
			if ( (string) ( $customer['external_id'] ?? '' ) === (string) $user_id ) {
				return $customer;
			}
		}
		self::fail( 'The customer was not sent.' );
	}

	private function client_factory( RecEngineSettings $settings ): callable {
		return static function () use ( $settings ): Client {
			return new Client( $settings->api_key(), $settings->base_url(), $settings->endpoints(), 2 );
		};
	}

	private function truncate_queue(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}smly_rec_event_queue" );
	}
}
