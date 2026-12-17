<?php
/**
 * The store's own back-in-stock email: its queue payload and send checks.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\OrderPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;

/**
 * CON-515: a store without a Campaign Intelligence connection sends the
 * back-in-stock email a signed-in shopper asked for itself, through its own
 * Smaily automation (contract §6c rule 10, route (b)). StockAlerts closes the
 * open requests of a product that is back in an Action Scheduler job
 * (RESTOCK_HOOK) and queues one `automation.stock_alert` row per request;
 * the main Flusher sends it through AutomationRouter like the other
 * automations, asking this class first:
 *
 *   - product(): the product is still in stock and published — else the
 *     request ends with no email (REASON_UNAVAILABLE);
 *   - bought_since(): the shopper has not bought that product or variation
 *     since asking (the engine's rule) — else no email (REASON_BOUGHT);
 *   - then AutomationConsent::subscribed_refusal(), asked by the Flusher;
 *     a refusal deletes the store's request (forget()).
 *
 * The email's fields: the common automation fields (store, the run marker
 * `stock_alert_automation_at`), `currency`, and the product as slot 1 under
 * the abandoned-cart reminder's names (`product_name_1`, `product_url_1`,
 * `product_image_url_1`, `product_sku_1`, `product_price_1`), built at send
 * time by CartPayloadBuilder; and the discount code fields
 * `stock_alert_coupon_code` / `stock_alert_coupon_expires_at`, sent `''`
 * until the Flusher issues a code (AutomationDiscount, CON-530). These
 * names are this plugin's first; the other Connect plugins follow them
 * (DECISIONS "CON-515" / "CON-530", the CON-495 rule).
 *
 * A guest's request (CON-515's second change) is queued as an
 * EVENT_GUEST_REQUEST row; the Flusher keeps it in StockAlertGuests
 * (keep_guest_request()) only when Smaily holds the address as subscribed,
 * and the finished row is deleted after every flush. Its email row names
 * the guest's request (`guest_request_id`, `user_id` 0); bought_since()
 * matches the orders by billing email, and the request is deleted once its
 * email is done (forget()).
 */
final class StockAlertEmail {

	/** The Smaily queue's event type, drained by the main Flusher. */
	public const EVENT_TYPE = 'automation.stock_alert';

	/**
	 * A guest's request on a store without Campaign Intelligence, waiting
	 * for the subscribed check (main Flusher). Its payload holds the typed
	 * address: the Event Log hides it and the Flusher deletes the finished
	 * row.
	 */
	public const EVENT_GUEST_REQUEST = 'stock_alert.own_guest_request';

	/** The automation's trigger (mapping, Settings, the run marker). */
	public const TRIGGER = 'stock_alert';

	/** The Action Scheduler job that closes a restocked product's requests (args: [product id]). */
	public const RESTOCK_HOOK = 'smly_plus_stock_alert_restock';

	/** Its group — in Deactivation::AS_GROUPS. */
	public const AS_GROUP = 'smaily-connect-stock-alert';

	/** Skip reason: the product was not in stock or not published when the email was due. */
	public const REASON_UNAVAILABLE = 'product_unavailable';

	/** Skip reason: the shopper bought the product after asking. */
	public const REASON_BOUGHT = 'bought_since_request';

	/** The cart slot fields the email carries, as slot 1. */
	private const SLOT_KEYS = array( 'product_name', 'product_url', 'product_image_url', 'product_sku', 'product_price' );

	private CartPayloadBuilder $slots;

	public function __construct( ?CartPayloadBuilder $slots = null ) {
		$this->slots = $slots ?? new CartPayloadBuilder();
	}

	/**
	 * The queue payload of one request, made when the product is back. The
	 * run marker is stamped now — when the automation fires (PRO-1681);
	 * the product's fields are built at send time. A guest's ($user_id 0)
	 * names its request as `guest_request_id`.
	 *
	 * @param array<string, mixed> $request A StockAlertRequests or StockAlertGuests open_for_product() row.
	 * @param string               $language ContactLanguageResolver's code, '' when unknown.
	 *
	 * @return array<string, mixed>
	 */
	public static function payload( string $email, int $user_id, array $request, string $language ): array {
		$payload = array(
			'email'        => $email,
			'user_id'      => $user_id,
			'product_id'   => (int) $request['product_id'],
			'requested_at' => (string) $request['requested_at'],
			'fields'       => EmailParameters::automation( self::TRIGGER ),
		);
		$payload[ $user_id > 0 ? 'request_id' : 'guest_request_id' ] = (int) $request['id'];
		if ( $language !== '' ) {
			// The workflow and the account follow it; left out when unknown (F3-47).
			$payload['language'] = $language;
		}

		return $payload;
	}

	/**
	 * The payload's product when it can be bought now: a published simple
	 * product or variation (of a published product) that is in stock or on
	 * backorder. Null otherwise.
	 *
	 * @param array<string, mixed> $payload
	 */
	public function product( array $payload ): ?\WC_Product {
		$product = StockAlerts::eligible_product( (int) ( $payload['product_id'] ?? 0 ) );
		return $product !== null && $product->is_in_stock() ? $product : null;
	}

