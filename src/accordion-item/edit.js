import { __ } from '@wordpress/i18n';
import { InnerBlocks, InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { useEffect } from '@wordpress/element';
import { useInstanceId } from '@wordpress/compose';
import { InserterAppender } from '../item-appender';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

function AccordionItemAppender() {
	return <InserterAppender label={ __( '+ Block hinzufügen', 'wiedenroth-technologies-blockforge' ) } />;
}

export default function Edit( { attributes, setAttributes } ) {
	const { title, panelId, surface } = attributes;
	const instanceId = useInstanceId( Edit, 'wtbf-panel' );
	const triggerId = panelId ? `${ panelId }-trigger` : `${ instanceId }-trigger`;

	useEffect( () => {
		if ( ! panelId ) {
			setAttributes( { panelId: instanceId } );
		}
	}, [ instanceId, panelId, setAttributes ] );

	const blockProps = useBlockProps( {
		className: `wtbf-accordion-item ${ surfaceClass( surface ) }`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Hintergrund', 'wiedenroth-technologies-blockforge' ) }
						value={ surface || 'navy' }
						options={ SURFACE_OPTIONS }
						onChange={ ( value ) => setAttributes( { surface: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<RichText
					tagName="h3"
					className="wtbf-accordion__title"
					value={ title }
					onChange={ ( value ) => setAttributes( { title: value } ) }
					placeholder={ __( 'Frage oder Titel', 'wiedenroth-technologies-blockforge' ) }
				/>
				<div className="wtbf-accordion__panel" id={ panelId || instanceId } aria-labelledby={ triggerId }>
					<InnerBlocks template={ [ [ 'core/paragraph' ] ] } renderAppender={ AccordionItemAppender } />
				</div>
			</div>
		</>
	);
}
