<?php
/**
 * Integration: a catalogue row carries the price the shop shows a guest,
 * with or without VAT (CON-518).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Activation;
use Smaily\Connect\Integrations\WooCommerce\CatalogHookHandler;
use Smaily\Connect\Integrations\WooCommerce\TaxSettingsHookHandler;
use Smaily\Connect\Multilingual\SiteLocaleAdapter;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\IngestFlusher;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\MemberPriceGroups;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;
use Smaily\Connect\Tests\Unit\Support\PlayedMemberships;

/**
 * Real WooCommerce tax settings and rates: the store is based in Estonia
 * (24 % VAT) and Finland has a rate of its own (25.5 %). Tax is based on
 * the customer's shipping address (WooCommerce's default), so a price read
 * for a Finnish shopper, or with no shopper and no address, would differ
 * from a guest's — the rows must carry the store-base price whoever
 * `WC()->customer` is. Each product goes through the real hook, queue and
 * flusher to the mock engine, which records the prices it received (a
 * whole price comes back from its JSON as an int, hence assertEquals).
 */
final class RecEngineCatalogPriceBasisTest extends TestCase {

	private const OPTIONS = array(
		'woocommerce_calc_taxes',
		'woocommerce_prices_include_tax',
		'woocommerce_tax_display_shop',
		'woocommerce_tax_based_on',
		'woocommerce_default_country',
	);

	private static ?RecEngineMockServer $engine = null;

	/** @var array<string, mixed> Option => value before the test. */
	private array $saved = array();

	/** @var array<int, int> */
	private array $rates = array();

	/** @var array<int, int> */
	private array $products = array();

	/** @var \WC_Customer|null */
	private $customer = null;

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
		$base = (string) self::$engine->base_url();
		EnvSeed::connect(
			array(
				'engine_base_url' => $base,
				'endpoints'       => array(
					'ingest_ping'    => $base . '/api/v1/ingest/ping',
					'ingest_catalog' => $base . '/api/v1/ingest/catalog',
				),
			)
		);
		$this->truncate_queue();

