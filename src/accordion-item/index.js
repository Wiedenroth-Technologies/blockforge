import metadata from './block.json';
import Edit from './edit';
import save from './save';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save,
};
