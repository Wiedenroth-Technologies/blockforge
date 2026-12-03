import { InnerBlocks, RichText, useBlockProps } from '@wordpress/block-editor';

export default function save( { attributes } ) {
	const { title, panelId } = attributes;
	const id = panelId || 'wtbf-panel';
	const triggerId = `${ id }-trigger`;
	const blockProps = useBlockProps.save( { className: 'wtbf-accordion-item' } );

	return (
		<div { ...blockProps }>
			<h3 className="wtbf-accordion__heading">
				<button
					type="button"
					id={ triggerId }
					className="wtbf-accordion__trigger"
					aria-expanded="true"
					aria-controls={ id }
				>
					<RichText.Content value={ title } />
				</button>
			</h3>
			<div
				id={ id }
				className="wtbf-accordion__panel"
				role="region"
				aria-labelledby={ triggerId }
			>
				<InnerBlocks.Content />
			</div>
		</div>
	);
}
