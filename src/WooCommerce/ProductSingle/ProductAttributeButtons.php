<?php
/**
 * Square button UI for non-color variation attributes.
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;
use WC_Product_Variable;

/**
 * Replaces non-color variation dropdowns with square option buttons.
 */
class ProductAttributeButtons extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'tg_enqueue_scripts'                                   => 'register_script',
		'woocommerce_dropdown_variation_attribute_options_html' => array( 'render_buttons', 10 ),
	);

	/**
	 * Adds the attribute buttons script on single products.
	 *
	 * @param array<string, array<string, mixed>> $scripts Script map.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_script( array $scripts ): array {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $scripts;
		}

		$scripts['tg-product-attribute-buttons'] = array(
			'relative_path' => '/assets/js/woocommerce/product-attribute-buttons.js',
			'deps'          => array( 'jquery', 'wc-add-to-cart-variation' ),
			'in_footer'     => true,
		);

		return $scripts;
	}

	/**
	 * Wraps non-color variation selects with square button UI.
	 *
	 * @param string               $html Select HTML.
	 * @param array<string, mixed> $args Dropdown args.
	 * @return string
	 */
	public function render_buttons( string $html, array $args ): string {
		$attribute = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		if ( '' === $attribute || $this->is_color_attribute( $attribute ) ) {
			return $html;
		}

		$product = $args['product'] ?? null;
		if ( ! $product instanceof WC_Product_Variable ) {
			return $html;
		}

		$options = $args['options'] ?? array();
		if ( empty( $options ) || ! is_array( $options ) ) {
			$attributes = $product->get_variation_attributes();
			$options    = $attributes[ $attribute ] ?? array();
		}

		if ( empty( $options ) || ! is_array( $options ) ) {
			return $html;
		}

		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		$items    = $this->build_items( $product, $attribute, $options, $selected );
		if ( empty( $items ) ) {
			return $html;
		}

		$has_selection = false;
		foreach ( $items as $item ) {
			if ( ! empty( $item['selected'] ) ) {
				$has_selection = true;
				break;
			}
		}

		if ( preg_match( '/\bclass="/', $html ) ) {
			$hidden_select = preg_replace( '/\bclass="/', 'class="product-attribute-buttons__select ', $html, 1 );
		} else {
			$hidden_select = preg_replace( '/<select\b/i', '<select class="product-attribute-buttons__select"', $html, 1 );
		}
		if ( ! is_string( $hidden_select ) ) {
			$hidden_select = $html;
		}

		ob_start();
		get_template_part(
			'template-parts/woocommerce/product-single/attribute-buttons',
			null,
			array(
				'attribute'       => $attribute,
				'attribute_label' => wc_attribute_label( $attribute ),
				'has_selection'   => $has_selection,
				'items'           => $items,
				'select_html'     => $hidden_select,
			)
		);

		$buttons = ob_get_clean();

		return is_string( $buttons ) ? $buttons : $html;
	}

	/**
	 * Whether the attribute is color or farve (handled by ProductColorSwatches).
	 *
	 * @param string $attribute Attribute name (e.g. pa_color).
	 */
	private function is_color_attribute( string $attribute ): bool {
		$slug = sanitize_title( $attribute );
		$slug = preg_replace( '/^pa_/', '', $slug );
		$slug = is_string( $slug ) ? $slug : '';

		return in_array( $slug, array( 'color', 'farve' ), true );
	}

	/**
	 * Builds button items for the attribute options.
	 *
	 * @param WC_Product_Variable $product   Variable product.
	 * @param string              $attribute Attribute name.
	 * @param array<int, string>  $options   Option values/slugs.
	 * @param string              $selected  Selected value.
	 * @return array<int, array<string, mixed>>
	 */
	private function build_items( WC_Product_Variable $product, string $attribute, array $options, string $selected ): array {
		$children      = $product->get_children();
		$stock_by_value = array();
		$attr_key       = sanitize_title( $attribute );

		foreach ( $children as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! $variation->exists() ) {
				continue;
			}

			$attrs = $variation->get_attributes();
			$value = '';
			if ( isset( $attrs[ $attr_key ] ) ) {
				$value = (string) $attrs[ $attr_key ];
			} elseif ( isset( $attrs[ $attribute ] ) ) {
				$value = (string) $attrs[ $attribute ];
			}
			if ( '' === $value ) {
				continue;
			}

			if ( ! isset( $stock_by_value[ $value ] ) ) {
				$stock_by_value[ $value ] = false;
			}

			if ( $variation->is_in_stock() && $variation->is_purchasable() ) {
				$stock_by_value[ $value ] = true;
			}
		}

		$items = array();

		if ( taxonomy_exists( $attribute ) ) {
			$terms = wc_get_product_terms(
				$product->get_id(),
				$attribute,
				array(
					'fields' => 'all',
				)
			);

			foreach ( $terms as $term ) {
				if ( ! in_array( $term->slug, $options, true ) ) {
					continue;
				}

				$items[] = array(
					'value'    => $term->slug,
					'label'    => (string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ),
					'selected' => sanitize_title( $selected ) === $term->slug,
					'in_stock' => array_key_exists( $term->slug, $stock_by_value ) ? ! empty( $stock_by_value[ $term->slug ] ) : true,
				);
			}

			return $items;
		}

		foreach ( $options as $option ) {
			$option  = (string) $option;
			$in_meta = array_key_exists( $option, $stock_by_value ) || array_key_exists( sanitize_title( $option ), $stock_by_value );
			$stock   = $stock_by_value[ $option ] ?? $stock_by_value[ sanitize_title( $option ) ] ?? false;
			$is_sel  = sanitize_title( $selected ) === sanitize_title( $option ) || $selected === $option;

			$items[] = array(
				'value'    => $option,
				'label'    => (string) apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ),
				'selected' => $is_sel,
				'in_stock' => $in_meta ? ! empty( $stock ) : true,
			);
		}

		return $items;
	}
}
