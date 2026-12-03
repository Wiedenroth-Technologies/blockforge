import metadata from './block.json';
import Edit from './edit';

export const name = metadata.name;
export const settings = {
	...metadata,
	edit: Edit,
	save: () => null,
};
