<?php
/**
 * Footer meta band: social menu, delivery and payment icons.
 *
 * @package TanteGroen
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$delivery_icons = function_exists( 'get_field' ) ? get_field( 'footer_delivery_icons', 'option' ) : array();
$payment_icons  = function_exists( 'get_field' ) ? get_field( 'footer_payment_icons', 'option' ) : array();

$delivery_icons = is_array( $delivery_icons ) ? array_values(
	array_filter(
		$delivery_icons,
		static function ( $row ): bool {
			return is_array( $row ) && ! empty( $row['icon']['url'] );
		}
	)
) : array();

$payment_icons = is_array( $payment_icons ) ? array_values(
	array_filter(
		$payment_icons,
		static function ( $row ): bool {
			return is_array( $row ) && ! empty( $row['icon']['url'] );
		}
	)
) : array();

$has_social   = has_nav_menu( 'footer_folg_os' );
$has_delivery = ! empty( $delivery_icons );
$has_payment  = ! empty( $payment_icons );

if ( ! $has_social && ! $has_delivery && ! $has_payment ) {
	return;
}
?>
<div class="footer-meta container">
	<div class="footer-meta__inner container__inner">
		<?php if ( $has_social ) : ?>
			<div class="footer-meta__social">
				<p class="footer-meta__title"><?php esc_html_e( 'Følg os', 'tg' ); ?></p>
				<nav class="footer-social" aria-label="<?php esc_attr_e( 'Følg os', 'tg' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer_folg_os',
							'container'      => false,
							'menu_class'     => 'footer-social__list',
							'depth'          => 1,
							'fallback_cb'    => false,
							'bem_block'      => 'footer-social',
						)
					);
					?>
				</nav>
			</div>
		<?php endif; ?>

		<?php if ( $has_social && ( $has_delivery || $has_payment ) ) : ?>
			<div class="footer-meta__divider" aria-hidden="true"></div>
		<?php endif; ?>

		<?php if ( $has_delivery || $has_payment ) : ?>
			<div class="footer-meta__trust">
				<?php if ( $has_delivery ) : ?>
					<div class="footer-meta__group">
						<p class="footer-meta__title"><?php esc_html_e( 'Levering med', 'tg' ); ?></p>
						<ul class="footer-meta__icons">
							<?php foreach ( $delivery_icons as $row ) : ?>
								<?php $icon = $row['icon']; ?>
								<li class="footer-meta__icon">
									<img
										src="<?php echo esc_url( $icon['url'] ); ?>"
										alt="<?php echo esc_attr( $icon['alt'] ?? '' ); ?>"
										width="<?php echo esc_attr( (string) ( $icon['width'] ?? '' ) ); ?>"
										height="<?php echo esc_attr( (string) ( $icon['height'] ?? '' ) ); ?>"
										loading="lazy"
										decoding="async"
									/>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<?php if ( $has_payment ) : ?>
					<div class="footer-meta__group">
						<p class="footer-meta__title"><?php esc_html_e( 'Sikker betaling med', 'tg' ); ?></p>
						<ul class="footer-meta__icons">
							<?php foreach ( $payment_icons as $row ) : ?>
								<?php $icon = $row['icon']; ?>
								<li class="footer-meta__icon">
									<img
										src="<?php echo esc_url( $icon['url'] ); ?>"
										alt="<?php echo esc_attr( $icon['alt'] ?? '' ); ?>"
										width="<?php echo esc_attr( (string) ( $icon['width'] ?? '' ) ); ?>"
										height="<?php echo esc_attr( (string) ( $icon['height'] ?? '' ) ); ?>"
										loading="lazy"
										decoding="async"
									/>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
