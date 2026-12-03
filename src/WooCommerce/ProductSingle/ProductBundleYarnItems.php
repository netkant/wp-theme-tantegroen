<?php
/**
 * Bundle product yarn-item layout (sections, qty steppers, price unit, swatch image).
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;
use WC_Bundled_Item;
use WC_Product;
use WC_Product_Variable;

/**
 * Native-hook customizations for Product Bundles yarn rows.
 */
class ProductBundleYarnItems extends Feature {

	/**
	 * @var string|null
	 */
	private $last_section = null;

	/**
	 * @var bool
	 */
	private $rendering_bundled_qty = false;

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'woocommerce_before_bundled_items'            => 'reset_section',
		'woocommerce_bundled_item_details'            => array(
			array( 'maybe_render_section', -10 ),
			array( 'mark_bundled_qty_start', 34 ),
			array( 'mark_bundled_qty_end', 36 ),
		),
		'woocommerce_after_bundled_item_cart_details' => array(
			array( 'mark_bundled_qty_start', 9 ),
			array( 'mark_bundled_qty_end', 11 ),
		),
		'woocommerce_before_quantity_input_field'     => 'render_qty_minus',
		'woocommerce_after_quantity_input_field'      => 'render_qty_plus',
	);

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'tg_enqueue_scripts'                     => 'register_script',
		'woocommerce_bundled_items'              => array( 'sort_bundled_items', 10 ),
		'woocommerce_bundled_item_title'         => array( 'filter_item_title', 10 ),
		'woocommerce_bundled_item_price_html'    => array( 'append_yarn_unit', 10 ),
		'woocommerce_bundled_product_image_html' => array( 'filter_image_html', 10 ),
		'woocommerce_bundled_item_classes'       => array( 'add_item_classes', 10 ),
	);

	/**
	 * Resets section tracking at the start of the bundled items list.
	 */
	public function reset_section(): void {
		$this->last_section = null;
	}

	/**
	 * Prints a category section title when the group changes.
	 *
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 */
	public function maybe_render_section( $bundled_item ): void {
		if ( ! $bundled_item instanceof WC_Bundled_Item ) {
			return;
		}

		$section = $this->get_section_for_item( $bundled_item );
		if ( null === $section || $section === $this->last_section ) {
			return;
		}

		$this->last_section = $section;

		get_template_part(
			'template-parts/woocommerce/product-single/bundle-section-title',
			null,
			array(
				'title' => $section,
			)
		);
	}

	/**
	 * Marks the next quantity input as a bundled-item qty.
	 */
	public function mark_bundled_qty_start(): void {
		$this->rendering_bundled_qty = true;
	}

	/**
	 * Clears the bundled-item qty flag.
	 */
	public function mark_bundled_qty_end(): void {
		$this->rendering_bundled_qty = false;
	}

	/**
	 * Minus button before bundled qty inputs.
	 */
	public function render_qty_minus(): void {
		if ( ! $this->rendering_bundled_qty ) {
			return;
		}
		?>
		<button type="button" class="product-bundle-qty__btn product-bundle-qty__btn--minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'tg' ); ?>">−</button>
		<?php
	}

	/**
	 * Plus button after bundled qty inputs.
	 */
	public function render_qty_plus(): void {
		if ( ! $this->rendering_bundled_qty ) {
			return;
		}
		?>
		<button type="button" class="product-bundle-qty__btn product-bundle-qty__btn--plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'tg' ); ?>">+</button>
		<?php
	}

	/**
	 * Sorts bundled items: yarn first, then accessories, then pattern/language last.
	 *
	 * @param array<int, WC_Bundled_Item> $bundled_items Bundled items keyed by item ID.
	 * @param mixed                       $bundle        Bundle product (unused).
	 * @return array<int, WC_Bundled_Item>
	 */
	public function sort_bundled_items( array $bundled_items, $bundle ): array {
		unset( $bundle );

		if ( count( $bundled_items ) < 2 ) {
			return $bundled_items;
		}

		$indexed = array();
		$order   = 0;
		foreach ( $bundled_items as $id => $item ) {
			$indexed[] = array(
				'id'    => $id,
				'item'  => $item,
				'order' => $order,
			);
			++$order;
		}

		uasort(
			$indexed,
			function ( array $a, array $b ): int {
				$group_a = $this->get_sort_group( $a['item'] );
				$group_b = $this->get_sort_group( $b['item'] );

				if ( $group_a !== $group_b ) {
					return $group_a <=> $group_b;
				}

				return $a['order'] <=> $b['order'];
			}
		);

		$sorted = array();
		foreach ( $indexed as $entry ) {
			$sorted[ $entry['id'] ] = $entry['item'];
		}

		return $sorted;
	}

	/**
	 * Hides the product title for pattern/language bundled items.
	 *
	 * @param string          $title        Bundled item title.
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 * @return string
	 */
	public function filter_item_title( string $title, $bundled_item ): string {
		if ( ! $bundled_item instanceof WC_Bundled_Item ) {
			return $title;
		}

		if ( $this->is_pattern_item( $bundled_item ) ) {
			return '';
		}

		return $title;
	}

	/**
	 * Appends " / nøgle" to yarn bundled item prices.
	 *
	 * @param string          $price_html   Filtered price HTML.
	 * @param string          $original     Original price HTML.
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 * @return string
	 */
	public function append_yarn_unit( string $price_html, string $original, $bundled_item ): string {
		unset( $original );

		if ( ! $bundled_item instanceof WC_Bundled_Item || '' === $price_html ) {
			return $price_html;
		}

		if ( ! $this->is_yarn_item( $bundled_item ) ) {
			return $price_html;
		}

		if ( false !== strpos( $price_html, 'bundled-item-unit' ) ) {
			return $price_html;
		}

		return $price_html . ' <span class="bundled-item-unit">' . esc_html__( '/ nøgle', 'tg' ) . '</span>';
	}

	/**
	 * Prefers the selected color swatch as the circular thumbnail.
	 *
	 * @param string          $html         Image HTML.
	 * @param int             $product_id   Bundled product ID.
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 * @return string
	 */
	public function filter_image_html( string $html, int $product_id, $bundled_item ): string {
		unset( $product_id );

		if ( ! $bundled_item instanceof WC_Bundled_Item ) {
			return $html;
		}

		if ( $this->is_pattern_item( $bundled_item ) ) {
			return '';
		}

		$swatch = $this->get_selected_swatch_image( $bundled_item );
		if ( empty( $swatch['id'] ) ) {
			if ( preg_match( '/\bclass="/', $html ) ) {
				$updated = preg_replace( '/\bclass="/', 'class="product-bundle-yarn-thumb ', $html, 1 );
			} else {
				$updated = preg_replace( '/<figure\b/i', '<figure class="product-bundle-yarn-thumb"', $html, 1 );
			}

			if ( ! is_string( $updated ) ) {
				return $html;
			}

			if ( ! str_contains( $updated, 'data-bundle-swatch-thumb' ) ) {
				$updated = preg_replace( '/<figure\b/i', '<figure data-bundle-swatch-thumb', $updated, 1 ) ?: $updated;
			}

			return $updated;
		}

		$image = wp_get_attachment_image(
			(int) $swatch['id'],
			'thumbnail',
			false,
			array(
				'class'    => 'product-bundle-yarn-thumb__image wp-post-image',
				'alt'      => $swatch['alt'] ?? '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);

		return sprintf(
			'<figure class="bundled_product_image woocommerce-product-gallery__image product-bundle-yarn-thumb" data-bundle-swatch-thumb>%s</figure>',
			$image
		);
	}

	/**
	 * Adds layout helper classes on bundled item wrappers.
	 *
	 * @param array<int, string> $classes      Class list.
	 * @param WC_Bundled_Item    $bundled_item Bundled item.
	 * @return array<int, string>
	 */
	public function add_item_classes( array $classes, $bundled_item ): array {
		if ( ! $bundled_item instanceof WC_Bundled_Item ) {
			return $classes;
		}

		if ( $this->is_yarn_item( $bundled_item ) ) {
			$classes[] = 'bundled_product--yarn';
		}

		if ( $this->is_pattern_item( $bundled_item ) ) {
			$classes[] = 'bundled_product--pattern';
		}

		return $classes;
	}

	/**
	 * Registers bundle yarn UI script on product pages.
	 *
	 * @param array<string, array<string, mixed>> $scripts Script map.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_script( array $scripts ): array {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $scripts;
		}

		$scripts['tg-product-bundle-yarn-items'] = array(
			'relative_path' => '/assets/js/woocommerce/product-bundle-yarn-items.js',
			'deps'          => array( 'jquery', 'wc-add-to-cart-variation' ),
			'in_footer'     => true,
		);

		return $scripts;
	}

	/**
	 * Section title for a bundled item, if any.
	 *
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 */
	private function get_section_for_item( WC_Bundled_Item $bundled_item ): ?string {
		if ( $this->is_yarn_item( $bundled_item ) ) {
			return __( 'GARN', 'tg' );
		}

		// Pattern items use per-attribute headers (OPSKRIFT / SPROG) from ProductAttributeButtons.
		return null;
	}

	/**
	 * Sort group for a bundled item (lower = earlier).
	 *
	 * @param mixed $bundled_item Bundled item.
	 */
	private function get_sort_group( $bundled_item ): int {
		if ( ! $bundled_item instanceof WC_Bundled_Item ) {
			return 1;
		}

		if ( $this->is_yarn_item( $bundled_item ) ) {
			return 0;
		}

		if ( $this->is_pattern_item( $bundled_item ) ) {
			return 2;
		}

		return 1;
	}

	/**
	 * Whether the bundled product is a yarn.
	 *
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 */
	private function is_yarn_item( WC_Bundled_Item $bundled_item ): bool {
		return has_term( array( 'garn', 'yarn' ), 'product_cat', $bundled_item->get_product_id() );
	}

	/**
	 * Whether the bundled product is a knitting pattern / language item.
	 *
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 */
	private function is_pattern_item( WC_Bundled_Item $bundled_item ): bool {
		return has_term(
			array( 'strikkeopskrifter', 'digitale-opskrifter', 'opskrifter' ),
			'product_cat',
			$bundled_item->get_product_id()
		);
	}

	/**
	 * Resolves the ACF swatch image for the currently selected color variation.
	 *
	 * @param WC_Bundled_Item $bundled_item Bundled item.
	 * @return array{id?: int, url?: string, alt?: string}|null
	 */
	private function get_selected_swatch_image( WC_Bundled_Item $bundled_item ): ?array {
		$product = $bundled_item->get_product();
		if ( ! $product instanceof WC_Product_Variable ) {
			return null;
		}

		$color_attribute = $this->get_color_attribute( $product );
		if ( null === $color_attribute ) {
			return null;
		}

		$selected = (string) $bundled_item->get_selected_product_variation_attribute( $color_attribute );
		if ( '' === $selected ) {
			return null;
		}

		$attr_key  = sanitize_title( $color_attribute );
		$children  = $product->get_children();

		foreach ( $children as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation instanceof WC_Product ) {
				continue;
			}

			$attrs = $variation->get_attributes();
			$value = '';
			if ( isset( $attrs[ $attr_key ] ) ) {
				$value = (string) $attrs[ $attr_key ];
			} elseif ( isset( $attrs[ $color_attribute ] ) ) {
				$value = (string) $attrs[ $color_attribute ];
			}

			if ( '' === $value ) {
				continue;
			}

			if ( sanitize_title( $selected ) !== sanitize_title( $value ) && $selected !== $value ) {
				continue;
			}

			$image = $this->get_swatch_image( (int) $variation_id );
			if ( ! empty( $image ) ) {
				return $image;
			}
		}

		return null;
	}

	/**
	 * Finds the color/farve variation attribute on a product.
	 *
	 * @param WC_Product_Variable $product Variable product.
	 */
	private function get_color_attribute( WC_Product_Variable $product ): ?string {
		foreach ( array_keys( $product->get_variation_attributes() ) as $attribute ) {
			$slug = sanitize_title( (string) $attribute );
			$slug = preg_replace( '/^pa_/', '', is_string( $slug ) ? $slug : '' );
			if ( in_array( $slug, array( 'color', 'farve' ), true ) ) {
				return (string) $attribute;
			}
		}

		return null;
	}

	/**
	 * Loads ACF swatch image data for a variation.
	 *
	 * @param int $variation_id Variation ID.
	 * @return array{id: int, url: string, alt: string}|null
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
