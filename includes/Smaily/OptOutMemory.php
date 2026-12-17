<?php
/**
 * The store remembers an unsubscribe or a delete made in Smaily (CON-520).
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Migration\OptOutTableMove;

/**
 * Smaily keeps an existing contact's status when the store sends the
 * contact without one, but it creates a missing contact as SUBSCRIBED. So a
 * person who unsubscribed in Smaily and was then deleted there came back as
 * subscribed with the next refresh, account change or order of the store.
 *
 * The sync-back (ContactReconciler, every 15 minutes, every mode) records
 * each `optout`, `delete` and `complaint` it reads from Smaily's action log
 * here: on the WP user with that address (user meta USER_META), else under
 * a keyed hash of the address — never the address itself — in the table
 * `smly_plus_opt_out` (OptOutStore, migration 015, CON-523): one row per
 * address, so a record writes one row and a check reads one row. A
 * contact sync of a remembered address goes to Smaily only when it
 * unsubscribes the contact (`is_unsubscribed` 1): holds_back() is the one
 * rule the Flusher and the contact import ask. The same record deletes the
 * address's open back-in-stock requests as a guest (StockAlertGuests,
 * CON-515).
 *
 * The person's own new consent forgets it: an opt-in in the store — the
 * checkout, registration or My Account box, or a newsletter form
 * (HookHandler) — or an `optin` in Smaily's action log. A staff edit or an
 * import does not. The personal-data eraser removes the dated record and
 * keeps only the keyed hash of the address, without a date, on a
 * suppression list (the row's `suppressed` flag), so the store still never
 * creates or subscribes the address; the same new consent clears that too.
 * The exporter lists both (GdprHandler).
 *
 * A customer's record outlives the account's address (pre-3.31.0 audit
 * L3): when the WP user is deleted, or its email changes, the address the
 * record was read for stays held back under its keyed hash —
 * on_user_deleted() and on_profile_update(), bound in Bootstrap. The same
 * new consent clears it; the exporter and the eraser find it by address.
 *
 * Until the update has created the table (OptOutStore::ready()) the
 * CON-520 options OPTION and OPTION_SUPPRESSED are read and written as
 * before. Once it has, writes go to the table; forget(), erase() and an
 * opt-in in record() also take the hash out of an option migration 016 has
 * not copied yet, and the reads still look in the options until 016 has
 * run to the end (options_gone()).
 */
final class OptOutMemory {

	/** The WP user's record: the Unix time the store read the unsubscribe or delete. */
	public const USER_META = '_smaily_opted_out_at';

	/** Before migration 015 (CON-523): the addresses without a WP user, keyed hash => Unix time. Autoload off. */
	public const OPTION = 'smly_plus_smaily_opt_outs';

	/** Before migration 015 (CON-523): the suppression list an erasure leaves, keyed hash => true. Autoload off. */
	public const OPTION_SUPPRESSED = 'smly_plus_smaily_suppressed';

	/** The skip reason of a contact sync held back (the Event Log words it). */
	public const REASON = 'smaily_opt_out';

	/** Whether options_gone() found the options gone in this request; only a yes is remembered. */
	private static bool $options_gone = false;

