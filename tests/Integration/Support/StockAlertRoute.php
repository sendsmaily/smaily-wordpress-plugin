<?php
/**
 * Test-support trait — the public `/stock-alert` route as the back-in-stock
 * tests call it.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Support;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The route's POST and GET for the test's product (`$this->product_id`, an
 * int the using class declares), and the transients the route and §12 leave
 * behind — one copy for RecEngineStockAlertsTest and OwnStockAlertsTest.
 */
trait StockAlertRoute {

	/**
	 * @param array<string, string> $fields
	 */
	private function post( array $fields ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/' . Constants::REST_NAMESPACE . '/stock-alert' );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		$request->set_body_params(
			$fields + array(
				'product' => (string) $this->product_id,
				'action'  => 'request',
				'website' => '',
			)
		);
		return rest_do_request( $request );
	}

	private function state(): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/' . Constants::REST_NAMESPACE . '/stock-alert' );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		$request->set_query_params( array( 'product' => (string) $this->product_id ) );
		return rest_do_request( $request );
	}

	/**
	 * The §12 cache, the 404 mark and the route's counters — transients,
	 * which EnvScrub does not sweep, and the counters outlive a run.
	 */
	private static function forget_transients(): void {
		global $wpdb;
		delete_transient( StockAlerts::LIVE_CACHE_KEY );
		delete_transient( StockAlerts::UNAVAILABLE_KEY );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '\\_transient\\_smly\\_stock\\_rl\\_%', '\\_transient\\_timeout\\_smly\\_stock\\_rl\\_%' ) );
		wp_cache_flush();
	}
}
