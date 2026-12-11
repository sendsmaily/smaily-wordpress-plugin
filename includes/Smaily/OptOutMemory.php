<?php
/**
 * The store remembers an unsubscribe or a delete made in Smaily (CON-520).
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

/**
 * Smaily keeps an existing contact's status when the store sends the
 * contact without one, but it creates a missing contact as SUBSCRIBED. So a
 * person who unsubscribed in Smaily and was then deleted there came back as
 * subscribed with the next refresh, account change or order of the store.
 *
 * The sync-back (ContactReconciler, every 15 minutes, every mode) records
 * each `optout`, `delete` and `complaint` it reads from Smaily's action log
 * here: on the WP user with that address (user meta USER_META), else under
 * a keyed hash of the address in one non-autoloaded option (OPTION) — never
 * the address itself. A contact sync of a remembered address goes to
 * Smaily only when it unsubscribes the contact (`is_unsubscribed` 1):
 * holds_back() is the one rule the Flusher and the contact import ask.
 *
 * The person's own new consent forgets it: an opt-in in the store — the
 * checkout, registration or My Account box, or a newsletter form
 * (HookHandler) — or an `optin` in Smaily's action log. A staff edit or an
 * import does not. The personal-data eraser removes the dated record and
 * keeps only the keyed hash of the address, without a date, in a
 * suppression list (OPTION_SUPPRESSED), so the store still never creates or
 * subscribes the address; the same new consent clears that too. The
 * exporter lists both (GdprHandler).
 */
final class OptOutMemory {

	/** The WP user's record: the Unix time the store read the unsubscribe or delete. */
	public const USER_META = '_smaily_opted_out_at';

	/** The addresses without a WP user: keyed hash => Unix time. Autoload off. */
	public const OPTION = 'smly_plus_smaily_opt_outs';

	/** The suppression list an erasure leaves: keyed hash => true, nothing else. Autoload off. */
	public const OPTION_SUPPRESSED = 'smly_plus_smaily_suppressed';

	/** The skip reason of a contact sync held back (the Event Log words it). */
	public const REASON = 'smaily_opt_out';

	/**
	 * Record what Smaily's action log said last of each address — one write
	 * per option for all of them.
	 *
	 * @param array<string, bool> $latest Address => true to remember (an
	 *                                    unsubscribe, delete or complaint),
	 *                                    false to forget (an opt-in).
	 */
	public static function record( array $latest ): void {
		$map        = self::map( self::OPTION );
		$suppressed = self::map( self::OPTION_SUPPRESSED );
		$before     = array( $map, $suppressed );
		$now        = time();

		foreach ( $latest as $email => $remember ) {
			$email = (string) $email;
			$key   = self::key( $email );
			$user  = get_user_by( 'email', $email );
			$id    = $user instanceof \WP_User ? (int) $user->ID : 0;

			if ( ! $remember ) {
				unset( $map[ $key ], $suppressed[ $key ] );
				self::delete_user_record( $id );
				continue;
			}

			if ( $id > 0 ) {
				if ( (string) get_user_meta( $id, self::USER_META, true ) === '' ) {
					update_user_meta( $id, self::USER_META, $now );
				}
			} elseif ( ! isset( $map[ $key ] ) ) {
				$map[ $key ] = $now;
			}
		}

		self::save( self::OPTION, $map, $before[0] );
		self::save( self::OPTION_SUPPRESSED, $suppressed, $before[1] );
	}

	/**
	 * The person's own new consent in the store: forget the address and the
	 * user — the address's record and suppression entry, the WP user with
	 * the address, and user $user_id (0: none).
	 *
	 * @return bool Whether anything was remembered.
	 */
	public static function forget( string $email, int $user_id = 0 ): bool {
		$forgot     = self::forget_dated( $email, $user_id );
		$suppressed = self::map( self::OPTION_SUPPRESSED );
		$key        = self::key( $email );
		if ( isset( $suppressed[ $key ] ) ) {
			unset( $suppressed[ $key ] );
			update_option( self::OPTION_SUPPRESSED, $suppressed, false );
			$forgot = true;
		}

		return $forgot;
	}

