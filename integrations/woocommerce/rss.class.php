<?php

namespace Smaily_Connect\Integrations\WooCommerce;

defined( 'ABSPATH' ) || exit;

use Smaily\Connect\Smaily\RecEngine\ShopPriceBasis;
use WC_Product;

class Rss {
	/**
	 * The most products one feed request lists, whatever the address asks
	 * for (CON-345, raised from 100 by CON-526). The feed is public, so an
	 * address must not make the store load its whole catalog.
	 */
	const MAX_FEED_ITEMS = 250;

	/**
	 * Products listed when the address names no limit (or 0).
	 */
	const DEFAULT_FEED_ITEMS = 50;

	/**
	 * How long a built feed is kept (CON-526): a public address cannot make
	 * the store build the feed more than once in this time, and a product
	 * change shows in the feed within it.
	 */
	const FEED_CACHE_SECONDS = 15 * MINUTE_IN_SECONDS;

	/**
	 * The sort fields the feed takes — the Settings card's. Any other
	 * `order_by` lists the products unsorted.
	 */
	const FEED_ORDER_BY = array( 'modified', 'date', 'id', 'name', 'type' );

	/**
	 * Transient name prefix of a built feed.
	 */
	const FEED_CACHE_PREFIX = 'smly_plus_rss_feed_';

	/**
	 * Constructor.
	 */
	public function __construct() {}

	/**
	 * Register hooks for the WooCommerce RSS feed integration.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'smaily_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'smaily_register_query_var' ) );
		add_filter( 'template_include', array( $this, 'smaily_rss_feed_template_include' ), 100 );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ) );
	}

	/**
	 * Get Product RSS Feed URL.
	 *
	 * @param string $rss_category Category slug.
	 * @param int $rss_limit Limit of products.
	 * @param string $rss_order_by Order products by.
	 * @param string $rss_order ASC/DESC order
	 * @return string
	 */
	public static function make_rss_feed_url(
		$rss_category = null,
		$rss_limit = null,
		$rss_order_by = null,
		$rss_order = null,
		$tax_rate = null
	) {
		global $wp_rewrite;

		$site_url   = get_site_url( null, 'smaily-rss-feed' );
		$parameters = array();

		if ( isset( $rss_category ) && $rss_category !== '' ) {
			$parameters['category'] = $rss_category;
		}
		if ( isset( $rss_limit ) ) {
			$parameters['limit'] = $rss_limit;
		}
		if ( isset( $rss_order_by ) && $rss_order_by !== 'none' ) {
			$parameters['order_by'] = $rss_order_by;
		}
		if ( isset( $rss_order ) && $rss_order_by !== 'none' ) {
			$parameters['order'] = $rss_order;
		}
		if ( isset( $tax_rate ) ) {
			$parameters['tax_rate'] = $tax_rate;
		}

		// Handle URL when permalinks have not been enabled.
		if ( $wp_rewrite->using_permalinks() === false ) {
			$site_url                      = get_site_url();
			$parameters['smaily-rss-feed'] = 'true';
		}

		return add_query_arg( $parameters, $site_url );
	}

	/**
	 * Rewrite rule for url-handling
	 */
	public function smaily_rewrite_rules() {
		add_rewrite_rule(
			'smaily-rss-feed/?$',
			'index.php?smaily-rss-feed=true',
			'top'
		);
	}

	/**
	 * Adds query variable to list of query variables
	 *
	 * @param array $vars Current list of query variables.
	 * @return array $vars Updated list of query variables
	 */
	public function smaily_register_query_var( $vars ) {
		$vars[] = 'smaily-rss-feed';
		$vars[] = 'category';
		$vars[] = 'limit';
		$vars[] = 'order_by';
		$vars[] = 'order';
		$vars[] = 'tax_rate';
		return $vars;
	}

