<?php
/**
 * Square button UI for non-color variation attributes.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type string                           $attribute
 *     @type string                           $attribute_label
 *     @type bool                             $has_selection
 *     @type array<int, array<string, mixed>> $items
 *     @type string                           $select_html
 * }
 */

use TanteGroen\Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$attribute       = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
$attribute_label = isset( $args['attribute_label'] ) ? (string) $args['attribute_label'] : '';
$has_selection   = ! empty( $args['has_selection'] );
$items           = $args['items'] ?? array();
$select_html     = isset( $args['select_html'] ) ? (string) $args['select_html'] : '';

if ( empty( $items ) || ! is_array( $items ) ) {
	return;
}

$attr_slug = sanitize_title( $attribute );
?>
<div
	class="product-attribute-buttons"
	data-attribute="<?php echo esc_attr( $attribute ); ?>"
	data-attribute_name="attribute_<?php echo esc_attr( $attr_slug ); ?>"
>
	<div class="product-attribute-buttons__header">
		<span class="product-attribute-buttons__name"><?php echo esc_html( $attribute_label ); ?></span>
		<span
			class="product-attribute-buttons__check"
			data-selected-check
			<?php echo $has_selection ? '' : ' hidden'; ?>
			aria-hidden="true"
		>
			<?php Header::icon( 'check', 'product-attribute-buttons__check-icon' ); ?>
		</span>
	</div>

	<ul class="product-attribute-buttons__list" role="list">
		<?php foreach ( $items as $item ) : ?>
			<?php
			$value    = isset( $item['value'] ) ? (string) $item['value'] : '';
			$label    = isset( $item['label'] ) ? (string) $item['label'] : '';
			$selected = ! empty( $item['selected'] );
			$in_stock = ! empty( $item['in_stock'] );
			$classes  = array( 'product-attribute-buttons__item' );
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
					class="product-attribute-buttons__option"
					data-value="<?php echo esc_attr( $value ); ?>"
					aria-pressed="<?php echo $selected ? 'true' : 'false'; ?>"
					<?php disabled( ! $in_stock ); ?>
				>
					<?php echo esc_html( $label ); ?>
				</button>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WC select HTML, class injected for hiding.
	echo $select_html;
	?>
</div>
