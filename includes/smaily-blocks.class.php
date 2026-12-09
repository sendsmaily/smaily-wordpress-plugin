<?php

namespace Smaily_Connect\Includes;

defined( 'ABSPATH' ) || exit;

use Smaily_Connect\Blocks\Checkout_Optin\Extend_Store_Endpoint;
use Smaily_Connect\Blocks\Checkout_Optin\Integration;

class Blocks {
	/**
	 * Register hooks for the block functionality of the plugin.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_newsletter_signup_block' ) );
		add_action( 'init', array( $this, 'register_landingpage_block' ) );
		add_action( 'init', array( $this, 'register_recommendations_block' ) );
		add_action( 'init', array( $this, 'register_stock_alert_block' ) );

		if ( Helper::is_woocommerce_active() ) {
			add_action( 'init', array( $this, 'register_checkout_optin_block' ) );
			add_filter( '__experimental_woocommerce_blocks_add_data_attributes_to_block', array( $this, 'add_smaily_checkout_to_allowed_blocks' ) );
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_checkout_block_for_woocommerce' ) );
		}
	}

	/**
	 * Register newsletter signup block.
	 *
	 * @return void
	 */
	public function register_newsletter_signup_block() {
		wp_enqueue_style( 'wp-components' );

		register_block_type(
			SMAILY_CONNECT_PLUGIN_PATH . '/blocks/newsletter-signup/build',
			array(
				'render_callback' => array( 'Smaily_Connect\Blocks\Newsletter_Signup\Integration', 'render' ),
			)
		);
		wp_set_script_translations(
			'smaily-newsletter-block-editor-script',
			'smaily-connect',
			SMAILY_CONNECT_PLUGIN_PATH . 'languages'
		);
	}

	/**
	 * Register checkout optin block.
	 *
	 * @return void
	 */
	public function register_checkout_optin_block() {
		register_block_type( SMAILY_CONNECT_PLUGIN_PATH . '/blocks/checkout-optin/build' );
		// block.json registers editorScript in the header; its wc-settings /
		// wc-blocks-checkout dependencies must load in the footer, and
		// WooCommerce otherwise moves it itself with a console warning
		// (PRO-2436).
		wp_script_add_data( 'smaily-checkout-optin-editor-script', 'group', 1 );
		wp_set_script_translations(
			'smaily-checkout-optin-editor-script',
			'smaily-connect',
			SMAILY_CONNECT_PLUGIN_PATH . 'languages'
		);
	}

	/**
	 * Add Smaily checkout optin block to allowed blocks.
	 *
	 * @param array $allowed_blocks Allowed blocks.
	 * @return array
	 */
	public function add_smaily_checkout_to_allowed_blocks( $allowed_blocks ) {
		$allowed_blocks[] = 'smaily/checkout-optin';
		return $allowed_blocks;
	}

	/**
	 * Register checkout block for WooCommerce.
	 *
	 * @return void
	 */
	public function register_checkout_block_for_woocommerce() {
		// Load after WooCommerce blocks are loaded.
		require_once SMAILY_CONNECT_PLUGIN_PATH . 'blocks/checkout-optin/smaily-extend-store-endpoint.class.php';
		require_once SMAILY_CONNECT_PLUGIN_PATH . 'blocks/checkout-optin/smaily-integration.class.php';

		Extend_Store_Endpoint::init();

		add_action(
			'woocommerce_blocks_checkout_block_registration',
			function ( $integration_registry ) {
				$integration_registry->register( new Integration() );
			}
		);
	}

	/**
	 * Register landingpage block.
	 *
	 * @return void
	 */
	public function register_landingpage_block() {
		register_block_type(
			SMAILY_CONNECT_PLUGIN_PATH . '/blocks/landingpage/build',
			array(
				'render_callback' => array( 'Smaily_Connect\Blocks\Landing_Page\Integration', 'render' ),
			)
		);
		wp_set_script_translations(
			'smaily-landingpage-block-editor-script',
			'smaily-connect',
			SMAILY_CONNECT_PLUGIN_PATH . 'languages'
		);

		// The shortcode is the landing page's other surface, kept beside the
		// block it mirrors (PRO-2440). Its render path is a static call, so it
		// does not depend on where add_shortcode() runs.
		add_shortcode(
			'smaily_landing_page',
			array( 'Smaily_Connect\\Blocks\\Landing_Page\\Integration', 'render_shortcode' )
		);
	}

	/**
	 * Register the recommendations block and its shortcode.
	 *
	 * Neither is placed anywhere by the plugin: the merchant puts the block or
	 * [smaily_recommendations] where they want the logged-in shopper's
	 * recommendations to appear.
	 *
	 * @return void
	 */
	public function register_recommendations_block() {
		register_block_type(
			SMAILY_CONNECT_PLUGIN_PATH . '/blocks/recommendations/build',
			array(
				'render_callback' => array( 'Smaily_Connect\Blocks\Recommendations\Integration', 'render' ),
			)
		);
		wp_set_script_translations(
			'smaily-recommendations-editor-script',
			'smaily-connect',
			SMAILY_CONNECT_PLUGIN_PATH . 'languages'
		);

		add_shortcode(
			'smaily_recommendations',
			array( 'Smaily_Connect\\Blocks\\Recommendations\\Integration', 'render_shortcode' )
		);
	}

	/**
	 * Register the "Notify me when it's back" block and its shortcode
	 * (CON-360). The button shows under the stock line by itself; the block
	 * or [smaily_stock_alert] moves it where the merchant puts them.
	 *
	 * @return void
	 */
	public function register_stock_alert_block() {
		register_block_type(
			SMAILY_CONNECT_PLUGIN_PATH . '/blocks/stock-alert/build',
			array(
				'render_callback' => array( 'Smaily_Connect\Blocks\Stock_Alert\Integration', 'render' ),
			)
		);
		wp_set_script_translations(
			'smaily-stock-alert-editor-script',
			'smaily-connect',
			SMAILY_CONNECT_PLUGIN_PATH . 'languages'
		);

		add_shortcode(
			'smaily_stock_alert',
			array( 'Smaily_Connect\\Blocks\\Stock_Alert\\Integration', 'render_shortcode' )
		);
	}
}
