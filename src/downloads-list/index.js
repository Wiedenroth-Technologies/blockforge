import metadata from './block.json';
import Edit from './edit';
import save from './save';
import deprecated from './deprecated';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save,
	deprecated,
};
