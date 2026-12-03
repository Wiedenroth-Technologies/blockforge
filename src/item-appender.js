import { createBlock } from '@wordpress/blocks';
import { Inserter, useBlockEditContext } from '@wordpress/block-editor';
import { useDispatch } from '@wordpress/data';

export default function ItemAppender( { blockName, label, attributes = {} } ) {
	const { clientId } = useBlockEditContext();
	const { insertBlock } = useDispatch( 'core/block-editor' );

	return (
		<button
			type="button"
			className="wtbf-editor-add"
			onClick={ () => insertBlock( createBlock( blockName, attributes ), undefined, clientId ) }
		>
			{ label }
		</button>
	);
}

export function InserterAppender( { label } ) {
	const { clientId } = useBlockEditContext();

	return (
		<Inserter
			rootClientId={ clientId }
			isAppender
			renderToggle={ ( { onToggle, disabled } ) => (
				<button type="button" className="wtbf-editor-add" onClick={ onToggle } disabled={ disabled }>
					{ label }
				</button>
			) }
		/>
	);
}
