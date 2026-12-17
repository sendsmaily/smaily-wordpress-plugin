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
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutReadException;
use Smaily\Connect\Smaily\OptOutStore;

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

	/**
	 * Answer get_userdata() for one user.
	 */
	private function user_data( int $id, string $email ): \WP_User {
		$user             = new \WP_User();
		$user->ID         = $id;
		$user->user_email = $email;
		Functions\when( 'get_userdata' )->alias( static fn ( int $user_id ) => $user_id === $id ? $user : false );

		return $user;
	}

	public function test_a_deleted_user_s_record_stays_with_its_address(): void {
		$this->users['ann@example.test']               = 7;
		$this->user_meta[ '7:' . OptOutMemory::USER_META ] = 1700000000;
		$this->user_data( 7, 'ann@example.test' );

		OptOutMemory::on_user_deleted( 7 );
		// WordPress then deletes the user and its meta.
		unset( $this->users['ann@example.test'], $this->user_meta[ '7:' . OptOutMemory::USER_META ] );

		self::assertSame( 1700000000, OptOutMemory::remembered_at( 'Ann@Example.test' ) );
		self::assertTrue( OptOutMemory::forget( 'ann@example.test' ), 'The same new consent clears it.' );
		self::assertFalse( OptOutMemory::remembers( 'ann@example.test' ) );
	}

	public function test_a_deleted_user_without_a_record_writes_nothing(): void {
		$this->users['bob@example.test'] = 8;
		$this->user_data( 8, 'bob@example.test' );

		OptOutMemory::on_user_deleted( 8 );

		self::assertArrayNotHasKey( OptOutMemory::OPTION, $this->options );
	}

	public function test_an_email_change_keeps_the_old_address_held_back(): void {
		$this->users['new@example.test']               = 7;
		$this->user_meta[ '7:' . OptOutMemory::USER_META ] = 1700000000;
		$this->user_data( 7, 'new@example.test' );
		$before             = new \WP_User();
		$before->ID         = 7;
		$before->user_email = 'old@example.test';

		OptOutMemory::on_profile_update( 7, $before );

		self::assertSame( 1700000000, OptOutMemory::remembered_at( 'old@example.test' ), 'The old address stays held back.' );
		self::assertSame( 1700000000, OptOutMemory::remembered_at( 'new@example.test' ), 'The account keeps its record.' );
	}

	public function test_a_profile_update_that_keeps_the_address_writes_nothing(): void {
		$this->users['ann@example.test']               = 7;
		$this->user_meta[ '7:' . OptOutMemory::USER_META ] = 1700000000;
		$this->user_data( 7, 'ann@example.test' );
		$before             = new \WP_User();
		$before->ID         = 7;
		$before->user_email = 'ANN@example.test';

		OptOutMemory::on_profile_update( 7, $before );

		self::assertArrayNotHasKey( OptOutMemory::OPTION, $this->options );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		Migrator::forget_schema_check();
		OptOutMemory::forget_options_check();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_a_registered_customer_is_remembered_on_the_account(): void {
		$this->users['ann@example.test'] = 7;

		OptOutMemory::record( array( 'ann@example.test' => true ) );

		self::assertGreaterThan( 0, (int) $this->user_meta[ '7:' . OptOutMemory::USER_META ] );
		self::assertArrayNotHasKey( OptOutMemory::OPTION, $this->options, 'No address record beside the account.' );
		self::assertGreaterThan( 0, OptOutMemory::remembered_at( 'ann@example.test' ) );
	}

	public function test_a_guest_address_is_remembered_by_a_keyed_hash_only(): void {
		OptOutMemory::record( array( ' Guest@Example.test ' => true ) );

		$stored = var_export( $this->options[ OptOutMemory::OPTION ], true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
		self::assertStringNotContainsStringIgnoringCase( 'guest@example.test', $stored, 'The address is never stored.' );
		self::assertGreaterThan( 0, OptOutMemory::remembered_at( 'guest@example.test' ), 'Found again from the address.' );
		self::assertSame( 0, OptOutMemory::remembered_at( 'other@example.test' ) );
	}

	public function test_a_contact_sync_of_a_remembered_address_is_held_back_unless_it_unsubscribes(): void {
		OptOutMemory::record( array( 'guest@example.test' => true ) );

		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test' ) ), 'Without a status Smaily would create it subscribed.' );
		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test', 'is_unsubscribed' => 0 ) ), 'Not subscribed again.' );
		self::assertFalse( OptOutMemory::holds_back( array( 'email' => 'guest@example.test', 'is_unsubscribed' => 1 ) ), 'An unsubscribe still goes.' );
		self::assertFalse( OptOutMemory::holds_back( array( 'email' => 'new@example.test' ) ) );
	}

	public function test_forget_clears_the_address_and_the_account(): void {
		OptOutMemory::record( array( 'guest@example.test' => true ) );
		$this->users['ann@example.test'] = 7;
		OptOutMemory::record( array( 'ann@example.test' => true ) );

		self::assertTrue( OptOutMemory::forget( 'guest@example.test' ) );
		self::assertTrue( OptOutMemory::forget( 'ann@example.test' ) );
		self::assertFalse( OptOutMemory::forget( 'ann@example.test' ), 'Nothing left to forget.' );

		self::assertSame( 0, OptOutMemory::remembered_at( 'guest@example.test' ) );
		self::assertSame( 0, OptOutMemory::remembered_at( 'ann@example.test' ) );
	}

	public function test_forget_clears_the_account_of_a_customer_whose_address_differs(): void {
		$this->users['ann@example.test'] = 7;
		OptOutMemory::record( array( 'ann@example.test' => true ) );

		self::assertTrue( OptOutMemory::forget( 'billing@example.test', 7 ) );
		self::assertArrayNotHasKey( '7:' . OptOutMemory::USER_META, $this->user_meta );
	}

	/** An `optin` in Smaily is the person's own new consent: it forgets (Erkki, 2026-12-11). */
	public function test_an_optin_in_smaily_forgets_the_address_and_the_account(): void {
		$this->users['ann@example.test'] = 7;
		OptOutMemory::record(
			array(
				'ann@example.test'   => true,
				'guest@example.test' => true,
			)
		);

		OptOutMemory::record(
			array(
				'ann@example.test'   => false,
				'guest@example.test' => false,
			)
		);

		self::assertFalse( OptOutMemory::remembers( 'ann@example.test' ) );
		self::assertFalse( OptOutMemory::remembers( 'guest@example.test' ) );
		self::assertArrayNotHasKey( '7:' . OptOutMemory::USER_META, $this->user_meta );
	}

	/**
	 * An erasure removes the dated record and keeps only the keyed hash on
	 * the suppression list — the address is still held back.
	 */
	public function test_an_erasure_keeps_only_the_keyed_hash_on_the_suppression_list(): void {
		$this->users['ann@example.test'] = 7;
		OptOutMemory::record(
			array(
				'ann@example.test'   => true,
				'guest@example.test' => true,
			)
		);

		self::assertTrue( OptOutMemory::erase( 'guest@example.test' ) );
		self::assertTrue( OptOutMemory::erase( 'ann@example.test', 7 ) );
		self::assertFalse( OptOutMemory::erase( 'ann@example.test', 7 ), 'No dated record is left to erase.' );

		self::assertSame( 0, OptOutMemory::remembered_at( 'guest@example.test' ) );
		self::assertSame( 0, OptOutMemory::remembered_at( 'ann@example.test' ) );
		self::assertSame( array(), $this->options[ OptOutMemory::OPTION ], 'No date is kept.' );
		self::assertArrayNotHasKey( '7:' . OptOutMemory::USER_META, $this->user_meta );
		self::assertSame(
			array(
				md5( 'keyed:guest@example.test' ) => true,
				md5( 'keyed:ann@example.test' )   => true,
			),
			$this->options[ OptOutMemory::OPTION_SUPPRESSED ],
			'Only the keyed hashes, nothing else.'
		);
		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test' ) ) );
		self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'ann@example.test' ) ) );
	}

	public function test_an_erasure_of_an_address_never_remembered_suppresses_nothing(): void {
		self::assertFalse( OptOutMemory::erase( 'new@example.test' ) );
		self::assertArrayNotHasKey( OptOutMemory::OPTION_SUPPRESSED, $this->options );
	}

	public function test_a_new_consent_clears_the_suppression_list(): void {
		OptOutMemory::record( array( 'guest@example.test' => true ) );
		OptOutMemory::erase( 'guest@example.test' );

		self::assertTrue( OptOutMemory::forget( 'guest@example.test' ), 'A store opt-in.' );
		self::assertFalse( OptOutMemory::remembers( 'guest@example.test' ) );

		OptOutMemory::record( array( 'guest@example.test' => true ) );
		OptOutMemory::erase( 'guest@example.test' );
		OptOutMemory::record( array( 'guest@example.test' => false ) );
		self::assertFalse( OptOutMemory::remembers( 'guest@example.test' ), 'An optin in Smaily.' );
	}

	/**
	 * CON-523: before the update has created the table — schema below 015, or
	 * 015 recorded but the table missing — the options work as before and no
	 * query reads or writes the table.
	 */
	public function test_before_the_table_exists_the_options_are_used_and_the_table_is_never_queried(): void {
		$statements      = array();
		$GLOBALS['wpdb'] = new class( $statements ) {
			/** @var string */
			public $prefix = 'wp_';

			/** @var string */
			public $last_error = '';

			/** @var string[] */
			private array $statements;

			/** @param string[] $statements */
			public function __construct( array &$statements ) {
				$this->statements =& $statements;
			}

			public function esc_like( string $text ): string {
				return $text;
			}

			/** @param mixed ...$args */
			public function prepare( string $query, ...$args ): string {
				return vsprintf( str_replace( '%s', "'%s'", $query ), $args );
			}

			/** No table: SHOW TABLES finds nothing. */
			public function get_var( string $query ): ?string {
				$this->statements[] = $query;
				return null;
			}

			/** @param mixed ...$args */
			public function __call( string $name, array $args ): void {
				throw new \LogicException( 'The opt-out table was queried: ' . $name );
			}
		};

		foreach ( array( OptOutStore::SCHEMA_VERSION - 1, OptOutStore::SCHEMA_VERSION ) as $version ) {
			$this->options = array( Constants::OPTION_SCHEMA_VERSION => $version );
			Migrator::forget_schema_check();

			OptOutMemory::record( array( 'guest@example.test' => true ) );
			self::assertCount( 1, $this->options[ OptOutMemory::OPTION ], (string) $version );
			self::assertTrue( OptOutMemory::holds_back( array( 'email' => 'guest@example.test' ) ) );
			self::assertTrue( OptOutMemory::erase( 'guest@example.test' ) );
			self::assertTrue( OptOutMemory::suppressed( 'guest@example.test' ) );
			self::assertTrue( OptOutMemory::forget( 'guest@example.test' ) );
			self::assertFalse( OptOutMemory::remembers( 'guest@example.test' ) );
		}

		self::assertSame( array( "SHOW TABLES LIKE 'wp_smly_plus_opt_out'" ), $statements, 'Schema 015 without its table: one look, remembered for the request.' );
	}

	/**
	 * 3.32.0 audit L2: a read of the table that fails is not "not
	 * remembered" — the send rule throws, so its caller sends nothing now
	 * and tries again. The exporter's reads and the erasure throw too,
	 * before the erasure changes anything (CON-529).
	 */
	public function test_a_failed_read_of_the_table_throws_instead_of_letting_the_send_through(): void {
		$GLOBALS['wpdb'] = new class() {
			/** @var string */
			public $prefix = 'wp_';

			/** @var string */
			public $last_error = '';

			public function esc_like( string $text ): string {
				return $text;
			}

			/** @param mixed ...$args */
			public function prepare( string $query, ...$args ): string {
				return $query;
			}

			/** The table is there. */
			public function get_var( string $query ): string {
				return 'wp_smly_plus_opt_out';
			}

			/** Its read fails. */
			public function get_row(): ?array {
				$this->last_error = 'Lost connection to server';
				return null;
			}
		};
		$this->options = array( Constants::OPTION_SCHEMA_VERSION => OptOutStore::SCHEMA_VERSION );

		self::assertFalse( OptOutStore::row( md5( 'keyed:guest@example.test' ) ), 'A failed read is told apart from no row.' );
		self::assertFalse( OptOutMemory::holds_back( array( 'email' => 'guest@example.test', 'is_unsubscribed' => 1 ) ), 'An unsubscribe reads nothing and still goes.' );
		foreach ( array( 'remembered_at', 'suppressed', 'erase' ) as $method ) {
			try {
				OptOutMemory::$method( 'guest@example.test' );
				self::fail( $method . '() answered on a failed read.' );
			} catch ( OptOutReadException $e ) {
				self::assertSame( OptOutReadException::REASON, $e->getMessage(), $method );
			}
		}

		$this->expectException( OptOutReadException::class );
		OptOutMemory::holds_back( array( 'email' => 'guest@example.test' ) );
	}
}
