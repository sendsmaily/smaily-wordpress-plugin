<?php
/**
 * Profiling-consent enforcement (SMAILY_PROFILING_CONSENT_SPEC.md, (a).0).
 *
 * Smaily owns consent; this resolver reads it back from the contact and enforces
 * it. Per Erkki's decision (DECISIONS F3-31), the model is **opt-out, default-on**:
 * profile UNLESS the contact has explicitly opted out (or left marketing entirely).
 *
 * @package Smaily\Connect\Privacy
 */

declare(strict_types=1);

namespace Smaily\Connect\Privacy;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\ApiException as SmailyApiException;
use Smaily\Connect\Smaily\Client as SmailyClient;
use Smaily\Connect\Smaily\RecEngine\ApiException;
use Smaily\Connect\Smaily\RecEngine\PrivacyRequests;
use Smaily\Connect\Smaily\RecEngine\Support\IsoDate;

/**
 * The authority is the read-back from Smaily (covers opt-outs done on either the
 * WP side or the Smaily side). The resolved decision is cached per-email with a
 * daily TTL — a live read on every profiling decision would hammer the Smaily
 * API; a day-stale cache is acceptable for profiling (not real-time-critical),
 * and a WP-side opt-out updates the cache immediately.
 *
 * Hardening (PRO-1194, fail-open GDPR window review, options B+C): a read
 * error no longer defaults straight to "allowed". A durably known opt-out
 * (non-transient option row, immune to cache eviction) always wins; failing
 * that, the last successfully fetched state is served from a no-expiry stale
 * cache; only a genuinely never-seen contact still fails open.
 *
 * The contact is read in the Smaily account contact sync keeps it in — in
 * the account-per-language mode its language's account (CON-472, the
 * `$account_for` rule); there the caches are keyed by that account as well,
 * so an answer read from one account is never served for another. The
 * durable opt-out is the store's own record and stays per address. A
 * contact that account does not hold is read in the store's other accounts,
 * and an objection there holds (CON-480).
 *
 * When the decision resolves to "do not profile", two actions fire (the spec):
 *   1. engine opt-out (§10 Client::customer_opt_out) — excluded from recs;
 *      queued, never sent in the request that decides it: PrivacyRequests
 *      sends it from the background within the engine's limit (CON-431);
 *   2. beacon-stop — the beacon's profiling gate ((a).1 consumes may_profile()).
 *
 * Not final: the beacon + identity-merge tests inject a double overriding
 * may_profile() to drive the gate without standing up Smaily + transients.
 */
class ProfilingConsent {

	private const CACHE_PREFIX       = 'smly_profiling_';
	private const STALE_CACHE_PREFIX = 'smly_profiling_stale_';
	private const OPTION_OPTOUTS     = 'smly_profiling_optouts';
	private const CACHE_TTL          = DAY_IN_SECONDS;
	/**
	 * The stale fallback cache used to be a NO-expiry transient (PRO-1194) —
	 * which WordPress stores as an AUTOLOADED option, one per contact,
	 * forever (PRO-2435). A finite TTL makes it a regular non-autoloaded,
	 * self-expiring row; a year outlives any Smaily outage it is there for.
	 */
	private const STALE_CACHE_TTL = YEAR_IN_SECONDS;

	/**
	 * PRO-3434: how far in the future a contact's profiling timestamp may lie
	 * and still count. The plugin stamps it with the same clock it compares
	 * against, so this only absorbs drift between the servers of one store
	 * (NTP keeps that to seconds); anything later is not a real moment.
	 */
	private const CLOCK_SKEW_ALLOWANCE = 300;

	/**
	 * CON-63: how long a storefront read waits for Smaily, in seconds — a
	 * logged-in shopper's cards request and the My Account dashboard, where
	 * a shopper's request waits on it. One attempt; the client never retries.
	 */
	public const STOREFRONT_READ_TIMEOUT_SECONDS = 3;

	/**
	 * CON-63: after a storefront read Smaily did not answer (a timeout, a
	 * network failure) or answered 5xx, no storefront request reads that
	 * Smaily account for this long, in seconds; the shopper is then not
	 * profiled. A finite TTL, so the transient is stored with autoload off.
	 */
	public const READ_PAUSE_TTL = 2 * MINUTE_IN_SECONDS;

