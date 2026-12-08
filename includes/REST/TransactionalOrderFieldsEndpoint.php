<?php
/**
 * REST route the settings list the transactional emails' extra order
 * fields from (CON-501).
 *
 * @package Smaily\Connect\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\REST;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\Smaily\TransactionalOrderFields;
use WP_REST_Request;
use WP_REST_Response;

/**
 *   GET /transactional/order-fields
 *     → 200 { fields: [ { id, name, tag, example, count, ticked } ] }
 *
 * Read when the admin opens the transactional emails' settings, never on a
 * shopper's request: it loads the shop's last 50 checkout orders. The
 * examples are customer data shown to the admin only — this route is their
 * one way out; nothing logs or stores them.
 *
 * Auth: a signed-in user, a valid `wp_rest` nonce and `manage_options`.
 */
class TransactionalOrderFieldsEndpoint {

	use AdminSession;

	public const ROUTE = '/transactional/order-fields';

	public function register(): void {
		register_rest_route(
			Constants::REST_NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'fields' ),
				'permission_callback' => array( $this, 'admin_check' ),
			)
		);
	}

	/** This route shows the shop's settings; it manages no Campaign Intelligence. */
	protected function capability_error(): string {
		return __( 'You do not have permission to view this page.', 'smaily-connect' );
	}

	public function fields( WP_REST_Request $request ): WP_REST_Response {
		$orders = function_exists( 'wc_get_orders' ) ? TransactionalOrderFields::recent_orders() : array();

		return new WP_REST_Response(
			array( 'fields' => TransactionalOrderFields::discover( $orders, TransactionalOrderFields::selected() ) )
		);
	}
}
