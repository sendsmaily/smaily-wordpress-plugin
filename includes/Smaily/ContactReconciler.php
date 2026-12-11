<?php
/**
 * Mirrors Smaily's marketing-consent state back into WP.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\Credentials;

/**
 * Smaily → WP marketing-consent sync-back (F3-48). Keeps the WP
 * `user_newsletter` opt-in flag a mirror of Smaily, so a customer who
 * unsubscribes (or, in "Subscribers only", re-subscribes) in Smaily leaves
 * (or re-enters) the consent-mode audience and the checkout/account checkbox
 * reflects reality. Every `optout`, `delete` and `complaint` is also
 * remembered (OptOutMemory, CON-520), so the store never creates or
 * subscribes that contact again until the person's own new consent — an
 * opt-in in the store, or an `optin` here, which forgets it in every mode.
 *
 * Marketing only — NEVER touches profiling consent (`smaily_rec_profiling`); a
 * marketing unsubscribe is not an Art-21 profiling objection
 * (docs/DATA_MODEL_GDPR.md, docs/CONSENT_STRATEGY_COMPARISON.md).
 *
 * Delta-first (Erkki, shared-hosting resource concern): the standing reconcile
 * polls the Smaily **action log** (`history.php`, `since_seq_id` cursor) for
 * only `optin`/`optout`/`delete`/`complaint` events — O(changes), a handful of
 * requests even for a large base. The full `list=1` pull (`rebaseline()`) is the
 * occasional re-baseline only (onboarding / manual / a poller dormant past the
 * action-log's ~30-day retention). Pull-only: Smaily has no webhooks
 * (re/docs/smaily-api/reference/action-log.md).
 *
 * Runs in every contact sync mode (CON-520). An `optin` is mirrored into
 * the flag only in consent mode (`ContactSyncMode::mirrors_optins()`): in the
 * other modes the store's own sync creates contacts subscribed, so an
 * `optin` there is no sign of the shopper's consent.
 *
 * Runs every 15 minutes on its own recurring action (HOOK, CON-511), as
 * in the other Smaily connectors — no longer inside the daily contact
 * tick, so an unsubscribe made in Smaily reaches the store within 15
 * minutes.
 *
 * One instance reads one Smaily account's action log. In the
 * account-per-language mode each run reads every account
 * (`ContactAccount::distinct_accounts()`, CON-471), each with its own
 * cursor: the main account's stays in OPTION_CURSOR, a language account's
 * in OPTION_ACCOUNT_CURSORS under its account key.
 */
final class ContactReconciler {

	/** The sync-back's own recurring Action Scheduler action (CON-511). */
	public const HOOK = 'smly_plus_contact_reconcile';

	public const AS_GROUP = 'smaily-connect-contact-reconcile';

	public const INTERVAL_SECONDS = 15 * MINUTE_IN_SECONDS;

	/** Durable action-log cursor (max processed seq_id). */
	public const OPTION_CURSOR = 'smly_plus_contact_reconcile_seq';

	/** The language accounts' cursors: account key => max processed seq_id (CON-471). */
	public const OPTION_ACCOUNT_CURSORS = 'smly_plus_contact_reconcile_seq_accounts';

	public const OPTIN_META = ContactAudience::OPTIN_META;

	/** Action types that move a contact's marketing-consent state. */
	private const RECONCILE_ACTIONS = array( 'optin', 'optout', 'delete', 'complaint' );

	/** Backstop on the paginating loops so a runaway never hangs a cron tick. */
	private const MAX_PAGES = 50;

	/**
	 * Reentrancy guard: true while apply() writes `user_newsletter`. The
	 * HookHandler's WP→Smaily meta-transition handler checks this and skips —
	 * otherwise a Smaily→WP reconcile write would echo straight back to Smaily
	 * (and a Smaily `delete` mirrored to WP would re-CREATE the deleted contact,
	 * fighting GDPR erasure — security re-audit 2026-06-30).
	 */
	private static bool $applying = false;

	private Client $client;

	private ContactSyncMode $mode;

	/** The account $client reads — whose cursor this instance keeps. */
	private string $account_key;

	public function __construct( Client $client, ?ContactSyncMode $mode = null, string $account_key = Credentials::DEFAULT_ACCOUNT_KEY ) {
		$this->client      = $client;
		$this->mode        = $mode ?? new ContactSyncMode();
		$this->account_key = $account_key;
	}

