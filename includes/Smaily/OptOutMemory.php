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
 * Only the person's own opt-in in the store — the checkout, registration or
 * My Account box, or a newsletter form — forgets it (HookHandler). A staff
 * edit, an import or an `optin` in Smaily does not. The personal-data
 * eraser forgets it, and the exporter lists it (GdprHandler).
 */
final class OptOutMemory {

	/** The WP user's record: the Unix time the store read the unsubscribe or delete. */
	public const USER_META = '_smaily_opted_out_at';

	/** The addresses without a WP user: keyed hash => Unix time. Autoload off. */
	public const OPTION = 'smly_plus_smaily_opt_outs';

	/** The skip reason of a contact sync held back (the Event Log words it). */
	public const REASON = 'smaily_opt_out';

	/**
	 * Remember these addresses — one option write for all of them.
	 *
	 * @param array<int, string> $emails
	 */
	public static function remember( array $emails ): void {
		$map     = self::map();
		$changed = false;
		$now     = time();

		foreach ( $emails as $email ) {
			$user = get_user_by( 'email', $email );
			if ( $user instanceof \WP_User ) {
				if ( (string) get_user_meta( (int) $user->ID, self::USER_META, true ) === '' ) {
					update_user_meta( (int) $user->ID, self::USER_META, $now );
				}
				continue;
			}

			$key = self::key( $email );
			if ( ! isset( $map[ $key ] ) ) {
				$map[ $key ] = $now;
				$changed     = true;
			}
		}

		if ( $changed ) {
			update_option( self::OPTION, $map, false );
		}
	}

	/**
	 * Forget the address and the user: the address's own record, the WP
	 * user with the address, and user $user_id (0: none).
	 *
	 * @return bool Whether anything was remembered.
	 */
	public static function forget( string $email, int $user_id = 0 ): bool {
		$forgot = false;

		$map = self::map();
		$key = self::key( $email );
		if ( isset( $map[ $key ] ) ) {
			unset( $map[ $key ] );
			update_option( self::OPTION, $map, false );
			$forgot = true;
		}

		$user = $email !== '' ? get_user_by( 'email', $email ) : false;
		foreach ( array_unique( array( $user_id, $user instanceof \WP_User ? (int) $user->ID : 0 ) ) as $id ) {
			if ( $id > 0 && (string) get_user_meta( $id, self::USER_META, true ) !== '' ) {
				delete_user_meta( $id, self::USER_META );
				$forgot = true;
			}
		}

		return $forgot;
	}

	/** When the store read the unsubscribe or delete of this address; 0 when it remembers none. */
	public static function remembered_at( string $email ): int {
		if ( $email === '' ) {
			return 0;
		}

		$map = self::map();
		$key = self::key( $email );
		if ( isset( $map[ $key ] ) ) {
			return (int) $map[ $key ];
		}

		$user = get_user_by( 'email', $email );

		return $user instanceof \WP_User ? (int) get_user_meta( (int) $user->ID, self::USER_META, true ) : 0;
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

		return self::remembered_at( is_string( $payload['email'] ?? null ) ? $payload['email'] : '' ) > 0;
	}

	/**
	 * @return array<string, int>
	 */
	private static function map(): array {
		$map = get_option( self::OPTION, array() );

		return is_array( $map ) ? $map : array();
	}

	/** A keyed hash of the address, so the option never holds it in clear. */
	private static function key( string $email ): string {
		return md5( wp_hash( strtolower( trim( $email ) ) ) );
	}
}
