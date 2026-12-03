/**
 * Product Info & Guide: tab switching and video playlist.
 */

(function () {
	'use strict';

	function pauseMedia(root) {
		if (!root) {
			return;
		}

		Array.prototype.forEach.call(root.querySelectorAll('video'), function (video) {
			if (!video.paused) {
				video.pause();
			}
		});

		Array.prototype.forEach.call(root.querySelectorAll('iframe'), function (iframe) {
			var src = iframe.getAttribute('src');
			if (src) {
				iframe.setAttribute('src', src);
			}
		});
	}

	function activateTab(section, key) {
		var tabs = section.querySelectorAll('[data-info-guide-tab]');
		var panels = section.querySelectorAll('[data-info-guide-panel]');

		Array.prototype.forEach.call(tabs, function (tab) {
			var isActive = tab.getAttribute('data-info-guide-tab') === key;
			tab.classList.toggle('product-info-guide__tab--active', isActive);
			tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
			tab.setAttribute('tabindex', isActive ? '0' : '-1');
		});

		Array.prototype.forEach.call(panels, function (panel) {
			var isActive = panel.getAttribute('data-info-guide-panel') === key;
			panel.classList.toggle('product-info-guide__panel--active', isActive);
			if (isActive) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', '');
				pauseMedia(panel);
			}
		});
	}

	function activateTrack(panel, index) {
		var tracks = panel.querySelectorAll('[data-info-guide-track]');
		var players = panel.querySelectorAll('[data-info-guide-player]');

		Array.prototype.forEach.call(tracks, function (track) {
			var isActive = track.getAttribute('data-info-guide-track') === index;
			track.classList.toggle('product-info-guide__track--active', isActive);
			track.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});

		Array.prototype.forEach.call(players, function (player) {
			var isActive = player.getAttribute('data-info-guide-player') === index;
			player.classList.toggle('product-info-guide__player-item--active', isActive);
			if (isActive) {
				player.removeAttribute('hidden');
			} else {
				player.setAttribute('hidden', '');
				pauseMedia(player);
			}
		});
	}

	function onKeyTabs(event, tabs) {
		var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
		if (keys.indexOf(event.key) === -1) {
			return;
		}

		event.preventDefault();
		var list = Array.prototype.slice.call(tabs);
		var current = list.indexOf(event.currentTarget);
		if (current < 0) {
			return;
		}

		var next = current;
		if (event.key === 'ArrowRight') {
			next = (current + 1) % list.length;
		} else if (event.key === 'ArrowLeft') {
			next = (current - 1 + list.length) % list.length;
		} else if (event.key === 'Home') {
			next = 0;
		} else if (event.key === 'End') {
			next = list.length - 1;
		}

		list[next].focus();
		list[next].click();
	}

	function initSection(section) {
		var tabs = section.querySelectorAll('[data-info-guide-tab]');

		Array.prototype.forEach.call(tabs, function (tab) {
			tab.addEventListener('click', function () {
				activateTab(section, tab.getAttribute('data-info-guide-tab'));
			});
			tab.addEventListener('keydown', function (event) {
				onKeyTabs(event, tabs);
			});
		});

		Array.prototype.forEach.call(
			section.querySelectorAll('[data-info-guide-panel]'),
			function (panel) {
				Array.prototype.forEach.call(
					panel.querySelectorAll('[data-info-guide-track]'),
					function (track) {
						track.addEventListener('click', function () {
							activateTrack(
								panel,
								track.getAttribute('data-info-guide-track')
							);
						});
					}
				);
			}
		);
	}

	function init() {
		Array.prototype.forEach.call(
			document.querySelectorAll('[data-product-info-guide]'),
			initSection
		);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
