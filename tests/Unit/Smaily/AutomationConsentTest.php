<?php
/**
 * CON-515: the store's own back-in-stock email goes only to a contact the
 * account holds as subscribed — AutomationConsent::subscribed_refusal().
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\ApiException;
use Smaily\Connect\Smaily\AutomationConsent;
use Smaily\Connect\Smaily\Client;
use Smaily\Connect\Smaily\OptOutMemory;

final class AutomationConsentTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		// OptOutMemory (CON-520): nothing remembered unless a test says so.
		Functions\when( 'wp_hash' )->returnArg();
		Functions\when( 'get_user_by' )->justReturn( false );
		Functions\when( 'get_option' )->alias( static fn ( string $key, $fallback = false ) => $fallback );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_only_a_contact_the_account_holds_as_subscribed_gets_the_email(): void {
		self::assertSame( '', AutomationConsent::subscribed_refusal( $this->client( true, '0' ), 'a@b.c' ) );
		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, AutomationConsent::subscribed_refusal( $this->client( true, '1' ), 'a@b.c' ) );
		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, AutomationConsent::subscribed_refusal( $this->client( true, null ), 'a@b.c' ), 'No status read: not subscribed.' );
		self::assertSame( AutomationConsent::REASON_NOT_SUBSCRIBED, AutomationConsent::subscribed_refusal( $this->client( false, null ), 'a@b.c' ), 'Not in the account — the store\'s own record is not enough.' );
	}

	public function test_a_contact_remembered_as_opted_out_is_refused_without_a_read(): void {
		Functions\when( 'get_option' )->alias(
			static fn ( string $key, $fallback = false ) => $key === OptOutMemory::OPTION ? array( md5( 'a@b.c' ) => 1765274400 ) : $fallback
		);
		$client = $this->createMock( Client::class );
		$client->expects( $this->never() )->method( 'get_contact_consent' );

		self::assertSame( AutomationConsent::REASON_UNSUBSCRIBED, AutomationConsent::subscribed_refusal( $client, 'a@b.c' ) );
	}

	public function test_a_failed_read_throws_so_the_row_is_retried(): void {
		$client = $this->createMock( Client::class );
		$client->method( 'get_contact_consent' )->willThrowException( new ApiException( 'HTTP 503' ) );

		$this->expectException( ApiException::class );
		AutomationConsent::subscribed_refusal( $client, 'a@b.c' );
	}

	private function client( bool $found, ?string $unsubscribed ): Client {
		$client = $this->createMock( Client::class );
		$client->method( 'get_contact_consent' )->willReturn(
			array(
				'found'                   => $found,
				'is_unsubscribed'         => $unsubscribed,
				'smaily_rec_profiling'    => null,
				'smaily_rec_profiling_ts' => null,
			)
		);
		return $client;
	}
}
