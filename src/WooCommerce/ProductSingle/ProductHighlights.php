<?php
/**
 * Product page highlights (shop settings repeater).
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;

/**
 * Renders shop-wide product highlights under add-to-cart.
 */
class ProductHighlights extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'woocommerce_single_product_summary' => array( 'render', 35 ),
	);

	/**
	 * Prints the highlights grid when configured.
	 */
	public function render(): void {
		if ( ! function_exists( 'get_field' ) ) {
			return;
		}

		$items = get_field( 'product_highlights', 'option' );
		if ( empty( $items ) || ! is_array( $items ) ) {
			return;
		}

		$items = array_values(
			array_filter(
				$items,
				static function ( $item ): bool {
					return is_array( $item ) && ! empty( $item['label'] );
				}
			)
		);

		if ( empty( $items ) ) {
			return;
		}

		get_template_part(
			'template-parts/woocommerce/product-single/highlights',
			null,
			array(
				'items' => $items,
			)
		);
	}
}