	/** The pause transient's prefix; the account key completes it. */
	public const READ_PAUSE_PREFIX = 'smly_profiling_paused_';

	private RecEngineSettings $settings;

	/** @var callable(string):?SmailyClient */
	private $smaily_client_factory;

	private PrivacyRequests $privacy_requests;

	/** @var callable(string):string */
	private $account_for;

	/** @var callable(string):array<int, string> */
	private $other_accounts;

	/**
	 * @param callable(string):?SmailyClient               $smaily_client_factory The Smaily client of an account key, or null when the email side isn't configured.
	 * @param PrivacyRequests                              $privacy_requests      The queue of the engine's §10 opt-out and opt-in (CON-431).
	 * @param (callable(string):string)|null               $account_for           The account key a contact's address is kept in (CON-472); null: `default` for every contact.
	 * @param (callable(string):array<int, string>)|null $other_accounts        The other accounts that can keep a contact, by the account key (CON-480); null: none.
	 */
	public function __construct(
		RecEngineSettings $settings,
		callable $smaily_client_factory,
		PrivacyRequests $privacy_requests,
		?callable $account_for = null,
		?callable $other_accounts = null
	) {
		$this->settings              = $settings;
		$this->smaily_client_factory = $smaily_client_factory;
		$this->privacy_requests      = $privacy_requests;
		$this->account_for           = $account_for ?? static function (): string {
			return Credentials::DEFAULT_ACCOUNT_KEY;
		};
		$this->other_accounts        = $other_accounts ?? static function (): array {
			return array();
		};
	}

	/**
	 * The enforcement rule — pure, so it's unit-testable without I/O. OPT-OUT
	 * model (default-on): profile unless explicitly opted out. The only "do not
	 * profile" conditions are the general unsubscribe (the stronger signal) or an
	 * explicit profiling opt-out. A missing/unknown profiling field means
	 * default-on (the field marks an opt-out, not the default state). Values are
	 * Smaily strings ("0"/"1"), so the comparison is string-based.
	 */
	public static function is_allowed( ?string $is_unsubscribed, ?string $smaily_rec_profiling ): bool {
		if ( $is_unsubscribed === '1' ) {
			return false; // left marketing entirely → also stops profiling.
		}
		if ( $smaily_rec_profiling === '0' ) {
			return false; // explicit profiling opt-out.
		}
		return true; // default-on: '1', missing, or anything else → profile.
	}

	/**
	 * May this contact be profiled? Cached (daily TTL); a miss triggers a
	 * read-back. On a read error, `refresh()` no longer defaults straight to
	 * allowed — see `fallback_on_error()` for the serve-stale / durable-opt-out
	 * hardening (PRO-1194); a genuinely never-seen contact still fails open,
	 * consistent with the opt-out, default-on model (DECISIONS F3-31).
	 */
	public function may_profile( string $email ): bool {
		return $this->may_profile_in( $email, $this->account( $email ) );
	}

	private function may_profile_in( string $email, string $account ): bool {
		$cached = get_transient( self::cache_key( $email, $account ) );
		if ( $cached !== false ) {
			return $cached === '1';
		}
		return $this->refresh_in( $email, $account );
	}

	/**
	 * The gate for a shopper's own storefront request — the cards request
	 * and the browse relay (CON-63). As may_profile(), but its Smaily read waits at most
	 * STOREFRONT_READ_TIMEOUT_SECONDS, and when that read fails, or the
	 * account's reads are paused, the shopper is not profiled and nothing is
	 * stored: no guess in the daily cache, no last-known state.
	 */
	public function may_profile_on_storefront( string $email ): bool {
		$account = $this->account( $email );
		$cached  = get_transient( self::cache_key( $email, $account ) );
		if ( $cached !== false ) {
			return $cached === '1';
		}

		return $this->refresh_on_storefront( $email, $account ) ?? false;
	}