		foreach ( self::OPTIONS as $option ) {
			$this->saved[ $option ] = get_option( $option );
		}
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_tax_based_on', 'shipping' );
		update_option( 'woocommerce_default_country', 'EE' );
		$this->rates[] = $this->rate( 'EE', '24.0000' );
		$this->rates[] = $this->rate( 'FI', '25.5000' );
		$this->customer = WC()->customer;
	}

	protected function tearDown(): void {
		WC()->customer = $this->customer;
		foreach ( $this->rates as $rate_id ) {
			\WC_Tax::_delete_tax_rate( $rate_id );
		}
		foreach ( $this->saved as $option => $value ) {
			if ( $value === false ) {
				delete_option( $option );
			} else {
				update_option( $option, $value );
			}
		}
		foreach ( $this->products as $product_id ) {
			wp_delete_post( $product_id, true );
		}
		wp_set_current_user( 0 );
		TaxSettingsHookHandler::reset_restarted();
		delete_option( Activation::OPTION_PRICE_BASIS_CHECKED );
		delete_option( Activation::OPTION_CATALOG_RESENT );
		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP );
		$this->truncate_queue();
		$this->rates    = array();
		$this->products = array();
		$this->saved    = array();
		parent::tearDown();
	}

	/** Criterion 1: entered without VAT, shown with VAT. */
	public function test_prices_entered_without_vat_reach_the_engine_with_vat(): void {
		$this->basis( 'no', 'incl' );
		$sku = $this->product( '18.00', '20.00' );

		self::assertEquals( array( 'price' => 22.32, 'compare_price' => 24.8 ), $this->sent( $sku ) );
	}

	/** Criterion 2: entered with VAT, shown without VAT. */
	public function test_prices_entered_with_vat_reach_the_engine_without_vat(): void {
		$this->basis( 'yes', 'excl' );
		$sku = $this->product( '24.80', '31.00' );

		self::assertEquals( array( 'price' => 20.0, 'compare_price' => 25.0 ), $this->sent( $sku ) );
	}

	/** Criterion 3: the same basis on both sides sends the price as entered. */
	public function test_the_same_basis_sends_the_price_as_entered(): void {
		$this->basis( 'no', 'excl' );
		$sku = $this->product( '18.00', '20.00' );
		self::assertEquals( array( 'price' => 18.0, 'compare_price' => 20.0 ), $this->sent( $sku ) );

		$this->basis( 'yes', 'incl' );
		$sku = $this->product( '24.80' );
		self::assertEquals( array( 'price' => 24.8 ), $this->sent( $sku ) );
	}

	public function test_a_product_that_is_not_taxed_or_a_store_without_taxes_sends_the_price_as_entered(): void {
		$this->basis( 'no', 'incl' );
		$sku = $this->product( '18.00', '', 'none' );
		self::assertEquals( array( 'price' => 18.0 ), $this->sent( $sku ), 'Not taxable.' );

		update_option( 'woocommerce_calc_taxes', 'no' );
		$sku = $this->product( '18.00' );
		self::assertEquals( array( 'price' => 18.0 ), $this->sent( $sku ), 'Taxes off.' );
	}

	/**
	 * The current shopper never decides the tax: a Finnish shopper, and one
	 * exempt from VAT, still get the store's base price on the row.
	 */
	public function test_the_row_uses_the_store_base_whoever_the_current_customer_is(): void {
		$this->basis( 'no', 'incl' );
		$shopper = new \WC_Customer();
		$shopper->set_billing_country( 'FI' );
		$shopper->set_shipping_country( 'FI' );
		WC()->customer = $shopper;
		$product_id    = $this->product_id( '18.00' );
		$product       = wc_get_product( $product_id );
		self::assertInstanceOf( \WC_Product::class, $product );
		self::assertSame( 22.59, (float) wc_get_price_including_tax( $product ), 'WooCommerce alone would read the Finnish rate.' );

		self::assertEquals( array( 'price' => 22.32 ), $this->sent( 'woo-' . $product_id ), 'Finnish shopper.' );
		self::assertSame( $shopper, WC()->customer, 'The shopper is back after the build.' );

		$shopper->set_is_vat_exempt( true );
		self::assertEquals( array( 'price' => 22.32 ), $this->sent( 'woo-' . $product_id ), 'Exempt shopper.' );

		WC()->customer = null;
		self::assertEquals( array( 'price' => 22.32 ), $this->sent( 'woo-' . $product_id ), 'No shopper.' );
	}

	/**
	 * Criterion 4: Memberships discounts the entered price, and each group
	 * price is shown on the row's basis — 18.00 × 0.9 with 24 % VAT.
	 */
	public function test_member_group_prices_are_on_the_same_basis_as_the_price(): void {
		$this->basis( 'no', 'incl' );
		$groups               = new class() extends PlayedMemberships {
			protected function discounted_price( float $price, \WC_Product $unit, int $user_id ): ?float {
				$this->asked[] = $user_id;
				return $price * 0.9;
			}
		};
		$groups->plans        = array( 12 );
		$groups->memberships  = array( 3 => array( 12 ) );
		$product_id           = $this->product_id( '18.00' );

		$this->flush( $product_id, $groups );

		$state = self::$engine->state();
		self::assertEquals( array( 'price' => 22.32 ), $state['last_catalog_prices'][ 'woo-' . $product_id ] );
		self::assertEquals( array( 'wcm-12' => 20.09 ), $state['last_catalog_group_prices'][ 'woo-' . $product_id ] );
	}

	/** The update restarts the products import once on a connected store whose bases differ. */
	public function test_the_update_restarts_the_products_import_once_where_the_bases_differ(): void {
		$this->basis( 'no', 'incl' );
		delete_option( Activation::OPTION_PRICE_BASIS_CHECKED );

		Activation::resend_prices_on_shop_basis();

		$row = AbstractBackfillJob::read_state( 'products' );
		self::assertIsArray( $row );
		self::assertSame( BackfillJobInterface::STATUS_RUNNING, $row['status'] );
		self::assertTrue( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ) );
		self::assertSame( '1', get_option( Activation::OPTION_PRICE_BASIS_CHECKED ) );

		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP );
		Activation::resend_prices_on_shop_basis();
		self::assertFalse( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ), 'Once.' );
	}

	/**
	 * An update that owes both resends (CON-518's and CON-527's) starts the
	 * products import once — a second start() would reset the first — and
	 * sets both markers.
	 */
	public function test_an_update_that_owes_both_resends_restarts_the_products_import_once(): void {
		global $wpdb;
		$this->basis( 'no', 'incl' );
		delete_option( Activation::OPTION_PRICE_BASIS_CHECKED );
		delete_option( Activation::OPTION_CATALOG_RESENT );
		$starts = 0;
		$table  = $wpdb->prefix . AbstractBackfillJob::TABLE_SUFFIX;
		$count  = static function ( string $query ) use ( &$starts, $table ): string {
			if ( strpos( $query, 'INSERT INTO ' . $table ) === 0 && strpos( $query, "'products'" ) !== false ) {
				++$starts;
			}
			return $query;
		};

		add_filter( 'query', $count );
		try {
			Activation::run();
		} finally {
			remove_filter( 'query', $count );
		}

		self::assertSame( 1, $starts );
		self::assertSame( BackfillJobInterface::STATUS_RUNNING, AbstractBackfillJob::read_state( 'products' )['status'] ?? null );
		self::assertSame( '1', get_option( Activation::OPTION_PRICE_BASIS_CHECKED ) );
		self::assertSame( '1', get_option( Activation::OPTION_CATALOG_RESENT ) );
	}

	public function test_the_update_restarts_nothing_where_the_bases_match_or_the_store_is_not_connected(): void {
		$this->basis( 'no', 'excl' );
		delete_option( Activation::OPTION_PRICE_BASIS_CHECKED );
		Activation::resend_prices_on_shop_basis();
		self::assertNull( AbstractBackfillJob::read_state( 'products' ), 'Same basis.' );
		self::assertSame( '1', get_option( Activation::OPTION_PRICE_BASIS_CHECKED ) );

		$this->basis( 'no', 'incl' );
		EnvScrub::reset();
		delete_option( Activation::OPTION_PRICE_BASIS_CHECKED );
		Activation::resend_prices_on_shop_basis();
		self::assertNull( AbstractBackfillJob::read_state( 'products' ), 'Not connected.' );
		self::assertSame( '1', get_option( Activation::OPTION_PRICE_BASIS_CHECKED ) );
	}

	/**
	 * Pre-3.31.0 audit CQ L2: the store's staff switching the shop display to
	 * "Including tax" re-sends every price — the products import restarts,
	 * once for the whole settings save; a change that keeps the conversion
	 * restarts nothing.
	 */
	public function test_a_tax_display_change_restarts_the_products_import(): void {
		$this->basis( 'no', 'excl' );
		$admin = $this->admin();
		wp_set_current_user( $admin );
		TaxSettingsHookHandler::reset_restarted();
		self::assertNull( AbstractBackfillJob::read_state( 'products' ) );

		// Taxes off and on again with the same basis: no price changes.
		update_option( 'woocommerce_calc_taxes', 'no' );
		update_option( 'woocommerce_calc_taxes', 'yes' );
		self::assertNull( AbstractBackfillJob::read_state( 'products' ), 'The same conversion restarts nothing.' );

		update_option( 'woocommerce_tax_display_shop', 'incl' );

		$row = AbstractBackfillJob::read_state( 'products' );
		self::assertIsArray( $row );
		self::assertSame( BackfillJobInterface::STATUS_RUNNING, $row['status'] );
		self::assertTrue( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ) );

		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP );
		update_option( 'woocommerce_prices_include_tax', 'yes' );
		self::assertFalse( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ), 'Once per request.' );

		wp_delete_user( $admin );
	}

	public function test_a_tax_display_change_by_a_shopper_or_while_disconnected_restarts_nothing(): void {
		$this->basis( 'no', 'excl' );
		TaxSettingsHookHandler::reset_restarted();

		update_option( 'woocommerce_tax_display_shop', 'incl' );
		self::assertNull( AbstractBackfillJob::read_state( 'products' ), 'No one who manages the shop.' );

		$admin = $this->admin();
		wp_set_current_user( $admin );
		EnvScrub::reset();
		update_option( 'woocommerce_tax_display_shop', 'excl' );
		self::assertNull( AbstractBackfillJob::read_state( 'products' ), 'Not connected.' );

		wp_delete_user( $admin );
	}

	private function admin(): int {
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		$user_id = wp_insert_user(
			array(
				'user_login' => 'smly_tax_' . wp_generate_password( 6, false ),
				'user_email' => 'tax-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test',
				'user_pass'  => wp_generate_password( 20 ),
				'role'       => 'administrator',
			)
		);
		self::assertIsInt( $user_id );
		self::assertTrue( user_can( $user_id, 'manage_woocommerce' ) );

		return $user_id;
	}

	private function basis( string $entered_with_vat, string $shown ): void {
		update_option( 'woocommerce_prices_include_tax', $entered_with_vat );
		update_option( 'woocommerce_tax_display_shop', $shown );
	}

	private function rate( string $country, string $rate ): int {
		return (int) \WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => $country,
				'tax_rate_state'    => '',
				'tax_rate'          => $rate,
				'tax_rate_name'     => 'VAT',
				'tax_rate_priority' => 1,
				'tax_rate_compound' => 0,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 0,
				'tax_rate_class'    => '',
			)
		);
	}

	/** A product sent through the hook, queue and flusher; its wire sku. */
	private function product( string $price, string $regular = '', string $tax_status = 'taxable' ): string {
		return 'woo-' . $this->product_id( $price, $regular, $tax_status );
	}

	private function product_id( string $price, string $regular = '', string $tax_status = 'taxable' ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-518 ' . $price );
		$product->set_regular_price( $regular !== '' ? $regular : $price );
		$product->set_sale_price( $regular !== '' ? $price : '' );
		$product->set_price( $price );
		$product->set_tax_status( $tax_status );
		$product->set_stock_status( 'instock' );
		$product_id       = (int) $product->save();
		$this->products[] = $product_id;
		return $product_id;
	}

	/**
	 * The prices the engine received for a sku, after the product is saved
	 * again and its row flushed.
	 *
	 * @return array<string, float>
	 */
	private function sent( string $sku ): array {
		$this->flush( (int) substr( $sku, strlen( 'woo-' ) ), new MemberPriceGroups() );
		$prices = self::$engine->state()['last_catalog_prices'] ?? array();
		self::assertArrayHasKey( $sku, $prices );
		return $prices[ $sku ];
	}

	private function flush( int $product_id, MemberPriceGroups $groups ): void {
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();
		$settings = new RecEngineSettings();
		$queue    = new IngestQueue();
		$builder  = new CatalogPayloadBuilder( null, $groups );
		( new CatalogHookHandler( $queue, $builder, $settings, new SiteLocaleAdapter() ) )->on_save_product( $product_id );
		$stats = ( new IngestFlusher(
			$queue,
			$builder,
			$settings,
			static function () use ( $settings ): Client {
				return new Client( $settings->api_key(), $settings->base_url(), $settings->endpoints(), 1 );
			}
		) )->flush();
		self::assertSame( 1, $stats['sent'], 'The row reached the engine.' );
	}

	private function truncate_queue(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}smly_rec_event_queue" );
	}
}
