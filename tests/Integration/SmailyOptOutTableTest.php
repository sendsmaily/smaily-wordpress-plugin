<?php
/**
 * Integration: the store's record of Smaily opt-outs stays small and fast on
 * a large Smaily account (CON-523).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Privacy\GdprHandler;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Smaily\CartSessionStore;
use Smaily\Connect\Smaily\OptOutMemory;
use Smaily\Connect\Smaily\OptOutStore;
use Smaily\Connect\Smaily\RecEngine\IngestQueue;
use Smaily\Connect\Smaily\StockAlertGuests;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\OptOutRows;

/**
 * Against the real MariaDB table, the real Migrator and the real migrations
 * 015 and 016, the real personal-data eraser, and OptOutMemory's own entry
 * points (record() is what the sync-back action calls with a page,
 * holds_back() what the Flusher and the contact import ask). The SQL each
 * call sends is read off WordPress's `query` filter.
 */
final class SmailyOptOutTableTest extends TestCase {

	/** The schema of 3.31.0: migrations up to 014. */
	private const SCHEMA_3_31_0 = 14;

	/** The large account the criteria speak of. */
	private const SEEDED_ROWS = 50000;

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		Migrator::forget_schema_check();
		self::assertTrue( OptOutStore::ready(), 'The suite runs on the current schema.' );
	}

	protected function tearDown(): void {
		global $wpdb;
		// Leave the schema as the rest of the suite expects it: 015 recreates
		// a dropped table, 016 moves any option a test left.
		$suppressed = $wpdb->suppress_errors( true );
		update_option( Constants::OPTION_SCHEMA_VERSION, self::SCHEMA_3_31_0, false );
		( new Migrator() )->migrate();
		delete_option( Migrator::OPTION_DEFERRED );
		$wpdb->suppress_errors( $suppressed );
		EnvScrub::reset();
		Migrator::forget_schema_check();
		parent::tearDown();
	}

	/**
	 * Criterion 1: with 50,000 addresses remembered, recording one more
	 * writes that one row — one INSERT of one row, no option rewritten.
	 */
	public function test_recording_one_more_address_writes_only_its_row(): void {
		$this->seed_rows( self::SEEDED_ROWS );
		$email = 'one-more@example.test';

		$statements = $this->statements( static fn () => OptOutMemory::record( array( $email => true ) ) );

		// Beside it, one statement deletes the address's open back-in-stock
		// requests as a guest (CON-515, 3.33.0 audit L2).
		$guest_deletes = array_values( preg_grep( '/^DELETE FROM ' . preg_quote( $GLOBALS['wpdb']->prefix . StockAlertGuests::TABLE_SUFFIX, '/' ) . ' /', $this->writes( $statements ) ) );
		self::assertCount( 1, $guest_deletes );
		$writes = $this->opt_out_writes( $statements );
		self::assertCount( 1, $writes, 'One statement writes: ' . implode( ' | ', $writes ) );
		self::assertStringStartsWith( 'INSERT INTO ' . OptOutStore::table(), $writes[0] );
		self::assertSame( 1, preg_match_all( "/\\('[0-9a-f]{32}'/", $writes[0] ), 'One row in it.' );
		self::assertStringContainsString( "'" . OptOutRows::key( $email ) . "'", $writes[0] );
		self::assertSame( 1, $this->rows_affected(), 'The database wrote one row.' );
		self::assertSame( self::SEEDED_ROWS + 1, OptOutRows::count() );

		// The same address again: the row keeps its first date, nothing changes.
		$at         = OptOutMemory::remembered_at( $email );
		$statements = $this->statements( static fn () => OptOutMemory::record( array( $email => true ) ) );
		self::assertCount( 1, $this->opt_out_writes( $statements ) );
		self::assertSame( 0, $this->rows_affected(), 'Nothing rewritten.' );
		self::assertSame( $at, OptOutMemory::remembered_at( $email ) );

		// An opt-in in Smaily deletes that one row.
		$statements = $this->statements( static fn () => OptOutMemory::record( array( $email => false ) ) );
		$writes     = $this->writes( $statements );
		self::assertCount( 1, $writes );
		self::assertStringStartsWith( 'DELETE FROM ' . OptOutStore::table() . " WHERE address_hash IN ('", $writes[0] );
		self::assertSame( self::SEEDED_ROWS, OptOutRows::count() );
	}

	/**
	 * Criterion 2: with 50,000 addresses remembered, checking one address is
	 * one primary-key read of its row.
	 */
	public function test_checking_one_address_reads_only_its_row(): void {
		$this->seed_rows( self::SEEDED_ROWS );
		$email = 'held@example.test';
		OptOutMemory::record( array( $email => true ) );
		OptOutMemory::holds_back( array( 'email' => 'warm-up@example.test' ) );

		$held       = null;
		$statements = $this->statements(
			static function () use ( $email, &$held ): void {
				$held = OptOutMemory::holds_back( array( 'email' => $email ) );
			}
		);

		self::assertTrue( $held );
		$this->assert_one_row_read( $statements, $email );
	}

	/**
	 * The common case: with 50,000 addresses remembered, checking an address
	 * the store does not remember is one primary-key read of the table and
	 * no option read — after the move nothing looks for the 3.31.0 options.
	 * The WP user lookup by address is the other statement it sends.
	 */
	public function test_checking_an_address_not_remembered_reads_only_its_row(): void {
		$this->seed_rows( self::SEEDED_ROWS );
		$email = 'not-remembered@example.test';
		OptOutMemory::holds_back( array( 'email' => 'warm-up@example.test' ) );

		$held       = null;
		$statements = $this->statements(
			static function () use ( $email, &$held ): void {
				$held = OptOutMemory::holds_back( array( 'email' => $email ) );
			}
		);

		self::assertFalse( $held );
		global $wpdb;
		$store = array_values( preg_grep( '/' . preg_quote( $wpdb->options, '/' ) . '|' . preg_quote( OptOutStore::table(), '/' ) . '/', $statements ) );
		self::assertCount( 1, $store, 'One option or table statement: ' . implode( ' | ', $store ) );
		$this->assert_one_row_read( $store, $email );
	}

	/**
	 * Criterion 4: after a personal-data erasure the address stays held back,
	 * and checking it is again one primary-key read of its row.
	 */
	public function test_checking_an_erased_address_reads_only_its_row(): void {
		$this->seed_rows( self::SEEDED_ROWS );
		$email = 'erased@example.test';
		OptOutMemory::record( array( $email => true ) );

		$erased = $this->eraser( $email );
		self::assertTrue( $erased['items_removed'] );
		self::assertSame( array( null, '1' ), OptOutRows::of( $email ), 'Only the hash stays, on the suppression list.' );

		$held       = null;
		$statements = $this->statements(
			static function () use ( $email, &$held ): void {
				$held = OptOutMemory::holds_back( array( 'email' => $email ) );
			}
		);

		self::assertTrue( $held );
		$this->assert_one_row_read( $statements, $email );
	}

	/**
	 * Criterion 3: a store updated from 3.31.0 keeps every record it holds —
	 * before the update the options answer and the table is never named;
	 * the update moves every hash, time and flag and deletes the options.
	 */
	public function test_the_update_from_3_31_0_keeps_every_record(): void {
		global $wpdb;
		$this->drop_table();
		$this->set_schema( self::SCHEMA_3_31_0 );
		list( $dated, $suppressed ) = $this->seed_options( 5000, 4990, 5010 );

		$answers    = array();
		$statements = $this->statements(
			static function () use ( &$answers ): void {
				$answers = array(
					OptOutStore::ready(),
					OptOutMemory::remembered_at( 'moved-0@example.test' ),
					OptOutMemory::suppressed( 'moved-4995@example.test' ),
					OptOutMemory::remembers( 'moved-5009@example.test' ),
					OptOutMemory::remembers( 'nobody@example.test' ),
				);
			}
		);
		self::assertSame( array( false, 1700000000, true, true, false ), $answers, 'Before the update the options answer.' );
		self::assertSame( array(), preg_grep( '/' . preg_quote( OptOutStore::table(), '/' ) . '/', $statements ), 'No query names the table before the update.' );

		self::assertSame( array( 15, 16 ), array_slice( ( new Migrator() )->migrate(), 0, 2 ), 'A later migration may follow them.' );

		self::assertTrue( OptOutStore::ready() );
		$this->assert_moved( $dated, $suppressed );
		self::assertSame( 1700000000, OptOutMemory::remembered_at( 'moved-0@example.test' ) );
		self::assertTrue( OptOutMemory::suppressed( 'moved-4995@example.test' ) );
		self::assertSame( 1700004995, OptOutMemory::remembered_at( 'moved-4995@example.test' ), 'A hash in both options keeps its time.' );
		self::assertTrue( OptOutMemory::remembers( 'moved-5009@example.test' ) );
		self::assertFalse( OptOutMemory::remembers( 'nobody@example.test' ) );
		self::assertSame( '', (string) $wpdb->last_error );
	}

	/**
	 * Criterion 3, a re-run: a copy cut off after its first chunk is run
	 * again by the next update (migration 016 deferred) — nothing twice,
	 * nothing lost — and a run over rows already in the table adds nothing.
	 */
	public function test_a_copy_cut_off_part_way_finishes_on_the_next_run(): void {
		list( $dated, $suppressed ) = $this->seed_options( OptOutStore::CHUNK + 500, OptOutStore::CHUNK - 10, OptOutStore::CHUNK + 520 );
		// What the copy leaves when it stops after its first statement.
		$first_chunk = array();
		foreach ( array_slice( $dated, 0, OptOutStore::CHUNK, true ) as $hash => $at ) {
			$first_chunk[ $hash ] = array( $at, false );
		}
		OptOutRows::insert( $first_chunk );

		$this->defer_the_move();
		self::assertSame( 16, ( new Migrator() )->migrate()[0], 'The deferred move runs first; a later migration may follow.' );

		$this->assert_moved( $dated, $suppressed );
		self::assertFalse( get_option( Migrator::OPTION_DEFERRED ), 'The move is no longer deferred.' );

		// The same options again (as a second run would read them): no duplicates, no change.
		update_option( OptOutMemory::OPTION, $dated, false );
		update_option( OptOutMemory::OPTION_SUPPRESSED, $suppressed, false );
		$this->defer_the_move();
		self::assertSame( 16, ( new Migrator() )->migrate()[0] );
		$this->assert_moved( $dated, $suppressed );
	}

	/**
	 * Criterion 3, a database error: the copy keeps the options and answers
	 * DEFERRED; the reads keep answering from them; a later update moves them.
	 */
	public function test_a_failed_copy_keeps_the_options_until_a_later_update(): void {
		global $wpdb;
		$this->drop_table();
		$this->set_schema( OptOutStore::SCHEMA_VERSION );
		list( $dated, $suppressed ) = $this->seed_options( 30, 20, 40 );

		$was = $wpdb->suppress_errors( true );
		self::assertNotContains( 16, ( new Migrator() )->migrate(), 'The copy did not finish.' );
		$wpdb->suppress_errors( $was );

		self::assertSame( array( 16 ), get_option( Migrator::OPTION_DEFERRED ) );
		self::assertSame( $dated, get_option( OptOutMemory::OPTION ) );
		self::assertSame( $suppressed, get_option( OptOutMemory::OPTION_SUPPRESSED ) );
		self::assertFalse( OptOutStore::ready() );
		self::assertTrue( OptOutMemory::remembers( 'moved-0@example.test' ) );
		self::assertTrue( OptOutMemory::suppressed( 'moved-35@example.test' ) );

		// A later update that has the table (here: 015 run again) moves them.
		$this->set_schema( self::SCHEMA_3_31_0 );
		$was = $wpdb->suppress_errors( true );
		( new Migrator() )->migrate();
		$wpdb->suppress_errors( $was );

		$this->assert_moved( $dated, $suppressed );
	}

	/**
	 * Seed both options in the 3.31.0 shape: addresses moved-0 … moved-<n-1>
	 * dated 1700000000 + i, and moved-<from> … moved-<to-1> suppressed (the
	 * ones below <n> are in both).
	 *
	 * @return array{0: array<string, int>, 1: array<string, bool>}
	 */
	private function seed_options( int $n, int $from, int $to ): array {
		$dated      = array();
		$suppressed = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$dated[ OptOutRows::key( "moved-{$i}@example.test" ) ] = 1700000000 + $i;
		}
		for ( $i = $from; $i < $to; $i++ ) {
			$suppressed[ OptOutRows::key( "moved-{$i}@example.test" ) ] = true;
		}
		update_option( OptOutMemory::OPTION, $dated, false );
		update_option( OptOutMemory::OPTION_SUPPRESSED, $suppressed, false );

		return array( $dated, $suppressed );
	}

	/**
	 * Every hash, time and flag is in the table, nothing else, and the options are gone.
	 *
	 * @param array<string, int>  $dated
	 * @param array<string, bool> $suppressed
	 */
	private function assert_moved( array $dated, array $suppressed ): void {
		global $wpdb;
		$rows = OptOutRows::all();

		$expected = array();
		foreach ( $dated as $hash => $at ) {
			$expected[ $hash ] = array( $at, isset( $suppressed[ $hash ] ) ? 1 : 0 );
		}
		foreach ( array_keys( $suppressed ) as $hash ) {
			$expected[ $hash ] = $expected[ $hash ] ?? array( null, 1 );
		}
		ksort( $rows );
		ksort( $expected );
		self::assertSame( $expected, $rows );

		$left = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name IN (%s, %s)",
				OptOutMemory::OPTION,
				OptOutMemory::OPTION_SUPPRESSED
			)
		);
		self::assertSame( 0, $left, 'The options are deleted.' );
	}

	/** Insert $n rows of other addresses straight into the table. */
	private function seed_rows( int $n ): void {
		$rows = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$rows[ md5( 'seed-' . $i ) ] = array( 1700000000 + $i, false );
		}
		OptOutRows::insert( $rows );
		self::assertSame( $n, OptOutRows::count() );
	}

	/**
	 * One statement, and it reads the address's row of the table by its key.
	 *
	 * @param string[] $statements
	 */
	private function assert_one_row_read( array $statements, string $email ): void {
		self::assertCount( 1, $statements, implode( ' | ', $statements ) );
		self::assertMatchesRegularExpression(
			'/^SELECT .* FROM ' . preg_quote( OptOutStore::table(), '/' ) . " WHERE address_hash = '" . OptOutRows::key( $email ) . "'$/",
			$statements[0]
		);
	}

	/** Store schema version $version and read the opt-out state afresh. */
	private function set_schema( int $version ): void {
		update_option( Constants::OPTION_SCHEMA_VERSION, $version, false );
		Migrator::forget_schema_check();
		OptOutMemory::forget_options_check();
	}

	/** The update recorded 016 but deferred it: the next migrate() runs it again first. */
	private function defer_the_move(): void {
		$this->set_schema( 16 );
		update_option( Migrator::OPTION_DEFERRED, array( 16 ), false );
	}

	/**
	 * Every SQL statement $run sends.
	 *
	 * @return string[]
	 */
	private function statements( callable $run ): array {
		$statements = array();
		$record     = static function ( string $query ) use ( &$statements ): string {
			$statements[] = trim( (string) preg_replace( '/\s+/', ' ', $query ) );
			return $query;
		};
		add_filter( 'query', $record );
		try {
			$run();
		} finally {
			remove_filter( 'query', $record );
		}

		return $statements;
	}

	/**
	 * The statements that write — the table or anything else (an option included).
	 *
	 * @param string[] $statements
	 *
	 * @return string[]
	 */
	private function writes( array $statements ): array {
		return array_values( preg_grep( '/^(INSERT|UPDATE|DELETE|REPLACE)\b/i', $statements ) );
	}

	/**
	 * The statements that write the opt-out table.
	 *
	 * @param string[] $statements
	 *
	 * @return string[]
	 */
	private function opt_out_writes( array $statements ): array {
		return array_values(
			array_filter(
				$this->writes( $statements ),
				static fn ( string $statement ): bool => strpos( $statement, OptOutStore::table() ) !== false
			)
		);
	}

	private function rows_affected(): int {
		global $wpdb;

		return (int) $wpdb->rows_affected;
	}

	private function drop_table(): void {
		global $wpdb;
		$wpdb->query( 'DROP TABLE IF EXISTS ' . OptOutStore::table() );
		Migrator::forget_schema_check();
		OptOutMemory::forget_options_check();
	}

	/**
	 * The real personal-data eraser for $email.
	 *
	 * @return array<string, mixed>
	 */
	private function eraser( string $email ): array {
		$handler = new GdprHandler(
			new RecEngineSettings(),
			static function (): \Smaily\Connect\Smaily\RecEngine\Client {
				throw new \RuntimeException( 'engine must not be called while disconnected' );
			},
			new CartSessionStore(),
			Bootstrap::instance()->event_queue(),
			new IngestQueue()
		);
		$handler->register();

		$callbacks = apply_filters( 'wp_privacy_personal_data_erasers', array() );

		return call_user_func( $callbacks['smaily-connect-rec-engine']['callback'], $email, 1 );
	}
}
