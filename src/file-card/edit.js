import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, RichText, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody, ToggleControl } from '@wordpress/components';
import LinkField from '../link-field';

function formatSize( bytes ) {
	if ( ! bytes ) {
		return '';
	}
	const units = [ 'B', 'KB', 'MB', 'GB' ];
	let power = Math.floor( Math.log( bytes ) / Math.log( 1024 ) );
	power = Math.min( power, units.length - 1 );
	const value = bytes / 1024 ** power;
	return `${ value.toLocaleString( 'de-DE', { maximumFractionDigits: 1 } ) } ${ units[ power ] }`;
}

function typeLabel( mime, filename, url ) {
	const map = {
		'application/pdf': 'PDF',
		'application/msword': 'DOC',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'DOCX',
		'application/vnd.ms-excel': 'XLS',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'XLSX',
		'application/zip': 'ZIP',
		'application/x-zip-compressed': 'ZIP',
	};
	if ( map[ mime ] ) {
		return map[ mime ];
	}
	const name = filename || url || '';
	const ext = name.split( '.' ).pop();
	if ( ext && ext !== name ) {
		return ext.toUpperCase();
	}
	return '';
}

function fileAttrs( media ) {
	return {
		id: media.id,
		label: media.title || media.filename || '',
		url: media.url || '',
		filename: media.filename || '',
		mime: media.mime || media.mime_type || '',
		filesize: media.filesizeInBytes || media.filesize || 0,
	};
}

export default function Edit( { attributes, setAttributes } ) {
	const { label, url, imageUrl, filename, mime, filesize, linkUrl, linkNewTab } = attributes;
	const type = typeLabel( mime, filename, url );
	const size = formatSize( filesize );
	const meta = [ type, size ].filter( Boolean ).join( ', ' );
	const blockProps = useBlockProps( { className: 'wtbf-files__card' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'File', 'wiedenroth-technologies-blockforge' ) }>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) => setAttributes( fileAttrs( media ) ) }
							allowedTypes={ [ 'application/pdf' ] }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ url ? __( 'Replace file', 'wiedenroth-technologies-blockforge' ) : __( 'Select file', 'wiedenroth-technologies-blockforge' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
				</PanelBody>
				<PanelBody title={ __( 'Cover', 'wiedenroth-technologies-blockforge' ) }>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									imageId: media.id,
									imageUrl: media.sizes?.medium?.url || media.url || '',
								} )
							}
							allowedTypes={ [ 'image' ] }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ imageUrl ? __( 'Replace cover', 'wiedenroth-technologies-blockforge' ) : __( 'Select cover', 'wiedenroth-technologies-blockforge' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ imageUrl ? (
						<Button
							variant="link"
							isDestructive
							onClick={ () => setAttributes( { imageId: 0, imageUrl: '' } ) }
						>
							{ __( 'Remove cover', 'wiedenroth-technologies-blockforge' ) }
						</Button>
					) : null }
				</PanelBody>
				<PanelBody
					title={ __( 'Link', 'wiedenroth-technologies-blockforge' ) }
					initialOpen={ false }
				>
					<LinkField
						label={ __( 'Link instead of file', 'wiedenroth-technologies-blockforge' ) }
						value={ linkUrl }
						onChange={ ( value ) => setAttributes( { linkUrl: value } ) }
						help={ __(
							'Optional. If set, the cover and the title link to this address instead of the file.',
							'wiedenroth-technologies-blockforge'
						) }
					/>
					{ linkUrl ? (
						<ToggleControl
							label={ __( 'Open in new tab', 'wiedenroth-technologies-blockforge' ) }
							checked={ !! linkNewTab }
							onChange={ ( value ) => setAttributes( { linkNewTab: value } ) }
							__nextHasNoMarginBottom
						/>
					) : null }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<MediaUploadCheck>
					<MediaUpload
						onSelect={ ( media ) =>
							setAttributes( {
								imageId: media.id,
								imageUrl: media.sizes?.medium?.url || media.url || '',
							} )
						}
						allowedTypes={ [ 'image' ] }
						render={ ( { open } ) => (
							<button type="button" className="wtbf-files__cover-link" onClick={ open }>
								<span className="wtbf-files__cover">
									{ imageUrl ? (
										<img src={ imageUrl } alt="" />
									) : (
										<span className="wtbf-files__placeholder">{ type || 'PDF' }</span>
									) }
								</span>
							</button>
						) }
					/>
				</MediaUploadCheck>
				<div className="wtbf-files__body">
					<RichText
						tagName="p"
						className="wtbf-files__label"
						value={ label || '' }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						placeholder={ __( 'Title', 'wiedenroth-technologies-blockforge' ) }
						allowedFormats={ [] }
					/>
					{ meta ? <p className="wtbf-files__meta">{ meta }</p> : null }
					<div className="wtbf-files__actions">
						<span className="wtbf-files__button">{ __( 'Open', 'wiedenroth-technologies-blockforge' ) }</span>
						<span className="wtbf-files__button">{ __( 'Download', 'wiedenroth-technologies-blockforge' ) }</span>
					</div>
				</div>
			</div>
		</>
	);
}