	/**
	 * Record what Smaily's action log said last of each address — batched
	 * statements for all of them: the forgotten rows deleted, the remembered
	 * ones added, an existing row keeping its date.
	 *
	 * @param array<string, bool> $latest Address => true to remember (an
	 *                                    unsubscribe, delete or complaint),
	 *                                    false to forget (an opt-in).
	 */
	public static function record( array $latest ): void {
		$now      = time();
		$forget   = array();
		$remember = array();

		foreach ( $latest as $email => $remember_it ) {
			$email = (string) $email;
			$key   = self::key( $email );
			$user  = get_user_by( 'email', $email );
			$id    = $user instanceof \WP_User ? (int) $user->ID : 0;

			if ( ! $remember_it ) {
				$forget[ $key ] = true;
				unset( $remember[ $key ] );
				self::delete_user_record( $id );
				continue;
			}

			if ( $id > 0 ) {
				if ( (string) get_user_meta( $id, self::USER_META, true ) === '' ) {
					update_user_meta( $id, self::USER_META, $now );
				}
			} elseif ( ! isset( $remember[ $key ] ) ) {
				$remember[ $key ] = array( $now, false );
			}
		}
		$forget = array_keys( $forget );

		// The store keeps a guest's back-in-stock request only for an address
		// Smaily holds as subscribed (CON-515, 3.33.0 audit L2).
		$opted_out = array_map( 'strval', array_keys( array_filter( $latest ) ) );
		$guests    = $opted_out !== array() ? StockAlertGuests::when_ready() : null;
		if ( $guests !== null ) {
			$guests->delete_open_for_addresses( $opted_out );
		}

		// The deletes run before the inserts: an address forgotten and then
		// remembered in one call ends remembered without its suppression flag.
		if ( OptOutStore::ready() ) {
			if ( $forget !== array() ) {
				OptOutStore::delete( $forget );
				self::drop_from_option( self::OPTION, $forget );
				self::drop_from_option( self::OPTION_SUPPRESSED, $forget );
			}
			if ( $remember !== array() ) {
				OptOutStore::upsert( $remember );
			}
			return;
		}

		$map               = self::map( self::OPTION );
		$suppressed        = self::map( self::OPTION_SUPPRESSED );
		$before_map        = $map;
		$before_suppressed = $suppressed;
		foreach ( $forget as $key ) {
			unset( $map[ $key ], $suppressed[ $key ] );
		}
		foreach ( $remember as $key => $row ) {
			if ( ! isset( $map[ $key ] ) ) {
				$map[ $key ] = $row[0];
			}
		}
		self::save( self::OPTION, $map, $before_map );
		self::save( self::OPTION_SUPPRESSED, $suppressed, $before_suppressed );
	}

	/**
	 * The person's own new consent in the store: forget the address and the
	 * user — the address's record and suppression entry, the WP user with
	 * the address, and user $user_id (0: none).
	 *
	 * @return bool Whether anything was remembered.
	 */
	public static function forget( string $email, int $user_id = 0 ): bool {
		$key = self::key( $email );

		// Every call runs: none may be skipped by a short-circuit.
		$forgot = OptOutStore::ready() && OptOutStore::delete( array( $key ) ) > 0;
		$dated  = self::drop_from_option( self::OPTION, array( $key ) );
		$listed = self::drop_from_option( self::OPTION_SUPPRESSED, array( $key ) );
		$users  = self::forget_users( $email, $user_id );

		return $forgot || $dated || $listed || $users;
	}

	/**
	 * A personal-data erasure: remove the dated record (the address's and
	 * the users' as forget() finds them) and keep only the keyed hash of the
	 * address in the suppression list.
	 *
	 * @return bool Whether a dated record was removed.
	 *
	 * @throws OptOutReadException When the table cannot be read — before
	 *                             anything changes (CON-529): the eraser
	 *                             reports the record retained, and a
	 *                             rerun of the erasure removes it.
	 */
	public static function erase( string $email, int $user_id = 0 ): bool {
		$key   = self::key( $email );
		$ready = OptOutStore::ready();
		$row   = $ready ? OptOutStore::row( $key ) : null;
		if ( $row === false ) {
			throw new OptOutReadException();
		}

		// Every call runs: none may be skipped by a short-circuit.
		$in_row    = is_array( $row ) && $row['opted_out_at'] > 0;
		$in_option = self::drop_from_option( self::OPTION, array( $key ) );
		$users     = self::forget_users( $email, $user_id );
		$dated     = $in_row || $in_option || $users;

		if ( $ready ) {
			$listed = self::drop_from_option( self::OPTION_SUPPRESSED, array( $key ) );
			if ( $dated || $listed ) {
				OptOutStore::suppress( $key );
			}

			return $dated;
		}

		if ( $dated ) {
			$suppressed         = self::map( self::OPTION_SUPPRESSED );
			$before_suppressed  = $suppressed;
			$suppressed[ $key ] = true;
			self::save( self::OPTION_SUPPRESSED, $suppressed, $before_suppressed );
		}

		return $dated;
	}

	/**
	 * When the store read the unsubscribe or delete of this address; 0 when it remembers none.
	 *
	 * @throws OptOutReadException When the table cannot be read (CON-529).
	 */
	public static function remembered_at( string $email ): int {
		if ( $email === '' ) {
			return 0;
		}
		$key = self::key( $email );

		return self::dated( $email, $key, self::row( $key ) );
	}

