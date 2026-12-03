import { __ } from '@wordpress/i18n';
import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import LinkField from '../link-field';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

const ICONS = [
	{ label: __( 'None', 'wiedenroth-technologies-blockforge' ), value: '' },
	{ label: __( 'Megaphone', 'wiedenroth-technologies-blockforge' ), value: 'megaphone' },
	{ label: __( 'Info', 'wiedenroth-technologies-blockforge' ), value: 'info' },
	{ label: __( 'Warning', 'wiedenroth-technologies-blockforge' ), value: 'warning' },
	{ label: __( 'Calendar', 'wiedenroth-technologies-blockforge' ), value: 'calendar' },
	{ label: __( 'Flag', 'wiedenroth-technologies-blockforge' ), value: 'flag' },
	{ label: __( 'Star', 'wiedenroth-technologies-blockforge' ), value: 'star-filled' },
];

const VARIANT_KICKER = {
	info: __( 'Notice', 'wiedenroth-technologies-blockforge' ),
	warning: __( 'Warning', 'wiedenroth-technologies-blockforge' ),
	success: __( 'Success', 'wiedenroth-technologies-blockforge' ),
};

export default function Edit( { attributes, setAttributes } ) {
	const { icon, kicker, title, text, buttonText, buttonUrl, showButton, variant, surface } = attributes;

	const blockProps = useBlockProps( {
		className: `wtbf-cta wtbf-cta--${ variant } ${ surfaceClass( surface ) }`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Background', 'wiedenroth-technologies-blockforge' ) }
						value={ surface || 'navy' }
						options={ SURFACE_OPTIONS }
						onChange={ ( value ) => setAttributes( { surface: value } ) }
					/>
					<SelectControl
						label={ __( 'Variant', 'wiedenroth-technologies-blockforge' ) }
						value={ variant }
						options={ [
							{ label: __( 'Info', 'wiedenroth-technologies-blockforge' ), value: 'info' },
							{ label: __( 'Warning', 'wiedenroth-technologies-blockforge' ), value: 'warning' },
							{ label: __( 'Success', 'wiedenroth-technologies-blockforge' ), value: 'success' },
						] }
						onChange={ ( value ) => setAttributes( { variant: value } ) }
					/>
					<SelectControl
						label={ __( 'Icon', 'wiedenroth-technologies-blockforge' ) }
						value={ icon }
						options={ ICONS }
						onChange={ ( value ) => setAttributes( { icon: value } ) }
					/>
					<ToggleControl
						label={ __( 'Show button', 'wiedenroth-technologies-blockforge' ) }
						checked={ showButton }
						onChange={ ( value ) => setAttributes( { showButton: value } ) }
					/>
					{ showButton && (
						<LinkField
							label={ __( 'Button link', 'wiedenroth-technologies-blockforge' ) }
							value={ buttonUrl }
							onChange={ ( value ) => setAttributes( { buttonUrl: value } ) }
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ icon ? <span className={ `dashicons dashicons-${ icon } wtbf-cta__icon` } aria-hidden="true" /> : null }
				<div className="wtbf-cta__body">
					<RichText
						tagName="p"
						className="wtbf-cta__kicker"
						value={ kicker }
						onChange={ ( value ) => setAttributes( { kicker: value } ) }
						placeholder={ VARIANT_KICKER[ variant ] || VARIANT_KICKER.info }
					/>
					<RichText
						tagName="h2"
						className="wtbf-cta__title"
						value={ title }
						onChange={ ( value ) => setAttributes( { title: value } ) }
						placeholder={ __( 'Heading', 'wiedenroth-technologies-blockforge' ) }
					/>
					<RichText
						tagName="p"
						className="wtbf-cta__text"
						value={ text }
						onChange={ ( value ) => setAttributes( { text: value } ) }
						placeholder={ __( 'Short notice', 'wiedenroth-technologies-blockforge' ) }
					/>
					{ showButton && (
						<RichText
							tagName="span"
							className="wtbf-cta__button"
							value={ buttonText }
							onChange={ ( value ) => setAttributes( { buttonText: value } ) }
							placeholder={ __( 'Button text', 'wiedenroth-technologies-blockforge' ) }
						/>
					) }
				</div>
			</div>
		</>
	);
}
