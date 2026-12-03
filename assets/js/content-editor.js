/**
 * Gutenberg: missing alt warnings and review/validity dates.
 */
(function (wp) {
	'use strict';

	if (!wp || !wp.element || !wp.i18n || !wp.data) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var _n = wp.i18n._n;
	var cfg = window.wtbfContent || {};
	var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
	var Notice = wp.components && wp.components.Notice;
	var TextControl = wp.components && wp.components.TextControl;

	function missingAlt(name, attrs) {
		attrs = attrs || {};
		if (name === 'core/image') {
			return !!(attrs.url || attrs.id) && !String(attrs.alt || '').trim();
		}
		if (name === 'core/cover') {
			return !!attrs.url && !String(attrs.alt || '').trim();
		}
		if (name === 'core/media-text') {
			return attrs.mediaType === 'image' && !!(attrs.mediaUrl || attrs.mediaId) && !String(attrs.mediaAlt || '').trim();
		}
		if (name === 'wt/team-member') {
			var images = Array.isArray(attrs.images) ? attrs.images : [];
			if (images.length) {
				return images.some(function (image) {
					return image && !!(image.url || image.id) && !String(image.alt || '').trim();
				});
			}
			return !!attrs.imageUrl && !String(attrs.imageAlt || '').trim();
		}
		return false;
	}

	function walkMissing(blocks, acc) {
		(blocks || []).forEach(function (block) {
			if (!block) {
				return;
			}
			if (missingAlt(block.name, block.attributes)) {
				acc.push(block);
			}
			if (block.innerBlocks && block.innerBlocks.length) {
				walkMissing(block.innerBlocks, acc);
			}
		});
		return acc;
	}

	if (cfg.altWarnings && wp.hooks && InspectorControls && Notice) {
		wp.hooks.addFilter(
			'editor.BlockEdit',
			'wt-blockforge/alt-notice',
			function (BlockEdit) {
				return function (props) {
					var show = missingAlt(props.name, props.attributes);
					return el(
						Fragment,
						null,
						el(BlockEdit, props),
						show
							? el(
									InspectorControls,
									null,
									el(
										Notice,
										{
											className: 'wtbf-editor-alt-notice',
											status: 'warning',
											isDismissible: false,
										},
										__('Kein Alternativtext. Nur leer lassen, wenn das Bild rein dekorativ ist.', 'wiedenroth-technologies-blockforge')
									)
								)
							: null
					);
				};
			}
		);
	}

	var PluginDocumentSettingPanel =
		(wp.editor && wp.editor.PluginDocumentSettingPanel) ||
		(wp.editPost && wp.editPost.PluginDocumentSettingPanel);

	if (!wp.plugins || !PluginDocumentSettingPanel) {
		return;
	}

	function AltSummary() {
		var count = wp.data.useSelect(function (select) {
			var list = select('core/block-editor').getBlocks();
			return walkMissing(list, []).length;
		}, []);

		if (!count) {
			return el('p', null, __('Alle gesetzten Bilder haben einen Alternativtext – oder sind als Schmuck leer.', 'wiedenroth-technologies-blockforge'));
		}

		return el(
			Notice,
			{ status: 'warning', isDismissible: false },
			sprintf(
				_n(
					'%d Bild ohne Alternativtext. Leer lassen nur bei rein dekorativen Bildern.',
					'%d Bilder ohne Alternativtext. Leer lassen nur bei rein dekorativen Bildern.',
					count,
					'wiedenroth-technologies-blockforge'
				),
				count
			)
		);
	}

	function ValidityFields() {
		var meta = wp.data.useSelect(function (select) {
			return select('core/editor').getEditedPostAttribute('meta') || {};
		}, []);
		var editPost = wp.data.useDispatch('core/editor').editPost;

		function setMeta(key, value) {
			var next = {};
			Object.keys(meta).forEach(function (k) {
				next[k] = meta[k];
			});
			next[key] = value;
			editPost({ meta: next });
		}

		return el(
			Fragment,
			null,
			el(TextControl, {
				type: 'date',
				label: __('Zuletzt geprüft', 'wiedenroth-technologies-blockforge'),
				value: meta.wtbf_reviewed_at || '',
				onChange: function (value) {
					setMeta('wtbf_reviewed_at', value);
				},
				help: __('Erscheint am Ende der Seite als „Stand“. Leer = nicht anzeigen.', 'wiedenroth-technologies-blockforge'),
			}),
			el(TextControl, {
				type: 'date',
				label: __('Gültig bis', 'wiedenroth-technologies-blockforge'),
				value: meta.wtbf_valid_until || '',
				onChange: function (value) {
					setMeta('wtbf_valid_until', value);
				},
				help: __('Optional. Nach diesem Tag erscheint ein Hinweis, dass der Inhalt veraltet sein kann.', 'wiedenroth-technologies-blockforge'),
			})
		);
	}

	function ContentPanel() {
		var postType = wp.data.useSelect(function (select) {
			var editor = select('core/editor');
			if (!editor || typeof editor.getCurrentPostType !== 'function') {
				return '';
			}
			return editor.getCurrentPostType() || '';
		}, []);
		var isContentPost = postType && postType !== 'wp_template' && postType !== 'wp_template_part' && postType !== 'wp_block';
		var children = [];
		if (cfg.altWarnings && Notice) {
			children.push(el(AltSummary, { key: 'alt' }));
		}
		if (cfg.validity && isContentPost) {
			children.push(el(ValidityFields, { key: 'dates' }));
		}
		if (!children.length) {
			return null;
		}
		return el(
			PluginDocumentSettingPanel,
			{
				name: 'wtbf-content',
				title: __('BlockForge', 'wiedenroth-technologies-blockforge'),
				className: 'wtbf-content-panel',
			},
			children
		);
	}

	wp.plugins.registerPlugin('wt-blockforge-content', {
		render: ContentPanel,
		icon: 'info-outline',
	});
})(window.wp);