	/**
	 * Whether the shopper bought the product (that variation) in an order
	 * placed after the request — an order that is a sale (not one of
	 * OrderPayloadBuilder's non-sale statuses) and not cancelled or refunded.
	 * A signed-in shopper's orders are theirs (`customer_id`); a guest's are
	 * the orders whose billing email is the address the guest typed. The
	 * query asks only for those statuses; every such order is read, as the
	 * product is found in its lines.
	 *
	 * @param array<string, mixed> $payload
	 */
	public function bought_since( array $payload ): bool {
		$user_id    = (int) ( $payload['user_id'] ?? 0 );
		$email      = trim( (string) ( $payload['email'] ?? '' ) );
		$product_id = (int) ( $payload['product_id'] ?? 0 );
		$asked      = strtotime( (string) ( $payload['requested_at'] ?? '' ) . ' UTC' );
		if ( ( $user_id <= 0 && $email === '' ) || $product_id <= 0 || $asked === false || ! function_exists( 'wc_get_orders' ) || ! function_exists( 'wc_get_order_statuses' ) ) {
			return false;
		}

		$statuses = self::bought_statuses();
		if ( $statuses === array() ) {
			return false;
		}
		$orders = wc_get_orders(
			( $user_id > 0 ? array( 'customer_id' => $user_id ) : array( 'billing_email' => $email ) ) + array(
				'date_created' => '>' . $asked,
				'type'         => 'shop_order',
				'status'       => $statuses,
				'limit'        => -1,
			)
		);

		foreach ( is_array( $orders ) ? $orders : array() as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			foreach ( $order->get_items() as $item ) {
				if ( $item instanceof \WC_Order_Item_Product
					&& in_array( $product_id, array( (int) $item->get_product_id(), (int) $item->get_variation_id() ), true ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * The product's fields, built now: `currency` and slot 1 under the
	 * cart's names, the price with tax (CartPayloadBuilder).
	 *
	 * @return array<string, string>
	 */
	public function product_fields( \WC_Product $product ): array {
		$currency = (string) get_woocommerce_currency();
		$slot     = $this->slots->product_slot( $product, $currency );

		$fields = array( 'currency' => $currency );
		foreach ( self::SLOT_KEYS as $key ) {
			// Every field is sent, '' when the product has none (CON-495).
			$fields[ $key . '_1' ] = $slot[ $key ] ?? '';
		}

		return $fields;
	}

	/**
	 * Delete the store's request the payload names — a signed-in shopper's
	 * when its email was refused, a guest's once its email is done (it is
	 * kept only to send it).
	 *
	 * @param array<string, mixed> $payload
	 */
	public function forget( array $payload ): void {
		$id = (int) ( $payload['request_id'] ?? 0 );
		if ( $id > 0 ) {
			( new StockAlertRequests() )->delete( $id );
		}
		$guest_id = (int) ( $payload['guest_request_id'] ?? 0 );
		if ( $guest_id > 0 && StockAlertGuests::ready() ) {
			( new StockAlertGuests() )->delete_closed( $guest_id );
		}
	}

	/**
	 * Whether the payload is a guest's email (it names a guest's request).
	 *
	 * @param array<string, mixed> $payload
	 */
	public static function for_guest( array $payload ): bool {
		return (int) ( $payload['guest_request_id'] ?? 0 ) > 0;
	}

	/**
	 * Keep a guest's request that passed the subscribed check
	 * (EVENT_GUEST_REQUEST payload). False when it could not be stored —
	 * the table is not there yet or the write failed.
	 *
	 * @param array<string, mixed> $payload
	 */
	public function keep_guest_request( array $payload ): bool {
		return StockAlertGuests::ready() && ( new StockAlertGuests() )->open(
			(string) ( $payload['email'] ?? '' ),
			(int) ( $payload['product_id'] ?? 0 ),
			(string) ( $payload['storefront_language'] ?? '' ),
			(string) ( $payload['requested_at'] ?? '' )
		);
	}

	/**
	 * The registered order statuses (`wc-` keys, wc_get_orders()'s default)
	 * that count as bought: not one of OrderPayloadBuilder's non-sale
	 * statuses, not cancelled or refunded.
	 *
	 * @return array<int, string>
	 */
	private static function bought_statuses(): array {
		$not_bought = array_merge( OrderPayloadBuilder::non_sale_wc_statuses(), array( 'cancelled', 'refunded' ) );
		$statuses   = array();
		foreach ( array_keys( wc_get_order_statuses() ) as $key ) {
			$key    = (string) $key;
			$status = strpos( $key, 'wc-' ) === 0 ? substr( $key, 3 ) : $key;
			if ( ! in_array( $status, $not_bought, true ) ) {
				$statuses[] = $key;
			}
		}
		return $statuses;
	}
}
