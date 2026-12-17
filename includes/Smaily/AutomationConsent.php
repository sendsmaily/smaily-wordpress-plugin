<?php
/**
 * Whether a marketing automation may go to a contact under the
 * contact-sync mode (CON-196, CON-386).
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

/**
 * Smaily creates an address an automation is triggered for as a subscribed
 * contact, so an automation that can reach a shopper who never subscribed —
 * the abandoned-cart reminder (CON-196) and the first-order email (CON-386)
 * — goes out only where that is the shopper's consent or the store's lawful
 * basis:
 *
 *   - Smaily has the contact as unsubscribed, or the store remembers an
 *     unsubscribe or delete of it in Smaily, or keeps it on its
 *     suppression list after an erasure (OptOutMemory, CON-520 — a deleted
 *     contact reads as not found) → never, in any mode;
 *   - legitimate interest ("All customers") → otherwise always;
 *   - consent / checkout opt-in → only with the shopper's consent: the
 *     store's record (`user_newsletter`, consent mode only — checkout-only
 *     keeps none for an account), the newsletter box ticked at the checkout
 *     the row came from, or a subscribed Smaily contact.
 *
 * The consent inputs ride the queue payload at the top level (`user_id`,
 * `newsletter_optin`); the store record and Smaily are read at send time.
 * The contact is read from the account contact sync keeps it in —
 * ContactAccount, the account of its language in the account-per-language
 * mode, else "default" (CON-446). When that account does not hold the
 * contact, an unsubscribe in another account of the store counts too
 * (UnsubscribeCarryOver, CON-482). Independent of the "Sync contacts to
 * Smaily" switch (PRO-1742).
 *
 * The one rule both flushers ask — never copy it. The store's own
 * back-in-stock email asks the stricter subscribed_refusal() (CON-515).
 */
final class AutomationConsent {

	/** Skip reason: a consent mode, and the shopper consented nowhere. */
	public const REASON_NO_MARKETING_CONSENT = 'no_marketing_consent';

	/** Skip reason: Smaily has the contact as unsubscribed — any mode. */
	public const REASON_UNSUBSCRIBED = 'unsubscribed';

	/** Skip reason: Smaily does not hold the contact in its account (subscribed_refusal(), CON-515). */
	public const REASON_NOT_SUBSCRIBED = 'not_subscribed';

	/**
	 * Why the automation may not go out, or '' when it may.
	 *
	 * @param Client                    $client      The client of the account the contact is kept in.
	 * @param array<string, mixed>      $payload     The queue row's decoded payload.
	 * @param UnsubscribeCarryOver|null $carry_over  Reads the store's other accounts (CON-482); null: none.
	 * @param string                    $account_key The account $client belongs to.
	 *
	 * @throws ApiException        When Smaily cannot be read — the caller retries the
	 *                             row, so nothing is sent blind.
	 * @throws OptOutReadException When the store's opt-out record cannot be read —
	 *                             the same (3.32.0 audit L2).
	 */
	public static function refusal( Client $client, string $email, array $payload, ContactSyncMode $mode, ?UnsubscribeCarryOver $carry_over = null, string $account_key = 'default' ): string {
		if ( OptOutMemory::remembers( $email ) ) {
			return self::REASON_UNSUBSCRIBED;
		}

		$contact = $client->get_contact_consent( $email );

		if ( $contact['found'] && $contact['is_unsubscribed'] === '1' ) {
			return self::REASON_UNSUBSCRIBED;
		}

		// A contact its account does not hold can be kept, unsubscribed, in
		// another account of the store (CON-482).
		if ( ! $contact['found'] && $carry_over !== null && $carry_over->unsubscribed_in_other_accounts( $account_key, $email ) ) {
			return self::REASON_UNSUBSCRIBED;
		}

		if ( ! $mode->requires_optin() ) {
			return '';
		}

		if ( $contact['found'] && $contact['is_unsubscribed'] === '0' ) {
			return '';
		}

		if ( ( $payload['newsletter_optin'] ?? false ) === true ) {
			return '';
		}

		$user_id = isset( $payload['user_id'] ) ? (int) $payload['user_id'] : 0;
		if ( $mode->mode() === ContactSyncMode::MODE_CONSENT && $user_id > 0
			&& (int) get_user_meta( $user_id, ContactAudience::OPTIN_META, true ) === 1
		) {
			return '';
		}

		return self::REASON_NO_MARKETING_CONSENT;
	}

	/**
	 * The stricter rule of the store's own back-in-stock email (CON-515):
	 * why it may not go out, or '' when it may. It goes only to a contact
	 * the account names as subscribed (`is_unsubscribed` '0'), whatever the
	 * contact-sync mode; the store's own record of consent is not enough,
	 * and a contact the store remembers as unsubscribed or deleted in
	 * Smaily never gets it. A contact the account does not hold is refused,
	 * so no other account needs to be read for an unsubscribe (CON-482).
	 *
	 * @param Client $client The client of the account the contact is kept in (ContactAccount).
	 *
	 * @throws ApiException        When Smaily cannot be read — the caller retries the row.
	 * @throws OptOutReadException When the store's opt-out record cannot be read — the same.
	 */
	public static function subscribed_refusal( Client $client, string $email ): string {
		if ( OptOutMemory::remembers( $email ) ) {
			return self::REASON_UNSUBSCRIBED;
		}

		$contact = $client->get_contact_consent( $email );
		if ( ! $contact['found'] ) {
			return self::REASON_NOT_SUBSCRIBED;
		}

		return $contact['is_unsubscribed'] === '0' ? '' : self::REASON_UNSUBSCRIBED;
	}
}
