import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save: () => null,
	__experimentalLabel( attributes ) {
		if ( attributes.title ) {
			return attributes.title;
		}
		if ( attributes.imageAlt ) {
			return attributes.imageAlt;
		}
		return attributes.layout === 'full'
			? __( 'Photo banner', 'wiedenroth-technologies-blockforge' )
			: __( 'Announcement', 'wiedenroth-technologies-blockforge' );
	},
};
