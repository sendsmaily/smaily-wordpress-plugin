<?php
/**
 * The settings a store newsletter form carries to the signup route.
 *
 * @package Smaily\Connect\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Smaily;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Constants;
use Smaily\Connect\REST\SignupEndpoint;

/**
 * CON-478. The four newsletter forms — the block, the shortcode, the classic
 * widget and the Elementor widget — post to the store's own signup route
 * (SignupEndpoint) instead of straight to Smaily. What the merchant set up
 * for a form — its language, the pages it returns to and its hidden fields —
 * rides the form as one signed value, so the route sends only what the
 * merchant set up: a request cannot add a contact field (the plugin's own
 * `smaily_rec_profiling`, say) or send the shopper to another site. The
 * signature never expires, so a form served from a full-page cache keeps
 * working; it is the site's salt that signs, so a changed salt refuses the
 * forms a cache still serves until the cache is renewed.
 *
 * The form also carries an empty honeypot input, hidden from shoppers.
 */
final class SignupForm {

	/** The signed settings: base64 of their JSON. */
	public const FIELD_FORM = 'smaily_connect_form';

	public const FIELD_SIGNATURE = 'smaily_connect_form_signature';

	/** Left empty by a shopper, who never sees it; a bot fills it in. */
	public const FIELD_HONEYPOT = 'smaily_connect_hp';

	/** Where the forms post: the store's own signup route. */
	public static function action_url(): string {
		return rest_url( Constants::REST_NAMESPACE . SignupEndpoint::ROUTE );
	}

	/**
	 * The hidden inputs of a form: its signed settings and the honeypot.
	 *
	 * @param string                $language    The page's language, as the forms sent it to Smaily.
	 * @param string                $success_url Where a signup returns to.
	 * @param string                $failure_url Where a failed signup returns to.
	 * @param array<string, string> $fields      The merchant's hidden fields, name => value.
	 */
	public static function hidden_inputs( string $language, string $success_url, string $failure_url, array $fields ): string {
		$form = base64_encode(
			(string) wp_json_encode(
				array(
					'language'    => $language,
					'success_url' => $success_url,
					'failure_url' => $failure_url,
					'fields'      => (object) $fields,
				)
			)
		);

		return sprintf(
			'<input type="hidden" name="%1$s" value="%2$s" />'
			. '<input type="hidden" name="%3$s" value="%4$s" />'
			. '<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">'
			. '<input type="text" name="%5$s" value="" tabindex="-1" autocomplete="off" />'
			. '</div>',
			esc_attr( self::FIELD_FORM ),
			esc_attr( $form ),
			esc_attr( self::FIELD_SIGNATURE ),
			esc_attr( self::signature( $form ) ),
			esc_attr( self::FIELD_HONEYPOT )
		);
	}

	/**
	 * The settings a posted form carries, or null when they are not the ones
	 * this site signed.
	 *
	 * @return array{language: string, success_url: string, failure_url: string, fields: array<string, string>}|null
	 */
	public static function read( string $form, string $signature ): ?array {
		if ( $form === '' || ! hash_equals( self::signature( $form ), $signature ) ) {
			return null;
		}

		$decoded = base64_decode( $form, true );
		$config  = is_string( $decoded ) ? json_decode( $decoded, true ) : null;
		if ( ! is_array( $config ) ) {
			return null;
		}

		$fields = array();
		foreach ( isset( $config['fields'] ) && is_array( $config['fields'] ) ? $config['fields'] : array() as $name => $value ) {
			if ( is_string( $value ) ) {
				$fields[ (string) $name ] = $value;
			}
		}

		return array(
			'language'    => isset( $config['language'] ) && is_string( $config['language'] ) ? $config['language'] : '',
			'success_url' => isset( $config['success_url'] ) && is_string( $config['success_url'] ) ? $config['success_url'] : '',
			'failure_url' => isset( $config['failure_url'] ) && is_string( $config['failure_url'] ) ? $config['failure_url'] : '',
			'fields'      => $fields,
		);
	}

	/**
	 * A form's hidden-field rows as name => value — the block's
	 * `{name, value}` and the Elementor widget's `{field_name, field_value}`.
	 * A row without a name is left out; a later row of the same name wins.
	 *
	 * @param mixed $rows
	 *
	 * @return array<string, string>
	 */
	public static function fields( $rows, string $name_key, string $value_key ): array {
		$fields = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = isset( $row[ $name_key ] ) ? sanitize_text_field( (string) $row[ $name_key ] ) : '';
			if ( $name !== '' ) {
				$fields[ $name ] = isset( $row[ $value_key ] ) ? sanitize_text_field( (string) $row[ $value_key ] ) : '';
			}
		}

		return $fields;
	}

	private static function signature( string $form ): string {
		return hash_hmac( 'sha256', $form, wp_salt( 'nonce' ) );
	}

	private function __construct() {
		// Static-only.
	}
}
