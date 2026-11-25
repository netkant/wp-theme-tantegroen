(function ($) {
	'use strict';

	function getSelectedOptionLabel($select) {
		var $option = $select.find('option:selected');
		if (!$option.length || !$option.val()) {
			return '';
		}
		return $.trim($option.text());
	}

	function syncSelectedLabel($root, $select) {
		$root.find('[data-selected-label]').text(getSelectedOptionLabel($select));
	}

	function syncSwatchState($root, $select) {
		$root.find('.product-color-swatches__swatch').each(function () {
			var $swatch = $(this);
			var value = String($swatch.data('value'));
			var $option = $select.find('option').filter(function () {
				return String(this.value) === value;
			});
			var selected = String($select.val()) === value;
			var disabled = $option.length ? !!$option.prop('disabled') : false;

			$swatch.attr('aria-pressed', selected ? 'true' : 'false');
			$swatch.prop('disabled', disabled);
			$swatch.closest('.product-color-swatches__item').toggleClass('is-selected', selected);
			$swatch.closest('.product-color-swatches__item').toggleClass('is-disabled', disabled);
		});

		syncSelectedLabel($root, $select);
	}

	function updateAttributeQuery($form) {
		if (!window.history || typeof window.history.replaceState !== 'function') {
			return;
		}

		// Nested Product Bundles forms share attribute names across items.
		if ($form.hasClass('bundled_item_cart_content') || $form.closest('.bundled_item_cart_content').length) {
			return;
		}

		var url = new URL(window.location.href);
		$form.find('select[data-attribute_name]').each(function () {
			var $select = $(this);
			var name = $select.attr('data-attribute_name') || $select.attr('name');
			var value = $select.val();

			if (!name) {
				return;
			}

			if (value) {
				url.searchParams.set(name, value);
			} else {
				url.searchParams.delete(name);
			}
		});

		window.history.replaceState({}, '', url.toString());
	}

	function initSwatches($form) {
		$form.find('.product-color-swatches').not('.product-bundle-color-swatches').each(function () {
			var $root = $(this);
			if ($root.data('tgSwatchesReady')) {
				return;
			}
			$root.data('tgSwatchesReady', true);

			var $select = $root.find('select').first();
			if (!$select.length) {
				return;
			}

			syncSwatchState($root, $select);

			$root.on('click', '.product-color-swatches__swatch', function (event) {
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

			$root.on('click', '[data-more]', function (event) {
				event.preventDefault();
				$root.find('.product-color-swatches__item.is-overflow').removeClass('is-hidden');
				$(this).closest('.product-color-swatches__item--more').remove();
			});
		});
	}

	$(function () {
		$(document.body)
			.on('woocommerce_update_variation_values check_variations', '.variations_form', function () {
				var $form = $(this);
				$form.find('.product-color-swatches').each(function () {
					var $root = $(this);
					var $select = $root.find('select').first();
					if ($select.length) {
						syncSwatchState($root, $select);
					}
				});
			})
			.on('change', '.variations_form select', function () {
				var $form = $(this).closest('.variations_form');
				var $root = $(this).closest('.product-color-swatches');
				if ($root.length) {
					syncSwatchState($root, $(this));
				}
				updateAttributeQuery($form);
			})
			.on('found_variation reset_data', '.variations_form', function () {
				updateAttributeQuery($(this));
			});

		$('.variations_form').each(function () {
			initSwatches($(this));
		});

		$(document.body).on('wc_variation_form', '.variations_form', function () {
			initSwatches($(this));
		});
	});
})(jQuery);
