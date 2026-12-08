<?php
/**
 * Integration: on the update, the newsletter forms' own workflow becomes the
 * store's welcome — once, and only when the welcome has none (CON-478).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Migration\FormWorkflowAdoption;
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Notifications\NotificationManager;
use Smaily\Connect\Settings\RecEngineSettings;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;

final class FormWorkflowAdoptionTest extends TestCase {

	private const WIDGET_OPTION = 'widget_smaily_connect_subscription_widget';

	/** @var array<int, int> */
	private array $posts = array();

	/** @var array<string, mixed> widget options as they were, to put back */
	private array $widget_options = array();

	protected function setUp(): void {
		parent::setUp();
		EnvScrub::reset();
		foreach ( array( self::WIDGET_OPTION, 'widget_block', 'widget_text' ) as $option ) {
			$this->widget_options[ $option ] = get_option( $option );
			delete_option( $option );
		}
		as_unschedule_all_actions( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP );
	}

	protected function tearDown(): void {
		foreach ( $this->posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		$this->posts = array();
		foreach ( $this->widget_options as $option => $value ) {
			if ( $value === false ) {
				delete_option( $option );
			} else {
				update_option( $option, $value );
			}
		}
		as_unschedule_all_actions( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP );
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	public function test_the_one_workflow_the_forms_chose_becomes_the_welcome_and_the_settings_say_so_once(): void {
		$this->post( 'publish', '<!-- wp:smaily/newsletter-block {"subdomain":"testsub","autoresponderId":"12"} /-->' );
		$this->post( 'publish', '<p>[smaily_connect_newsletter_form autoresponder_id="12" show_name="1"]</p>' );
		update_option( self::WIDGET_OPTION, array( 2 => array( 'autoresponder_id' => '12' ), '_multiwidget' => 1 ) );

		( new FormWorkflowAdoption() )->run();

		self::assertSame(
			array(
				array(
					'trigger_type'        => 'welcome',
					'language'            => Router::LANGUAGE_DEFAULT,
					'account_key'         => 'default',
					'workflow_id'         => '12',
					'is_default_fallback' => '1',
				),
			),
			$this->welcome_rows()
		);
		self::assertTrue( HookHandler::automation_enabled( 'welcome' ), 'The welcome is switched on.' );

		$notice = $this->notice_html();
		self::assertStringContainsString( 'They used workflow #12', $notice );
		( $this->notifications() )->dismiss( NotificationManager::FORM_WORKFLOW_KEY );
		self::assertStringNotContainsString( 'newsletter forms', $this->notice_html(), 'Said once: dismissed for good.' );
	}

	public function test_several_workflows_are_listed_and_none_is_picked(): void {
		$this->post( 'publish', '<!-- wp:group --><div><!-- wp:smaily/newsletter-block {"autoresponderId":"12"} /--></div><!-- /wp:group -->' );
		update_option( 'widget_block', array( 3 => array( 'content' => '<!-- wp:smaily/newsletter-block {"autoresponderId":"34"} /-->' ) ) );
		$page = $this->post( 'publish', '' );
		update_post_meta(
			$page,
			'_elementor_data',
			wp_slash(
				(string) wp_json_encode(
					array(
						array(
							'elType'   => 'section',
							'elements' => array(
								array(
									'elType'     => 'widget',
									'widgetType' => 'smaily-connect-elementor-newsletter-widget',
									'settings'   => array( 'autoresponder_id' => '56' ),
								),
							),
						),
					)
				)
			)
		);
		// A draft and an empty choice are not live choices.
		$this->post( 'draft', '<!-- wp:smaily/newsletter-block {"autoresponderId":"78"} /-->' );
		$this->post( 'publish', '[smaily_connect_newsletter_form autoresponder_id=""]' );

		( new FormWorkflowAdoption() )->run();

		self::assertSame( array(), $this->welcome_rows() );
		self::assertFalse( HookHandler::automation_enabled( 'welcome' ) );
		self::assertStringContainsString( '(#12, #34, #56)', $this->notice_html() );
	}

	public function test_a_welcome_that_has_a_workflow_keeps_it(): void {
		$this->map_welcome( '99' );
		$this->post( 'publish', '<!-- wp:smaily/newsletter-block {"autoresponderId":"12"} /-->' );

		( new FormWorkflowAdoption() )->run();

		self::assertSame( array( '99' ), array_column( $this->welcome_rows(), 'workflow_id' ) );
		self::assertSame( '', $this->notice_html() );
	}

	public function test_it_runs_once_and_is_scheduled_until_it_has(): void {
		$step = new FormWorkflowAdoption();

		$step->ensure_scheduled();
		self::assertNotFalse( as_next_scheduled_action( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP ) );

		$step->run();
		as_unschedule_all_actions( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP );
		$this->post( 'publish', '<!-- wp:smaily/newsletter-block {"autoresponderId":"12"} /-->' );
		$step->run();
		$step->ensure_scheduled();

		self::assertSame( array(), $this->welcome_rows(), 'A form added after the step is not read.' );
		self::assertFalse( as_next_scheduled_action( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP ) );
	}

	/**
	 * CON-478 audit (code quality L1): a step that keeps failing is tried
	 * MAX_ATTEMPTS times — each counted before its work — and then never.
	 */
	public function test_a_step_that_keeps_failing_stops_after_three_attempts(): void {
		global $wpdb;

		$this->post( 'publish', '<!-- wp:smaily/newsletter-block {"autoresponderId":"12"} /-->' );
		$table      = $wpdb->prefix . Router::TABLE_SUFFIX;
		$break_save = static function ( string $query ) use ( $table ): string {
			return stripos( $query, 'INSERT INTO `' . $table . '`' ) === 0 ? 'SELECT * FROM smly_no_such_table' : $query;
		};
		$step       = new FormWorkflowAdoption();

		add_filter( 'query', $break_save );
		$suppressed = $wpdb->suppress_errors( true );
		try {
			for ( $i = 1; $i <= FormWorkflowAdoption::MAX_ATTEMPTS; $i++ ) {
				$step->run();
				self::assertSame( $i, (int) get_option( FormWorkflowAdoption::OPTION_ATTEMPTS ) );
			}
		} finally {
			remove_filter( 'query', $break_save );
			$wpdb->suppress_errors( $suppressed );
		}

		$step->ensure_scheduled();
		self::assertFalse( as_next_scheduled_action( FormWorkflowAdoption::HOOK, array(), FormWorkflowAdoption::AS_GROUP ), 'Not scheduled again.' );
		$step->run();
		self::assertSame( array(), $this->welcome_rows(), 'Not tried again, even once the write would work.' );
		self::assertFalse( get_option( FormWorkflowAdoption::OPTION_DONE ) );
	}

	/** The Elementor data is read in batches, so a store with more pages than one batch is still read whole. */
	public function test_the_elementor_pages_of_more_than_one_batch_are_all_read(): void {
		$expected = array();
		for ( $i = 1; $i <= FormWorkflowAdoption::ELEMENTOR_BATCH + 1; $i++ ) {
			$expected[] = 100 + $i;
			update_post_meta(
				$this->post( 'publish', '' ),
				'_elementor_data',
				wp_slash(
					(string) wp_json_encode(
						array(
							array(
								'elType'     => 'widget',
								'widgetType' => 'smaily-connect-elementor-newsletter-widget',
								'settings'   => array( 'autoresponder_id' => (string) ( 100 + $i ) ),
							),
						)
					)
				)
			);
		}

		self::assertSame( $expected, ( new FormWorkflowAdoption() )->form_workflows() );
	}

	/** The post content is read in batches, so a store with more form pages than one batch is still read whole. */
	public function test_the_form_pages_of_more_than_one_batch_are_all_read(): void {
		$expected = array();
		for ( $i = 1; $i <= FormWorkflowAdoption::CONTENT_BATCH + 1; $i++ ) {
			$expected[] = 200 + $i;
			$this->post( 'publish', '<!-- wp:smaily/newsletter-block {"subdomain":"testsub","autoresponderId":"' . ( 200 + $i ) . '"} /-->' );
		}

		self::assertSame( $expected, ( new FormWorkflowAdoption() )->form_workflows() );
	}

	// --- helpers -------------------------------------------------------------

	private function post( string $status, string $content ): int {
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => $status,
				'post_title'   => 'CON-478 form',
				'post_content' => $content,
			)
		);
		self::assertIsInt( $post_id );
		$this->posts[] = $post_id;
		return $post_id;
	}

	private function map_welcome( string $workflow_id ): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . Router::TABLE_SUFFIX,
			array(
				'trigger_type'        => 'welcome',
				'language'            => 'default',
				'account_key'         => 'default',
				'workflow_id'         => $workflow_id,
				'is_default_fallback' => 1,
			)
		);
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	private function welcome_rows(): array {
		global $wpdb;
		$table = $wpdb->prefix . Router::TABLE_SUFFIX;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (array) $wpdb->get_results( "SELECT trigger_type, language, account_key, workflow_id, is_default_fallback FROM {$table} WHERE trigger_type = 'welcome'", ARRAY_A );
	}

	private function notifications(): NotificationManager {
		return new NotificationManager( new RecEngineSettings(), static fn () => null, static fn () => null );
	}

	/** The notice as an administrator sees it on an admin screen. */
	private function notice_html(): string {
		wp_set_current_user( 1 );
		ob_start();
		$this->notifications()->render();
		$html = (string) ob_get_clean();
		wp_set_current_user( 0 );

		if ( preg_match( '#<div class="notice notice-info"><p>[^<]*newsletter forms.*?</div>#s', $html, $match ) !== 1 ) {
			return '';
		}
		return html_entity_decode( $match[0], ENT_QUOTES );
	}
}
