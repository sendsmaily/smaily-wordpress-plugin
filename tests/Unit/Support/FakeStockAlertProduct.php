<?php
/**
 * A WooCommerce product double for the "Notify me when it's back" unit tests
 * (CON-360): a simple product or a variation with a status and a stock state.
 *
 * @package Smaily\Connect\Tests
 */

declare(strict_types=1);

namespace Smaily\Connect\Tests\Unit\Support;

// The unit suite loads no WooCommerce; another test file may already have
// declared a smaller shim, so this one declares only when none is there and
// the double below overrides every method it is asked.
if ( ! class_exists( \WC_Product::class ) ) {
	// phpcs:ignore Squiz.Commenting.ClassComment.Missing -- test shim.
	eval(
		<<<'PHP'
		class WC_Product {
			public function get_id( $context = 'view' ) { return 0; }
			public function get_parent_id( $context = 'view' ) { return 0; }
			public function get_sku( $context = 'view' ) { return ''; }
		}
PHP
	);
}

final class FakeStockAlertProduct extends \WC_Product {

	private int $id;
	private string $type;
	private string $status;
	private bool $in_stock;
	private int $parent;

	public function __construct( int $id, string $type = 'simple', bool $in_stock = false, string $status = 'publish', int $parent = 0 ) {
		$this->id       = $id;
		$this->type     = $type;
		$this->in_stock = $in_stock;
		$this->status   = $status;
		$this->parent   = $parent;
	}

	public function get_id( $context = 'view' ) {
		return $this->id;
	}

	public function get_parent_id( $context = 'view' ) {
		return $this->parent;
	}

	public function get_sku( $context = 'view' ) {
		return 'MERCHANT-SKU';
	}

	/**
	 * @param string|array<int, string> $type
	 */
	public function is_type( $type ) {
		return in_array( $this->type, (array) $type, true );
	}

	public function get_status( $context = 'view' ) {
		return $this->status;
	}

	public function is_in_stock() {
		return $this->in_stock;
	}
}
