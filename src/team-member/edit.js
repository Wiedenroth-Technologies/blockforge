import { __ } from '@wordpress/i18n';
import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { Button, PanelBody, RangeControl, SelectControl, TextControl } from '@wordpress/components';
import LinkField from '../link-field';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

const MAX_PHOTOS = 3;

function emailList( email ) {
	return String( email || '' )
		.split( /[\s,;]+/ )
		.map( ( value ) => value.replace( /^mailto:/i, '' ).trim() )
		.filter( Boolean );
}

function tel( phone ) {
	const value = ( phone || '' ).trim();
	if ( ! value ) {
		return '';
	}
	return value.startsWith( 'tel:' ) ? value : `tel:${ value.replace( /\s+/g, '' ) }`;
}

function photoSizeValue( size ) {
	const next = Number( size );
	if ( ! Number.isFinite( next ) || next < 1 ) {
		return 70;
	}
	return Math.min( 240, Math.max( 40, Math.round( next ) ) );
}

function mediaToImage( media ) {
	return {
		id: media.id || 0,
		url: media.url || '',
		alt: media.alt || '',
		width: media.width,
		height: media.height,
	};
}

function resolveImages( attributes ) {
	if ( Array.isArray( attributes.images ) && attributes.images.length ) {
		return attributes.images
			.filter( ( item ) => item && ( item.url || item.id ) )
			.slice( 0, MAX_PHOTOS )
			.map( ( item ) => ( {
				id: item.id || 0,
				url: item.url || '',
				alt: item.alt || '',
				width: item.width,
				height: item.height,
			} ) );
	}

	if ( attributes.imageUrl || attributes.imageId ) {
		return [
			{
				id: attributes.imageId || 0,
				url: attributes.imageUrl || '',
				alt: attributes.imageAlt || '',
				width: attributes.imageWidth,
				height: attributes.imageHeight,
			},
		];
	}

	return [];
}

function syncImageAttrs( images ) {
	const list = Array.isArray( images ) ? images.slice( 0, MAX_PHOTOS ) : [];
	const first = list[ 0 ];
	return {
		images: list,
		imageId: first?.id || 0,
		imageUrl: first?.url || '',
		imageAlt: first?.alt || '',
		imageWidth: first?.width,
		imageHeight: first?.height,
	};
}

