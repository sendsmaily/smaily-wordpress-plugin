<?php
/**
 * GDPR rights for rec-engine personal data, via the WP Privacy API (3.8).
 *
 * @package Smaily\Connect\Privacy
 */

declare(strict_types=1);

namespace Smaily\Connect\Privacy;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Integrations\WooCommerce\IdentityHookHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJob;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutReadException;
use Smaily\Connect\Smaily\PaymentReminderCheck;
use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\Backfill\OrderBackfillJob;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerFlusher;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\LoginMerge;
use Smaily\Connect\Smaily\RecEngine\OrderFlusher;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\StockAlertGuests;

/**
 * Registers a WP Privacy API exporter (Art 15) + eraser (Art 17) so the rec
 * data shows up in WordPress's own Tools → Export / Erase Personal Data.
 *
 * Scope is the single authority in docs/DATA_MODEL_GDPR.md — do NOT re-derive:
 *   - EXPORT (conservative, personal data only): engine browse_events,
 *     visitor_tokens, recommendations, email_events, outcome_events (§6b
 *     bookings a booking system sent, contract v1.32.0), stock_alert_requests
 *     (§6c, v1.35.0), identifiers (v1.37.0), and the engine customer
 *     record MINUS its decision-logic fields (segment / RFM / engagement etc.
 *     are the engine's classification, a trade secret — not subject-access
 *     data); plus the plugin's own rec-meta markers. NOT WooCommerce order /
 *     purchase data (Woo's own exporter owns that — we read rec-meta OFF an
 *     order, we never re-export the order), and NOT rec_attribution (the engine
 *     omits it from §8 — decision logic).
 *   - ERASE (complete, asymmetric to export): engine §9 DELETE (CASCADE incl.
 *     rec_attribution + visitor_tokens; 404 = already gone = success) PLUS the
 *     plugin's rec-meta markers. The §9 call is queued, never made in the
 *     eraser's request: PrivacyRequests sends it from the background within
 *     the engine's limit of 10 privacy requests a minute, and sends it again
 *     until the engine answers (CON-431). The export (§8) answers the
 *     exporter, so it stays in its request and is counted against that limit.
 *   - Also covers the local abandoned-cart session tracker
 *     (`smly_plus_cart_session`, PRO-1195) — not rec-engine data, but the
 *     plugin's only other local PII store (PRO-1343), so it rides the same
 *     exporter/eraser. Independent of the rec-engine connection.
 *   - And the Smaily event queue (`smly_plus_event_queue`, PRO-2383) — the
 *     other local store that holds a contact's address, inside the queued
 *     payload and the F3-44 send-time exchange. Export lists what was queued
 *     and when; erase deletes what could still send and redacts what already
 *     did (EventQueue::erase_for_privacy_request()) — once in our eraser
 *     and once more after every eraser has run, so a contact update
 *     queued after ours is removed too (PRO-3995). The contact in the
 *     merchant's Smaily account is not removed; the eraser's result
 *     tells the admin to remove it there if needed.
 *   - And the Campaign Intelligence ingest queue (`smly_rec_event_queue`,
 *     PRO-2384) — its F3-44 copy of a sent customer or order carries the
 *     address and the customer fields. Erase deletes every row whose copy
 *     carries the address (IngestQueue::delete_for_privacy_request()),
 *     independent of the engine connection. It also deletes the customer's
 *     customer and order updates still waiting to be sent, so none of them
 *     sends the customer to the engine again (PRO-3906) — once in our eraser,
 *     before the engine call, and once more after every eraser has run,
 *     because WooCommerce's customer eraser saves the profile after ours and
 *     that save queues a new customer update (PRO-3986).
 *   - And the block-checkout newsletter consent marker
 *     (`_smaily_newsletter_optin` order meta, PRO-3406/PRO-3426) — exported as
 *     the consent given on that order, removed on erasure. The Smaily contact
 *     keeps its own consent history.
 *   - And the discount codes the plugin made for the address (CON-213,
 *     AutomationDiscount): exported (code, dates, used or not); on erasure
 *     an unused code is deleted and a used one stays with its order without
 *     the address.
 *
 * The engine call is injected via a closure so tests stand up a mock engine.
 */
class GdprHandler {

	private const GROUP_ID    = 'smaily-connect-rec-engine';
	private const ERASER_ID   = 'smaily-connect-rec-engine';
	private const EXPORTER_ID = 'smaily-connect-rec-engine';

	/**
	 * Orders the exporter and eraser handle per page — what WooCommerce's
	 * own order eraser takes (PRO-3997).
	 */
	public const ORDERS_PER_PAGE = 10;

	/** The export's error code when the guests' back-in-stock requests could not be read (CON-515, CON-529). */
	public const GUEST_STOCK_ALERTS_UNREADABLE = 'stock_alert_guests_read_failed';

