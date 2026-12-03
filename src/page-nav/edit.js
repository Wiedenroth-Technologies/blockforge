import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ComboboxControl, Disabled, PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';

const PARENT_OPTIONS = [
	{ label: __( 'Automatisch (aktuelle Seite oder Überseite)', 'wiedenroth-technologies-blockforge' ), value: 'auto' },
	{ label: __( 'Eine bestimmte Seite', 'wiedenroth-technologies-blockforge' ), value: 'page' },
];

function decodeTitle( raw ) {
	if ( ! raw ) {
		return '';
	}
	const textarea = document.createElement( 'textarea' );
	textarea.innerHTML = raw;
	return textarea.value;
}

export default function Edit( { attributes, setAttributes, context } ) {
	const { parentMode, parentId, includeParent, parentLabel } = attributes;
	const postId = context?.postId || 0;
	const [ pageSearch, setPageSearch ] = useState( '' );
	const blockProps = useBlockProps();

	const pageOptions = useSelect(
		( select ) => {
			const records = select( 'core' ).getEntityRecords( 'postType', 'page', {
				search: pageSearch || undefined,
				per_page: 20,
				orderby: 'title',
				order: 'asc',
				_fields: 'id,title',
			} );
			const selected = parentId
				? select( 'core' ).getEntityRecord( 'postType', 'page', parentId, {
						_fields: 'id,title',
				  } )
				: null;
			const options = [];
			const seen = new Set();
			const add = ( page ) => {
				if ( ! page || seen.has( page.id ) ) {
					return;
				}
				seen.add( page.id );
				options.push( {
					label: decodeTitle( page.title?.rendered ) || `#${ page.id }`,
					value: String( page.id ),
				} );
			};
			add( selected );
			( records || [] ).forEach( add );
			return options;
		},
		[ pageSearch, parentId ]
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Seiten', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Bereich', 'wiedenroth-technologies-blockforge' ) }
						value={ parentMode || 'auto' }
						options={ PARENT_OPTIONS }
						onChange={ ( value ) => setAttributes( { parentMode: value } ) }
						help={ __( 'Automatisch: Unterseiten der aktuellen Seite, sonst der Überseite.', 'wiedenroth-technologies-blockforge' ) }
					/>
					{ 'page' === parentMode ? (
						<ComboboxControl
							label={ __( 'Hauptseite', 'wiedenroth-technologies-blockforge' ) }
							value={ parentId ? String( parentId ) : '' }
							options={ pageOptions }
							onFilterValueChange={ setPageSearch }
							onChange={ ( value ) => setAttributes( { parentId: value ? parseInt( value, 10 ) : 0 } ) }
						/>
					) : null }
					<ToggleControl
						label={ __( 'Hauptseite anzeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== includeParent }
						onChange={ ( value ) => setAttributes( { includeParent: value } ) }
					/>
					{ false !== includeParent ? (
						<TextControl
							label={ __( 'Beschriftung der Hauptseite', 'wiedenroth-technologies-blockforge' ) }
							value={ parentLabel }
							onChange={ ( value ) => setAttributes( { parentLabel: value } ) }
							help={ __( 'Leer: Seitentitel, zum Beispiel Regionaltreffen.', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block="wt/page-nav"
						attributes={ attributes }
						urlQueryArgs={ postId ? { post_id: postId } : {} }
						httpMethod="POST"
					/>
				</Disabled>
			</div>
		</>
	);
}