	/**
	 * Does the store already know this contact objected to profiling? Reads
	 * only what is stored here — the daily cache, the durable opt-out, the
	 * last fetched state — and never Smaily or the engine, so a shopper's
	 * request can ask it (the login, CON-268). False when nothing is known:
	 * the full gate (`may_profile()`) then decides where a remote read is
	 * allowed.
	 */
	public function known_opt_out( string $email ): bool {
		$account = $this->account( $email );
		$cached  = get_transient( self::cache_key( $email, $account ) );
		if ( $cached !== false ) {
			return $cached !== '1';
		}

		return $this->stored_preference( $email, $account ) === false;
	}

	/**
	 * Read the consent back from Smaily, remember the decision, and — if it
	 * resolves to "do not profile" — fire the engine opt-out. On a read error
	 * (or no Smaily client configured), falls through to `fallback_on_error()`
	 * instead of defaulting to allowed. Returns the decision.
	 */
	public function refresh( string $email ): bool {
		return $this->refresh_in( $email, $this->account( $email ) );
	}

	private function refresh_in( string $email, string $account ): bool {
		$client = $this->client( $account );

		if ( $client instanceof SmailyClient ) {
			try {
				return $this->read_back( $client, $email, $account, false );
			} catch ( \Throwable $e ) {
				// Fall through to the shared error/unconfigured fallback below.
			}
		}

		$allowed = $this->fallback_on_error( $email, $account );
		$this->cache( $email, $account, $allowed );
		return $allowed;
	}

