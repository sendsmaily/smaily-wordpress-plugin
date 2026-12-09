<?php
/**
 * Integration: two requests that find one abandoned upgrade lock (CON-70).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Support\UpgradeLock;

/**
 * A lock older than UpgradeLock::TTL is taken over. Two requests that both
 * read the same stale value must not both come away holding the lock: only
 * one runs the upgrade.
 */
final class UpgradeLockTakeoverTest extends TestCase {

	/** @var callable|null The `query` filter of the free-lock race. */
	private $race = null;

	protected function setUp(): void {
		parent::setUp();
		$this->forget_lock();
	}

	protected function tearDown(): void {
		remove_all_filters( 'option_' . UpgradeLock::OPTION );
		if ( null !== $this->race ) {
			remove_filter( 'query', $this->race );
			$this->race = null;
		}
		$this->forget_lock();
		parent::tearDown();
	}

	public function test_two_takeovers_of_one_stale_value_leave_one_holder(): void {
		add_option( UpgradeLock::OPTION, (string) ( time() - UpgradeLock::TTL - 1 ), '', false );
		$seen = (string) get_option( UpgradeLock::OPTION );

		$first  = new class() extends UpgradeLock {
			public function take_over_seen( string $seen ): bool {
				return $this->take_over( $seen );
			}
		};
		$second = new class() extends UpgradeLock {
			public function take_over_seen( string $seen ): bool {
				return $this->take_over( $seen );
			}
		};

		$results = array( $first->take_over_seen( $seen ), $second->take_over_seen( $seen ) );

		self::assertSame( array( true, false ), $results, 'Only the first takeover of the stale value may win.' );
		wp_cache_delete( UpgradeLock::OPTION, 'options' );
		self::assertGreaterThan( time() - 5, (int) get_option( UpgradeLock::OPTION ), 'The winner restamps the lock time.' );
	}

	public function test_a_second_request_that_read_the_same_stale_lock_does_not_also_acquire_it(): void {
		add_option( UpgradeLock::OPTION, (string) ( time() - UpgradeLock::TTL - 1 ), '', false );

		// Request B runs to the end at the moment request A has read the stale
		// value in acquire() and not yet written — the race of two requests.
		$other = null;
		$armed = true;
		add_filter(
			'option_' . UpgradeLock::OPTION,
			static function ( $value ) use ( &$armed, &$other ) {
				$inside_add_option = in_array( 'add_option', array_column( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ), 'function' ), true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Finds acquire()'s own read.
				if ( $armed && ! $inside_add_option ) {
					$armed = false;
					$other = ( new UpgradeLock() )->acquire();
				}
				return $value;
			}
		);

		$this_request = ( new UpgradeLock() )->acquire();

		self::assertTrue( $other, 'The request that wrote first takes the abandoned lock.' );
		self::assertFalse( $this_request, 'A request that read the same stale lock must not take it too.' );
	}

	public function test_two_requests_that_both_find_the_lock_free_leave_one_holder(): void {
		// Request B runs to the end at the moment request A has found the lock
		// free and is about to write it — the race of two requests at the
		// start of an update (CQ-L2).
		$other = null;
		$armed = true;
		$this->race = static function ( string $sql ) use ( &$armed, &$other ): string {
			if ( $armed && 0 === stripos( ltrim( $sql ), 'INSERT' ) && false !== strpos( $sql, UpgradeLock::OPTION ) ) {
				$armed = false;
				// B writes in a later second, so an upsert would overwrite it.
				sleep( 1 );
				$other = ( new UpgradeLock() )->acquire();
			}
			return $sql;
		};
		add_filter( 'query', $this->race );

		$this_request = ( new UpgradeLock() )->acquire();

		self::assertTrue( $other, 'The request that wrote first takes the free lock.' );
		self::assertFalse( $this_request, 'A request that found the same lock free must not take it too.' );
	}

	public function test_a_live_lock_cached_as_absent_is_not_taken(): void {
		add_option( UpgradeLock::OPTION, (string) time(), '', false );
		// This request cached the key as absent before another request took it.
		wp_cache_set( 'notoptions', array( UpgradeLock::OPTION => true ), 'options' );

		self::assertFalse( ( new UpgradeLock() )->acquire(), 'A live lock is not taken because of a stale cache.' );
		wp_cache_delete( 'notoptions', 'options' );
		self::assertGreaterThan( time() - 5, (int) get_option( UpgradeLock::OPTION ), 'The holder keeps its lock.' );
	}

	private function forget_lock(): void {
		delete_option( UpgradeLock::OPTION );
		wp_cache_delete( UpgradeLock::OPTION, 'options' );
	}
}
