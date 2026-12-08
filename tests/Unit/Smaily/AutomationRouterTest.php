<?php
/**
 * Tests for AutomationRouter — verifies the resolver-then-dispatch path
 * without standing up the real WorkflowResolverInterface implementation
 * (which lives in Multilingual\Router, sub-PR 4).
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\AutomationRouter;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\WorkflowMatch;
use Smaily\Connect\Smaily\WorkflowResolverInterface;

final class AutomationRouterTest extends TestCase {

	/** @var array<string, mixed> wp_options fixtures (drives ContactSyncMode). */
	private array $options = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( 'get_bloginfo' )->justReturn( 'x' );
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$opts =& $this->options;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = false ) use ( &$opts ) {
				return array_key_exists( $key, $opts ) ? $opts[ $key ] : $default;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
		$this->options = array();
	}

	public function test_skips_when_email_missing(): void {
		$resolver = $this->resolverThatReturns(
			new WorkflowMatch( 42, 'default' )
		);

		$factory = function ( string $key ): Client {
			self::fail( 'Client factory should not run when email is missing.' );
		};

		$router = new AutomationRouter( $resolver, $factory );

		self::assertFalse( $router->trigger_automation( 'welcome', array() ) );
	}

	public function test_skips_when_resolver_returns_null(): void {
		$resolver = $this->resolverThatReturns( null );

		$factory = function ( string $key ): Client {
			self::fail( 'Client factory should not run when resolver returns null.' );
		};

		$router = new AutomationRouter( $resolver, $factory );

		self::assertFalse(
			$router->trigger_automation( 'welcome', array( 'email' => 'a@b.c' ) )
		);
	}

	public function test_dispatches_with_resolved_workflow_id_and_account_key(): void {
		$resolver = $this->resolverThatReturns( new WorkflowMatch( 42, 'et_account', 'et' ) );

		$client = $this->createMock( Client::class );
		$client->expects( $this->once() )
			->method( 'trigger_automation' )
			->with(
				42,
				$this->callback(
					static function ( array $addresses ): bool {
						// No subscription status rides a trigger (CON-196 rule 3).
						return $addresses[0]['email'] === 'a@b.c'
							&& $addresses[0]['first_name'] === 'Anna'
							&& ! array_key_exists( 'is_unsubscribed', $addresses[0] );
					}
				),
				// A trigger never re-subscribes a contact (PRO-1716).
				false
			)
			->willReturn( array( 'status' => 'ok' ) );

		$captured_key = null;
		$factory      = function ( string $key ) use ( $client, &$captured_key ): Client {
			$captured_key = $key;
			return $client;
		};

		$router = new AutomationRouter( $resolver, $factory );

		self::assertTrue(
			$router->trigger_automation(
				'welcome',
				array(
					'email'      => 'a@b.c',
					'language'   => 'et',
					'first_name' => 'Anna',
				)
			)
		);

		self::assertSame( 'et_account', $captured_key );
	}

	/**
	 * PRO-1716 retired the "Force opt-in on automation triggers" setting. A
	 * store that had it ON keeps the stored option as a harmless orphan, so
	 * the three states a live store can be in — never saved, saved on, saved
	 * off — must all reach Smaily with force_opt_in=false, under the one
	 * preset that ever exposed the setting.
	 *
	 * @dataProvider retired_force_opt_in_option_states
	 *
	 * @param array<string, mixed> $stored The retired option's stored value, if any.
	 */
	public function test_a_trigger_never_forces_opt_in_whatever_the_retired_option_says( array $stored ): void {
		$this->options = array_merge(
			array( ContactSyncMode::OPTION_MODE => ContactSyncMode::MODE_LEGITIMATE_INTEREST ),
			$stored
		);

		$resolver = $this->resolverThatReturns( new WorkflowMatch( 7, 'default' ) );

		$client = $this->createMock( Client::class );
		$client->expects( $this->once() )
			->method( 'trigger_automation' )
			->with( 7, $this->anything(), false )
			->willReturn( array( 'status' => 'ok' ) );

		$router = new AutomationRouter( $resolver, static fn (): Client => $client );

		self::assertTrue( $router->trigger_automation( 'welcome', array( 'email' => 'a@b.c' ) ) );
	}

	/**
	 * CON-478: a newsletter form signup is new consent, so its welcome asks
	 * Smaily to subscribe a contact who unsubscribed earlier.
	 */
	public function test_a_caller_that_asks_for_it_forces_opt_in(): void {
		$client = $this->createMock( Client::class );
		$client->expects( $this->once() )
			->method( 'trigger_automation' )
			->with( 7, $this->anything(), true )
			->willReturn( array( 'status' => 'ok' ) );

		$router = new AutomationRouter( $this->resolverThatReturns( new WorkflowMatch( 7, 'default' ) ), static fn (): Client => $client );

		self::assertTrue( $router->trigger_automation( 'welcome', array( 'email' => 'a@b.c' ), array(), null, true ) );
	}

	/**
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function retired_force_opt_in_option_states(): array {
		return array(
			'never saved' => array( array() ),
			'saved on'    => array( array( 'smly_plus_contact_sync_automation_force_opt_in' => '1' ) ),
			'saved off'   => array( array( 'smly_plus_contact_sync_automation_force_opt_in' => '' ) ),
		);
	}

	/**
	 * CON-199: the discount code is made just before the post — only once a
	 * workflow is found — and its fields ride the address.
	 */
	public function test_fields_from_before_send_join_the_address_once_a_workflow_is_found(): void {
		$resolver = $this->resolverThatReturns( new WorkflowMatch( 9, 'default' ) );

		$sent   = array();
		$client = $this->createMock( Client::class );
		$client->method( 'trigger_automation' )->willReturnCallback(
			static function ( int $workflow, array $addresses ) use ( &$sent ): array {
				$sent = $addresses[0];
				return array( 'code' => 101 );
			}
		);

		$router = new AutomationRouter( $resolver, static fn (): Client => $client );

		self::assertTrue(
			$router->trigger_automation(
				'welcome',
				array( 'email' => 'a@b.c' ),
				array( 'welcome_automation_at' => '2026-10-23 10:00:00' ),
				static fn (): array => array(
					'welcome_coupon_code'       => 'K7QM2XRT9P',
					'welcome_coupon_expires_at' => '2026-10-30',
				)
			)
		);

		self::assertSame( 'K7QM2XRT9P', $sent['welcome_coupon_code'] );
		self::assertSame( '2026-10-30', $sent['welcome_coupon_expires_at'] );
		self::assertSame( '2026-10-23 10:00:00', $sent['welcome_automation_at'] );
	}

	public function test_before_send_never_runs_when_no_workflow_is_mapped(): void {
		$router = new AutomationRouter(
			$this->resolverThatReturns( null ),
			function (): Client {
				self::fail( 'Nothing is sent without a workflow.' );
			}
		);

		self::assertFalse(
			$router->trigger_automation(
				'welcome',
				array( 'email' => 'a@b.c' ),
				array(),
				function (): array {
					self::fail( 'A skipped send makes no discount code.' );
				}
			)
		);
	}

	public function test_lets_api_exception_bubble_for_flusher_retry_handling(): void {
		$resolver = $this->resolverThatReturns( new WorkflowMatch( 1, 'default' ) );

		$client = $this->createMock( Client::class );
		$client->method( 'trigger_automation' )
			->willThrowException( new \Smaily\Connect\Smaily\ApiException( 'rate limited', 429 ) );

		$factory = static fn (): Client => $client;

		$router = new AutomationRouter( $resolver, $factory );

		$this->expectException( \Smaily\Connect\Smaily\ApiException::class );
		$this->expectExceptionCode( 429 );

		$router->trigger_automation( 'welcome', array( 'email' => 'a@b.c' ) );
	}

	private function resolverThatReturns( ?WorkflowMatch $match ): WorkflowResolverInterface {
		return new class( $match ) implements WorkflowResolverInterface {
			public function __construct( private ?WorkflowMatch $match ) {}

			public function resolve_workflow( string $trigger_type, ?string $language ): ?WorkflowMatch {
				return $this->match;
			}
		};
	}
}
