import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, RichText, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody, TextControl } from '@wordpress/components';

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
		'text/plain': 'TXT',
		'image/png': 'PNG',
		'image/jpeg': 'JPG',
		'image/gif': 'GIF',
		'image/svg+xml': 'SVG',
		'image/webp': 'WEBP',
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
		filename: media.filename || '',
		mime: media.mime || media.mime_type || '',
		filesize: media.filesizeInBytes || media.filesize || 0,
		url: media.url || '',
	};
}

function DownloadIcon() {
	return (
		<svg className="wtbf-downloads__icon" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
			<path fill="currentColor" d="M8 1.25a.75.75 0 0 1 .75.75v6.19l2.22-2.22a.75.75 0 1 1 1.06 1.06l-3.5 3.5a.75.75 0 0 1-1.06 0l-3.5-3.5a.75.75 0 0 1 1.06-1.06l2.22 2.22V2a.75.75 0 0 1 .75-.75ZM2.75 11a.75.75 0 0 1 .75.75V13h9v-1.25a.75.75 0 0 1 1.5 0V13.5A1.5 1.5 0 0 1 12.5 15h-9A1.5 1.5 0 0 1 2 13.5v-1.75a.75.75 0 0 1 .75-.75Z" />
		</svg>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { label, description, filename, mime, filesize, url } = attributes;
	const type = typeLabel( mime, filename, url );
	const size = formatSize( filesize );
	const meta = [ type, size ].filter( Boolean ).join( ', ' );
	const blockProps = useBlockProps( { className: 'wtbf-downloads__item' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Datei', 'wiedenroth-technologies-blockforge' ) }>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) => setAttributes( fileAttrs( media ) ) }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ url
										? __( 'Datei ersetzen', 'wiedenroth-technologies-blockforge' )
										: __( 'Datei wählen', 'wiedenroth-technologies-blockforge' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					<TextControl
						label={ __( 'Erklärung', 'wiedenroth-technologies-blockforge' ) }
						value={ description || '' }
						onChange={ ( value ) => setAttributes( { description: value } ) }
						placeholder={ __( 'Erklärung (optional)', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="wtbf-downloads__copy">
					<RichText
						tagName="p"
						className="wtbf-downloads__label"
						value={ label || '' }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						placeholder={ __( 'Beschriftung', 'wiedenroth-technologies-blockforge' ) }
						allowedFormats={ [] }
					/>
					{ description ? (
						<p className="wtbf-downloads__description">{ description }</p>
					) : null }
					{ meta ? <p className="wtbf-downloads__meta">{ meta }</p> : null }
				</div>
				<span className="wtbf-downloads__button">
					<DownloadIcon />
					{ __( 'Herunterladen', 'wiedenroth-technologies-blockforge' ) }
				</span>
			</div>
		</>
	);
}
