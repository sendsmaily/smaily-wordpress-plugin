<?php
/**
 * Test-support trait — the store's own back-in-stock email as the CON-515
 * tests drive it.
 *
 * @package Smaily\Connect\Tests\Integration
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Integration\Support;

defined( 'ABSPATH' ) || exit;

use PHPUnit\Framework\Assert;
use Smaily\Connect\Bootstrap;
use Smaily\Connect\Smaily\RecEngine\StockAlerts;
use Smaily\Connect\Smaily\StockAlertEmail;

/**
 * The settings save, the restock and its job, and the automation bodies of a
 * flush for the test's product (`$this->product_id`) and workflow
 * (`self::WORKFLOW`), both declared by the using class — one copy for
 * OwnStockAlertsTest and OwnStockAlertGuestsTest.
 */
trait OwnStockAlertFlow {

	/**
	 * Settings → WooCommerce: the own alert on, the workflow for every
	 * language, and — when given — the email's discount code setting.
	 *
	 * @param array<string, mixed> $discounts
	 */
	private function save_settings( array $discounts = array() ): void {
		RestRequestHelper::login_as_admin();
		$data = array(
			'stockAlertOwnEnabled' => true,
			'automationMappings'   => array(
				array(
					'triggerType'       => StockAlertEmail::TRIGGER,
					'language'          => 'default',
					'accountKey'        => 'default',
					'workflowId'        => self::WORKFLOW,
					'isDefaultFallback' => true,
				),
			),
		);
		if ( $discounts !== array() ) {
			$data['automationDiscounts'] = $discounts;
		}
		$saved = RestRequestHelper::post(
			'/settings',
			array(
				'tab'  => 'woocommerce',
				'data' => $data,
			)
		);
		Assert::assertSame( 200, $saved->get_status() );
		Assert::assertSame( '1', get_option( StockAlerts::OPTION_OWN ) );
		Bootstrap::instance()->stock_alerts()->forget_workflow_memo();
		wp_set_current_user( 0 );
	}

	private function restock(): void {
		$product = wc_get_product( $this->product_id );
		$product->set_stock_status( 'instock' );
		$product->save();
	}

	/** The job as Action Scheduler runs it; the queued copy is dropped. */
	private function run_job(): void {
		as_unschedule_all_actions( StockAlertEmail::RESTOCK_HOOK, array( $this->product_id ), StockAlertEmail::AS_GROUP );
		do_action( StockAlertEmail::RESTOCK_HOOK, $this->product_id );
	}

	/**
	 * @param array<int, mixed> $bodies What PipelineFixture::flush() posted.
	 *
	 * @return array<int, array<string, mixed>> The automation POST bodies.
	 */
	private function automation_posts( array $bodies ): array {
		return array_values(
			array_filter(
				array_map( static fn ( $body ) => is_string( $body ) ? json_decode( $body, true ) : $body, $bodies ),
				static fn ( $body ): bool => is_array( $body ) && isset( $body['autoresponder'] )
			)
		);
	}

	/** Bootstrap keeps one Smaily client per account for the process. */
	private function forget_clients(): void {
		$bootstrap = Bootstrap::instance();
		$prop      = new \ReflectionProperty( $bootstrap, 'smaily_clients' );
		$prop->setAccessible( true );
		$prop->setValue( $bootstrap, array() );
	}
}