export default function Edit( { attributes, setAttributes } ) {
	const { name, role, email, phone, profileUrl, surface } = attributes;
	const images = resolveImages( attributes );
	const photoSize = photoSizeValue( attributes.photoSize );
	const blockProps = useBlockProps( {
		className: `wtbf-team ${ surfaceClass( surface ) }`,
		style: { '--wtbf-team-photo-size': `${ photoSize }px` },
	} );
	const room = MAX_PHOTOS - images.length;
	const missingAlt = images.some( ( image ) => image.url && ! String( image.alt || '' ).trim() );

	function setImages( next ) {
		setAttributes( syncImageAttrs( next ) );
	}

	function updateImage( index, patch ) {
		setImages( images.map( ( image, i ) => ( i === index ? { ...image, ...patch } : image ) ) );
	}

	function replaceImage( index, media ) {
		updateImage( index, mediaToImage( media ) );
	}

	function removeImage( index ) {
		setImages( images.filter( ( _, i ) => i !== index ) );
	}

	function addImages( media ) {
		const selected = ( Array.isArray( media ) ? media : [ media ] )
			.slice( 0, room )
			.map( mediaToImage )
			.filter( ( image ) => image.url || image.id );
		if ( ! selected.length ) {
			return;
		}
		setImages( [ ...images, ...selected ] );
	}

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
					<RangeControl
						label={ __( 'Bildgröße', 'wiedenroth-technologies-blockforge' ) }
						value={ photoSize }
						onChange={ ( value ) => setAttributes( { photoSize: photoSizeValue( value ) } ) }
						min={ 40 }
						max={ 240 }
						step={ 2 }
						help={ __( 'Quadrat in Pixel. Standard: 70. Zu große oder unpassende Fotos werden zugeschnitten.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Fotos', 'wiedenroth-technologies-blockforge' ) }>
					<p className="components-base-control__help">
						{ __( 'Maximal 3 Fotos pro Ansprechpartner.', 'wiedenroth-technologies-blockforge' ) }
					</p>
					{ images.map( ( image, index ) => (
						<div key={ `${ image.id || 'img' }-${ index }` } className="wtbf-team-editor__photo">
							{ image.url ? (
								<img
									className="wtbf-team-editor__thumb"
									src={ image.url }
									alt=""
									width={ 56 }
									height={ 56 }
								/>
							) : null }
							<MediaUploadCheck>
								<MediaUpload
									onSelect={ ( media ) => replaceImage( index, media ) }
									allowedTypes={ [ 'image' ] }
									value={ image.id || undefined }
									render={ ( { open } ) => (
										<Button variant="secondary" onClick={ open }>
											{ __( 'Ersetzen', 'wiedenroth-technologies-blockforge' ) }
										</Button>
									) }
								/>
							</MediaUploadCheck>
							<Button variant="tertiary" isDestructive onClick={ () => removeImage( index ) }>
								{ __( 'Entfernen', 'wiedenroth-technologies-blockforge' ) }
							</Button>
							<TextControl
								label={ __( 'Alternativtext', 'wiedenroth-technologies-blockforge' ) }
								value={ image.alt || '' }
								onChange={ ( value ) => updateImage( index, { alt: value } ) }
								help={ __( 'Pflichtfeld, sobald ein Bild gesetzt ist.', 'wiedenroth-technologies-blockforge' ) }
							/>
						</div>
					) ) }
					{ room > 0 ? (
						<MediaUploadCheck>
							<MediaUpload
								onSelect={ addImages }
								allowedTypes={ [ 'image' ] }
								multiple={ room > 1 }
								render={ ( { open } ) => (
									<Button variant="secondary" onClick={ open }>
										{ images.length
											? __( 'Foto hinzufügen', 'wiedenroth-technologies-blockforge' )
											: __( 'Foto wählen', 'wiedenroth-technologies-blockforge' ) }
									</Button>
								) }
							/>
						</MediaUploadCheck>
					) : null }
				</PanelBody>
				<PanelBody title={ __( 'Kontakt', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'E-Mail', 'wiedenroth-technologies-blockforge' ) }
						value={ email }
						onChange={ ( value ) => setAttributes( { email: value } ) }
						help={ __( 'Mehrere Adressen durch Komma trennen.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextControl
						label={ __( 'Telefon', 'wiedenroth-technologies-blockforge' ) }
						type="tel"
						value={ phone }
						onChange={ ( value ) => setAttributes( { phone: value } ) }
					/>
					<LinkField
						label={ __( 'Profil-Link', 'wiedenroth-technologies-blockforge' ) }
						value={ profileUrl }
						onChange={ ( value ) => setAttributes( { profileUrl: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<article { ...blockProps }>
				<div className="wtbf-team__media">
					{ images.length ? (
						images.map( ( image, index ) =>
							image.url ? (
								<img
									key={ `${ image.id || 'photo' }-${ index }` }
									className="wtbf-team__photo"
									src={ image.url }
									alt={ image.alt }
									width={ photoSize }
									height={ photoSize }
								/>
							) : (
								<span
									key={ `empty-${ index }` }
									className="wtbf-team__media-empty"
								/>
							)
						)
					) : (
						<span className="wtbf-team__media-empty" />
					) }
				</div>
				{ missingAlt ? (
					<p className="wtbf-editor-warning">{ __( 'Bitte einen Alternativtext für jedes Bild angeben.', 'wiedenroth-technologies-blockforge' ) }</p>
				) : null }
				<RichText
					tagName="h3"
					className="wtbf-team__name"
					value={ name }
					onChange={ ( value ) => setAttributes( { name: value } ) }
					placeholder={ __( 'Name', 'wiedenroth-technologies-blockforge' ) }
				/>
				<RichText
					tagName="p"
					className="wtbf-team__role"
					value={ role }
					onChange={ ( value ) => setAttributes( { role: value } ) }
					placeholder={ __( 'Funktion', 'wiedenroth-technologies-blockforge' ) }
				/>
				<address className="wtbf-team__contact">
					{ emailList( email ).map( ( addr ) => (
						<a key={ addr } href={ `mailto:${ addr }` }>
							{ addr }
						</a>
					) ) }
					{ phone ? <a href={ tel( phone ) }>{ phone.replace( /^tel:/, '' ) }</a> : null }
					{ profileUrl ? <a href={ profileUrl }>{ __( 'Profil', 'wiedenroth-technologies-blockforge' ) }</a> : null }
				</address>
			</article>
		</>
	);
}
