<?php
/**
 * The extra order fields a merchant ticks for the transactional emails.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

/**
 * CON-501: the order fields a shop's own orders carry beyond the ones the
 * transactional emails already send — what a delivery or shipping plugin
 * keeps on the order (a delivery time, a tracking code) and the billing and
 * delivery company names. The settings list them from the last
 * SAMPLE_ORDERS checkout orders; each is off until the merchant ticks it,
 * and a ticked one goes out in every transactional email under its merge
 * tag (TransactionalPayloadBuilder), empty when an order lacks it.
 *
 * A field is named by an id: BILLING_COMPANY, SHIPPING_COMPANY, or
 * META_PREFIX + the order meta key. Its merge tag is derived from the id
 * (tag()), so a stored id always sends under the same tag.
 *
 * Never offered and never kept (sanitize()): a key whose name says it holds
 * a secret, payment data or an identity number (SECRET_PATTERN), the
 * bookkeeping of WooCommerce, WordPress and this plugin
 * (INTERNAL_PREFIXES / INTERNAL_KEYS), and a key the emails already send.
 * Discovery also never offers a field whose value is HTML, longer than
 * MAX_VALUE_LENGTH or anything but a scalar or a list of scalars.
 */
final class TransactionalOrderFields {

	/** The ticked ids, in the order the merchant saved them. Empty = none (the default). */
	public const OPTION = 'smly_plus_transactional_order_fields';

	public const BILLING_COMPANY  = 'billing_company';
	public const SHIPPING_COMPANY = 'shipping_company';
	public const META_PREFIX      = 'meta:';

	/** How many recent checkout orders discovery reads. */
	public const SAMPLE_ORDERS = 50;

	/** The longest example the settings show before it is shortened with "…". */
	public const EXAMPLE_LENGTH = 60;

	/** A field with a longer value in any sampled order is never offered. */
	public const MAX_VALUE_LENGTH = 500;

	/**
	 * Words that mark a secret, payment data or an identity number,
	 * matched anywhere in the lowercased key. Deliberately broad: a field
	 * it hides by mistake costs the merchant one field, one it lets
	 * through could show a secret in the admin and send it in an email.
	 */
	private const SECRET_PATTERN = '/pass|pwd|secret|token|key|auth|credential|card|cvv|cvc|iban|bank|account|nonce|hash|session|signature|salt|otp|payment|transaction|charge|refund|stripe|paypal|ppcp|klarna|braintree|mollie|ip_address|user_agent|isikukood|personal_code|ssn|national_id/';

	/** Bookkeeping meta of WooCommerce, WordPress and this plugin, by prefix. */
	private const INTERNAL_PREFIXES = array( '_wc_', 'wc_', '_wp_', 'wp_', '_edit_', '_smly', 'smly_', '_smaily', 'smaily_', '_transient' );

	/** WooCommerce's own order bookkeeping meta that has no common prefix. */
	private const INTERNAL_KEYS = array(
		'is_vat_exempt',
		'_new_order_email_sent',
		'_order_stock_reduced',
		'_recorded_sales',
		'_recorded_coupon_usage_counts',
		'_download_permissions_granted',
		'_order_version',
		'_created_via',
		'_prices_include_tax',
		'_billing_address_index',
		'_shipping_address_index',
		'_customer_user',
		'_order_currency',
		'_date_paid',
		'_paid_date',
		'_date_completed',
		'_completed_date',
	);

	/**
	 * Order props the emails already send (or offer as their own field),
	 * compared with a meta key without its leading underscores — a store
	 * on the posts table keeps a copy of each as `_<prop>` meta.
	 */
	private const SENT_PROPS = array(
		'billing_first_name',
		'billing_last_name',
		'billing_company',
		'billing_address_1',
		'billing_address_2',
		'billing_city',
		'billing_state',
		'billing_postcode',
		'billing_country',
		'billing_email',
		'billing_phone',
		'shipping_first_name',
		'shipping_last_name',
		'shipping_company',
		'shipping_address_1',
		'shipping_address_2',
		'shipping_city',
		'shipping_state',
		'shipping_postcode',
		'shipping_country',
		'shipping_phone',
		'payment_method',
		'payment_method_title',
		'customer_note',
		'order_total',
		'order_tax',
		'order_shipping',
		'order_shipping_tax',
		'cart_discount',
		'cart_discount_tax',
		'order_key',
	);

	/**
	 * The ticked ids that are still valid, in their saved order.
	 *
	 * @return string[]
	 */
	public static function selected(): array {
		$stored = get_option( self::OPTION, array() );

		return is_array( $stored ) ? self::sanitize( $stored ) : array();
	}

