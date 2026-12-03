import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, ToggleControl } from '@wordpress/components';
import ItemAppender from '../item-appender';

const TEMPLATE = [
	[ 'wt/link-card', { icon: 'news' } ],
	[ 'wt/link-card', { icon: 'mail' } ],
	[ 'wt/link-card', { icon: 'book' } ],
];

function LinkCardsAppender() {
	return (
		<ItemAppender
			blockName="wt/link-card"
			label={ __( '+ Karte hinzufügen', 'wiedenroth-technologies-blockforge' ) }
			attributes={ { icon: 'link', headline: '', text: '', url: '' } }
		/>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const cols = Math.min( 4, Math.max( 1, Number( attributes.columns ) || 3 ) );
	const showIcons = false !== attributes.showIcons;
	const blockProps = useBlockProps( {
		className: 'wtbf-link-cards' + ( showIcons ? '' : ' wtbf-link-cards--plain' ),
		style: { '--wtbf-cols': String( cols ) },
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wtbf-link-cards__list' },
		{
			allowedBlocks: [ 'wt/link-card' ],
			template: TEMPLATE,
			orientation: 'horizontal',
			renderAppender: LinkCardsAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<RangeControl
						label={ __( 'Karten pro Zeile', 'wiedenroth-technologies-blockforge' ) }
						value={ cols }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 4 }
						help={ __( 'Auf schmalen Screens wird automatisch eine Spalte genutzt.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<ToggleControl
						label={ __( 'Icons anzeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ showIcons }
						onChange={ ( value ) => setAttributes( { showIcons: value } ) }
						help={ __( 'Aus: nur Titel und Text, wie die ESC-Jahrgänge.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<nav { ...blockProps }>
				<div { ...innerBlocksProps } />
			</nav>
		</>
	);
}
