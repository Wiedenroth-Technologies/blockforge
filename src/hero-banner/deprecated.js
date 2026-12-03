import { createBlock } from '@wordpress/blocks';

const legacyAttributes = {
	align: { type: 'string', default: 'full' },
	layout: { type: 'string', default: 'poster' },
	imageId: { type: 'number' },
	imageUrl: { type: 'string', default: '' },
	imageAlt: { type: 'string', default: '' },
	imageWidth: { type: 'number' },
	imageHeight: { type: 'number' },
	url: { type: 'string', default: '' },
	label: { type: 'string', default: 'Highlight' },
	slides: { type: 'array', default: [] },
};

function slideAttributes( slide ) {
	return {
		layout: slide.layout === 'full' ? 'full' : 'poster',
		imageId: slide.imageId || 0,
		imageUrl: slide.imageUrl || '',
		imageAlt: slide.imageAlt || '',
		imageWidth: slide.imageWidth,
		imageHeight: slide.imageHeight,
		url: slide.url || '',
		tag: slide.tag || '',
		kicker: slide.kicker || '',
		title: slide.title || '',
		text: slide.text || '',
		cta: slide.cta || '',
	};
}

function slidesFrom( attributes ) {
	if ( Array.isArray( attributes.slides ) && attributes.slides.length ) {
		return attributes.slides;
	}

	if ( attributes.imageId || attributes.imageUrl ) {
		return [ attributes ];
	}

	return [];
}

export default [
	{
		attributes: legacyAttributes,
		supports: {
			html: false,
			align: [ 'wide', 'full' ],
			spacing: { margin: true },
			interactivity: true,
		},
		save: () => null,
		isEligible( attributes, innerBlocks ) {
			return (
				innerBlocks.length === 0 &&
				( ( Array.isArray( attributes.slides ) && attributes.slides.length > 0 ) ||
					!! attributes.imageId ||
					!! attributes.imageUrl )
			);
		},
		migrate( attributes ) {
			return [
				{
					align: attributes.align || 'full',
					label: attributes.label || 'Highlight',
				},
				slidesFrom( attributes ).map( ( slide ) =>
					createBlock( 'wt/hero-slide', slideAttributes( slide ) )
				),
			];
		},
	},
];
