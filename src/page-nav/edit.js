import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ComboboxControl, Disabled, PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';

const PARENT_OPTIONS = [
	{ label: __( 'Automatic (current or parent page)', 'wiedenroth-technologies-blockforge' ), value: 'auto' },
	{ label: __( 'A specific page', 'wiedenroth-technologies-blockforge' ), value: 'page' },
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
				<PanelBody title={ __( 'Pages', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Section', 'wiedenroth-technologies-blockforge' ) }
						value={ parentMode || 'auto' }
						options={ PARENT_OPTIONS }
						onChange={ ( value ) => setAttributes( { parentMode: value } ) }
						help={ __( 'Automatic: child pages of the current page, or otherwise its parent page.', 'wiedenroth-technologies-blockforge' ) }
					/>
					{ 'page' === parentMode ? (
						<ComboboxControl
							label={ __( 'Main page', 'wiedenroth-technologies-blockforge' ) }
							value={ parentId ? String( parentId ) : '' }
							options={ pageOptions }
							onFilterValueChange={ setPageSearch }
							onChange={ ( value ) => setAttributes( { parentId: value ? parseInt( value, 10 ) : 0 } ) }
						/>
					) : null }
					<ToggleControl
						label={ __( 'Show main page', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== includeParent }
						onChange={ ( value ) => setAttributes( { includeParent: value } ) }
					/>
					{ false !== includeParent ? (
						<TextControl
							label={ __( 'Main page label', 'wiedenroth-technologies-blockforge' ) }
							value={ parentLabel }
							onChange={ ( value ) => setAttributes( { parentLabel: value } ) }
							help={ __( 'Blank uses the page title, such as Regional meetings.', 'wiedenroth-technologies-blockforge' ) }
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
