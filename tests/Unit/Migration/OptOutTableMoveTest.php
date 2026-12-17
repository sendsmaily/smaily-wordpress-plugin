<?php
/**
 * Tests for migration 016's copy of the opt-out options (CON-523).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Migration;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Migration\OptOutTableMove;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutStore;

final class OptOutTableMoveTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		Migrator::forget_schema_check();
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * 3.32.0 audit L1: while OptOutMemory cannot see the table (here: the
	 * server does not list it), the move copies nothing and deletes no
	 * option — the step is retried on the next update.
	 */
	public function test_nothing_is_moved_while_the_reader_cannot_see_the_table(): void {
		$GLOBALS['wpdb'] = new class() {
			/** @var string */
			public $prefix = 'wp_';

			/** @var string */
			public $last_error = '';

			public function esc_like( string $text ): string {
				return $text;
			}

			/** @param mixed ...$args */
			public function prepare( string $sql, ...$args ): string {
				return $sql;
			}

			/** SHOW TABLES finds nothing. */
			public function get_var( string $sql ): ?string {
				return null;
			}

			/** @param mixed[] $args */
			public function __call( string $name, array $args ): void {
				throw new \LogicException( 'The opt-out table was written: ' . $name );
			}
		};
		$options = array(
			Constants::OPTION_SCHEMA_VERSION => OptOutStore::SCHEMA_VERSION,
			OptOutMemory::OPTION             => array( md5( 'a' ) => 1700000000 ),
			OptOutMemory::OPTION_SUPPRESSED  => array( md5( 'b' ) => true ),
		);
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $fallback = false ) => $options[ $key ] ?? $fallback
		);
		Functions\expect( 'delete_option' )->never();

		self::assertFalse( ( new OptOutTableMove() )->run() );
	}
}
