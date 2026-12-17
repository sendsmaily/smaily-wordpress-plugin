<?php
/**
 * Builds the Smaily automation payload for an abandoned-cart tracker row.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Support\ContactLanguageResolver;

/**
 * Tracker row → queue payload for `automation.abandoned_cart` (PRO-1195).
 *
 * WIRE PARITY IS THE CONTRACT here: the field names this produces feed the
 * SAME merchant-built Smaily autoresponder templates the legacy pass fed
 * (`is_abandoned_cart`, `store`, `first_name`/`last_name`, and the
 * `product_<field>_1..10` matrix with all slots prefilled empty + the
 * `over_10_products` flag, also prefilled empty — PRO-3796). The `store`/`language` selection comes from the
 * same `smaily_connect_abandoned_cart_fields` option, so an upgrading store's
 * templates keep rendering without reconfiguration. PRO-1681 adds the
 * `abandoned_cart_automation_at` run marker on top — purely additive, the
 * legacy field names and meanings are unchanged.
 *
 * PRODUCT details are NOT selectable (PRO-1680) and neither are the NAMES
 * (PRO-1729): every `product_<field>` and both name fields are always sent,
 * whatever that option holds. Its `product_*`/`first_name`/`last_name` keys
 * were unreachable from any UI and default to false, so a fresh install sent a
 * reminder with no product detail and no name at all; a stored selection (from
 * a version that had the UI) is ignored the same way. Templates decide what to
 * RENDER — the wire always carries the full matrix, which is also what CLEARS
 * the previous cart's details from the contact (every slot is overwritten,
 * unused ones with '').
 *
 * CON-495 adds the common email parameters every Connect plugin sends, so
 * one Smaily template serves every shop platform: `store_name`, `store_url`,
 * `currency`, `abandoned_cart_url` ('' — no restore link is built), the
 * discount code fields ('' until the flusher issues a code), amounts as
 * `99.99 EUR` with tax, the description as plain text and the links
 * unescaped. Every email-only field is always sent, a value the store
 * cannot give as ''. A contact field the store does not know — a name, the
 * language — stays left out (F3-47), so the reminder never wipes it.
 *
 * Differences from the legacy `Cron::prepare_*` pair (removed, CON-182), by design:
 *   - input is the tracker row's own JSON shape (scalars), never a
 *     deserialized WC object — product details are fetched fresh via
 *     wc_get_product() at build time (same as legacy);
 *   - language comes ONLY from ContactLanguageResolver (`for_user` for a
 *     known user, `for_guest` otherwise), which takes the storefront
 *     language the cart recorded first (PRO-4253), and is OMITTED when
 *     unresolved — F3-47 rules (absent preserves, '' wipes);
 *   - guests are supported: names fall back to the checkout-captured
 *     columns when there is no WP user.
 *
 * Returns the payload the CartFlusher dispatches:
 *   { email, language?, fields: { ... }, user_id?, newsletter_optin? }
 * — the last two only feed the send-time consent gate (CON-196).
 * `language` is mirrored into fields when the merchant's field selection has
 * it enabled (legacy address parity) AND at the top level (the router's
 * workflow-language resolution reads it there).
 *
 * Not final: unit tests subclass to stub the two price-display seams (which
 * need a real WC pricing stack).
 */
class CartPayloadBuilder {

	/** Product keys whose value is a link: sent as it is, never HTML-escaped (CON-495). */
	private const URL_KEYS = array( 'product_image_url', 'product_url' );

	/** Legacy parity: every product key is prefilled '' for slots 1..10 (cap: ProductMatrixBuilder::MAX_PRODUCTS). */
	private const PRODUCT_KEYS = array(
		'product_base_price',
		'product_description',
		'product_image_url',
		'product_name',
		'product_price',
		'product_quantity',
		'product_sku',
		'product_url',
	);

	private ?ContactLanguageResolver $language_resolver;

