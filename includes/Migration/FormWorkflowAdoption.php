<?php
/**
 * The one-time step that hands the newsletter forms' workflow to the welcome.
 *
 * @package Smaily\Connect\Migration
 */

declare(strict_types=1);

namespace Smaily\Connect\Migration;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- one-time background read of post content and the mapping table; names are prefix + constants, values prepared.

use Smaily\Connect\Integrations\WooCommerce\HookHandler;
use Smaily\Connect\Multilingual\Router;
use Smaily\Connect\Settings\Credentials;
use Smaily\Connect\Smaily\EventQueue;

/**
 * CON-478. The newsletter forms — the block, the shortcode, the classic
 * widget and the Elementor widget — each chose a Smaily workflow of their
 * own until they began to start the store's welcome. On the update this step
 * looks for the workflows they chose, once:
 *
 *   - the store's welcome already has a workflow: nothing changes;
 *   - the forms chose one workflow: it becomes the welcome's workflow (one
 *     `default` mapping row on the main account, the fallback of every
 *     language), the welcome is switched on, and a notice says so;
 *   - the forms chose several: nothing is picked, and the notice lists them
 *     so the merchant chooses.
 *
 * Where it looks: published, private and scheduled post content (block
 * attributes `autoresponderId`, shortcode attributes `autoresponder_id`),
 * Elementor data of such posts (the widget's `autoresponder_id`), the
 * classic widget's options and the block and text widgets. At most
 * SCAN_LIMIT posts of each kind are read — far more forms than a store has.
 *
 * Never in a request: ensure_scheduled() schedules one Action Scheduler
 * action from the hourly recurring-jobs check, and run() is that action. It
 * reads no table a migration adds. A failed mapping write leaves the step
 * undone, so the next hourly check schedules it again — MAX_ATTEMPTS times
 * in all, each counted before its work (LegacyOrderDateIndex's shape), so a
 * run PHP stops counts too; then never again. Post content and Elementor
 * data are read as ids first, then CONTENT_BATCH / ELEMENTOR_BATCH values at
 * a time, never every page's at once.
 */
final class FormWorkflowAdoption {

	public const HOOK = 'smly_plus_form_workflow_adoption';

	/** In Deactivation::AS_GROUPS already. */
	public const AS_GROUP = EventQueue::AS_GROUP;

	/** Set once the step has run (autoload=false); a smly_plus_* option, so uninstall sweeps it. */
	public const OPTION_DONE = 'smly_plus_form_workflow_checked';

	/** The notice the step leaves: `{workflows: int[], adopted: bool}`, deleted when dismissed. */
	public const OPTION_NOTICE = 'smly_plus_form_workflow_notice';

	/** Attempts the step has begun (autoload=false); a smly_plus_* option, so uninstall sweeps it. */
	public const OPTION_ATTEMPTS = 'smly_plus_form_workflow_attempts';

	public const MAX_ATTEMPTS = 3;

	public const SCAN_LIMIT = 1000;

	/** Post content values read per query. */
	public const CONTENT_BATCH = 50;

	/** Elementor data values read per query — one page's data can be hundreds of kilobytes. */
	public const ELEMENTOR_BATCH = 20;

	private const BLOCK = 'smaily/newsletter-block';

	private const SHORTCODE = 'smaily_connect_newsletter_form';

	private const ELEMENTOR_WIDGET = 'smaily-connect-elementor-newsletter-widget';

	private const WIDGET_OPTION = 'widget_smaily_connect_subscription_widget';

	/** Widget areas that can hold the block or the shortcode. */
	private const CONTENT_WIDGET_OPTIONS = array( 'widget_block', 'widget_text' );

	public function ensure_scheduled(): void {
		if ( get_option( self::OPTION_DONE ) !== false
			|| self::attempts() >= self::MAX_ATTEMPTS
			|| ! function_exists( 'as_has_scheduled_action' )
			|| ! function_exists( 'as_schedule_single_action' )
			|| as_has_scheduled_action( self::HOOK, array(), self::AS_GROUP ) ) {
			return;
		}

		as_schedule_single_action( time(), self::HOOK, array(), self::AS_GROUP );
	}

	/** The Action Scheduler action. */
	public function run(): void {
		$attempts = self::attempts();
		if ( get_option( self::OPTION_DONE ) !== false || $attempts >= self::MAX_ATTEMPTS ) {
			return;
		}
		update_option( self::OPTION_ATTEMPTS, $attempts + 1, false );

		$workflows = $this->form_workflows();
		if ( $workflows !== array() && ! $this->welcome_has_workflow() ) {
			$adopted = count( $workflows ) === 1;
			if ( $adopted && ! $this->adopt( $workflows[0] ) ) {
				return;
			}
			update_option(
				self::OPTION_NOTICE,
				array(
					'workflows' => $workflows,
					'adopted'   => $adopted,
				),
				false
			);
		}

		update_option( self::OPTION_DONE, time(), false );
	}

