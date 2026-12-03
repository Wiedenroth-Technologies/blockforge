import { __ } from '@wordpress/i18n';
import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import LinkField from '../link-field';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

const ICONS = [
	{ label: __( 'Keins', 'wiedenroth-technologies-blockforge' ), value: '' },
	{ label: __( 'Megafon', 'wiedenroth-technologies-blockforge' ), value: 'megaphone' },
	{ label: __( 'Info', 'wiedenroth-technologies-blockforge' ), value: 'info' },
	{ label: __( 'Warnung', 'wiedenroth-technologies-blockforge' ), value: 'warning' },
	{ label: __( 'Kalender', 'wiedenroth-technologies-blockforge' ), value: 'calendar' },
	{ label: __( 'Flagge', 'wiedenroth-technologies-blockforge' ), value: 'flag' },
	{ label: __( 'Stern', 'wiedenroth-technologies-blockforge' ), value: 'star-filled' },
];

const VARIANT_KICKER = {
	info: __( 'Hinweis', 'wiedenroth-technologies-blockforge' ),
	warning: __( 'Warnung', 'wiedenroth-technologies-blockforge' ),
	success: __( 'Erfolg', 'wiedenroth-technologies-blockforge' ),
};

export default function Edit( { attributes, setAttributes } ) {
	const { icon, kicker, title, text, buttonText, buttonUrl, showButton, variant, surface } = attributes;

	const blockProps = useBlockProps( {
		className: `wtbf-cta wtbf-cta--${ variant } ${ surfaceClass( surface ) }`,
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
					<SelectControl
						label={ __( 'Variante', 'wiedenroth-technologies-blockforge' ) }
						value={ variant }
						options={ [
							{ label: __( 'Info', 'wiedenroth-technologies-blockforge' ), value: 'info' },
							{ label: __( 'Warnung', 'wiedenroth-technologies-blockforge' ), value: 'warning' },
							{ label: __( 'Erfolg', 'wiedenroth-technologies-blockforge' ), value: 'success' },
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
						label={ __( 'Button anzeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ showButton }
						onChange={ ( value ) => setAttributes( { showButton: value } ) }
					/>
					{ showButton && (
						<LinkField
							label={ __( 'Button-Link', 'wiedenroth-technologies-blockforge' ) }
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
						placeholder={ __( 'Überschrift', 'wiedenroth-technologies-blockforge' ) }
					/>
					<RichText
						tagName="p"
						className="wtbf-cta__text"
						value={ text }
						onChange={ ( value ) => setAttributes( { text: value } ) }
						placeholder={ __( 'Kurzer Hinweistext', 'wiedenroth-technologies-blockforge' ) }
					/>
					{ showButton && (
						<RichText
							tagName="span"
							className="wtbf-cta__button"
							value={ buttonText }
							onChange={ ( value ) => setAttributes( { buttonText: value } ) }
							placeholder={ __( 'Button-Text', 'wiedenroth-technologies-blockforge' ) }
						/>
					) }
				</div>
			</div>
		</>
	);
}
