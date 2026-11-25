<?php
/**
 * Mega menu column: a product list for a category, attribute, tag or hand-picked products.
 *
 * @package TanteGroen
 */

use TanteGroen\MegaMenu;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$column   = $args['column'] ?? array();
$title    = MegaMenu::get_column_title( $column );
$url      = MegaMenu::get_column_see_all_url( $column );
$products = MegaMenu::get_column_product_ids( $column );

if ( '' === $title && ! $products ) {
	return;
}
?>
<div class="mega-menu-column">
	<?php if ( $title && $url ) : ?>
		<a class="mega-menu-column__title" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
	<?php elseif ( $title ) : ?>
		<span class="mega-menu-column__title"><?php echo esc_html( $title ); ?></span>
	<?php endif; ?>

	<?php if ( $products ) : ?>
		<ul class="mega-menu-column__list">
			<?php foreach ( $products as $product_id ) : ?>
				<li class="mega-menu-column__item">
					<a class="mega-menu-column__link" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>"><?php echo esc_html( get_the_title( $product_id ) ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $url ) : ?>
		<a class="mega-menu-column__more" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Se alle', 'tg' ); ?></a>
	<?php endif; ?>
</div>
