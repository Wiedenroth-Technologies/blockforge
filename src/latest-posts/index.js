import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import Edit from './edit';

export const name = metadata.name;
export const settings = {
	...metadata,
	title: __( 'Latest posts', 'wiedenroth-technologies-blockforge' ),
	edit: Edit,
	save: () => null,
	__experimentalLabel: () => __( 'Latest posts', 'wiedenroth-technologies-blockforge' ),
};
