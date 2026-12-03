import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl } from '@wordpress/components';
import ItemAppender from '../item-appender';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';
import { statsBlockProps, statsColumns, statsLayout } from './columns';

const TEMPLATE = [
	[ 'wt/stat-item', { value: '500+', label: '' } ],
	[ 'wt/stat-item', { value: '20', label: '' } ],
];

function StatsAppender() {
	return (
		<ItemAppender
			blockName="wt/stat-item"
			label={ __( '+ Kennzahl hinzufügen', 'wiedenroth-technologies-blockforge' ) }
			attributes={ { value: '', label: '' } }
		/>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { surface } = attributes;
	const columns = statsColumns( attributes );
	const layout = statsLayout( columns );
	const blockProps = useBlockProps(
		statsBlockProps( attributes, { className: surfaceClass( surface ) } )
	);
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: [ 'wt/stat-item' ],
		template: TEMPLATE,
		orientation: layout === 'stack' ? 'vertical' : 'horizontal',
		renderAppender: StatsAppender,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Hintergrund', 'wiedenroth-technologies-blockforge' ) }
						value={ surface || 'navy' }
						options={ SURFACE_OPTIONS }
						onChange={ ( value ) => setAttributes( { surface: value } ) }
					/>
					<RangeControl
						label={ __( 'Maximal pro Zeile', 'wiedenroth-technologies-blockforge' ) }
						value={ columns }
						min={ 1 }
						max={ 6 }
						onChange={ ( value ) => {
							const next = value || 3;
							setAttributes( {
								columns: next,
								layout: statsLayout( next ),
							} );
						} }
						help={ __( 'Auf schmalen Screens werden automatisch weniger Spalten genutzt.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...innerBlocksProps } />
		</>
	);
}
