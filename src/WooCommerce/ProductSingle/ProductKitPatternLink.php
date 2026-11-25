<?php
/**
 * Kit / pattern SKU cross-link CTA on the product summary.
 *
 * @package TanteGroen
 */

namespace TanteGroen\WooCommerce\ProductSingle;

use Urlund\WordPress\Feature;
use WC_Product;

/**
 * Links kits and patterns that share a base SKU (`1234` ↔ `KIT-1234`).
 */
class ProductKitPatternLink extends Feature {

	private const KIT_PREFIX = 'KIT-';

	/**
	 * @var array<int|string, mixed>
	 */
	protected $actions = array(
		'woocommerce_single_product_summary' => array( 'render', 25 ),
	);

	/**
	 * Prints the cross-link when a published counterpart product exists.
	 */
	public function render(): void {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$sku = trim( (string) $product->get_sku() );
		if ( '' === $sku ) {
			return;
		}

		$is_bundle = $product->is_type( 'bundle' );

		if ( $is_bundle ) {
			if ( ! str_starts_with( $sku, self::KIT_PREFIX ) ) {
				return;
			}

			$counterpart_sku = substr( $sku, strlen( self::KIT_PREFIX ) );
			$label           = __( 'Ønsker du kun opskriften?', 'tg' );
		} else {
			$counterpart_sku = self::KIT_PREFIX . $sku;
			$label           = __( 'Vil du hellere have det færdige kit med garn?', 'tg' );
		}

		if ( '' === $counterpart_sku ) {
			return;
		}

		$counterpart_id = wc_get_product_id_by_sku( $counterpart_sku );
		if ( ! $counterpart_id ) {
			return;
		}

		$counterpart = wc_get_product( $counterpart_id );
		if ( ! $counterpart instanceof WC_Product || 'publish' !== $counterpart->get_status() ) {
			return;
		}

		$url = $counterpart->get_permalink();
		if ( ! $url ) {
			return;
		}

		get_template_part(
			'template-parts/woocommerce/product-single/kit-pattern-link',
			null,
			array(
				'url'   => $url,
				'label' => $label,
			)
		);
	}
}
