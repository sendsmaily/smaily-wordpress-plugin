<?php
/**
 * Sends + retries transactional-email events (PRO-1504 Stage 2).
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are captured to the Event Log / debug log, never echoed to a browser.

/**
 * Single dispatcher for both the SYNCHRONOUS first attempt (design point 3 —
 * called directly from send_now() on the WC hook) and the QUEUED retry
 * (design point 5 — the AS callback for `smly_plus_flush_transactional_events`,
 * draining `transactional.order_confirmation` / `transactional.shipping_
 * confirmation` rows on their OWN hook so the main Flusher and CartFlusher
 * never touch them — event-type scoping, same discipline as the rec-engine
 * flushers). Both paths share process() so there is exactly one place that
 * decides success / terminal / transient.
 *
 * send_now() ALWAYS enqueues the row first (even though it then dispatches
 * it immediately) — this is what gives every attempt, successful or not, a
 * row in the Event Log (F3-44: sent_payload + last_response stored for
 * every outcome, not just failures).
 *
 * Error model (mirrors CartFlusher):
 *   - mark_sent + order-meta 'sent' on success (Smaily {code:101}).
 *   - mark_failed + fail-open (design point 7) on TerminalDispatchException
 *     (a refusing Smaily body code, as `permanent_envelope_<code>` with
 *     Smaily's code (CON-301), e.g. 203 validation / 221 invalid autoresponder —
 *     RetryPolicy, PRO-3862) and on any other Throwable (F3-53 class:
 *     a deterministic failure must never become an eternal retry loop).
 *   - record_attempt on ApiException (network error / 5xx / 429 / Smaily
 *     body code 225 — the
 *     recurring AS tick retries; the row stays 'pending', order-meta stays
 *     'queued' so the WC hook can't double-enqueue meanwhile).
 *   - mark_failed + fail-open ALSO once a row is older than
 *     RETRY_CEILING_SECONDS (PRO-1519), even if every failure so far was
 *     transient — unlike the rest of the Smaily EventQueue (unbounded
 *     retry-until-manual-review), a transactional row keeps the customer's
 *     native WC email suppressed the whole time it's pending, so an
 *     unbounded retry would mean no email ever arrives.
 *
 * Fail-open (design point 7, Erkki decision 2026-07-22): a definitive
 * failure re-fires the native WC email this send would have replaced,
 * bypassing TransactionalSuppression for that one call, and records the
 * incident (the mark_failed row IS that record). Guarded by its own
 * order-meta value so a manually-retried failed row can't double-fire it.
 *
 * Not final: tests subclass queue/client doubles in.
 */
class TransactionalFlusher {

