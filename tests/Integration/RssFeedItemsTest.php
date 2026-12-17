<?php
/**
 * Integration: what the public product RSS feed lists (CON-345, CON-526).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;
use Smaily_Connect\Integrations\WooCommerce\Rss;

/**
 * The feed at /smaily-rss-feed is public and takes its limit from the
 * address. It must never list a password-protected product, and it lists
 * at most 250 products whatever the address asks for — a missing (0)
 * limit keeps the default 50. A built feed is kept 15 minutes, keyed on
 * the category and the sort only, so the limit and the tax rate of an
 * address do not make the store build it again. Descriptions go out as
 * HTML, titles as plain text. Each test seeds products in a category of
 * its own and asks for that category, so the store's other products do
 * not count; EnvScrub forgets the built feeds before and after each test.
 */
final class RssFeedItemsTest extends TestCase {

	/** @var list<int> */
	private array $product_ids = array();

	/** @var list<int> */
	private array $term_ids = array();

	private int $builds = 0;

	/**
	 * The built feeds the store kept in this test: transient name => the
	 * expiration (seconds) it was stored with.
	 *
	 * @var array<string, int>
	 */
	private array $stored = array();

	protected function setUp(): void {
		parent::setUp();
		wp_set_current_user( 0 );
		EnvScrub::reset();
		add_filter( 'woocommerce_product_object_query_args', array( $this, 'count_build' ) );
		add_action( self::stored_transient_hook(), array( $this, 'record_stored_feed' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'woocommerce_product_object_query_args', array( $this, 'count_build' ) );
		remove_action( self::stored_transient_hook(), array( $this, 'record_stored_feed' ), 10 );
		wp_set_current_user( 0 );
		foreach ( $this->product_ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$product->delete( true );
			}
		}
		foreach ( $this->term_ids as $term_id ) {
			wp_delete_term( $term_id, 'product_cat' );
		}
		$this->product_ids = array();
		$this->term_ids    = array();
		$this->stored      = array();
		EnvScrub::reset();
		parent::tearDown();
	}

	/**
	 * Counts the feed's product queries: one query is one build.
	 *
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>
	 */
	public function count_build( array $args ): array {
		++$this->builds;
		return $args;
	}

