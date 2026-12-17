<?php
/**
 * Unit: GdprHandler's cart-session coverage (PRO-1343) — the WP Privacy
 * exporter/eraser also surfaces/removes `smly_plus_cart_session` rows, not
 * just rec-engine data. The engine + order-meta paths already have
 * integration coverage (RecEngineGdprTest); this file isolates the new
 * cart-session logic with a fake CartSessionStore double, mirroring the
 * fake-store pattern in CartAbandonmentSweeperTest.
 *
 * @package Smaily\Connect\Tests\Unit\Privacy
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Privacy;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\PaymentReminderCheck;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\CustomerPayloadBuilder;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\RecEngine\LoginMerge;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Smaily\RecEngine\StockAlertFlusher;
use Smaily\Connect\Smaily\RecEngine\StockAlertRequests;
use Smaily\Connect\Smaily\StockAlertGuests;

final class GdprHandlerTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'get_user_by' )->justReturn( false );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'as_unschedule_action' )->justReturn( null ); // No payment reminder waits (audit L2).
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'wp_hash' )->alias( 'md5' ); // A guest's stock alert row is named by it (CON-360).
		Functions\when( '_n' )->alias(
			static fn ( string $single, string $plural, int $number ): string => 1 === $number ? $single : $plural
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_export_includes_a_cart_session_row(): void {
		$store = $this->fake_store(
			array(
				array(
					'id'                   => 5,
					'cart_token'           => 'tok-1',
					'user_id'              => 0,
					'email'                => 'shopper@example.test',
					'first_name'           => 'Jane',
					'last_name'            => 'Doe',
					'cart_content'         => '[{"product_id":123,"variation_id":0,"quantity":2}]',
					'cart_updated'         => '2026-07-14 10:00:00',
					'reminder_enqueued_at' => null,
					'created_at'           => '2026-07-14 09:00:00',
				),
			)
		);

		$export = $this->handler( $store )->export( 'shopper@example.test' );
		$item   = $this->find_group_item( $export, 'Abandoned-cart session' );

		self::assertNotNull( $item, 'cart-session row surfaced under its own group label.' );
		self::assertSame( 'tok-1', $this->field( $item, 'cart_token' ) );
		self::assertSame( '[{"product_id":123,"variation_id":0,"quantity":2}]', $this->field( $item, 'cart_content' ) );
	}

	public function test_export_omits_the_id_column_and_empty_fields(): void {
		$store = $this->fake_store(
			array(
				array(
					'id'                   => 9,
					'cart_token'           => 'tok-2',
					'user_id'              => 0,
					'email'                => 'shopper2@example.test',
					'first_name'           => '',
					'last_name'            => '',
					'cart_content'         => '[]',
					'cart_updated'         => '2026-07-14 10:00:00',
					'reminder_enqueued_at' => null,
					'created_at'           => '2026-07-14 09:00:00',
				),
			)
		);

		$export = $this->handler( $store )->export( 'shopper2@example.test' );
		$item   = $this->find_group_item( $export, 'Abandoned-cart session' );
		self::assertNotNull( $item );

		$names = array_column( $item['data'], 'name' );
		self::assertNotContains( 'id', $names, 'the internal row id is not subject-access data.' );
		self::assertNotContains( 'first_name', $names, 'empty column omitted.' );
		self::assertNotContains( 'reminder_enqueued_at', $names, 'null column omitted.' );
	}

	public function test_export_resolves_the_wp_user_id_for_the_store_lookup(): void {
		Functions\when( 'get_user_by' )->alias(
			static fn ( string $field, $value ) => $field === 'email' && $value === 'shopper@example.test'
				? new class() extends \WP_User {
					public function __construct() {
						$this->ID         = 7;
						$this->user_email = 'Shopper@Example.test'; // Any letter case is the same address.
					}
				}
				: false
		);
		$store = $this->fake_store( array() );

		$this->handler( $store )->export( 'shopper@example.test' );

		self::assertSame(
			array(
				'email'   => 'shopper@example.test',
				'user_id' => 7,
			),
			$store->lookup_calls[0] ?? null
		);
	}

	public function test_export_uses_user_id_zero_when_no_wp_user_matches(): void {
		$store = $this->fake_store( array() );

		$this->handler( $store )->export( 'nobody@example.test' );

		self::assertSame(
			array(
				'email'   => 'nobody@example.test',
				'user_id' => 0,
			),
			$store->lookup_calls[0] ?? null
		);
	}

	public function test_erase_removes_cart_session_rows_and_reports_removed(): void {
		$store                = $this->fake_store( array() );
		$store->delete_return = 2;

		$result = $this->handler( $store )->erase( 'shopper@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame(
			array(
				'email'   => 'shopper@example.test',
				'user_id' => 0,
			),
			$store->delete_calls[0] ?? null
		);
	}

	public function test_export_lists_queued_smaily_messages_without_their_payload(): void {
		$queue = $this->fake_queue(
			array(
				array(
					'id'         => 12,
					'event_type' => 'automation.abandoned_cart',
					'status'     => 'sent',
					'created_at' => '2026-09-01 08:00:00',
				),
			)
		);

		$export = $this->handler( $this->fake_store( array() ), $queue )->export( 'erase-me@example.test' );
		$item   = $this->find_group_item( $export, 'Queued Smaily message' );

		self::assertNotNull( $item );
		self::assertSame( 'automation.abandoned_cart', $this->field( $item, 'event_type' ) );
		self::assertSame( '2026-09-01 08:00:00', $this->field( $item, 'created_at' ) );
		self::assertSame( array( 'event_type', 'created_at' ), array_column( $item['data'], 'name' ) );
	}

	public function test_erase_reports_the_deleted_and_the_anonymised_queue_rows_apart(): void {
		// PRO-2383: two different outcomes — a queued message is gone, an
		// already-sent record stays in the Event Log with nothing personal in it.
		$queue = $this->fake_queue( array(), 2, 1 );

		$result = $this->handler( $this->fake_store( array() ), $queue )->erase( 'erase-me@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertFalse( $result['items_retained'], 'What stays is anonymised, so nothing personal is retained.' );
		self::assertSame( array( 'erase-me@example.test' ), $queue->erase_calls );
		self::assertSame(
			array(
				'Removed 2 Smaily messages that were still queued for this address.',
				'Anonymised 1 already-sent Smaily record in the event log.',
				'This request does not remove the contact from your Smaily account. Remove it in Smaily too if needed.',
			),
			$result['messages']
		);
	}

	public function test_erase_reports_false_when_nothing_was_removed_anywhere(): void {
		$store = $this->fake_store( array() );
		// delete_return defaults to 0; engine disconnected + no order-meta/user-merge stubs.

		$result = $this->handler( $store )->erase( 'nobody@example.test' );

		self::assertFalse( $result['items_removed'] );
	}

	public function test_erase_reports_the_deleted_ingest_queue_rows_as_removed(): void {
		// PRO-2384: the Campaign Intelligence queue's sent copies, deleted
		// whether or not the engine is connected.
		$ingest = $this->fake_ingest_queue( 2 );

		$result = $this->handler( $this->fake_store( array() ), null, array(), $ingest )->erase( 'erase-me@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame( array( 'erase-me@example.test' ), $ingest->erase_calls );
	}

	public function test_erase_drops_the_waiting_updates_of_the_user_and_the_orders_billed_to_the_address(): void {
		// PRO-3906: the WP user with the address, and its orders, by entity id.
		Functions\when( 'get_user_by' )->alias(
			static fn ( string $field, $value ) => $field === 'email' && $value === 'erase-me@example.test'
				? new class() extends \WP_User {
					public function __construct() {
						$this->ID         = 7;
						$this->user_email = 'erase-me@example.test';
					}
				}
				: false
		);
		$ingest = $this->fake_ingest_queue( 0, 3 );
		$orders = array( $this->fake_order( 11, '11', array() ), $this->fake_order( 12, '12', array() ) );

		$result = $this->handler( $this->fake_store( array() ), null, $orders, $ingest )->erase( 'erase-me@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame(
			array(
				array( 'customer.upsert', array( 7 ) ),
				array( 'order.upsert', array( 11, 12 ) ),
			),
			$ingest->unsent_calls
		);
	}

	public function test_erase_cancels_the_users_waiting_login_jobs(): void {
		// CON-275: a waiting login job would send the customer and bind the token.
		Functions\when( 'get_user_by' )->alias(
			static fn ( string $field, $value ) => $field === 'email' && $value === 'erase-me@example.test'
				? new class() extends \WP_User {
					public function __construct() {
						$this->ID         = 7;
						$this->user_email = 'erase-me@example.test';
					}
				}
				: false
		);
		$job = LoginMerge::args( 7, 'vs_0123456789ABCDEFabcdef', '', true, 2 );
		Functions\when( 'as_get_scheduled_actions' )->alias(
			static fn (): array => array(
				new class( $job ) {
					/** @var array<string, mixed> */
					private array $args;

					/** @param array<string, mixed> $args */
					public function __construct( array $args ) {
						$this->args = $args;
					}

					/** @return array<string, mixed> */
					public function get_args(): array {
						return $this->args;
					}
				},
			)
		);
		$unscheduled = array();
		Functions\when( 'as_unschedule_all_actions' )->alias(
			function ( string $hook, array $args, string $group ) use ( &$unscheduled ): void {
				$unscheduled[] = array( $hook, $args, $group );
			}
		);

		$result = $this->handler( $this->fake_store( array() ), null, array(), $this->fake_ingest_queue( 0 ) )->erase( 'erase-me@example.test' );

		self::assertTrue( $result['items_removed'], 'A cancelled login job counts as removed.' );
		self::assertSame( array( array( LoginMerge::HOOK, $job, LoginMerge::AS_GROUP ) ), $unscheduled );
	}

	public function test_erase_cancels_the_orders_waiting_payment_reminders(): void {
		// Audit L2: WooCommerce keeps the order's address on erasure by default.
		$unscheduled = array();
		Functions\when( 'as_unschedule_action' )->alias(
			function ( string $hook, array $args, string $group ) use ( &$unscheduled ): ?int {
				$unscheduled[] = array( $hook, $args, $group );
				return $args === array( 12 ) ? 40 : null;
			}
		);
		$orders = array( $this->fake_order( 11, '11', array() ), $this->fake_order( 12, '12', array() ) );

		$result = $this->handler( $this->fake_store( array() ), null, $orders, $this->fake_ingest_queue( 0 ) )->erase( 'erase-me@example.test' );

		self::assertTrue( $result['items_removed'], 'A cancelled reminder counts as removed.' );
		self::assertSame(
			array(
				array( PaymentReminderCheck::HOOK, array( 11 ), PaymentReminderCheck::AS_GROUP ),
				array( PaymentReminderCheck::HOOK, array( 12 ), PaymentReminderCheck::AS_GROUP ),
			),
			$unscheduled
		);
	}

	public function test_a_wp_user_whose_address_differs_by_an_accent_is_not_the_requester(): void {
		// PRO-3986: get_user_by() matches accent-blind on the usual collations.
		Functions\when( 'get_user_by' )->alias(
			static fn ( string $field, $value ) => $field === 'email'
				? new class() extends \WP_User {
					public function __construct() {
						$this->ID         = 8;
						$this->user_email = 'jäne@example.com';
					}
				}
				: false
		);
		$store  = $this->fake_store( array() );
		$ingest = $this->fake_ingest_queue( 0, 1 );

		$this->handler( $store, null, array(), $ingest )->erase( 'jane@example.com' );

		self::assertSame( array(), $ingest->unsent_calls, 'The other person\'s waiting updates stay.' );
		self::assertSame( 0, $store->delete_calls[0]['user_id'] ?? null, 'The other person\'s cart is not matched by user id.' );
	}

	public function test_erase_drops_no_waiting_update_when_no_user_or_order_has_the_address(): void {
		$ingest = $this->fake_ingest_queue( 0, 5 );

		$result = $this->handler( $this->fake_store( array() ), null, array(), $ingest )->erase( 'nobody@example.test' );

		self::assertFalse( $result['items_removed'] );
		self::assertSame( array(), $ingest->unsent_calls );
	}

	public function test_export_lists_the_users_back_in_stock_requests_without_the_row_id(): void {
		// CON-360: the store's own copy of a logged-in shopper's requests is
		// personal data (§6c rule 8).
		$this->user_with_address( 7, 'shopper@example.test' );
		$alerts = $this->fake_stock_alerts(
			array(
				array(
					'id'                => '3',
					'product_id'        => '42',
					'sku'               => 'woo-42',
					'requested_at'      => '2026-12-01 10:00:00',
					'marketing_consent' => '1',
					'state'             => 'open',
					'closed_at'         => null,
				),
			)
		);

		$export = $this->handler( $this->fake_store( array() ), null, array(), null, $alerts )->export( 'shopper@example.test' );
		$item   = $this->find_group_item( $export, 'Back-in-stock request' );

		self::assertNotNull( $item );
		self::assertSame( array( 7 ), $alerts->read_calls );
		self::assertSame( 'woo-42', $this->field( $item, 'sku' ) );
		self::assertSame( 'open', $this->field( $item, 'state' ) );
		self::assertNotContains( 'id', array_column( $item['data'], 'name' ) );
		self::assertNotContains( 'closed_at', array_column( $item['data'], 'name' ), 'An empty field is left out.' );
	}

	public function test_erase_deletes_the_users_back_in_stock_requests_and_their_waiting_rows(): void {
		$this->user_with_address( 7, 'shopper@example.test' );
		Functions\when( 'as_get_scheduled_actions' )->justReturn( array() ); // No login job waits.
		$ingest = $this->fake_ingest_queue( 0, 0, 1 );
		$alerts = $this->fake_stock_alerts( array(), 2 );

		$result = $this->handler( $this->fake_store( array() ), null, array(), $ingest, $alerts )->erase( 'shopper@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame( array( 7 ), $alerts->delete_calls );
		self::assertSame(
			array(
				array( StockAlertFlusher::EVENT_REQUEST, array( 7 ) ),
				array( StockAlertFlusher::EVENT_CANCEL, array( 7 ) ),
				array( StockAlertFlusher::EVENT_GUEST_REQUEST, array( PrivacyRequests::anonymous_id( 'shopper@example.test' ) ) ),
			),
			$ingest->stock_calls
		);
	}

	public function test_erase_drops_a_guests_waiting_back_in_stock_request_by_the_address_hash(): void {
		// No account: the guest's row is found by the keyed hash it is named by.
		$ingest = $this->fake_ingest_queue( 0, 0, 1 );
		$alerts = $this->fake_stock_alerts( array(), 0 );

		$result = $this->handler( $this->fake_store( array() ), null, array(), $ingest, $alerts )->erase( 'Guest@Example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame( array(), $alerts->delete_calls, 'No user, no own copy to delete.' );
		self::assertSame(
			array( array( StockAlertFlusher::EVENT_GUEST_REQUEST, array( PrivacyRequests::anonymous_id( 'guest@example.test' ) ) ) ),
			$ingest->stock_calls
		);
	}

	public function test_export_lists_a_guests_back_in_stock_requests_without_the_row_id(): void {
		// CON-515: a guest's request on a store without the engine is kept
		// with the address; the address is the request's key.
		$guests = $this->fake_guests(
			array(
				array(
					'id'           => '4',
					'product_id'   => '42',
					'requested_at' => '2026-12-17 10:00:00',
					'state'        => 'open',
					'closed_at'    => null,
				),
			)
		);

		$export = $this->handler( $this->fake_store( array() ), null, array(), null, null, $guests )->export( 'guest@example.test' );
		$item   = $this->find_group_item( $export, 'Back-in-stock request' );

		self::assertNotNull( $item );
		self::assertSame( array( 'guest@example.test' ), $guests->read_calls );
		self::assertSame( '42', $this->field( $item, 'product_id' ) );
		self::assertSame( 'open', $this->field( $item, 'state' ) );
		self::assertNotContains( 'id', array_column( $item['data'], 'name' ) );
		self::assertNotContains( 'closed_at', array_column( $item['data'], 'name' ) );
	}

	public function test_an_export_whose_guest_requests_cannot_be_read_is_an_error(): void {
		// CON-529's rule: never an export that silently leaves them out.
		$export = $this->handler( $this->fake_store( array() ), null, array(), null, null, $this->fake_guests( false ) )->export( 'guest@example.test' );

		self::assertInstanceOf( \WP_Error::class, $export );
		self::assertSame( GdprHandler::GUEST_STOCK_ALERTS_UNREADABLE, $export->get_error_code() );
	}

	public function test_erase_deletes_a_guests_back_in_stock_requests(): void {
		$guests = $this->fake_guests( array(), 2 );

		$result = $this->handler( $this->fake_store( array() ), null, array(), null, null, $guests )->erase( 'guest@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertFalse( $result['items_retained'] );
		self::assertSame( array( 'guest@example.test' ), $guests->delete_calls );
	}

	public function test_an_erasure_whose_guest_requests_cannot_be_deleted_reports_them_retained(): void {
		$result = $this->handler( $this->fake_store( array() ), null, array(), null, null, $this->fake_guests( array(), false ) )->erase( 'guest@example.test' );

		self::assertTrue( $result['items_retained'] );
		self::assertContains( 'The store\'s back-in-stock requests could not be erased. Run the erasure again later.', $result['messages'] );
	}

	/**
	 * A guest's requests (CON-515): what the read and the delete answer.
	 *
	 * @param array<int, array<string, string|null>>|false $rows
	 * @param int|false                                     $deleted
	 */
	private function fake_guests( $rows, $deleted = 0 ): StockAlertGuests {
		return new class( $rows, $deleted ) extends StockAlertGuests {
			/** @var array<int, array<string, string|null>>|false */
			private $rows;

			/** @var int|false */
			private $deleted;

			/** @var array<int, string> */
			public array $read_calls = array();

			/** @var array<int, string> */
			public array $delete_calls = array();

			/**
			 * @param array<int, array<string, string|null>>|false $rows
			 * @param int|false                                     $deleted
			 */
			public function __construct( $rows, $deleted ) {
				$this->rows    = $rows;
				$this->deleted = $deleted;
			}

			public function all_for_address( string $email ) {
				$this->read_calls[] = $email;
				return $this->rows;
			}

			public function delete_for_address( string $email ) {
				$this->delete_calls[] = $email;
				return $this->deleted;
			}
		};
	}

	public function test_export_lists_the_users_membership_price_group(): void {
		// CON-382: the marker says which membership plans the customer holds.
		$this->user_with_address( 7, 'shopper@example.test' );
		Functions\when( 'get_user_meta' )->alias(
			static fn ( int $id, string $key ): string => ( 7 === $id && CustomerPayloadBuilder::META_PRICE_GROUP === $key ) ? 'wcm-11.12' : ''
		);

		$export = $this->handler( $this->fake_store( array() ) )->export( 'shopper@example.test' );
		$item   = $this->find_group_item( $export, 'Recommendation price group' );

		self::assertNotNull( $item );
		self::assertSame( 'wcm-11.12', $this->field( $item, CustomerPayloadBuilder::META_PRICE_GROUP ) );
	}

	public function test_erase_deletes_the_users_membership_price_group(): void {
		$this->user_with_address( 7, 'shopper@example.test' );
		Functions\when( 'as_get_scheduled_actions' )->justReturn( array() ); // No login job waits.
		Functions\when( 'get_user_meta' )->alias(
			static fn ( int $id, string $key ): string => ( 7 === $id && CustomerPayloadBuilder::META_PRICE_GROUP === $key ) ? 'wcm-11.12' : ''
		);
		$deleted = array();
		Functions\when( 'delete_user_meta' )->alias(
			static function ( int $id, string $key ) use ( &$deleted ): bool {
				$deleted[] = array( $id, $key );
				return true;
			}
		);

		$result = $this->handler( $this->fake_store( array() ) )->erase( 'shopper@example.test' );

		self::assertTrue( $result['items_removed'] );
		self::assertSame( array( array( 7, CustomerPayloadBuilder::META_PRICE_GROUP ) ), $deleted );
	}

	private function user_with_address( int $id, string $email ): void {
		Functions\when( 'get_user_by' )->alias(
			static function ( string $field, string $value ) use ( $id, $email ) {
				if ( strtolower( $value ) !== $email ) {
					return false;
				}
				$user             = new \WP_User();
				$user->ID         = $id;
				$user->user_email = $email;
				return $user;
			}
		);
	}

	public function test_export_states_the_newsletter_consent_kept_on_each_marked_order(): void {
		// PRO-3426: the block checkout keeps the tick as order meta (PRO-3406).
		$marked  = $this->fake_order( 101, '1001', array( HookHandler::ORDER_META_NEWSLETTER_OPTIN => '1' ) );
		$plain   = $this->fake_order( 102, '1002', array() );
		$handler = $this->handler( $this->fake_store( array() ), null, array( $marked, $plain ) );

		$export = $handler->export( 'shopper@example.test' );
		$items  = array_values(
			array_filter(
				$export['data'],
				static fn ( array $item ): bool => $item['group_label'] === 'Newsletter consent (order meta)'
			)
		);

		self::assertCount( 1, $items, 'One item per marked order; the unmarked order has none.' );
		self::assertSame( 'smaily-connect-rec-engine', $items[0]['group_id'], 'The plugin\'s existing export group.' );
		self::assertSame( 'smaily-connect-rec-engine-newsletter-optin-order-101', $items[0]['item_id'] );
		self::assertSame( '1001', $this->field( $items[0], 'Order' ) );
		self::assertSame( 'Yes', $this->field( $items[0], 'Newsletter consent given at checkout' ) );
		self::assertSame( array( 'shopper@example.test' ), $handler->order_lookups );
	}

	public function test_erase_removes_the_newsletter_consent_marker_and_leaves_unmarked_orders_alone(): void {
		$marked  = $this->fake_order( 201, '2001', array( HookHandler::ORDER_META_NEWSLETTER_OPTIN => '1' ) );
		$plain   = $this->fake_order( 202, '2002', array() );
		$handler = $this->handler( $this->fake_store( array() ), null, array( $marked, $plain ) );

		$result = $handler->erase( 'shopper@example.test' );

		self::assertTrue( $result['items_removed'], 'The eraser reports the marker as removed.' );
		self::assertSame( '', $marked->get_meta( HookHandler::ORDER_META_NEWSLETTER_OPTIN ) );
		self::assertSame( array( HookHandler::ORDER_META_NEWSLETTER_OPTIN ), $marked->deleted );
		self::assertSame( 1, $marked->saves );
		self::assertSame( array(), $plain->deleted, 'An order without the marker is untouched.' );
		self::assertSame( 0, $plain->saves );
		self::assertSame( array( 'shopper@example.test' ), $handler->order_lookups );
	}

	public function test_the_eraser_takes_ten_orders_a_page_and_does_the_rest_once_on_page_one(): void {
		// PRO-3997: one page of orders per call; the work that is not about
		// one order runs on page 1 only, and the waiting updates of EVERY
		// order are dropped there, before any later page.
		$orders = array();
		for ( $id = 1; $id <= 12; $id++ ) {
			$orders[] = $this->fake_order( $id, (string) $id, array( '_smaily_rec_id' => 'rec-' . $id ) );
		}
		$store   = $this->fake_store( array() );
		$queue   = $this->fake_queue();
		$ingest  = $this->fake_ingest_queue( 0 );
		$handler = $this->handler( $store, $queue, $orders, $ingest );

		$first = $handler->erase( 'shopper@example.com', 1 );

		self::assertFalse( $first['done'], 'Two orders are left for page 2.' );
		self::assertTrue( $first['items_removed'] );
		self::assertSame( range( 1, 10 ), $handler->loaded, 'Page 1 loads the first ten orders only.' );
		self::assertSame( array( array( 'order.upsert', range( 1, 12 ) ) ), $ingest->unsent_calls, 'Every order\'s waiting update is dropped on page 1.' );
		self::assertContains( 'This request does not remove the contact from your Smaily account. Remove it in Smaily too if needed.', $first['messages'] );

		$second = $handler->erase( 'shopper@example.com', 2 );

		self::assertTrue( $second['done'] );
		self::assertTrue( $second['items_removed'] );
		self::assertSame( array(), $second['messages'], 'The messages come once, with page 1.' );
		self::assertSame( range( 1, 12 ), $handler->loaded, 'Page 2 loads the last two orders.' );
		foreach ( $orders as $order ) {
			self::assertSame( '', $order->get_meta( '_smaily_rec_id' ), 'Order ' . $order->get_id() . ' lost its marker.' );
		}
		self::assertCount( 1, $ingest->unsent_calls, 'Page 2 drops nothing again.' );
		self::assertCount( 1, $ingest->erase_calls, 'The queue copies are deleted once.' );
		self::assertCount( 1, $queue->erase_calls, 'The Smaily queue is erased once.' );
		self::assertCount( 1, $store->delete_calls, 'The cart sessions are deleted once.' );
	}

	public function test_the_exporter_takes_ten_orders_a_page_and_exports_the_rest_once_on_page_one(): void {
		$orders = array();
		for ( $id = 1; $id <= 12; $id++ ) {
			$orders[] = $this->fake_order( $id, (string) $id, array( '_smaily_rec_id' => 'rec-' . $id ) );
		}
		$store   = $this->fake_store( array() );
		$queue   = $this->fake_queue();
		$handler = $this->handler( $store, $queue, $orders );

		$first  = $handler->export( 'shopper@example.com', 1 );
		$second = $handler->export( 'shopper@example.com', 2 );

		self::assertFalse( $first['done'] );
		self::assertTrue( $second['done'] );
		self::assertCount( 10, $first['data'] );
		self::assertSame(
			array( 'smaily-connect-rec-engine-order-11', 'smaily-connect-rec-engine-order-12' ),
			array_column( $second['data'], 'item_id' ),
			'Page 2 holds the last two orders and nothing else.'
		);
		self::assertCount( 1, $store->lookup_calls, 'The cart sessions are read once.' );
		self::assertCount( 1, $queue->lookup_calls, 'The Smaily queue is read once.' );
	}

	public function test_an_address_with_no_orders_takes_one_page(): void {
		$handler = $this->handler( $this->fake_store( array() ) );

		self::assertTrue( $handler->erase( 'nobody@example.com' )['done'] );
		self::assertTrue( $handler->export( 'nobody@example.com' )['done'] );
	}

	public function test_hpos_order_lookup_reads_wc_orders_in_every_status_and_any_letter_case(): void {
		// PRO-3908: no status filter, LOWER() on both sides. PRO-3986: then
		// compared as bytes, so an accent is a different address. The
		// integration site runs legacy storage, so this is the HPOS path's
		// only pin.
		self::assertSame(
			'SELECT id FROM wp_wc_orders WHERE CAST( LOWER( billing_email ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY ) ORDER BY id ASC',
			GdprHandler::order_ids_sql( true, 'wp_' )
		);
	}

	public function test_legacy_order_lookup_reads_the_billing_email_meta_in_every_status_and_any_letter_case(): void {
		self::assertSame(
			"SELECT p.ID FROM wp_posts p INNER JOIN wp_postmeta m ON m.post_id = p.ID WHERE m.meta_key = '_billing_email' AND CAST( LOWER( m.meta_value ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY ) ORDER BY p.ID ASC",
			GdprHandler::order_ids_sql( false, 'wp_' )
		);
	}

	public function test_hpos_order_lookup_also_reads_the_customer_accounts_orders(): void {
		// CON-302: an order keeps the address it was placed with, so the
		// account's orders are found by its user id as well.
		self::assertSame(
			'SELECT id FROM wp_wc_orders WHERE ( CAST( LOWER( billing_email ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY ) OR customer_id = %d ) ORDER BY id ASC',
			GdprHandler::order_ids_sql( true, 'wp_', true )
		);
	}

	public function test_legacy_order_lookup_also_reads_the_customer_accounts_orders(): void {
		self::assertSame(
			"SELECT DISTINCT p.ID FROM wp_posts p INNER JOIN wp_postmeta m ON m.post_id = p.ID WHERE ( m.meta_key = '_billing_email' AND CAST( LOWER( m.meta_value ) AS BINARY ) = CAST( LOWER( %s ) AS BINARY ) ) OR ( m.meta_key = '_customer_user' AND m.meta_value = %s ) ORDER BY p.ID ASC",
			GdprHandler::order_ids_sql( false, 'wp_', true )
		);
	}

	// --- helpers -------------------------------------------------------

	/**
	 * An order double carrying the given meta; records deletes and saves.
	 *
	 * @param array<string, string> $meta
	 */
	private function fake_order( int $id, string $number, array $meta ): \WC_Order {
		return new class( $id, $number, $meta ) extends \WC_Order {
			private int $id;
			private string $number;

			/** @var array<string, string> */
			private array $meta;

			/** @var array<int, string> */
			public array $deleted = array();

			public int $saves = 0;

			/**
			 * @param array<string, string> $meta
			 */
			public function __construct( int $id, string $number, array $meta ) {
				$this->id     = $id;
				$this->number = $number;
				$this->meta   = $meta;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_order_number(): string {
				return $this->number;
			}

			public function get_meta( $key = '', $single = true, $context = 'view' ) {
				return $this->meta[ $key ] ?? '';
			}

			public function delete_meta_data( $key ): void {
				$this->deleted[] = $key;
				unset( $this->meta[ $key ] );
			}

			public function save() {
				++$this->saves;
				return $this->id;
			}
		};
	}


	/**
	 * @param \WC_Order[] $orders What the order lookup returns — the unit suite
	 *                            cannot define `wc_get_orders` (it would leak).
	 */
	private function handler( CartSessionStore $store, ?EventQueue $queue = null, array $orders = array(), ?IngestQueue $ingest = null, ?StockAlertRequests $alerts = null, ?StockAlertGuests $guests = null ): GdprHandler {
		$settings = $this->createMock( RecEngineSettings::class );
		$settings->method( 'is_connected' )->willReturn( false );
		$settings->method( 'sending_allowed' )->willReturn( false );

		return new class(
			$settings,
			static function (): Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			$store,
			$queue ?? $this->fake_queue(),
			$ingest ?? $this->fake_ingest_queue( 0 ),
			$orders,
			$alerts ?? $this->fake_stock_alerts( array() ),
			$guests
		) extends GdprHandler {
			/** @var array<int, \WC_Order> */
			private array $orders = array();

			/** @var array<int, string> */
			public array $order_lookups = array();

			/** @var array<int, int> */
			public array $loaded = array();

			/**
			 * @param \WC_Order[] $orders
			 */
			public function __construct( RecEngineSettings $settings, callable $client_factory, CartSessionStore $cart_store, EventQueue $event_queue, IngestQueue $ingest_queue, array $orders, StockAlertRequests $alerts, ?StockAlertGuests $guests ) {
				parent::__construct( $settings, $client_factory, $cart_store, $event_queue, $ingest_queue, null, $alerts, $guests );
				foreach ( $orders as $order ) {
					$this->orders[ (int) $order->get_id() ] = $order;
				}
			}

			protected function order_ids_for( string $email ): array {
				$this->order_lookups[] = $email;
				return array_keys( $this->orders );
			}

			protected function load_order( int $id ): ?\WC_Order {
				$this->loaded[] = $id;
				return $this->orders[ $id ] ?? null;
			}
		};
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function fake_queue( array $rows = array(), int $removed = 0, int $redacted = 0 ): EventQueue {
		return new class( $rows, $removed, $redacted ) extends EventQueue {
			/** @var array<int, array<string, mixed>> */
			private array $rows;
			private int $removed;
			private int $redacted;

			/** @var array<int, string> */
			public array $lookup_calls = array();

			/** @var array<int, string> */
			public array $erase_calls = array();

			/**
			 * @param array<int, array<string, mixed>> $rows
			 */
			public function __construct( array $rows, int $removed, int $redacted ) {
				$this->rows     = $rows;
				$this->removed  = $removed;
				$this->redacted = $redacted;
			}

			public function rows_for_privacy_request( string $email ): array {
				$this->lookup_calls[] = $email;
				return $this->rows;
			}

			public function erase_for_privacy_request( string $email ): array {
				$this->erase_calls[] = $email;
				return array(
					'removed'  => $this->removed,
					'redacted' => $this->redacted,
				);
			}
		};
	}

	/**
	 * The back-in-stock rows (CON-360) are recorded apart, in stock_calls,
	 * and answer $stock_unsent.
	 */
	private function fake_ingest_queue( int $deleted, int $unsent = 0, int $stock_unsent = 0 ): IngestQueue {
		return new class( $deleted, $unsent, $stock_unsent ) extends IngestQueue {
			private int $deleted;
			private int $unsent;
			private int $stock_unsent;

			/** @var array<int, string> */
			public array $erase_calls = array();

			/** @var array<int, array{0: string, 1: array<int, int|string>}> */
			public array $unsent_calls = array();

			/** @var array<int, array{0: string, 1: array<int, int|string>}> */
			public array $stock_calls = array();

			public function __construct( int $deleted, int $unsent, int $stock_unsent ) {
				$this->deleted      = $deleted;
				$this->unsent       = $unsent;
				$this->stock_unsent = $stock_unsent;
			}

			public function delete_for_privacy_request( string $email ): int {
				$this->erase_calls[] = $email;
				return $this->deleted;
			}

			public function delete_unsent( string $event_type, array $entity_ids ): int {
				if ( in_array( $event_type, StockAlertFlusher::EVENT_TYPES, true ) ) {
					$this->stock_calls[] = array( $event_type, $entity_ids );
					return $this->stock_unsent;
				}
				$this->unsent_calls[] = array( $event_type, $entity_ids );
				return $this->unsent;
			}
		};
	}

	/**
	 * @param array<int, array<string, string>> $rows The user's rows.
	 */
	private function fake_stock_alerts( array $rows, int $deleted = 0 ): StockAlertRequests {
		return new class( $rows, $deleted ) extends StockAlertRequests {
			/** @var array<int, array<string, string>> */
			private array $rows;
			private int $deleted;

			/** @var array<int, int> */
			public array $read_calls = array();

			/** @var array<int, int> */
			public array $delete_calls = array();

			/**
			 * @param array<int, array<string, string>> $rows
			 */
			public function __construct( array $rows, int $deleted ) {
				$this->rows    = $rows;
				$this->deleted = $deleted;
			}

			public function all_for_user( int $user_id ): array {
				$this->read_calls[] = $user_id;
				return $this->rows;
			}

			public function delete_for_user( int $user_id ): int {
				$this->delete_calls[] = $user_id;
				return $this->deleted;
			}
		};
	}

	/**
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function fake_store( array $rows ): CartSessionStore {
		return new class( $rows ) extends CartSessionStore {
			/** @var array<int, array<string, mixed>> */
			private array $rows;

			public int $delete_return = 0;

			/** @var array<int, array{email: string, user_id: int}> */
			public array $lookup_calls = array();

			/** @var array<int, array{email: string, user_id: int}> */
			public array $delete_calls = array();

			/**
			 * @param array<int, array<string, mixed>> $rows
			 */
			public function __construct( array $rows ) {
				$this->rows = $rows;
			}

			public function rows_for_privacy_request( string $email, int $user_id = 0 ): array {
				$this->lookup_calls[] = array(
					'email'   => $email,
					'user_id' => $user_id,
				);
				return $this->rows;
			}

			public function delete_rows_for_privacy_request( string $email, int $user_id = 0 ): int {
				$this->delete_calls[] = array(
					'email'   => $email,
					'user_id' => $user_id,
				);
				return $this->delete_return;
			}
		};
	}

	/**
	 * @param array{data: array<int, array<string, mixed>>, done: bool} $export
	 *
	 * @return array<string, mixed>|null
	 */
	private function find_group_item( array $export, string $group_label ): ?array {
		foreach ( $export['data'] as $item ) {
			if ( $item['group_label'] === $group_label ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * @param array<string, mixed> $item
	 */
	private function field( array $item, string $name ): ?string {
		foreach ( $item['data'] as $pair ) {
			if ( $pair['name'] === $name ) {
				return $pair['value'];
			}
		}
		return null;
	}
}

// Shared shim pattern (see CartHookHandlerTest) — declared conditionally,
// another test file loaded earlier in the same process may already have it.
if ( ! class_exists( \WP_User::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval( <<<'PHP'
class WP_User {
	public int $ID = 0;
	public string $user_email = '';
	public string $first_name = '';
	public string $last_name = '';
}
PHP
	);
}

if ( ! class_exists( \WC_Order::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval( <<<'PHP'
class WC_Order {
	public function get_id(): int { return 0; }
	public function get_order_number() { return ''; }
	public function get_meta( $key = '', $single = true, $context = 'view' ) { return ''; }
	public function delete_meta_data( $key ): void {}
	public function save() { return 0; }
}
PHP
	);
}