	/**
	 * A personal-data erasure: remove the dated record (the address's and
	 * the users' as forget() finds them) and keep only the keyed hash of the
	 * address in the suppression list.
	 *
	 * @return bool Whether a dated record was removed.
	 */
	public static function erase( string $email, int $user_id = 0 ): bool {
		if ( ! self::forget_dated( $email, $user_id ) ) {
			return false;
		}

		$suppressed = self::map( self::OPTION_SUPPRESSED );

		$suppressed[ self::key( $email ) ] = true;
		update_option( self::OPTION_SUPPRESSED, $suppressed, false );

		return true;
	}

	/** When the store read the unsubscribe or delete of this address; 0 when it remembers none. */
	public static function remembered_at( string $email ): int {
		if ( $email === '' ) {
			return 0;
		}

		$map = self::map( self::OPTION );
		$key = self::key( $email );
		if ( isset( $map[ $key ] ) ) {
			return (int) $map[ $key ];
		}

		$user = get_user_by( 'email', $email );

		return $user instanceof \WP_User ? (int) get_user_meta( (int) $user->ID, self::USER_META, true ) : 0;
	}

	/** Whether an erasure left the address on the suppression list. */
	public static function suppressed( string $email ): bool {
		return $email !== '' && isset( self::map( self::OPTION_SUPPRESSED )[ self::key( $email ) ] );
	}

	/** Whether the store keeps this address out of Smaily: a record, or the suppression list. */
	public static function remembers( string $email ): bool {
		return self::remembered_at( $email ) > 0 || self::suppressed( $email );
	}

	/**
	 * Whether this contact sync must not go to Smaily: the address is
	 * remembered and the row does not unsubscribe it.
	 *
	 * @param array<string, mixed> $payload A `contact.sync` payload, or the contact import's row.
	 */
	public static function holds_back( array $payload ): bool {
		if ( isset( $payload['is_unsubscribed'] ) && (int) $payload['is_unsubscribed'] === 1 ) {
			return false;
		}

		return self::remembers( is_string( $payload['email'] ?? null ) ? $payload['email'] : '' );
	}

	/**
	 * Remove the dated record: the address's entry, and the user meta of the
	 * WP user with the address and of user $user_id.
	 *
	 * @return bool Whether there was one.
	 */
	private static function forget_dated( string $email, int $user_id ): bool {
		$forgot = false;

		$map = self::map( self::OPTION );
		$key = self::key( $email );
		if ( isset( $map[ $key ] ) ) {
			unset( $map[ $key ] );
			update_option( self::OPTION, $map, false );
			$forgot = true;
		}

		$user = $email !== '' ? get_user_by( 'email', $email ) : false;
		foreach ( array_unique( array( $user_id, $user instanceof \WP_User ? (int) $user->ID : 0 ) ) as $id ) {
			if ( self::delete_user_record( $id ) ) {
				$forgot = true;
			}
		}

		return $forgot;
	}

	private static function delete_user_record( int $user_id ): bool {
		if ( $user_id <= 0 || (string) get_user_meta( $user_id, self::USER_META, true ) === '' ) {
			return false;
		}

		delete_user_meta( $user_id, self::USER_META );

		return true;
	}

	/**
	 * @return array<string, int|bool>
	 */
	private static function map( string $option ): array {
		$map = get_option( $option, array() );

		return is_array( $map ) ? $map : array();
	}

	/**
	 * @param array<string, int|bool> $map
	 * @param array<string, int|bool> $before
	 */
	private static function save( string $option, array $map, array $before ): void {
		if ( $map !== $before ) {
			update_option( $option, $map, false );
		}
	}

	/** A keyed hash of the address, so neither option ever holds it in clear. */
	private static function key( string $email ): string {
		return md5( wp_hash( strtolower( trim( $email ) ) ) );
	}
}
