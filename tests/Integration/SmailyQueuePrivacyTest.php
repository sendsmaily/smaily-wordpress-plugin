<?php
/**
 * Integration: the WP personal-data eraser/exporter over the Smaily event
 * queue (PRO-2383), against the real MariaDB table.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Activation;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Client;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EventsEndpointFactory;
use Smaily\Connect\Tests\Integration\Support\QueueRowFixture;
use WP_REST_Request;

/**
 * What this pins (PRO-2383): the queue used to be invisible to an erasure
 * request — a queued message still went out to an address the shopper asked
 * us to forget, and the F3-44 exchange kept the address on every already-sent
 * row until the janitor's retention window pruned it.
 *
 * The split Erkki chose: a row that could still SEND is deleted, a row that
 * already did is redacted in place so the Event Log keeps its history. The
 * rows are found by the PRO-1723 `contact_key` where there is one, and by a
 * payload match where there is not — a row enqueued before migration 011, and
 * a transactional row, whose recipient rides `to` and which therefore never
 * gets a key at all.
 *
 * The engine is deliberately left disconnected here: this is the Smaily-side
 * queue, independent of the rec-engine (RecEngineGdprTest owns that half).
 */
final class SmailyQueuePrivacyTest extends TestCase {

	private const SUBJECT   = 'erase-me@example.test';
	private const BYSTANDER = 'keep-me@example.test';

