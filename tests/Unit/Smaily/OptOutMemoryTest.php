<?php
/**
 * Tests for OptOutMemory — the store remembers an unsubscribe or a delete
 * made in Smaily (CON-520).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\OptOutMemory;

final class OptOutMemoryTest extends TestCase {

	/** @var array<string, mixed> */
	private array $options = array();

	/** @var array<string, mixed> "<id>:<key>" => value. */
	private array $user_meta = array();

	/** @var array<string, int> email => user id. */
	private array $users = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$opts =& $this->options;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $fallback = false ) use ( &$opts ) {
				return array_key_exists( $key, $opts ) ? $opts[ $key ] : $fallback;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$opts ): bool {
				$opts[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'wp_hash' )->alias( static fn ( string $data ): string => 'keyed:' . $data );

		$meta =& $this->user_meta;
		Functions\when( 'get_user_meta' )->alias(
			static function ( int $user_id, string $key ) use ( &$meta ) {
				return $meta[ $user_id . ':' . $key ] ?? '';
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			static function ( int $user_id, string $key, $value ) use ( &$meta ): bool {
				$meta[ $user_id . ':' . $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_user_meta' )->alias(
			static function ( int $user_id, string $key ) use ( &$meta ): bool {
				unset( $meta[ $user_id . ':' . $key ] );
				return true;
			}
		);

		$users =& $this->users;
		Functions\when( 'get_user_by' )->alias(
			static function ( string $field, $value ) use ( &$users ) {
				if ( $field !== 'email' || ! isset( $users[ $value ] ) ) {
					return false;
				}
				$user     = new \WP_User();
				$user->ID = $users[ $value ];
				return $user;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_a_registered_customer_is_remembered_on_the_account(): void {
		$this->users['ann@example.test'] = 7;

		OptOutMemory::remember( array( 'ann@example.test' ) );

		self::assertGreaterThan( 0, (int) $this->user_meta[ '7:' . OptOutMemory::USER_META ] );
		self::assertArrayNotHasKey( OptOutMemory::OPTION, $this->options, 'No address record beside the account.' );
		self::assertGreaterThan( 0, OptOutMemory::remembered_at( 'ann@example.test' ) );
	}

	public function test_a_guest_address_is_remembered_by_a_keyed_hash_only(): void {
		OptOutMemory::remember( array( ' Guest@Example.test ' ) );

		$stored = var_export( $this->options[ OptOutMemory::OPTION ], true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
		self::assertStringNotContainsStringIgnoringCase( 'guest@example.test', $stored, 'The address is never stored.' );
		self::assertGreaterThan( 0, OptOutMemory::remembered_at( 'guest@example.test' ), 'Found again from the address.' );
		self::assertSame( 0, OptOutMemory::remembered_at( 'other@example.test' ) );
	}

	public function test_a_contact_sync_of_a_remembered_address_is_held_back_unless_it_unsubscribes(): void {
		OptOutMemory::remember( array( 'guest@example.test' ) );

		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test' ) ), 'Without a status Smaily would create it subscribed.' );
		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test', 'is_unsubscribed' => 0 ) ), 'Not subscribed again.' );
		self::assertFalse( OptOutMemory::holds_back( array( 'email' => 'guest@example.test', 'is_unsubscribed' => 1 ) ), 'An unsubscribe still goes.' );
		self::assertFalse( OptOutMemory::holds_back( array( 'email' => 'new@example.test' ) ) );
	}

	public function test_forget_clears_the_address_and_the_account(): void {
		OptOutMemory::remember( array( 'guest@example.test' ) );
		$this->users['ann@example.test'] = 7;
		OptOutMemory::remember( array( 'ann@example.test' ) );

		self::assertTrue( OptOutMemory::forget( 'guest@example.test' ) );
		self::assertTrue( OptOutMemory::forget( 'ann@example.test' ) );
		self::assertFalse( OptOutMemory::forget( 'ann@example.test' ), 'Nothing left to forget.' );

		self::assertSame( 0, OptOutMemory::remembered_at( 'guest@example.test' ) );
		self::assertSame( 0, OptOutMemory::remembered_at( 'ann@example.test' ) );
	}

	public function test_forget_clears_the_account_of_a_customer_whose_address_differs(): void {
		$this->users['ann@example.test'] = 7;
		OptOutMemory::remember( array( 'ann@example.test' ) );

		self::assertTrue( OptOutMemory::forget( 'billing@example.test', 7 ) );
		self::assertArrayNotHasKey( '7:' . OptOutMemory::USER_META, $this->user_meta );
	}
}

