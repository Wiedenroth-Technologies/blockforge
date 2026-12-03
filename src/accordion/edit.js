import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockEditContext, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import ItemAppender from '../item-appender';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

const TEMPLATE = [
	[ 'wt/accordion-item', { title: '' } ],
	[ 'wt/accordion-item', { title: '' } ],
];

function AccordionAppender() {
	const { clientId } = useBlockEditContext();
	const surface = useSelect(
		( select ) => select( 'core/block-editor' ).getBlockAttributes( clientId )?.surface || 'navy',
		[ clientId ]
	);

	return (
		<ItemAppender
			blockName="wt/accordion-item"
			label={ __( '+ Eintrag hinzufügen', 'wiedenroth-technologies-blockforge' ) }
			attributes={ { title: '', surface } }
		/>
	);
}

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { surface } = attributes;
	const innerIds = useSelect( ( select ) => select( 'core/block-editor' ).getBlockOrder( clientId ), [ clientId ] );
	const { updateBlockAttributes } = useDispatch( 'core/block-editor' );
	const blockProps = useBlockProps( { className: `wtbf-accordion ${ surfaceClass( surface ) }` } );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: [ 'wt/accordion-item' ],
		template: TEMPLATE,
		renderAppender: AccordionAppender,
	} );

	function setSurface( value ) {
		setAttributes( { surface: value } );
		innerIds.forEach( ( id ) => updateBlockAttributes( id, { surface: value } ) );
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Hintergrund', 'wiedenroth-technologies-blockforge' ) }
						value={ surface || 'navy' }
						options={ SURFACE_OPTIONS }
						onChange={ setSurface }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...innerBlocksProps } />
		</>
	);
}
