<?php
/**
 * Bundle-specific color / farve swatches (collapsed by default).
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type string                           $attribute
 *     @type string                           $selected_label
 *     @type string                           $selected_index
 *     @type array<string, mixed>|null        $selected_image
 *     @type array<int, array<string, mixed>> $items
 *     @type string                           $select_html
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$attribute      = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
$selected_label = isset( $args['selected_label'] ) ? (string) $args['selected_label'] : '';
$selected_index = isset( $args['selected_index'] ) ? (string) $args['selected_index'] : '';
$items          = $args['items'] ?? array();
$select_html    = isset( $args['select_html'] ) ? (string) $args['select_html'] : '';

if ( empty( $items ) || ! is_array( $items ) ) {
	return;
}

$attr_slug = sanitize_title( $attribute );
?>
<div
	class="product-bundle-color-swatches"
	data-attribute="<?php echo esc_attr( $attribute ); ?>"
	data-attribute_name="attribute_<?php echo esc_attr( $attr_slug ); ?>"
>
	<div class="product-bundle-color-swatches__summary">
		<span class="product-bundle-color-swatches__selected">
			<span class="product-bundle-color-swatches__index" data-selected-index><?php echo esc_html( $selected_index ); ?></span>
			<span class="product-bundle-color-swatches__name" data-selected-label><?php echo esc_html( $selected_label ); ?></span>
		</span>
		<button
			type="button"
			class="product-bundle-color-swatches__toggle"
			data-bundle-color-toggle
			aria-expanded="false"
		>
			<?php echo esc_html__( 'Vælg en anden farve', 'tg' ); ?>
		</button>
	</div>

	<ul class="product-bundle-color-swatches__list" role="list" hidden data-bundle-color-grid>
		<?php foreach ( $items as $item ) : ?>
			<?php
			$value    = isset( $item['value'] ) ? (string) $item['value'] : '';
			$label    = isset( $item['label'] ) ? (string) $item['label'] : '';
			$index    = isset( $item['index'] ) ? (string) $item['index'] : '';
			$selected = ! empty( $item['selected'] );
			$in_stock = ! empty( $item['in_stock'] );
			$image    = $item['image'] ?? null;
			$image_url = ( is_array( $image ) && ! empty( $image['url'] ) ) ? (string) $image['url'] : '';
			$classes  = array( 'product-bundle-color-swatches__item' );
			if ( $selected ) {
				$classes[] = 'is-selected';
			}
			if ( ! $in_stock ) {
				$classes[] = 'is-out-of-stock';
			}
			?>
			<li class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
				<button
					type="button"
					class="product-bundle-color-swatches__swatch"
					data-value="<?php echo esc_attr( $value ); ?>"
					data-label="<?php echo esc_attr( $label ); ?>"
					data-index="<?php echo esc_attr( $index ); ?>"
					data-image="<?php echo esc_url( $image_url ); ?>"
					aria-label="<?php echo esc_attr( $label ); ?>"
					aria-pressed="<?php echo $selected ? 'true' : 'false'; ?>"
					<?php disabled( ! $in_stock ); ?>
				>
					<?php if ( is_array( $image ) && ! empty( $image['id'] ) ) : ?>
						<?php
						echo wp_get_attachment_image(
							(int) $image['id'],
							'thumbnail',
							false,
							array(
								'class'    => 'product-bundle-color-swatches__image',
								'alt'      => $image['alt'] ?? $label,
								'loading'  => 'lazy',
								'decoding' => 'async',
							)
						);
						?>
					<?php else : ?>
						<span class="product-bundle-color-swatches__fallback" aria-hidden="true"></span>
					<?php endif; ?>
				</button>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WC select HTML, class injected for hiding.
	echo $select_html;
	?>
</div>