	private const SUBJECT_NON_ASCII = 'jõe-erase@example.test';

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		// EnvScrub clears the schema-version pointer with the smly_% sweep;
		// re-running activation re-applies migrations idempotently (incl. 011,
		// which adds the contact_key column this looks rows up by).
		Activation::run();
	}

	public function test_erasure_deletes_the_sendable_rows_and_reports_how_many(): void {
		$pending = $this->enqueue_for( self::SUBJECT, 'contact.sync' );
		$failed  = $this->enqueue_for( self::SUBJECT, 'automation.welcome' );
		$this->set_status( $failed, EventQueue::STATUS_FAILED );

		$result = $this->run_eraser( self::SUBJECT );

		self::assertTrue( $result['items_removed'] );
		self::assertNull( $this->row( $pending ), 'A message still queued for the subject is gone.' );
		self::assertNull( $this->row( $failed ), 'So is a failed one — the Event Log Retry could still send it.' );
		// The wording is pinned in GdprHandlerTest; here only that the requester
		// is told about the deletion at all, next to the note about the
		// contact in Smaily (PRO-3995).
		self::assertCount( 2, $result['messages'] );
	}

	public function test_a_sent_row_survives_the_erasure_carrying_nothing_personal(): void {
		// The abandoned-cart reminder is the fullest payload the queue holds:
		// the address, the shopper's name, and the PRO-1680 product matrix.
		$id = $this->enqueue_for(
			self::SUBJECT,
			'automation.abandoned_cart',
			array(
				'fields' => array(
					'is_abandoned_cart' => 'true',
					'first_name'        => 'Given',
					'last_name'         => 'Family',
					'product_name_1'    => 'Mystery Box',
					'product_price_1'   => '12.00',
				),
			)
		);
		$this->set_status( $id, EventQueue::STATUS_SENT );
		$this->set_exchange(
			$id,
			(string) wp_json_encode( array( 'addresses' => array( array( 'email' => self::SUBJECT ) ) ) ),
			(string) wp_json_encode(
				array(
					'http'    => 200,
					'outcome' => 'sent',
					'error'   => 'none for ' . self::SUBJECT,
				)
			)
		);

		$result = $this->run_eraser( self::SUBJECT );

		$row = $this->row( $id );
		self::assertNotNull( $row, 'The row stays — it is the record that the store emailed this person.' );
		self::assertSame( EventQueue::STATUS_SENT, $row['status'] );
		self::assertSame( 'automation.abandoned_cart', $row['event_type'], 'What happened is kept.' );
		self::assertNotSame( '', (string) $row['created_at'], 'And when.' );
		self::assertNull( $row['contact_key'], 'The contact key is cleared.' );

		foreach ( array( 'payload', 'sent_payload', 'last_response' ) as $column ) {
			$stored = (string) $row[ $column ];
			self::assertStringNotContainsString( self::SUBJECT, $stored, $column . ' carries no address.' );
			self::assertStringNotContainsString( 'Given', $stored, $column . ' carries no name.' );
			self::assertStringNotContainsString( 'Mystery Box', $stored, $column . ' carries no cart detail.' );
		}

		// The exchange's own routing scalars stay, so the row still renders as
		// the delivered reminder it was.
		self::assertStringContainsString( '"outcome":"sent"', (string) $row['last_response'] );
		// The wording is pinned in GdprHandlerTest; here only that the
		// anonymisation is reported back as its own outcome, next to the note
		// about the contact in Smaily (PRO-3995).
		self::assertCount( 2, $result['messages'] );
	}

	public function test_a_sent_first_order_email_carries_no_name_after_the_erasure(): void {
		// CON-495: the first-order and welcome emails carry the shopper's name
		// whatever the contact sync's field selection; the eraser clears it.
		$id = $this->enqueue_for(
			self::SUBJECT,
			'automation.first_order',
			array(
				'fields' => array(
					'first_name'   => 'Given',
					'last_name'    => 'Family',
					'order_number' => '58922',
				),
			)
		);
		$this->set_status( $id, EventQueue::STATUS_SENT );

		$this->run_eraser( self::SUBJECT );

		$stored = (string) $this->row( $id )['payload'];
		self::assertStringNotContainsString( 'Given', $stored );
		self::assertStringNotContainsString( 'Family', $stored );
		self::assertStringNotContainsString( '58922', $stored );
	}

	public function test_a_redacted_row_still_lists_in_the_event_log(): void {
		$id = $this->enqueue_for( self::SUBJECT, 'contact.sync' );
		$this->set_status( $id, EventQueue::STATUS_SENT );

		$this->run_eraser( self::SUBJECT );

		$req = new WP_REST_Request( 'GET', '/smaily-connect/v1/events' );
		$req->set_param( 'source', 'smaily' );
		$data = EventsEndpointFactory::create()->list_events( $req )->get_data();

		$ids = array_column( $data['events'], 'id' );
		self::assertContains( $id, $ids, 'The Event Log still shows the anonymised row.' );

		$detail = new WP_REST_Request( 'GET', '/smaily-connect/v1/events/detail' );
		$detail->set_param( 'source', 'smaily' );
		$detail->set_param( 'id', $id );
		$body = EventsEndpointFactory::create()->detail( $detail )->get_data();

		self::assertSame( 'contact.sync', $body['event']['event_type'] );
		self::assertStringNotContainsString( self::SUBJECT, (string) $body['payload'] );
	}

	public function test_rows_without_a_contact_key_are_matched_on_their_payload(): void {
		// Two of them: a row enqueued before migration 011, and a transactional
		// row, whose recipient is `to` — enqueue() only keys on `email`, so a
		// transactional row never carries a contact_key at all.
		$legacy = $this->insert_raw(
			'contact.sync',
			(string) wp_json_encode( array( 'email' => self::SUBJECT ) ),
			EventQueue::STATUS_PENDING
		);
		$order  = $this->insert_raw(
			'transactional.order_confirmation',
			(string) wp_json_encode(
				array(
					'to'          => self::SUBJECT,
					'workflow_id' => 'wf-7',
					'account_key' => 'main',
					'to_status'   => 'completed',
					'context'     => array(
						'first_name'   => 'Given',
						'last_name'    => 'Family',
						'order_number' => '58922',
					),
				)
			),
			EventQueue::STATUS_SENT
		);

		$this->run_eraser( self::SUBJECT );

		self::assertNull( $this->row( $legacy ), 'A pre-011 pending row is found and deleted.' );

		$row = $this->row( $order );
		self::assertNotNull( $row );
		self::assertStringNotContainsString( self::SUBJECT, (string) $row['payload'] );
		self::assertStringNotContainsString( 'Given', (string) $row['payload'] );
		self::assertStringNotContainsString( '58922', (string) $row['payload'] );
		// The routing scalars the "Send again" guard reads are not personal.
		self::assertStringContainsString( '"to_status":"completed"', (string) $row['payload'] );
	}

	public function test_another_contacts_rows_are_untouched(): void {
		$pending = $this->enqueue_for( self::BYSTANDER, 'contact.sync' );
		$sent    = $this->enqueue_for( self::BYSTANDER, 'automation.welcome' );
		$this->set_status( $sent, EventQueue::STATUS_SENT );
		$before  = array( $this->row( $pending ), $this->row( $sent ) );

		$this->run_eraser( self::SUBJECT );

		self::assertEquals( $before, array( $this->row( $pending ), $this->row( $sent ) ) );
	}

	public function test_a_non_ascii_address_without_a_contact_key_is_found_and_deleted(): void {
		// wp_json_encode() stores the address as `jõe-…` (PRO-2448), so
		// the raw address alone never matched this row. Stored in another
		// case than the request, like an address typed differently later.
		$id = $this->insert_raw(
			'contact.sync',
			(string) wp_json_encode( array( 'email' => 'Jõe-Erase@Example.test' ) ),
			EventQueue::STATUS_PENDING
		);

		$this->run_eraser( self::SUBJECT_NON_ASCII );

		self::assertNull( $this->row( $id ), 'The queued message for the non-ASCII address is gone.' );
	}

	public function test_a_non_ascii_address_without_a_contact_key_is_found_and_redacted(): void {
		$id = $this->insert_raw(
			'transactional.order_confirmation',
			(string) wp_json_encode(
				array(
					'to'          => self::SUBJECT_NON_ASCII,
					'workflow_id' => 'wf-7',
					'context'     => array( 'first_name' => 'Given' ),
				)
			),
			EventQueue::STATUS_SENT
		);
		$this->set_exchange(
			$id,
			(string) wp_json_encode( array( 'to' => self::SUBJECT_NON_ASCII ) ),
			(string) wp_json_encode( array( 'outcome' => 'sent' ) )
		);

		$this->run_eraser( self::SUBJECT_NON_ASCII );

		$row = $this->row( $id );
		self::assertNotNull( $row, 'The sent row stays as the store\'s record.' );
		$escaped = trim( (string) wp_json_encode( self::SUBJECT_NON_ASCII ), '"' );
		foreach ( array( 'payload', 'sent_payload' ) as $column ) {
			$stored = (string) $row[ $column ];
			self::assertStringNotContainsString( $escaped, $stored, $column . ' carries no address.' );
			self::assertStringNotContainsString( self::SUBJECT_NON_ASCII, $stored, $column . ' carries no address.' );
			self::assertStringNotContainsString( 'Given', $stored, $column . ' carries no name.' );
		}
	}

	public function test_an_erasure_blanks_the_ticked_order_fields_a_sent_confirmation_carried(): void {
		// CON-501: a ticked order field rides the transactional row's merge
		// tags like every built-in one, so the same redaction blanks it.
		$id = $this->insert_raw(
			'transactional.order_confirmation',
			(string) wp_json_encode(
				array(
					'to'          => self::SUBJECT,
					'workflow_id' => 'wf-7',
					'context'     => array( 'order_meta_delivery_time' => 'Door code 4321' ),
				)
			),
			EventQueue::STATUS_SENT
		);
		$this->set_exchange(
			$id,
			(string) wp_json_encode( array( 'context' => array( 'order_meta_delivery_time' => 'Door code 4321' ) ) ),
			(string) wp_json_encode( array( 'outcome' => 'sent' ) )
		);
		$queued = $this->insert_raw(
			'transactional.order_confirmation',
			(string) wp_json_encode(
				array(
					'to'      => self::SUBJECT,
					'context' => array( 'order_meta_delivery_time' => 'Door code 4321' ),
				)
			),
			EventQueue::STATUS_PENDING
		);

		$this->run_eraser( self::SUBJECT );

		self::assertNull( $this->row( $queued ), 'A confirmation still waiting to go out is deleted.' );
		$row = $this->row( $id );
		self::assertNotNull( $row );
		foreach ( array( 'payload', 'sent_payload' ) as $column ) {
			self::assertStringNotContainsString( 'Door code 4321', (string) $row[ $column ], $column . ' carries no order field value.' );
			self::assertStringContainsString( 'order_meta_delivery_time', (string) $row[ $column ], $column . ' keeps the merge tag.' );
		}
	}

	public function test_a_neighbouring_address_is_never_erased_with_the_subject(): void {
		// Key-less rows of OTHER people: one differing only by an accent from
		// the erased address (the column's collation counts `a` as `ä`), and
		// two longer addresses that contain the erased one.
		$neighbours = array(
			$this->insert_raw( 'contact.sync', (string) wp_json_encode( array( 'email' => 'joe-erase@example.test' ) ), EventQueue::STATUS_PENDING ),
			$this->insert_raw( 'transactional.order_confirmation', (string) wp_json_encode( array( 'to' => 'joe-erase@example.test' ) ), EventQueue::STATUS_SENT ),
			$this->insert_raw( 'contact.sync', (string) wp_json_encode( array( 'email' => 'x' . self::SUBJECT ) ), EventQueue::STATUS_PENDING ),
			$this->insert_raw( 'contact.sync', (string) wp_json_encode( array( 'email' => self::SUBJECT . '.ee' ) ), EventQueue::STATUS_PENDING ),
			$this->insert_raw( 'transactional.order_confirmation', (string) wp_json_encode( array( 'to' => self::SUBJECT . '.ee' ) ), EventQueue::STATUS_SENT ),
		);
		$before     = array_map( fn( int $id ) => $this->row( $id ), $neighbours );

		$this->run_eraser( self::SUBJECT_NON_ASCII );
		$this->run_eraser( self::SUBJECT );

		self::assertEquals( $before, array_map( fn( int $id ) => $this->row( $id ), $neighbours ) );
	}

	public function test_erasing_a_contact_with_no_queue_rows_reports_nothing(): void {
		$this->enqueue_for( self::BYSTANDER, 'contact.sync' );

		$result = $this->run_eraser( self::SUBJECT );

		self::assertCount( 1, $result['messages'], 'Only the note about the contact in Smaily (PRO-3995), nothing about the queue.' );
	}

	public function test_the_exporter_lists_this_contacts_rows_and_no_one_elses(): void {
		$mine = $this->enqueue_for( self::SUBJECT, 'automation.abandoned_cart' );
		$this->enqueue_for( self::BYSTANDER, 'contact.sync' );

		$export = $this->run_exporter( self::SUBJECT );

		$items = array();
		foreach ( $export['data'] as $item ) {
			if ( $item['group_label'] === 'Queued Smaily message' ) {
				$items[] = $item;
			}
		}

		self::assertCount( 1, $items, 'Only the subject\'s own row.' );
		self::assertSame(
			array( 'event_type', 'created_at' ),
			array_column( $items[0]['data'], 'name' ),
			'What was queued and when — never the payload.'
		);
		self::assertSame( 'automation.abandoned_cart', $items[0]['data'][0]['value'] );
		self::assertStringEndsWith( 'event-queue-' . $mine, (string) $items[0]['item_id'] );
	}

	// --- helpers --------------------------------------------------------

	/**
	 * Run the eraser exactly as WordPress does: through the callback the
	 * plugin registers on `wp_privacy_personal_data_erasers`.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	private function run_eraser( string $email ): array {
		$this->handler()->register();

		/** @var array<string, array<string, mixed>> $erasers */
		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		self::assertArrayHasKey( 'smaily-connect-rec-engine', $erasers );

		return call_user_func( $erasers['smaily-connect-rec-engine']['callback'], $email, 1 );
	}

	/**
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	private function run_exporter( string $email ): array {
		$this->handler()->register();

		/** @var array<string, array<string, mixed>> $exporters */
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		self::assertArrayHasKey( 'smaily-connect-rec-engine', $exporters );

		return call_user_func( $exporters['smaily-connect-rec-engine']['callback'], $email, 1 );
	}

	private function handler(): GdprHandler {
		$settings = new RecEngineSettings();

		return new GdprHandler(
			$settings,
			static function () use ( $settings ): Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			new EventQueue(),
			new IngestQueue()
		);
	}

	/**
	 * @param array<string, mixed> $extra Merged into the enqueued payload.
	 */
	private function enqueue_for( string $email, string $event_type, array $extra = array() ): int {
		$id = ( new EventQueue() )->enqueue(
			$event_type,
			'privacy-test',
			array_merge( array( 'email' => $email ), $extra )
		);
		self::assertIsInt( $id );

		return $id;
	}

	/**
	 * A row written straight to the table, so it carries NO contact_key —
	 * what a pre-migration-011 row and every transactional row look like.
	 */
	private function insert_raw( string $event_type, string $payload, string $status ): int {
		return QueueRowFixture::insert(
			EventQueue::TABLE_SUFFIX,
			array(
				'event_type' => $event_type,
				'entity_id'  => 'privacy-test',
				'payload'    => $payload,
				'created_at' => current_time( 'mysql', true ),
				'status'     => $status,
			)
		);
	}

	private function set_status( int $id, string $status ): void {
		global $wpdb;
		$wpdb->update( $this->table(), array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	private function set_exchange( int $id, string $sent_payload, string $last_response ): void {
		( new EventQueue() )->store_exchange( $id, $sent_payload, $last_response );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function row( int $id ): ?array {
		return QueueRowFixture::row( EventQueue::TABLE_SUFFIX, $id );
	}

	private function table(): string {
		return QueueRowFixture::table( EventQueue::TABLE_SUFFIX );
	}
}
