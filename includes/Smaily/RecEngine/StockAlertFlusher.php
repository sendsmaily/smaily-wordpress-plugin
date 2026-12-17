<?php
/**
 * Drains the shoppers' back-in-stock requests to POST
 * /api/v1/ingest/stock-alerts.
 *
 * @package Smaily\Connect\Smaily\RecEngine
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily\RecEngine;

use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportPace;
use Smaily\Connect\Smaily\RecEngine\Support\SkuResolver;
use Smaily\Connect\Support\DebugLog;

defined( 'ABSPATH' ) || exit;

/**
 * Action Scheduler callback for `smly_rec_flush_stock_alerts` (CON-360,
 * contract §6c). The D6 machinery lives in AbstractD6Flusher; this subclass
 * adds what §6c needs on top:
 *
 *   - Three event types, drained together in queue order (rule 5: a cancel
 *     goes through the same queue as its request, in order). While any of
 *     them is parked for a retry, nothing newer is sent — a cancel that
 *     overtook its request would change nothing in the engine, and the
 *     request would then stay open.
 *   - A row carries the product id, never a stored key: the `sku` is built
 *     at send time (SkuResolver, the current connection prefix — rule 6).
 *     A logged-in row carries the WP user id; the email and the customer id
 *     come from the user at send time (rule 2). A guest row carries the
 *     typed address, and only it.
 *   - The engine refuses a logged-in request of a customer it does not know
 *     (`field: customer`), so the batch's logged-in requesters go to §4
 *     first (their shopper was in the §4 scope when the request was made).
 *   - `skipped_items[]` reasons are counted in the debug log, counts only
 *     (rule 4, 11). A logged-in request the engine did not store (skipped
 *     or refused) loses the store's own copy, so the shopper is not told
 *     "You will be notified" (rule 4).
 *   - A guest's row is deleted once the engine has answered, whatever the
 *     answer (rule 8) — after every flush, the finished guest rows go.
 *   - §6c answering 404 hides the button (rule 1): StockAlerts::UNAVAILABLE_KEY.
 *
 * Not final: tests subclass to stub get_user().
 */
class StockAlertFlusher extends AbstractD6Flusher {

	/** A logged-in shopper's request. */
	public const EVENT_REQUEST = 'stock_alert.request';

	/** A logged-in shopper's cancel. */
	public const EVENT_CANCEL = 'stock_alert.cancel';

	/** A guest's request: its payload holds the typed address until the engine answers. */
	public const EVENT_GUEST_REQUEST = 'stock_alert.guest_request';

	public const EVENT_TYPES = array( self::EVENT_REQUEST, self::EVENT_CANCEL, self::EVENT_GUEST_REQUEST );

	/** Action Scheduler hook + group (Deactivation::AS_GROUPS). */
	public const FLUSH_HOOK = 'smly_rec_flush_stock_alerts';
	public const AS_GROUP   = 'smaily-rec-stock-alerts';

	/** §6c: 1..100 items per request. */
	public const DEFAULT_BATCH_SIZE = 100;

	public const REQUESTER_LOGGED_IN = 'logged_in';
	public const REQUESTER_GUEST     = 'guest';

	public const ACTION_REQUEST = 'request';
	public const ACTION_CANCEL  = 'cancel';

	private CustomerPayloadBuilder $customers;

	private StockAlertRequests $requests;

	/**
	 * @param callable(): Client $client_factory Builds a rec-engine Client from the stored config.
	 */
	public function __construct(
		IngestQueue $queue,
		CustomerPayloadBuilder $customers,
		StockAlertRequests $requests,
		RecEngineSettings $settings,
		callable $client_factory
	) {
		parent::__construct( $queue, $settings, $client_factory );
		$this->customers = $customers;
		$this->requests  = $requests;
	}

	/**
	 * A logged-in shopper's request row (EVENT_REQUEST) — the storefront's
	 * and the hand-over's (CON-515) one shape.
	 *
	 * @param string $requested_at §6c Z time (IsoDate).
	 * @return array<string, mixed>
	 */
	public static function request_payload( int $user_id, int $product_id, string $requested_at, bool $marketing_consent, string $source ): array {
		return array(
			'action'            => self::ACTION_REQUEST,
			'user_id'           => $user_id,
			'product_id'        => $product_id,
			'requested_at'      => $requested_at,
			'marketing_consent' => $marketing_consent,
			'source'            => $source,
		);
	}