	/**
	 * The action set_transient() fires after it stored a value, with the
	 * name, the value and the expiration: `set_transient` since WordPress
	 * 6.8, which deprecates `setted_transient` (the oldest CI leg runs 6.6).
	 */
	private static function stored_transient_hook(): string {
		return version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) ? 'set_transient' : 'setted_transient';
	}

	/**
	 * Records a built feed the store keeps.
	 *
	 * @param string $transient
	 * @param mixed  $value
	 * @param int    $expiration
	 */
	public function record_stored_feed( $transient, $value, $expiration ): void {
		if ( str_starts_with( (string) $transient, Rss::FEED_CACHE_PREFIX ) ) {
			$this->stored[ (string) $transient ] = (int) $expiration;
		}
	}

	public function test_a_password_protected_product_is_never_listed(): void {
		$slug = $this->category( 'con345-password' );
		$this->product( $slug, 'CON-345 public product' );
		$protected = $this->product( $slug, 'CON-345 protected product' );
		wp_update_post(
			array(
				'ID'            => $protected,
				'post_password' => 'secret',
			)
		);

		foreach ( array( '-1', '0', '500' ) as $limit ) {
			$feed = $this->render_feed( array( 'category' => $slug, 'limit' => $limit ) );
			self::assertSame( array( 'CON-345 public product' ), $this->titles( $feed ), "limit {$limit}" );
		}
	}

	public function test_the_feed_lists_at_most_250_products_and_50_by_default(): void {
		$slug = $this->category( 'con526-limit' );
		for ( $i = 1; $i <= 251; $i++ ) {
			$this->product( $slug, "CON-526 product {$i}" );
		}

		$feed = function ( string $limit, string $order_by = '', string $order = '' ) use ( $slug ): \SimpleXMLElement {
			return $this->render_feed(
				array(
					'category' => $slug,
					'limit'    => $limit,
					'order_by' => $order_by,
					'order'    => $order,
				)
			);
		};

		self::assertSame( 250, count( $feed( '250' )->channel->item ), 'a limit of 250 in a category of 251' );
		self::assertSame( 250, count( $feed( '500' )->channel->item ), 'a limit over 250' );
		self::assertSame( 250, count( $feed( '-1' )->channel->item ), 'a negative limit' );
		self::assertSame( 50, count( $feed( '' )->channel->item ), 'no limit' );
		$sorted = $feed( '7', 'name', 'ASC' );
		self::assertSame( 7, count( $sorted->channel->item ), 'a limit inside 1-250' );
		self::assertSame(
			array( 'CON-526 product 1', 'CON-526 product 10', 'CON-526 product 100' ),
			array_slice( $this->titles( $sorted ), 0, 3 ),
			'a limit is the first products of the sort'
		);
	}

	public function test_the_same_address_twice_within_15_minutes_builds_the_feed_once(): void {
		$slug = $this->category( 'con526-cache' );
		$this->product( $slug, 'CON-526 cached product' );
		$address = array(
			'category' => $slug,
			'limit'    => '20',
			'order_by' => 'date',
			'order'    => 'DESC',
			'tax_rate' => '24',
		);

		$first  = $this->render_feed( $address )->asXML();
		$second = $this->render_feed( $address )->asXML();

		self::assertSame( 1, $this->builds );
		self::assertSame( $this->without_build_date( (string) $first ), $this->without_build_date( (string) $second ) );

		// Another limit or tax rate is applied to the same built feed.
		$this->render_feed( array_merge( $address, array( 'limit' => '5', 'tax_rate' => '9' ) ) );
		self::assertSame( 1, $this->builds, 'the limit and the tax rate are no part of the cache' );

		// Another sort is another feed.
		$this->render_feed( array_merge( $address, array( 'order' => 'ASC' ) ) );
		self::assertSame( 2, $this->builds );

		self::assertCount( 2, $this->stored );
		$this->assert_kept_at_most_the_cache_time( array_key_first( $this->stored ) );
	}

	public function test_a_price_change_shows_once_the_built_feed_expires(): void {
		$slug = $this->category( 'con526-price' );
		$id   = $this->product( $slug, 'CON-526 price product' );
		$address = array(
			'category' => $slug,
			'tax_rate' => '0',
		);
		self::assertSame( '10.00', $this->first_price( $this->render_feed( $address ) ) );

		$product = wc_get_product( $id );
		self::assertInstanceOf( \WC_Product::class, $product );
		$product->set_regular_price( '12' );
		$product->save();

		// Within the 15 minutes the built feed is served.
		self::assertSame( '10.00', $this->first_price( $this->render_feed( $address ) ) );

		// The built feed lives 15 minutes at most; once it has expired the
		// feed shows the new price.
		self::assertCount( 1, $this->stored );
		$name = array_key_first( $this->stored );
		$this->assert_kept_at_most_the_cache_time( $name );
		delete_transient( $name );

		self::assertSame( '12.00', $this->first_price( $this->render_feed( $address ) ) );
		self::assertSame( 2, $this->builds );
	}

	public function test_an_address_outside_the_fixed_sets_stores_nothing_new(): void {
		$slug = $this->category( 'con526-bound' );
		$this->product( $slug, 'CON-526 bound product' );

		$this->render_feed( array( 'category' => 'con526-no-such-category' ) );
		self::assertSame( array(), $this->stored, 'an unknown category' );
		self::assertSame( 0, $this->builds );

		foreach ( array( 'name', 'NAME', 'price', 'rand', '' ) as $order_by ) {
			$this->render_feed( array( 'category' => $slug, 'order_by' => $order_by, 'order' => 'asc' ) );
		}
		// name and NAME are one sort; price, rand and none are no sort.
		self::assertCount( 2, $this->stored );
		self::assertSame( 2, $this->builds );
	}

	public function test_a_signed_in_visitor_neither_reads_nor_stores_the_built_feed(): void {
		$slug = $this->category( 'con526-signed-in' );
		$this->product( $slug, 'CON-526 signed-in product' );
		$user = wp_insert_user(
			array(
				'user_login' => 'con526-feed-reader',
				'user_pass'  => wp_generate_password(),
				'user_email' => 'con526-feed-reader@example.test',
			)
		);
		self::assertIsInt( $user );

		try {
			wp_set_current_user( $user );
			$this->render_feed( array( 'category' => $slug ) );
			$this->render_feed( array( 'category' => $slug ) );
			self::assertSame( 2, $this->builds );
			self::assertSame( array(), $this->stored );
		} finally {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user );
		}
	}

	/**
	 * 3.32.0 audit L3: the stored feed carries the prices a guest sees on
	 * the store's base location — never a shopper's VAT exemption or
	 * address — and a request with a WooCommerce session (whose cart can
	 * meet a Discount Rules condition) stores nothing. Prices are entered
	 * without VAT and shown with it; the store is in Estonia (24 %).
	 */
	public function test_the_stored_feed_carries_the_guest_price_whatever_the_shopper(): void {
		$options = array( 'woocommerce_calc_taxes', 'woocommerce_prices_include_tax', 'woocommerce_tax_display_shop', 'woocommerce_default_country' );
		$saved   = array();
		foreach ( $options as $option ) {
			$saved[ $option ] = get_option( $option );
		}
		$customer = WC()->customer;
		$session  = WC()->session;
		$rate     = \WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => 'EE',
				'tax_rate'          => '24.0000',
				'tax_rate_name'     => 'VAT',
				'tax_rate_priority' => 1,
				'tax_rate_order'    => 0,
				'tax_rate_class'    => '',
			)
		);

		try {
			update_option( 'woocommerce_calc_taxes', 'yes' );
			update_option( 'woocommerce_prices_include_tax', 'no' );
			update_option( 'woocommerce_tax_display_shop', 'incl' );
			update_option( 'woocommerce_default_country', 'EE' );
			$slug = $this->category( 'audit-l3-guest-price' );
			$this->product( $slug, 'Audit L3 product' );

			// A VAT-exempt shopper in another country, no session.
			$shopper = new \WC_Customer();
			$shopper->set_is_vat_exempt( true );
			$shopper->set_billing_country( 'FI' );
			$shopper->set_shipping_country( 'FI' );
			WC()->customer = $shopper;

			self::assertSame( '12.40', $this->first_price( $this->render_feed( array( 'category' => $slug ) ) ) );
			self::assertCount( 1, $this->stored );
			$name   = (string) array_key_first( $this->stored );
			$stored = get_transient( $name );
			self::assertIsArray( $stored );
			self::assertEquals( 12.4, $stored[0]['prices']['current'], 'The base-location guest price is stored.' );
			self::assertSame( $shopper, WC()->customer, 'The shopper is put back.' );
			delete_transient( $name );
			$this->stored = array();

			// The same shopper with a WooCommerce session.
			WC()->session = new class() extends \WC_Session_Handler {
				/** A shopper whose session cookie came with the request. */
				public function has_session() {
					return true;
				}
			};
			self::assertSame( '12.40', $this->first_price( $this->render_feed( array( 'category' => $slug ) ) ) );
			self::assertSame( array(), $this->stored, 'A request with a session stores nothing.' );
			self::assertFalse( get_transient( $name ) );
		} finally {
			WC()->customer = $customer;
			WC()->session  = $session;
			\WC_Tax::_delete_tax_rate( $rate );
			foreach ( $saved as $option => $value ) {
				if ( $value === false ) {
					delete_option( $option );
				} else {
					update_option( $option, $value );
				}
			}
		}
	}

	/**
	 * Smaily renders the description as HTML and shows the title as text:
	 * an escaped description reached the email as visible tags, and a
	 * title with the store's entities in it as `&quot;` (customer report,
	 * 2026-11-20, CON-353). The description keeps its HTML (a script
	 * dropped), the title is plain text, links keep a bare `&`, and the
	 * dates are RFC 822 English, in a feed an XML parser reads.
	 */
	public function test_the_feed_sends_html_descriptions_and_plain_text_titles(): void {
		global $wpdb;
		$slug = $this->category( 'rss-plain-text' );
		$id   = $this->product( $slug, 'Pojeng "Alexander Fleming" & Õie ümbris' );
		// Written past the save filters, as a user who may post unfiltered
		// HTML (or an import) stores it.
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_content' => '<strong> Üldinfo</strong> <ul><li>Õitseb juunis&nbsp;ja juulis</li>'
					. "<li><span class=\"Y2IQFc\" lang=\"et\">Sort 'Cora Louise'</span></li></ul>"
					. '<p>Märkus: a ]]> b</p><script>alert(1)</script>',
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );

		$add_query = static function ( string $url ): string {
			return add_query_arg( array( 'a' => '1', 'b' => '2' ), $url );
		};
		add_filter( 'post_type_link', $add_query );
		try {
			$feed = $this->render_feed(
				array(
					'category' => $slug,
					'limit'    => '5',
				)
			);
		} finally {
			remove_filter( 'post_type_link', $add_query );
		}

		self::assertCount( 1, $feed->channel->item );
		$item = $feed->channel->item[0];

		self::assertSame( 'Pojeng "Alexander Fleming" & Õie ümbris', (string) $item->title );
		$description = (string) $item->description;
		self::assertStringStartsWith(
			"<strong> Üldinfo</strong> <ul><li>Õitseb juunis&nbsp;ja juulis</li><li><span class=\"Y2IQFc\" lang=\"et\">Sort 'Cora Louise'</span></li></ul><p>Märkus: a ]]",
			$description
		);
		self::assertStringNotContainsString( '&lt;', $description );
		self::assertStringNotContainsString( '<script', $description );
		self::assertStringEndsWith( '?a=1&b=2', (string) $item->link );
		self::assertSame( (string) $item->link, (string) $item->guid );

		$built = (string) $feed->channel->lastBuildDate;
		self::assertMatchesRegularExpression(
			'/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun), \d{2} (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) \d{4} \d{2}:\d{2}:\d{2} [+-]\d{4}$/',
			$built
		);
		self::assertInstanceOf( \DateTimeImmutable::class, \DateTimeImmutable::createFromFormat( DATE_RSS, $built ) );
		self::assertInstanceOf( \DateTimeImmutable::class, \DateTimeImmutable::createFromFormat( DATE_RSS, (string) $item->pubDate ) );
	}

	private function category( string $slug ): string {
		$term = wp_insert_term( $slug, 'product_cat', array( 'slug' => $slug ) );
		self::assertIsArray( $term );
		$this->term_ids[] = (int) $term['term_id'];
		return $slug;
	}

	private function product( string $category_slug, string $name ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( '10' );
		$term = get_term_by( 'slug', $category_slug, 'product_cat' );
		self::assertInstanceOf( \WP_Term::class, $term );
		$product->set_category_ids( array( (int) $term->term_id ) );
		$id                  = $product->save();
		$this->product_ids[] = $id;
		return $id;
	}

	/**
	 * Render the feed template for an address's query string, as the
	 * public request does, and parse it.
	 *
	 * @param array<string, string> $query
	 */
	private function render_feed( array $query ): \SimpleXMLElement {
		$vars = array( 'category', 'limit', 'order_by', 'order', 'tax_rate' );
		foreach ( $vars as $var ) {
			set_query_var( $var, $query[ $var ] ?? '' );
		}
		// PHPUnit's output is already out, so the template's header() call
		// only warns; that one warning is expected here.
		set_error_handler(
			static function ( int $errno, string $message ): bool {
				return str_starts_with( $message, 'Cannot modify header information' );
			},
			E_WARNING
		);
		ob_start();
		try {
			include SMAILY_CONNECT_PLUGIN_PATH . 'public/template/smaily-rss-feed.php';
		} finally {
			$xml = (string) ob_get_clean();
			restore_error_handler();
			foreach ( $vars as $var ) {
				set_query_var( $var, '' );
			}
		}

		$previous = libxml_use_internal_errors( true );
		$feed     = simplexml_load_string( $xml, \SimpleXMLElement::class, LIBXML_NOCDATA );
		libxml_use_internal_errors( $previous );
		self::assertInstanceOf( \SimpleXMLElement::class, $feed, "The feed is not well-formed XML:\n{$xml}" );
		return $feed;
	}

	/**
	 * @return list<string>
	 */
	private function titles( \SimpleXMLElement $feed ): array {
		$titles = array();
		foreach ( $feed->channel->item as $item ) {
			$titles[] = (string) $item->title;
		}
		return $titles;
	}

	/**
	 * The number part of the first item's `smly:price`.
	 */
	private function first_price( \SimpleXMLElement $feed ): string {
		$price = (string) $feed->channel->item[0]->children( 'https://sendsmaily.net/schema/editor/rss.xsd' )->price;
		self::assertMatchesRegularExpression( '/^\d+\.\d{2}/', $price );
		return (string) preg_replace( '/^(\d+\.\d{2}).*$/s', '$1', $price );
	}

	/**
	 * A stored feed expires within FEED_CACHE_SECONDS.
	 */
	private function assert_kept_at_most_the_cache_time( ?string $name ): void {
		self::assertNotNull( $name );
		self::assertGreaterThan( 0, $this->stored[ $name ] );
		self::assertLessThanOrEqual( Rss::FEED_CACHE_SECONDS, $this->stored[ $name ] );
	}

	private function without_build_date( string $xml ): string {
		return (string) preg_replace( '#<lastBuildDate>.*?</lastBuildDate>#s', '', $xml );
	}
}
