<?php
/**
 * Product Info & Guide section (strikkeopskrifter).
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;

/**
 * Renders the Info & Guide tabs after the product summary.
 */
class ProductInfoGuide extends Feature {

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'woocommerce_after_single_product_summary' => array( 'render', 12 ),
	);

	/**
	 * @var array<int|string, mixed>
	 */
	protected $filters = array(
		'tg_enqueue_scripts' => 'register_script',
	);

	/**
	 * Adds the playlist/tabs script on matching product pages.
	 *
	 * @param array<string, array<string, mixed>> $scripts Script map.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_script( array $scripts ): array {
		if ( ! $this->is_pattern_product() ) {
			return $scripts;
		}

		$scripts['tg-product-info-guide'] = array(
			'relative_path' => '/assets/js/woocommerce/product-info-guide.js',
			'deps'          => array(),
			'in_footer'     => true,
		);

		return $scripts;
	}

	/**
	 * Prints the Info & Guide section when the product has content.
	 */
	public function render(): void {
		if ( ! function_exists( 'get_field' ) || ! $this->is_pattern_product() ) {
			return;
		}

		$videos_tab = $this->get_videos_tab();
		$how_tab    = $this->get_columns_tab(
			(string) ( get_field( 'info_guide_how_left_title' ) ?: '' ),
			(string) ( get_field( 'info_guide_how_left_content' ) ?: '' ),
			(string) ( get_field( 'info_guide_how_right_title' ) ?: '' ),
			(string) ( get_field( 'info_guide_how_right_content' ) ?: '' )
		);
		$delivery_tab = $this->get_columns_tab(
			(string) ( get_field( 'digital_delivery_left_title', 'option' ) ?: '' ),
			(string) ( get_field( 'digital_delivery_left_content', 'option' ) ?: '' ),
			(string) ( get_field( 'digital_delivery_right_title', 'option' ) ?: '' ),
			(string) ( get_field( 'digital_delivery_right_content', 'option' ) ?: '' )
		);

		$tabs = array();
		if ( null !== $videos_tab ) {
			$tabs['videos'] = array(
				'label' => __( 'Videoguides', 'tg' ),
				'type'  => 'videos',
				'data'  => $videos_tab,
			);
		}
		if ( null !== $how_tab ) {
			$tabs['how'] = array(
				'label' => __( 'Sådan fungerer det', 'tg' ),
				'type'  => 'columns',
				'data'  => $how_tab,
			);
		}
		if ( null !== $delivery_tab ) {
			$tabs['delivery'] = array(
				'label' => __( 'Levering af digitale varer', 'tg' ),
				'type'  => 'columns',
				'data'  => $delivery_tab,
			);
		}

		if ( empty( $tabs ) ) {
			return;
		}

		get_template_part(
			'template-parts/woocommerce/product-single/info-guide',
			null,
			array(
				'tabs' => $tabs,
			)
		);
	}

	/**
	 * Whether the current product is in the strikkeopskrifter category.
	 */
	private function is_pattern_product(): bool {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}

		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return false;
		}

		return has_term( 'strikkeopskrifter', 'product_cat', $product_id );
	}

	/**
	 * Builds the videoguides tab payload, or null when empty.
	 *
	 * @return array<string, mixed>|null
	 */
	private function get_videos_tab(): ?array {
		$rows = get_field( 'info_guide_videos' );
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return null;
		}

		$videos = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}

			$player_html = $this->resolve_player_html( $row );
			if ( '' === $player_html ) {
				continue;
			}

			$videos[] = array(
				'title'       => $title,
				'duration'    => isset( $row['duration'] ) ? trim( (string) $row['duration'] ) : '',
				'player_html' => $player_html,
			);
		}

		if ( empty( $videos ) ) {
			return null;
		}

		return array(
			'section_title'       => (string) ( get_field( 'info_guide_section_title' ) ?: '' ),
			'section_description' => (string) ( get_field( 'info_guide_section_description' ) ?: '' ),
			'videos'              => $videos,
		);
	}

	/**
	 * Builds a two-column tab payload, or null when both columns are empty.
	 *
	 * @return array{left: array{title: string, content: string}, right: array{title: string, content: string}}|null
	 */
	private function get_columns_tab( string $left_title, string $left_content, string $right_title, string $right_content ): ?array {
		$left_title    = trim( $left_title );
		$right_title   = trim( $right_title );
		$left_content  = trim( $left_content );
		$right_content = trim( $right_content );

		if ( '' === $left_title && '' === $left_content && '' === $right_title && '' === $right_content ) {
			return null;
		}

		return array(
			'left'  => array(
				'title'   => $left_title,
				'content' => $left_content,
			),
			'right' => array(
				'title'   => $right_title,
				'content' => $right_content,
			),
		);
	}

	/**
	 * Resolves file-or-URL into player markup. File wins when both are set.
	 *
	 * @param array<string, mixed> $row Repeater row.
	 */
	private function resolve_player_html( array $row ): string {
		$file = $row['video_file'] ?? null;
		if ( is_array( $file ) && ! empty( $file['url'] ) ) {
			return $this->video_tag( (string) $file['url'], isset( $file['mime_type'] ) ? (string) $file['mime_type'] : '' );
		}

		$url = isset( $row['video_url'] ) ? trim( (string) $row['video_url'] ) : '';
		if ( '' === $url ) {
			return '';
		}

		$embed = wp_oembed_get( $url );
		if ( is_string( $embed ) && '' !== $embed ) {
			return $embed;
		}

		return $this->video_tag( $url, '' );
	}

	/**
	 * Builds an HTML5 video element.
	 */
	private function video_tag( string $src, string $mime ): string {
		$type_attr = '' !== $mime ? ' type="' . esc_attr( $mime ) . '"' : '';

		return sprintf(
			'<video class="product-info-guide__video" controls playsinline preload="metadata"><source src="%s"%s></video>',
			esc_url( $src ),
			$type_attr
		);
	}
}
