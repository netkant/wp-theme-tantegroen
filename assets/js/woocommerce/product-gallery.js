/**
 * Cap FlexSlider thumbs at 4; when more exist, show a blurred +N control
 * that opens the WooCommerce PhotoSwipe lightbox.
 */

(function () {
	'use strict';

	var MAX_VISIBLE =
		parseInt(
			(window.tgProductGallery && window.tgProductGallery.maxVisible) || 4,
			10
		) || 4;
	var I18N_ARIA =
		(window.tgProductGallery && window.tgProductGallery.i18nMoreAria) ||
		'View %d more images';

	function openLightbox(gallery) {
		var link =
			gallery.querySelector('.flex-active-slide a') ||
			gallery.querySelector('.woocommerce-product-gallery__image a');

		if (link) {
			link.click();
		}
	}

	function resetLimit(list) {
		var existingMore = list.querySelector('.tg-product-gallery__more');
		if (existingMore) {
			existingMore.remove();
		}

		Array.prototype.forEach.call(
			list.querySelectorAll('.tg-product-gallery__thumb--overflow'),
			function (li) {
				li.classList.remove('tg-product-gallery__thumb--overflow');
				li.removeAttribute('hidden');
			}
		);
	}

	function getThumbItems(list) {
		return Array.prototype.filter.call(list.children, function (li) {
			return !li.classList.contains('tg-product-gallery__more');
		});
	}

	function limitThumbs(gallery) {
		var list = gallery.querySelector('.flex-control-thumbs');
		if (!list) {
			return false;
		}

		resetLimit(list);

		var items = getThumbItems(list);
		if (items.length <= MAX_VISIBLE) {
			gallery.setAttribute('data-tg-thumbs-limited', '1');
			return true;
		}

		var remaining = items.length - MAX_VISIBLE;
		var previewImg = items[MAX_VISIBLE].querySelector('img');

		items.slice(MAX_VISIBLE).forEach(function (li) {
			li.classList.add('tg-product-gallery__thumb--overflow');
			li.hidden = true;
		});

		var more = document.createElement('li');
		more.className = 'tg-product-gallery__more';
		more.setAttribute('role', 'button');
		more.setAttribute('tabindex', '0');
		more.setAttribute(
			'aria-label',
			I18N_ARIA.replace('%d', String(remaining))
		);

		if (previewImg) {
			var img = previewImg.cloneNode(true);
			img.className = 'tg-product-gallery__more-image';
			img.removeAttribute('srcset');
			img.removeAttribute('sizes');
			img.alt = '';
			img.setAttribute('aria-hidden', 'true');
			img.draggable = false;
			more.appendChild(img);
		}

		var count = document.createElement('span');
		count.className = 'tg-product-gallery__more-count';
		count.setAttribute('aria-hidden', 'true');
		count.textContent = '+' + remaining;
		more.appendChild(count);

		function onActivate(event) {
			event.preventDefault();
			event.stopPropagation();
			openLightbox(gallery);
		}

		more.addEventListener('click', onActivate);
		more.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				onActivate(event);
			}
		});

		list.appendChild(more);
		gallery.setAttribute('data-tg-thumbs-limited', '1');
		return true;
	}

	function watchGallery(gallery) {
		var apply = function () {
			limitThumbs(gallery);
		};

		if (limitThumbs(gallery)) {
			// Still observe — variation swaps can rebuild thumbs.
		}

		var observer = new MutationObserver(function () {
			var list = gallery.querySelector('.flex-control-thumbs');
			if (!list) {
				return;
			}

			var visibleThumbs = getThumbItems(list).filter(function (li) {
				return !li.hidden;
			});
			var hasMore = !!list.querySelector('.tg-product-gallery__more');
			var total = getThumbItems(list).length;

			// Re-apply when FlexSlider rebuilds the thumb list.
			if (total > MAX_VISIBLE && (!hasMore || visibleThumbs.length > MAX_VISIBLE)) {
				apply();
			} else if (total <= MAX_VISIBLE && hasMore) {
				apply();
			}
		});

		observer.observe(gallery, { childList: true, subtree: true });
	}

	function init() {
		document
			.querySelectorAll('.woocommerce-product-gallery')
			.forEach(watchGallery);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
