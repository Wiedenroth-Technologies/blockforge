import { __ } from '@wordpress/i18n';
import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';

const ICONS = [
	{ label: __( 'None', 'wiedenroth-technologies-blockforge' ), value: '' },
	{ label: __( 'Groups', 'wiedenroth-technologies-blockforge' ), value: 'groups' },
	{ label: __( 'Calendar', 'wiedenroth-technologies-blockforge' ), value: 'calendar' },
	{ label: __( 'Location', 'wiedenroth-technologies-blockforge' ), value: 'location' },
	{ label: __( 'Markup', 'wiedenroth-technologies-blockforge' ), value: 'awards' },
	{ label: __( 'Chart', 'wiedenroth-technologies-blockforge' ), value: 'chart-bar' },
];

export default function Edit( { attributes, setAttributes } ) {
	const { value, label, icon } = attributes;
	const blockProps = useBlockProps( { className: 'wtbf-stat' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Icon', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Icon', 'wiedenroth-technologies-blockforge' ) }
						value={ icon }
						options={ ICONS }
						onChange={ ( next ) => setAttributes( { icon: next } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ icon ? <span className={ `dashicons dashicons-${ icon } wtbf-stat__icon` } aria-hidden="true" /> : null }
				<dl className="wtbf-stat__data">
					<RichText
						tagName="dt"
						className="wtbf-stat__value"
						value={ value }
						onChange={ ( next ) => setAttributes( { value: next } ) }
						placeholder={ __( '500+', 'wiedenroth-technologies-blockforge' ) }
					/>
					<RichText
						tagName="dd"
						className="wtbf-stat__label"
						value={ label }
						onChange={ ( next ) => setAttributes( { label: next } ) }
						placeholder={ __( 'Members', 'wiedenroth-technologies-blockforge' ) }
					/>
				</dl>
			</div>
		</>
	);
}
