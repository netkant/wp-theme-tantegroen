<?php
/**
 * Bundled items section title (e.g. GARN / OPSKRIFT).
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type string $title Section title.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = isset( $args['title'] ) ? (string) $args['title'] : '';
if ( '' === $title ) {
	return;
}
?>
<h3 class="product-bundle-section-title"><?php echo esc_html( $title ); ?></h3>
