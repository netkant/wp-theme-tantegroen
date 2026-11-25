<?php
/**
 * Color / farve variation swatches.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type string                             $attribute
 *     @type string                             $attribute_label
 *     @type string                             $selected_label
 *     @type array<int, array<string, mixed>>   $items
 *     @type int                                $visible_limit
 *     @type string                             $select_html
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$attribute       = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
$attribute_label = isset( $args['attribute_label'] ) ? (string) $args['attribute_label'] : '';
$selected_label  = isset( $args['selected_label'] ) ? (string) $args['selected_label'] : '';
$items           = $args['items'] ?? array();
$visible_limit   = isset( $args['visible_limit'] ) ? (int) $args['visible_limit'] : 14;
$select_html     = isset( $args['select_html'] ) ? (string) $args['select_html'] : '';

if ( empty( $items ) || ! is_array( $items ) ) {
	return;
}

$total     = count( $items );
$remaining = max( 0, $total - $visible_limit );
$attr_slug = sanitize_title( $attribute );
?>
<div
	class="product-color-swatches"
	data-attribute="<?php echo esc_attr( $attribute ); ?>"
	data-attribute_name="attribute_<?php echo esc_attr( $attr_slug ); ?>"
>
	<div class="product-color-swatches__header">
		<span class="product-color-swatches__name"><?php echo esc_html( $attribute_label ); ?></span>
		<span class="product-color-swatches__selected" data-selected-label><?php echo esc_html( $selected_label ); ?></span>
	</div>

	<ul class="product-color-swatches__list" role="list">
		<?php foreach ( $items as $index => $item ) : ?>
			<?php
			$value    = isset( $item['value'] ) ? (string) $item['value'] : '';
			$label    = isset( $item['label'] ) ? (string) $item['label'] : '';
			$selected = ! empty( $item['selected'] );
			$in_stock = ! empty( $item['in_stock'] );
			$image    = $item['image'] ?? null;
			$hidden   = $index >= $visible_limit;
			$classes  = array( 'product-color-swatches__item' );
			if ( $hidden ) {
				$classes[] = 'is-overflow';
				$classes[] = 'is-hidden';
			}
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
					class="product-color-swatches__swatch"
					data-value="<?php echo esc_attr( $value ); ?>"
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
								'class'    => 'product-color-swatches__image',
								'alt'      => $image['alt'] ?? $label,
								'loading'  => 'lazy',
								'decoding' => 'async',
							)
						);
						?>
					<?php else : ?>
						<span class="product-color-swatches__fallback" aria-hidden="true"></span>
					<?php endif; ?>
				</button>
			</li>
		<?php endforeach; ?>

		<?php if ( $remaining > 0 ) : ?>
			<li class="product-color-swatches__item product-color-swatches__item--more">
				<button
					type="button"
					class="product-color-swatches__more"
					data-more
					aria-expanded="false"
					aria-label="<?php echo esc_attr( sprintf( __( 'Vis %d flere farver', 'tg' ), $remaining ) ); ?>"
				>
					<span class="product-color-swatches__more-count"><?php echo esc_html( (string) $remaining ); ?>+</span>
				</button>
			</li>
		<?php endif; ?>
	</ul>

	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WC select HTML, class injected for hiding.
	echo $select_html;
	?>
</div>
