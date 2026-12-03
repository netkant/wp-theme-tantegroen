<?php
/**
 * WooCommerce main content wrappers.
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce;

use Urlund\WordPress\Feature;

/**
 * Replaces default WooCommerce wrappers with theme container markup.
 */
class ContentWrapper extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'wp' => 'replace_wrappers',
	);

	/**
	 * Swaps WC content wrappers for container / container__inner.
	 */
	public function replace_wrappers(): void {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

		add_action( 'woocommerce_before_main_content', array( $this, 'open' ), 10 );
		add_action( 'woocommerce_after_main_content', array( $this, 'close' ), 10 );
	}

	/**
	 * Opens the theme content wrapper.
	 *
	 * Single products use per-section containers (like header/footer).
	 * Other WooCommerce views keep the shared container shell.
	 */
	public function open(): void {
		if ( function_exists( 'is_product' ) && is_product() ) {
			echo '<main id="main" class="site-main" role="main">';
			return;
		}

		echo '<div class="container"><div class="container__inner"><main id="main" class="site-main" role="main">';
	}

	/**
	 * Closes the theme content wrapper.
	 */
	public function close(): void {
		if ( function_exists( 'is_product' ) && is_product() ) {
			echo '</main>';
			return;
		}

		echo '</main></div></div>';
	}
}