	/** The plugin's rec-specific order meta (read off an order, never the order itself). */
	private const ORDER_META_KEYS = array(
		'_smaily_rec_id',
		'_smaily_visitor_token',
		'_smaily_rec_ctx',
		'_smaily_anon_session_id',
	);

	/**
	 * Engine customer-record fields that are DECISION LOGIC, not subject-access
	 * personal data (DATA_MODEL_GDPR.md): the engine's classification of the
	 * customer. Stripped from the export; the rest of the record is surfaced.
	 *
	 * @var string[]
	 */
	private const CUSTOMER_DECISION_FIELDS = array(
		'rfm_recency',
		'rfm_frequency',
		'rfm_monetary',
		'segment',
		'segment_confidence',
		'engagement_state',
		'engagement_state_since',
		'engagement_score',
		'engagement_trajectory',
		'loyalty_signals',
		'discount_sensitivity',
		'preferred_send_window',
		'exploration_credits',
		'exploration_credits_at',
		'cold_start_tier',
		'inferred_species',
		'inferred_attributes',
	);

	private RecEngineSettings $settings;
	private CartSessionStore $cart_store;
	private EventQueue $event_queue;
	private IngestQueue $ingest_queue;
	private PrivacyRequests $privacy_requests;
	private StockAlertRequests $stock_alerts;

	/** The guests' back-in-stock requests (CON-515); null: built once migration 017 made the table. */
	private ?StockAlertGuests $guest_alerts;

	/** @var callable(): Client */
	private $client_factory;

