import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save: () => null,
	__experimentalLabel( attributes ) {
		return attributes.label || attributes.filename || __( 'Download', 'wiedenroth-technologies-blockforge' );
	},
};
