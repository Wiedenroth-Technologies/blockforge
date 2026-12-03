import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save: () => null,
	__experimentalLabel( attributes ) {
		return attributes.headline || __( 'Link Card', 'wiedenroth-technologies-blockforge' );
	},
};
