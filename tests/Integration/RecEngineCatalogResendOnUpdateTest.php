<?php
/**
 * Integration: the update restarts the products import once on every
 * connected store (CON-527).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Activation;
use Smaily\Connect\Smaily\BackfillJobInterface;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Backfill\AbstractBackfillJob;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\EnvSeed;

final class RecEngineCatalogResendOnUpdateTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			self::markTestSkipped( 'Action Scheduler not active.' );
		}
		EnvScrub::reset();
	}

	protected function tearDown(): void {
		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP );
		EnvScrub::reset();
		parent::tearDown();
	}

	public function test_a_connected_store_restarts_the_products_import_once(): void {
		EnvSeed::connect();

		Activation::run();

		$row = AbstractBackfillJob::read_state( 'products' );
		self::assertIsArray( $row );
		self::assertSame( BackfillJobInterface::STATUS_RUNNING, $row['status'] );
		self::assertTrue( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ) );
		self::assertSame( '1', get_option( Activation::OPTION_CATALOG_RESENT ) );

		as_unschedule_all_actions( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP );
		Activation::resend_catalog_once();
		self::assertFalse( as_has_scheduled_action( BackfillJobInterface::TICK_HOOK, array( 'job_type' => 'products' ), EventQueue::AS_GROUP ), 'Once.' );
	}

	public function test_a_store_that_is_not_connected_restarts_nothing(): void {
		Activation::resend_catalog_once();

		self::assertNull( AbstractBackfillJob::read_state( 'products' ) );
		self::assertSame( '1', get_option( Activation::OPTION_CATALOG_RESENT ) );
	}
}