	/**
	 * Loads template file for RSS-feed page
	 *
	 * @param string $template Normal template.
	 * @return string Updated template location
	 */
	public function smaily_rss_feed_template_include( $template ) {
		$render_rss_feed = get_query_var( 'smaily-rss-feed', false );
		$render_rss_feed = $render_rss_feed === 'true' ? '1' : $render_rss_feed;
		$render_rss_feed = (bool) (int) $render_rss_feed;

		$pagename = get_query_var( 'pagename' );

		// Render products RSS feed, if requested.
		if ( $render_rss_feed === true ) {
			return SMAILY_CONNECT_PLUGIN_PATH . 'public/template/smaily-rss-feed.php';
		} elseif ( $pagename === 'smaily-rss-feed' ) {
			return SMAILY_CONNECT_PLUGIN_PATH . 'public/template/smaily-rss-feed.php';
		}

		// Load normal template as a fallback.
		return $template;
	}

	/**
	 * Conditionally flush rewrite rules.
	 */
	public function maybe_flush_rewrite_rules() {
		if ( get_option( 'smaily_connect_flush_rewrite_rules' ) ) {
			flush_rewrite_rules();
			delete_option( 'smaily_connect_flush_rewrite_rules' );
		}
	}

	/**
	 * List store products as RSS feed items.
	 *
	 * The products, their texts and their prices before tax come from
	 * cached_items(); the address's limit and tax rate are applied to that
	 * list on every request.
	 *
	 * @param string $category
	 * @param int $limit
	 * @param string $order_by
	 * @param string $order
	 * @param float|null $tax_rate
	 * @return list<array{created_at: string, current_price: float, description: string, discount: float, enclosure_url: string, regular_price: float, title: string, url: string}>
	 */
	public static function list_rss_feed_items( $category, $limit, $order_by, $order, $tax_rate ) {
		$items = array();
		foreach ( array_slice( self::cached_items( (string) $category, (string) $order_by, (string) $order ), 0, self::feed_limit( (int) $limit ) ) as $item ) {
			list( $current_price, $regular_price ) = Helper::prices_on_tax_rate( $item['prices'], $tax_rate );

			$items[] = array(
				'current_price' => $current_price,
				'regular_price' => $regular_price,
				'discount'      => Helper::calculate_discount( $current_price, $regular_price ),
			) + array_diff_key( $item, array( 'prices' => 0 ) );
		}

		return $items;
	}

