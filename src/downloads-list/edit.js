import { __ } from '@wordpress/i18n';
import {
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockEditContext,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl } from '@wordpress/components';
import { createBlock } from '@wordpress/blocks';
import { useDispatch } from '@wordpress/data';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

function DownloadsAppender() {
	const { clientId } = useBlockEditContext();
	const { insertBlock } = useDispatch( 'core/block-editor' );

	return (
		<MediaUploadCheck>
			<MediaUpload
				onSelect={ ( media ) => {
					insertBlock(
						createBlock( 'wt/download-item', {
							id: media.id,
							label: media.title || media.filename || '',
							description: '',
							filename: media.filename || '',
							mime: media.mime || media.mime_type || '',
							filesize: media.filesizeInBytes || media.filesize || 0,
							url: media.url || '',
						} ),
						undefined,
						clientId
					);
				} }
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
	const { surface, columns } = attributes;
	const cols = Math.min( 2, Math.max( 1, Number( columns ) || 1 ) );
	const blockProps = useBlockProps( {
		className: `wtbf-downloads ${ surfaceClass( surface ) }${ 2 === cols ? ' wtbf-downloads--cols-2' : '' }`,
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wtbf-downloads__list' },
		{
			allowedBlocks: [ 'wt/download-item' ],
			orientation: 'vertical',
			renderAppender: DownloadsAppender,
		}
	);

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
						label={ __( 'Spalten', 'wiedenroth-technologies-blockforge' ) }
						value={ cols }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 2 }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div { ...innerBlocksProps } />
			</div>
		</>
	);
}
