<?php
/**
 * Product page highlights grid.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type array<int, array<string, mixed>> $items Highlight rows from ACF.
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
<ul class="product-highlights">
	<?php foreach ( $items as $item ) : ?>
		<?php
		$label = isset( $item['label'] ) ? (string) $item['label'] : '';
		$text  = isset( $item['text'] ) ? (string) $item['text'] : '';
		$icon  = $item['icon'] ?? null;
		?>
		<li class="product-highlights__item">
			<?php if ( is_array( $icon ) && ! empty( $icon['ID'] ) ) : ?>
				<span class="product-highlights__icon" aria-hidden="true">
					<?php
					echo wp_get_attachment_image(
						(int) $icon['ID'],
						'thumbnail',
						false,
						array(
							'class'    => 'product-highlights__icon-image',
							'alt'      => '',
							'loading'  => 'lazy',
							'decoding' => 'async',
						)
					);
					?>
				</span>
			<?php endif; ?>
			<div class="product-highlights__content">
				<?php if ( '' !== $label ) : ?>
					<p class="product-highlights__label"><?php echo esc_html( $label ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $text ) : ?>
					<p class="product-highlights__text"><?php echo wp_kses_post( $text ); ?></p>
				<?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