	/** Wire event types — canonical values live on TransactionalGate::TRIGGERS; mirrored here as they're this class's own public API. */
	public const EVENT_TYPE_ORDER_CONFIRMATION    = TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_ORDER_CONFIRMATION ]['event_type'];
	public const EVENT_TYPE_SHIPPING_CONFIRMATION = TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_SHIPPING_CONFIRMATION ]['event_type'];
	public const EVENT_TYPE_FOLLOW_UP             = TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_FOLLOW_UP ]['event_type'];
	public const EVENT_TYPE_PAYMENT_REMINDER      = TransactionalGate::TRIGGERS[ TransactionalGate::TRIGGER_PAYMENT_REMINDER ]['event_type'];

	/**
	 * The set — the one place "which event types are
	 * transactional" is written. Every scoping site (this flusher's
	 * pending() pull + retry ceiling, the main Flusher's exclusion, the
	 * Event Log's SQL and TransactionalRetryGuard) reads it from here so
	 * a third type can't be added to some of them and not the rest.
	 */
	public const EVENT_TYPES = array(
		self::EVENT_TYPE_ORDER_CONFIRMATION,
		self::EVENT_TYPE_SHIPPING_CONFIRMATION,
		self::EVENT_TYPE_FOLLOW_UP,
		self::EVENT_TYPE_PAYMENT_REMINDER,
	);

	/**
	 * Rows queued through schedule() and re-checked when due — the follow-up
	 * email after its delay (PRO-4095), the payment reminder once its wait
	 * in Action Scheduler is over (CON-328). They replace no WooCommerce
	 * email, so none of them fails open.
	 */
	public const SCHEDULED_EVENT_TYPES = array(
		self::EVENT_TYPE_FOLLOW_UP,
		self::EVENT_TYPE_PAYMENT_REMINDER,
	);

	public const FLUSH_HOOK = 'smly_plus_flush_transactional_events';
	public const AS_GROUP   = EventQueue::AS_GROUP;

	public const DEFAULT_BATCH_SIZE = 50;

	/**
	 * Bounded retry ceiling (PRO-1519): the Smaily EventQueue's default
	 * convention is unbounded retry-until-manual-review, which is right for
	 * marketing rows (cart/welcome/first-order — nothing is suppressed
	 * waiting on them) but wrong here — a customer's native WC email stays
	 * SUPPRESSED (TransactionalSuppression) the whole time a row is pending,
	 * so an unbounded retry means a persistent-but-transient failure
	 * (revoked credentials, a prolonged Smaily outage) leaves the customer
	 * with NO confirmation email at all, forever. Time-based (from the
	 * row's created_at), not attempts-based: the flush AS action runs every
	 * 60s (Bootstrap), so a count ceiling would be a proxy for elapsed time
	 * anyway, and time is what the customer actually experiences. One hour
	 * is long enough to ride out a brief blip (~60 retries at the 60s
	 * cadence) but short enough that fail-open — re-firing the native email
	 * — still lands promptly. Applies ONLY to the two transactional event
	 * types this class owns; the marketing-side Flusher/CartFlusher are
	 * untouched (see DECISIONS.md PRO-1519).
	 */
	public const RETRY_CEILING_SECONDS = HOUR_IN_SECONDS;

	/**
	 * Payload flag marking a row the merchant asked for explicitly —
	 * the Event Log's "Send again" (PRO-2324). It changes nothing about
	 * the send itself; it tells this class that the once-per-order story
	 * is already over for this order+type, so a flagged row:
	 *
	 *  - must NOT move the once-per-order-per-type meta guard. That guard
	 *    stops a status transition from sending twice by accident
	 *    (TransactionalEmailHookHandler::attempt()), and that rule is
	 *    untouched — a merchant flipping the order out of and back into a
	 *    shipped status still sends nothing. This is the one way past it,
	 *    and only because a human asked.
	 *  - must NOT fail open. Fail-open exists so the shopper is never left
	 *    without a confirmation; here they already have one (the row this
	 *    one repeats is the proof), so a failure costs them nothing and
	 *    must not mail them WooCommerce's own copy on top. The mark_failed
	 *    row is still the record.
	 */
	public const PAYLOAD_KEY_RESEND = 'resend';

	/** Order-meta guard values (once-per-order-per-type). */
	public const META_STATUS_QUEUED      = 'queued';
	public const META_STATUS_SENT        = 'sent';
	public const META_STATUS_FAILED_OPEN = 'failed_open';

	/** Skip reason when the order has no billing email (the gate's own reasons live on TransactionalGate). */
	public const REASON_NO_BILLING_EMAIL = 'no_billing_email';

	/**
	 * Why a follow-up that fell due was not sent (PRO-4095): the order is
	 * gone, it was cancelled/refunded/failed (or trashed), or it no longer
	 * sits in a status ticked for the follow-up. The last two are the
	 * gate's (TransactionalGate::follow_up_due_reason()), mirrored here.
	 */
	public const REASON_ORDER_MISSING       = 'order_missing';
	public const REASON_ORDER_CLOSED        = TransactionalGate::REASON_ORDER_CLOSED;
	public const REASON_STATUS_NOT_COUNTING = TransactionalGate::REASON_STATUS_NOT_COUNTING;

	/** Why a payment reminder that fell due was not sent: the order no longer waits for payment (CON-328). */
	public const REASON_PAYMENT_NOT_AWAITED = TransactionalGate::REASON_PAYMENT_NOT_AWAITED;

	/**
	 * Payload key of a scheduled row (follow-up, payment reminder): when it
	 * falls due (UTC "Y-m-d H:i:s"). The retry ceiling (PRO-1519) runs from
	 * this time, not from when the row was queued.
	 */
	public const PAYLOAD_KEY_DUE_AT = 'due_at';

	/** Cap (chars) on each stored exchange field so the queue stays bounded (F3-44). */
	private const EXCHANGE_MAX = 10000;

	private EventQueue $queue;

	/**
	 * "event_type|order_id" keys record_skip() already wrote this request.
	 *
	 * @var array<string, true>
	 */
	private array $skips_recorded = array();

	/** @var callable(string $account_key): Client */
	private $client_factory;

	/** Re-checked when a follow-up falls due (PRO-4095). */
	private TransactionalGate $gate;

	/** Rebuilds a due follow-up's merge tags from the order as it is then. */
	private TransactionalPayloadBuilder $builder;

	/**
	 * The HTTP exchange of the event currently being dispatched, captured
	 * even when the call throws (try/finally) — F3-44. Null = nothing POSTed.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $current_exchange = null;

	/**
	 * @param callable(string $account_key): Client $client_factory
	 */
	public function __construct( EventQueue $queue, callable $client_factory, TransactionalGate $gate, TransactionalPayloadBuilder $builder ) {
		$this->queue          = $queue;
		$this->client_factory = $client_factory;
		$this->gate           = $gate;
		$this->builder        = $builder;
	}

	/**
	 * The order-meta key that guards $trigger_type for one order — checked
	 * by the HookHandler BEFORE calling send_now() ("already attempted/sent/
	 * queued/failed-open for this order+type" => skip; design point 1's
	 * once-per-order-per-email-type rule). Delegates to TransactionalGate's
	 * single TRIGGERS map so this and event_type_for()/trigger_type_for()
	 * can't drift from each other or from the gate's own toggle lookup.
	 */
	public static function meta_key_for( string $trigger_type ): string {
		return TransactionalGate::meta_key_for( $trigger_type );
	}

	public static function event_type_for( string $trigger_type ): string {
		return TransactionalGate::event_type_for( $trigger_type );
	}

	private static function trigger_type_for( string $event_type ): string {
		return TransactionalGate::trigger_type_for_event( $event_type );
	}

	/**
	 * Enqueue + immediately attempt one order's transactional send — the
	 * synchronous-first-attempt design (point 3). Called by the WC hook
	 * handler once TransactionalGate confirms the send is allowed.
	 *
	 * @param WorkflowMatch        $match      The resolved workflow + account.
	 * @param array<string, mixed> $context    The merge-tag payload (TransactionalPayloadBuilder).
	 * @param string                $to_status  The order status that triggered this
	 *                                          (for shipping_confirmation it decides
	 *                                          whether fail-open has a native email
	 *                                          to re-fire).
	 */
	public function send_now( string $trigger_type, \WC_Order $order, WorkflowMatch $match, array $context, string $to_status = '' ): void {
		$payload = self::build_payload( $order, $match, $context, $to_status );
		if ( $payload === null ) {
			// No recipient — nothing to send or retry. The Event Log says
			// so (PRO-4091), but the meta guard stays unset: a future hook
			// fire with a since-added email can try again.
			$this->record_skip( $trigger_type, $order->get_id(), self::REASON_NO_BILLING_EMAIL );
			return;
		}

		$order_id   = $order->get_id();
		$event_type = self::event_type_for( $trigger_type );

		$id = $this->queue->enqueue( $event_type, (string) $order_id, $payload );
		if ( $id === null ) {
			// Insert failed (rare infra hiccup) — nothing was attempted and
			// no row exists to retry; leave the meta guard unset so a later
			// hook fire can try again (EventQueue::enqueue()'s own documented
			// silent-failure posture).
			return;
		}

		$this->set_meta( (string) $order_id, $event_type, self::META_STATUS_QUEUED, $order );

		$this->process(
			array(
				'id'         => $id,
				'event_type' => $event_type,
				'entity_id'  => (string) $order_id,
				'payload'    => (string) wp_json_encode( $payload ),
			),
			$order
		);
	}

	/**
	 * Leave one Event Log row saying why an order's confirmation could not
	 * go out (PRO-4091) — $reason is a TransactionalGate::REASON_* code or
	 * REASON_NO_BILLING_EMAIL. The row holds the order id and the reason
	 * only. It never touches the order's meta guard, so the order keeps its
	 * one attempt for when the cause is fixed.
	 *
	 * One row per order + trigger per request: one checkout fires both
	 * checkout hooks on some stores, and a status can be set twice in one
	 * save. A later request may write another row — each one is a real
	 * moment the email did not go out.
	 */
	public function record_skip( string $trigger_type, int $order_id, string $reason ): void {
		$event_type = self::event_type_for( $trigger_type );
		$key        = $event_type . '|' . $order_id;

		if ( isset( $this->skips_recorded[ $key ] ) ) {
			return;
		}
		$this->skips_recorded[ $key ] = true;

		$this->queue->record_skipped( $event_type, (string) $order_id, $reason );
	}

	/**
	 * Queue an order's follow-up email (PRO-4095) or payment reminder
	 * (CON-328) — a SCHEDULED_EVENT_TYPES email — to go out after
	 * $delay_seconds: the follow-up's days, from the WC hook handler; 0 for
	 * the payment reminder, whose wait PaymentReminderCheck has already held.
	 * Called once the gate is open. Nothing is sent now: the row waits as
	 * `pending`, not due until now + the delay
	 * (EventQueue::enqueue_scheduled()), and this flusher's recurring pass
	 * sends it once due — after re-checking the gate and the order
	 * (scheduled_at_due()).
	 *
	 * The row carries the recipient (so a privacy erasure still finds and
	 * deletes it) but no merge tags: those are built when it falls due.
	 * The once-per-order marker is set here, so the order never gets a
	 * second one, whatever happens to this one.
	 */
	public function schedule( string $trigger_type, \WC_Order $order, WorkflowMatch $match, string $to_status, int $delay_seconds ): void {
		$payload = self::build_payload( $order, $match, array(), $to_status );
		if ( $payload === null ) {
			$this->record_skip( $trigger_type, $order->get_id(), self::REASON_NO_BILLING_EMAIL );
			return;
		}

		$due_at                              = gmdate( 'Y-m-d H:i:s', time() + $delay_seconds );
		$payload[ self::PAYLOAD_KEY_DUE_AT ] = $due_at;
		$event_type                          = self::event_type_for( $trigger_type );

		$id = $this->queue->enqueue_scheduled( $event_type, (string) $order->get_id(), $payload, $due_at );
		if ( $id === null ) {
			// Same silent-failure posture as send_now(): no row, no marker.
			return;
		}

		$this->set_meta( (string) $order->get_id(), $event_type, self::META_STATUS_QUEUED, $order );
	}

	/**
	 * Enqueue a DELIBERATE second confirmation for an order that already
	 * got one — the Event Log's "Send again" (PRO-2324). Unlike
	 * send_now() this only queues: the row goes out on this flusher's
	 * next scheduled pass, within about a minute (PRO-2323 wording).
	 *
	 * The row carries PAYLOAD_KEY_RESEND — see that constant for what the
	 * flag buys it (the meta guard and fail-open both step aside).
	 *
	 * @param array<string, mixed> $context   The merge-tag payload, rebuilt
	 *                                        from the order as it is NOW (the
	 *                                        point of a re-send: a corrected
	 *                                        tracking number reaches the shopper).
	 * @param string               $to_status Carried over from the row being
	 *                                        repeated, so the new row keeps the
	 *                                        same shape.
	 *
	 * @return int|null The new row's id, or null when the insert failed.
	 */
	public function enqueue_resend( string $trigger_type, \WC_Order $order, WorkflowMatch $match, array $context, string $to_status = '' ): ?int {
		$payload = self::build_payload( $order, $match, $context, $to_status );
		if ( $payload === null ) {
			return null;
		}

		$payload[ self::PAYLOAD_KEY_RESEND ] = true;

		$id = $this->queue->enqueue(
			self::event_type_for( $trigger_type ),
			(string) $order->get_id(),
			$payload
		);

		if ( $id === null ) {
			return null;
		}

		self::ensure_flush_scheduled();

		return $id;
	}

	/**
	 * AS callback for FLUSH_HOOK — retries rows a prior sync attempt left
	 * `pending` (transient failure).
	 *
	 * @return array{processed: int, sent: int, failed: int, retried: int, skipped: int}
	 */
	public function flush( int $batch_size = self::DEFAULT_BATCH_SIZE ): array {
		$stats = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'retried'   => 0,
			'skipped'   => 0,
		);

		foreach ( $this->queue->pending( $batch_size, self::EVENT_TYPES ) as $event ) {
			++$stats['processed'];
			++$stats[ $this->process( $event ) ];
		}

		return $stats;
	}

	/**
	 * Put already-revived (FAILED→PENDING) transactional rows back in
	 * business (PRO-1733). Two things the caller must not have to know:
	 * the PRO-1519 ceiling runs from created_at, so a row revived after an
	 * hour would terminal-fail on the very next tick unless its age starts
	 * over; and these rows are drained by THIS flusher's own hook, which no
	 * other reset path schedules.
	 *
	 * The send is NOT immediate (PRO-2323). The one-off below is deduplicated
	 * against anything already scheduled on this hook, and the flusher's
	 * recurring action always is — so a revived row goes out on this
	 * flusher's next scheduled pass, within about a minute. That is the
	 * documented behaviour, not a degradation: nothing is lost by waiting.
	 *
	 * @param int[] $ids Row ids in the Smaily queue.
	 */
	public static function revive( EventQueue $queue, array $ids ): void {
		if ( $ids === array() ) {
			return;
		}

		$queue->restart_age( $ids );

		self::ensure_flush_scheduled();
	}

	/**
	 * Make sure a pass over this flusher's own hook is queued — the one no
	 * other reset/enqueue path schedules (EventQueue::enqueue() schedules the
	 * MAIN flush hook, which excludes these event types). Deduplicated
	 * against whatever is already scheduled, and the recurring action always
	 * is, so in practice this is a no-op and the row goes out on the next
	 * scheduled pass (PRO-2323). It is the safety net for a store whose
	 * recurring action has gone missing, not a run-now kick.
	 */
	private static function ensure_flush_scheduled(): void {
		if ( ! function_exists( 'as_enqueue_async_action' ) ) {
			return;
		}
		if ( function_exists( 'as_next_scheduled_action' )
			&& as_next_scheduled_action( self::FLUSH_HOOK, array(), self::AS_GROUP ) !== false
		) {
			return;
		}

		as_enqueue_async_action( self::FLUSH_HOOK, array(), self::AS_GROUP );
	}

	/**
	 * @param array<string, mixed> $event {id, event_type, entity_id, payload}
	 * @param ?\WC_Order $order Already-loaded order for the synchronous
	 *                          send_now() call — the async flush() retry has
	 *                          none, so set_meta()/fail_open() fall back to
	 *                          loading it by entity_id themselves.
	 *
	 * @return string 'sent' | 'failed' | 'retried' | 'skipped'
	 */
	private function process( array $event, ?\WC_Order $order = null ): string {
		$id                     = (int) ( $event['id'] ?? 0 );
		$event_type             = (string) ( $event['event_type'] ?? '' );
		$order_id_str           = (string) ( $event['entity_id'] ?? '' );
		$this->current_exchange = null;

		$payload = array();
		$outcome = 'failed';

		try {
			$payload = $this->decode_payload( (string) ( $event['payload'] ?? '' ) );

			if ( in_array( $event_type, self::SCHEDULED_EVENT_TYPES, true ) ) {
				list( $reason, $payload ) = $this->scheduled_at_due( self::trigger_type_for( $event_type ), $order_id_str, $payload, $order );
				if ( $reason !== '' ) {
					// The row itself says why — no exchange is stored over it.
					$this->queue->mark_skipped( $id, $reason );
					$this->date_finished_scheduled( $event_type, $id );
					return 'skipped';
				}
			}

			$this->enforce_retry_ceiling( $event_type, $event, $payload );
			$this->dispatch( $payload );

			$this->queue->mark_sent( $id );
			if ( ! self::is_resend( $payload ) ) {
				// A re-send must not move the marker — see PAYLOAD_KEY_RESEND.
				$this->set_meta( $order_id_str, $event_type, self::META_STATUS_SENT, $order );
			}
			$outcome = 'sent';
		} catch ( TerminalDispatchException $e ) {
			$this->queue->mark_failed( $id, $e->getMessage() );
			$this->fail_open( $order_id_str, $event_type, $payload, $order );
		} catch ( ApiException $e ) {
			$this->queue->record_attempt( $id, $e->getMessage() );
			$outcome = 'retried';
		} catch ( \Throwable $e ) {
			// Anything else (e.g. the client factory throwing because
			// credentials were removed) is deterministic — terminal, never
			// an eternal retry loop (F3-53). The error type and where it was
			// thrown, never its text (CON-301).
			$this->queue->mark_failed( $id, \Smaily\Connect\Support\DebugLog::where( $e ) );
			$this->fail_open( $order_id_str, $event_type, $payload, $order );
		}

		$this->record_exchange( $id );

		if ( $outcome !== 'retried' ) {
			$this->date_finished_scheduled( $event_type, $id );
		}

		return $outcome;
	}

	/**
	 * A scheduled row is queued up to 90 days before it can go out
	 * (PRO-4095), and its created_at is what "Last sent", the Event Log and
	 * the janitor's retention read as the time of the send. So once the row
	 * is finished — sent, skipped or failed — it dates from then (CON-169).
	 * A row still waiting, or retried after a transient failure, keeps the
	 * time it was queued; when it will go out is its next_retry_at.
	 */
	private function date_finished_scheduled( string $event_type, int $id ): void {
		if ( in_array( $event_type, self::SCHEDULED_EVENT_TYPES, true ) ) {
			$this->queue->restart_age( array( $id ) );
		}
	}

	/**
	 * A scheduled email that fell due may go out only if it still could be
	 * scheduled now: the order still exists, the gate is still open for it,
	 * the trigger's own rule still holds (TransactionalGate::due_reason() —
	 * the follow-up's ticked status, PRO-4095; the payment reminder's
	 * unpaid order, CON-328), and it has a billing email. Returns the
	 * reason it may not ('' when it may) and the payload to send — rebuilt
	 * from the order and the workflow as they are now, carrying the stored
	 * due time and resend flag over.
	 *
	 * @param array<string, mixed> $payload
	 *
	 * @return array{0: string, 1: array<string, mixed>}
	 */
	private function scheduled_at_due( string $trigger_type, string $order_id_str, array $payload, ?\WC_Order $order ): array {
		$order = $order ?? self::load_order( (int) $order_id_str );
		if ( $order === null ) {
			return array( self::REASON_ORDER_MISSING, $payload );
		}

		list( $reason, $match ) = $this->gate->evaluate( $trigger_type, $order );
		if ( $match === null ) {
			return array( $reason, $payload );
		}

		$reason = $this->gate->due_reason( $trigger_type, $order );
		if ( $reason !== '' ) {
			return array( $reason, $payload );
		}

		$fresh = self::build_payload( $order, $match, $this->builder->build( $order, $trigger_type ), (string) $order->get_status() );
		if ( $fresh === null ) {
			return array( self::REASON_NO_BILLING_EMAIL, $payload );
		}

		foreach ( array( self::PAYLOAD_KEY_DUE_AT, self::PAYLOAD_KEY_RESEND ) as $key ) {
			if ( isset( $payload[ $key ] ) ) {
				$fresh[ $key ] = $payload[ $key ];
			}
		}

		return array( '', $fresh );
	}

	private static function load_order( int $order_id ): ?\WC_Order {
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return null;
		}
		$order = wc_get_order( $order_id );
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * PRO-1519: once a transactional row has been sitting past
	 * RETRY_CEILING_SECONDS, stop retrying — throw the SAME terminal
	 * exception a deterministic Smaily rejection throws, so it flows through
	 * the existing mark_failed + fail-open path with no new fallback logic.
	 * Scoped to the two transactional event types ONLY (defence in depth —
	 * flush() already only ever pulls these two via pending(), but a bad
	 * event_type here must never age out a marketing-side row this class
	 * was never meant to touch).
	 *
	 * $event['created_at'] is absent for the synchronous send_now() call
	 * (the row was just inserted, so it's never past the ceiling) — treated
	 * as "not yet expired". A follow-up row (PRO-4095) counts from its due
	 * time when that is later — it was queued days before it could send.
	 *
	 * @param array<string, mixed> $event
	 * @param array<string, mixed> $payload
	 *
	 * @throws TerminalDispatchException When the row has aged past the ceiling.
	 */
	private function enforce_retry_ceiling( string $event_type, array $event, array $payload ): void {
		if ( ! in_array( $event_type, self::EVENT_TYPES, true ) ) {
			return;
		}

		$created_at = isset( $event['created_at'] ) ? (string) $event['created_at'] : '';
		if ( $created_at === '' ) {
			return;
		}

		$created_ts = strtotime( $created_at . ' UTC' );
		if ( $created_ts === false ) {
			return;
		}

		$due_ts = isset( $payload[ self::PAYLOAD_KEY_DUE_AT ] ) ? strtotime( (string) $payload[ self::PAYLOAD_KEY_DUE_AT ] . ' UTC' ) : false;
		if ( $due_ts !== false && $due_ts > $created_ts ) {
			$created_ts = $due_ts;
		}

		if ( ( time() - $created_ts ) >= self::RETRY_CEILING_SECONDS ) {
			throw new TerminalDispatchException( 'retry_ceiling_exceeded' );
		}
	}

	/**
	 * @param array<string, mixed> $payload
	 *
	 * @throws TerminalDispatchException Deterministic failure — never retried.
	 * @throws ApiException              Transient API failure — retried.
	 */
	private function dispatch( array $payload ): void {
		$to          = isset( $payload['to'] ) ? (string) $payload['to'] : '';
		$workflow_id = isset( $payload['workflow_id'] ) ? (int) $payload['workflow_id'] : 0;
		$account_key = isset( $payload['account_key'] ) ? (string) $payload['account_key'] : 'transactional';
		$context     = isset( $payload['context'] ) && is_array( $payload['context'] ) ? $payload['context'] : array();

		if ( $to === '' || $workflow_id <= 0 ) {
			// send_now() never enqueues a row missing either — a retry can't
			// grow a missing recipient/workflow id, so this is terminal.
			throw new TerminalDispatchException( 'payload_missing_recipient_or_workflow' );
		}

		$client = ( $this->client_factory )( $account_key );
		try {
			$response = $client->send_message( $workflow_id, $to, $context );
		} finally {
			$this->current_exchange = $client->last_exchange();
		}

		// Success = HTTP 200 (Client::send_message() throws ApiException
		// otherwise) with body {code:101}. A refusing body code fails the row
		// with Smaily's code, or is retried when a retry can pass (225) —
		// the same classification as the other Smaily flushers (PRO-3862).
		// A reply with no body code at all stays terminal (design point 3).
		RetryPolicy::throw_if_refused_envelope( $this->current_exchange );

		$code = isset( $response['code'] ) ? (int) $response['code'] : 0;
		if ( $code !== Client::CODE_OK ) {
			throw new TerminalDispatchException( sprintf( 'smaily_response_code_%d', $code ) );
		}
	}

	/**
	 * Fail-open (design point 7): re-fire the native WC email this send
	 * would have replaced, bypassing suppression for that one call, guarded
	 * so a manually-retried failed row can't double-fire it.
	 *
	 * @param array<string, mixed> $payload
	 * @param ?\WC_Order            $order Already-loaded order (send_now()'s
	 *                                     sync call) — reused instead of a
	 *                                     redundant wc_get_order() when set.
	 */
	private function fail_open( string $order_id_str, string $event_type, array $payload, ?\WC_Order $order = null ): void {
		if ( self::is_resend( $payload ) ) {
			// A re-send must not fail open — see PAYLOAD_KEY_RESEND.
			return;
		}

		if ( in_array( $event_type, self::SCHEDULED_EVENT_TYPES, true ) ) {
			// WooCommerce has no follow-up email or payment reminder to fall
			// back to (PRO-4095, CON-328); the mark_failed row is the whole record.
			return;
		}

		$order_id = (int) $order_id_str;

		$order = $order ?? self::load_order( $order_id );
		if ( $order === null ) {
			return;
		}

		$trigger_type = self::trigger_type_for( $event_type );
		$meta_key     = self::meta_key_for( $trigger_type );

		if ( (string) $order->get_meta( $meta_key ) === self::META_STATUS_FAILED_OPEN ) {
			// Already fired for this order+type — the meta guard (design
			// point 7) stops a manually-reset row from double-firing.
			return;
		}

		$order->update_meta_data( $meta_key, self::META_STATUS_FAILED_OPEN );
		$order->save();

		$to_status = isset( $payload['to_status'] ) ? (string) $payload['to_status'] : '';

		if ( $trigger_type === TransactionalGate::TRIGGER_ORDER_CONFIRMATION ) {
			// A confirmation sent on hold (CON-500) re-fires nothing (CON-502):
			// WooCommerce's own On hold email is not suppressed, so it went
			// out at that status change, and the Processing one would tell a
			// shopper who has not paid that the order is being processed.
			// The row's status, not the order's now: the email Smaily refused
			// was the one for that status.
			if ( $to_status !== 'on-hold' ) {
				TransactionalSuppression::fire_native_bypassing_suppression( TransactionalSuppression::EMAIL_CLASS_ORDER_CONFIRMATION, $order_id );
			}
			return;
		}

		// shipping_confirmation: WC only HAS a native email to re-fire when
		// the transition that triggered this was into 'completed' — a
		// custom shipped status was never suppressed, so there's nothing to
		// re-fire; the mark_failed row above already records the incident.
		if ( $to_status === 'completed' ) {
			TransactionalSuppression::fire_native_bypassing_suppression( TransactionalSuppression::EMAIL_CLASS_SHIPPING_CONFIRMATION, $order_id );
		}
	}

	/**
	 * @param ?\WC_Order $order Already-loaded order (send_now()'s sync call)
	 *                          — reused instead of a redundant wc_get_order()
	 *                          when set.
	 */
	private function set_meta( string $order_id_str, string $event_type, string $value, ?\WC_Order $order = null ): void {
		$order = $order ?? self::load_order( (int) $order_id_str );
		if ( $order === null ) {
			return;
		}

		$order->update_meta_data( self::meta_key_for( self::trigger_type_for( $event_type ) ), $value );
		$order->save();
	}

	/**
	 * The five keys every transactional queue row carries, built once for
	 * both producers (send_now() and enqueue_resend()).
	 *
	 * @param array<string, mixed> $context
	 *
	 * @return array<string, mixed>|null null when the order has no recipient
	 *                                   address — there is nothing to send.
	 */
	private static function build_payload( \WC_Order $order, WorkflowMatch $match, array $context, string $to_status ): ?array {
		$to = trim( (string) $order->get_billing_email() );
		if ( $to === '' ) {
			return null;
		}

		return array(
			'to'          => $to,
			'workflow_id' => $match->workflow_id,
			'account_key' => $match->account_key,
			'context'     => $context,
			'to_status'   => $to_status,
		);
	}

	/**
	 * Whether this row is a merchant-initiated second confirmation
	 * (enqueue_resend()) rather than the order's first one.
	 *
	 * @param array<string, mixed> $payload
	 */
	private static function is_resend( array $payload ): bool {
		return ! empty( $payload[ self::PAYLOAD_KEY_RESEND ] );
	}

	/**
	 * Non-throwing read of a stored row payload: the decoded array, or null
	 * when the JSON isn't one. Shared with TransactionalRetryGuard, which
	 * reads the same payload from the read model where throwing would be
	 * wrong; decode_payload() puts the terminal-failure contract on top.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function read_payload( string $json ): ?array {
		if ( $json === '' ) {
			return array();
		}

		$decoded = json_decode( $json, true );

		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * @return array<string, mixed>
	 *
	 * @throws TerminalDispatchException When the payload isn't a valid JSON-encoded array.
	 */
	private function decode_payload( string $json ): array {
		$decoded = self::read_payload( $json );

		if ( $decoded === null ) {
			throw new TerminalDispatchException( 'payload_decode_failure' );
		}

		return $decoded;
	}

	/**
	 * Persist the just-dispatched row's exchange (F3-44): the request body +
	 * Smaily reply, or a "skipped" marker when nothing was POSTed.
	 */
	private function record_exchange( int $id ): void {
		if ( $this->current_exchange === null ) {
			$this->queue->store_exchange(
				$id,
				null,
				(string) wp_json_encode(
					array(
						'outcome' => EventQueue::OUTCOME_SKIPPED,
						'note'    => 'no API call (payload missing recipient/workflow id, or payload decode failure) — nothing was sent',
					)
				)
			);
			return;
		}

		$request  = $this->current_exchange['request'] ?? null;
		$response = $this->current_exchange['response'] ?? null;
		$this->queue->store_exchange( $id, $this->trim_json( $request ), $this->trim_json( $response ) );
	}

	/**
	 * JSON-encode + cap a value for an exchange column. '' for null / unencodable.
	 *
	 * @param mixed $value
	 */
	private function trim_json( $value ): string {
		if ( $value === null ) {
			return '';
		}
		$json = wp_json_encode( $value );
		if ( ! is_string( $json ) ) {
			return '';
		}
		return strlen( $json ) <= self::EXCHANGE_MAX ? $json : substr( $json, 0, self::EXCHANGE_MAX ) . '…[truncated]';
	}
}
