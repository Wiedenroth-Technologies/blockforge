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
				? __( 'Select a poster in the sidebar.', 'wiedenroth-technologies-blockforge' )
				: __( 'Select a photo in the sidebar.', 'wiedenroth-technologies-blockforge' ) }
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
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }
						value={ isPoster ? 'poster' : 'full' }
						options={ [
							{
								label: __( 'Announcement — poster on gradient', 'wiedenroth-technologies-blockforge' ),
								value: 'poster',
							},
							{
								label: __( 'Full width — photo', 'wiedenroth-technologies-blockforge' ),
								value: 'full',
							},
						] }
						onChange={ ( value ) => setAttributes( { layout: value } ) }
						help={
							isPoster
								? __( 'The poster stays within the content width, while the gradient spans the full viewport width.', 'wiedenroth-technologies-blockforge' )
								: __( 'The photo fills the banner height across the full viewport width.', 'wiedenroth-technologies-blockforge' )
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
											? __( 'Replace image', 'wiedenroth-technologies-blockforge' )
											: __( 'Select image', 'wiedenroth-technologies-blockforge' ) }
									</Button>
								) }
							/>
						</MediaUploadCheck>
						{ imageUrl ? (
							<Button variant="link" onClick={ clearImage }>
								{ __( 'Remove image', 'wiedenroth-technologies-blockforge' ) }
							</Button>
						) : null }
					</div>
					<TextControl
						label={ __( 'Alt text', 'wiedenroth-technologies-blockforge' ) }
						value={ imageAlt }
						onChange={ ( value ) => setAttributes( { imageAlt: value } ) }
						help={ __( 'Required when an image is set.', 'wiedenroth-technologies-blockforge' ) }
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
								label={ __( 'Eyebrow', 'wiedenroth-technologies-blockforge' ) }
								value={ kicker }
								onChange={ ( value ) => setAttributes( { kicker: value } ) }
							/>
							<TextControl
								label={ __( 'Title', 'wiedenroth-technologies-blockforge' ) }
								value={ title }
								onChange={ ( value ) => setAttributes( { title: value } ) }
							/>
							<TextareaControl
								label={ __( 'Text', 'wiedenroth-technologies-blockforge' ) }
								value={ text }
								onChange={ ( value ) => setAttributes( { text: value } ) }
							/>
							<TextControl
								label={ __( 'Button text', 'wiedenroth-technologies-blockforge' ) }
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
					<p className="wtbf-editor-warning">{ __( 'Please enter alt text for the image.', 'wiedenroth-technologies-blockforge' ) }</p>
				) : null }
			</article>
		</>
	);
}
