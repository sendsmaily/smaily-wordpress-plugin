<?php
/**
 * WPMLAdapter tests — focused on canonical-post collapse (catalog P1).
 *
 * MiuMjau (the pilot) runs WPML + WooCommerce Multilingual, so this is the
 * pilot-relevant detector. WPML exposes its API through filters
 * (wpml_default_language, wpml_object_id), stubbed here via Brain\Monkey;
 * WCML registers product / product_variation as translatable, so the same
 * wpml_object_id resolution collapses both parents and variations.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Multilingual;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Multilingual\WPMLAdapter;

final class WPMLAdapterTest extends TestCase {

	/** @var string The language WPML is switched to in a played run. */
	private string $current = '';

	/** @var array<int, string|null> Every wpml_switch_language call, in order. */
	private array $switches = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'get_post_type' )->justReturn( 'product' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_default_language_returns_wpml_default_language_filter(): void {
		$this->stub_wpml( 'et', array() );

		self::assertSame( 'et', ( new WPMLAdapter() )->get_default_language() );
	}

	public function test_default_language_is_empty_when_filter_returns_non_string(): void {
		$this->stub_wpml( null, array() );

		self::assertSame( '', ( new WPMLAdapter() )->get_default_language() );
	}

	public function test_canonical_collapses_a_translation_to_the_default_language_post(): void {
		// WCML links the LV translation (59221) to the ET canonical (59199).
		$this->stub_wpml( 'et', array( 59221 => 59199 ) );

		self::assertSame( 59199, ( new WPMLAdapter() )->get_canonical_post_id( 59221 ) );
	}

	public function test_canonical_of_a_default_language_post_is_itself(): void {
		$this->stub_wpml( 'et', array( 59199 => 59199 ) );

		self::assertSame( 59199, ( new WPMLAdapter() )->get_canonical_post_id( 59199 ) );
	}

	public function test_canonical_falls_back_to_input_when_untranslated(): void {
		// wpml_object_id with return_original=false yields null for a post with
		// no default-language translation → never drop, key on itself.
		$this->stub_wpml( 'et', array() );

		self::assertSame( 4242, ( new WPMLAdapter() )->get_canonical_post_id( 4242 ) );
	}

	public function test_canonical_falls_back_to_input_when_no_default_language(): void {
		$this->stub_wpml( null, array() );

		self::assertSame( 4242, ( new WPMLAdapter() )->get_canonical_post_id( 4242 ) );
	}

	/**
	 * CON-527: WPML and WooCommerce Multilingual build a product's address in
	 * the CURRENT language. Each language's link and name are read with WPML
	 * switched to that language, and the request's language is restored.
	 */
	public function test_translations_read_each_language_with_wpml_switched_to_it(): void {
		$this->play_wpml( 'et', array( 'fi' => 101, 'et' => 102 ) );

		$translations = ( new WPMLAdapter() )->get_translations( 101 );

		self::assertSame(
			array(
				'fi' => 'https://shop.test/fi/tuote/101/',
				'et' => 'https://shop.test/toode/102/',
			),
			$translations['product_url']
		);
		self::assertSame( array( 'fi' => 'Nimi 101 (fi)', 'et' => 'Nimi 102 (et)' ), $translations['name'] );
		self::assertSame( array( 'fi', 'et', 'et', 'et' ), $this->switches, 'Switched per language, then back to the request language each time.' );
		self::assertSame( 'et', $this->current );
	}

	public function test_translated_permalink_is_read_in_its_language_and_the_language_is_restored(): void {
		$this->play_wpml( 'et', array( 'fi' => 101, 'et' => 102 ) );

		self::assertSame( 'https://shop.test/fi/tuote/101/', ( new WPMLAdapter() )->get_translated_permalink( 102, 'fi' ) );
		self::assertSame( array( 'fi', 'et' ), $this->switches );
	}

	public function test_the_language_is_restored_when_a_lookup_throws(): void {
		$this->play_wpml( 'et', array( 'fi' => 101, 'et' => 102 ) );
		Functions\when( 'get_permalink' )->alias(
			static function () {
				throw new \RuntimeException( 'permalink failed' );
			}
		);

		try {
			( new WPMLAdapter() )->get_translations( 101 );
			self::fail( 'The lookup error is not swallowed.' );
		} catch ( \RuntimeException $e ) {
			self::assertSame( 'permalink failed', $e->getMessage() );
		}
		self::assertSame( array( 'fi', 'et' ), $this->switches );
		self::assertSame( 'et', $this->current );
	}

	/**
	 * Play WPML with a current language and one translation per language. The
	 * address and the name depend on the language WPML is switched to, as
	 * WooCommerce Multilingual's translated product base does: read in the
	 * wrong language, a translation gets the wrong base.
	 *
	 * @param string             $current      the request's language.
	 * @param array<string, int> $translations language => translated post id.
	 */
	private function play_wpml( string $current, array $translations ): void {
		$this->current  = $current;
		$this->switches = array();
		$bases          = array( 'fi' => 'fi/tuote', 'et' => 'toode' );

		Functions\when( 'apply_filters' )->alias(
			function ( string $tag, $value = null, ...$args ) use ( $translations ) {
				if ( $tag === 'wpml_active_languages' ) {
					return array_fill_keys( array_keys( $translations ), array() );
				}
				if ( $tag === 'wpml_current_language' ) {
					return $this->current;
				}
				if ( $tag === 'wpml_object_id' ) {
					return $translations[ $args[2] ] ?? null;
				}
				return $value;
			}
		);
		Functions\when( 'do_action' )->alias(
			function ( string $tag, $value = null ): void {
				if ( $tag === 'wpml_switch_language' ) {
					$this->switches[] = $value;
					$this->current    = (string) $value;
				}
			}
		);
		Functions\when( 'get_permalink' )->alias(
			fn ( int $id ): string => 'https://shop.test/' . $bases[ $this->current ] . '/' . $id . '/'
		);
		Functions\when( 'get_the_title' )->alias(
			fn ( int $id ): string => 'Nimi ' . $id . ' (' . $this->current . ')'
		);
		Functions\when( 'get_post_field' )->justReturn( '' );
	}

	/**
	 * Stub WPML's two filters: wpml_default_language → $default, and
	 * wpml_object_id → the mapped canonical id (null when unmapped, mirroring
	 * WPML's return_original_if_missing=false behaviour).
	 *
	 * @param string|null     $default wpml_default_language return value.
	 * @param array<int, int> $map     post id → default-language post id.
	 */
	private function stub_wpml( ?string $default, array $map ): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( string $tag, $value = null, ...$args ) use ( $default, $map ) {
				if ( $tag === 'wpml_default_language' ) {
					return $default;
				}
				if ( $tag === 'wpml_object_id' ) {
					return $map[ $value ] ?? null;
				}
				return $value;
			}
		);
	}
}
