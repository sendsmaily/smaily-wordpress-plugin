<?php
/**
 * Migrator unit tests — exercise discovery + version-gating logic without
 * standing up a real WP install. The dbDelta() call inside apply() is the
 * one bit we can't test here; the integration suite (added later) covers
 * that path against a real test database.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\DB;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Constants;
use Smaily\Connect\DB\Migrator;
use Smaily\Connect\Tests\Unit\Support\SchemaColumnWpdb;

final class MigratorTest extends TestCase {

	private string $tmp_dir = '';

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->tmp_dir = sys_get_temp_dir() . '/smaily-migrator-' . uniqid();
		mkdir( $this->tmp_dir, 0777, true );
	}

	protected function tearDown(): void {
		Migrator::forget_schema_check();
		$this->remove_dir( $this->tmp_dir );
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_discover_returns_empty_array_when_directory_is_missing(): void {
		$migrator = new Migrator( $this->tmp_dir . '/does-not-exist' );
		self::assertSame( array(), $migrator->discover() );
	}

	public function test_discover_picks_up_files_matching_nnn_dash_slug_sql(): void {
		$this->seed_file( '001-create-event-queue.sql', 'CREATE TABLE foo;' );
		$this->seed_file( '002-create-backfill-job.sql', 'CREATE TABLE bar;' );

		$migrator = new Migrator( $this->tmp_dir );
		$found    = $migrator->discover();

		self::assertSame( array( 1, 2 ), array_keys( $found ) );
		self::assertStringEndsWith( '001-create-event-queue.sql', $found[1] );
		self::assertStringEndsWith( '002-create-backfill-job.sql', $found[2] );
	}

	public function test_discover_ignores_legacy_php_files_and_unnumbered_sql(): void {
		$this->seed_file( '001-create-event-queue.sql', 'CREATE TABLE foo;' );
		$this->seed_file( 'upgrade-1-3-0.php', '<?php // legacy' );
		$this->seed_file( 'create-something.sql', 'CREATE TABLE no_number;' );
		$this->seed_file( 'index.php', '<?php' );

		$migrator = new Migrator( $this->tmp_dir );
		$found    = $migrator->discover();

		self::assertSame( array( 1 ), array_keys( $found ) );
	}

	public function test_discover_sorts_numerically_not_lexically(): void {
		$this->seed_file( '001-a.sql', 'x' );
		$this->seed_file( '010-b.sql', 'x' );
		$this->seed_file( '002-c.sql', 'x' );
		$this->seed_file( '011-d.sql', 'x' );

		$migrator = new Migrator( $this->tmp_dir );
		$found    = $migrator->discover();

		self::assertSame(
			array( 1, 2, 10, 11 ),
			array_keys( $found ),
			'Migrations must sort numerically — lexical sort would put 010/011 before 002.'
		);
	}

	public function test_migrate_does_nothing_when_no_migrations_exist(): void {
		Functions\expect( 'get_option' )
			->once()
			->with( Constants::OPTION_SCHEMA_VERSION, 0 )
			->andReturn( 0 );

		Functions\expect( 'update_option' )->never();

		$migrator = new Migrator( $this->tmp_dir );
		self::assertSame( array(), $migrator->migrate() );
	}

	public function test_migrate_skips_versions_at_or_below_current(): void {
		$this->seed_file( '001-a.sql', 'CREATE TABLE foo;' );
		$this->seed_file( '002-b.sql', 'CREATE TABLE bar;' );

		Functions\expect( 'get_option' )
			->once()
			->with( Constants::OPTION_SCHEMA_VERSION, 0 )
			->andReturn( 2 );

		Functions\expect( 'update_option' )->never();

		$migrator = new Migrator( $this->tmp_dir );
		self::assertSame( array(), $migrator->migrate() );
	}

	public function test_discover_skips_zero_or_negative_version_prefix(): void {
		$this->seed_file( '000-zero.sql', 'x' );
		$this->seed_file( '001-real.sql', 'x' );

		$migrator = new Migrator( $this->tmp_dir );
		$found    = $migrator->discover();

		self::assertSame( array( 1 ), array_keys( $found ) );
	}

	public function test_migrate_applies_new_versions_and_records_each_in_option(): void {
		$this->seed_file(
			'001-create-foo.sql',
			'CREATE TABLE {prefix}smly_plus_foo (id BIGINT) {charset_collate};'
		);
		$this->seed_file(
			'002-create-bar.sql',
			'CREATE TABLE {prefix}smly_plus_bar (id BIGINT) {charset_collate};'
		);

		$GLOBALS['wpdb'] = new class() {
			public string $prefix = 'wp_';
			public function get_charset_collate(): string {
				return 'DEFAULT CHARSET=utf8mb4';
			}
		};

		Functions\expect( 'get_option' )
			->once()
			->with( Constants::OPTION_SCHEMA_VERSION, 0 )
			->andReturn( 0 );

		$option_writes = array();
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value, $autoload = null ) use ( &$option_writes ): bool {
				$option_writes[] = compact( 'key', 'value' );
				return true;
			}
		);

		// dbDelta() is a WP-Admin upgrade.php helper. Brain Monkey doesn't
		// auto-load wp-admin/includes; stub the function so apply() doesn't
		// crash on require_once. The test asserts only that apply() reached
		// this stub with the substituted SQL.
		$dbdelta_calls = array();
		Functions\when( 'dbDelta' )->alias(
			static function ( string $sql ) use ( &$dbdelta_calls ): array {
				$dbdelta_calls[] = $sql;
				return array();
			}
		);

		$migrator = new Migrator( $this->tmp_dir );
		$applied  = $migrator->migrate();

		self::assertSame( array( 1, 2 ), $applied );

		self::assertCount( 2, $dbdelta_calls );
		// {prefix} → wp_ + {charset_collate} → DEFAULT CHARSET=utf8mb4
		self::assertStringContainsString( 'CREATE TABLE wp_smly_plus_foo', $dbdelta_calls[0] );
		self::assertStringContainsString( 'DEFAULT CHARSET=utf8mb4', $dbdelta_calls[0] );
		self::assertStringContainsString( 'CREATE TABLE wp_smly_plus_bar', $dbdelta_calls[1] );

		// Schema-version option was updated after each migration, not just
		// at the end — so a crash on file N+1 doesn't re-run file N.
		self::assertCount( 2, $option_writes );
		self::assertSame( 1, $option_writes[0]['value'] );
		self::assertSame( 2, $option_writes[1]['value'] );
		self::assertSame( Constants::OPTION_SCHEMA_VERSION, $option_writes[0]['key'] );
	}

	public function test_migrate_resumes_from_partial_state(): void {
		$this->seed_file( '001-a.sql', 'CREATE TABLE {prefix}foo (id BIGINT);' );
		$this->seed_file( '002-b.sql', 'CREATE TABLE {prefix}bar (id BIGINT);' );
		$this->seed_file( '003-c.sql', 'CREATE TABLE {prefix}baz (id BIGINT);' );

		$GLOBALS['wpdb'] = new class() {
			public string $prefix = 'wp_';
			public function get_charset_collate(): string {
				return '';
			}
		};

		// Migration 1 already applied (schema_version = 1) — migrate() should
		// pick up at 2 and apply 2 + 3 only.
		Functions\when( 'get_option' )->justReturn( 1 );

		$option_writes = array();
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$option_writes ): bool {
				$option_writes[] = $value;
				return true;
			}
		);

		$dbdelta_calls = 0;
		Functions\when( 'dbDelta' )->alias(
			static function () use ( &$dbdelta_calls ): array {
				++$dbdelta_calls;
				return array();
			}
		);

		$applied = ( new Migrator( $this->tmp_dir ) )->migrate();

		self::assertSame( array( 2, 3 ), $applied );
		self::assertSame( 2, $dbdelta_calls );
		self::assertSame( array( 2, 3 ), $option_writes );
	}

	public function test_migrate_skips_empty_files_without_calling_dbdelta(): void {
		$this->seed_file( '001-empty.sql', '' );

		$GLOBALS['wpdb'] = new class() {
			public string $prefix = 'wp_';
			public function get_charset_collate(): string {
				return '';
			}
		};

		Functions\when( 'get_option' )->justReturn( 0 );

		$option_writes = array();
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$option_writes ): bool {
				$option_writes[] = $value;
				return true;
			}
		);

		$dbdelta_calls = 0;
		Functions\when( 'dbDelta' )->alias(
			static function () use ( &$dbdelta_calls ) {
				++$dbdelta_calls;
				return array();
			}
		);

		$applied = ( new Migrator( $this->tmp_dir ) )->migrate();

		self::assertSame( array( 1 ), $applied, 'Empty file still counts as applied (idempotent no-op).' );
		self::assertSame( 0, $dbdelta_calls, 'No dbDelta call for empty SQL content.' );
		self::assertSame( array( 1 ), $option_writes );
	}

	public function test_discover_picks_up_numbered_php_migrations_beside_sql(): void {
		// CON-182: a `.php` migration carries a step dbDelta() cannot run
		// (it silently ignores DROP TABLE). The legacy `upgrade-*.php` and
		// `index.php` still stay out.
		$this->seed_file( '011-a.sql', 'x' );
		$this->seed_file( '012-drop-retired-tables.php', '<?php return static function (): bool { return true; };' );
		$this->seed_file( 'upgrade-1-3-0.php', '<?php // legacy' );
		$this->seed_file( 'index.php', '<?php' );

		$found = ( new Migrator( $this->tmp_dir ) )->discover();

		self::assertSame( array( 11, 12 ), array_keys( $found ) );
		self::assertStringEndsWith( '012-drop-retired-tables.php', $found[12] );
	}

	public function test_migrate_runs_a_php_migration_and_records_its_version(): void {
		$GLOBALS['smly_migrator_test_calls'] = array();
		$this->seed_php_step( '001-step.php', 1, true );

		Functions\when( 'get_option' )->justReturn( 0 );
		$option_writes = array();
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$option_writes ): bool {
				$option_writes[] = $value;
				return true;
			}
		);

		$applied = ( new Migrator( $this->tmp_dir ) )->migrate();

		self::assertSame( array( 1 ), $applied );
		self::assertSame( array( 1 ), $GLOBALS['smly_migrator_test_calls'] );
		self::assertSame( array( 1 ), $option_writes );
	}

	public function test_a_php_migration_that_returns_false_stops_the_run_without_recording_it(): void {
		$GLOBALS['smly_migrator_test_calls'] = array();
		$this->seed_php_step( '001-step.php', 1, true );
		$this->seed_php_step( '002-retry-later.php', 2, false );
		$this->seed_php_step( '003-after.php', 3, true );

		Functions\when( 'get_option' )->justReturn( 0 );
		$option_writes = array();
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$option_writes ): bool {
				$option_writes[] = $value;
				return true;
			}
		);

		$applied = ( new Migrator( $this->tmp_dir ) )->migrate();

		self::assertSame( array( 1 ), $applied, 'Version 2 is not recorded, so the next update retries it.' );
		self::assertSame( array( 1 ), $option_writes );
		self::assertSame( array( 1, 2 ), $GLOBALS['smly_migrator_test_calls'], 'No later migration runs ahead of the one that has to be retried.' );
	}

	/**
	 * CON-282: migration 012 failing held back 013, and the 3.21.0 code ran
	 * on a table without the column it writes.
	 */
	public function test_a_deferred_php_migration_lets_the_later_ones_run_and_is_retried_first(): void {
		$GLOBALS['smly_migrator_test_calls'] = array();
		$GLOBALS['smly_migrator_test_done']  = false;
		$this->seed_file(
			'001-retry-later.php',
			'<?php return static function () { $GLOBALS["smly_migrator_test_calls"][] = 1; return $GLOBALS["smly_migrator_test_done"] ? true : \\Smaily\\Connect\\DB\\Migrator::DEFERRED; };'
		);
		$this->seed_php_step( '002-after.php', 2, true );

		$options = array();
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = false ) use ( &$options ) {
				return $options[ $key ] ?? $default;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( string $key, $value ) use ( &$options ): bool {
				$options[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			static function ( string $key ) use ( &$options ): bool {
				unset( $options[ $key ] );
				return true;
			}
		);

		self::assertSame( array( 2 ), ( new Migrator( $this->tmp_dir ) )->migrate(), 'Version 2 runs although 1 is not done.' );
		self::assertSame( 2, $options[ Constants::OPTION_SCHEMA_VERSION ] );
		self::assertSame( array( 1 ), $options[ Migrator::OPTION_DEFERRED ] );

		self::assertSame( array(), ( new Migrator( $this->tmp_dir ) )->migrate(), 'Still not done: still deferred.' );
		self::assertSame( array( 1 ), $options[ Migrator::OPTION_DEFERRED ] );

		$GLOBALS['smly_migrator_test_done'] = true;
		self::assertSame( array( 1 ), ( new Migrator( $this->tmp_dir ) )->migrate(), 'The next update retries it first.' );
		self::assertArrayNotHasKey( Migrator::OPTION_DEFERRED, $options );
		self::assertSame( array( 1, 2, 1, 1 ), $GLOBALS['smly_migrator_test_calls'], 'Version 2 ran once; 1 on every call until done.' );
	}

	public function test_the_required_schema_version_is_the_highest_migration(): void {
		$found = ( new Migrator() )->discover();

		self::assertSame( max( array_keys( $found ) ), Migrator::REQUIRED_VERSION, 'CON-282: the background imports wait for the schema this code writes.' );
	}

	public function test_the_schema_is_ready_once_the_required_version_is_stored(): void {
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( true );
		$stored          = Migrator::REQUIRED_VERSION - 1;
		Functions\when( 'get_option' )->alias(
			static function () use ( &$stored ) {
				return $stored;
			}
		);

		self::assertFalse( Migrator::schema_ready() );
		self::assertFalse( Migrator::schema_failed(), 'Before the update the imports wait.' );
		self::assertSame( 0, $GLOBALS['wpdb']->reads, 'The column is not read before the version is there.' );
		$stored = Migrator::REQUIRED_VERSION;
		self::assertTrue( Migrator::schema_ready() );
		self::assertFalse( Migrator::schema_failed() );
	}

	/**
	 * CON-291: dbDelta() reports nothing, so a refused ALTER is recorded as
	 * applied. The version is there, the column is not: not ready, failed.
	 */
	public function test_a_recorded_version_without_its_column_is_failed_not_ready(): void {
		$GLOBALS['wpdb'] = new SchemaColumnWpdb( false );
		Functions\when( 'get_option' )->justReturn( Migrator::REQUIRED_VERSION );

		self::assertFalse( Migrator::schema_ready() );
		self::assertTrue( Migrator::schema_failed() );
		self::assertSame( "SHOW COLUMNS FROM wp_smly_plus_backfill_job LIKE 'sent_count'", $GLOBALS['wpdb']->last_sql );
	}

	public function test_a_column_read_error_is_neither_ready_nor_failed_and_is_asked_again(): void {
		$wpdb            = new SchemaColumnWpdb( null );
		$GLOBALS['wpdb'] = $wpdb;
		Functions\when( 'get_option' )->justReturn( Migrator::REQUIRED_VERSION );

		self::assertFalse( Migrator::schema_ready() );
		self::assertFalse( Migrator::schema_failed(), 'A database error decides nothing.' );

		$wpdb->present = true;
		self::assertTrue( Migrator::schema_ready(), 'An error is not remembered.' );
	}

	public function test_the_column_is_read_once_a_request_until_a_migration_run(): void {
		$wpdb            = new SchemaColumnWpdb( false );
		$GLOBALS['wpdb'] = $wpdb;
		Functions\when( 'get_option' )->justReturn( Migrator::REQUIRED_VERSION );

		self::assertTrue( Migrator::schema_failed() );
		$wpdb->present = true;
		self::assertFalse( Migrator::schema_ready(), 'Remembered for the request.' );
		self::assertTrue( Migrator::schema_failed() );
		self::assertSame( 1, $wpdb->reads, 'One read for every check of the request.' );

		( new Migrator( $this->tmp_dir ) )->migrate();

		self::assertTrue( Migrator::schema_ready(), 'A migration run reads the column again.' );
		self::assertSame( 2, $wpdb->reads );
	}

	/**
	 * 3.32.0 audit L1: a server with `lower_case_table_names=1` lists a
	 * table of the prefix `WP_` in lower case; the table is still there.
	 */
	public function test_a_table_listed_in_lower_case_is_found(): void {
		$GLOBALS['wpdb'] = new class() {
			/** @var string */
			public $prefix = 'WP_';

			/** @var string */
			public $last_error = '';

			public function esc_like( string $text ): string {
				return $text;
			}

			/** @param mixed ...$args */
			public function prepare( string $sql, ...$args ): string {
				return (string) $args[0];
			}

			/** The server folds the name it lists. */
			public function get_var( string $table ): string {
				return strtolower( $table );
			}
		};
		Functions\when( 'get_option' )->justReturn( 15 );

		self::assertTrue( Migrator::table_ready( 15, 'smly_plus_opt_out' ) );
		unset( $GLOBALS['wpdb'] );
	}

	/**
	 * A `.php` migration that records its call and answers $result.
	 */
	private function seed_php_step( string $name, int $id, bool $result ): void {
		$this->seed_file(
			$name,
			sprintf(
				'<?php return static function (): bool { $GLOBALS["smly_migrator_test_calls"][] = %d; return %s; };',
				$id,
				$result ? 'true' : 'false'
			)
		);
	}

	private function seed_file( string $name, string $contents ): void {
		file_put_contents( $this->tmp_dir . '/' . $name, $contents );
	}

	private function remove_dir( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		foreach ( (array) glob( $dir . '/*' ) as $entry ) {
			is_dir( $entry ) ? $this->remove_dir( $entry ) : unlink( $entry );
		}

		rmdir( $dir );
	}
}