	/**
	 * The merge tags of the ticked fields, in their saved order — the
	 * tags the emails send them under (values()) and the installation
	 * report names (CON-507). Each tag once; never a value.
	 *
	 * @return string[]
	 */
	public static function tags(): array {
		return array_map( array( self::class, 'tag' ), self::selected() );
	}

	/**
	 * Keep each valid id once, and only the first id of a merge tag.
	 *
	 * @param array<mixed> $ids
	 *
	 * @return string[]
	 */
	public static function sanitize( array $ids ): array {
		$kept = array();
		foreach ( $ids as $id ) {
			if ( ! is_string( $id ) ) {
				continue;
			}
			$tag = self::tag( $id );
			if ( $tag !== '' && ! isset( $kept[ $tag ] ) ) {
				$kept[ $tag ] = $id;
			}
		}

		return array_values( $kept );
	}

	/**
	 * The merge tag of a field, '' when the id names no field that may be
	 * sent. Meta: `order_meta_` + the key lowercased, leading underscores
	 * stripped, every run of other characters than a–z and 0–9 one `_`.
	 */
	public static function tag( string $id ): string {
		$company = self::companies()[ $id ] ?? null;
		if ( $company !== null ) {
			return $company['tag'];
		}
		if ( strpos( $id, self::META_PREFIX ) !== 0 ) {
			return '';
		}

		$key = self::meta_key( $id );
		if ( ! self::is_offered_key( $key ) ) {
			return '';
		}

		$slug = trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( $key ) ), '_' );
		$tag  = 'order_meta_' . $slug;

		return ( $slug !== '' && preg_match( TransactionalPayloadBuilder::EXTRA_KEY_PATTERN, $tag ) === 1 ) ? $tag : '';
	}

	/**
	 * Merge tag => value of every ticked field for one order, unescaped: ''
	 * when the order lacks the field or its value is not a scalar or a list
	 * of scalars.
	 *
	 * @return array<string, string>
	 */
	public static function values( \WC_Order $order ): array {
		$values = array();
		foreach ( self::selected() as $id ) {
			$values[ self::tag( $id ) ] = self::text( self::raw_value( $order, $id ) ) ?? '';
		}

		return $values;
	}

	/**
	 * The shop's most recent checkout orders, newest first — discovery's
	 * sample. Through the WooCommerce order API, so it reads either order
	 * storage. None without WooCommerce.
	 *
	 * @return array<int, \WC_Order>
	 */
	public static function recent_orders(): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$orders = wc_get_orders(
			array(
				'limit'       => self::SAMPLE_ORDERS,
				'type'        => 'shop_order',
				'created_via' => PaymentReminderCheck::CHECKOUT_CREATED_VIA,
				// The order id breaks a tie of two orders placed in one second.
				'orderby'     => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			)
		);

		return array_values(
			array_filter(
				is_array( $orders ) ? $orders : array(),
				static fn ( $order ): bool => $order instanceof \WC_Order
			)
		);
	}

	/**
	 * The fields to list in the settings: every ticked one, then each field
	 * the orders carry, by how many of them carry it. A tag two keys share
	 * goes to the more common one.
	 *
	 * @param array<int, \WC_Order> $orders Newest first.
	 * @param string[]              $ticked The saved ids, sanitized (selected()).
	 *
	 * @return array<int, array{id: string, name: string, tag: string, example: string, count: int, ticked: bool}>
	 */
	public static function discover( array $orders, array $ticked ): array {
		/** @var array<string, array{count: int, example: string, refused: bool}> $seen */
		$seen = array();
		/** @var array<string, string> $tags Id => merge tag, worked out once per id. */
		$tags = array();
		foreach ( $orders as $order ) {
			$fields = array();
			foreach ( array_keys( self::companies() ) as $id ) {
				$fields[ $id ] = self::raw_value( $order, $id );
			}
			foreach ( $order->get_meta_data() as $meta ) {
				$id            = self::META_PREFIX . (string) $meta->key;
				$tags[ $id ] ??= self::tag( $id );
				if ( ! array_key_exists( $id, $fields ) && $tags[ $id ] !== '' ) {
					$fields[ $id ] = $meta->value;
				}
			}

			foreach ( $fields as $id => $value ) {
				$entry = $seen[ $id ] ?? array(
					'count'   => 0,
					'example' => '',
					'refused' => false,
				);
				$text  = self::text( $value );
				if ( $text === null || mb_strlen( $text ) > self::MAX_VALUE_LENGTH || preg_match( '/<[a-z\/!?]/i', $text ) === 1 ) {
					$entry['refused'] = true;
				} elseif ( $text !== '' ) {
					++$entry['count'];
					if ( $entry['example'] === '' ) {
						$entry['example'] = $text;
					}
				}
				$seen[ $id ] = $entry;
			}
		}

		$list = array();
		foreach ( $ticked as $id ) {
			$offered = isset( $seen[ $id ] ) && ! $seen[ $id ]['refused'];
			$list[]  = self::entry( $id, $tags[ $id ] ?? self::tag( $id ), $offered ? $seen[ $id ]['count'] : 0, $offered ? $seen[ $id ]['example'] : '', true );
		}
		$offers = array();
		foreach ( $seen as $id => $entry ) {
			$id = (string) $id;
			if ( ! $entry['refused'] && $entry['count'] > 0 && ! in_array( $id, $ticked, true ) ) {
				$offers[] = self::entry( $id, $tags[ $id ] ?? self::tag( $id ), $entry['count'], $entry['example'], false );
			}
		}

		$order_by = static function ( array $a, array $b ): int {
			return array( $b['count'], $a['name'] ) <=> array( $a['count'], $b['name'] );
		};
		usort( $list, $order_by );
		usort( $offers, $order_by );

		$used = array_fill_keys( array_column( $list, 'tag' ), true );
		foreach ( $offers as $offer ) {
			if ( ! isset( $used[ $offer['tag'] ] ) ) {
				$used[ $offer['tag'] ] = true;
				$list[]                = $offer;
			}
		}

		return $list;
	}

	/**
	 * @return array{id: string, name: string, tag: string, example: string, count: int, ticked: bool}
	 */
	private static function entry( string $id, string $tag, int $count, string $example, bool $ticked ): array {
		if ( mb_strlen( $example ) > self::EXAMPLE_LENGTH ) {
			$example = mb_substr( $example, 0, self::EXAMPLE_LENGTH ) . '…';
		}

		return array(
			'id'      => $id,
			'name'    => self::name( $id ),
			'tag'     => $tag,
			'example' => $example,
			'count'   => $count,
			'ticked'  => $ticked,
		);
	}

	/** What the settings call a field: the meta key as stored, or the company name's label. */
	private static function name( string $id ): string {
		$company = self::companies()[ $id ] ?? null;

		return $company !== null ? ( $company['label'] )() : self::meta_key( $id );
	}

	/**
	 * The billing and delivery company names, by id: the merge tag, the
	 * label the settings show and how an order gives the value. The label
	 * is translated only when the settings ask for it, never on the send path.
	 *
	 * @return array<string, array{tag: string, label: callable(): string, value: callable(\WC_Order): string}>
	 */
	private static function companies(): array {
		return array(
			self::BILLING_COMPANY  => array(
				'tag'   => 'order_billing_company',
				'label' => static fn (): string => __( 'Billing company', 'smaily-connect' ),
				'value' => static fn ( \WC_Order $order ): string => $order->get_billing_company(),
			),
			self::SHIPPING_COMPANY => array(
				'tag'   => 'order_shipping_company',
				'label' => static fn (): string => __( 'Delivery company', 'smaily-connect' ),
				'value' => static fn ( \WC_Order $order ): string => $order->get_shipping_company(),
			),
		);
	}

	/** The order meta key a META_PREFIX id names. */
	private static function meta_key( string $id ): string {
		return substr( $id, strlen( self::META_PREFIX ) );
	}

	/**
	 * Whether a meta key may be offered at all: not a secret, not
	 * bookkeeping, not a copy of a field the emails already send.
	 */
	private static function is_offered_key( string $key ): bool {
		$lower = strtolower( $key );
		if ( $lower === '' || preg_match( self::SECRET_PATTERN, $lower ) === 1 || in_array( $lower, self::INTERNAL_KEYS, true ) ) {
			return false;
		}
		foreach ( self::INTERNAL_PREFIXES as $prefix ) {
			if ( strpos( $lower, $prefix ) === 0 ) {
				return false;
			}
		}

		return ! in_array( ltrim( $lower, '_' ), self::SENT_PROPS, true );
	}

	/**
	 * @return mixed
	 */
	private static function raw_value( \WC_Order $order, string $id ) {
		$company = self::companies()[ $id ] ?? null;
		if ( $company !== null ) {
			return ( $company['value'] )( $order );
		}

		return $order->get_meta( self::meta_key( $id ), true );
	}

	/**
	 * A value as the email shows it: a scalar as text, a list of scalars
	 * as its non-empty items joined with ", ". Null for anything else (a
	 * map, a nested list, an object).
	 *
	 * @param mixed $value
	 */
	private static function text( $value ): ?string {
		if ( $value === null ) {
			return '';
		}
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
			return null;
		}

		$items = array();
		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) ) {
				return null;
			}
			if ( (string) $item !== '' ) {
				$items[] = (string) $item;
			}
		}

		return implode( ', ', $items );
	}
}
