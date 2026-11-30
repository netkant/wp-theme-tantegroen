<?php
/**
 * Footer main band: company info, nav columns, monogram.
 *
 * @package TanteGroen
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$address  = function_exists( 'get_field' ) ? get_field( 'footer_address', 'option' ) : '';
$phone    = function_exists( 'get_field' ) ? get_field( 'footer_phone', 'option' ) : '';
$email    = function_exists( 'get_field' ) ? get_field( 'footer_email', 'option' ) : '';
$cvr      = function_exists( 'get_field' ) ? get_field( 'footer_cvr', 'option' ) : '';
$monogram = function_exists( 'get_field' ) ? get_field( 'footer_monogram', 'option' ) : null;

$nav_columns = array(
	array(
		'title'    => __( 'Om os', 'tg' ),
		'location' => 'footer_om_os',
		'label'    => __( 'Om os', 'tg' ),
	),
	array(
		'title'    => __( 'Services', 'tg' ),
		'location' => 'footer_services',
		'label'    => __( 'Services', 'tg' ),
	),
	array(
		'title'    => __( 'Betingelser', 'tg' ),
		'location' => 'footer_betingelser',
		'label'    => __( 'Betingelser', 'tg' ),
	),
);

$phone_href = is_string( $phone ) ? preg_replace( '/[^\d+]/', '', $phone ) : '';
$has_details = ( is_string( $address ) && '' !== $address )
	|| ( is_string( $phone ) && '' !== $phone )
	|| ( is_string( $email ) && '' !== $email )
	|| ( is_string( $cvr ) && '' !== $cvr );
?>
<div class="footer-main container">
	<div class="footer-main__inner container__inner">
		<div class="footer-main__grid">
			<div class="footer-main__company">
				<p class="footer-main__title"><?php esc_html_e( 'Tante Grøn ApS', 'tg' ); ?></p>

				<?php if ( $has_details ) : ?>
					<div class="footer-main__details">
						<?php if ( is_string( $address ) && '' !== $address ) : ?>
							<p class="footer-main__address"><?php echo wp_kses_post( $address ); ?></p>
						<?php endif; ?>

						<?php if ( is_string( $phone ) && '' !== $phone ) : ?>
							<p class="footer-main__phone">
								<a href="<?php echo esc_url( 'tel:' . $phone_href ); ?>"><?php echo esc_html( $phone ); ?></a>
							</p>
						<?php endif; ?>

						<?php if ( is_string( $email ) && '' !== $email ) : ?>
							<p class="footer-main__email">
								<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
							</p>
						<?php endif; ?>

						<?php if ( is_string( $cvr ) && '' !== $cvr ) : ?>
							<p class="footer-main__cvr">
								<?php
								printf(
									/* translators: %s: CVR number */
									esc_html__( 'CVR: %s', 'tg' ),
									esc_html( $cvr )
								);
								?>
							</p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php foreach ( $nav_columns as $column ) : ?>
				<?php if ( has_nav_menu( $column['location'] ) ) : ?>
					<div class="footer-main__column">
						<p class="footer-main__title"><?php echo esc_html( $column['title'] ); ?></p>
						<nav class="footer-nav" aria-label="<?php echo esc_attr( $column['label'] ); ?>">
							<?php
							wp_nav_menu(
								array(
									'theme_location' => $column['location'],
									'container'      => false,
									'menu_class'     => 'footer-nav__list',
									'depth'          => 1,
									'fallback_cb'    => false,
									'bem_block'      => 'footer-nav',
								)
							);
							?>
						</nav>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if ( is_array( $monogram ) && ! empty( $monogram['url'] ) ) : ?>
				<div class="footer-main__monogram">
					<img
						src="<?php echo esc_url( $monogram['url'] ); ?>"
						alt="<?php echo esc_attr( $monogram['alt'] ?? '' ); ?>"
						width="<?php echo esc_attr( (string) ( $monogram['width'] ?? '' ) ); ?>"
						height="<?php echo esc_attr( (string) ( $monogram['height'] ?? '' ) ); ?>"
						loading="lazy"
						decoding="async"
					/>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
