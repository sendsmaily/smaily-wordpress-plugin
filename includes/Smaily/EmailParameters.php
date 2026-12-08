<?php
/**
 * The common email parameters every Smaily Connect plugin sends.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Integrations\WooCommerce\AutomationDiscount;

/**
 * CON-495 (Nocode's ask, Erkki 3 Dec 2026): one Smaily template per email
 * kind serves the shops of all four Connect plugins, so each plugin sends
 * the same parameter names with the same meaning, and a value the platform
 * cannot give as ''. This class holds the parts the welcome, first-order,
 * abandoned-cart and transactional payloads share:
 *   - an amount reads `99.99 EUR` — a dot, the store's price decimals, a
 *     space and the ISO 4217 code when it is known; never the store's
 *     locale separators or a currency symbol;
 *   - `store_name` (plain text) and `store_url` (absolute, no trailing
 *     slash), beside the older `store` field, which keeps its value;
 *   - an automation's `<kind>_automation_at` run marker and its
 *     `<kind>_coupon_code` / `<kind>_coupon_expires_at`, sent empty until
 *     the flusher issues a code (DiscountCodeIssuer overwrites them).
 *
 * The one exception to "sent empty" (Erkki, 2026-12-08): a field that lives
 * on the Smaily contact — the names, `language`, the purchase marker — is
 * left out when the store does not know it, because Smaily wipes a field
 * sent empty and keeps one left out (F3-47). An email-only field (a
 * discount code, a product slot, `abandoned_cart_url`) is always sent.
 */
final class EmailParameters {

	/** An amount in the common format: `99.99 EUR`, or `99.99` when the currency is unknown. */
	public static function amount( float $amount, string $currency ): string {
		$formatted = number_format( $amount, max( 0, (int) wc_get_price_decimals() ), '.', '' );
		$currency  = trim( $currency );

		return $currency === '' ? $formatted : $formatted . ' ' . $currency;
	}

	/**
	 * The store's name as plain text and its front-page address.
	 *
	 * @return array{store_name: string, store_url: string}
	 */
	public static function store(): array {
		return array(
			'store_name' => self::plain_text( (string) get_bloginfo( 'name' ) ),
			'store_url'  => untrailingslashit( (string) home_url() ),
		);
	}

	/**
	 * The common fields of one automation email (welcome, first_order,
	 * abandoned_cart): the store, the run marker stamped now, and the
	 * discount code fields empty.
	 *
	 * @return array<string, string>
	 */
	public static function automation( string $trigger ): array {
		$fields = array_merge( self::store(), AutomationMarker::stamp( $trigger ) );
		foreach ( AutomationDiscount::FIELDS[ $trigger ] ?? array() as $name ) {
			$fields[ $name ] = '';
		}

		return $fields;
	}

	/**
	 * The contact's names as an automation sends them: each known name,
	 * trimmed; an unknown one left out, so Smaily keeps the name it holds.
	 *
	 * @return array<string, string>
	 */
	public static function names( string $first_name, string $last_name ): array {
		return array_filter(
			array(
				'first_name' => trim( $first_name ),
				'last_name'  => trim( $last_name ),
			),
			static fn ( string $name ): bool => $name !== ''
		);
	}

	/** Text without HTML tags or entities. */
	public static function plain_text( string $value ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
