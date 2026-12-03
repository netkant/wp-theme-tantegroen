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

		$is_format = $this->is_format_attribute( $attribute );
		// Print-only products only expose "print" in variation attrs — still show Digital disabled.
		if ( $is_format ) {
			$options = $this->with_format_options( $product, $attribute, $options );
		}

		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		$items    = $this->build_items( $product, $attribute, $options, $selected, $is_format );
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

		if ( $is_format ) {
			$hidden_select = $this->ensure_format_select_options( $hidden_select, $items );
		}

		$attribute_label = $is_format
			? __( 'OPSKRIFT', 'tg' )
			: ( $this->is_language_attribute( $attribute ) ? __( 'SPROG', 'tg' ) : wc_attribute_label( $attribute ) );

		ob_start();
		get_template_part(
			'template-parts/woocommerce/product-single/attribute-buttons',
			null,
			array(
				'attribute'       => $attribute,
				'attribute_label' => $attribute_label,
				'has_selection'   => $has_selection,
				'items'           => $items,
				'select_html'     => $hidden_select,
				'is_format'       => $is_format,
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
		return in_array( $this->attribute_slug( $attribute ), array( 'color', 'farve' ), true );
	}

	/**
	 * Whether the attribute is Digital/Print format.
	 *
	 * @param string $attribute Attribute name.
	 */
	private function is_format_attribute( string $attribute ): bool {
		return in_array( $this->attribute_slug( $attribute ), array( 'opskrift', 'format' ), true );
	}

	/**
	 * Ensures Digital/Print terms assigned to the product appear as options.
	 *
	 * @param WC_Product_Variable $product   Variable product.
	 * @param string              $attribute Attribute name.
	 * @param array<int, string>  $options   Current options.
	 * @return array<int, string>
	 */
	private function with_format_options( WC_Product_Variable $product, string $attribute, array $options ): array {
		$options = array_values( array_map( 'strval', $options ) );

		if ( ! taxonomy_exists( $attribute ) ) {
			return $options;
		}

		$terms = wc_get_product_terms(
			$product->get_id(),
			$attribute,
			array(
				'fields' => 'slugs',
			)
		);

		if ( empty( $terms ) || ! is_array( $terms ) ) {
			foreach ( array( 'digital', 'print' ) as $slug ) {
				if ( ! in_array( $slug, $options, true ) ) {
					$options[] = $slug;
				}
			}

			return $options;
		}

		foreach ( $terms as $slug ) {
			$slug = (string) $slug;
			if ( '' !== $slug && ! in_array( $slug, $options, true ) ) {
				$options[] = $slug;
			}
		}

		return $options;
	}

	/**
	 * Whether the attribute is language / sprog.
	 *
	 * @param string $attribute Attribute name.
	 */
	private function is_language_attribute( string $attribute ): bool {
		return in_array( $this->attribute_slug( $attribute ), array( 'sprog', 'language' ), true );
	}

	/**
	 * Strips pa_ prefix from an attribute name.
	 *
	 * @param string $attribute Attribute name.
	 */
	private function attribute_slug( string $attribute ): string {
		$slug = sanitize_title( $attribute );
		$slug = preg_replace( '/^pa_/', '', is_string( $slug ) ? $slug : '' );

		return is_string( $slug ) ? $slug : '';
	}

	/**
	 * Builds button items for the attribute options.
	 *
	 * @param WC_Product_Variable $product   Variable product.
	 * @param string              $attribute Attribute name.
	 * @param array<int, string>  $options   Option values/slugs.
	 * @param string              $selected  Selected value.
	 * @param bool                $is_format Whether this is the format attribute.
	 * @return array<int, array<string, mixed>>
	 */
	private function build_items( WC_Product_Variable $product, string $attribute, array $options, string $selected, bool $is_format = false ): array {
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

				$in_stock = array_key_exists( $term->slug, $stock_by_value ) && ! empty( $stock_by_value[ $term->slug ] );
				$items[]  = $this->format_item(
					$term->slug,
					(string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ),
					sanitize_title( $selected ) === $term->slug,
					$in_stock,
					$is_format
				);
			}

			return $items;
		}

		foreach ( $options as $option ) {
			$option  = (string) $option;
			$slug    = sanitize_title( $option );
			$in_meta = array_key_exists( $option, $stock_by_value ) || array_key_exists( $slug, $stock_by_value );
			$stock   = $stock_by_value[ $option ] ?? $stock_by_value[ $slug ] ?? false;
			$is_sel  = $slug === sanitize_title( $selected ) || $selected === $option;

			$items[] = $this->format_item(
				$option,
				(string) apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ),
				$is_sel,
				$in_meta && ! empty( $stock ),
				$is_format
			);
		}

		return $items;
	}

	/**
	 * Builds one button item, with format hint when needed.
	 *
	 * @param string $value    Option value.
	 * @param string $label    Display label.
	 * @param bool   $selected Whether selected.
	 * @param bool   $in_stock Whether purchasable variations exist.
	 * @param bool   $is_format Whether format attribute.
	 * @return array<string, mixed>
	 */
	private function format_item( string $value, string $label, bool $selected, bool $in_stock, bool $is_format ): array {
		$item = array(
			'value'    => $value,
			'label'    => $label,
			'selected' => $selected,
			'in_stock' => $in_stock,
			'hint'     => '',
		);

		if ( ! $is_format ) {
			return $item;
		}

		$slug = sanitize_title( $value );
		if ( 'digital' === $slug ) {
			$item['hint'] = __( 'Inkluderet', 'tg' );
		} elseif ( 'print' === $slug ) {
			$item['hint'] = '+10,00 DKK';
		}

		return $item;
	}

	/**
	 * Ensures disabled format options exist in the hidden select for JS sync.
	 *
	 * @param string                         $select_html Select HTML.
	 * @param array<int, array<string,mixed>> $items      Button items.
	 */
	private function ensure_format_select_options( string $select_html, array $items ): string {
		foreach ( $items as $item ) {
			$value = isset( $item['value'] ) ? (string) $item['value'] : '';
			if ( '' === $value ) {
				continue;
			}

			if ( preg_match( '/<option[^>]*\svalue=["\']' . preg_quote( $value, '/' ) . '["\']/', $select_html ) ) {
				continue;
			}

			$label = isset( $item['label'] ) ? (string) $item['label'] : $value;
			$option = sprintf(
				'<option value="%s" disabled="disabled">%s</option>',
				esc_attr( $value ),
				esc_html( $label )
			);

			$updated = preg_replace( '/<\/select>/i', $option . '</select>', $select_html, 1 );
			if ( is_string( $updated ) ) {
				$select_html = $updated;
			}
		}

		return $select_html;
	}
}
