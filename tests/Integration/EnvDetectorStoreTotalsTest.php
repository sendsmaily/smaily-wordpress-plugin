<?php
/**
 * Integration: the admin's store totals are counted on the plugin's own
 * pages only, kept for five minutes, and forgotten when the contact sync
 * or the engine config changes (CON-273).
 *
 * The real enqueue runs against the running WordPress; a `query` filter
 * records every SQL statement it sends.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\Backfill\CustomerBackfillJob;
use Smaily\Connect\Smaily\RecEngine\CustomerScope;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use Smaily\Connect\Wizard\EnvDetector;

final class EnvDetectorStoreTotalsTest extends TestCase {

	private const HANDLE = 'smaily-connect-admin';

	/** @var array<int, string> */
	private array $queries = array();

	/** @var int[] */
	private array $user_ids = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! file_exists( SMAILY_CONNECT_PLUGIN_PATH . 'dist/admin/admin.js' ) ) {
			self::markTestSkipped( 'Admin bundle absent (npm run build:admin).' );
		}
		EnvScrub::reset();
		RestRequestHelper::login_as_admin();
		require_once SMAILY_CONNECT_PLUGIN_PATH . 'admin/wizard.php';
		add_filter( 'query', array( $this, 'record_query' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'query', array( $this, 'record_query' ) );
		foreach ( $this->user_ids as $user_id ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user_id );
		}
		wp_dequeue_script( self::HANDLE );
		wp_deregister_script( self::HANDLE );
		wp_dequeue_style( self::HANDLE );
		wp_deregister_style( self::HANDLE );
		EnvScrub::reset();
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * @param string $query
	 */
	public function record_query( $query ): string {
		$this->queries[] = (string) $query;
		return (string) $query;
	}

	public function test_an_admin_page_outside_the_plugin_runs_no_query_of_the_enqueue(): void {
		foreach ( array( 'index.php', 'edit.php', 'plugins.php', 'woocommerce_page_wc-orders' ) as $hook_suffix ) {
			smaily_connect_enqueue_admin_bundle( $hook_suffix );
		}

		self::assertSame( array(), $this->queries, 'A page outside the plugin must not run the detector\'s counts.' );
		self::assertFalse( wp_script_is( self::HANDLE, 'enqueued' ) );
		self::assertFalse( get_transient( EnvDetector::STORE_TOTALS_TRANSIENT ) );
	}

	public function test_a_plugin_page_counts_once_and_then_reads_the_kept_totals(): void {
		smaily_connect_enqueue_admin_bundle( 'toplevel_page_smaily-connect-dashboard' );

		self::assertNotSame( array(), $this->scope_counts(), 'A miss counts the customers in scope.' );
		$kept = get_transient( EnvDetector::STORE_TOTALS_TRANSIENT );
		self::assertSame( $this->fresh_totals(), $kept, 'The kept figures are the figures the counts give.' );

		$timeout = (int) get_option( '_transient_timeout_' . EnvDetector::STORE_TOTALS_TRANSIENT );
		self::assertGreaterThan( time(), $timeout );
		self::assertLessThanOrEqual( time() + EnvDetector::STORE_TOTALS_TTL, $timeout );
		$this->assert_not_autoloaded( '_transient_' . EnvDetector::STORE_TOTALS_TRANSIENT );

		$this->queries = array();
		smaily_connect_enqueue_admin_bundle( 'smaily-connect_page_smaily-connect-settings' );

		self::assertSame( array(), $this->scope_counts(), 'A hit must not count again.' );
		self::assertSame( $kept, $this->boot_store_totals() );
	}

	public function test_saving_the_contact_sync_mode_forgets_the_kept_totals(): void {
		$this->user_ids[] = (int) wp_insert_user(
			array(
				'user_login' => 'con273_' . wp_generate_password( 8, false ),
				'user_email' => 'con273_' . wp_generate_password( 8, false ) . '@example.test',
				'user_pass'  => wp_generate_password(),
				'role'       => 'customer',
			)
		);

		smaily_connect_enqueue_admin_bundle( 'toplevel_page_smaily-connect-dashboard' );
		$before = get_transient( EnvDetector::STORE_TOTALS_TRANSIENT );
		self::assertIsArray( $before );

		$response = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'subscribers',
				'data' => array(
					'subscriberSyncEnabled' => true,
					'syncFields'            => array(),
					'contactSyncMode'       => 'legitimate_interest',
				),
			)
		);
		self::assertSame( 200, $response->get_status() );
		self::assertFalse( get_transient( EnvDetector::STORE_TOTALS_TRANSIENT ), 'A mode change must forget the kept totals.' );

		$this->queries = array();
		smaily_connect_enqueue_admin_bundle( 'smaily-connect_page_smaily-connect-settings' );

		self::assertNotSame( array(), $this->scope_counts(), 'The next page counts again.' );
		$after = $this->boot_store_totals();
		self::assertSame( $this->fresh_totals(), $after );
		self::assertGreaterThan( $before['engineCustomers'], $after['engineCustomers'], 'Legitimate interest puts the user who never opted in into scope.' );
	}

	public function test_a_new_engine_config_forgets_the_kept_totals(): void {
		smaily_connect_enqueue_admin_bundle( 'toplevel_page_smaily-connect-dashboard' );
		self::assertIsArray( get_transient( EnvDetector::STORE_TOTALS_TRANSIENT ) );

		EnvSeed::connect();

		self::assertFalse( get_transient( EnvDetector::STORE_TOTALS_TRANSIENT ), 'A stored engine config (the history horizon) must forget the kept totals.' );
	}

	/**
	 * The customer-scope count queries recorded since the last reset.
	 *
	 * @return array<int, string>
	 */
	private function scope_counts(): array {
		global $wpdb;
		$needle = "SELECT COUNT(*) FROM {$wpdb->users} u WHERE";
		return array_values(
			array_filter(
				$this->queries,
				static fn ( string $query ): bool => strpos( $query, $needle ) !== false
			)
		);
	}

	/**
	 * The four counts as the detector made them before CON-273.
	 *
	 * @return array{customers: int, engineCustomers: int, orders: int, products: int}
	 */
	private function fresh_totals(): array {
		$counts   = count_users();
		$ids      = wc_get_orders(
			array(
				'limit'  => -1,
				'return' => 'ids',
				'status' => array_keys( wc_get_order_statuses() ),
			)
		);
		$products = wp_count_posts( 'product' );

		return array(
			'customers'       => (int) $counts['total_users'],
			'engineCustomers' => CustomerBackfillJob::count_in_scope( new CustomerScope( new RecEngineSettings() ) ),
			'orders'          => is_array( $ids ) ? count( $ids ) : 0,
			'products'        => (int) ( $products->publish ?? 0 ) + (int) ( $products->draft ?? 0 ),
		);
	}

	/**
	 * The `storeTotals` of the boot payload the last enqueue printed.
	 *
	 * @return array<string, int>
	 */
	private function boot_store_totals(): array {
		$inline = (array) wp_scripts()->get_data( self::HANDLE, 'before' );
		$last   = (string) end( $inline );
		$json   = substr( $last, strlen( 'window.smailyConnectBoot = ' ), -1 );
		$boot   = json_decode( $json, true );
		self::assertIsArray( $boot );

		return $boot['envSnapshot']['storeTotals'];
	}

	private function assert_not_autoloaded( string $option ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $option ) );
		if ( wp_using_ext_object_cache() ) {
			self::assertNull( $autoload, 'An object cache keeps the transient out of wp_options.' );
			return;
		}
		self::assertNotNull( $autoload );
		self::assertContains( $autoload, array( 'no', 'off', 'auto-off' ), 'A transient with an expiry is not autoloaded.' );
	}
}
