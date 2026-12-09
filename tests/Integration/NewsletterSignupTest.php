<?php
/**
 * Integration: a signup through the store's newsletter forms subscribes the
 * contact and starts the store's welcome, whatever the contact sync setting
 * (CON-478).
 *
 * The forms are rendered for real (block, shortcode, classic widget), their
 * hidden inputs posted to the live `/signup` route, the REAL queue drained
 * through the REAL flusher, and what reaches the Smaily transport — mocked at
 * the pre_http_request seam (WelcomeTriggerAudienceTest's pattern) — is
 * asserted.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\REST\RequestThrottle;
use Smaily\Connect\REST\SignupEndpoint;
use Smaily\Connect\Smaily\ContactSyncMode;
use Smaily\Connect\Smaily\EventQueue;
use Smaily\Connect\Smaily\SignupForm;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily\Connect\Tests\Integration\Support\RestRequestHelper;
use WP_REST_Request;
use WP_REST_Response;

final class NewsletterSignupTest extends TestCase {

	private const WELCOME_WORKFLOW = '4343';

	private const EMAIL = 'form-signup@example.test';

	/** @var array<int, int> */
	private array $created_users = array();

	/** @var array<int, int> Coupon templates this test made. */
	private array $coupons = array();

	/** @var array<int, int> Orders this test made. */
	private array $orders = array();

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		HookHandler::reset_seen();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
		delete_transient( $this->throttle_key() );

		update_option( 'smly_plus_setup_completed', true );
		update_option(
			'smaily_connect_api_credentials',
			array(
				'subdomain' => 'testsub',
				'username'  => 'tester',
				'password'  => \Smaily_Connect\Includes\Cypher::encrypt( 'test-password' ),
			)
		);
		// Contact sync off: the form signup does not depend on it.
		update_option( ContactSyncMode::OPTION_SYNC_ENABLED, '' );
		wp_set_current_user( 0 );
	}

	protected function tearDown(): void {
		delete_transient( $this->throttle_key() );
		remove_all_filters( HookHandler::FILTER_WELCOME_ELIGIBLE );
		remove_filter( 'woocommerce_email_enabled_customer_new_account', '__return_false' );
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		foreach ( $this->created_users as $user_id ) {
			wp_delete_user( $user_id );
		}
		$this->created_users = array();
		if ( class_exists( 'WC_Coupon' ) ) {
			// The template, and the codes the plugin made from it.
			$generated = get_posts(
				array(
					'post_type'   => 'shop_coupon',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
					'meta_key'    => \Smaily\Connect\Integrations\WooCommerce\AutomationDiscount::META_GENERATED_FROM,
				)
			);
			foreach ( array_merge( $this->coupons, array_map( 'intval', $generated ) ) as $coupon_id ) {
				wp_delete_post( $coupon_id, true );
			}
		}
		$this->coupons = array();
		foreach ( $this->orders as $order_id ) {
			// HPOS: wp_delete_post() is a silent no-op on an order.
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->delete( true );
			}
		}
		$this->orders = array();
		HookHandler::reset_seen();
		wp_set_current_user( 0 );

		$bootstrap = \Smaily\Connect\Bootstrap::instance();
		$prop      = new \ReflectionProperty( $bootstrap, 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( $bootstrap, array() );

		parent::tearDown();
	}

	/**
	 * Criteria 1 and 5: with contact sync off, the shopper is subscribed —
	 * again, after an unsubscribe: `is_unsubscribed` 0 and a forced opt-in —
	 * and the welcome starts.
	 */
	public function test_a_form_signup_with_contact_sync_off_subscribes_and_starts_the_welcome(): void {
		$this->enable_welcome();
		$form = $this->block_form( '{"showNameField":true,"hiddenFields":[{"name":"source","value":"footer"},{"name":"smaily_rec_profiling","value":"1"}]}' );

		$response = $this->submit(
			$form,
			array(
				'email' => self::EMAIL,
				'name'  => 'Mari',
			)
		);

		self::assertSame( 303, $response->get_status() );
		self::assertSame( add_query_arg( 'code', '101', $form['success'] ), $response->get_headers()['Location'] ?? null );

		$requests = $this->flush();
		$contact  = $this->first( $requests, 'contact' );
		$welcome  = $this->first( $requests, 'autoresponder' );

		self::assertNotNull( $contact, 'The shopper is subscribed in Smaily.' );
		$row = $contact['body'][0];
		self::assertSame( self::EMAIL, $row['email'] );
		self::assertSame( 0, $row['is_unsubscribed'], 'A form signup subscribes again after an unsubscribe.' );
		self::assertSame( 'Mari', $row['name'] );
		self::assertSame( 'footer', $row['source'] );
		self::assertArrayNotHasKey( 'smaily_rec_profiling', $row, 'A field the plugin owns is never written from a form (CON-478 audit).' );

		self::assertNotNull( $welcome, 'The welcome starts with contact sync off.' );
		self::assertSame( self::WELCOME_WORKFLOW, (string) $welcome['body']['autoresponder'] );
		self::assertTrue( $welcome['body']['force_opt_in'], 'The welcome reaches a contact who unsubscribed earlier.' );
		self::assertSame( self::EMAIL, $welcome['body']['addresses'][0]['email'] );
	}

	/**
	 * Criterion 3: with contact sync off the contact still gets the form's
	 * language — normalised as the contact sync writes it — before the
	 * welcome starts, so the workflow can branch on it.
	 */
	public function test_the_welcome_can_branch_on_the_form_s_language(): void {
		$this->enable_welcome();
		$form = $this->form( '<form action="' . esc_url( SignupForm::action_url() ) . '">' . SignupForm::hidden_inputs( 'et_EE', 'https://example.test/', 'https://example.test/', array() ) . '</form>' );

		$this->submit( $form, array( 'email' => self::EMAIL ) );

		$requests = $this->flush();
		$contact  = $this->first( $requests, 'contact' );
		$welcome  = $this->first( $requests, 'autoresponder' );
		self::assertNotNull( $contact );
		self::assertNotNull( $welcome );
		self::assertSame( 'et', $contact['body'][0]['language'] ?? null );
		self::assertLessThan( $welcome['index'], $contact['index'], 'The language reaches the contact before the welcome starts.' );
	}

	/**
	 * One welcome per address per 24 hours through the forms, across
	 * requests: a sender with many addresses cannot make the store's Smaily
	 * account mail one victim again and again. Each signup still subscribes.
	 */
	public function test_a_second_form_signup_of_one_address_within_a_day_subscribes_but_starts_no_second_welcome(): void {
		$this->enable_welcome();
		$form = $this->shortcode_form();

		$this->submit( $form, array( 'email' => self::EMAIL ) );
		HookHandler::reset_seen(); // A new request.
		$this->submit( $form, array( 'email' => strtoupper( self::EMAIL ) ) );
		HookHandler::reset_seen();
		$this->submit( $form, array( 'email' => 'another-signup@example.test' ) );

		$requests  = $this->flush();
		$contacts  = array_values( array_filter( $requests, static fn ( array $r ): bool => $r['endpoint'] === 'contact' ) );
		$welcomed  = array();
		foreach ( $requests as $request ) {
			if ( $request['endpoint'] === 'autoresponder' ) {
				$welcomed[] = strtolower( (string) $request['body']['addresses'][0]['email'] );
			}
		}

		self::assertCount( 3, $contacts, 'Every signup subscribes.' );
		self::assertSame( array( self::EMAIL, 'another-signup@example.test' ), $welcomed );
		self::assertFalse( get_transient( 'smly_form_welcome_' . self::EMAIL ), 'The address is never a key in clear.' );
	}

	/** Criterion 4. */
	public function test_with_the_welcome_off_the_shopper_is_subscribed_and_no_email_is_started(): void {
		$response = $this->submit( $this->shortcode_form(), array( 'email' => self::EMAIL ) );

		self::assertSame( 303, $response->get_status() );
		$requests = $this->flush();
		self::assertNotNull( $this->first( $requests, 'contact' ) );
		self::assertSame( 0, $this->first( $requests, 'contact' )['body'][0]['is_unsubscribed'] );
		self::assertNull( $this->first( $requests, 'autoresponder' ) );
	}

	/** Criterion 2, with the welcome on and contact sync off: an account alone starts nothing. */
	public function test_an_account_created_without_a_subscription_gets_no_welcome(): void {
		if ( ! function_exists( 'wc_create_new_customer' ) ) {
			self::markTestSkipped( 'WooCommerce not active.' );
		}
		$this->enable_welcome();
		add_filter( 'woocommerce_email_enabled_customer_new_account', '__return_false' );

		$user_id = wc_create_new_customer( 'smly-form-account-' . wp_generate_password( 6, false ) . '@example.test', '', wp_generate_password( 20 ) );
		self::assertIsInt( $user_id );
		$this->created_users[] = $user_id;

		self::assertNull( $this->first( $this->flush(), 'autoresponder' ) );
	}

	public function test_the_welcome_filter_sees_the_form_and_can_veto_it(): void {
		$this->enable_welcome();
		$sources = array();
		add_filter(
			HookHandler::FILTER_WELCOME_ELIGIBLE,
			static function ( bool $eligible, int $user_id, string $source ) use ( &$sources ): bool {
				$sources[] = $source;
				return false;
			},
			10,
			3
		);

		$this->submit( $this->widget_form(), array( 'email' => self::EMAIL ) );

		self::assertSame( array( HookHandler::SOURCE_NEWSLETTER ), $sources );
		$requests = $this->flush();
		self::assertNotNull( $this->first( $requests, 'contact' ) );
		self::assertNull( $this->first( $requests, 'autoresponder' ) );
	}

	/** Criterion 6: no nonce or visitor value — the cached form of one visitor works for every other. */
	public function test_a_form_from_a_full_page_cache_works_for_another_visitor(): void {
		wp_set_current_user( 1 );
		$cached = $this->shortcode_form();
		wp_set_current_user( 0 );

		self::assertSame( $cached['inputs'], $this->shortcode_form()['inputs'], 'Every visitor gets the same form.' );
		self::assertSame( 303, $this->submit( $cached, array( 'email' => self::EMAIL ) )->get_status() );
		self::assertStringContainsString( 'code=101', $this->submit( $cached, array( 'email' => 'second@example.test' ) )->get_headers()['Location'] ?? '' );
	}

	public function test_an_old_saved_workflow_choice_is_ignored_and_renders_no_error(): void {
		$block = do_blocks( '<!-- wp:smaily/newsletter-block {"subdomain":"testsub","autoresponderId":"12"} /-->' );
		$code  = do_shortcode( '[smaily_connect_newsletter_form autoresponder_id="12"]' );

		foreach ( array( $block, $code ) as $html ) {
			self::assertStringContainsString( 'action="' . esc_url( SignupForm::action_url() ) . '"', $html );
			self::assertStringNotContainsString( 'name="autoresponder"', $html );
			self::assertStringNotContainsString( 'sendsmaily.net', $html );
		}
	}

	public function test_refused_and_failed_signups_queue_nothing(): void {
		$this->enable_welcome();
		$form = $this->shortcode_form();

		$refused    = add_query_arg( 'code', (string) SignupEndpoint::CODE_FAILED, $form['failure'] );
		$cross_site = $this->submit( $form, array( 'email' => self::EMAIL ), 'cross-site' );
		self::assertSame( 303, $cross_site->get_status() );
		self::assertSame( $refused, $cross_site->get_headers()['Location'] ?? null, 'A refusal goes back to the failure page, never a page of JSON.' );
		self::assertSame( 'no-store, private', $cross_site->get_headers()['Cache-Control'] ?? null );

		$honeypot = $this->submit(
			$form,
			array(
				'email'                    => self::EMAIL,
				SignupForm::FIELD_HONEYPOT => 'filled by a bot',
			)
		);
		self::assertSame( add_query_arg( 'code', '101', $form['success'] ), $honeypot->get_headers()['Location'] ?? null );

		$invalid = $this->submit( $form, array( 'email' => 'not-an-address' ) );
		self::assertSame( add_query_arg( 'code', '204', $form['failure'] ), $invalid->get_headers()['Location'] ?? null );

		$forged                                     = $form;
		$forged['inputs'][ SignupForm::FIELD_FORM ] = base64_encode( (string) wp_json_encode( array( 'success_url' => 'https://evil.example/' ) ) );
		self::assertSame( add_query_arg( 'code', (string) SignupEndpoint::CODE_FAILED, home_url( '/' ) ), $this->submit( $forged, array( 'email' => self::EMAIL ) )->get_headers()['Location'] ?? null );

		self::assertSame( array(), $this->flush(), 'Nothing reached Smaily.' );

		// Four requests so far, the cross-site one included.
		for ( $i = 5; $i <= SignupEndpoint::RL_MAX_PER_IP; $i++ ) {
			$this->submit( $form, array( 'email' => 'nobody' ) );
		}
		self::assertSame( $refused, $this->submit( $form, array( 'email' => self::EMAIL ) )->get_headers()['Location'] ?? null );

		delete_option( 'smaily_connect_api_credentials' );
		delete_transient( $this->throttle_key() );
		self::assertSame( 404, $this->submit( $form, array( 'email' => self::EMAIL ) )->get_status() );
	}

	public function test_a_return_page_on_another_site_is_never_used(): void {
		$form = $this->form( do_shortcode( '[smaily_connect_newsletter_form success_url="https://evil.example/thanks" failure_url="https://evil.example/sorry"]' ) );

		$request = new WP_REST_Request( 'POST', '/smaily-connect/v1' . SignupEndpoint::ROUTE );
		$request->set_header( 'Sec-Fetch-Site', 'same-origin' );
		$request->set_header( 'Referer', home_url( '/newsletter/' ) );
		$request->set_body_params( array_merge( $form['inputs'], array( 'email' => self::EMAIL ) ) );

		self::assertSame( add_query_arg( 'code', '101', home_url( '/newsletter/' ) ), rest_get_server()->dispatch( $request )->get_headers()['Location'] ?? null );
	}

	/**
	 * CON-478 audit (S-L2, Erkki's decision): form welcomes keep the welcome's
	 * discount code, but one posting address gets at most
	 * FORM_WELCOME_CODES_PER_ADDRESS of them a day; past that the welcome
	 * still goes out, with its code fields empty. Another address has its own
	 * count.
	 */
	public function test_one_posting_address_gets_a_few_welcome_codes_a_day_and_then_welcomes_without_one(): void {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			self::markTestSkipped( 'WooCommerce not active — discount codes are WooCommerce coupons.' );
		}
		$template = new \WC_Coupon();
		$template->set_props(
			array(
				'code'          => 'smly-form-template-' . strtolower( wp_generate_password( 6, false ) ),
				'discount_type' => 'percent',
				'amount'        => '10',
			)
		);
		$this->coupons[] = (int) $template->save();
		$this->enable_welcome( $this->coupons[0] );
		$form = $this->shortcode_form();

		$signups = HookHandler::FORM_WELCOME_CODES_PER_ADDRESS + 1;
		for ( $i = 1; $i <= $signups; $i++ ) {
			HookHandler::reset_seen(); // A new request.
			delete_transient( $this->throttle_key() ); // Not the signup limit under test.
			$this->submit( $form, array( 'email' => "form-code-{$i}@example.test" ) );
		}
		$_SERVER['REMOTE_ADDR'] = '198.51.100.30';
		HookHandler::reset_seen();
		$this->submit( $form, array( 'email' => 'form-code-other@example.test' ) );

		$codes = array();
		foreach ( $this->flush() as $request ) {
			if ( $request['endpoint'] === 'autoresponder' ) {
				$address                    = $request['body']['addresses'][0];
				$codes[ $address['email'] ] = (string) ( $address['welcome_coupon_code'] ?? '' );
			}
		}

		self::assertCount( $signups + 1, $codes, 'Every signup is welcomed.' );
		for ( $i = 1; $i <= HookHandler::FORM_WELCOME_CODES_PER_ADDRESS; $i++ ) {
			self::assertNotSame( '', $codes[ "form-code-{$i}@example.test" ], "Signup {$i} gets a code." );
		}
		self::assertSame( '', $codes[ "form-code-{$signups}@example.test" ], 'Past the limit the welcome goes without a code.' );
		self::assertNotSame( '', $codes['form-code-other@example.test'], 'Another posting address has its own count.' );
		self::assertSame( array(), $this->transients_naming( RequestThrottle::client_ip() ), 'The posting address is never a key in clear.' );
	}

	/**
	 * CON-510 audit (S-L1, Erkki approved): a newsletter tick at a guest
	 * checkout and a form signup share the one-welcome-per-address-a-day
	 * window, whichever comes first. Each still subscribes.
	 */
	public function test_a_checkout_tick_and_a_form_signup_of_one_address_within_a_day_start_one_welcome(): void {
		if ( ! function_exists( 'wc_create_order' ) ) {
			self::markTestSkipped( 'WooCommerce not active — the tick hangs on its checkout hook.' );
		}
		$this->enable_welcome();
		$form = $this->shortcode_form();

		// A tick first, then a form signup of the same address.
		$this->guest_checkout_tick( self::EMAIL );
		HookHandler::reset_seen(); // A new request.
		$this->submit( $form, array( 'email' => self::EMAIL ) );

		// A form signup first, then a tick of the same address.
		HookHandler::reset_seen();
		$this->submit( $form, array( 'email' => 'form-then-tick@example.test' ) );
		HookHandler::reset_seen();
		$this->guest_checkout_tick( 'form-then-tick@example.test' );

		$requests = $this->flush();
		$welcomed = array();
		$written  = array();
		foreach ( $requests as $request ) {
			$body = is_string( $request['body'] ) ? json_decode( $request['body'], true ) : $request['body'];
			if ( $request['endpoint'] === 'autoresponder' ) {
				$welcomed[] = strtolower( (string) $body['addresses'][0]['email'] );
			} elseif ( $request['endpoint'] === 'contact' ) {
				foreach ( (array) $body as $row ) {
					$written[] = strtolower( (string) $row['email'] );
				}
			}
		}

		self::assertSame( array( self::EMAIL, 'form-then-tick@example.test' ), $welcomed, 'One welcome per address a day, a tick and a form signup together.' );
		self::assertSame( 2, count( array_keys( $written, self::EMAIL, true ) ), 'The tick and the signup both subscribe.' );
		self::assertSame( 2, count( array_keys( $written, 'form-then-tick@example.test', true ) ) );
	}

	/**
	 * CON-510 audit (S-L1): newsletter ticks at a guest checkout count
	 * against the posting address's FORM_WELCOME_CODES_PER_ADDRESS welcome
	 * codes a day, as form signups do; past that the welcome goes without
	 * one. Another posting address has its own count.
	 */
	public function test_one_posting_address_gets_a_few_welcome_codes_a_day_from_checkout_ticks(): void {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			self::markTestSkipped( 'WooCommerce not active — discount codes are WooCommerce coupons.' );
		}
		$template = new \WC_Coupon();
		$template->set_props(
			array(
				'code'          => 'smly-tick-template-' . strtolower( wp_generate_password( 6, false ) ),
				'discount_type' => 'percent',
				'amount'        => '10',
			)
		);
		$this->coupons[] = (int) $template->save();
		$this->enable_welcome( $this->coupons[0] );

		$ticks = HookHandler::FORM_WELCOME_CODES_PER_ADDRESS + 1;
		for ( $i = 1; $i <= $ticks; $i++ ) {
			HookHandler::reset_seen(); // A new request.
			$this->guest_checkout_tick( "tick-code-{$i}@example.test" );
		}
		$_SERVER['REMOTE_ADDR'] = '198.51.100.31';
		HookHandler::reset_seen();
		$this->guest_checkout_tick( 'tick-code-other@example.test' );

		$codes = array();
		foreach ( $this->flush() as $request ) {
			if ( $request['endpoint'] === 'autoresponder' ) {
				$address                    = $request['body']['addresses'][0];
				$codes[ $address['email'] ] = (string) ( $address['welcome_coupon_code'] ?? '' );
			}
		}

		self::assertCount( $ticks + 1, $codes, 'Every tick is welcomed.' );
		for ( $i = 1; $i <= HookHandler::FORM_WELCOME_CODES_PER_ADDRESS; $i++ ) {
			self::assertNotSame( '', $codes[ "tick-code-{$i}@example.test" ], "Tick {$i} gets a code." );
		}
		self::assertSame( '', $codes[ "tick-code-{$ticks}@example.test" ], 'Past the limit the welcome goes without a code.' );
		self::assertNotSame( '', $codes['tick-code-other@example.test'], 'Another posting address has its own count.' );
	}

	/**
	 * CON-478 audit (S-L3): the form rows are named by a keyed hash of the
	 * address, so the name the eraser leaves cannot be matched against the
	 * erased address; the eraser still finds and redacts every row.
	 */
	public function test_after_an_erasure_the_form_rows_keep_no_unkeyed_hash_of_the_address(): void {
		global $wpdb;

		$this->enable_welcome();
		$this->submit( $this->shortcode_form(), array( 'email' => self::EMAIL ) );
		$this->flush();

		$erased = \Smaily\Connect\Bootstrap::instance()->event_queue()->erase_for_privacy_request( strtoupper( self::EMAIL ) );

		$table = $wpdb->prefix . EventQueue::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( "SELECT entity_id, contact_key FROM {$table}", ARRAY_A );
		self::assertSame( 2, $erased['redacted'], 'The subscribe and the welcome, both found.' );
		self::assertCount( 2, $rows );
		foreach ( $rows as $row ) {
			self::assertNull( $row['contact_key'] );
			self::assertSame( 'form:' . substr( wp_hash( self::EMAIL ), 0, 16 ), $row['entity_id'] );
			self::assertStringNotContainsString( substr( hash( 'sha256', self::EMAIL ), 0, 16 ), (string) $row['entity_id'] );
		}
	}

	// --- helpers -------------------------------------------------------------

	/** Welcome on, mapped to one workflow — with a discount code from $template_id when given — through the real settings route. */
	private function enable_welcome( int $template_id = 0 ): void {
		$data = array(
			'welcomeEnabled'     => true,
			'automationMappings' => array(
				array(
					'triggerType'       => 'welcome',
					'language'          => 'default',
					'accountKey'        => 'default',
					'workflowId'        => self::WELCOME_WORKFLOW,
					'isDefaultFallback' => true,
				),
			),
		);
		if ( $template_id > 0 ) {
			$data['automationDiscounts'] = array(
				'welcome' => array(
					'enabled'    => true,
					'templateId' => $template_id,
					'validDays'  => 7,
				),
			);
		}
		RestRequestHelper::login_as_admin();
		$response = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => $data,
			)
		);
		self::assertSame( 200, $response->get_status() );
		wp_set_current_user( 0 );
	}

	/** A guest's classic checkout with the newsletter box ticked, as WooCommerce fires it. */
	private function guest_checkout_tick( string $email ): void {
		$order = wc_create_order();
		$order->set_billing_email( $email );
		$order->save();
		$this->orders[] = $order->get_id();

		do_action(
			'woocommerce_checkout_order_processed',
			$order->get_id(),
			array(
				'billing_email'   => $email,
				'user_newsletter' => 1,
			),
			$order
		);
	}

	/**
	 * @return array{inputs: array<string, string>, success: string, failure: string}
	 */
	private function block_form( string $attributes ): array {
		return $this->form( do_blocks( '<!-- wp:smaily/newsletter-block ' . $attributes . ' /-->' ) );
	}

	/**
	 * @return array{inputs: array<string, string>, success: string, failure: string}
	 */
	private function shortcode_form(): array {
		return $this->form( do_shortcode( '[smaily_connect_newsletter_form success_url="' . esc_url( home_url( '/thanks/' ) ) . '" failure_url="' . esc_url( home_url( '/sorry/' ) ) . '"]' ) );
	}

	/**
	 * @return array{inputs: array<string, string>, success: string, failure: string}
	 */
	private function widget_form(): array {
		$widget = new \Smaily_Connect\Includes\Widget( new \Smaily_Connect\Includes\Options() );
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '',
				'after_title'   => '',
			),
			array( 'autoresponder_id' => '12' )
		);
		return $this->form( (string) ob_get_clean() );
	}

	/**
	 * The hidden inputs a browser would post, and the pages the form returns to.
	 *
	 * @return array{inputs: array<string, string>, success: string, failure: string}
	 */
	private function form( string $html ): array {
		self::assertStringContainsString( 'action="' . esc_url( SignupForm::action_url() ) . '"', $html, 'The form posts to the signup route.' );
		preg_match_all( '/<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"/', $html, $matches, PREG_SET_ORDER );
		$inputs = array();
		foreach ( $matches as $match ) {
			if ( in_array( $match[1], array( SignupForm::FIELD_FORM, SignupForm::FIELD_SIGNATURE, SignupForm::FIELD_HONEYPOT ), true ) ) {
				$inputs[ $match[1] ] = html_entity_decode( $match[2], ENT_QUOTES );
			}
		}
		$config = SignupForm::read( $inputs[ SignupForm::FIELD_FORM ] ?? '', $inputs[ SignupForm::FIELD_SIGNATURE ] ?? '' );
		self::assertNotNull( $config, 'The rendered form carries settings this site signed.' );

		return array(
			'inputs'  => $inputs,
			'success' => $config['success_url'],
			'failure' => $config['failure_url'],
		);
	}

	/**
	 * Post a form as the shopper's browser does, through the live REST server.
	 *
	 * @param array{inputs: array<string, string>, success: string, failure: string} $form
	 * @param array<string, string>                                                   $input
	 */
	private function submit( array $form, array $input, string $sec_fetch_site = 'same-origin' ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/smaily-connect/v1' . SignupEndpoint::ROUTE );
		$request->set_header( 'Content-Type', 'application/x-www-form-urlencoded' );
		$request->set_header( 'Sec-Fetch-Site', $sec_fetch_site );
		$request->set_body_params( array_merge( $form['inputs'], $input ) );

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Drain the Smaily queue through a mocked transport, collecting every request.
	 *
	 * @return array<int, array{endpoint: string, body: mixed}>
	 */
	private function flush(): array {
		$requests = array();
		$fake     = static function ( $pre, $args, $url ) use ( &$requests ) {
			$requests[] = array(
				'endpoint' => (string) preg_replace( '#^.*/api/([a-z_]+)\.php.*$#', '$1', (string) $url ),
				'body'     => $args['body'] ?? null,
			);
			return array(
				'headers'  => array(),
				'body'     => '{"code":101,"message":"OK"}',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => '',
			);
		};

		add_filter( 'pre_http_request', $fake, 10, 3 );
		try {
			do_action( EventQueue::FLUSH_HOOK );
		} finally {
			remove_filter( 'pre_http_request', $fake, 10 );
		}

		return $requests;
	}

	/**
	 * The first request to a Smaily endpoint, with its position.
	 *
	 * @param array<int, array{endpoint: string, body: mixed}> $requests
	 *
	 * @return array{index: int, body: mixed}|null
	 */
	private function first( array $requests, string $endpoint ): ?array {
		foreach ( $requests as $index => $request ) {
			if ( $request['endpoint'] === $endpoint ) {
				return array(
					'index' => $index,
					'body'  => is_string( $request['body'] ) ? json_decode( $request['body'], true ) : $request['body'],
				);
			}
		}
		return null;
	}

	/**
	 * Transients whose name holds $value in clear.
	 *
	 * @return array<int, string>
	 */
	private function transients_naming( string $value ): array {
		global $wpdb;
		return (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", '%' . $wpdb->esc_like( $value ) . '%' ) );
	}

	private function throttle_key(): string {
		return 'smly_signup_rl_ip_' . md5( RequestThrottle::client_ip() );
	}
}
