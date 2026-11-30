<?php
/**
 * Footer bottom bar: locale labels and copyright.
 *
 * @package TanteGroen
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="footer-bottom container">
	<div class="footer-bottom__inner container__inner">
		<div class="footer-bottom__locale">
			<span class="footer-bottom__language">
				<?php esc_html_e( 'Dansk', 'tg' ); ?>
				<span class="footer-bottom__chevron" aria-hidden="true"></span>
			</span>
			<span class="footer-bottom__country"><?php esc_html_e( 'Danmark (DKK)', 'tg' ); ?></span>
		</div>

		<p class="footer-bottom__copyright">
			<?php
			printf(
				/* translators: %s: current year */
				esc_html__( '© %s Tante Grøn ApS. All rights reserved', 'tg' ),
				esc_html( date_i18n( 'Y' ) )
			);
			?>
		</p>
	</div>
</div>
