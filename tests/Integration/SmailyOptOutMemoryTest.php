<?php
/**
 * Integration: a contact who unsubscribed or was deleted in Smaily is never
 * created or subscribed again by the store until they opt in in the store
 * (CON-520).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\BackfillJob;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\ContactAudience;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutStore;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\PipelineFixture;
use Smaily\Connect\Tests\Integration\Support\SmailyActionLog;

/**
 * The REAL sync-back action, the REAL hooks (account, checkout, the
 * storefront opt-in writer), the REAL queue and Flusher on its Action
 * Scheduler hook, the REAL contact import and the REAL personal-data
 * eraser and exporter. Only the Smaily transport is faked, at the
 * pre_http_request seam: an action-log read answers the rows a test gives,
 * every contact POST is recorded.
 */
final class SmailyOptOutMemoryTest extends TestCase {

	/** @var array<int, int> */
	private array $created_users = array();

	/** @var array<int, int> */
	private array $created_orders = array();

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		HookHandler::reset_seen();

		update_option( 'smly_plus_setup_completed', true );
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '1' );
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::MODE_LEGITIMATE_INTEREST );
		update_option( Router::OPTION_MODE, Router::MODE_SINGLE );
		PipelineFixture::seed_credentials();
		$this->forget_memos();
	}

	protected function tearDown(): void {
		foreach ( $this->created_orders as $order_id ) {
			// HPOS: wp_delete_post() is a silent no-op on an order.
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->delete( true );
			}
		}
		$this->created_orders = array();

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->created_users as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->created_users = array();

		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::DEFAULT_MODE );
		HookHandler::reset_seen();
		$this->forget_memos();
		EnvScrub::reset();
		parent::tearDown();
	}

	/**
	 * Criteria 1 and 2: in "All customers" an unsubscribe and a delete in
	 * Smaily reach the store within its 15-minute read; neither the weekly
	 * refresh nor an account change sends that customer again.
	 */
	public function test_a_customer_deleted_in_smaily_is_not_synced_again(): void {
		$user  = $this->make_customer();
		$email = PipelineFixture::email_of( $user );
		$this->flush();

		$this->read_smaily( array( $this->action( 3, $email, 'delete' ) ) );

		self::assertGreaterThan( 0, OptOutMemory::remembered_at( $email ), 'The delete is remembered.' );
		self::assertSame( 0, (int) get_user_meta( $user, ContactAudience::OPTIN_META, true ), 'The account shows the contact unsubscribed.' );

		// An account change.
		HookHandler::reset_seen();
		wp_update_user(
			array(
				'ID'         => $user,
				'first_name' => 'Renamed',
			)
		);
		self::assertSame( array(), $this->contacts_sent( $this->flush(), $email ), 'The account change creates nothing.' );
		self::assertSame( OptOutMemory::REASON, $this->last_skip_reason( (string) $user ) );

		// The weekly refresh.
		self::assertNotContains( strtolower( $email ), $this->run_contact_refresh(), 'The refresh creates nothing.' );
	}

	public function test_every_mode_remembers_an_unsubscribe_in_smaily(): void {
		foreach ( array( ContactSyncMode::MODE_LEGITIMATE_INTEREST, ContactSyncMode::MODE_CONSENT, ContactSyncMode::MODE_CHECKOUT_OPTIN ) as $seq => $mode ) {
			update_option( ContactSyncMode::OPTION_MODE, $mode );
			$email = 'unsub-' . $mode . '@example.test';

			$this->read_smaily( array( $this->action( 10 + $seq, $email, $seq === 2 ? 'complaint' : 'optout' ) ) );

			self::assertGreaterThan( 0, OptOutMemory::remembered_at( $email ), $mode );
		}
	}

	/**
	 * Criterion 3: a guest address deleted in Smaily is not created again by
	 * the guest's next order, though the store syncs every guest.
	 */
	public function test_a_guest_deleted_in_smaily_is_not_created_by_an_order(): void {
		update_option( ContactSyncMode::OPTION_INCLUDE_GUESTS, '1' );
		$this->forget_memos();
		$email = 'guest-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';

		$this->read_smaily( array( $this->action( 4, $email, 'delete' ) ) );
		self::assertGreaterThan( 0, OptOutMemory::remembered_at( $email ) );
		self::assertSame( array( md5( wp_hash( $email ) ) ), $this->opt_out_rows( 'address_hash' ), 'The address is never stored in clear (CON-523: one row, its keyed hash).' );

		$order = $this->checkout( $email, false );

		self::assertSame( array(), $this->contacts_sent( $this->flush(), $email ) );
		self::assertSame( OptOutMemory::REASON, $this->last_skip_reason( 'order:' . $order ) );
	}

	/**
	 * Criterion 4: the guest ticks the box at the checkout — subscribed
	 * again, and the store forgets the delete.
	 */
	public function test_a_guest_checkout_tick_subscribes_again_and_forgets(): void {
		$email = 'guest-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';
		$this->read_smaily( array( $this->action( 5, $email, 'delete' ) ) );

		$this->checkout( $email, true );

		$sent = $this->contacts_sent( $this->flush(), $email );
		self::assertCount( 1, $sent );
		self::assertSame( 0, (int) $sent[0]['is_unsubscribed'] );
		self::assertSame( 0, OptOutMemory::remembered_at( $email ) );
	}

	/**
	 * Criterion 4: the customer ticks the box in My Account — the
	 * storefront writer — subscribed again, and the store forgets.
	 */
	public function test_a_my_account_tick_subscribes_again_and_forgets(): void {
		$user  = $this->make_customer();
		$email = PipelineFixture::email_of( $user );
		$this->flush();
		$this->read_smaily( array( $this->action( 6, $email, 'optout' ) ) );

		HookHandler::run_as_storefront_optin(
			HookHandler::SOURCE_MY_ACCOUNT,
			static function () use ( $user ): void {
				update_user_meta( $user, ContactAudience::OPTIN_META, 1 );
			}
		);

		self::assertSame( 0, OptOutMemory::remembered_at( $email ) );
		self::assertSame( array( 0 ), array_column( $this->contacts_sent( $this->flush(), $email ), 'is_unsubscribed' ) );
	}

	/** Criterion 4: a newsletter form signup subscribes again and forgets. */
	public function test_a_newsletter_form_signup_forgets(): void {
		$email = 'form-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';
		$this->read_smaily( array( $this->action( 7, $email, 'delete' ) ) );

		// What the signup route calls (EndpointRegistry).
		( new HookHandler( Bootstrap::instance()->event_queue() ) )->enqueue_form_signup( $email, '', '', array() );

		self::assertSame( 0, OptOutMemory::remembered_at( $email ) );
		self::assertSame( array( 0 ), array_column( $this->contacts_sent( $this->flush(), $email ), 'is_unsubscribed' ) );
	}

	/**
	 * Criterion 5: in "Subscribers only" a staff edit (or an import) sets
	 * the newsletter field — the store still remembers, and the subscribe
	 * it queues is held back.
	 */
	public function test_a_staff_edit_does_not_forget(): void {
		update_option( ContactSyncMode::OPTION_MODE, ContactSyncMode::MODE_CONSENT );
		$this->forget_memos();
		$user  = $this->make_customer();
		$email = PipelineFixture::email_of( $user );
		$this->read_smaily( array( $this->action( 8, $email, 'optout' ) ) );

		HookHandler::reset_seen();
		update_user_meta( $user, ContactAudience::OPTIN_META, 1 );

		self::assertGreaterThan( 0, OptOutMemory::remembered_at( $email ) );
		self::assertSame( array(), $this->contacts_sent( $this->flush(), $email ), 'Not subscribed again.' );
		self::assertSame( OptOutMemory::REASON, $this->last_skip_reason( $user . ':consent' ) );
	}

	/**
	 * An `optin` in Smaily is the person's own new consent (Erkki,
	 * 2026-12-11): the store forgets, and syncs the address again.
	 */
	public function test_an_optin_in_smaily_forgets(): void {
		update_option( ContactSyncMode::OPTION_INCLUDE_GUESTS, '1' );
		$this->forget_memos();
		$email = 'back-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';
		$this->read_smaily( array( $this->action( 11, $email, 'delete' ) ) );
		self::assertTrue( OptOutMemory::remembers( $email ) );

		$this->read_smaily( array( $this->action( 12, $email, 'optin' ) ) );

		self::assertFalse( OptOutMemory::remembers( $email ) );
		$this->checkout( $email, false );
		self::assertCount( 1, $this->contacts_sent( $this->flush(), $email ), 'Synced again.' );
	}

	/**
	 * Criterion 6: the exporter lists the record; the eraser removes it and
	 * keeps only the keyed hash on the suppression list, so the address is
	 * still not created again — until the person's own new consent.
	 */
	public function test_a_personal_data_erasure_keeps_the_address_on_the_suppression_list(): void {
		update_option( ContactSyncMode::OPTION_INCLUDE_GUESTS, '1' );
		$this->forget_memos();
		$email = 'erase-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';
		$this->read_smaily( array( $this->action( 9, $email, 'delete' ) ) );

		$export = $this->privacy( 'exporters', $email );
		self::assertContains( 'smaily-connect-rec-engine-smaily-opt-out', array_column( $export['data'], 'item_id' ) );

		$erased = $this->privacy( 'erasers', $email );
		self::assertTrue( $erased['items_removed'] );
		self::assertSame( 0, OptOutMemory::remembered_at( $email ), 'No date is kept.' );
		self::assertSame( array( null ), $this->opt_out_rows( 'opted_out_at' ), 'No date in the table (CON-523).' );
		self::assertTrue( OptOutMemory::suppressed( $email ) );
		self::assertSame( array( '1' ), $this->opt_out_rows( 'suppressed' ), 'Only the keyed hash, on the suppression list.' );

		$export = $this->privacy( 'exporters', $email );
		$items  = array_column( $export['data'], 'item_id' );
		self::assertContains( 'smaily-connect-rec-engine-smaily-suppressed', $items, 'The export says the address is on the suppression list.' );
		self::assertNotContains( 'smaily-connect-rec-engine-smaily-opt-out', $items );

		$order = $this->checkout( $email, false );
		self::assertSame( array(), $this->contacts_sent( $this->flush(), $email ), 'Still not created.' );
		self::assertSame( OptOutMemory::REASON, $this->last_skip_reason( 'order:' . $order ) );

		$this->checkout( $email, true );
		self::assertFalse( OptOutMemory::remembers( $email ), 'The tick clears the suppression list.' );
		self::assertSame( array( 0 ), array_column( $this->contacts_sent( $this->flush(), $email ), 'is_unsubscribed' ) );
	}

	/**
	 * Pre-3.31.0 audit L3: a deleted customer's opt-out stays with its
	 * address, so a guest checkout with that address creates nothing; the
	 * person's own tick still clears it.
	 */
	public function test_a_deleted_customer_stays_held_back_under_the_address(): void {
		update_option( ContactSyncMode::OPTION_INCLUDE_GUESTS, '1' );
		$this->forget_memos();
		$user  = $this->make_customer();
		$email = PipelineFixture::email_of( $user );
		$this->flush();
		$this->read_smaily( array( $this->action( 21, $email, 'delete' ) ) );
		$at = OptOutMemory::remembered_at( $email );
		self::assertGreaterThan( 0, $at );

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		wp_delete_user( $user );
		$this->created_users = array_values( array_diff( $this->created_users, array( $user ) ) );

		self::assertSame( $at, OptOutMemory::remembered_at( $email ), 'The record outlives the account, with its date.' );
		$order = $this->checkout( $email, false );
		self::assertSame( array(), $this->contacts_sent( $this->flush(), $email ), 'The guest order creates nothing.' );
		self::assertSame( OptOutMemory::REASON, $this->last_skip_reason( 'order:' . $order ) );

		$this->checkout( $email, true );
		self::assertFalse( OptOutMemory::remembers( $email ), 'The tick clears it.' );
	}

	/**
	 * Pre-3.31.0 audit L3: when a customer with an opt-out changes the
	 * account's address, the OLD address stays held back; the record stays
	 * on the account, so the new address is held back too.
	 */
	public function test_an_email_change_keeps_the_old_address_held_back(): void {
		$user  = $this->make_customer();
		$old   = PipelineFixture::email_of( $user );
		$new   = 'moved-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test';
		$this->read_smaily( array( $this->action( 22, $old, 'optout' ) ) );

		HookHandler::reset_seen();
		wp_update_user(
			array(
				'ID'         => $user,
				'user_email' => $new,
			)
		);

		self::assertTrue( OptOutMemory::remembers( $old ), 'The old address is still held back.' );
		self::assertTrue( OptOutMemory::remembers( $new ), 'The account keeps its record.' );

		$export = $this->privacy( 'exporters', $old );
		self::assertContains( 'smaily-connect-rec-engine-smaily-opt-out', array_column( $export['data'], 'item_id' ), 'The export finds it by the old address.' );
	}

	// --- helpers -------------------------------------------------------------

	private function make_customer(): int {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'smly_oom_' . wp_generate_password( 6, false ),
				'user_email' => 'oom-' . strtolower( wp_generate_password( 6, false ) ) . '@example.test',
				'user_pass'  => wp_generate_password( 20 ),
			)
		);
		self::assertIsInt( $user_id );
		$this->created_users[] = $user_id;

		return $user_id;
	}

	/**
	 * A guest's classic checkout, the box ticked or not, fired with the
	 * arguments WooCommerce passes. Returns the order id.
	 */
	private function checkout( string $email, bool $ticked ): int {
		$order = wc_create_order();
		$order->set_billing_email( $email );
		$order->save();
		$this->created_orders[] = $order->get_id();

		$posted = array( 'billing_email' => $email );
		if ( $ticked ) {
			$posted['user_newsletter'] = '1';
		}

		HookHandler::reset_seen();
		$this->without_http(
			static function () use ( $order, $posted ): void {
				do_action( 'woocommerce_checkout_order_processed', $order->get_id(), $posted, $order );
			}
		);

		return $order->get_id();
	}

	/**
	 * @return array<string, mixed>
	 */
	private function action( int $seq_id, string $email, string $action ): array {
		return array(
			'seq_id' => $seq_id,
			'email'  => $email,
			'action' => $action,
		);
	}

	/**
	 * The store's 15-minute read of Smaily (the real action), Smaily's
	 * action log answering $rows.
	 *
	 * @param array<int, array<string, mixed>> $rows
	 */
	private function read_smaily( array $rows ): void {
		$fake = static function ( $pre, $args, $url ) use ( $rows ) {
			if ( strpos( (string) $url, 'history' ) === false ) {
				return self::reply( array( 'code' => 101 ) );
			}
			$query = array();
			wp_parse_str( (string) wp_parse_url( (string) $url, PHP_URL_QUERY ), $query );
			return self::reply( SmailyActionLog::answer( $query, $rows ) );
		};

		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( ContactReconciler::HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}
	}

	/**
	 * Run the real flush hook and return every contact POSTed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function flush(): array {
		$contacts = array();
		$fake     = static function ( $pre, $args ) use ( &$contacts ) {
			$body = $args['body'] ?? null;
			$body = is_string( $body ) ? json_decode( $body, true ) : $body;
			foreach ( is_array( $body ) ? $body : array() as $contact ) {
				if ( is_array( $contact ) ) {
					$contacts[] = $contact;
				}
			}
			return self::reply( array( 'code' => 101 ) );
		};

		add_filter( 'pre_http_request', $fake, 10, 2 );
		try {
			do_action( EventQueue::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		return $contacts;
	}

	/**
	 * The contact import over every user, as the weekly refresh runs it.
	 * Returns the addresses POSTed.
	 *
	 * @return array<int, string>
	 */
	private function run_contact_refresh(): array {
		$posted = array();
		$fake   = static function ( $pre, $args ) use ( &$posted ) {
			foreach ( (array) ( $args['body'] ?? array() ) as $contact ) {
				if ( is_array( $contact ) && isset( $contact['email'] ) ) {
					$posted[] = strtolower( (string) $contact['email'] );
				}
			}
			return self::reply( array( 'code' => 101 ) );
		};

		$job = new BackfillJob( new Client( 'testsub', 'tester', 'pw' ) );
		add_filter( 'pre_http_request', $fake, 10, 2 );
		try {
			$job->start();
			$batches = 0;
			do {
				$result = $job->process_batch( 50 );
			} while ( ! $result['completed'] && ++$batches < 100 );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
			as_unschedule_all_actions( \Smaily\Connect\Smaily\BackfillJobInterface::TICK_HOOK );
		}

		return $posted;
	}

	/**
	 * @param array<int, array<string, mixed>> $contacts
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function contacts_sent( array $contacts, string $email ): array {
		return array_values( array_filter( $contacts, static fn ( array $contact ): bool => strtolower( (string) ( $contact['email'] ?? '' ) ) === strtolower( $email ) ) );
	}

	/** The skip reason the Event Log keeps on the entity's last contact sync. */
	private function last_skip_reason( string $entity_id ): string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$response = (string) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT last_response FROM {$wpdb->prefix}smly_plus_event_queue WHERE event_type = %s AND entity_id = %s ORDER BY id DESC LIMIT 1",
				HookHandler::EVENT_CONTACT_SYNC,
				$entity_id
			)
		);

		return EventQueue::skip_reason( $response );
	}

	/**
	 * Run the plugin's exporter or eraser as WordPress does.
	 *
	 * @return array<string, mixed>
	 */
	private function privacy( string $kind, string $email ): array {
		$settings = new RecEngineSettings();
		$handler  = new GdprHandler(
			$settings,
			static function (): \Smaily\Connect\Smaily\RecEngine\Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			Bootstrap::instance()->event_queue(),
			new IngestQueue()
		);
		$handler->register();

		$callbacks = apply_filters( 'wp_privacy_personal_data_' . $kind, array() );
		self::assertArrayHasKey( 'smaily-connect-rec-engine', $callbacks );

		return call_user_func( $callbacks['smaily-connect-rec-engine']['callback'], $email, 1 );
	}

	private function without_http( callable $run ): void {
		$fake = static fn () => self::reply( array( 'code' => 101 ) );
		add_filter( 'pre_http_request', $fake, 10, 0 );
		try {
			$run();
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}
	}

	/**
	 * @param array<int|string, mixed> $body
	 *
	 * @return array<string, mixed>
	 */
	private static function reply( array $body ): array {
		return array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( $body ),
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => '',
		);
	}

	/**
	 * One column of every row of the opt-out table (CON-523).
	 *
	 * @return array<int, string|null>
	 */
	private function opt_out_rows( string $column ): array {
		global $wpdb;
		$table = $wpdb->prefix . OptOutStore::TABLE_SUFFIX;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- test read of the plugin's own table.
		return $wpdb->get_col( "SELECT {$column} FROM {$table}" );
	}

	/**
	 * The registered HookHandler memoises the mode (PRO-4093), Bootstrap
	 * its Smaily clients.
	 */
	private function forget_memos(): void {
		global $wp_filter;

		foreach ( $wp_filter['woocommerce_created_customer']->callbacks ?? array() as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'] ?? null;
				if ( is_array( $function ) && $function[0] instanceof HookHandler ) {
					foreach ( array( 'mode', 'audience' ) as $memo ) {
						$prop = new \ReflectionProperty( HookHandler::class, $memo );
						$prop->setAccessible( true );
						$prop->setValue( $function[0], null );
					}
				}
			}
		}

		$prop = new \ReflectionProperty( Bootstrap::instance(), 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( Bootstrap::instance(), array() );
	}
}
