<?php
/**
 * Integration: on a Polylang store each translation's catalogue link and
 * name are its own (CON-527).
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Smaily\Connect\Multilingual\PolylangAdapter;
use Smaily\Connect\Smaily\RecEngine\CatalogPayloadBuilder;
use Smaily\Connect\Tests\Integration\Support\EnvScrub;

/**
 * Real Polylang (wp-env installs it; the dev site has no languages). With
 * no languages Polylang starts no context in the suite's process, so the
 * test runs in a process of its own: it starts Polylang's admin context
 * (the one a background run or an admin save gets), adds Estonian
 * (default) and Finnish, makes `product` a translated post type and links
 * an Estonian and a Finnish product. Polylang sets up its link filters
 * only when languages exist when it starts, so the test builds them. The
 * request's language is Finnish while the Estonian product is built — the
 * WPML failure was a link built in the request's language instead of the
 * translation's. tearDown deletes the products and the languages and puts
 * the post types back, in the database the suite shares with the dev site.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class PolylangProductTranslationsTest extends TestCase {

	/** @var array<int, int> Language term ids the test added. */
	private array $languages = array();

	/** @var array<int, int> */
	private array $products = array();

	/** @var array<int, string> Polylang's translated post types before the test. */
	private array $post_types = array();

	protected function setUp(): void {
		parent::setUp();
		if ( ! class_exists( \Polylang::class ) || ! class_exists( 'WC_Product_Simple' ) ) {
			self::markTestSkipped( 'Polylang or WooCommerce not active.' );
		}
		if ( ! function_exists( 'PLL' ) ) {
			add_filter( 'pll_context', static fn (): string => 'PLL_Admin' );
			( new \Polylang() )->init();
		}
		if ( pll_languages_list() !== array() ) {
			self::markTestSkipped( 'The site has Polylang languages of its own; the test does not touch them.' );
		}
		EnvScrub::reset();

		$polylang         = PLL();
		$this->post_types = (array) $polylang->options['post_types'];
		$polylang->options->set( 'post_types', array_merge( $this->post_types, array( 'product' ) ) );
		foreach ( array( array( 'et', 'Eesti' ), array( 'fi', 'Suomi' ) ) as $language ) {
			$added = $polylang->model->languages->add(
				array(
					'locale'         => $language[0],
					'slug'           => $language[0],
					'name'           => $language[1],
					'no_default_cat' => true,
				)
			);
			self::assertInstanceOf( \PLL_Language::class, $added );
			$this->languages[] = (int) $added->term_id;
		}
		$polylang->model->cache->clean();
		$polylang->links         = new \PLL_Admin_Links( $polylang );
		$polylang->filters_links = new \PLL_Filters_Links( $polylang );
	}

	protected function tearDown(): void {
		if ( function_exists( 'PLL' ) && $this->languages !== array() ) {
			$polylang          = PLL();
			$polylang->curlang = null;
			foreach ( $this->products as $product_id ) {
				wp_delete_post( $product_id, true );
			}
			foreach ( $this->languages as $term_id ) {
				$polylang->model->languages->delete( $term_id );
			}
			$polylang->options->set( 'post_types', $this->post_types );
			$polylang->options->save();
		}
		$this->products  = array();
		$this->languages = array();
		parent::tearDown();
	}

	public function test_each_translation_carries_its_own_link_and_name(): void {
		$estonian = $this->product( 'Koeratoit', 'koeratoit', 'et' );
		$finnish  = $this->product( 'Koiranruoka', 'koiranruoka', 'fi' );
		pll_save_post_translations(
			array(
				'et' => $estonian,
				'fi' => $finnish,
			)
		);
		PLL()->curlang = PLL()->model->get_language( 'fi' );

		$row = ( new CatalogPayloadBuilder( new PolylangAdapter() ) )->build( wc_get_product( $estonian ), '' );

		self::assertSame(
			array(
				'et' => home_url( '/product/koeratoit/' ),
				'fi' => home_url( '/fi/product/koiranruoka/' ),
			),
			$row['product_url']
		);
		self::assertSame(
			array(
				'et' => 'Koeratoit',
				'fi' => 'Koiranruoka',
			),
			$row['name']
		);
	}

	private function product( string $name, string $slug, string $language ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_slug( $slug );
		$product->set_regular_price( '5.00' );
		$id               = (int) $product->save();
		$this->products[] = $id;
		pll_set_post_language( $id, $language );
		return $id;
	}
}
