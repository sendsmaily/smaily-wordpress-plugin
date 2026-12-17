<?php
/**
 * Integration: a sale that starts or ends on its own reaches the engine
 * with the current price and compare price (CON-527).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\CatalogHookHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\IngestFlusher;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Integration\Fixtures\RecEngineMockServer;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;

/**
 * WooCommerce's scheduled sales (`wc_scheduled_sales()`, the daily
 * `woocommerce_scheduled_sales` action) set only the price and save the
 * product: no post field changes, so no save_post_product. The plugin's
 * registered hooks must still queue the product, and the row must carry
 * the price the shop shows after the change. Each product is set up as a
 * sale WooCommerce has not applied yet (`_price` still the old price),
 * then `wc_scheduled_sales()` applies it, as the daily action does.
 */
final class RecEngineCatalogSaleStateTest extends TestCase {

	private static ?RecEngineMockServer $engine = null;

	/** @var array<int, int> */
	private array $products = array();

	public static function setUpBeforeClass(): void {
		self::$engine = RecEngineMockServer::start();
	}

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( 'WC_Product_Simple' ) || ! function_exists( 'wc_scheduled_sales' ) ) {
			self::markTestSkipped( 'WooCommerce not active.' );
		}
		EnvScrub::reset();
		RecEngineMockServer::reset();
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
		CatalogHookHandler::reset_seen();
	}

	protected function tearDown(): void {
		foreach ( array_reverse( $this->products ) as $product_id ) {
			wp_delete_post( $product_id, true );
		}
		$this->products = array();
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_scheduled_sale_start_sends_the_sale_price_with_the_regular_price_to_compare(): void {
		$product = $this->simple( time() - HOUR_IN_SECONDS, 0 );
		$this->not_applied( $product, '60.50' );

		wc_scheduled_sales();

		self::assertSame( array( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $product ) ), $this->queued() );
		self::assertEquals( array( 'price' => 51.43, 'compare_price' => 60.5 ), $this->sent( $product ) );
	}

	public function test_a_scheduled_sale_end_sends_the_regular_price_without_a_compare_price(): void {
		$product = $this->simple( time() - DAY_IN_SECONDS, time() - MINUTE_IN_SECONDS );
		$this->not_applied( $product, '51.43' );

		wc_scheduled_sales();

		self::assertSame( array( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $product ) ), $this->queued() );
		self::assertEquals( array( 'price' => 60.5 ), $this->sent( $product ) );
	}

	public function test_a_variation_sale_start_sends_the_variation(): void {
		list( $parent, $variation ) = $this->variable( time() - HOUR_IN_SECONDS );
		$this->not_applied( $variation, '60.50' );

		wc_scheduled_sales();

		self::assertContains( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $variation ), $this->queued() );
		self::assertNotContains( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $parent ), $this->queued(), 'A variable product is sent as its variations.' );
		self::assertEquals( array( 'price' => 51.43, 'compare_price' => 60.5 ), $this->sent( $variation ) );
	}

	/**
	 * 3.32.0 audit CQ L1: a checkout's stock update of a sold variation
	 * (`wc_update_product_stock()` saves it) queues that variation's row
	 * only, not one per variation of its product.
	 */
	public function test_a_sold_variation_queues_only_its_own_row(): void {
		list( $parent, $sold ) = $this->variable( 0 );
		$other                 = new \WC_Product_Variation();
		$other->set_parent_id( $parent );
		$other->set_attributes( array( 'size' => '12 kg' ) );
		$other->set_regular_price( '60.50' );
		$other_id         = (int) $other->save();
		$this->products[] = $other_id;
		foreach ( array( $sold, $other_id ) as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 5 );
			$variation->save();
		}
		\WC_Product_Variable::sync( $parent );
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();

		wc_update_product_stock( wc_get_product( $sold ), 1, 'decrease' );

		self::assertSame( array( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $sold ) ), $this->queued() );
	}

	public function test_a_save_that_fires_both_hooks_queues_one_row(): void {
		$product = $this->simple( 0, 0 );
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();

		$loaded = wc_get_product( $product );
		$loaded->set_name( 'CON-527 renamed' );
		$loaded->set_regular_price( '70.00' );
		$loaded->save();

		self::assertSame( array( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $product ) ), $this->queued() );
	}

	/**
	 * Trashing never upserts the product back to in_stock=true, and nor does
	 * trashing a variable product with its variations.
	 */
	public function test_trashing_queues_only_the_removal_and_untrashing_the_upsert(): void {
		$product                    = $this->simple( 0, 0 );
		list( $parent, $variation ) = $this->variable( 0 );
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();

		wp_trash_post( $product );
		wp_trash_post( $parent );

		$queued = $this->queued();
		self::assertSame( array(), array_values( array_filter( $queued, static fn ( array $row ): bool => $row[0] === CatalogHookHandler::EVENT_CATALOG_UPSERT ) ), 'No upsert while trashing.' );
		self::assertContains( array( CatalogHookHandler::EVENT_CATALOG_DELETE, (string) $product ), $queued );
		self::assertContains( array( CatalogHookHandler::EVENT_CATALOG_DELETE, (string) $variation ), $queued );

		$this->truncate_queue();
		CatalogHookHandler::reset_seen();
		wp_untrash_post( $product );
		wp_update_post(
			array(
				'ID'          => $product,
				'post_status' => 'publish',
			)
		);

		self::assertContains( array( CatalogHookHandler::EVENT_CATALOG_UPSERT, (string) $product ), $this->queued() );
	}

	/**
	 * A published simple product at 60.50 with a sale price of 51.43 from
	 * $from to $to (0 = no date).
	 */
	private function simple( int $from, int $to ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( 'CON-527 Ibero 12 kg' );
		$product->set_regular_price( '60.50' );
		$product->set_sale_price( '51.43' );
		if ( $from > 0 ) {
			$product->set_date_on_sale_from( $from );
		}
		if ( $to > 0 ) {
			$product->set_date_on_sale_to( $to );
		}
		$product->set_stock_status( 'instock' );
		$id               = (int) $product->save();
		$this->products[] = $id;
		return $id;
	}

	/**
	 * A published variable product with one variation like simple()'s.
	 *
	 * @return array{0: int, 1: int} parent id, variation id.
	 */
	private function variable( int $from ): array {
		$attribute = new \WC_Product_Attribute();
		$attribute->set_name( 'Size' );
		$attribute->set_options( array( '12 kg' ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$parent = new \WC_Product_Variable();
		$parent->set_name( 'CON-527 Ibero' );
		$parent->set_attributes( array( $attribute ) );
		$parent_id        = (int) $parent->save();
		$this->products[] = $parent_id;

		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent_id );
		$variation->set_attributes( array( 'size' => '12 kg' ) );
		$variation->set_regular_price( '60.50' );
		$variation->set_sale_price( '51.43' );
		if ( $from > 0 ) {
			$variation->set_date_on_sale_from( $from );
		}
		$variation->set_stock_status( 'instock' );
		$variation_id     = (int) $variation->save();
		$this->products[] = $variation_id;
		\WC_Product_Variable::sync( $parent_id );

		return array( $parent_id, $variation_id );
	}

	/**
	 * Leave the product's active price at $price, as a sale WooCommerce has
	 * not started or ended yet leaves it, with nothing queued.
	 */
	private function not_applied( int $product_id, string $price ): void {
		update_post_meta( $product_id, '_price', $price );
		wc_delete_product_transients( $product_id );
		$this->truncate_queue();
		CatalogHookHandler::reset_seen();
	}

	/**
	 * The pending catalogue rows, oldest first.
	 *
	 * @return array<int, array{0: string, 1: string}> event type, entity id.
	 */
	private function queued(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( "SELECT event_type, entity_id FROM {$wpdb->prefix}smly_rec_event_queue WHERE status = 'pending' AND event_type LIKE 'catalog.%' ORDER BY id", ARRAY_N );
		return array_map(
			static fn ( array $row ): array => array( (string) $row[0], (string) $row[1] ),
			(array) $rows
		);
	}

	/**
	 * Flush the queue to the mock and return the prices it received for the
	 * product (a whole price comes back from its JSON as an int, hence
	 * assertEquals).
	 *
	 * @return array<string, float|int>
	 */
	private function sent( int $product_id ): array {
		$settings = new RecEngineSettings();
		$stats    = ( new IngestFlusher(
			new IngestQueue(),
			new CatalogPayloadBuilder(),
			$settings,
			static function () use ( $settings ): Client {
				return new Client( $settings->api_key(), $settings->base_url(), $settings->endpoints(), 1 );
			}
		) )->flush();
		self::assertGreaterThanOrEqual( 1, $stats['sent'], 'The row reached the engine.' );

		$prices = self::$engine->state()['last_catalog_prices'] ?? array();
		self::assertArrayHasKey( 'woo-' . $product_id, $prices );
		return $prices[ 'woo-' . $product_id ];
	}

	private function truncate_queue(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}smly_rec_event_queue" );
	}
}
