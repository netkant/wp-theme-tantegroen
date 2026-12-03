<?php
/**
 * Product Info & Guide section.
 *
 * @package TanteGroen
 *
 * @var array $args {
 *     @type array<string, array<string, mixed>> $tabs Visible tabs keyed by id.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tabs = $args['tabs'] ?? array();
if ( empty( $tabs ) || ! is_array( $tabs ) ) {
	return;
}

$tab_keys    = array_keys( $tabs );
$active_key  = (string) $tab_keys[0];
$section_id  = 'product-info-guide-' . (string) get_the_ID();
?>
<section class="container product-info-guide" data-product-info-guide id="<?php echo esc_attr( $section_id ); ?>">
	<div class="container__inner product-info-guide__inner">
	<div class="product-info-guide__tabs" role="tablist" aria-label="<?php echo esc_attr__( 'Info og guide', 'tg' ); ?>">
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<?php
			$is_active = (string) $key === $active_key;
			$tab_id    = $section_id . '-tab-' . $key;
			$panel_id  = $section_id . '-panel-' . $key;
			?>
			<button
				type="button"
				class="product-info-guide__tab<?php echo $is_active ? ' product-info-guide__tab--active' : ''; ?>"
				role="tab"
				id="<?php echo esc_attr( $tab_id ); ?>"
				aria-controls="<?php echo esc_attr( $panel_id ); ?>"
				aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
				tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
				data-info-guide-tab="<?php echo esc_attr( (string) $key ); ?>"
			>
				<?php echo esc_html( (string) ( $tab['label'] ?? '' ) ); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<?php foreach ( $tabs as $key => $tab ) : ?>
		<?php
		$is_active = (string) $key === $active_key;
		$tab_id    = $section_id . '-tab-' . $key;
		$panel_id  = $section_id . '-panel-' . $key;
		$type      = (string) ( $tab['type'] ?? '' );
		$data      = is_array( $tab['data'] ?? null ) ? $tab['data'] : array();
		?>
		<div
			class="product-info-guide__panel<?php echo $is_active ? ' product-info-guide__panel--active' : ''; ?>"
			role="tabpanel"
			id="<?php echo esc_attr( $panel_id ); ?>"
			aria-labelledby="<?php echo esc_attr( $tab_id ); ?>"
			data-info-guide-panel="<?php echo esc_attr( (string) $key ); ?>"
			<?php echo $is_active ? '' : 'hidden'; ?>
		>
			<?php if ( 'videos' === $type ) : ?>
				<?php
				$section_title       = (string) ( $data['section_title'] ?? '' );
				$section_description = (string) ( $data['section_description'] ?? '' );
				$videos              = is_array( $data['videos'] ?? null ) ? $data['videos'] : array();
				?>
				<div class="product-info-guide__videos">
					<div class="product-info-guide__playlist">
						<?php if ( '' !== $section_title ) : ?>
							<p class="product-info-guide__section-title"><?php echo esc_html( $section_title ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $section_description ) : ?>
							<p class="product-info-guide__section-description"><?php echo wp_kses_post( $section_description ); ?></p>
						<?php endif; ?>

						<ul class="product-info-guide__list" role="list">
							<?php foreach ( $videos as $index => $video ) : ?>
								<?php
								$video_title    = (string) ( $video['title'] ?? '' );
								$video_duration = (string) ( $video['duration'] ?? '' );
								$is_first       = 0 === (int) $index;
								$number         = str_pad( (string) ( (int) $index + 1 ), 2, '0', STR_PAD_LEFT );
								?>
								<li class="product-info-guide__item">
									<button
										type="button"
										class="product-info-guide__track<?php echo $is_first ? ' product-info-guide__track--active' : ''; ?>"
										data-info-guide-track="<?php echo esc_attr( (string) $index ); ?>"
										aria-selected="<?php echo $is_first ? 'true' : 'false'; ?>"
									>
										<span class="product-info-guide__track-index"><?php echo esc_html( $number ); ?></span>
										<span class="product-info-guide__track-title"><?php echo esc_html( $video_title ); ?></span>
										<?php if ( '' !== $video_duration ) : ?>
											<span class="product-info-guide__track-duration"><?php echo esc_html( $video_duration ); ?></span>
										<?php endif; ?>
									</button>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="product-info-guide__player">
						<?php foreach ( $videos as $index => $video ) : ?>
							<?php
							$is_first    = 0 === (int) $index;
							$player_html = (string) ( $video['player_html'] ?? '' );
							?>
							<div
								class="product-info-guide__player-item<?php echo $is_first ? ' product-info-guide__player-item--active' : ''; ?>"
								data-info-guide-player="<?php echo esc_attr( (string) $index ); ?>"
								<?php echo $is_first ? '' : 'hidden'; ?>
							>
								<div class="product-info-guide__player-media">
									<?php echo $player_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built via esc_url / wp_oembed_get in Feature. ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php elseif ( 'columns' === $type ) : ?>
				<?php
				$left  = is_array( $data['left'] ?? null ) ? $data['left'] : array();
				$right = is_array( $data['right'] ?? null ) ? $data['right'] : array();
				?>
				<div class="product-info-guide__columns">
					<div class="product-info-guide__column">
						<?php if ( ! empty( $left['title'] ) ) : ?>
							<h3 class="product-info-guide__column-title"><?php echo esc_html( (string) $left['title'] ); ?></h3>
						<?php endif; ?>
						<?php if ( ! empty( $left['content'] ) ) : ?>
							<div class="product-info-guide__column-content entry-content">
								<?php echo wp_kses_post( (string) $left['content'] ); ?>
							</div>
						<?php endif; ?>
					</div>
					<div class="product-info-guide__column">
						<?php if ( ! empty( $right['title'] ) ) : ?>
							<h3 class="product-info-guide__column-title"><?php echo esc_html( (string) $right['title'] ); ?></h3>
						<?php endif; ?>
						<?php if ( ! empty( $right['content'] ) ) : ?>
							<div class="product-info-guide__column-content entry-content">
								<?php echo wp_kses_post( (string) $right['content'] ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	</div>
</section>
