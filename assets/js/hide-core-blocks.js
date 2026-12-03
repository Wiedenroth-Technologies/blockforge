/**
 * Hide selected core blocks and inserter variations.
 */
(function () {
	'use strict';

	var data = window.wtbfHiddenCore || {};
	var names = data.names || [];
	var variations = data.variations || {};
	var allowedVariations = data.allowedVariations || {};
	if (
		(!names.length && !Object.keys(variations).length) ||
		!window.wp ||
		!wp.domReady ||
		!wp.blocks
	) {
		return;
	}

	function hide() {
		names.forEach(function (name) {
			if (wp.blocks.getBlockType(name)) {
				wp.blocks.unregisterBlockType(name);
			}
		});

		if (!wp.blocks.unregisterBlockVariation) {
			return;
		}

		Object.keys(variations).forEach(function (block) {
			if (!wp.blocks.getBlockType(block)) {
				return;
			}
			(variations[block] || []).forEach(function (variation) {
				try {
					wp.blocks.unregisterBlockVariation(block, variation);
				} catch (e) {
					// Variation may already be gone or not yet registered.
				}
			});
		});

		if (!wp.blocks.getBlockVariations) {
			return;
		}

		Object.keys(allowedVariations).forEach(function (block) {
			if (!wp.blocks.getBlockType(block)) {
				return;
			}
			var allowed = allowedVariations[block] || [];
			var registered = wp.blocks.getBlockVariations(block) || [];
			registered.forEach(function (variation) {
				if (!variation || !variation.name || allowed.indexOf(variation.name) !== -1) {
					return;
				}
				try {
					wp.blocks.unregisterBlockVariation(block, variation.name);
				} catch (e) {
					// Variation may already be gone.
				}
			});
		});
	}

	wp.domReady(function () {
		hide();
		setTimeout(hide, 0);
		setTimeout(hide, 200);
	});
})();
