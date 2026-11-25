(function ($) {
	'use strict';

	function getSelectedMeta($select, $root) {
		var value = String($select.val() || '');
		var $swatch = $root.find('.product-bundle-color-swatches__swatch').filter(function () {
			return String($(this).data('value')) === value;
		}).first();

		if ($swatch.length) {
			return {
				label: String($swatch.data('label') || ''),
				index: String($swatch.data('index') || ''),
				image: String($swatch.data('image') || '')
			};
		}

		var $option = $select.find('option:selected');
		return {
			label: $option.length && $option.val() ? $.trim($option.text()) : '',
			index: '',
			image: ''
		};
	}

	function syncBundleSummary($root, $select) {
		var meta = getSelectedMeta($select, $root);
		$root.find('[data-selected-label]').text(meta.label);
		$root.find('[data-selected-index]').text(meta.index);

		$root.find('.product-bundle-color-swatches__swatch').each(function () {
			var $swatch = $(this);
			var value = String($swatch.data('value'));
			var $option = $select.find('option').filter(function () {
				return String(this.value) === value;
			});
			var selected = String($select.val()) === value;
			var disabled = $option.length ? !!$option.prop('disabled') : false;

			$swatch.attr('aria-pressed', selected ? 'true' : 'false');
			$swatch.prop('disabled', disabled);
			$swatch.closest('.product-bundle-color-swatches__item').toggleClass('is-selected', selected);
			$swatch.closest('.product-bundle-color-swatches__item').toggleClass('is-disabled', disabled);
		});

		updateBundleThumb($root, meta.image);
	}

	function updateBundleThumb($root, imageUrl) {
		if (!imageUrl) {
			return;
		}

		var $item = $root.closest('.bundled_product');
		var $thumb = $item.find('[data-bundle-swatch-thumb] img').first();
		if ($thumb.length) {
			$thumb.attr('src', imageUrl);
			$thumb.attr('srcset', '');
		}
	}

	function initBundleColorSwatches($context) {
		$context.find('.product-bundle-color-swatches').each(function () {
			var $root = $(this);
			if ($root.data('tgBundleSwatchesReady')) {
				return;
			}
			$root.data('tgBundleSwatchesReady', true);

			var $select = $root.find('select').first();
			if (!$select.length) {
				return;
			}

			syncBundleSummary($root, $select);

			$root.on('click', '[data-bundle-color-toggle]', function (event) {
				event.preventDefault();
				var $toggle = $(this);
				var $grid = $root.find('[data-bundle-color-grid]');
				var open = $toggle.attr('aria-expanded') === 'true';

				$toggle.attr('aria-expanded', open ? 'false' : 'true');
				if (open) {
					$grid.attr('hidden', 'hidden');
				} else {
					$grid.removeAttr('hidden');
				}
			});

			$root.on('click', '.product-bundle-color-swatches__swatch', function (event) {
				event.preventDefault();
				var $swatch = $(this);
				if ($swatch.prop('disabled')) {
					return;
				}

				var value = String($swatch.data('value'));
				if (String($select.val()) === value) {
					return;
				}

				$select.val(value).trigger('change');
			});
		});
	}

	function initQtySteppers($context) {
		$context.find('.quantity').has('input.bundled_qty, input.qty.bundled_qty').each(function () {
			var $quantity = $(this);
			if ($quantity.data('tgQtyReady')) {
				return;
			}
			$quantity.data('tgQtyReady', true);
			$quantity.addClass('product-bundle-qty');

			$quantity.on('click', '.product-bundle-qty__btn--minus', function (event) {
				event.preventDefault();
				var $input = $quantity.find('input.qty');
				var step = parseFloat($input.attr('step')) || 1;
				var min = $input.attr('min') !== '' ? parseFloat($input.attr('min')) : 0;
				var value = parseFloat($input.val()) || 0;
				var next = value - step;
				if (!isNaN(min)) {
					next = Math.max(min, next);
				}
				$input.val(next).trigger('change');
			});

			$quantity.on('click', '.product-bundle-qty__btn--plus', function (event) {
				event.preventDefault();
				var $input = $quantity.find('input.qty');
				var step = parseFloat($input.attr('step')) || 1;
				var maxAttr = $input.attr('max');
				var max = maxAttr !== '' && typeof maxAttr !== 'undefined' ? parseFloat(maxAttr) : NaN;
				var value = parseFloat($input.val()) || 0;
				var next = value + step;
				if (!isNaN(max)) {
					next = Math.min(max, next);
				}
				$input.val(next).trigger('change');
			});
		});
	}

	function boot($context) {
		$context = $context && $context.length ? $context : $(document);
		initBundleColorSwatches($context);
		initQtySteppers($context);
	}

	$(function () {
		boot($(document));

		$(document.body)
			.on('wc_variation_form', '.variations_form', function () {
				boot($(this).closest('.bundled_product, .bundle_form, .cart'));
			})
			.on('woocommerce_update_variation_values check_variations change', '.bundled_item_cart_content select', function () {
				var $select = $(this);
				var $root = $select.closest('.product-bundle-color-swatches');
				if ($root.length) {
					syncBundleSummary($root, $select);
				}
			})
			.on('found_variation', '.bundled_item_cart_content', function (event, variation) {
				var $form = $(this);
				var $root = $form.find('.product-bundle-color-swatches').first();
				if (!$root.length) {
					return;
				}

				if (variation && variation.swatch_image && variation.swatch_image.url) {
					updateBundleThumb($root, variation.swatch_image.url);
				}
			});
	});
})(jQuery);