	public function __construct( ?ContactLanguageResolver $language_resolver = null ) {
		$this->language_resolver = $language_resolver;
	}

	/**
	 * Build the queue payload for one tracker row.
	 *
	 * @param array<string, mixed> $row A smly_plus_cart_session row (id,
	 *                                  user_id, email, first_name, last_name,
	 *                                  cart_content JSON, …).
	 *
	 * @return array<string, mixed>|null Null when the row can't produce a
	 *                                   sendable payload (no email, or
	 *                                   cart_content that isn't our JSON
	 *                                   shape — treat as wire input, F3-53).
	 */
	public function build( array $row ): ?array {
		$email = isset( $row['email'] ) ? trim( (string) $row['email'] ) : '';
		if ( $email === '' ) {
			return null;
		}

		$content = CartSessionStore::decode_content( isset( $row['cart_content'] ) ? (string) $row['cart_content'] : '' );
		if ( $content === null ) {
			return null;
		}
		$items = $content['items'];

		$sync_fields = get_option(
			\Smaily_Connect\Includes\Options::ABANDONED_CART_FIELDS_OPTION,
			\Smaily_Connect\Includes\Options::ABANDONED_CART_DEFAULT_FIELDS
		);
		if ( ! is_array( $sync_fields ) ) {
			$sync_fields = \Smaily_Connect\Includes\Options::ABANDONED_CART_DEFAULT_FIELDS;
		}

		$user = null;
		if ( isset( $row['user_id'] ) && (int) $row['user_id'] > 0 && function_exists( 'get_userdata' ) ) {
			$maybe = get_userdata( (int) $row['user_id'] );
			if ( $maybe instanceof \WP_User ) {
				$user = $maybe;
			}
		}

		$language = $user instanceof \WP_User
			? $this->resolver()->for_user( $user, $content['language'] )
			: $this->resolver()->for_guest( $content['language'] );

		$currency = (string) get_woocommerce_currency();
		$fields   = $this->contact_fields( $row, $user, $sync_fields, $language, $currency )
			+ $this->product_fields( $items, $currency );

		$payload = array(
			'email'  => $email,
			'fields' => $fields,
		);
		if ( $language !== '' ) {
			// Top level drives the router's per-language workflow lookup;
			// omit-on-empty per F3-47 rule 2.
			$payload['language'] = $language;
		}

		// What the CartFlusher's consent gate reads at send time (CON-196) —
		// top level, so neither ever reaches Smaily.
		$user_id = isset( $row['user_id'] ) ? (int) $row['user_id'] : 0;
		if ( $user_id > 0 ) {
			$payload['user_id'] = $user_id;
		}
		if ( $content['newsletter_optin'] ) {
			$payload['newsletter_optin'] = true;
		}

		return $payload;
	}

