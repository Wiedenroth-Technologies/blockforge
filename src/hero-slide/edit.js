import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody, SelectControl, TextareaControl, TextControl } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import LinkField from '../link-field';

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { imageUrl, imageAlt, imageWidth, imageHeight, url, layout, tag, kicker, title, text, cta } = attributes;
	const isPoster = layout !== 'full';
	const { enableComplementaryArea } = useDispatch( 'core/interface' );
	const blockProps = useBlockProps( {
		className: `feature-slide${ isPoster ? ' feature-slide--poster' : '' } is-active`,
	} );

	useEffect( () => {
		if ( isSelected && enableComplementaryArea ) {
			enableComplementaryArea( 'core', 'edit-post/block' );
		}
	}, [ isSelected, enableComplementaryArea ] );

	function selectImage( media ) {
		setAttributes( {
			imageId: media.id,
			imageUrl: media.url,
			imageAlt: media.alt || imageAlt,
			imageWidth: media.width,
			imageHeight: media.height,
		} );
	}

	function clearImage() {
		setAttributes( {
			imageId: 0,
			imageUrl: '',
			imageAlt: '',
			imageWidth: undefined,
			imageHeight: undefined,
		} );
	}

	const placeholder = (
		<span className="wtbf-editor-placeholder">
			{ isPoster
				? __( 'Poster über die Seitenleiste wählen.', 'wiedenroth-technologies-blockforge' )
				: __( 'Foto über die Seitenleiste wählen.', 'wiedenroth-technologies-blockforge' ) }
		</span>
	);

	const media = imageUrl ? (
		<img
			className="feature-slide-image"
			src={ imageUrl }
			alt={ imageAlt }
			width={ imageWidth || undefined }
			height={ imageHeight || undefined }
		/>
	) : (
		placeholder
	);

	const overlay =
		! isPoster && ( tag || kicker || title || text || cta ) ? (
			<>
				<div className="feature-slide-overlay" />
				<div className="feature-slide-content">
					{ tag ? <span className="feature-slide-tag">{ tag }</span> : null }
					{ kicker ? <p className="feature-slide-kicker">{ kicker }</p> : null }
					{ title ? <h2 className="feature-slide-title">{ title }</h2> : null }
					{ text ? <p className="feature-slide-text">{ text }</p> : null }
					{ cta ? <span className="feature-slide-cta">{ cta }</span> : null }
				</div>
			</>
		) : null;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }
						value={ isPoster ? 'poster' : 'full' }
						options={ [
							{
								label: __( 'Ankündigung — Poster im Verlauf', 'wiedenroth-technologies-blockforge' ),
								value: 'poster',
							},
							{
								label: __( 'Volle Breite — Foto', 'wiedenroth-technologies-blockforge' ),
								value: 'full',
							},
						] }
						onChange={ ( value ) => setAttributes( { layout: value } ) }
						help={
							isPoster
								? __( 'Poster bleibt in der Inhaltsbreite, der Farbverlauf geht über die volle Viewport-Breite.', 'wiedenroth-technologies-blockforge' )
								: __( 'Das Foto füllt die Bannerhöhe über die volle Viewport-Breite.', 'wiedenroth-technologies-blockforge' )
						}
					/>
					<div className="wtbf-inspector-media">
						<MediaUploadCheck>
							<MediaUpload
								onSelect={ selectImage }
								allowedTypes={ [ 'image' ] }
								value={ attributes.imageId }
								render={ ( { open } ) => (
									<Button variant="secondary" onClick={ open }>
										{ imageUrl
											? __( 'Bild ersetzen', 'wiedenroth-technologies-blockforge' )
											: __( 'Bild wählen', 'wiedenroth-technologies-blockforge' ) }
									</Button>
								) }
							/>
						</MediaUploadCheck>
						{ imageUrl ? (
							<Button variant="link" onClick={ clearImage }>
								{ __( 'Bild entfernen', 'wiedenroth-technologies-blockforge' ) }
							</Button>
						) : null }
					</div>
					<TextControl
						label={ __( 'Alternativtext', 'wiedenroth-technologies-blockforge' ) }
						value={ imageAlt }
						onChange={ ( value ) => setAttributes( { imageAlt: value } ) }
						help={ __( 'Pflichtfeld, sobald ein Bild gesetzt ist.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<LinkField
						label={ __( 'Link', 'wiedenroth-technologies-blockforge' ) }
						value={ url }
						onChange={ ( value ) => setAttributes( { url: value } ) }
					/>
					{ ! isPoster ? (
						<>
							<TextControl
								label={ __( 'Tag', 'wiedenroth-technologies-blockforge' ) }
								value={ tag }
								onChange={ ( value ) => setAttributes( { tag: value } ) }
							/>
							<TextControl
								label={ __( 'Kicker', 'wiedenroth-technologies-blockforge' ) }
								value={ kicker }
								onChange={ ( value ) => setAttributes( { kicker: value } ) }
							/>
							<TextControl
								label={ __( 'Titel', 'wiedenroth-technologies-blockforge' ) }
								value={ title }
								onChange={ ( value ) => setAttributes( { title: value } ) }
							/>
							<TextareaControl
								label={ __( 'Text', 'wiedenroth-technologies-blockforge' ) }
								value={ text }
								onChange={ ( value ) => setAttributes( { text: value } ) }
							/>
							<TextControl
								label={ __( 'Button-Text', 'wiedenroth-technologies-blockforge' ) }
								value={ cta }
								onChange={ ( value ) => setAttributes( { cta: value } ) }
							/>
						</>
					) : null }
				</PanelBody>
			</InspectorControls>
			<article { ...blockProps }>
				<div className="feature-slide-link">
					{ isPoster ? <span className="feature-slide-poster">{ media }</span> : media }
					{ overlay }
				</div>
				{ imageUrl && ! imageAlt ? (
					<p className="wtbf-editor-warning">{ __( 'Bitte einen Alternativtext für das Bild angeben.', 'wiedenroth-technologies-blockforge' ) }</p>
				) : null }
			</article>
		</>
	);
}