	/**
	 * A guest's request row (EVENT_GUEST_REQUEST): the typed address lives
	 * only here (rule 8).
	 *
	 * @param string $requested_at §6c Z time (IsoDate).
	 * @return array<string, mixed>
	 */
	public static function guest_request_payload( string $email, int $product_id, string $requested_at, string $source ): array {
		return array(
			'action'         => self::ACTION_REQUEST,
			'customer_email' => $email,
			'product_id'     => $product_id,
			'requested_at'   => $requested_at,
			'source'         => $source,
		);
	}

	/**
	 * Queue one row for this flusher's hook and group.
	 *
	 * @param array<string, mixed> $payload
	 * @return bool False when the queue could not take it.
	 */
	public static function enqueue_row( IngestQueue $queue, string $event_type, string $entity_id, array $payload ): bool {
		return null !== $queue->enqueue( $event_type, $entity_id, $payload, null, self::FLUSH_HOOK, self::AS_GROUP );
	}

	/**
	 * One flush in queue order, then the finished guest rows are deleted.
	 *
	 * @return array{processed: int, sent: int, failed: int, retried: int, skipped: int}
	 */
	public function flush( ?int $batch_size = null, ?ImportPace $pace = null ): array {
		$stats = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'retried'   => 0,
			'skipped'   => 0,
		);

		if ( ! $this->queue->has_parked( self::EVENT_TYPES ) ) {
			$stats = parent::flush( $batch_size, $pace );
		}

		$this->queue->delete_finished( array( self::EVENT_GUEST_REQUEST ) );