	/**
	 * @param callable(): Client   $client_factory   The export's client.
	 * @param PrivacyRequests|null    $privacy_requests The queued §9 deletion; null = one on $ingest_queue.
	 * @param StockAlertRequests|null $stock_alerts     The store's copy of the back-in-stock requests (CON-360).
	 * @param StockAlertGuests|null   $guest_alerts     The guests' back-in-stock requests (CON-515).
	 */
	public function __construct( RecEngineSettings $settings, callable $client_factory, CartSessionStore $cart_store, EventQueue $event_queue, IngestQueue $ingest_queue, ?PrivacyRequests $privacy_requests = null, ?StockAlertRequests $stock_alerts = null, ?StockAlertGuests $guest_alerts = null ) {
		$this->settings         = $settings;
		$this->client_factory   = $client_factory;
		$this->cart_store       = $cart_store;
		$this->event_queue      = $event_queue;
		$this->ingest_queue     = $ingest_queue;
		$this->privacy_requests = $privacy_requests ?? new PrivacyRequests( $ingest_queue, $settings, $client_factory );
		$this->stock_alerts     = $stock_alerts ?? new StockAlertRequests();
		$this->guest_alerts     = $guest_alerts;
	}

	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'wp_privacy_personal_data_erased', array( $this, 'after_erasure' ) );
	}

	/**
	 * `wp_privacy_personal_data_erased` — WordPress fires it once every eraser
	 * of the request has finished. WooCommerce's customer eraser runs after
	 * ours and saves the profile; the save fires `profile_update`, which
	 * queues a new customer update (CustomerHookHandler). Dropping the
	 * waiting updates again here keeps that row, or one any other eraser
	 * queued, from sending the erased customer to the engine (PRO-3986).
	 * The same goes for a Smaily contact update still waiting in the Smaily
	 * queue (PRO-3995); HookHandler already skips the one WooCommerce's
	 * profile save would queue.
	 *
	 * @param int|string $request_id The erasure request's post id.
	 */
	public function after_erasure( $request_id ): void {
		$request = wp_get_user_request( (int) $request_id );
		if ( ! $request instanceof \WP_User_Request || $request->action_name !== 'remove_personal_data' ) {
			return;
		}

		$this->drop_waiting_updates( $request->email, $this->order_ids_for( $request->email ) );
		$this->event_queue->erase_for_privacy_request( $request->email );
		// A queue send already under way when the eraser ran can still have
		// made a discount code for the address (CON-213).
		AutomationDiscount::erase_for_address( $request->email );
	}

	/**
	 * @param array<string, mixed> $exporters
	 *
	 * @return array<string, mixed>
	 */
	public function register_exporter( array $exporters ): array {
		$exporters[ self::EXPORTER_ID ] = array(
			'exporter_friendly_name' => __( 'Smaily Connect data', 'smaily-connect' ),
			'callback'               => array( $this, 'export' ),
		);
		return $exporters;
	}

	/**
	 * @param array<string, mixed> $erasers
	 *
	 * @return array<string, mixed>
	 */
	public function register_eraser( array $erasers ): array {
		$erasers[ self::ERASER_ID ] = array(
			'eraser_friendly_name' => __( 'Smaily Connect data', 'smaily-connect' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Art 15 exporter callback. WordPress calls it page by page, from page 1,
	 * until it answers `done` (PRO-3997): every page exports the next
	 * ORDERS_PER_PAGE orders, and page 1 also exports everything that is not
	 * about one order — the engine record (one engine call), the identity
	 * marker, the cart sessions, the Smaily queue rows, the discount codes
	 * and the Smaily unsubscribe the store remembers (CON-520).
	 *
	 * When that unsubscribe, or a guest's back-in-stock requests (CON-515),
	 * cannot be read, page 1 answers an error instead of an export without
	 * it, before the engine call (CON-529): WordPress stops the export and
	 * the admin runs it again.
	 *
	 * @return array{data: array<int, array<string, mixed>>, done: bool}|\WP_Error
	 */
	public function export( string $email, int $page = 1 ) {
		$page      = max( 1, $page );
		$order_ids = $this->order_ids_for( $email );
		$items     = $this->order_export_items( $this->orders_on_page( $order_ids, $page ) );

		if ( $page === 1 ) {
			try {
				$opt_out = $this->opt_out_export_items( $email );
			} catch ( OptOutReadException $e ) {
				return new \WP_Error(
					OptOutReadException::REASON,
					__( 'The store\'s record of an unsubscribe in Smaily could not be read. Run the export again later.', 'smaily-connect' )
				);
			}
			$guest_alerts = $this->guest_stock_alert_export_items( $email );
			if ( $guest_alerts === null ) {
				return new \WP_Error(
					self::GUEST_STOCK_ALERTS_UNREADABLE,
					__( 'The store\'s back-in-stock requests could not be read. Run the export again later.', 'smaily-connect' )
				);
			}

			$items = array_merge(
				$this->engine_export_items( $email ),
				$items,
				$this->identity_marker_export_items( $email ),
				$this->cart_session_export_items( $email ),
				$this->event_queue_export_items( $email ),
				$this->discount_code_export_items( $email ),
				$this->stock_alert_export_items( $email ),
				$guest_alerts,
				$opt_out
			);
		}

		return array(
			'data' => $items,
			'done' => self::is_last_page( $order_ids, $page ),
		);
	}

	/**
	 * Art 17 eraser callback. WordPress calls it page by page, from page 1,
	 * until it answers `done` (PRO-3997). Every page removes the markers of
	 * the next ORDERS_PER_PAGE orders. Page 1 also does, once, everything
	 * that is not about one order: it drops the waiting updates of the WP
	 * user and of EVERY order of the customer (order_ids_for(); ids only, nothing
	 * loaded), and the user's waiting login jobs, before the engine call, so
	 * nothing sends the customer to the engine again after it (PRO-3906,
	 * CON-275); then the engine
	 * call, the identity marker, the cart sessions, both queues, the refused
	 * list, the Smaily unsubscribe the store remembers (CON-520; its keyed
	 * hash stays on the suppression list), the discount codes and the
	 * messages. When that unsubscribe cannot be read, nothing of it changes
	 * and page 1 reports it retained, with a message: a rerun of the
	 * erasure removes it (CON-529). A guest's back-in-stock requests
	 * (CON-515) are deleted by the address's keyed hash, with the same rule
	 * when the delete fails; its waiting queue rows go with the Smaily
	 * queue's.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase( string $email, int $page = 1 ): array {
		$page      = max( 1, $page );
		$order_ids = $this->order_ids_for( $email );
		$orders    = $this->orders_on_page( $order_ids, $page );

		if ( $page > 1 ) {
			return array(
				'items_removed'  => $this->erase_order_meta( $orders ),
				'items_retained' => false,
				'messages'       => array(),
				'done'           => self::is_last_page( $order_ids, $page ),
			);
		}

		// Before the engine call, so no update still waiting in the queue
		// sends the customer to the engine again after it (PRO-3906).
		$removed       = $this->drop_waiting_updates( $email, $order_ids );
		$engine_queued = $this->erase_engine( $email );
		if ( $engine_queued ) {
			$removed = true;
		}
		if ( $this->erase_order_meta( $orders ) ) {
			$removed = true;
		}
		if ( $this->erase_identity_marker( $email ) ) {
			$removed = true;
		}
		if ( $this->erase_cart_sessions( $email ) ) {
			$removed = true;
		}
		$user_id = $this->user_id_for( $email );
		if ( $user_id > 0 && $this->stock_alerts->delete_for_user( $user_id ) > 0 ) {
			$removed = true;
		}
		// A guest's back-in-stock requests (CON-515); a failed delete keeps
		// them and says so — a rerun removes them (CON-529's rule).
		$guests       = $this->guest_alerts();
		$guest_alerts = $guests !== null ? $guests->delete_for_address( $email ) : 0;
		if ( is_int( $guest_alerts ) && $guest_alerts > 0 ) {
			$removed = true;
		}
		if ( $this->ingest_queue->delete_for_privacy_request( $email ) > 0 ) {
			$removed = true;
		}
		foreach ( array( BackfillJob::OPTION_REFUSED, BackfillJob::OPTION_UNREADABLE ) as $list ) {
			if ( $this->erase_skipped_contact( $list, $email ) ) {
				$removed = true;
			}
		}
		// What the store remembers of an unsubscribe or delete in Smaily
		// (CON-520): only the keyed hash stays, on the suppression list.
		$retained = false;
		try {
			if ( OptOutMemory::erase( $email, $user_id ) ) {
				$removed = true;
			}
		} catch ( OptOutReadException $e ) {
			$retained = true;
		}
		$codes = AutomationDiscount::erase_for_address( $email );
		if ( $codes['deleted'] + $codes['anonymised'] > 0 ) {
			$removed = true;
		}

		$queue    = $this->event_queue->erase_for_privacy_request( $email );
		$messages = $this->event_queue_messages( $queue );
		$removed  = $removed || $messages !== array();

		if ( $engine_queued ) {
			// The §9 deletion goes out from the background (CON-431).
			$messages[] = __( 'Campaign Intelligence gets the deletion request in the background. It is sent again until Campaign Intelligence accepts it.', 'smaily-connect' );
		}

		if ( $retained ) {
			$messages[] = __( 'The store\'s record of an unsubscribe in Smaily could not be read, so it was not erased. Run the erasure again later.', 'smaily-connect' );
		}
		if ( $guest_alerts === false ) {
			$messages[] = __( 'The store\'s back-in-stock requests could not be erased. Run the erasure again later.', 'smaily-connect' );
		}

		// The plugin has no call that deletes a Smaily contact (PRO-3995).
		$messages[] = __( 'This request does not remove the contact from your Smaily account. Remove it in Smaily too if needed.', 'smaily-connect' );

		return array(
			'items_removed'  => $removed,
			// Nothing else personal is kept back: the rows that stay are anonymised.
			'items_retained' => $retained || $guest_alerts === false,
			'messages'       => $messages,
			'done'           => self::is_last_page( $order_ids, $page ),
		);
	}

	// --- export internals --------------------------------------------------

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function engine_export_items( string $email ): array {
		if ( ! $this->settings->sending_allowed() ) {
			return array();
		}

		// The export shares the engine's limit of privacy requests (CON-431).
		$this->privacy_requests->count_request();
		try {
			$export = ( $this->client_factory )()->customer_export( $email );
		} catch ( ApiException $e ) {
			if ( $e->getCode() !== 404 ) {
				\Smaily\Connect\Support\DebugLog::write( '[smaily-connect gdpr.export] ' . $e->summary() );
			}
			return array(); // 404 = no engine record; other errors must not fail the whole WP export.
		}

		$items = array();

		// Customer record minus decision-logic fields.
		if ( isset( $export['customer'] ) && is_array( $export['customer'] ) && $export['customer'] !== array() ) {
			$items[] = $this->group_item(
				'Recommendation profile',
				'engine-customer',
				$this->strip_decision_fields( $export['customer'] )
			);
		}

		// Activity arrays — one item per row.
		$sections = array(
			'browse_events'        => 'Browse events (Campaign Intelligence)',
			'recommendations'      => 'Recommendations shown',
			'email_events'         => 'Email interaction signals',
			'visitor_tokens'       => 'Visitor tokens',
			// Contract v1.32.0 §8: bookings and visits a booking system sent to
			// the same engine store (§6b). This plugin sends none.
			'outcome_events'       => 'Bookings and visits (Campaign Intelligence)',
			// Contract v1.35.0 §8: back-in-stock requests a connector of the
			// same engine store sent (§6c). This plugin sends none.
			'stock_alert_requests' => 'Back-in-stock requests (Campaign Intelligence)',
			// Contract v1.37.0 §8: the customer's store customer ids, loyalty
			// numbers and phone number the engine keeps as lookup keys.
			'identifiers'          => 'Customer identifiers (Campaign Intelligence)',
		);
		foreach ( $sections as $key => $label ) {
			if ( ! isset( $export[ $key ] ) || ! is_array( $export[ $key ] ) ) {
				continue;
			}
			foreach ( $export[ $key ] as $index => $row ) {
				if ( is_array( $row ) ) {
					$items[] = $this->group_item( $label, $key . '-' . $index, $row );
				}
			}
		}
		// NOTE: orders / order_items are deliberately NOT exported — WooCommerce's
		// own exporter owns purchase data (DATA_MODEL_GDPR.md).

		return $items;
	}

	/**
	 * @param \WC_Order[] $orders One page of the orders billed to the address.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function order_export_items( array $orders ): array {
		$items = array();

		foreach ( $orders as $order ) {
			$pairs = array();
			foreach ( self::ORDER_META_KEYS as $key ) {
				// $order->get_meta is storage-agnostic (HPOS-safe); get_post_meta
				// would miss it under HPOS, where order meta is in wc_orders_meta.
				$value = (string) $order->get_meta( $key );
				if ( $value !== '' ) {
					$pairs[ $key ] = $value;
				}
			}
			if ( $pairs !== array() ) {
				// Only the rec-meta off the order — NOT the order's line items / totals.
				$items[] = $this->group_item( 'Recommendation attribution (order meta)', 'order-' . $order->get_id(), $pairs );
			}

			if ( (string) $order->get_meta( HookHandler::ORDER_META_NEWSLETTER_OPTIN ) !== '' ) {
				// The consent evidence the block checkout kept on the order (PRO-3426).
				$items[] = $this->group_item(
					'Newsletter consent (order meta)',
					'newsletter-optin-order-' . $order->get_id(),
					array(
						'Order' => $order->get_order_number(),
						'Newsletter consent given at checkout' => 'Yes',
					)
				);
			}
		}

		return $items;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function identity_marker_export_items( string $email ): array {
		$items = array();

		$user = $this->user_for( $email );
		if ( $user instanceof \WP_User ) {
			$merged = (string) get_user_meta( $user->ID, IdentityHookHandler::MERGED_META_KEY, true );
			if ( $merged !== '' ) {
				$items[] = $this->group_item(
					'Recommendation identity marker',
					'user-merge',
					array( IdentityHookHandler::MERGED_META_KEY => $merged )
				);
			}
			// Which set of membership plans the engine holds for the
			// customer (CON-382).
			$price_group = (string) get_user_meta( $user->ID, CustomerPayloadBuilder::META_PRICE_GROUP, true );
			if ( $price_group !== '' ) {
				$items[] = $this->group_item(
					'Recommendation price group',
					'user-price-group',
					array( CustomerPayloadBuilder::META_PRICE_GROUP => $price_group )
				);
			}
		}

		return $items;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function cart_session_export_items( string $email ): array {
		$items = array();

		foreach ( $this->cart_store->rows_for_privacy_request( $email, $this->user_id_for( $email ) ) as $row ) {
			$pairs = array();
			foreach ( $row as $column => $value ) {
				if ( $column !== 'id' && $value !== null && $value !== '' ) {
					$pairs[ $column ] = $value;
				}
			}
			$items[] = $this->group_item( 'Abandoned-cart session', 'cart-session-' . $row['id'], $pairs );
		}

		return $items;
	}

	/**
	 * The Smaily queue rows queued for this address (PRO-2383). What the plugin
	 * queued and when — never the payload: it is the store's own message body,
	 * built from data WooCommerce and Smaily already own, and the row is here
	 * as a delivery record.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function event_queue_export_items( string $email ): array {
		$items = array();

		foreach ( $this->event_queue->rows_for_privacy_request( $email ) as $row ) {
			$items[] = $this->group_item(
				'Queued Smaily message',
				'event-queue-' . $row['id'],
				array(
					'event_type' => $row['event_type'],
					'created_at' => $row['created_at'],
				)
			);
		}

		return $items;
	}

	/**
	 * The store's copy of the user's back-in-stock requests (CON-360): the
	 * product, its key, when, the consent recorded with it and its state.
	 * Times are UTC.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function stock_alert_export_items( string $email ): array {
		$user_id = $this->user_id_for( $email );
		if ( $user_id <= 0 ) {
			return array();
		}

		$items = array();
		foreach ( $this->stock_alerts->all_for_user( $user_id ) as $row ) {
			$pairs = array();
			foreach ( $row as $column => $value ) {
				if ( $column !== 'id' && $value !== null && $value !== '' ) {
					$pairs[ $column ] = $value;
				}
			}
			$items[] = $this->group_item( 'Back-in-stock request', 'stock-alert-' . $row['id'], $pairs );
		}

		return $items;
	}

	/**
	 * A guest's back-in-stock requests on a store without Campaign
	 * Intelligence (CON-515): the product, when it was asked, its state and
	 * when it closed — the address is the request's key. Times are UTC.
	 * Null when the table could not be read (CON-529's rule).
	 *
	 * @return array<int, array<string, mixed>>|null
	 */
	private function guest_stock_alert_export_items( string $email ): ?array {
		$guests = $this->guest_alerts();
		$rows   = $guests !== null ? $guests->all_for_address( $email ) : array();
		if ( $rows === false ) {
			return null;
		}

		$items = array();
		foreach ( $rows as $row ) {
			$pairs = array();
			foreach ( $row as $column => $value ) {
				if ( $column !== 'id' && $value !== null && $value !== '' ) {
					$pairs[ $column ] = $value;
				}
			}
			$items[] = $this->group_item( 'Back-in-stock request', 'stock-alert-guest-' . $row['id'], $pairs );
		}

		return $items;
	}

	/** The guests' requests; null before migration 017 made the table. */
	private function guest_alerts(): ?StockAlertGuests {
		if ( $this->guest_alerts === null && StockAlertGuests::ready() ) {
			$this->guest_alerts = new StockAlertGuests();
		}
		return $this->guest_alerts;
	}

	/**
	 * The discount codes the plugin made for this address (CON-213): the
	 * code, when it was made, when it stops working and whether it was used.
	 * Dates are store time.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function discount_code_export_items( string $email ): array {
		$items = array();

		foreach ( AutomationDiscount::codes_for_address( $email ) as $coupon ) {
			$created = $coupon->get_date_created( 'edit' );
			$expires = $coupon->get_date_expires( 'edit' );
			$items[] = $this->group_item(
				'Discount codes',
				'discount-code-' . $coupon->get_id(),
				array(
					'Code'    => $coupon->get_code( 'edit' ),
					'Created' => $created !== null ? $created->date_i18n( 'Y-m-d H:i' ) : '',
					'Expires' => $expires !== null ? $expires->date_i18n( 'Y-m-d H:i' ) : '',
					'Used'    => $coupon->get_usage_count( 'edit' ) > 0 ? 'Yes' : 'No',
				)
			);
		}

		return $items;
	}

	/**
	 * When the store read an unsubscribe or delete of this address in
	 * Smaily, and whether an erasure left the address on the store's
	 * suppression list — either keeps the store from syncing it (CON-520).
	 * Store time.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function opt_out_export_items( string $email ): array {
		$items = array();

		$at = OptOutMemory::remembered_at( $email );
		if ( $at > 0 ) {
			$items[] = $this->group_item(
				'Smaily unsubscribe',
				'smaily-opt-out',
				array( 'Unsubscribed or deleted in Smaily, read by the store' => wp_date( 'Y-m-d H:i', $at ) )
			);
		}
		if ( OptOutMemory::suppressed( $email ) ) {
			$items[] = $this->group_item(
				'Smaily unsubscribe',
				'smaily-suppressed',
				array( 'On the store\'s suppression list' => 'Yes' )
			);
		}

		return $items;
	}

	// --- erase internals ---------------------------------------------------

	/**
	 * Queue the engine's §9 deletion (CON-431); PrivacyRequests sends it.
	 * It also replaces the address's waiting opt-outs. Returns whether it
	 * waits now.
	 */
	private function erase_engine( string $email ): bool {
		if ( ! $this->settings->is_connected() ) {
			return false;
		}
		return $this->privacy_requests->queue_delete( $email );
	}

	/**
	 * Delete the customer's customer and order updates that are still waiting
	 * in the Campaign Intelligence queue (PRO-3906): the WP user with this
	 * address, and the customer's orders. A row not yet attempted holds no
	 * copy, so IngestQueue::delete_for_privacy_request() cannot see it. The
	 * user's waiting login jobs go too (CON-275): a run would send the
	 * customer (§4) and bind the visitor token (§7). A new Action Scheduler
	 * job that carries a user must be cancelled here as well. So do the
	 * orders' waiting payment-reminder checks (audit L2): WooCommerce keeps an
	 * order's address on erasure by default, and a check would remind it.
	 *
	 * @param int[] $order_ids The ids of every order of the customer (order_ids_for()).
	 */
	private function drop_waiting_updates( string $email, array $order_ids ): bool {
		$deleted = 0;

		$user_id = $this->user_id_for( $email );
		if ( $user_id > 0 ) {
			$deleted += $this->ingest_queue->delete_unsent( CustomerFlusher::EVENT_CUSTOMER_UPSERT, array( $user_id ) );
			// A waiting back-in-stock request or cancel names the user (CON-360).
			$deleted += $this->ingest_queue->delete_unsent( StockAlertFlusher::EVENT_REQUEST, array( $user_id ) );
			$deleted += $this->ingest_queue->delete_unsent( StockAlertFlusher::EVENT_CANCEL, array( $user_id ) );
			// A waiting login job would send the customer and bind the token (CON-275).
			$deleted += LoginMerge::forget_user( $user_id );
		}

		// A guest's waiting back-in-stock request holds the typed address, its
		// row named by the address's keyed hash (CON-360).
		$deleted += $this->ingest_queue->delete_unsent( StockAlertFlusher::EVENT_GUEST_REQUEST, array( PrivacyRequests::anonymous_id( $email ) ) );

		if ( $order_ids !== array() ) {
			$deleted += $this->ingest_queue->delete_unsent( OrderFlusher::EVENT_ORDER_UPSERT, $order_ids );
			$deleted += PaymentReminderCheck::forget_orders( $order_ids );
		}

		return $deleted > 0;
	}

	/**
	 * @param \WC_Order[] $orders One page of the orders billed to the address.
	 */
	private function erase_order_meta( array $orders ): bool {
		$removed = false;

		// The rec markers plus the newsletter consent marker (PRO-3426).
		$order_keys = array_merge( self::ORDER_META_KEYS, array( HookHandler::ORDER_META_NEWSLETTER_OPTIN ) );

		foreach ( $orders as $order ) {
			$dirty = false;
			foreach ( $order_keys as $key ) {
				if ( (string) $order->get_meta( $key ) !== '' ) {
					$order->delete_meta_data( $key ); // HPOS-safe (vs delete_post_meta).
					$dirty   = true;
					$removed = true;
				}
			}
			if ( $dirty ) {
				$order->save();
			}
		}

		return $removed;
	}

	private function erase_identity_marker( string $email ): bool {
		$removed = false;

		$user = $this->user_for( $email );
		if ( ! $user instanceof \WP_User ) {
			return false;
		}
		foreach ( array( IdentityHookHandler::MERGED_META_KEY, CustomerPayloadBuilder::META_PRICE_GROUP ) as $key ) {
			if ( (string) get_user_meta( $user->ID, $key, true ) !== '' ) {
				delete_user_meta( $user->ID, $key );
				$removed = true;
			}
		}

		return $removed;
	}

	/**
	 * Remove the WP user with the address from one of the contact import's
	 * skip lists — the contacts Smaily refused (PRO-3988) or those the plugin
	 * could not read (CON-305) — lowering its total by as many.
	 */
	private function erase_skipped_contact( string $option, string $email ): bool {
		$user_id = $this->user_id_for( $email );
		$stored  = $user_id > 0 ? get_option( $option ) : false;
		if ( ! is_array( $stored ) || ! is_array( $stored['contacts'] ?? null ) ) {
			return false;
		}

		$kept    = array_values(
			array_filter(
				$stored['contacts'],
				static fn ( $entry ): bool => ! is_array( $entry ) || (int) ( $entry['user_id'] ?? 0 ) !== $user_id
			)
		);
		$dropped = count( $stored['contacts'] ) - count( $kept );
		if ( $dropped === 0 ) {
			return false;
		}

		update_option(
			$option,
			array(
				'count'    => max( 0, (int) ( $stored['count'] ?? 0 ) - $dropped ),
				'contacts' => $kept,
			),
			false
		);

		return true;
	}

	private function erase_cart_sessions( string $email ): bool {
		return $this->cart_store->delete_rows_for_privacy_request( $email, $this->user_id_for( $email ) ) > 0;
	}

	/**
	 * Say what happened to the Smaily queue rows — WordPress shows an eraser's
	 * messages next to its result, and "removed" and "anonymised" are two
	 * different outcomes the requester is entitled to be told apart.
	 *
	 * @param array{removed: int, redacted: int} $queue
	 *
	 * @return array<int, string>
	 */
	private function event_queue_messages( array $queue ): array {
		$messages = array();

		if ( $queue['removed'] > 0 ) {
			$messages[] = sprintf(
				/* translators: %d: number of queued Smaily messages deleted. */
				_n(
					'Removed %d Smaily message that was still queued for this address.',
					'Removed %d Smaily messages that were still queued for this address.',
					$queue['removed'],
					'smaily-connect'
				),
				$queue['removed']
			);
		}

		if ( $queue['redacted'] > 0 ) {
			$messages[] = sprintf(
				/* translators: %d: number of already-sent Smaily event-log records anonymised. */
				_n(
					'Anonymised %d already-sent Smaily record in the event log.',
					'Anonymised %d already-sent Smaily records in the event log.',
					$queue['redacted'],
					'smaily-connect'
				),
				$queue['redacted']
			);
		}

		return $messages;
	}

	// --- helpers -----------------------------------------------------------

	/**
	 * The WP user id for an email, or 0 — used to widen the cart-session match
	 * to a row keyed by user_id (see rows_for_privacy_request()).
	 */
	private function user_id_for( string $email ): int {
		$user = $this->user_for( $email );
		return $user instanceof \WP_User ? (int) $user->ID : 0;
	}

	/**
	 * The WP user with exactly this address (any letter case), or null.
	 * get_user_by() compares under the column's collation, which on the usual
	 * databases ignores accents too, so a request for jane@… would get the
	 * account of jäne@… — another person (PRO-3986).
	 */
	private function user_for( string $email ): ?\WP_User {
		$user = get_user_by( 'email', $email );
		if ( ! $user instanceof \WP_User ) {
			return null;
		}
		return strtolower( trim( (string) $user->user_email ) ) === strtolower( trim( $email ) ) ? $user : null;
	}

	/**
	 * The ids of the customer's orders, ascending. They come from the active
	 * order table with no status filter, so an order with a custom status
	 * (registered or not) or in the trash is found too, and the address
	 * matches in any letter case (PRO-3908) but not across accents
	 * (PRO-3986) — `wc_get_orders()` sees only the registered statuses.
	 * The orders of the WP user with the address count too, found by the
	 * user id, because an order keeps the billing address it was placed
	 * with (CON-302) — WooCommerce's own order eraser does the same.
	 * Only the ids: the orders are loaded a page at a time (PRO-3997).
	 * Protected as a unit-test seam, like load_order().
	 *
	 * @return int[]
	 */
	protected function order_ids_for( string $email ): array {
		global $wpdb;
		if ( ! function_exists( 'wc_get_order' ) ) {
			return array();
		}
		$hpos    = OrderBackfillJob::uses_hpos();
		$user_id = $this->user_id_for( $email );
		$args    = $user_id > 0 ? array( $email, $user_id ) : array( $email );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The SQL holds table names only; the address and the user id are prepare()d.
		$ids = $wpdb->get_col( $wpdb->prepare( self::order_ids_sql( $hpos, $wpdb->prefix, $user_id > 0 ), ...$args ) );

		return array_map( 'intval', $ids );
	}

	/**
	 * One order as a WC_Order (storage-agnostic — works under both legacy
	 * posts and HPOS, and gives us $order->get_meta for the rec-meta), or
	 * null. Protected as a unit-test seam: defining `wc_get_order` in the
	 * unit suite would leak into every later test that relies on it being
	 * absent.
	 */
	protected function load_order( int $id ): ?\WC_Order {
		$order = wc_get_order( $id );
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * The orders on one page (1-based) of the exporter or eraser: the next
	 * ORDERS_PER_PAGE ids in ascending order, loaded. An order placed while
	 * the request runs gets a higher id, so it only joins the last page.
	 *
	 * @param int[] $order_ids
	 *
	 * @return \WC_Order[]
	 */
	private function orders_on_page( array $order_ids, int $page ): array {
		$out = array();
		foreach ( array_slice( $order_ids, ( $page - 1 ) * self::ORDERS_PER_PAGE, self::ORDERS_PER_PAGE ) as $id ) {
			$order = $this->load_order( $id );
			if ( $order instanceof \WC_Order ) {
				$out[] = $order;
			}
		}
		return $out;
	}

	/**
	 * Whether this page holds the last of the orders (page 1 with no orders
	 * at all is the last page).
	 *
	 * @param int[] $order_ids
	 */
	private static function is_last_page( array $order_ids, int $page ): bool {
		return count( $order_ids ) <= $page * self::ORDERS_PER_PAGE;
	}

	/**
	 * The query for the ids of the orders billed to one address (one `%s`) in
	 * the active order table: `wc_orders.billing_email` under HPOS, the
	 * `_billing_email` post meta under legacy storage. No status filter. The
	 * address matches through AddressMatch::column_equals() — any letter
	 * case, but bytes after lowering: `LOWER( col ) = LOWER( %s )` alone
	 * still compares under the column's collation, which on the usual
	 * databases ignores accents, so jane@… would find jäne@…'s orders
	 * (PRO-3986, PRO-3909). With $with_account the orders of one customer
	 * account count too, through a second placeholder: `wc_orders.customer_id
	 * = %d` under HPOS, the `_customer_user` post meta `= %s` under legacy
	 * storage, where the meta row holds the id as a string (CON-302). PURE
	 * (no DB) so both storage paths are unit-testable.
	 */
	public static function order_ids_sql( bool $hpos, string $prefix, bool $with_account = false ): string {
		$spec = OrderBackfillJob::table_spec( $hpos, $prefix );
		if ( $hpos ) {
			$where = AddressMatch::column_equals( 'billing_email' );
			if ( $with_account ) {
				$where = "( {$where} OR customer_id = %d )";
			}
			return "SELECT {$spec['id_col']} FROM {$spec['table']} WHERE {$where} ORDER BY {$spec['id_col']} ASC";
		}
		$where = "m.meta_key = '_billing_email' AND " . AddressMatch::column_equals( 'm.meta_value' );
		if ( ! $with_account ) {
			return "SELECT p.{$spec['id_col']} FROM {$spec['table']} p INNER JOIN {$prefix}postmeta m ON m.post_id = p.{$spec['id_col']} WHERE {$where} ORDER BY p.{$spec['id_col']} ASC";
		}
		// An order can match on both of its meta rows, hence DISTINCT.
		return "SELECT DISTINCT p.{$spec['id_col']} FROM {$spec['table']} p INNER JOIN {$prefix}postmeta m ON m.post_id = p.{$spec['id_col']} WHERE ( {$where} ) OR ( m.meta_key = '_customer_user' AND m.meta_value = %s ) ORDER BY p.{$spec['id_col']} ASC";
	}

	/**
	 * @param array<string, mixed> $customer
	 *
	 * @return array<string, mixed>
	 */
	private function strip_decision_fields( array $customer ): array {
		foreach ( self::CUSTOMER_DECISION_FIELDS as $field ) {
			unset( $customer[ $field ] );
		}
		return $customer;
	}

	/**
	 * Build one WP Privacy export item from a flat associative array.
	 *
	 * @param array<string, mixed> $pairs
	 *
	 * @return array<string, mixed>
	 */
	private function group_item( string $group_label, string $item_id, array $pairs ): array {
		$data = array();
		foreach ( $pairs as $name => $value ) {
			$data[] = array(
				'name'  => (string) $name,
				'value' => is_scalar( $value ) ? (string) $value : (string) wp_json_encode( $value ),
			);
		}
		return array(
			'group_id'    => self::GROUP_ID,
			'group_label' => $group_label,
			'item_id'     => self::GROUP_ID . '-' . $item_id,
			'data'        => $data,
		);
	}
}
