import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';
import { statsBlockProps } from './columns';

export default function save( { attributes } ) {
	const blockProps = useBlockProps.save( statsBlockProps( attributes ) );

	return (
		<div { ...blockProps }>
			<InnerBlocks.Content />
		</div>
	);
}
