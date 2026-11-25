<?php
/**
 * Single product gallery enhancements.
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;

/**
 * Enqueues the thumbnail-limit script on single product pages.
 */
class ProductGallery extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'tg_enqueue_scripts' => 'register_script',
	);

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'wp_enqueue_scripts' => array( 'localize_script', 20 ),
	);

	/**
	 * Adds the gallery script on single products.
	 *
	 * @param array<string, array<string, mixed>> $scripts Script map.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_script( array $scripts ): array {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $scripts;
		}

		$scripts['tg-product-gallery'] = array(
			'relative_path' => '/assets/js/woocommerce/product-gallery.js',
			'deps'          => array( 'wc-single-product' ),
			'in_footer'     => true,
		);

		return $scripts;
	}

	/**
	 * Localizes gallery script strings and config.
	 */
	public function localize_script(): void {
		if ( ! wp_script_is( 'tg-product-gallery', 'enqueued' ) ) {
			return;
		}

		wp_localize_script(
			'tg-product-gallery',
			'tgProductGallery',
			array(
				'maxVisible'   => 4,
				'i18nMoreAria' => __( 'View %d more images', 'tg' ),
			)
		);
	}
}
