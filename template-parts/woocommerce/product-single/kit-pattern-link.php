<?php
/**
 * Kit / pattern SKU cross-link CTA.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type string $url   Counterpart product permalink.
 *     @type string $label CTA label text.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$url   = isset( $args['url'] ) ? (string) $args['url'] : '';
$label = isset( $args['label'] ) ? (string) $args['label'] : '';

if ( '' === $url || '' === $label ) {
	return;
}
?>
<a class="product-kit-pattern-link" href="<?php echo esc_url( $url ); ?>">
	<span class="product-kit-pattern-link__label"><?php echo esc_html( $label ); ?></span>
	<span class="product-kit-pattern-link__arrow" aria-hidden="true">
		<svg xmlns="http://www.w3.org/2000/svg" width="20" height="12" viewBox="0 0 20 12" fill="none" focusable="false">
			<path d="M0 6h18M13 1l5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
	</span>
</a>