	/**
	 * Standing reconcile — apply the action-log deltas since the cursor. The
	 * first run (no cursor) drains up to the action log's 30-day window, which
	 * baselines recent state; `rebaseline()` covers anything older.
	 *
	 * A read Smaily refuses or does not answer throws before the cursor is
	 * saved (CON-522): an empty page means an empty log, never an error, so
	 * the next run reads the same deltas again.
	 *
	 * @throws ApiException When Smaily cannot be read or refuses the read.
	 *
	 * @return int Number of WP users whose opt-in flag changed.
	 */
	public function reconcile(): int {
		$cursor  = $this->cursor();
		$changed = 0;
		$pages   = 0;

		do {
			$rows = $this->client->get_action_log( $cursor, self::RECONCILE_ACTIONS );
			if ( $rows === array() ) {
				break;
			}

			$latest = array();
			foreach ( $rows as $row ) {
				$seq = isset( $row['seq_id'] ) ? (int) $row['seq_id'] : 0;
				if ( $seq > $cursor ) {
					$cursor = $seq;
				}

				$email  = isset( $row['email'] ) ? (string) $row['email'] : '';
				$action = isset( $row['action'] ) ? (string) $row['action'] : '';
				// Only the actions asked for move anything (CON-522): Smaily
				// answers every type when the filter names none it knows, and a
				// send, view or click is no opt-out. The cursor still moves past it.
				if ( $email !== '' && in_array( $action, self::RECONCILE_ACTIONS, true ) ) {
					$changed += $this->apply( $email, $action );
					// The last action of the address in the page wins.
					$latest[ strtolower( trim( $email ) ) ] = $action !== 'optin';
				}
			}
			OptOutMemory::record( $latest );

			++$pages;
			$full_page = count( $rows ) >= 10000;
		} while ( $full_page && $pages < self::MAX_PAGES );

		$this->save_cursor( $cursor );

		return $changed;
	}

	/**
	 * Occasional full re-baseline — page the whole subscriber list and set
	 * `user_newsletter` from each contact's current `is_unsubscribed`. Run on
	 * onboarding / manually / after a dormant period, NOT every tick. Does not
	 * touch the delta cursor (the action-log poll keeps that independently).
	 *
	 * @return int Number of WP users whose opt-in flag changed.
	 */
	public function rebaseline(): int {
		if ( ! $this->mode->mirrors_optins() ) {
			return 0;
		}

		$changed = 0;
		$offset  = 0;

		do {
			$rows = $this->client->list_contacts( $offset );
			if ( $rows === array() ) {
				break;
			}

			foreach ( $rows as $row ) {
				$email = isset( $row['email'] ) ? (string) $row['email'] : '';
				if ( $email === '' ) {
					continue;
				}

				$unsubscribed = isset( $row['is_unsubscribed'] ) ? (int) $row['is_unsubscribed'] : 0;
				$changed     += $this->apply( $email, $unsubscribed === 1 ? 'optout' : 'optin' );
			}

			++$offset;
			$full_page = count( $rows ) >= 25000;
		} while ( $full_page && $offset < self::MAX_PAGES );

		return $changed;
	}

	/**
	 * Mirror one Smaily action onto a matching WP user's opt-in flag. `optin` →
	 * subscribed (1), in consent mode only; everything else
	 * (optout/delete/complaint) → 0, in every mode. Returns 1 when the flag
	 * actually changed, 0 otherwise (idempotent — no write when already
	 * correct, no write for a non-WP / engine-only contact).
	 */
	private function apply( string $email, string $action ): int {
		if ( ! function_exists( 'get_user_by' ) || ( $action === 'optin' && ! $this->mode->mirrors_optins() ) ) {
			return 0;
		}

		$user = get_user_by( 'email', $email );
		if ( ! $user instanceof \WP_User ) {
			return 0;
		}

		$desired = ( $action === 'optin' ) ? 1 : 0;
		$current = (int) get_user_meta( (int) $user->ID, self::OPTIN_META, true );
		if ( $current === $desired ) {
			return 0;
		}

		// Suppress the WP→Smaily echo: this write is the Smaily→WP direction.
		self::run_suppressed(
			static function () use ( $user, $desired ): void {
				update_user_meta( (int) $user->ID, self::OPTIN_META, $desired );
			}
		);

		return 1;
	}

	/** True while a reconcile write is in flight — the meta-transition handler skips. */
	public static function is_applying(): bool {
		return self::$applying;
	}

	/**
	 * Run $fn with the reconcile guard set, restoring the previous value after
	 * (nesting-safe). Public so the meta-transition handler's suppression is
	 * unit-testable without a live reconcile.
	 *
	 * @param callable():void $fn
	 */
	public static function run_suppressed( callable $fn ): void {
		$previous       = self::$applying;
		self::$applying = true;
		try {
			$fn();
		} finally {
			self::$applying = $previous;
		}
	}

	private function cursor(): int {
		if ( $this->account_key === Credentials::DEFAULT_ACCOUNT_KEY ) {
			$raw = get_option( self::OPTION_CURSOR, 0 );
		} else {
			$cursors = get_option( self::OPTION_ACCOUNT_CURSORS, array() );
			$raw     = is_array( $cursors ) && isset( $cursors[ $this->account_key ] ) ? $cursors[ $this->account_key ] : 0;
		}

		return is_numeric( $raw ) ? (int) $raw : 0;
	}

	private function save_cursor( int $seq ): void {
		if ( $this->account_key === Credentials::DEFAULT_ACCOUNT_KEY ) {
			update_option( self::OPTION_CURSOR, $seq, false );
			return;
		}

		$cursors = get_option( self::OPTION_ACCOUNT_CURSORS, array() );
		$cursors = is_array( $cursors ) ? $cursors : array();

		$cursors[ $this->account_key ] = $seq;
		update_option( self::OPTION_ACCOUNT_CURSORS, $cursors, false );
	}
}
