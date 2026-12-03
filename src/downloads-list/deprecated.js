import { createBlock } from '@wordpress/blocks';

function itemAttributes( item ) {
	return {
		id: item.id || 0,
		label: item.label || '',
		description: item.description || '',
		filename: item.filename || '',
		mime: item.mime || '',
		filesize: item.filesize || 0,
		url: item.url || '',
	};
}

export default [
	{
		attributes: {
			items: { type: 'array', default: [] },
			columns: { type: 'number', default: 1 },
			surface: { type: 'string', default: 'navy' },
		},
		supports: {
			html: false,
			align: [ 'wide' ],
			color: {
				background: false,
				text: true,
				link: true,
			},
			spacing: {
				margin: true,
				padding: true,
			},
			typography: {
				fontSize: true,
				lineHeight: true,
			},
			interactivity: {
				clientNavigation: true,
			},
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
				{
					columns: attributes.columns || 1,
					surface: attributes.surface || 'navy',
				},
				items.map( ( item ) => createBlock( 'wt/download-item', itemAttributes( item ) ) ),
			];
		},
	},
];
