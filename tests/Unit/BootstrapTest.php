<?php
/**
 * Tests for the Bootstrap singleton's lazy-getter object graph.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Multilingual\Router as MultilingualRouter;
use Smaily\Connect\Settings\CredentialSet;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Smaily\AutomationRouter;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\ContactReconciler;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\RecEngine\Backfill\ImportsOnConnect;

final class BootstrapTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Bootstrap::reset_for_tests();
	}

	protected function tearDown(): void {
		Bootstrap::reset_for_tests();
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * CON-291: an upgrade error on an Action Scheduler queue run is logged
	 * with its class and line — never its text — and stays here, so the run
	 * goes on with every plugin's actions. The version is not stamped, so
	 * the next run tries again. On admin_init it still surfaces.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_background_upgrade_error_is_logged_and_not_thrown_into_the_queue_run(): void {
		define( 'WP_DEBUG', true );
		Functions\when( 'get_option' )->justReturn( '0.0.1' );
		// The upgrade lock's INSERT throws.
		$GLOBALS['wpdb'] = new class() {
			public string $options = 'wp_options';

			/** @param mixed ...$args */
			public function prepare( string $sql, ...$args ): string {
				return $sql;
			}

			public function query( string $sql ): int {
				throw new \RuntimeException( 'secret@example.com' );
			}
		};
		$stamped = false;
		Functions\when( 'update_option' )->alias(
			static function () use ( &$stamped ): bool {
				$stamped = true;
				return true;
			}
		);

		$log      = (string) tempnam( sys_get_temp_dir(), 'smly-log' );
		$previous = (string) ini_set( 'error_log', $log );
		try {
			Bootstrap::instance()->maybe_run_upgrade_in_background();
			$written = (string) file_get_contents( $log );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $log );
		}

		self::assertStringContainsString( '[smaily-connect upgrade] background upgrade failed: RuntimeException at BootstrapTest.php:', $written );
		self::assertStringNotContainsString( 'secret@example.com', $written );
		self::assertFalse( $stamped, 'The version is not stamped.' );

		$this->expectException( \RuntimeException::class );
		Bootstrap::instance()->maybe_run_upgrade();
	}

	public function test_event_queue_getter_returns_a_singleton_per_request(): void {
		$bs = Bootstrap::instance();

		$first  = $bs->event_queue();
		$second = $bs->event_queue();

		self::assertInstanceOf( EventQueue::class, $first );
		self::assertSame( $first, $second );
	}

	public function test_workflow_resolver_defaults_to_multilingual_router(): void {
		$resolver = Bootstrap::instance()->workflow_resolver();

		self::assertInstanceOf( MultilingualRouter::class, $resolver );
	}

	public function test_credentials_getter_returns_a_singleton(): void {
		$bs = Bootstrap::instance();

		self::assertSame( $bs->credentials(), $bs->credentials() );
	}

	public function test_contact_sync_tick_no_longer_bridges_the_legacy_mass_send(): void {
		// F3-48.3 regression lock: the daily tick must NOT fire the legacy
		// Cron::smaily_sync_subscribers mass-send (the site-locale language
		// clobber, F3-47). The refresh schedule guards on
		// as_schedule_single_action being absent in the unit context.
		Actions\expectDone( 'smaily_connect_cron_sync_subscribers' )->never();
		Functions\when( 'get_option' )->justReturn( true );

		// CON-511: the unsubscribe sync-back left the daily tick for its own
		// 15-minute action, so the tick builds no Smaily client to read it.
		$creds = $this->createMock( Credentials::class );
		$creds->expects( self::never() )->method( 'get' );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$bs->on_contact_sync_tick();

		$this->addToAssertionCount( 1 );
	}

	/**
	 * CON-511: the unsubscribe sync-back runs on its own action, every 15
	 * minutes — only once setup is finished and contact sync or the welcome
	 * is on (CQ-L3 addendum: a tick subscribes with contact sync off,
	 * CON-510), in every contact sync mode (CON-520). Reading Smaily needs a
	 * client, so a credentials read tells a run from a skip.
	 *
	 * @dataProvider contact_reconcile_gates
	 *
	 * @param array<string, mixed> $options
	 */
	public function test_the_contact_reconcile_reads_smaily_only_behind_its_gates( array $options, bool $reads ): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) use ( $options ) {
				return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
			}
		);
		Functions\when( 'as_get_scheduled_actions' )->justReturn( array( 11 ) );

		$creds = $this->createMock( Credentials::class );
		$creds->expects( $reads ? self::atLeastOnce() : self::never() )->method( 'get' )->willReturn( null );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		// A missing connection is swallowed per account.
		$bs->on_contact_reconcile();

		$this->addToAssertionCount( 1 );
	}

	/**
	 * @return array<string, array{0: array<string, mixed>, 1: bool}>
	 */
	public function contact_reconcile_gates(): array {
		$open = array(
			'smly_plus_setup_completed'              => true,
			'smaily_connect_subscriber_sync_enabled' => '1',
			'smly_plus_contact_sync_mode'            => 'consent',
		);

		return array(
			'every gate open'           => array( $open, true ),
			'setup not finished'        => array( array( 'smly_plus_setup_completed' => false ) + $open, false ),
			'contact sync and the welcome switched off' => array( array( 'smaily_connect_subscriber_sync_enabled' => '' ) + $open, false ),
			'contact sync off, the welcome on' => array(
				array(
					'smaily_connect_subscriber_sync_enabled' => '',
					'smly_plus_welcome_enabled'              => '1',
				) + $open,
				true,
			),
			'all customers mode, contact sync off, the welcome on' => array(
				array(
					'smly_plus_contact_sync_mode'            => 'legitimate_interest',
					'smaily_connect_subscriber_sync_enabled' => '',
					'smly_plus_welcome_enabled'              => '1',
				) + $open,
				true,
			),
			'all customers mode'        => array( array( 'smly_plus_contact_sync_mode' => 'legitimate_interest' ) + $open, true ),
			'checkout opt-in mode'      => array( array( 'smly_plus_contact_sync_mode' => 'checkout_optin' ) + $open, true ),
		);
	}

	public function test_a_contact_reconcile_skips_while_another_one_runs(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				return $key === 'smly_plus_setup_completed' ? true : $default;
			}
		);
		// This run and an earlier one still in progress.
		Functions\expect( 'as_get_scheduled_actions' )
			->once()
			->with(
				array(
					'hook'     => ContactReconciler::HOOK,
					'group'    => ContactReconciler::AS_GROUP,
					'status'   => 'in-progress',
					'per_page' => 2,
				),
				'ids'
			)
			->andReturn( array( 11, 12 ) );

		$creds = $this->createMock( Credentials::class );
		$creds->expects( self::never() )->method( 'get' );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$bs->on_contact_reconcile();

		$this->addToAssertionCount( 1 );
	}

	public function test_contact_sync_tick_waits_for_the_setup_wizard(): void {
		// PRO-2287: an upgraded 2.0.0 store carries working legacy credentials,
		// so without this gate the daily tick called Smaily before the merchant
		// had confirmed setup. Neither step may run: no Smaily client is built
		// (credentials untouched) and no contact-refresh tick is scheduled.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				return $key === 'smly_plus_setup_completed' ? false : $default;
			}
		);
		Functions\expect( 'as_schedule_single_action' )->never();

		$creds = $this->createMock( Credentials::class );
		$creds->expects( self::never() )->method( 'get' );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$bs->on_contact_sync_tick();

		$this->addToAssertionCount( 1 );
	}

	public function test_recurring_job_registration_is_skipped_while_the_marker_is_fresh(): void {
		// PRO-2437: each existence check is a SELECT with a group JOIN on a
		// table that reached 466k rows on a real store, and `init` runs on
		// every request. A fresh marker must short-circuit before the first.
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				return $key === Bootstrap::OPTION_AS_JOBS_VERIFIED ? time() - 60 : $default;
			}
		);
		Functions\expect( 'as_has_scheduled_action' )->never();
		Functions\expect( 'as_schedule_recurring_action' )->never();
		Functions\expect( 'update_option' )->never();

		Bootstrap::instance()->register_action_scheduler_jobs();

		$this->addToAssertionCount( 1 );
	}

	public function test_a_stale_marker_re_verifies_every_job_and_stamps_the_marker(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = null ) {
				return $key === Bootstrap::OPTION_AS_JOBS_VERIFIED
					? time() - Bootstrap::AS_JOBS_VERIFIED_TTL - 1
					: $default;
			}
		);
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'UTC' ) );
		// Every recurring job is checked, and the missing ones re-armed.
		Functions\expect( 'as_has_scheduled_action' )->times( 15 )->andReturn( false );
		Functions\expect( 'as_schedule_recurring_action' )->times( 15 );
		// CON-247: the one-time import start after an update is still to
		// decide (its marker is unset), so its check is armed once.
		Functions\expect( 'as_next_scheduled_action' )
			->once()
			->with( ImportsOnConnect::HOOK, array(), EventQueue::AS_GROUP )
			->andReturn( false );
		Functions\expect( 'as_schedule_single_action' )
			->once()
			->with( \Mockery::type( 'int' ), ImportsOnConnect::HOOK, array(), EventQueue::AS_GROUP );
		Functions\expect( 'update_option' )
			->once()
			->with( Bootstrap::OPTION_AS_JOBS_VERIFIED, \Mockery::type( 'int' ), false );

		Bootstrap::instance()->register_action_scheduler_jobs();

		$this->addToAssertionCount( 1 );
	}

	public function test_smaily_client_throws_when_credentials_missing(): void {
		$creds = $this->createMock( Credentials::class );
		$creds->method( 'get' )->willReturn( null );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$this->expectException( \RuntimeException::class );

		$bs->smaily_client( 'default' );
	}

	public function test_smaily_client_caches_per_account_key(): void {
		$set = new CredentialSet( 'demo', 'alice', 's3cret' );

		$creds = $this->createMock( Credentials::class );
		$creds->method( 'get' )->willReturn( $set );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$first  = $bs->smaily_client( 'default' );
		$second = $bs->smaily_client( 'default' );

		self::assertInstanceOf( Client::class, $first );
		self::assertSame( $first, $second, 'Repeated calls for the same account key must reuse the Client.' );
	}

	public function test_smaily_client_returns_distinct_instances_per_account_key(): void {
		$default_set = new CredentialSet( 'demo', 'alice', 's3cret' );
		$et_set      = new CredentialSet( 'demo-et', 'eve', 's3cret-et' );

		$creds = $this->createMock( Credentials::class );
		$creds->method( 'get' )->willReturnCallback(
			static fn ( string $key ): ?CredentialSet => $key === 'et' ? $et_set : $default_set
		);

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$default = $bs->smaily_client( 'default' );
		$et      = $bs->smaily_client( 'et' );

		self::assertNotSame( $default, $et );
	}

	public function test_automation_router_is_wired_with_resolver_and_client_factory(): void {
		$set = new CredentialSet( 'demo', 'alice', 's3cret' );

		$creds = $this->createMock( Credentials::class );
		$creds->method( 'get' )->willReturn( $set );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$router = $bs->automation_router();
		self::assertInstanceOf( AutomationRouter::class, $router );

		// Subsequent call returns the same instance.
		self::assertSame( $router, $bs->automation_router() );
	}

	public function test_set_workflow_resolver_rebuilds_automation_router(): void {
		$set   = new CredentialSet( 'demo', 'alice', 's3cret' );
		$creds = $this->createMock( Credentials::class );
		$creds->method( 'get' )->willReturn( $set );

		$bs = Bootstrap::instance();
		$bs->set_credentials( $creds );

		$first = $bs->automation_router();

		// Swap the resolver — automation router must be rebuilt.
		$new_resolver = $this->createMock( \Smaily\Connect\Smaily\WorkflowResolverInterface::class );
		$bs->set_workflow_resolver( $new_resolver );

		$second = $bs->automation_router();

		self::assertNotSame( $first, $second );
	}
}
