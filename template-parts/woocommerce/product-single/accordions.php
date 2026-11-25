<?php
/**
 * Single product summary accordions.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type array<string, array<string, mixed>> $items Accordion items (woocommerce_product_tabs shape).
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = $args['items'] ?? array();
if ( empty( $items ) || ! is_array( $items ) ) {
	return;
}
?>
<div class="product-single-accordions">
	<?php foreach ( $items as $key => $item ) : ?>
		<?php
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$title = (string) apply_filters( 'woocommerce_product_' . $key . '_tab_title', $title, $key );
		$open  = ( 'additional_information' === $key );
		?>
		<details
			class="product-single-accordion product-single-accordion--<?php echo esc_attr( (string) $key ); ?>"
			id="product-accordion-<?php echo esc_attr( (string) $key ); ?>"
			<?php echo $open ? 'open' : ''; ?>
		>
			<summary class="product-single-accordion__summary">
				<?php echo wp_kses_post( $title ); ?>
			</summary>
			<div class="product-single-accordion__panel entry-content">
				<?php
				if ( isset( $item['callback'] ) && is_callable( $item['callback'] ) ) {
					call_user_func( $item['callback'], $key, $item );
				}
				?>
			</div>
		</details>
	<?php endforeach; ?>
</div>