	/**
	 * The non-product address fields, mirroring the legacy
	 * `Cron::prepare_user_data()` (removed, CON-182) selection semantics for
	 * `store`/`language`;
	 * the names and the common email parameters are unconditional (PRO-1729,
	 * CON-495).
	 *
	 * @param array<string, mixed> $row
	 * @param array<string, mixed> $sync_fields
	 *
	 * @return array<string, mixed>
	 */
	private function contact_fields( array $row, ?\WP_User $user, array $sync_fields, string $language, string $currency ): array {
		// Business requirement carried over verbatim: distinguishes
		// abandoned-cart contacts from marketing contacts on shared accounts.
		// The PRO-1681 run marker rides ALONGSIDE it — `is_abandoned_cart`
		// keeps its template meaning untouched.
		$fields = array_merge(
			array( 'is_abandoned_cart' => 'true' ),
			EmailParameters::automation( 'abandoned_cart' ),
			array(
				'abandoned_cart_url' => '',
				'currency'           => $currency,
			)
		);

		$first = $user instanceof \WP_User && (string) $user->first_name !== ''
			? (string) $user->first_name
			: ( isset( $row['first_name'] ) ? (string) $row['first_name'] : '' );
		$last  = $user instanceof \WP_User && (string) $user->last_name !== ''
			? (string) $user->last_name
			: ( isset( $row['last_name'] ) ? (string) $row['last_name'] : '' );

		// The shopper's name always rides the reminder (PRO-1729) — the
		// selection's first_name/last_name keys default to false and no UI
		// writes them. Left out when we don't know it: Smaily leaves an
		// absent field intact and WIPES an empty one (F3-47, CON-495).
		$fields += EmailParameters::names( $first, $last );

		foreach ( $sync_fields as $field => $enabled ) {
			if ( ! $enabled ) {
				continue;
			}

			switch ( $field ) {
				case 'store_url':
					$fields['store'] = function_exists( 'get_site_url' ) ? (string) get_site_url() : '';
					break;
				case 'language':
					// Omit when unresolved — Smaily treats absent as "leave
					// existing intact", empty as "wipe" (F3-47).
					if ( $language !== '' ) {
						$fields['language'] = $language;
					}
					break;
				default:
					// user_email rides the payload's top-level email; the
					// option's product_* keys are ignored — product details are
					// always sent (PRO-1680) — and so are its first_name /
					// last_name keys, handled above (PRO-1729).
					break;
			}
		}

		return $fields;
	}

	/**
	 * The `product_<field>_1..10` matrix, mirroring the legacy
	 * `Cron::prepare_products_data()` (removed, CON-182): every slot prefilled '' (the legacy
	 * Smaily API requires all fields updated every send — that is what clears
	 * the previous cart from the contact), EVERY product field filled per item
	 * (PRO-1680: no merchant-facing selection), `over_10_products` flagged past
	 * slot 10. The flag is prefilled '' like the slots (PRO-3796), so a
	 * smaller cart's reminder clears a larger cart's flag from the contact.
	 *
	 * @param array<int, mixed> $items Own-shape cart items.
	 *
	 * @return array<string, string>
	 */
	private function product_fields( array $items, string $currency ): array {
		$fields = ProductMatrixBuilder::prefill( self::PRODUCT_KEYS ) + array( 'over_10_products' => '' );

		if ( ! function_exists( 'wc_get_product' ) ) {
			return $fields;
		}

		return ProductMatrixBuilder::fill(
			$fields,
			$this->valid_cart_items( $items ),
			function ( array $pair ) use ( $currency ): array {
				[ $product, $item ] = $pair;
				return $this->slot_values( $product, $item, $currency );
			}
		);
	}

	/**
	 * One product's slot values, keyed by the base field name (no slot
	 * suffix), as a cart slot carries them: the store's own back-in-stock
	 * email sends them as slot 1 (CON-515). A value the product has none of
	 * (an image) is left out.
	 *
	 * @return array<string, string>
	 */
	public function product_slot( \WC_Product $product, string $currency ): array {
		return $this->slot_values( $product, array(), $currency );
	}

	/**
	 * @param \WC_Product          $product
	 * @param array<string, mixed> $item
	 *
	 * @return array<string, string>
	 */
	private function slot_values( $product, array $item, string $currency ): array {
		$slot_fields = array();
		foreach ( self::PRODUCT_KEYS as $field ) {
			$value = $this->product_field_value( $field, $product, $item, $currency );
			if ( $value === null ) {
				continue;
			}
			$slot_fields[ $field ] = in_array( $field, self::URL_KEYS, true )
				? $value
				: htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
		}
		return $slot_fields;
	}