	/**
	 * The distinct workflow ids the forms chose, ascending.
	 *
	 * @return array<int, int>
	 */
	public function form_workflows(): array {
		global $wpdb;

		$ids = array();

		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status IN ( 'publish', 'private', 'future' ) AND post_type <> 'revision' AND ( post_content LIKE %s OR post_content LIKE %s ) LIMIT %d",
				'%' . $wpdb->esc_like( '<!-- wp:' . self::BLOCK ) . '%',
				'%' . $wpdb->esc_like( '[' . self::SHORTCODE ) . '%',
				self::SCAN_LIMIT
			)
		);
		foreach ( array_chunk( array_map( 'intval', is_array( $post_ids ) ? $post_ids : array() ), self::CONTENT_BATCH ) as $batch ) {
			$contents = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT post_content FROM {$wpdb->posts} WHERE ID IN ( " . implode( ', ', array_fill( 0, count( $batch ), '%d' ) ) . ' )',
					$batch
				)
			);
			foreach ( is_array( $contents ) ? $contents : array() as $content ) {
				$ids = array_merge( $ids, $this->content_workflows( (string) $content ) );
			}
		}

		$meta_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT m.meta_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_elementor_data' AND p.post_status IN ( 'publish', 'private', 'future' ) AND p.post_type <> 'revision' AND m.meta_value LIKE %s LIMIT %d",
				'%' . $wpdb->esc_like( self::ELEMENTOR_WIDGET ) . '%',
				self::SCAN_LIMIT
			)
		);
		foreach ( array_chunk( array_map( 'intval', is_array( $meta_ids ) ? $meta_ids : array() ), self::ELEMENTOR_BATCH ) as $batch ) {
			$elementor = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_id IN ( " . implode( ', ', array_fill( 0, count( $batch ), '%d' ) ) . ' )',
					$batch
				)
			);
			foreach ( is_array( $elementor ) ? $elementor : array() as $data ) {
				$ids = array_merge( $ids, $this->elementor_workflows( json_decode( (string) $data, true ) ) );
			}
		}

		$widgets = get_option( self::WIDGET_OPTION, array() );
		foreach ( is_array( $widgets ) ? $widgets : array() as $instance ) {
			if ( is_array( $instance ) && isset( $instance['autoresponder_id'] ) ) {
				$ids[] = (int) $instance['autoresponder_id'];
			}
		}

		foreach ( self::CONTENT_WIDGET_OPTIONS as $option ) {
			$instances = get_option( $option, array() );
			foreach ( is_array( $instances ) ? $instances : array() as $instance ) {
				foreach ( array( 'content', 'text' ) as $key ) {
					if ( is_array( $instance ) && isset( $instance[ $key ] ) && is_string( $instance[ $key ] ) ) {
						$ids = array_merge( $ids, $this->content_workflows( $instance[ $key ] ) );
					}
				}
			}
		}

		$ids = array_values( array_unique( array_filter( $ids, static fn ( int $id ): bool => $id > 0 ) ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * The workflows of the blocks and shortcodes in one piece of content.
	 *
	 * @return array<int, int>
	 */
	private function content_workflows( string $content ): array {
		$ids = array();

		if ( preg_match_all( '#<!--\s+wp:' . preg_quote( self::BLOCK, '#' ) . '\s+(\{.*?\})\s+/?-->#s', $content, $blocks ) ) {
			foreach ( $blocks[1] as $json ) {
				$attributes = json_decode( $json, true );
				if ( is_array( $attributes ) && isset( $attributes['autoresponderId'] ) ) {
					$ids[] = (int) $attributes['autoresponderId'];
				}
			}
		}

		if ( preg_match_all( '/' . get_shortcode_regex( array( self::SHORTCODE ) ) . '/', $content, $shortcodes, PREG_SET_ORDER ) ) {
			foreach ( $shortcodes as $shortcode ) {
				$attributes = shortcode_parse_atts( $shortcode[3] );
				if ( is_array( $attributes ) && isset( $attributes['autoresponder_id'] ) ) {
					$ids[] = (int) $attributes['autoresponder_id'];
				}
			}
		}

		return $ids;
	}

	/**
	 * The workflows of the Elementor newsletter widgets in a page's data.
	 *
	 * @param mixed $elements
	 *
	 * @return array<int, int>
	 */
	private function elementor_workflows( $elements ): array {
		$ids = array();
		foreach ( is_array( $elements ) ? $elements : array() as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( ( $element['widgetType'] ?? '' ) === self::ELEMENTOR_WIDGET && isset( $element['settings']['autoresponder_id'] ) ) {
				$ids[] = (int) $element['settings']['autoresponder_id'];
			}
			$ids = array_merge( $ids, $this->elementor_workflows( $element['elements'] ?? array() ) );
		}

		return $ids;
	}

	private static function attempts(): int {
		return (int) get_option( self::OPTION_ATTEMPTS, 0 );
	}

	private function welcome_has_workflow(): bool {
		global $wpdb;

		$table = $wpdb->prefix . Router::TABLE_SUFFIX;

		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE trigger_type = %s AND workflow_id <> %s", 'welcome', '' )
		) > 0;
	}

	/** The forms' workflow becomes the welcome's, on the main account, and the welcome is switched on. */
	private function adopt( int $workflow_id ): bool {
		global $wpdb;

		$inserted = $wpdb->insert(
			$wpdb->prefix . Router::TABLE_SUFFIX,
			array(
				'trigger_type'        => 'welcome',
				'language'            => Router::LANGUAGE_DEFAULT,
				'account_key'         => Credentials::DEFAULT_ACCOUNT_KEY,
				'workflow_id'         => (string) $workflow_id,
				'is_default_fallback' => 1,
			),
			array( '%s', '%s', '%s', '%s', '%d' )
		);
		if ( $inserted !== 1 ) {
			return false;
		}

		update_option( HookHandler::OPTION_WELCOME_ENABLED, true );

		return true;
	}
}