	/**
	 * Whether an erasure left the address on the suppression list.
	 *
	 * @throws OptOutReadException When the table cannot be read (CON-529).
	 */
	public static function suppressed( string $email ): bool {
		if ( $email === '' ) {
			return false;
		}
		$key = self::key( $email );

		return self::listed( $key, self::row( $key ) );
	}

	/**
	 * Whether the store keeps this address out of Smaily: a record, or the
	 * suppression list. On the table, one primary-key read answers both.
	 *
	 * @throws OptOutReadException When the table cannot be read — never "not
	 *                             remembered" (3.32.0 audit L2): the caller
	 *                             sends nothing now and tries again later.
	 */
	public static function remembers( string $email ): bool {
		if ( $email === '' ) {
			return false;
		}

		$key = self::key( $email );
		$row = OptOutStore::ready() ? OptOutStore::row( $key ) : null;
		if ( $row === false ) {
			throw new OptOutReadException();
		}
		if ( $row !== null && ( $row['opted_out_at'] > 0 || $row['suppressed'] ) ) {
			return true;
		}

		return self::dated( $email, $key, $row ) > 0 || self::listed( $key, $row );
	}

	/**
	 * Whether this contact sync must not go to Smaily: the address is
	 * remembered and the row does not unsubscribe it.
	 *
	 * @param array<string, mixed> $payload A `contact.sync` payload, or the contact import's row.
	 *
	 * @throws OptOutReadException When the table cannot be read (remembers()).
	 */
	public static function holds_back( array $payload ): bool {
		if ( isset( $payload['is_unsubscribed'] ) && (int) $payload['is_unsubscribed'] === 1 ) {
			return false;
		}

		return self::remembers( is_string( $payload['email'] ?? null ) ? $payload['email'] : '' );
	}

	/**
	 * `delete_user` / `wpmu_delete_user`: a deleted WP user's record stays
	 * with its address, under the keyed hash, so the address is still held
	 * back (pre-3.31.0 audit L3). Nothing without a record — an erasure has
	 * already moved it to the suppression list.
	 *
	 * @param int|string $user_id
	 */
	public static function on_user_deleted( $user_id ): void {
		$user = get_userdata( (int) $user_id );
		if ( $user instanceof \WP_User ) {
			self::hold_address( (string) $user->user_email, self::user_record( (int) $user->ID ) );
		}
	}

	/**
	 * `profile_update`: when a WP user with a record changes its email, the
	 * OLD address stays held back under the keyed hash; the record stays on
	 * the user, as before (pre-3.31.0 audit L3).
	 *
	 * @param int|string $user_id
	 * @param mixed      $old_user_data The user before the update.
	 */
	public static function on_profile_update( $user_id, $old_user_data = null ): void {
		if ( ! $old_user_data instanceof \WP_User ) {
			return;
		}
		$user = get_userdata( (int) $user_id );
		$old  = (string) $old_user_data->user_email;
		if ( ! $user instanceof \WP_User || strtolower( trim( $old ) ) === strtolower( trim( (string) $user->user_email ) ) ) {
			return;
		}
		self::hold_address( $old, self::user_record( (int) $user->ID ) );
	}

	/** The time the WP user's record holds; 0 when it has none. */
	private static function user_record( int $user_id ): int {
		return $user_id > 0 ? (int) get_user_meta( $user_id, self::USER_META, true ) : 0;
	}

	/** Keep $email held back under its keyed hash, dated $at (an existing entry keeps its date). */
	private static function hold_address( string $email, int $at ): void {
		if ( $at <= 0 || trim( $email ) === '' ) {
			return;
		}
		if ( OptOutStore::ready() ) {
			OptOutStore::upsert( array( self::key( $email ) => array( $at, false ) ) );
			return;
		}
		$map        = self::map( self::OPTION );
		$before_map = $map;
		$key        = self::key( $email );
		if ( ! isset( $map[ $key ] ) ) {
			$map[ $key ] = $at;
		}
		self::save( self::OPTION, $map, $before_map );
	}

	/**
	 * Remove the user meta of the WP user with the address and of user $user_id.
	 *
	 * @return bool Whether there was one.
	 */
	private static function forget_users( string $email, int $user_id ): bool {
		$forgot = false;
		$user   = $email !== '' ? get_user_by( 'email', $email ) : false;
		foreach ( array_unique( array( $user_id, $user instanceof \WP_User ? (int) $user->ID : 0 ) ) as $id ) {
			if ( self::delete_user_record( $id ) ) {
				$forgot = true;
			}
		}

		return $forgot;
	}

