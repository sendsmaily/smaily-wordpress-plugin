<?php
/**
 * SettingsEndpoint tests — per-tab payload validation + persistence.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\REST;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Report\InstallationReport;
use Smaily\Connect\Report\ReportBuilder;
use Smaily\Connect\REST\SettingsEndpoint;
use Smaily\Connect\Smaily\CartAbandonmentSweeper;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily_Connect\Includes\Cypher;
use WP_REST_Request;

final class SettingsEndpointTest extends TestCase {

	/** @var array<string, mixed> Captures update_option() writes. */
	private array $option_writes = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'sanitize_key' )->returnArg( 1 );
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		$this->option_writes = array();
		Functions\when( 'update_option' )->alias(
			function ( string $key, $value ): bool {
				$this->option_writes[ $key ] = $value;
				return true;
			}
		);
		// The empty-inbound-password preserve path reads the stored secret
		// back via get_option.
		$writes =& $this->option_writes;
		Functions\when( 'get_option' )->alias(
			static function ( string $key, $default = false ) use ( &$writes ) {
				return $writes[ $key ] ?? $default;
			}
		);
		Functions\when( 'wp_json_encode' )->alias(
			static fn ( $value ): string => json_encode( $value )
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
		unset( $GLOBALS['wpdb'] );
	}

	public function test_rejects_unknown_tab(): void {
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'mystery' );
		$request->set_param( 'data', array() );

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertFalse( $response->get_data()['saved'] );
	}

	public function test_connection_tab_persists_credentials_via_legacy_option(): void {
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'mypetshop',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'multilingualMode'  => 'B',
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertTrue( $response->get_data()['saved'] );
		self::assertArrayHasKey( 'smaily_connect_api_credentials', $this->option_writes );
		self::assertSame( 'mypetshop', $this->option_writes['smaily_connect_api_credentials']['subdomain'] );
		self::assertSame( 'B', $this->option_writes['smly_plus_multilingual_mode'] );
	}

	public function test_connection_tab_persists_credentials_plus_verified_flag_mode_b(): void {
		// Regression test for sub-PR 2.H.15. Erkki's staging reported a
		// blank smailyCredentials round-trip on Mode B + multilingual
		// (Polylang, two languages). The legacy 2.H.10 path didn't carry
		// the verified-flag write. Pin both writes here so any future
		// reorder / early-return between credential persistence and the
		// verified flag fails the suite.
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'smailydemo',
					'username'  => 'iedky7',
					'password'  => 'plaintext',
				),
				'multilingualMode'         => 'B',
				'perLanguageAccounts'      => array(),
				'defaultFallbackAccountKey' => 'default',
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertTrue( $response->get_data()['saved'] );

		// Credentials persisted with full triple.
		self::assertArrayHasKey( 'smaily_connect_api_credentials', $this->option_writes );
		$creds = $this->option_writes['smaily_connect_api_credentials'];
		self::assertSame( 'smailydemo', $creds['subdomain'] );
		self::assertSame( 'iedky7', $creds['username'] );
		self::assertNotSame( '', $creds['password'], 'Password must be encrypted, not blank.' );

		// Verified flag flipped on alongside the credential write.
		self::assertTrue( $this->option_writes['smly_plus_default_connection_verified'] );

		// Mode B carried through.
		self::assertSame( 'B', $this->option_writes['smly_plus_multilingual_mode'] );
		self::assertSame( 'default', $this->option_writes['smly_plus_default_fallback_account'] );
	}

	public function test_connection_tab_keeps_the_stored_password_when_none_was_typed(): void {
		// PRO-2286: after a connection test that reused the stored password,
		// Continue arrives with an empty password field. The secret must
		// survive that save — otherwise unlocking Steps 2-6 would cost the
		// merchant the very credentials the test just proved work.
		$this->option_writes['smaily_connect_api_credentials'] = array(
			'subdomain' => 'smailydemo',
			'username'  => 'iedky7',
			'password'  => 'already-encrypted-blob',
		);

		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'smailydemo',
					'username'  => 'iedky7',
					'password'  => '',
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 200, $response->get_status() );
		$creds = $this->option_writes['smaily_connect_api_credentials'];
		self::assertSame( 'already-encrypted-blob', $creds['password'] );
		self::assertTrue( $this->option_writes['smly_plus_default_connection_verified'] );
	}

	public function test_connection_tab_rejects_missing_subdomain(): void {
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => '',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertNotEmpty( $response->get_data()['errors'] );
		self::assertSame( 'subdomain', $response->get_data()['errors'][0]['field'] );
		self::assertArrayNotHasKey( 'smaily_connect_api_credentials', $this->option_writes );
	}

	/**
	 * CON-431: a pasted account address is saved as its subdomain; a
	 * subdomain that is not one plain name is refused, field by field,
	 * before anything is written.
	 */
	public function test_connection_tab_saves_a_pasted_account_address_as_its_subdomain(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'https://MyPetShop.sendsmaily.net/',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'multilingualMode'  => 'B',
			)
		);

		$response = ( new SettingsEndpoint() )->handle( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'mypetshop', $this->option_writes['smaily_connect_api_credentials']['subdomain'] );
		self::assertSame( array(), $response->get_data()['workflowsRemoved'] );
	}

	public function test_connection_tab_refuses_a_subdomain_that_is_not_one_plain_name(): void {
		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials'        => array(
					'subdomain' => 'my shop',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'perLanguageAccounts'      => array(
					array(
						'accountKey'  => 'account_et',
						'credentials' => array(
							'subdomain' => 'eesti_pood',
							'username'  => 'bob',
							'password'  => 'x',
						),
					),
				),
				'transactionalCredentials' => array(
					'subdomain' => 'tx.example.com',
					'username'  => 'carol',
					'password'  => 'y',
				),
			)
		);

		$response = ( new SettingsEndpoint() )->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame(
			array( 'subdomain', 'perLanguageAccounts.account_et.subdomain', 'transactionalCredentials.subdomain' ),
			array_column( $response->get_data()['errors'], 'field' )
		);
		self::assertStringContainsString( 'plain Smaily subdomain', $response->get_data()['errors'][0]['message'] );
		self::assertSame( array(), $this->option_writes, 'A refused save writes nothing.' );
	}

	/**
	 * CON-431: another Smaily account in the default account's place removes
	 * the workflows picked from the replaced one — its mapping rows and the
	 * abandoned-cart reminder's legacy autoresponder id — and the answer
	 * names the account key.
	 */
	public function test_connection_tab_removes_the_workflows_of_a_replaced_account(): void {
		$this->option_writes['smaily_connect_api_credentials'] = array(
			'subdomain' => 'Oldshop',
			'username'  => 'alice',
			'password'  => 'blob',
		);
		$this->option_writes['smaily_connect_abandoned_cart_status'] = array(
			'enabled'          => true,
			'autoresponder_id' => 42,
		);
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'newshop',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'multilingualMode'  => 'single',
			)
		);

		$response = ( new SettingsEndpoint() )->handle( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( array( 'default' ), $response->get_data()['workflowsRemoved'] );
		self::assertSame(
			array(
				'enabled'          => true,
				'autoresponder_id' => 0,
			),
			$this->option_writes['smaily_connect_abandoned_cart_status']
		);
		self::assertCount( 1, $GLOBALS['wpdb']->queries );
		self::assertSame( 'DELETE FROM wp_smly_plus_automation_mapping WHERE account_key = %s', $GLOBALS['wpdb']->queries[0] );
	}

	public function test_another_api_user_of_the_same_account_keeps_the_workflows(): void {
		$this->option_writes['smaily_connect_api_credentials'] = array(
			'subdomain' => 'Myshop',
			'username'  => 'alice',
			'password'  => 'blob',
		);
		// No $wpdb: a save that replaces no account never reads the mapping table.

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials' => array(
					'subdomain' => 'myshop',
					'username'  => 'another-api-user',
					'password'  => 's3cret',
				),
			)
		);

		$response = ( new SettingsEndpoint() )->handle( $request );

		self::assertSame( 200, $response->get_status() );
		self::assertSame( array(), $response->get_data()['workflowsRemoved'] );
	}

	public function test_subscribers_tab_persists_field_list_and_toggles(): void {
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'subscribers' );
		$request->set_param(
			'data',
			array(
				'subscriberSyncEnabled'         => true,
				'syncFields'                    => array( 'first_name', 'last_name' ),
				'wordpressSubscriptionCheckbox' => true,
				'checkoutSubscriptionCheckbox'  => false,
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		self::assertSame(
			array( 'first_name', 'last_name' ),
			$this->option_writes['smaily_connect_subscriber_sync_fields']
		);
		self::assertTrue( $this->option_writes['smly_plus_wordpress_subscription_checkbox'] );
		self::assertFalse( $this->option_writes['smaily_connect_checkout_subscription_enabled'] );
	}

	public function test_woocommerce_tab_clamps_cutoff_and_persists_toggles(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'welcomeEnabled'             => true,
				'firstOrderEnabled'          => false,
				'abandonedCartEnabled'       => true,
				'abandonedCartCutoffMinutes' => 5,    // below 10-minute floor
				'automationMappings'         => array(
					array(
						'triggerType'       => 'welcome',
						'language'          => 'et_EE',
						'accountKey'        => 'default',
						'workflowId'        => '42',
						'isDefaultFallback' => true,
					),
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_welcome_enabled'] );
		self::assertFalse( $this->option_writes['smly_plus_first_order_enabled'] );
		self::assertSame( 10, $this->option_writes['smaily_connect_abandoned_cart_cutoff'] );
		self::assertFalse( $this->option_writes['smly_plus_transactional_personal_data_enabled'], 'PRO-3190: a payload without the switch saves it off.' );
	}

	/**
	 * CON-326: a cart with no reminder is deleted after 24 hours and the sweep
	 * runs every 15 minutes, so the longest cutoff sure to send is 1425 minutes.
	 */
	public function test_woocommerce_tab_accepts_a_cutoff_one_sweep_under_the_cart_lifetime(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'abandonedCartEnabled'       => true,
				'abandonedCartCutoffMinutes' => 1425,
				'automationMappings'         => array(),
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertSame( 1425, $this->option_writes['smaily_connect_abandoned_cart_cutoff'] );
	}

	public function test_woocommerce_tab_refuses_a_cutoff_inside_the_last_sweep_before_the_cart_lifetime(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'welcomeEnabled'             => true,
				'abandonedCartEnabled'       => true,
				'abandonedCartCutoffMinutes' => 1426,
				'automationMappings'         => array(),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'abandonedCartCutoffMinutes', $response->get_data()['errors'][0]['field'] );
		self::assertStringContainsString( 'from 10 to 1425 minutes', $response->get_data()['errors'][0]['message'] );
		self::assertArrayNotHasKey( 'smaily_connect_abandoned_cart_cutoff', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_welcome_enabled', $this->option_writes, 'Nothing on the tab is saved.' );
	}

	public function test_the_cutoff_limit_follows_the_filtered_cart_lifetime(): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( string $hook, $value ) {
				return $hook === CartAbandonmentSweeper::FILTER_MAX_AGE ? 2 * HOUR_IN_SECONDS : $value;
			}
		);
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'abandonedCartEnabled'       => true,
				'abandonedCartCutoffMinutes' => 106,
				'automationMappings'         => array(),
			)
		);

		self::assertSame( 400, $endpoint->handle( $request )->get_status() );
		self::assertSame( 105, CartAbandonmentSweeper::max_cutoff_minutes() );
	}

	/**
	 * Audit L1: a switched-off reminder hides the cutoff field, so a cutoff
	 * stored over the limit before 3.24.0 (the admin posts it back as
	 * hydrated) must not block the rest of the tab — and is left as stored.
	 */
	public function test_woocommerce_tab_saves_with_a_cutoff_over_the_limit_while_the_reminder_is_off(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'welcomeEnabled'             => true,
				'abandonedCartEnabled'       => false,
				'abandonedCartCutoffMinutes' => 1500,
				'automationMappings'         => array(),
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_welcome_enabled'] );
		self::assertArrayNotHasKey( 'smaily_connect_abandoned_cart_cutoff', $this->option_writes, 'The stored cutoff is left as it is.' );
	}

	/**
	 * Audit L1: a cart lifetime filtered under 25 minutes would put the limit
	 * under the 10-minute minimum and refuse every cutoff.
	 */
	public function test_the_cutoff_limit_never_falls_under_the_minimum(): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( string $hook, $value ) {
				return $hook === CartAbandonmentSweeper::FILTER_MAX_AGE ? 20 * MINUTE_IN_SECONDS : $value;
			}
		);

		self::assertSame( 10, CartAbandonmentSweeper::max_cutoff_minutes() );
	}

	public function test_connection_tab_persists_transactional_account_and_toggle(): void {
		// PRO-1540 — the transactional account connection (toggle +
		// credentials) moved from the woocommerce tab's payload to the
		// connection tab's, mirroring where the React UI now renders it.
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials'          => array(
					'subdomain' => 'mypetshop',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'transactionalEmailsEnabled' => true,
				'transactionalCredentials'   => array(
					'subdomain' => 'trxdemo',
					'username'  => 'bob',
					'password'  => 'plaintext',
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_transactional_emails_enabled'] );

		$creds = $this->option_writes['smly_plus_credentials_transactional'];
		self::assertSame( 'trxdemo', $creds['subdomain'] );
		self::assertSame( 'bob', $creds['username'] );
		self::assertNotSame( '', $creds['password'], 'Password must be encrypted, not blank.' );

		self::assertTrue( $this->option_writes['smly_plus_transactional_connection_verified'] );
	}

	public function test_connection_tab_marks_transactional_connection_unverified_when_credentials_incomplete(): void {
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials'        => array(
					'subdomain' => 'mypetshop',
					'username'  => 'alice',
					'password'  => 's3cret',
				),
				'transactionalCredentials' => array(
					'subdomain' => '',
					'username'  => '',
					'password'  => '',
				),
			)
		);

		$endpoint->handle( $request );

		self::assertFalse( $this->option_writes['smly_plus_transactional_connection_verified'] );
	}

	public function test_woocommerce_tab_persists_transactional_triggers_and_shipped_statuses(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'welcomeEnabled'              => false,
				'firstOrderEnabled'           => false,
				'abandonedCartEnabled'        => false,
				'abandonedCartCutoffMinutes'  => 30,
				'automationMappings'          => array(),
				'orderConfirmationEnabled'    => true,
				'shippingConfirmationEnabled' => true,
				'shippedOrderStatuses'        => array( 'completed', 'shipped' ),
				'transactionalPersonalData'   => true,
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_transactional_personal_data_enabled'] );
		self::assertTrue( $this->option_writes['smly_plus_order_confirmation_enabled'] );
		self::assertTrue( $this->option_writes['smly_plus_shipping_confirmation_enabled'] );
		self::assertSame(
			array( 'completed', 'shipped' ),
			$this->option_writes['smly_plus_shipped_order_statuses']
		);

		// The woocommerce tab must NOT touch the transactional account —
		// that slice belongs to the connection tab's payload only.
		self::assertArrayNotHasKey( 'smly_plus_transactional_emails_enabled', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_credentials_transactional', $this->option_writes );
	}

	public function test_woocommerce_tab_persists_the_ticked_order_fields_without_a_secret_one(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'       => array(),
				'transactionalOrderFields' => array( 'meta:_delivery_time', 'meta:api_key', 'billing_company', 7 ),
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertSame( array( 'meta:_delivery_time', 'billing_company' ), $this->option_writes['smly_plus_transactional_order_fields'] );
	}

	public function test_woocommerce_tab_without_the_order_field_list_leaves_it_as_stored(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param( 'data', array( 'automationMappings' => array() ) );

		$endpoint->handle( $request );

		self::assertArrayNotHasKey( 'smly_plus_transactional_order_fields', $this->option_writes );
	}

	/**
	 * CON-530: the "Notify me when it's back" button switch moved from the
	 * Campaign Intelligence tab to the engine's back-in-stock card on the
	 * WooCommerce tab — the same option, written the same way; a payload
	 * without it (a page loaded before the update) leaves it as stored.
	 */
	public function test_woocommerce_tab_saves_the_back_in_stock_button_switch_only_when_sent(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'stockAlertButtonEnabled' => true,
				'automationMappings'      => array(),
			)
		);
		$endpoint->handle( $request );
		self::assertTrue( $this->option_writes[ StockAlerts::OPTION_ENABLED ] );

		$this->option_writes = array();
		$request->set_param( 'data', array( 'automationMappings' => array() ) );
		$endpoint->handle( $request );
		self::assertArrayNotHasKey( StockAlerts::OPTION_ENABLED, $this->option_writes );

		$recommendations = new WP_REST_Request();
		$recommendations->set_param( 'tab', 'recommendations' );
		$recommendations->set_param( 'data', array( 'recEngineFeatures' => array( 'trackBrowsing' => false, 'stockAlerts' => false ) ) );
		$endpoint->handle( $recommendations );
		self::assertArrayNotHasKey( StockAlerts::OPTION_ENABLED, $this->option_writes, 'The Campaign Intelligence tab no longer writes it.' );
	}

	public function test_woocommerce_tab_persists_the_follow_up_email_settings(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'     => array(),
				'followUpEnabled'        => true,
				'followUpOrderStatuses'  => array( 'completed', 'delivered' ),
				'followUpDelayDays'      => 14,
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_follow_up_enabled'] );
		self::assertSame( array( 'completed', 'delivered' ), $this->option_writes['smly_plus_follow_up_order_statuses'] );
		self::assertSame( 14, $this->option_writes['smly_plus_follow_up_delay_days'] );
	}

	/**
	 * @dataProvider invalid_follow_up_delays
	 *
	 * @param mixed $days
	 */
	public function test_woocommerce_tab_refuses_a_follow_up_delay_outside_one_to_ninety_days( $days ): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings' => array(),
				'followUpEnabled'    => true,
				'followUpDelayDays'  => $days,
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'followUpDelayDays', $response->get_data()['errors'][0]['field'] );
		self::assertArrayNotHasKey( 'smly_plus_follow_up_delay_days', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_follow_up_enabled', $this->option_writes, 'Nothing on the tab is saved.' );
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function invalid_follow_up_delays(): array {
		return array(
			'zero'     => array( 0 ),
			'too long' => array( 91 ),
			'fraction' => array( 2.5 ),
			'text'     => array( 'soon' ),
			'negative' => array( -3 ),
		);
	}

	public function test_woocommerce_tab_persists_the_payment_reminder_settings(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'          => array(),
				'paymentReminderEnabled'      => true,
				'paymentReminderDelayMinutes' => 45,
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_payment_reminder_enabled'] );
		self::assertSame( 45, $this->option_writes['smly_plus_payment_reminder_delay_minutes'] );
	}

	/**
	 * @dataProvider invalid_payment_reminder_delays
	 *
	 * @param mixed $minutes
	 */
	public function test_woocommerce_tab_refuses_a_payment_reminder_delay_outside_five_to_1440_minutes( $minutes ): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'          => array(),
				'paymentReminderEnabled'      => true,
				'paymentReminderDelayMinutes' => $minutes,
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'paymentReminderDelayMinutes', $response->get_data()['errors'][0]['field'] );
		self::assertArrayNotHasKey( 'smly_plus_payment_reminder_delay_minutes', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_payment_reminder_enabled', $this->option_writes, 'Nothing on the tab is saved.' );
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function invalid_payment_reminder_delays(): array {
		return array(
			'too short' => array( 4 ),
			'too long'  => array( 1441 ),
			'fraction'  => array( 7.5 ),
			'text'      => array( 'soon' ),
			'negative'  => array( -20 ),
		);
	}

	public function test_woocommerce_tab_persists_each_automations_discount_code_settings(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'  => array(),
				'automationDiscounts' => array(
					'welcome'        => array(
						'enabled'    => true,
						'templateId' => 12,
						'validDays'  => 14,
					),
					'first_order'    => array(
						'enabled'    => false,
						'templateId' => 0,
						'validDays'  => 7,
					),
					'abandoned_cart' => array(
						'enabled'    => true,
						'templateId' => '31',
						'validDays'  => '3',
					),
					'stock_alert'    => array(
						'enabled'    => true,
						'templateId' => 44,
						'validDays'  => 5,
					),
				),
			)
		);

		self::assertTrue( $endpoint->handle( $request )->get_data()['saved'] );
		self::assertSame(
			array(
				'welcome'        => array(
					'enabled'     => true,
					'template_id' => 12,
					'valid_days'  => 14,
				),
				'first_order'    => array(
					'enabled'     => false,
					'template_id' => 0,
					'valid_days'  => 7,
				),
				'abandoned_cart' => array(
					'enabled'     => true,
					'template_id' => 31,
					'valid_days'  => 3,
				),
				'stock_alert'    => array(
					'enabled'     => true,
					'template_id' => 44,
					'valid_days'  => 5,
				),
			),
			$this->option_writes['smly_plus_automation_discounts']
		);
	}

	/**
	 * @dataProvider invalid_discount_days
	 *
	 * @param mixed $days
	 */
	public function test_woocommerce_tab_refuses_a_discount_code_valid_outside_one_to_365_days( $days ): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings'  => array(),
				'welcomeEnabled'      => true,
				'automationDiscounts' => array(
					'welcome' => array(
						'enabled'    => true,
						'templateId' => 12,
						'validDays'  => $days,
					),
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'automationDiscounts', $response->get_data()['errors'][0]['field'] );
		self::assertArrayNotHasKey( 'smly_plus_automation_discounts', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_welcome_enabled', $this->option_writes, 'Nothing on the tab is saved.' );
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function invalid_discount_days(): array {
		return array(
			'zero'     => array( 0 ),
			'too long' => array( 366 ),
			'fraction' => array( 2.5 ),
			'text'     => array( 'soon' ),
		);
	}

	public function test_woocommerce_tab_accepts_transactional_trigger_mappings(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings' => array(
					array(
						'triggerType'       => 'order_confirmation',
						'language'          => 'default',
						'accountKey'        => 'transactional',
						'workflowId'        => '99',
						'isDefaultFallback' => true,
					),
					array(
						'triggerType'       => 'shipping_confirmation',
						'language'          => 'default',
						'accountKey'        => 'transactional',
						'workflowId'        => '100',
						'isDefaultFallback' => true,
					),
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		// 1 TRUNCATE + 2 row INSERTs.
		self::assertCount( 3, $GLOBALS['wpdb']->queries );
	}

	public function test_woocommerce_tab_rejects_unknown_trigger_type(): void {
		$endpoint        = new SettingsEndpoint();
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'woocommerce' );
		$request->set_param(
			'data',
			array(
				'automationMappings' => array(
					array(
						'triggerType'       => 'mystery_trigger',
						'language'          => 'default',
						'accountKey'        => 'default',
						'workflowId'        => '1',
						'isDefaultFallback' => true,
					),
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		// Only the TRUNCATE — an unknown trigger_type must never reach an INSERT.
		self::assertCount( 1, $GLOBALS['wpdb']->queries );
	}

	public function test_a_save_answers_with_the_fresh_confirmation_status(): void {
		// PRO-4091: the card's status line is read AFTER the save, so a
		// merchant who just picked the missing workflow sees it take effect.
		$endpoint = new SettingsEndpoint(
			static function (): array {
				return array( 'order_confirmation' => array( 'reason' => '' ) );
			}
		);

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'recommendations' );
		$request->set_param( 'data', array( 'recEngineFeatures' => array( 'trackBrowsing' => false ) ) );

		$data = $endpoint->handle( $request )->get_data();

		self::assertTrue( $data['saved'] );
		self::assertSame( array( 'order_confirmation' => array( 'reason' => '' ) ), $data['transactionalStatus'] );
	}

	public function test_recommendations_tab_persists_only_browse_preference(): void {
		// 3.9: the per-domain sync toggles were removed — connecting the engine
		// syncs all domains unconditionally. The only persisted Step-4 preference
		// is browse tracking. The four removed keys must NOT be written (a
		// regression guard so a reintroduced toggle doesn't silently re-persist).
		$endpoint = new SettingsEndpoint();

		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'recommendations' );
		$request->set_param(
			'data',
			array(
				'recEngineFeatures' => array(
					'trackBrowsing' => true,
				),
			)
		);

		$response = $endpoint->handle( $request );

		self::assertTrue( $response->get_data()['saved'] );
		self::assertTrue( $this->option_writes['smly_plus_rec_track_browsing'] );
		self::assertArrayNotHasKey( 'smly_plus_rec_sync_orders', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_rec_sync_customers', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_rec_sync_products', $this->option_writes );
		self::assertArrayNotHasKey( 'smly_plus_rec_track_cart_events', $this->option_writes );
	}

	public function test_a_save_schedules_the_installation_report_and_a_refused_one_does_not(): void {
		$report = $this->createMock( InstallationReport::class );
		$report->expects( self::once() )->method( 'setup_saved' );
		$report->expects( self::never() )->method( 'send_event' );
		$endpoint = new SettingsEndpoint( null, static fn (): InstallationReport => $report );

		$saved = new WP_REST_Request();
		$saved->set_param( 'tab', 'subscribers' );
		$saved->set_param( 'data', array( 'subscriberSyncEnabled' => true ) );
		self::assertSame( 200, $endpoint->handle( $saved )->get_status() );

		$refused = new WP_REST_Request();
		$refused->set_param( 'tab', 'connection' );
		$refused->set_param( 'data', array( 'smailyCredentials' => array( 'subdomain' => '' ) ) );
		self::assertSame( 400, $endpoint->handle( $refused )->get_status() );
	}

	public function test_clearing_the_transactional_account_reports_the_disconnect_before_its_credentials_go(): void {
		// The cleared account's workflows go too (CON-431); none are mapped here.
		$GLOBALS['wpdb'] = $this->fake_wpdb_with_mappings();
		Cypher::$decrypt_return = 'stored-secret';
		$this->option_writes['smly_plus_credentials_transactional'] = array(
			'subdomain' => 'trxdemo',
			'username'  => 'bob',
			'password'  => 'encrypted:stored-secret',
		);

		$stored_when_sent = null;
		$report           = $this->createMock( InstallationReport::class );
		$report->expects( self::once() )
			->method( 'send_event' )
			->with( ReportBuilder::EVENT_DISCONNECTED, array( 'transactional' ) )
			->willReturnCallback(
				function () use ( &$stored_when_sent ): void {
					$stored_when_sent = $this->option_writes['smly_plus_credentials_transactional']['subdomain'];
				}
			);

		try {
			$response = ( new SettingsEndpoint( null, static fn (): InstallationReport => $report ) )->handle( $this->connection_save( array( 'subdomain' => '', 'username' => '', 'password' => '' ) ) );
		} finally {
			Cypher::$decrypt_return = '';
		}

		self::assertSame( 200, $response->get_status() );
		self::assertSame( 'trxdemo', $stored_when_sent, 'The event goes while the credentials are still stored.' );
		self::assertSame( '', $this->option_writes['smly_plus_credentials_transactional']['subdomain'] );
	}

	public function test_a_save_that_keeps_the_transactional_account_reports_no_disconnect(): void {
		Cypher::$decrypt_return = 'stored-secret';
		$this->option_writes['smly_plus_credentials_transactional'] = array(
			'subdomain' => 'trxdemo',
			'username'  => 'bob',
			'password'  => 'encrypted:stored-secret',
		);
		$report = $this->createMock( InstallationReport::class );
		$report->expects( self::never() )->method( 'send_event' );

		try {
			( new SettingsEndpoint( null, static fn (): InstallationReport => $report ) )->handle( $this->connection_save( array( 'subdomain' => 'trxdemo', 'username' => 'bob', 'password' => '' ) ) );
		} finally {
			Cypher::$decrypt_return = '';
		}
	}

	/**
	 * A connection-tab save that keeps the default account.
	 *
	 * @param array<string, string> $transactional
	 */
	private function connection_save( array $transactional ): WP_REST_Request {
		$request = new WP_REST_Request();
		$request->set_param( 'tab', 'connection' );
		$request->set_param(
			'data',
			array(
				'smailyCredentials'        => array(
					'subdomain' => 'mypetshop',
					'username'  => 'alice',
					'password'  => '',
				),
				'transactionalCredentials' => $transactional,
			)
		);

		return $request;
	}

	public function test_permission_check_denies_non_admin(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		$endpoint = new SettingsEndpoint();
		$result   = $endpoint->permission_check( new WP_REST_Request() );

		self::assertInstanceOf( \WP_Error::class, $result );
	}

	private function fake_wpdb_with_mappings(): object {
		return new class() {
			public string $prefix = 'wp_';
			public array $queries = array();

			public function query( string $sql ): int {
				$this->queries[] = $sql;
				return 1;
			}

			public function prepare( string $sql, ...$args ): string {
				return $sql;
			}
		};
	}
}
