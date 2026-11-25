<?php
/**
 * Single product summary accordions (from product data tabs).
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;

/**
 * Moves product tabs into the summary as native details/summary accordions.
 */
class ProductAccordions extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'wp'                                   => 'setup',
		'woocommerce_single_product_summary'   => array( 'render', 45 ),
		'woocommerce_after_single_product_summary' => array( 'clear_after_summary', 5 ),
	);

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'woocommerce_product_tabs' => array( 'configure_tabs', 20 ),
	);

	/**
	 * Unhooks default tabs and suppresses duplicate panel headings.
	 */
	public function setup(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );

		add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
		add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );
	}

	/**
	 * Renames/reorders core tabs and removes reviews for the accordion UI.
	 *
	 * @param array<string, array<string, mixed>> $tabs Product tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function configure_tabs( array $tabs ): array {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $tabs;
		}

		if ( isset( $tabs['additional_information'] ) ) {
			$tabs['additional_information']['title']    = __( 'Specifikationer', 'tg' );
			$tabs['additional_information']['priority'] = 5;
		}

		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title']    = __( 'Mere information', 'tg' );
			$tabs['description']['priority'] = 10;
		}

		unset( $tabs['reviews'] );

		return $tabs;
	}

	/**
	 * Clears gallery/summary floats before upsells/related.
	 *
	 * WooCommerce relied on `.woocommerce-tabs { clear: both }` for this;
	 * with tabs moved into the summary that clear is gone.
	 */
	public function clear_after_summary(): void {
		echo '<div class="clear"></div>';
	}

	/**
	 * Prints summary accordions from the filtered product tabs list.
	 */
	public function render(): void {
		$items = apply_filters( 'woocommerce_product_tabs', array() );
		if ( empty( $items ) || ! is_array( $items ) ) {
			return;
		}

		uasort(
			$items,
			static function ( $a, $b ): int {
				$priority_a = isset( $a['priority'] ) ? (int) $a['priority'] : 10;
				$priority_b = isset( $b['priority'] ) ? (int) $b['priority'] : 10;

				return $priority_a <=> $priority_b;
			}
		);

		get_template_part(
			'template-parts/woocommerce/product-single/accordions',
			null,
			array(
				'items' => $items,
			)
		);
	}
}
