<?php
/**
 * Single product summary reorder (breadcrumbs + brand).
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;

/**
 * Moves breadcrumbs above the title and brand under the title.
 * Removes the default product meta block (SKU, categories, tags).
 */
class ProductSummary extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'wp'                                      => 'reposition_summary',
		'woocommerce_single_product_summary'      => array( 'render_brand', 6 ),
		'woocommerce_after_single_product_summary' => array(
			array( 'open_after_sections', 14 ),
			array( 'close_after_sections', 25 ),
		),
	);

	/**
	 * Relocates breadcrumbs and unhooks default meta.
	 *
	 * SKU, categories, and tags are printed inline in WooCommerce's meta.php
	 * (not separate actions), so the whole default meta template is removed.
	 */
	public function reposition_summary(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_breadcrumb', 4 );

		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

		if ( isset( $GLOBALS['WC_Brands'] ) && is_object( $GLOBALS['WC_Brands'] ) ) {
			remove_action( 'woocommerce_product_meta_end', array( $GLOBALS['WC_Brands'], 'show_brand' ) );
		}
	}

	/**
	 * Opens the container for upsells / related products.
	 */
	public function open_after_sections(): void {
		echo '<div class="container product-single-after"><div class="container__inner product-single-after__inner">';
	}

	/**
	 * Closes the container for upsells / related products.
	 */
	public function close_after_sections(): void {
		echo '</div></div>';
	}

	/**
	 * Prints the product brand under the title.
	 */
	public function render_brand(): void {
		global $product;

		if ( ! $product || ! is_a( $product, \WC_Product::class ) ) {
			return;
		}

		$brands = get_the_terms( $product->get_id(), 'product_brand' );
		if ( empty( $brands ) || is_wp_error( $brands ) ) {
			return;
		}

		$brand = $brands[0];

		get_template_part(
			'template-parts/woocommerce/product-single/brand',
			null,
			array(
				'brand' => $brand,
			)
		);
	}
}