		return $stats;
	}

	protected function event_types(): array {
		return self::EVENT_TYPES;
	}

	protected function batch_size(): int {
		return self::DEFAULT_BATCH_SIZE;
	}

	protected function endpoint_label(): string {
		return 'stock-alerts';
	}

	/**
	 * §4 for the batch's logged-in requesters first, then §6c. A §4 failure
	 * does not stop the requests: one the engine cannot match comes back as
	 * its own item error.
	 */
	protected function send( array $batch ): array {
		$client = ( $this->client_factory )();

		$customers = $this->requesters( $batch );
		if ( $customers !== array() ) {
			try {
				$client->ingest_customers( $customers );
			} catch ( ApiException $e ) {
				DebugLog::write( sprintf( '[smaily-connect stock-alerts] customer send before the requests failed: http=%d error=%s', $e->getCode(), $e->error_code() ) );
			}
		}

		try {
			return $client->ingest_stock_alerts( $batch );
		} catch ( ApiException $e ) {
			if ( $e->getCode() === 404 ) {
				// The engine switched the endpoint off: no button until it says otherwise.
				StockAlerts::mark_unavailable();
			}
			throw $e;
		}
	}

	protected function row_to_object( array $row ): ?array {
		$payload = json_decode( (string) ( $row['payload'] ?? '' ), true );
		if ( ! is_array( $payload ) ) {
			return null;
		}

		$product_id = (int) ( $payload['product_id'] ?? 0 );
		$action     = (string) ( $payload['action'] ?? '' );
		if ( $product_id <= 0 || ( $action !== self::ACTION_REQUEST && $action !== self::ACTION_CANCEL ) ) {
			return null;
		}

		$object = array(
			'event_id' => (string) ( $row['event_uuid'] ?? '' ),
			'action'   => $action,
		);

		if ( (string) ( $row['event_type'] ?? '' ) === self::EVENT_GUEST_REQUEST ) {
			$email = trim( (string) ( $payload['customer_email'] ?? '' ) );
			if ( $email === '' || $action !== self::ACTION_REQUEST ) {
				return null;
			}
			$object['requester']      = self::REQUESTER_GUEST;
			$object['customer_email'] = $email;
		} else {
			$user = $this->get_user( (int) ( $payload['user_id'] ?? 0 ) );
			if ( $user === null ) {
				return null;
			}
			$object['requester'] = self::REQUESTER_LOGGED_IN;
			$email               = strtolower( trim( (string) $user->user_email ) );
			if ( $email !== '' ) {
				$object['customer_email'] = $email;
			}
			$object['external_id'] = (string) $user->ID;
		}

		$object['sku'] = SkuResolver::resolve_id( $product_id );

		if ( $action === self::ACTION_REQUEST ) {
			$object['requested_at'] = (string) ( $payload['requested_at'] ?? '' );
			if ( $object['requester'] === self::REQUESTER_LOGGED_IN ) {
				$object['marketing_consent'] = (bool) ( $payload['marketing_consent'] ?? false );
			}
		} else {
			$object['cancelled_at'] = (string) ( $payload['cancelled_at'] ?? '' );
		}

		$source = (string) ( $payload['source'] ?? '' );
		if ( $source !== '' ) {
			$object['source'] = $source;
		}

		return $object;
	}

	/**
	 * The D6 split (parent), then what §6c adds: the skip reasons counted in
	 * the log, and the store's copy of a logged-in request the engine did
	 * not store deleted.
	 *
	 * @param array<string, mixed>                                            $response
	 * @param array<int, array<string, mixed>>                                $batch_rows
	 * @param array<int, array<string, mixed>>                                $objects
	 * @param array{processed:int,sent:int,failed:int,retried:int,skipped:int} $stats
	 */
	protected function apply_response( array $response, array $batch_rows, array $objects, array &$stats ): void {
		parent::apply_response( $response, $batch_rows, $objects, $stats );

		$not_stored = array();
		$reasons    = array();
		foreach ( (array) ( $response['skipped_items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['index'] ) ) {
				continue;
			}
			$reason             = is_scalar( $item['reason'] ?? null ) ? (string) $item['reason'] : '';
			$reasons[ $reason ] = ( $reasons[ $reason ] ?? 0 ) + 1;
			$not_stored[]       = (int) $item['index'];
		}
		$errors = 0;
		foreach ( (array) ( $response['errors'] ?? array() ) as $error ) {
			if ( is_array( $error ) && isset( $error['index'] ) ) {
				++$errors;
				$not_stored[] = (int) $error['index'];
			}
		}

		foreach ( array_unique( $not_stored ) as $index ) {
			$object = $objects[ $index ] ?? null;
			$row    = $batch_rows[ $index ] ?? null;
			if ( ! is_array( $object ) || ! is_array( $row )
				|| ( $object['requester'] ?? '' ) !== self::REQUESTER_LOGGED_IN
				|| ( $object['action'] ?? '' ) !== self::ACTION_REQUEST ) {
				continue;
			}
			$payload = json_decode( (string) ( $row['payload'] ?? '' ), true );
			$this->requests->forget( (int) ( $object['external_id'] ?? 0 ), is_array( $payload ) ? (int) ( $payload['product_id'] ?? 0 ) : 0 );
		}

		ksort( $reasons );
		$counts = array();
		foreach ( $reasons as $reason => $count ) {
			$counts[] = sprintf( '%s=%d', $reason === '' ? 'unknown' : sanitize_key( $reason ), $count );
		}
		DebugLog::write(
			sprintf(
				'[smaily-connect stock-alerts] %d sent: %d processed, %d deduplicated, %d skipped (%s), %d refused',
				count( $objects ),
				isset( $response['processed'] ) ? (int) $response['processed'] : 0,
				isset( $response['deduplicated'] ) ? (int) $response['deduplicated'] : 0,
				array_sum( $reasons ),
				$counts === array() ? 'none' : implode( ', ', $counts ),
				$errors
			)
		);
	}

	/**
	 * The §4 customers of the batch's logged-in requests, one per user.
	 *
	 * @param array<int, array<string, mixed>> $batch
	 * @return array<int, array<string, mixed>>
	 */
	private function requesters( array $batch ): array {
		$customers = array();
		foreach ( $batch as $object ) {
			if ( ( $object['requester'] ?? '' ) !== self::REQUESTER_LOGGED_IN || ( $object['action'] ?? '' ) !== self::ACTION_REQUEST ) {
				continue;
			}
			$user_id = (int) ( $object['external_id'] ?? 0 );
			if ( isset( $customers[ $user_id ] ) ) {
				continue;
			}
			$user = $this->get_user( $user_id );
			if ( $user !== null ) {
				$customers[ $user_id ] = $this->customers->build( $user, wp_generate_uuid4() );
			}
		}
		return array_values( $customers );
	}

	/**
	 * Load a WP user by id. Protected so tests can stub the lookup.
	 */
	protected function get_user( int $user_id ): ?\WP_User {
		if ( $user_id <= 0 || ! function_exists( 'get_userdata' ) ) {
			return null;
		}
		$user = get_userdata( $user_id );
		return $user instanceof \WP_User ? $user : null;
	}
}