	/**
	 * The address's dated record: its row's date, else its entry under $key
	 * in OPTION while that may exist, else the WP user's with the address;
	 * 0 when none.
	 *
	 * @param array{opted_out_at: int, suppressed: bool}|null $row
	 */
	private static function dated( string $email, string $key, ?array $row ): int {
		if ( $row !== null && $row['opted_out_at'] > 0 ) {
			return $row['opted_out_at'];
		}

		if ( ! self::options_gone() ) {
			$map = self::map( self::OPTION );
			if ( isset( $map[ $key ] ) ) {
				return (int) $map[ $key ];
			}
		}

		$user = get_user_by( 'email', $email );

		return $user instanceof \WP_User ? (int) get_user_meta( (int) $user->ID, self::USER_META, true ) : 0;
	}

	private static function delete_user_record( int $user_id ): bool {
		if ( $user_id <= 0 || (string) get_user_meta( $user_id, self::USER_META, true ) === '' ) {
			return false;
		}

		delete_user_meta( $user_id, self::USER_META );

		return true;
	}

	/**
	 * Whether the address is on the suppression list: its row's flag, else
	 * OPTION_SUPPRESSED while that may exist.
	 *
	 * @param array{opted_out_at: int, suppressed: bool}|null $row
	 */
	private static function listed( string $key, ?array $row ): bool {
		if ( $row !== null && $row['suppressed'] ) {
			return true;
		}

		return ! self::options_gone() && isset( self::map( self::OPTION_SUPPRESSED )[ $key ] );
	}

	/**
	 * The address's row in the table; null before the table is ready, or
	 * when it has none.
	 *
	 * @return array{opted_out_at: int, suppressed: bool}|null
	 *
	 * @throws OptOutReadException When the table cannot be read — never "no
	 *                             row": the exporter reports it (CON-529).
	 */
	private static function row( string $key ): ?array {
		$row = OptOutStore::ready() ? OptOutStore::row( $key ) : null;
		if ( $row === false ) {
			throw new OptOutReadException();
		}

		return $row;
	}

	/**
	 * Take these hashes out of an option migration 016 has not copied yet.
	 *
	 * @param string[] $keys
	 *
	 * @return bool Whether one was there.
	 */
	private static function drop_from_option( string $option, array $keys ): bool {
		if ( self::options_gone() ) {
			return false;
		}
		$map    = self::map( $option );
		$before = $map;
		foreach ( $keys as $key ) {
			unset( $map[ $key ] );
		}
		self::save( $option, $map, $before );

		return $map !== $before;
	}

	/**
	 * Whether migration 016 has run to the end on the table, so the CON-520
	 * options are gone and nothing need read them: the table is ready and
	 * Migrator records 016 applied, not deferred. Remembered for the
	 * request once true (forget_options_check() clears it).
	 */
	private static function options_gone(): bool {
		if ( ! self::$options_gone ) {
			self::$options_gone = OptOutStore::ready() && Migrator::applied( OptOutTableMove::VERSION );
		}

		return self::$options_gone;
	}

	/** Ask options_gone() again on the next call — in tests that put the options back. */
	public static function forget_options_check(): void {
		self::$options_gone = false;
	}

	/**
	 * One of the two CON-520 options as an array (empty when absent or not
	 * an array); its entries are not checked.
	 *
	 * @internal For this class and migration 016 (Migration\OptOutTableMove).
	 *
	 * @return array<string, int|bool>
	 */
	public static function map( string $option ): array {
		$map = get_option( $option, array() );

		return is_array( $map ) ? $map : array();
	}

	/**
	 * The one write of both options: non-autoloaded, and only on a change.
	 *
	 * @param array<string, int|bool> $map
	 * @param array<string, int|bool> $before
	 */
	private static function save( string $option, array $map, array $before ): void {
		if ( $map !== $before ) {
			update_option( $option, $map, false );
		}
	}

	/**
	 * A keyed hash of the address, so neither option ever holds it in clear.
	 */
	private static function key( string $email ): string {
		return md5( wp_hash( strtolower( trim( $email ) ) ) );
	}
}
