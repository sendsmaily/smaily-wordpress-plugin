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
		$form = $this->block_form( '{"showNameField":true,"hiddenFields":[{"name":"source","value":"footer"}]}' );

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

		$cross_site = $this->submit( $form, array( 'email' => self::EMAIL ), 'cross-site' );
		self::assertSame( 403, $cross_site->get_status() );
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
		self::assertSame( 400, $this->submit( $forged, array( 'email' => self::EMAIL ) )->get_status() );

		self::assertSame( array(), $this->flush(), 'Nothing reached Smaily.' );

		// Four requests so far, the cross-site one included.
		for ( $i = 5; $i <= SignupEndpoint::RL_MAX_PER_IP; $i++ ) {
			$this->submit( $form, array( 'email' => 'nobody' ) );
		}
		self::assertSame( 429, $this->submit( $form, array( 'email' => self::EMAIL ) )->get_status() );

		delete_option( 'smaily_connect_api_credentials' );
		delete_transient( $this->throttle_key() );
		self::assertSame( 404, $this->submit( $form, array( 'email' => self::EMAIL ) )->get_status() );
	}

	// --- helpers -------------------------------------------------------------

	/** Welcome on, mapped to one workflow — through the real settings route. */
	private function enable_welcome(): void {
		RestRequestHelper::login_as_admin();
		$response = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => array(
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
				),
			)
		);
		self::assertSame( 200, $response->get_status() );
		wp_set_current_user( 0 );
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
		return $this->form( do_shortcode( '[smaily_connect_newsletter_form success_url="https://example.test/thanks" failure_url="https://example.test/sorry"]' ) );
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

	private function throttle_key(): string {
		return 'smly_signup_rl_ip_' . md5( RequestThrottle::client_ip() );
	}
}
