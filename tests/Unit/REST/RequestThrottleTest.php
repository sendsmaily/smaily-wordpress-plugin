<?php
/**
 * The public routes' counter is a fixed window: a hit never moves the end of
 * the window it falls in (CON-478 audit, S-L4).
 *
 * @package Smaily\Connect\Tests\Unit\REST
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\REST\RequestThrottle;

final class RequestThrottleTest extends TestCase {

	private const KEY = 'smly_test_rl';

	/** @var array<string, array{value: mixed, ttl: int}> */
	private array $transients = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->transients = array();
		Functions\when( 'get_transient' )->alias(
			function ( string $key ) {
				return $this->transients[ $key ]['value'] ?? false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( string $key, $value, int $ttl ): bool {
				$this->transients[ $key ] = array(
					'value' => $value,
					'ttl'   => $ttl,
				);
				return true;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_a_hit_does_not_move_the_end_of_its_window(): void {
		RequestThrottle::exceeded( self::KEY, 5, 60 );
		$this->age( 50 );

		self::assertFalse( RequestThrottle::exceeded( self::KEY, 5, 60 ) );
		self::assertLessThanOrEqual( 10, $this->transients[ self::KEY ]['ttl'], 'The window ends 60 s after its first hit, not after the last one.' );
		self::assertGreaterThanOrEqual( 1, $this->transients[ self::KEY ]['ttl'] );
	}

	public function test_a_trickle_of_hits_cannot_keep_a_full_bucket_closed(): void {
		for ( $i = 1; $i <= 5; $i++ ) {
			self::assertFalse( RequestThrottle::exceeded( self::KEY, 5, 60 ) );
		}
		$this->age( 50 );
		self::assertTrue( RequestThrottle::exceeded( self::KEY, 5, 60 ), 'Past the ceiling inside the window.' );

		$this->age( 10 );
		self::assertFalse( RequestThrottle::exceeded( self::KEY, 5, 60 ), 'A new window starts once the first one is over.' );
	}

	public function test_a_counter_stored_by_an_older_version_starts_a_new_window(): void {
		$this->transients[ self::KEY ] = array(
			'value' => 9,
			'ttl'   => 60,
		);

		self::assertFalse( RequestThrottle::exceeded( self::KEY, 5, 60 ) );
	}

	/** Move the stored window's start $seconds into the past. */
	private function age( int $seconds ): void {
		$value          = $this->transients[ self::KEY ]['value'];
		$value['start'] -= $seconds;
		$this->transients[ self::KEY ]['value'] = $value;
	}
}
