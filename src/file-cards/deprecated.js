import { createBlock } from '@wordpress/blocks';

function cardAttributes( item ) {
	return {
		id: item.id || 0,
		label: item.label || '',
		url: item.url || '',
		imageId: item.imageId || 0,
		imageUrl: item.imageUrl || '',
		filename: item.filename || '',
		mime: item.mime || '',
		filesize: item.filesize || 0,
	};
}

export default [
	{
		attributes: {
			items: { type: 'array', default: [] },
			columns: { type: 'number', default: 4 },
		},
		supports: {
			html: false,
			align: [ 'wide' ],
			spacing: { margin: true, padding: true },
			interactivity: true,
		},
		save: () => null,
		isEligible( attributes, innerBlocks ) {
			return (
				innerBlocks.length === 0 &&
				Array.isArray( attributes.items ) &&
				attributes.items.length > 0
			);
		},
		migrate( attributes ) {
			const items = Array.isArray( attributes.items ) ? attributes.items : [];
			return [
				{ columns: attributes.columns || 4 },
				items.map( ( item ) => createBlock( 'wt/file-card', cardAttributes( item ) ) ),
			];
		},
	},
];
