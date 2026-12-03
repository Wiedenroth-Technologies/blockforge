import { __ } from '@wordpress/i18n';
import { InspectorControls, RichText, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import LinkField from '../link-field';
import { LINK_CARD_ICON_OPTIONS, LinkCardIcon } from '../link-cards/icons';

export default function Edit( { attributes, setAttributes, context = {} } ) {
	const { icon, headline, text, url } = attributes;
	const showIcons = false !== context[ 'wt/link-cards-show-icons' ];
	const blockProps = useBlockProps( { className: 'wtbf-link-card' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Karte', 'wiedenroth-technologies-blockforge' ) }>
					{ showIcons ? (
						<SelectControl
							label={ __( 'Icon', 'wiedenroth-technologies-blockforge' ) }
							value={ icon || 'link' }
							options={ LINK_CARD_ICON_OPTIONS }
							onChange={ ( value ) => setAttributes( { icon: value } ) }
						/>
					) : null }
					<LinkField
						label={ __( 'Link', 'wiedenroth-technologies-blockforge' ) }
						value={ url }
						onChange={ ( value ) => setAttributes( { url: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="wtbf-link-card__item">
					{ showIcons ? (
						<span className="wtbf-link-card__icon" aria-hidden="true">
							<LinkCardIcon name={ icon } />
						</span>
					) : null }
					<RichText
						tagName="span"
						className="wtbf-link-card__title"
						value={ headline }
						onChange={ ( value ) => setAttributes( { headline: value } ) }
						placeholder={ __( 'Überschrift', 'wiedenroth-technologies-blockforge' ) }
						allowedFormats={ [] }
					/>
					<RichText
						tagName="span"
						className="wtbf-link-card__text"
						value={ text }
						onChange={ ( value ) => setAttributes( { text: value } ) }
						placeholder={ __( 'Text', 'wiedenroth-technologies-blockforge' ) }
						allowedFormats={ [] }
					/>
				</div>
			</div>
		</>
	);
}
