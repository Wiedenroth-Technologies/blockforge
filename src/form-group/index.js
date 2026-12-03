import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';
import save from './save';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save,
	__experimentalLabel( attributes ) {
		return attributes.label || __( 'Gruppe', 'wiedenroth-technologies-blockforge' );
	},
};