	/**
	 * The feed's first MAX_FEED_ITEMS products for a category and a sort,
	 * kept FEED_CACHE_SECONDS (CON-526).
	 *
	 * The key holds only values from fixed sets: the category is one of the
	 * store's product categories (an unknown one lists nothing and stores
	 * nothing), the sort one of FEED_ORDER_BY or none, the order ASC or
	 * DESC (DESC without a sort), plus the language and the currency the
	 * store answers in and the plugin version (an update never reads an
	 * older shape). The limit and the tax rate are applied after the
	 * cache. A signed-in visitor may see prices of their own (a member
	 * discount, a VAT exemption), so their request neither reads nor
	 * stores the cache. A guest's prices are built as the shop shows them
	 * to a guest on the store's base location (ShopPriceBasis::as_guest()),
	 * and only a request without a WooCommerce session stores them: a
	 * session's cart can still meet a Discount Rules condition (3.32.0
	 * audit L3).
	 *
	 * @param string $category
	 * @param string $order_by
	 * @param string $order
	 * @return list<array{prices: array{current: float, current_excl_tax: float, regular: float, regular_excl_tax: float, rules_discount: float}, url: string, title: string, created_at: string, enclosure_url: string, description: string}>
	 */
	private static function cached_items( string $category, string $order_by, string $order ): array {
		if ( $category !== '' ) {
			// The slug get_term_by() looks the category up by; a name with
			// no slug in it is no category of the store.
			$category = sanitize_title( $category );
			if ( $category === '' ) {
				return array();
			}
		}
		$order_by = in_array( strtolower( $order_by ), self::FEED_ORDER_BY, true ) ? strtolower( $order_by ) : '';
		// Without a sort the order changes nothing, so it is one feed.
		$order = $order_by !== '' && strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';

		if ( is_user_logged_in() ) {
			return self::category_exists( $category ) ? self::build_items( $category, $order_by, $order, false ) : array();
		}

		$key    = self::FEED_CACHE_PREFIX . md5( (string) wp_json_encode( array( SMAILY_CONNECT_VERSION, $category, $order_by, $order, get_locale(), get_woocommerce_currency() ) ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( ! self::category_exists( $category ) ) {
			return array();
		}

		$items   = self::build_items( $category, $order_by, $order, true );
		$session = WC()->session;
		if ( ! ( $session instanceof \WC_Session_Handler && $session->has_session() ) ) {
			set_transient( $key, $items, self::FEED_CACHE_SECONDS );
		}

		return $items;
	}

	/**
	 * Whether a category slug is one of the store's product categories
	 * ('' — no category — always is).
	 *
	 * @param string $category
	 * @return bool
	 */
	private static function category_exists( string $category ): bool {
		return $category === '' || get_term_by( 'slug', $category, 'product_cat' ) instanceof \WP_Term;
	}

	/**
	 * Load the feed's first MAX_FEED_ITEMS products.
	 *
	 * @param string $category
	 * @param string $order_by
	 * @param string $order
	 * @param bool $as_guest Prices as the shop shows them to a guest (ShopPriceBasis::as_guest()).
	 * @return list<array{prices: array{current: float, current_excl_tax: float, regular: float, regular_excl_tax: float, rules_discount: float}, url: string, title: string, created_at: string, enclosure_url: string, description: string}>
	 */
	private static function build_items( string $category, string $order_by, string $order, bool $as_guest ): array {
		$products = Data_Handler::get_products( $category, self::MAX_FEED_ITEMS, $order_by, $order );
		$items    = array();
		foreach ( $products as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$url = get_permalink( $product->get_id() );

			if ( $url === false ) {
				continue;
			}

			$items[] = array(
				'prices'        => $as_guest ? ShopPriceBasis::as_guest( static fn (): array => Helper::price_parts( $product ) ) : Helper::price_parts( $product ),
				'url'           => $url,
				'title'         => self::plain_text( $product->get_title() ),
				'created_at'    => $product->get_date_created()->format( DATE_RSS ),
				'enclosure_url' => self::get_product_image_url( $product->get_id() ),
				'description'   => wp_kses_post( do_shortcode( $product->get_description() ) ),
			);
		}

		return $items;
	}

	/**
	 * How many products a feed request lists: 1–250 as asked, none (0)
	 * gives the default 50, and a negative or larger number gives 250.
	 *
	 * @param int $limit The limit the feed address asks for.
	 * @return int
	 */
	public static function feed_limit( int $limit ): int {
		if ( $limit === 0 ) {
			return self::DEFAULT_FEED_ITEMS;
		}
		if ( $limit < 0 || $limit > self::MAX_FEED_ITEMS ) {
			return self::MAX_FEED_ITEMS;
		}
		return $limit;
	}

	/**
	 * A product title as the plain text the feed carries.
	 *
	 * Smaily shows the title as text, so an entity in it (WordPress stores
	 * `&` as `&amp;`) or a tag reached the email as visible text. The tags
	 * go, entities become their characters and every run of whitespace
	 * becomes one space.
	 *
	 * @param string $html The stored title.
	 * @return string
	 */
	public static function plain_text( string $html ): string {
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// With /u, \s also matches the no-break space `&nbsp;` decodes to.
		$collapsed = preg_replace( '/\s+/u', ' ', $text );

		return trim( $collapsed ?? $text );
	}

	/**
	 * A value for the inside of a feed CDATA section: a `]]>` in it would
	 * end the section, so it is split across two sections.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function cdata( string $text ): string {
		return str_replace( ']]>', ']]]]><![CDATA[>', $text );
	}

	/**
	 * Format discount percentage for display.
	 *
	 * @param float $discount
	 * @return string
	 */
	public static function format_discount_percentage( $discount ) {
		$decimals = number_format( floatval( $discount ), 1, '.', ',' );
		$decimals = rtrim( $decimals, '0' );
		$decimals = rtrim( $decimals, '.' );

		return '-' . $decimals . '%';
	}

	/**
	 * Get the thumbnail image URL for the product.
	 *
	 * @param int $product_id
	 * @return string
	 */
	private static function get_product_image_url( $product_id ) {
		$thumbnail_id = get_post_thumbnail_id( $product_id );

		if ( $thumbnail_id === false ) {
			return '';
		}

		$image_data = wp_get_attachment_image_src(
			$thumbnail_id,
			'single-post-thumbnail'
		);

		if ( $image_data === false ) {
			return '';
		}

		return $image_data[0];
	}
}
