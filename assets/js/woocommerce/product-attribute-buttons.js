(function ($) {
	'use strict';

	function syncCheckmark($root, $select) {
		var hasSelection = !!$select.val();
		$root.find('[data-selected-check]').prop('hidden', !hasSelection);
	}

	function syncButtonState($root, $select) {
		$root.find('.product-attribute-buttons__option').each(function () {
			var $button = $(this);
			var value = String($button.data('value'));
			var $option = $select.find('option').filter(function () {
				return String(this.value) === value;
			});
			var selected = String($select.val()) === value;
			// Missing select option = unavailable (e.g. Digital on print-only products).
			var disabled = !$option.length || !!$option.prop('disabled');

			$button.attr('aria-pressed', selected ? 'true' : 'false');
			$button.prop('disabled', disabled);
			$button.closest('.product-attribute-buttons__item').toggleClass('is-selected', selected);
			$button.closest('.product-attribute-buttons__item').toggleClass('is-disabled', disabled);
			$button.closest('.product-attribute-buttons__item').toggleClass('is-out-of-stock', disabled);
		});

		syncCheckmark($root, $select);
	}

	function updateAttributeQuery($form) {
		if (!window.history || typeof window.history.replaceState !== 'function') {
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

	function initButtons($form) {
		$form.find('.product-attribute-buttons').each(function () {
			var $root = $(this);
			if ($root.data('tgAttributeButtonsReady')) {
				return;
			}
			$root.data('tgAttributeButtonsReady', true);

			var $select = $root.find('select').first();
			if (!$select.length) {
				return;
			}

			syncButtonState($root, $select);

			$root.on('click', '.product-attribute-buttons__option', function (event) {
				event.preventDefault();
				var $button = $(this);
				if ($button.prop('disabled')) {
					return;
				}

				var value = String($button.data('value'));
				if (String($select.val()) === value) {
					return;
				}

				$select.val(value).trigger('change');
			});
		});
	}

	$(function () {
		$(document.body)
			.on('woocommerce_update_variation_values check_variations', '.variations_form', function () {
				var $form = $(this);
				$form.find('.product-attribute-buttons').each(function () {
					var $root = $(this);
					var $select = $root.find('select').first();
					if ($select.length) {
						syncButtonState($root, $select);
					}
				});
			})
			.on('change', '.variations_form select', function () {
				var $form = $(this).closest('.variations_form');
				var $root = $(this).closest('.product-attribute-buttons');
				if ($root.length) {
					syncButtonState($root, $(this));
				}
				updateAttributeQuery($form);
			})
			.on('found_variation reset_data', '.variations_form', function () {
				updateAttributeQuery($(this));
			});

		$('.variations_form').each(function () {
			initButtons($(this));
		});

		$(document.body).on('wc_variation_form', '.variations_form', function () {
			initButtons($(this));
		});
	});
})(jQuery);
