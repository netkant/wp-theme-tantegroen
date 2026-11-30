<?php
/**
 * Footer ACF options subpage.
 *
 * @package TanteGroen
 */

namespace TanteGroen;

use Urlund\WordPress\Feature;

/**
 * Registers the Footerindstillinger options page under Shopindstillinger.
 */
class FooterSettings extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'acf/init' => 'register_options_page',
	);

	/**
	 * Registers the ACF options subpage.
	 */
	public function register_options_page(): void {
		if ( ! function_exists( 'acf_add_options_sub_page' ) ) {
			return;
		}

		acf_add_options_sub_page(
			array(
				'page_title'  => __( 'Footerindstillinger', 'tg' ),
				'menu_title'  => __( 'Footerindstillinger', 'tg' ),
				'menu_slug'   => 'footer-settings',
				'parent_slug' => 'shop-settings',
				'capability'  => 'edit_posts',
				'post_id'     => 'options',
			)
		);
	}
}
