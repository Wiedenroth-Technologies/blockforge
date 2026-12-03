import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, useBlockEditContext, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, ToggleControl } from '@wordpress/components';
import { createBlock } from '@wordpress/blocks';
import { useDispatch } from '@wordpress/data';

function FileCardsAppender() {
	const { clientId } = useBlockEditContext();
	const { insertBlock } = useDispatch( 'core/block-editor' );

	return (
		<MediaUploadCheck>
			<MediaUpload
				onSelect={ ( media ) => {
					insertBlock(
						createBlock( 'wt/file-card', {
							id: media.id,
							label: media.title || media.filename || '',
							url: media.url || '',
							filename: media.filename || '',
							mime: media.mime || media.mime_type || '',
							filesize: media.filesizeInBytes || media.filesize || 0,
						} ),
						undefined,
						clientId
					);
				} }
				allowedTypes={ [ 'application/pdf' ] }
				render={ ( { open } ) => (
					<button type="button" className="wtbf-editor-add" onClick={ open }>
						{ __( '+ Datei hinzufügen', 'wiedenroth-technologies-blockforge' ) }
					</button>
				) }
			/>
		</MediaUploadCheck>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const cols = Math.min( 4, Math.max( 1, Number( attributes.columns ) || 4 ) );
	const preview = false !== attributes.preview;
	const blockProps = useBlockProps( {
		className: 'wtbf-files' + ( preview ? '' : ' wtbf-files--covers' ),
		style: { '--wtbf-cols': String( cols ) },
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wtbf-files__list' },
		{
			allowedBlocks: [ 'wt/file-card' ],
			orientation: 'horizontal',
			renderAppender: FileCardsAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<RangeControl
						label={ __( 'Spalten', 'wiedenroth-technologies-blockforge' ) }
						value={ cols }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 4 }
					/>
					<ToggleControl
						label={ __( 'Öffnen und Download', 'wiedenroth-technologies-blockforge' ) }
						checked={ preview }
						onChange={ ( value ) => setAttributes( { preview: value } ) }
						help={ __( 'Aus: nur Cover, ohne Vorschau.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div { ...innerBlocksProps } />
			</div>
		</>
	);
}
