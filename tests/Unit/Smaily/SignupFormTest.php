<?php
/**
 * CON-478: the store's newsletter forms carry their settings signed, so the
 * signup route sends only what the merchant set up — never a field, address
 * or language a request makes up.
 *
 * @package Smaily\Connect\Tests\Unit\Smaily
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Smaily;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Smaily\Connect\Smaily\SignupForm;

final class SignupFormTest extends TestCase {

	private string $salt = 'site-one-salt';

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_salt' )->alias( fn (): string => $this->salt );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'esc_attr' )->alias( static fn ( $value ): string => htmlspecialchars( (string) $value, ENT_QUOTES ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_the_posted_form_reads_back_as_the_merchant_set_it_up(): void {
		$posted = $this->posted(
			SignupForm::hidden_inputs(
				'et',
				'https://shop.example/thanks',
				'https://shop.example/sorry?x=1',
				array(
					'source' => 'footer',
					'list'   => 'news & offers',
				)
			)
		);

		self::assertSame(
			array(
				'language'    => 'et',
				'success_url' => 'https://shop.example/thanks',
				'failure_url' => 'https://shop.example/sorry?x=1',
				'fields'      => array(
					'source' => 'footer',
					'list'   => 'news & offers',
				),
			),
			SignupForm::read( $posted[ SignupForm::FIELD_FORM ], $posted[ SignupForm::FIELD_SIGNATURE ] )
		);
	}

	public function test_the_form_carries_an_empty_honeypot_hidden_from_shoppers(): void {
		$html = SignupForm::hidden_inputs( 'et', 'https://shop.example/', 'https://shop.example/', array() );

		self::assertArrayHasKey( SignupForm::FIELD_HONEYPOT, $this->posted( $html ) );
		self::assertSame( '', $this->posted( $html )[ SignupForm::FIELD_HONEYPOT ] );
		self::assertStringContainsString( 'tabindex="-1"', $html );
		self::assertStringContainsString( 'aria-hidden="true"', $html );
	}

	public function test_a_changed_setting_is_refused(): void {
		$posted = $this->posted( SignupForm::hidden_inputs( 'et', 'https://shop.example/', 'https://shop.example/', array( 'source' => 'footer' ) ) );
		$config = json_decode( (string) base64_decode( $posted[ SignupForm::FIELD_FORM ], true ), true );

		$config['fields']['smaily_rec_profiling'] = '1';
		$forged                                   = base64_encode( (string) json_encode( $config ) );

		self::assertNull( SignupForm::read( $forged, $posted[ SignupForm::FIELD_SIGNATURE ] ) );
	}

	public function test_another_site_s_signature_is_refused(): void {
		$posted     = $this->posted( SignupForm::hidden_inputs( 'et', 'https://shop.example/', 'https://shop.example/', array() ) );
		$this->salt = 'site-two-salt';

		self::assertNull( SignupForm::read( $posted[ SignupForm::FIELD_FORM ], $posted[ SignupForm::FIELD_SIGNATURE ] ) );
	}

	public function test_a_form_that_is_not_one_is_refused(): void {
		self::assertNull( SignupForm::read( '', '' ) );
		self::assertNull( SignupForm::read( 'bm90IGpzb24=', '' ) );

		$not_a_config = base64_encode( '"a string"' );
		self::assertNull( SignupForm::read( $not_a_config, hash_hmac( 'sha256', $not_a_config, $this->salt ) ) );
	}

	public function test_the_block_and_elementor_rows_become_one_field_list(): void {
		self::assertSame(
			array(
				'source' => 'footer',
				'list'   => 'b',
			),
			SignupForm::fields(
				array(
					array(
						'name'  => 'source',
						'value' => 'footer',
					),
					array(
						'name'  => '',
						'value' => 'no name',
					),
					'not a row',
					array( 'name' => 'list' ),
					array(
						'name'  => 'list',
						'value' => 'b',
					),
				),
				'name',
				'value'
			)
		);
	}

	/**
	 * The name => value pairs a browser posts for the hidden inputs.
	 *
	 * @return array<string, string>
	 */
	private function posted( string $html ): array {
		preg_match_all( '/<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"/', $html, $matches, PREG_SET_ORDER );
		$posted = array();
		foreach ( $matches as $match ) {
			$posted[ $match[1] ] = html_entity_decode( $match[2], ENT_QUOTES );
		}
		return $posted;
	}
}