	/**
	 * The storefront's read-back (CON-63): the short wait and the read
	 * pause. Null when Smaily could not be read or its reads are paused —
	 * then nothing is stored. A store with no Smaily client for the account
	 * has nothing to wait on and answers as refresh() does.
	 */
	private function refresh_on_storefront( string $email, string $account ): ?bool {
		$client = $this->client( $account );
		if ( ! $client instanceof SmailyClient ) {
			return $this->refresh_in( $email, $account );
		}

		try {
			return $this->read_back( $client, $email, $account, true );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Read the consent back from Smaily and remember the decision.
	 *
	 * @throws \Throwable When Smaily cannot be read.
	 */
	private function read_back( SmailyClient $client, string $email, string $account, bool $storefront ): bool {
		$consent    = $this->read_consent( $client, $account, $email, $storefront );
		$allowed    = self::is_allowed( $consent['is_unsubscribed'], $consent['smaily_rec_profiling'] )
			&& ( $consent['found'] || ! $this->objected_elsewhere( $email, $account, $storefront ) );
		$carried_at = null;
		if ( $allowed && $this->is_durably_opted_out( $email ) && ! $this->is_newer_opt_in( $email, $consent ) ) {
			// PRO-3191: a durable store-side opt-out holds until an
			// EXPLICIT opt-in ('1' here, or opt_in()). A contact with no
			// preference (or no contact at all) is not one — it is an
			// opt-out whose Smaily write never landed. PRO-3192: nor is
			// a '1' older than the opt-out, or one with no timestamp.
			$allowed   = false;
			$profiling = $consent['smaily_rec_profiling'] ?? '';
			if ( $consent['found'] && ( $profiling === '' || $profiling === '1' ) ) {
				// Carry the opt-out to the contact that lacks it or holds
				// the older answer. Never for a not-found contact: the
				// upsert would create one.
				$carried_at = $this->write( $email, $account, false, true );
			}
		}
		$this->remember( $email, $account, $allowed, $carried_at );
		if ( ! $allowed ) {
			$this->engine_opt_out( $email );
		}
		return $allowed;
	}

	/**
	 * One account's read of the contact. A storefront read (CON-63) is not
	 * made while the account's reads are paused, waits at most
	 * STOREFRONT_READ_TIMEOUT_SECONDS, and pauses the account's reads when
	 * Smaily does not answer it (pauses_storefront_reads()).
	 *
	 * @return array{found: bool, is_unsubscribed: ?string, smaily_rec_profiling: ?string, smaily_rec_profiling_ts: ?string}
	 *
	 * @throws \Throwable When the account cannot be read, or its reads are paused.
	 */
	private function read_consent( SmailyClient $client, string $account, string $email, bool $storefront ): array {
		if ( ! $storefront ) {
			return $client->get_contact_consent( $email );
		}

		$pause_key = self::READ_PAUSE_PREFIX . $account;
		if ( get_transient( $pause_key ) !== false ) {
			throw new \RuntimeException( 'Smaily reads are paused' );
		}

		try {
			return $client->get_contact_consent( $email, self::STOREFRONT_READ_TIMEOUT_SECONDS );
		} catch ( \Throwable $e ) {
			if ( self::pauses_storefront_reads( $e ) ) {
				\Smaily\Connect\Support\DebugLog::write( sprintf( '[smaily-connect profiling-consent] Smaily did not answer (%s) — no storefront reads of account %s for %d seconds', self::describe( $e ), $account, self::READ_PAUSE_TTL ) );
				set_transient( $pause_key, 1, self::READ_PAUSE_TTL );
			}
			throw $e;
		}
	}

	/**
	 * Does this failed read pause the storefront's reads (CON-63)? Only when
	 * Smaily gave no answer — a timeout, a network failure — or a 5xx. An
	 * answer (a 4xx, 429 included) is about this request, not Smaily's health.
	 */
	public static function pauses_storefront_reads( \Throwable $e ): bool {
		return $e instanceof SmailyApiException && ( 0 === $e->getCode() || $e->getCode() >= 500 );
	}

	/**
	 * CON-480: a contact the own account does not hold can be kept in
	 * another account — synced before CON-446, or its language changed.
	 * Did it object to profiling (or unsubscribe) in any of them? A read
	 * that fails throws, so the caller answers fallback_on_error() — or, on
	 * the storefront, nothing (CON-63).
	 *
	 * @throws \Throwable When another account cannot be read.
	 */
	private function objected_elsewhere( string $email, string $account, bool $storefront ): bool {
		foreach ( ( $this->other_accounts )( $account ) as $other ) {
			$client = ( $this->smaily_client_factory )( $other );
			if ( ! $client instanceof SmailyClient ) {
				throw new \RuntimeException( 'no Smaily client for another account' );
			}
			$consent = $this->read_consent( $client, $other, $email, $storefront );
			if ( $consent['found'] && ! self::is_allowed( $consent['is_unsubscribed'], $consent['smaily_rec_profiling'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * PRO-3192: does the contact carry an explicit opt-in ('1') made AFTER the
	 * durable opt-out? Only then does the read-back lift it. A '1' with no
	 * (parseable) timestamp counts as older; so does any '1' against an entry
	 * recorded before PRO-3192, whose moment is unknown (the safe reading).
	 * PRO-3434: parseable means the exact Z form the plugin writes, and not
	 * beyond the clock-skew allowance in the future — "tomorrow" or a
	 * far-future date also counts as older.
	 *
	 * @param array{found: bool, is_unsubscribed: ?string, smaily_rec_profiling: ?string, smaily_rec_profiling_ts: ?string} $consent
	 */
	private function is_newer_opt_in( string $email, array $consent ): bool {
		if ( $consent['smaily_rec_profiling'] !== '1' ) {
			return false;
		}
		$moment = $this->optout_moment( $email );
		if ( $moment === null ) {
			return false;
		}
		$given = IsoDate::parse_z( $consent['smaily_rec_profiling_ts'] ?? '' );
		return $given !== null && $given <= time() + self::CLOCK_SKEW_ALLOWANCE && $given > $moment;
	}

	/**
	 * Best available answer when a fresh read couldn't be completed. A
	 * durably known opt-out always wins (never re-allowed by an error);
	 * otherwise serve the last successfully fetched state (stale cache, no
	 * expiry); otherwise a genuinely never-seen contact fails open
	 * (DECISIONS F3-31 — the merchant's accepted residual risk).
	 */
	private function fallback_on_error( string $email, string $account ): bool {
		return $this->stored_preference( $email, $account ) ?? true;
	}

	/**
	 * The preference as far as it is actually KNOWN — for display only (the
	 * My Account section, PRO-2513). Null means nothing reliable is known:
	 * exactly the case where `may_profile()` fails open, and where the daily
	 * cache may hold that fail-open `true`, so the cache can't be trusted for
	 * display. A daily-cache miss reads back from Smaily the storefront's way
	 * (CON-63: the short wait, the read pause), since the dashboard renders
	 * while the shopper waits; a read that fails or is paused stores nothing
	 * and leaves what was known before.
	 */
	public function known_preference( string $email ): ?bool {
		$account = $this->account( $email );
		if ( get_transient( self::cache_key( $email, $account ) ) === false ) {
			$this->refresh_on_storefront( $email, $account );
		}
		return $this->stored_preference( $email, $account );
	}

	/**
	 * What we durably know without a fresh read: a durable opt-out, else the
	 * last successfully fetched (or WP-side set) state, else null.
	 */
	private function stored_preference( string $email, string $account ): ?bool {
		if ( $this->is_durably_opted_out( $email ) ) {
			return false;
		}

		$stale = get_transient( self::stale_cache_key( $email, $account ) );
		if ( $stale !== false ) {
			return $stale === '1';
		}

		return null;
	}

	/**
	 * WP-side opt-out: write `smaily_rec_profiling = 0` + the timestamp to the
	 * Smaily contact (when Smaily has one, PRO-3627), update the cache immediately, and opt the customer out of the engine. The
	 * working opt-out path the opt-out model requires (transparency + a real way
	 * to say no).
	 */
	public function opt_out( string $email ): void {
		$account = $this->account( $email );
		$this->remember( $email, $account, false, $this->write( $email, $account, false ) );
		$this->engine_opt_out( $email );
	}

	/** WP-side opt back in: write `1` + timestamp (to an existing contact only), cache, re-include in the engine. */
	public function opt_in( string $email ): void {
		$account = $this->account( $email );
		$this->write( $email, $account, true );
		$this->remember( $email, $account, true );
		$this->engine_opt_in( $email );
	}

	/**
	 * Returns the moment stamped on the write (also when no write happened),
	 * so the caller records the same moment Smaily was sent.
	 *
	 * The choice goes only to a contact Smaily already has (PRO-3627): the
	 * write is an upsert, and Smaily creates a contact sent without a status
	 * as SUBSCRIBED — so writing a choice for an address Smaily does not have
	 * would subscribe someone who never subscribed. Unless the caller has just
	 * read the contact (`$contact_known`), Smaily is asked first; a contact it
	 * does not have keeps the choice store-side only, and a read that fails
	 * writes nothing.
	 */
	private function write( string $email, string $account, bool $may_profile, bool $contact_known = false ): int {
		$now    = time();
		$client = $this->client( $account );
		if ( ! $client instanceof SmailyClient ) {
			return $now;
		}
		try {
			if ( $contact_known || $client->has_contact( $email ) ) {
				$client->write_profiling_consent( $email, $may_profile, IsoDate::to_z( $now ) );
			}
		} catch ( \Throwable $e ) {
			// A failed read or write is non-fatal here; the cache still
			// reflects the WP intent, and the next read-back reconciles
			// against Smaily.
			\Smaily\Connect\Support\DebugLog::write( '[smaily-connect profiling-consent] write failed: ' . self::describe( $e ) );
		}
		return $now;
	}

	private function engine_opt_out( string $email ): void {
		if ( ! $this->settings->is_connected() ) {
			return;
		}
		$this->privacy_requests->queue_opt_out(
			$email,
			array(
				'opt_out'      => true,
				'reason'       => 'profiling_consent',
				'opted_out_at' => IsoDate::to_z( time() ),
			)
		);
	}

	private function engine_opt_in( string $email ): void {
		if ( ! $this->settings->is_connected() ) {
			return;
		}
		$this->privacy_requests->queue_opt_out(
			$email,
			array(
				'opt_out' => false,
				'reason'  => 'profiling_consent',
			)
		);
	}

	/**
	 * Record a definitively known decision (a successful read-back, or a
	 * WP-side opt-out/opt-in) across all three storage layers: the fresh
	 * daily-TTL cache, the no-expiry stale cache, and the durable opt-out
	 * registry (added/removed as appropriate). `$optout_moment` is set when
	 * the store itself makes the opt-out (PRO-3192).
	 */
	private function remember( string $email, string $account, bool $allowed, ?int $optout_moment = null ): void {
		$this->cache( $email, $account, $allowed );
		set_transient( self::stale_cache_key( $email, $account ), $allowed ? '1' : '0', self::STALE_CACHE_TTL );
		$this->remember_optout( $email, $allowed, $optout_moment );
	}

	private function cache( string $email, string $account, bool $allowed ): void {
		set_transient( self::cache_key( $email, $account ), $allowed ? '1' : '0', self::CACHE_TTL );
	}

	/**
	 * The Smaily client of an account, or null — also when it cannot be
	 * built (CON-475): a finished setup whose account's saved credentials
	 * are incomplete makes the factory throw, and that answers as no client
	 * does, never as an error in the shopper's request.
	 */
	private function client( string $account ): ?SmailyClient {
		try {
			return ( $this->smaily_client_factory )( $account );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/** The account the contact of this address is kept in (CON-472). */
	private function account( string $email ): string {
		return ( $this->account_for )( $email );
	}

	/**
	 * Durable opt-out registry (autoload=false option, keyed by hashed email —
	 * stores only opt-outs, so it stays bounded to the merchant's actual
	 * opt-out count, not the whole contact base). Only an explicit opt-in
	 * removes the entry — a read-back of `smaily_rec_profiling = 1` made after
	 * the opt-out, or a WP-side opt_in() (PRO-3191/PRO-3192); a contact with no
	 * preference never does.
	 *
	 * The value is the opt-out's moment (PRO-3192): the Unix time the store
	 * made it (My Account, or carrying it to the contact), `0` for an entry
	 * that only mirrors a Smaily read-back (any timestamped '1' is newer), or
	 * `true` for an entry recorded before PRO-3192 (moment unknown).
	 */
	private function remember_optout( string $email, bool $allowed, ?int $moment ): void {
		$key       = self::email_hash( $email );
		$optouts   = (array) get_option( self::OPTION_OPTOUTS, array() );
		$has_entry = isset( $optouts[ $key ] );

		if ( $allowed && $has_entry ) {
			unset( $optouts[ $key ] );
		} elseif ( ! $allowed && ( $moment !== null || ! $has_entry ) ) {
			$optouts[ $key ] = $moment ?? 0;
		} else {
			return; // already in the right state — no write.
		}

		update_option( self::OPTION_OPTOUTS, $optouts, false );
	}

	private function is_durably_opted_out( string $email ): bool {
		return $this->optout_entry( $email ) !== null;
	}

	/** The durable opt-out's recorded moment; null when absent or unknown. */
	private function optout_moment( string $email ): ?int {
		$moment = $this->optout_entry( $email );
		return is_int( $moment ) ? $moment : null;
	}

	/**
	 * The raw durable opt-out entry (an int moment, or `true` for a
	 * pre-PRO-3192 entry); null when the contact has none.
	 *
	 * @return int|bool|null
	 */
	private function optout_entry( string $email ) {
		$optouts = (array) get_option( self::OPTION_OPTOUTS, array() );
		return $optouts[ self::email_hash( $email ) ] ?? null;
	}

	/**
	 * A failed call for the debug log, without the remote message, which can
	 * name the contact (CON-277): the engine's HTTP status and error code,
	 * else the error type, its code and where it was thrown.
	 */
	private static function describe( \Throwable $e ): string {
		return $e instanceof ApiException ? $e->summary() : \Smaily\Connect\Support\DebugLog::where_with_code( $e );
	}

	private static function email_hash( string $email ): string {
		return md5( strtolower( trim( $email ) ) );
	}

	private static function cache_key( string $email, string $account ): string {
		return self::CACHE_PREFIX . self::entry_hash( $email, $account );
	}

	private static function stale_cache_key( string $email, string $account ): string {
		return self::STALE_CACHE_PREFIX . self::entry_hash( $email, $account );
	}

	/**
	 * The caches' key part: the address alone for the `default` account —
	 * as before CON-472, so no cached answer is lost — else the account too.
	 */
	private static function entry_hash( string $email, string $account ): string {
		$hash = self::email_hash( $email );
		return $account === Credentials::DEFAULT_ACCOUNT_KEY ? $hash : md5( $account . ':' . $hash );
	}
}
