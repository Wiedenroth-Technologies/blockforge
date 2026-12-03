/**
 * Gutenberg: dark-scheme media, caption alignment, gallery crop anchor.
 */
(function (wp) {
	'use strict';

	if (
		!wp ||
		!wp.hooks ||
		!wp.element ||
		!wp.i18n ||
		!wp.blockEditor ||
		!wp.components ||
		!wp.data ||
		!wp.data.useSelect ||
		!wp.data.useDispatch
	) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var AlignmentControl = wp.blockEditor.AlignmentControl;
	var PanelBody = wp.components.PanelBody;
	var Button = wp.components.Button;
	var BaseControl = wp.components.BaseControl;
	var ToggleControl = wp.components.ToggleControl;
	var ToggleGroupControl =
		wp.components.ToggleGroupControl || wp.components.__experimentalToggleGroupControl;
	var ToggleGroupControlOption =
		wp.components.ToggleGroupControlOption ||
		wp.components.__experimentalToggleGroupControlOption;
	var useEffect = wp.element.useEffect;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;

	function captionAlignValue(attrs) {
		var align = attrs && attrs.captionAlign ? String(attrs.captionAlign) : 'left';
		if (['left', 'center', 'right'].indexOf(align) === -1) {
			return 'left';
		}
		return align;
	}

	function cropAnchorValue(attrs) {
		var anchor = attrs && attrs.cropAnchor ? String(attrs.cropAnchor) : 'center';
		if (['top', 'center', 'bottom'].indexOf(anchor) === -1) {
			return 'center';
		}
		return anchor;
	}

	function fixedGalleryAspect(aspect) {
		var value = aspect ? String(aspect).trim() : '';
		if (!value || value === 'auto') {
			return '';
		}
		if (value === '1') {
			return '1 / 1';
		}
		if (value.indexOf('/') === -1) {
			return '';
		}
		return value.replace(/\s*\/\s*/, ' / ');
	}

	function galleryAspectForPreview(attrs) {
		if (!attrs) {
			return '';
		}
		var stored = attrs.aspectRatio ? String(attrs.aspectRatio).trim() : '';
		if (stored) {
			return fixedGalleryAspect(stored);
		}
		if (attrs.rowCrop === 'ratio') {
			var guests =
				attrs.className && String(attrs.className).indexOf('ecg-photos-guests') !== -1;
			return guests ? '3 / 4' : '4 / 3';
		}
		return '';
	}

	function applyGalleryAspectPreview(clientId, fixed) {
		if (!clientId) {
			return;
		}
		var frame = document.querySelector('iframe[name="editor-canvas"]');
		var doc = frame && frame.contentDocument ? frame.contentDocument : document;
		var root = doc.querySelector('[data-block="' + clientId + '"]');
		if (!root) {
			return;
		}
		var gallery = root.querySelector('.wp-block-gallery') || root;
		gallery.removeAttribute('data-ecg-row-crop');
		if (fixed) {
			gallery.setAttribute('data-ecg-aspect', fixed);
		} else {
			gallery.removeAttribute('data-ecg-aspect');
		}
		var imgs = gallery.querySelectorAll('.wp-block-image img');
		var i;
		for (i = 0; i < imgs.length; i++) {
			if (fixed) {
				imgs[i].style.setProperty('--ecg-row-aspect', fixed);
				imgs[i].style.aspectRatio = fixed;
				continue;
			}
			imgs[i].style.removeProperty('--ecg-row-aspect');
			var w = parseFloat(imgs[i].getAttribute('width')) || 0;
			var h = parseFloat(imgs[i].getAttribute('height')) || 0;
			imgs[i].style.aspectRatio = w > 0 && h > 0 ? w + ' / ' + h : '';
		}
	}

	function focalForAnchor(anchor) {
		if (anchor === 'top') {
			return { x: 0.5, y: 0 };
		}
		if (anchor === 'bottom') {
			return { x: 0.5, y: 1 };
		}
		return { x: 0.5, y: 0.5 };
	}

	function imageLightboxEnabled(attrs) {
		var lightbox = attrs && attrs.lightbox;
		if (lightbox && lightbox.enabled === false) {
			return false;
		}
		return true;
	}

	function galleryLightboxEnabled(innerBlocks) {
		var blocks = innerBlocks || [];
		var images = 0;
		var on = 0;
		var i;
		var block;
		for (i = 0; i < blocks.length; i++) {
			block = blocks[i];
			if (!block || block.name !== 'core/image') {
				continue;
			}
			images += 1;
			if (imageLightboxEnabled(block.attributes)) {
				on += 1;
			}
		}
		if (images < 1) {
			return true;
		}
		return on * 2 >= images;
	}

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'wt-blockforge/image-scheme-attrs',
		function (settings, name) {
			if (name === 'core/gallery' && settings.attributes) {
				settings.attributes = Object.assign({}, settings.attributes, {
					rowCrop: { type: 'string', default: '' },
				});
				if (settings.attributes.linkTo) {
					settings.attributes = Object.assign({}, settings.attributes, {
						linkTo: Object.assign({}, settings.attributes.linkTo, {
							default: 'lightbox',
						}),
					});
				}
				return settings;
			}

			if (name !== 'core/image') {
				return settings;
			}

			settings.attributes = Object.assign({}, settings.attributes, {
				darkId: { type: 'number', default: 0 },
				darkUrl: { type: 'string', default: '' },
				captionAlign: { type: 'string', default: 'left' },
				cropAnchor: { type: 'string' },
			});

			return settings;
		}
	);

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'wt-blockforge/image-scheme',
		function (BlockEdit) {
			return function (props) {
				var editorState = useSelect
					? useSelect(
							function (select) {
								var state = { galleryInner: [], fixedAspect: '' };
								if (props.name === 'core/gallery') {
									state.galleryInner = select('core/block-editor').getBlocks(
										props.clientId
									);
								}
								if (props.name === 'core/image') {
									var parents = select(
										'core/block-editor'
									).getBlockParentsByBlockName(props.clientId, 'core/gallery');
									if (parents && parents.length) {
										var gallery = select('core/block-editor').getBlock(
											parents[parents.length - 1]
										);
										state.fixedAspect = galleryAspectForPreview(
											gallery && gallery.attributes
										);
									}
								}
								return state;
							},
							[
								props.name,
								props.clientId,
								props.attributes && props.attributes.aspectRatio,
								props.attributes && props.attributes.rowCrop,
							]
					  )
					: { galleryInner: [], fixedAspect: '' };
				var galleryInner = editorState.galleryInner || [];
				var fixedAspect = editorState.fixedAspect || '';
				var dispatch = useDispatch ? useDispatch('core/block-editor') : null;
				var galleryAspect = galleryAspectForPreview(props.attributes);
				if (useEffect) {
					useEffect(
						function () {
							if (props.name !== 'core/gallery') {
								return;
							}
							applyGalleryAspectPreview(props.clientId, galleryAspect);
						},
						[props.name, props.clientId, galleryAspect, galleryInner]
					);
				}

				if (props.name === 'core/gallery') {
					var galleryOn = galleryLightboxEnabled(galleryInner);
					return el(
						Fragment,
						null,
						el(BlockEdit, props),
						InspectorControls
							? el(
									InspectorControls,
									{ group: 'settings' },
									el(
										PanelBody,
										{
											title: __('Vergrößerung', 'wiedenroth-technologies-blockforge'),
											initialOpen: false,
										},
										el(ToggleControl, {
											label: __('Beim Klick vergrößern', 'wiedenroth-technologies-blockforge'),
											help: __(
												'Foto in Originalgröße, maximal so groß wie der Bildschirm. Standard: an.',
												'wiedenroth-technologies-blockforge'
											),
											checked: galleryOn,
											onChange: function (next) {
												var i;
												var block;
												if (!dispatch || !dispatch.updateBlockAttributes) {
													return;
												}
												props.setAttributes({
													linkTo: next ? 'lightbox' : 'none',
												});
												for (i = 0; i < galleryInner.length; i++) {
													block = galleryInner[i];
													if (!block || block.name !== 'core/image') {
														continue;
													}
													dispatch.updateBlockAttributes(block.clientId, {
														lightbox: { enabled: !!next },
														href: undefined,
														linkDestination: 'none',
													});
												}
											},
										})
									)
							  )
							: null
					);
				}

				if (props.name !== 'core/image') {
					return el(BlockEdit, props);
				}

				var attrs = props.attributes || {};
				var darkUrl = attrs.darkUrl || '';
				var hasImage = !!(attrs.url || attrs.id);
				var captionAlign = captionAlignValue(attrs);
				var cropAnchor = cropAnchorValue(attrs);
				var showCrop = !!(hasImage && fixedAspect);
				var cropOptions = [
					{ value: 'top', label: __('Oben', 'wiedenroth-technologies-blockforge') },
					{ value: 'center', label: __('Mitte', 'wiedenroth-technologies-blockforge') },
					{ value: 'bottom', label: __('Unten', 'wiedenroth-technologies-blockforge') },
				];

				function setCropAnchor(next) {
					var value = next || 'center';
					props.setAttributes({
						cropAnchor: value,
						focalPoint: focalForAnchor(value),
					});
				}

				return el(
					Fragment,
					null,
					el(BlockEdit, props),
					hasImage && InspectorControls
						? el(
								InspectorControls,
								{ group: 'settings' },
								showCrop
									? el(
											PanelBody,
											{
												title: __('Bildausschnitt', 'wiedenroth-technologies-blockforge'),
												initialOpen: true,
											},
											ToggleGroupControl
												? el(
														ToggleGroupControl,
														{
															label: __(
																'Sichtbarer Bereich',
																'wiedenroth-technologies-blockforge'
															),
															help: __(
																'Welcher Teil des Fotos sichtbar bleibt, wenn die Galerie ein festes Seitenverhältnis hat.',
																'wiedenroth-technologies-blockforge'
															),
															value: cropAnchor,
															onChange: setCropAnchor,
															isBlock: true,
															__next40pxDefaultSize: true,
															__nextHasNoMarginBottom: true,
														},
														cropOptions.map(function (option) {
															return el(ToggleGroupControlOption, {
																key: option.value,
																value: option.value,
																label: option.label,
															});
														})
												  )
												: el(
														BaseControl,
														{
															label: __(
																'Sichtbarer Bereich',
																'wiedenroth-technologies-blockforge'
															),
															help: __(
																'Welcher Teil des Fotos sichtbar bleibt, wenn die Galerie ein festes Seitenverhältnis hat.',
																'wiedenroth-technologies-blockforge'
															),
														},
														el(
															'div',
															{
																className:
																	'wtbf-crop-anchor__buttons',
															},
															cropOptions.map(function (option) {
																return el(
																	Button,
																	{
																		key: option.value,
																		variant:
																			cropAnchor ===
																			option.value
																				? 'primary'
																				: 'secondary',
																		onClick: function () {
																			setCropAnchor(
																				option.value
																			);
																		},
																	},
																	option.label
																);
															})
														)
												  )
									  )
									: null,
								el(
									PanelBody,
									{
										title: __('Beschriftung', 'wiedenroth-technologies-blockforge'),
										initialOpen: false,
									},
									el(
										BaseControl,
										{
											label: __('Ausrichtung', 'wiedenroth-technologies-blockforge'),
											help: __(
												'Text unter dem Bild. Standard: links.',
												'wiedenroth-technologies-blockforge'
											),
											className: 'wtbf-caption-align',
										},
										AlignmentControl
											? el(AlignmentControl, {
													value: captionAlign,
													onChange: function (next) {
														props.setAttributes({
															captionAlign: next || 'left',
														});
													},
											  })
											: null
									)
								),
								el(
									PanelBody,
									{
										title: __('Dunkles Design', 'wiedenroth-technologies-blockforge'),
										initialOpen: !!darkUrl,
									},
									el(
										'p',
										{ className: 'components-base-control__help' },
										__(
											'Zweites Bild aus der Mediathek für die dunkle Darstellung — analog zu den Footer-Logos. Ohne Auswahl bleibt das Hauptbild in beiden Designs.',
											'wiedenroth-technologies-blockforge'
										)
									),
									darkUrl
										? el('img', {
												className: 'wtbf-scheme-picker__preview',
												src: darkUrl,
												alt: '',
										  })
										: null,
									el(
										'div',
										{ className: 'wtbf-scheme-picker__actions' },
										el(
											MediaUploadCheck,
											null,
											el(MediaUpload, {
												onSelect: function (media) {
													props.setAttributes({
														darkId: media.id || 0,
														darkUrl: media.url || '',
													});
												},
												allowedTypes: ['image'],
												value: attrs.darkId || 0,
												render: function (obj) {
													return el(
														Button,
														{
															variant: 'secondary',
															onClick: obj.open,
														},
														darkUrl
															? __('Bild ersetzen', 'wiedenroth-technologies-blockforge')
															: __('Bild wählen', 'wiedenroth-technologies-blockforge')
													);
												},
											})
										),
										darkUrl
											? el(
													Button,
													{
														variant: 'tertiary',
														isDestructive: true,
														onClick: function () {
															props.setAttributes({
																darkId: 0,
																darkUrl: '',
															});
														},
													},
													__('Entfernen', 'wiedenroth-technologies-blockforge')
											  )
											: null
									)
								)
						  )
						: null
				);
			};
		}
	);

	wp.hooks.addFilter(
		'editor.BlockListBlock',
		'wt-blockforge/image-caption-align-class',
		function (BlockListBlock) {
			return function (props) {
				if (props.name === 'core/gallery') {
					var fixed = galleryAspectForPreview(props.attributes);
					var wrapperProps = Object.assign({}, props.wrapperProps);
					if (fixed) {
						wrapperProps['data-ecg-aspect'] = fixed;
					}
					return el(
						BlockListBlock,
						Object.assign({}, props, { wrapperProps: wrapperProps })
					);
				}

				if (props.name !== 'core/image') {
					return el(BlockListBlock, props);
				}

				var align = captionAlignValue(props.attributes);
				var crop = cropAnchorValue(props.attributes);
				var wrapperProps = Object.assign({}, props.wrapperProps);
				var extra = ['has-caption-align-' + align];
				if (crop === 'top' || crop === 'bottom') {
					extra.push('has-crop-anchor-' + crop);
				}
				wrapperProps.className = [wrapperProps.className]
					.concat(extra)
					.filter(Boolean)
					.join(' ');

				return el(
					BlockListBlock,
					Object.assign({}, props, { wrapperProps: wrapperProps })
				);
			};
		}
	);
})(window.wp);
