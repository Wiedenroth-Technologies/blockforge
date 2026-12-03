import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import ItemAppender from '../item-appender';

const TEMPLATE = [ [ 'wt/hero-slide', { layout: 'poster' } ] ];

function HeroAppender() {
	return (
		<ItemAppender
			blockName="wt/hero-slide"
			label={ __( '+ Folie hinzufügen', 'wiedenroth-technologies-blockforge' ) }
			attributes={ { layout: 'full' } }
		/>
	);
}

export default function Edit( { attributes, setAttributes, clientId } ) {
	const slides = useSelect(
		( select ) => select( 'core/block-editor' ).getBlocks( clientId ),
		[ clientId ]
	);
	const isCarousel = slides.length > 1;
	const hasFull = slides.some( ( block ) => block.attributes?.layout === 'full' );
	const blockProps = useBlockProps( {
		className: `feature-banner${ isCarousel ? '' : ' feature-banner--single' }${ hasFull ? ' feature-banner--bleed' : '' }`,
		'aria-label': attributes.label || __( 'Highlight', 'wiedenroth-technologies-blockforge' ),
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'feature-banner-slides' },
		{
			allowedBlocks: [ 'wt/hero-slide' ],
			template: TEMPLATE,
			orientation: 'vertical',
			renderAppender: false,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Banner', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Beschriftung', 'wiedenroth-technologies-blockforge' ) }
						value={ attributes.label }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						help={ __( 'Für Screenreader, zum Beispiel „Highlight“.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div className="feature-banner-frame">
					<div { ...innerBlocksProps } />
				</div>
				{ /* Außerhalb von overflow:hidden, damit „+ Folie“ auf dem blauen Banner sichtbar bleibt */ }
				<HeroAppender />
			</section>
		</>
	);
}
