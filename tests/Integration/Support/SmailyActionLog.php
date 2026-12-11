<?php
/**
 * The integration fakes' answer to an action log read (`GET history.php`),
 * held to the form Smaily accepts (CON-522).
 *
 * @package Smaily\Connect\Tests\Integration\Support
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Support;

/**
 * Smaily takes `actions` as ONE comma-separated value without spaces, as
 * Nocode sends it in production, and answers every invalid action log read
 * with code 203. The fakes used to serve rows whatever the query held, so the
 * plugin's `actions[0]=…` form went unnoticed: now a read whose `actions` is
 * not a comma-separated string gets `{"code":203}`, and a valid one gets the
 * rows of the actions it names.
 */
final class SmailyActionLog {

	/**
	 * The body Smaily answers a read with: $rows filtered to the requested
	 * actions, or `{"code":203}` for an `actions` sent as separate values.
	 *
	 * @param array<string, mixed>             $query The read's parsed query string.
	 * @param array<int, array<string, mixed>> $rows  The log's rows.
	 *
	 * @return array<int|string, mixed>
	 */
	public static function answer( array $query, array $rows ): array {
		if ( ! isset( $query['actions'] ) ) {
			return $rows;
		}

		if ( ! is_string( $query['actions'] ) || $query['actions'] === '' ) {
			return array(
				'code'    => 203,
				'message' => 'Invalid actions.',
			);
		}

		$actions = explode( ',', $query['actions'] );

		return array_values(
			array_filter(
				$rows,
				static function ( array $row ) use ( $actions ): bool {
					return in_array( (string) ( $row['action'] ?? '' ), $actions, true );
				}
			)
		);
	}
}