	/**
	 * Cart items narrowed to ones that resolve to a live product — the
	 * matrix filler only ever sees slot-eligible items (F3-53: a poison
	 * item or a deleted product is skipped here, before it can consume a
	 * slot).
	 *
	 * @param array<int, mixed> $items
	 *
	 * @return array<int, array{0: \WC_Product, 1: array<string, mixed>}>
	 */
	private function valid_cart_items( array $items ): array {
		$valid = array();
		foreach ( $items as $item ) {
			// Treat stored rows as wire input (F3-53): skip anything that
			// isn't our {product_id, quantity} shape instead of fataling.
			if ( ! is_array( $item ) || ! isset( $item['product_id'] ) || ! is_scalar( $item['product_id'] ) ) {
				continue;
			}

			$product = wc_get_product( (int) $item['product_id'] );
			if ( ! $product ) {
				continue;
			}

			$valid[] = array( $product, $item );
		}
		return $valid;
	}

	/**
	 * @param \WC_Product          $product
	 * @param array<string, mixed> $item
	 */
	private function product_field_value( string $field, $product, array $item, string $currency ): ?string {
		switch ( $field ) {
			case 'product_name':
				return (string) $product->get_name();
			case 'product_description':
				return EmailParameters::plain_text( (string) $product->get_description() );
			case 'product_sku':
				return (string) $product->get_sku();
			case 'product_quantity':
				return isset( $item['quantity'] ) && is_scalar( $item['quantity'] )
					? (string) $item['quantity']
					: '';
			case 'product_price':
				return EmailParameters::amount( $this->sale_price( $product ), $currency );
			case 'product_base_price':
				return EmailParameters::amount( $this->base_price( $product ), $currency );
			case 'product_image_url':
				$url = $this->product_image_url( $product );
				return $url !== '' ? $url : null; // Legacy parity: empty image URL keeps the '' prefill.
			case 'product_url':
				return ProductMatrixBuilder::product_url( $this->linked_product( $product, $item ) );
			default:
				return null;
		}
	}

	/**
	 * The product the cart line's link points to (PRO-3335): the variation in
	 * the cart when there is one and it still resolves, else the product.
	 *
	 * @param \WC_Product          $product
	 * @param array<string, mixed> $item
	 */
	private function linked_product( $product, array $item ): \WC_Product {
		$variation_id = isset( $item['variation_id'] ) && is_scalar( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
		$variation    = $variation_id > 0 ? wc_get_product( $variation_id ) : null;

		return $variation instanceof \WC_Product ? $variation : $product;
	}

	/**
	 * The current price of one unit, tax included whatever the store shows
	 * in its shop (CON-495); the caller formats it. A reduction the
	 * Discount Rules for WooCommerce plugin reports is applied under the
	 * same check as the legacy Helper. Protected seam: needs a real WC pricing stack, so
	 * unit tests stub it.
	 *
	 * @param \WC_Product $product
	 */
	protected function sale_price( $product ): float {
		$price = (float) wc_get_price_including_tax( $product, array( 'price' => $product->get_price() ) );
		if ( ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( 'woo-discount-rules/woo-discount-rules.php' ) ) {
			return $price;
		}

		$percent = (float) apply_filters( 'advanced_woo_discount_rules_get_product_discount_percentage', 0, $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's filter (Discount Rules for WooCommerce); its name must stay as that plugin defines it.

		return $percent > 0 ? round( $price * ( 1 - $percent / 100 ), wc_get_price_decimals() ) : $price;
	}

	/**
	 * The regular price of one unit, before any reduction, tax included
	 * (see sale_price).
	 *
	 * @param \WC_Product $product
	 */
	protected function base_price( $product ): float {
		return (float) wc_get_price_including_tax( $product, array( 'price' => $product->get_regular_price() ) );
	}

	/**
	 * Featured image, else first gallery image (legacy parity). Thin wrapper
	 * over the shared ProductMatrixBuilder fallback — kept as its own
	 * protected method so unit tests can still stub this exact seam.
	 *
	 * @param \WC_Product $product
	 */
	protected function product_image_url( $product ): string {
		return ProductMatrixBuilder::image_url( $product );
	}

	private function resolver(): ContactLanguageResolver {
		if ( $this->language_resolver === null ) {
			$this->language_resolver = new ContactLanguageResolver();
		}
		return $this->language_resolver;
	}
}
