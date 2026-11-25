<?php
/**
 * Color / farve variation swatches.
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;
use WC_Product_Variable;

/**
 * Replaces color/farve variation dropdowns with image swatches.
 *
 * ACF location `product_variation` alone does not appear in WooCommerce's
 * variation accordion (AJAX), so admin fields are hooked in manually.
 */
class ProductColorSwatches extends Feature {

	/**
	 * Max visible swatches before the N+ control.
	 */
	const VISIBLE_LIMIT = 14;

	/**
	 * ACF field group key for variation swatch fields.
	 */
	const FIELD_GROUP = 'group_tg_variation_swatch';

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'woocommerce_product_after_variable_attributes' => array( 'render_admin_fields', 10 ),
		'woocommerce_save_product_variation'            => array( 'save_admin_fields', 10 ),
		'admin_enqueue_scripts'                         => 'enqueue_admin_assets',
		'admin_footer'                                  => 'print_admin_acf_boot_script',
	);

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'tg_enqueue_scripts'                                  => 'register_script',
		'woocommerce_dropdown_variation_attribute_options_html' => array( 'render_swatches', 10 ),
		'woocommerce_available_variation'                     => 'enrich_variation',
	);

	/**
	 * Loads ACF assets on the classic product editor.
	 */
	public function enqueue_admin_assets(): void {
		if ( ! $this->is_product_edit_screen() || ! function_exists( 'acf_enqueue_scripts' ) ) {
			return;
		}

		acf_enqueue_scripts();
	}

	/**
	 * Renders ACF swatch fields inside each variation panel.
	 *
	 * @param int      $loop           Variation index.
	 * @param array    $variation_data Variation meta (unused).
	 * @param \WP_Post $variation      Variation post.
	 */
	public function render_admin_fields( $loop, $variation_data, $variation ): void {
		unset( $variation_data );

		if ( ! function_exists( 'acf_get_fields' ) || ! function_exists( 'acf_render_field_wrap' ) ) {
			return;
		}

		$variation_id = isset( $variation->ID ) ? (int) $variation->ID : 0;
		if ( $variation_id <= 0 ) {
			return;
		}

		$fields = acf_get_fields( self::FIELD_GROUP );
		if ( empty( $fields ) || ! is_array( $fields ) ) {
			return;
		}

		$prefix = 'acf_variation[' . (int) $loop . ']';

		echo '<div class="form-row form-row-full tg-variation-swatch-fields">';
		echo '<p><strong>' . esc_html__( 'Farveprøve', 'tg' ) . '</strong></p>';

		foreach ( $fields as $field ) {
			if ( empty( $field['key'] ) ) {
				continue;
			}

			// Load value while field name is still the meta key (e.g. swatch_image).
			$field['value']  = acf_get_value( $variation_id, $field );
			$field['prefix'] = $prefix;
			$field           = acf_prepare_field( $field );

			if ( ! $field ) {
				continue;
			}

			acf_render_field_wrap( $field );
		}

		echo '</div>';
	}

	/**
	 * Saves ACF swatch fields for a variation.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Variation index.
	 */
	public function save_admin_fields( $variation_id, $loop ): void {
		$variation_id = (int) $variation_id;
		$loop         = (int) $loop;

		if ( $variation_id <= 0 || ! function_exists( 'acf_update_values' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC product save already verified.
		if ( empty( $_POST['acf_variation'][ $loop ] ) || ! is_array( $_POST['acf_variation'][ $loop ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$values = wp_unslash( $_POST['acf_variation'][ $loop ] );
		if ( ! is_array( $values ) ) {
			return;
		}

		acf_update_values( $values, $variation_id );
	}

	/**
	 * Re-initializes ACF fields after variations are loaded/added via AJAX.
	 */
	public function print_admin_acf_boot_script(): void {
		if ( ! $this->is_product_edit_screen() ) {
			return;
		}
		?>
		<script>
		(function ($) {
			function bootAcf($context) {
				if (typeof acf === 'undefined') {
					return;
				}
				acf.doAction('append', $context && $context.length ? $context : $('#variable_product_options'));
			}

			$(document.body).on('woocommerce_variations_loaded woocommerce_variations_added', function () {
				bootAcf($('#variable_product_options'));
			});
		})(jQuery);
		</script>
		<?php
	}

	/**
	 * Whether the current admin screen is a product editor.
	 */
	private function is_product_edit_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && 'product' === $screen->id;
	}

	/**
	 * Adds the swatches script on single products.
	 *
	 * @param array<string, array<string, mixed>> $scripts Script map.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_script( array $scripts ): array {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $scripts;
		}

		$scripts['tg-product-color-swatches'] = array(
			'relative_path' => '/assets/js/woocommerce/product-color-swatches.js',
			'deps'          => array( 'jquery', 'wc-add-to-cart-variation' ),
			'in_footer'     => true,
		);

		return $scripts;
	}

	/**
	 * Appends swatch image data to variation JSON.
	 *
	 * @param array<string, mixed> $data Variation data.
	 * @return array<string, mixed>
	 */
	public function enrich_variation( array $data ): array {
		$variation_id = isset( $data['variation_id'] ) ? (int) $data['variation_id'] : 0;
		if ( $variation_id <= 0 ) {
			return $data;
		}

		$image = $this->get_swatch_image( $variation_id );
		if ( empty( $image ) ) {
			return $data;
		}

		$data['swatch_image'] = $image;

		return $data;
	}

	/**
	 * Wraps the color/farve select with swatch UI.
	 *
	 * @param string               $html Select HTML.
	 * @param array<string, mixed> $args Dropdown args.
	 * @return string
	 */
	public function render_swatches( string $html, array $args ): string {
		$attribute = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		if ( ! $this->is_color_attribute( $attribute ) ) {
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

		$selected_label = '';
		$selected_index = '';
		$selected_image = null;
		foreach ( $items as $item ) {
			if ( ! empty( $item['selected'] ) ) {
				$selected_label = (string) $item['label'];
				$selected_index = isset( $item['index'] ) ? (string) $item['index'] : '';
				$selected_image = $item['image'] ?? null;
				break;
			}
		}

		if ( preg_match( '/\bclass="/', $html ) ) {
			$hidden_select = preg_replace( '/\bclass="/', 'class="product-color-swatches__select ', $html, 1 );
		} else {
			$hidden_select = preg_replace( '/<select\b/i', '<select class="product-color-swatches__select"', $html, 1 );
		}
		if ( ! is_string( $hidden_select ) ) {
			$hidden_select = $html;
		}

		$is_bundle = $this->is_bundle_attribute_args( $args );
		$template  = $is_bundle
			? 'template-parts/woocommerce/product-single/bundle-color-swatches'
			: 'template-parts/woocommerce/product-single/color-swatches';

		ob_start();
		get_template_part(
			$template,
			null,
			array(
				'attribute'       => $attribute,
				'attribute_label' => wc_attribute_label( $attribute ),
				'selected_label'  => $selected_label,
				'selected_index'  => $selected_index,
				'selected_image'  => $selected_image,
				'items'           => $items,
				'visible_limit'   => self::VISIBLE_LIMIT,
				'select_html'     => $hidden_select,
			)
		);

		$swatches = ob_get_clean();

		return is_string( $swatches ) ? $swatches : $html;
	}

	/**
	 * Whether dropdown args come from a Product Bundles nested attribute field.
	 *
	 * @param array<string, mixed> $args Dropdown args.
	 */
	private function is_bundle_attribute_args( array $args ): bool {
		$name = isset( $args['name'] ) ? (string) $args['name'] : '';

		return str_starts_with( $name, 'bundle_attribute_' );
	}

	/**
	 * Whether the attribute is color or farve.
	 *
	 * @param string $attribute Attribute name (e.g. pa_color).
	 */
	public function is_color_attribute( string $attribute ): bool {
		$slug = sanitize_title( $attribute );
		$slug = preg_replace( '/^pa_/', '', $slug );
		$slug = is_string( $slug ) ? $slug : '';

		return in_array( $slug, array( 'color', 'farve' ), true );
	}

	/**
	 * Builds swatch items for the attribute options.
	 *
	 * @param WC_Product_Variable  $product   Variable product.
	 * @param string               $attribute Attribute name.
	 * @param array<int, string>   $options   Option values/slugs.
	 * @param string               $selected  Selected value.
	 * @return array<int, array<string, mixed>>
	 */
	private function build_items( WC_Product_Variable $product, string $attribute, array $options, string $selected ): array {
		$children      = $product->get_children();
		$meta_by_value = array();
		$attr_key      = sanitize_title( $attribute );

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

			if ( ! isset( $meta_by_value[ $value ] ) ) {
				$meta_by_value[ $value ] = array(
					'image'    => $this->get_swatch_image( (int) $variation_id ),
					'in_stock' => false,
				);
			}

			if ( $variation->is_in_stock() && $variation->is_purchasable() ) {
				$meta_by_value[ $value ]['in_stock'] = true;
			}

			if ( empty( $meta_by_value[ $value ]['image'] ) ) {
				$meta_by_value[ $value ]['image'] = $this->get_swatch_image( (int) $variation_id );
			}
		}

		$items = array();
		$index = 0;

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

				++$index;
				$meta    = $meta_by_value[ $term->slug ] ?? array();
				$items[] = array(
					'value'    => $term->slug,
					'label'    => (string) apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ),
					'index'    => sprintf( '%02d', $index ),
					'selected' => sanitize_title( $selected ) === $term->slug,
					'in_stock' => array_key_exists( $term->slug, $meta_by_value ) ? ! empty( $meta['in_stock'] ) : true,
					'image'    => $meta['image'] ?? null,
				);
			}

			return $items;
		}

		foreach ( $options as $option ) {
			++$index;
			$option = (string) $option;
			$meta   = $meta_by_value[ $option ] ?? $meta_by_value[ sanitize_title( $option ) ] ?? array();
			$is_sel = sanitize_title( $selected ) === sanitize_title( $option ) || $selected === $option;
			$items[] = array(
				'value'    => $option,
				'label'    => (string) apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ),
				'index'    => sprintf( '%02d', $index ),
				'selected' => $is_sel,
				'in_stock' => array_key_exists( $option, $meta_by_value ) || array_key_exists( sanitize_title( $option ), $meta_by_value )
					? ! empty( $meta['in_stock'] )
					: true,
				'image'    => $meta['image'] ?? null,
			);
		}

		return $items;
	}

	/**
	 * Resolves ACF swatch image data for a variation.
	 *
	 * @param int $variation_id Variation ID.
	 * @return array<string, mixed>|null
	 */
	private function get_swatch_image( int $variation_id ): ?array {
		if ( ! function_exists( 'get_field' ) || $variation_id <= 0 ) {
			return null;
		}

		$image = get_field( 'swatch_image', $variation_id );
		if ( empty( $image ) || ! is_array( $image ) || empty( $image['ID'] ) ) {
			return null;
		}

		$src = wp_get_attachment_image_src( (int) $image['ID'], 'thumbnail' );
		if ( empty( $src[0] ) ) {
			return null;
		}

		return array(
			'id'  => (int) $image['ID'],
			'url' => (string) $src[0],
			'alt' => isset( $image['alt'] ) ? (string) $image['alt'] : '',
		);
	}
}
