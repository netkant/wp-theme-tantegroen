<?php
/**
 * Mega menu image card.
 *
 * @package TanteGroen
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$card  = $args['card'] ?? array();
$image = $card['image'] ?: array();
$link  = $card['link'] ?: array();
$text  = $card['text'] ?? '';

if ( empty( $image['ID'] ) ) {
	return;
}

$tag   = ! empty( $link['url'] ) ? 'a' : 'div';
$attrs = '';
if ( 'a' === $tag ) {
	$attrs = ' href="' . esc_url( $link['url'] ) . '"';
	if ( ! empty( $link['target'] ) ) {
		$attrs .= ' target="' . esc_attr( $link['target'] ) . '" rel="noopener"';
	}
}
?>
<<?php echo $tag . $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?> class="mega-menu-card">
	<span class="mega-menu-card__media">
		<?php
		echo wp_get_attachment_image(
			(int) $image['ID'],
			'medium_large',
			false,
			array(
				'class'   => 'mega-menu-card__image',
				'loading' => 'lazy',
				'sizes'   => '(min-width: 64rem) 20vw, 100vw',
			)
		);
		?>
	</span>
	<?php if ( $text || ! empty( $link['title'] ) ) : ?>
		<span class="mega-menu-card__footer">
			<span class="mega-menu-card__text"><?php echo esc_html( $text ); ?></span>
			<?php if ( ! empty( $link['title'] ) ) : ?>
				<span class="mega-menu-card__more"><?php echo esc_html( $link['title'] ); ?></span>
			<?php endif; ?>
		</span>
	<?php endif; ?>
</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed tag name. ?>>
