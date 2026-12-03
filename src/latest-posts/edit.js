import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ComboboxControl,
	Disabled,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';
import LinkField from '../link-field';

const DESIGN_OPTIONS = [
	{ label: __( 'Classic card', 'wiedenroth-technologies-blockforge' ), value: 'classic' },
	{ label: __( 'Light card', 'wiedenroth-technologies-blockforge' ), value: 'light' },
	{ label: __( 'Compact', 'wiedenroth-technologies-blockforge' ), value: 'cards' },
	{ label: __( 'Article card', 'wiedenroth-technologies-blockforge' ), value: 'articles' },
];

const COLUMN_OPTIONS = [
	{ label: __( '1 column', 'wiedenroth-technologies-blockforge' ), value: '1' },
	{ label: __( '2 columns', 'wiedenroth-technologies-blockforge' ), value: '2' },
	{ label: __( '3 columns', 'wiedenroth-technologies-blockforge' ), value: '3' },
];

const PARENT_OPTIONS = [
	{ label: __( 'All posts of this type', 'wiedenroth-technologies-blockforge' ), value: 'none' },
	{ label: __( 'Child pages of the current page', 'wiedenroth-technologies-blockforge' ), value: 'current' },
	{ label: __( 'Child pages of a specific page', 'wiedenroth-technologies-blockforge' ), value: 'page' },
];

const DESIGN_ALIASES = {
	clubnews: 'cards',
	events: 'classic',
	rows: 'classic',
	escnews: 'light',
	compact: 'light',
	cards: 'cards',
	classic: 'classic',
	light: 'light',
	articles: 'articles',
	archive: 'articles',
	escarticle: 'articles',
};

function decodeTitle( raw ) {
	if ( ! raw ) {
		return '';
	}
	const textarea = document.createElement( 'textarea' );
	textarea.innerHTML = raw;
	return textarea.value;
}

function normalizeDesign( value ) {
	const key = value || 'classic';
	return DESIGN_ALIASES[ key ] || 'classic';
}

export default function Edit( { attributes, setAttributes, context } ) {
	const {
		design,
		columns,
		postType,
		categorySlug,
		queryMode,
		parentMode,
		parentId,
		showAll,
		perPage,
		paginate,
		queryId,
		showHeader,
		showExcerpt,
		heading,
		moreLabel,
		moreUrl,
	} = attributes;
	const [ pageSearch, setPageSearch ] = useState( '' );
	const [ categorySearch, setCategorySearch ] = useState( '' );
	const postId = context?.postId || 0;
	const layout = normalizeDesign( design );
	const cols = Math.min( 3, Math.max( 1, Number( columns ) || 1 ) );
	const limited = false === showAll;
	const archiveMode = 'archive' === queryMode || 'inherit' === queryMode || 'current' === queryMode;
	const blockProps = useBlockProps( {
		className: `wtbf-latest wtbf-latest--${ layout } wtbf-latest--cols-${ cols }`,
		style: { '--wtbf-latest-cols': String( cols ) },
	} );

	const postTypeOptions = useSelect( ( select ) => {
		const types = select( 'core' ).getPostTypes( { per_page: -1 } );
		if ( ! Array.isArray( types ) ) {
			return [ { label: __( 'Posts', 'wiedenroth-technologies-blockforge' ), value: 'post' } ];
		}
		return types
			.filter( ( type ) => type.viewable && type.slug !== 'attachment' )
			.map( ( type ) => ( {
				label: type.labels?.name || type.name,
				value: type.slug,
			} ) );
	}, [] );

	const isHierarchical = useSelect(
		( select ) => {
			const type = select( 'core' ).getPostType( postType || 'post' );
			return !!( type && type.hierarchical );
		},
		[ postType ]
	);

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

	const categoryOptions = useSelect(
		( select ) => {
			const records = select( 'core' ).getEntityRecords( 'taxonomy', 'category', {
				search: categorySearch || undefined,
				per_page: 20,
				hide_empty: false,
				orderby: 'name',
				order: 'asc',
				_fields: 'id,name,slug',
			} );
			const options = [
				{ label: __( 'All categories', 'wiedenroth-technologies-blockforge' ), value: '' },
			];
			const seen = new Set( [ '' ] );
			( records || [] ).forEach( ( term ) => {
				if ( ! term || ! term.slug || seen.has( term.slug ) ) {
					return;
				}
				seen.add( term.slug );
				options.push( {
					label: decodeTitle( term.name ) || term.slug,
					value: term.slug,
				} );
			} );
			if ( categorySlug && ! seen.has( categorySlug ) ) {
				options.splice( 1, 0, { label: categorySlug, value: categorySlug } );
			}
			return options;
		},
		[ categorySearch, categorySlug ]
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Design', 'wiedenroth-technologies-blockforge' ) }
						value={ layout }
						options={ DESIGN_OPTIONS }
						onChange={ ( value ) => setAttributes( { design: value } ) }
						help={ __( 'Classic: upcoming events. Light: News. Compact: updates. Article: archive cards such as News and Blog.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Columns', 'wiedenroth-technologies-blockforge' ) }
						value={ String( cols ) }
						options={ COLUMN_OPTIONS }
						onChange={ ( value ) => setAttributes( { columns: parseInt( value, 10 ) } ) }
					/>
					<ToggleControl
						label={ __( 'Show excerpt', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== showExcerpt }
						onChange={ ( value ) => setAttributes( { showExcerpt: value } ) }
					/>
					<ToggleControl
						label={ __( 'Show heading', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== showHeader }
						onChange={ ( value ) => setAttributes( { showHeader: value } ) }
					/>
					{ false !== showHeader ? (
						<TextControl
							label={ __( 'Heading', 'wiedenroth-technologies-blockforge' ) }
							value={ heading || '' }
							onChange={ ( value ) => setAttributes( { heading: value } ) }
							placeholder={ __( 'Latest posts', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
				</PanelBody>
				<PanelBody title={ __( 'Content', 'wiedenroth-technologies-blockforge' ) } initialOpen={ false }>
					<ToggleControl
						label={ __( 'Use current archive', 'wiedenroth-technologies-blockforge' ) }
						checked={ archiveMode }
						onChange={ ( value ) => setAttributes( { queryMode: value ? 'archive' : 'custom' } ) }
						help={ __( 'The list follows the open archive page, such as News or Blog for a given year.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Content type', 'wiedenroth-technologies-blockforge' ) }
						value={ postType || 'post' }
						options={ postTypeOptions }
						onChange={ ( value ) =>
							setAttributes( {
								postType: value,
								categorySlug: 'post' === value ? categorySlug : '',
							} )
						}
						help={
							archiveMode
								? __( 'Only preview in the editor if no archive is loaded.', 'wiedenroth-technologies-blockforge' )
								: undefined
						}
					/>
					{ ! archiveMode && 'post' === ( postType || 'post' ) ? (
						<ComboboxControl
							label={ __( 'Category', 'wiedenroth-technologies-blockforge' ) }
							value={ categorySlug || '' }
							options={ categoryOptions }
							onFilterValueChange={ setCategorySearch }
							onChange={ ( value ) =>
								setAttributes( { categorySlug: value || '' } )
							}
							help={ __( 'Blank shows all posts. Otherwise, only the selected category is shown.', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
					{ ! archiveMode && isHierarchical ? (
						<SelectControl
							label={ __( 'Restriction', 'wiedenroth-technologies-blockforge' ) }
							value={ parentMode || 'none' }
							options={ PARENT_OPTIONS }
							onChange={ ( value ) => setAttributes( { parentMode: value } ) }
							help={ __( 'For example, only child pages of the current page.', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
					{ ! archiveMode && isHierarchical && 'page' === parentMode ? (
						<ComboboxControl
							label={ __( 'Parent page', 'wiedenroth-technologies-blockforge' ) }
							value={ parentId ? String( parentId ) : '' }
							options={ pageOptions }
							onFilterValueChange={ setPageSearch }
							onChange={ ( value ) =>
								setAttributes( { parentId: value ? parseInt( value, 10 ) : 0 } )
							}
						/>
					) : null }
					<ToggleControl
						label={ __( 'View all articles', 'wiedenroth-technologies-blockforge' ) }
						checked={ ! limited }
						onChange={ ( value ) => setAttributes( { showAll: value } ) }
					/>
					{ limited ? (
						<>
							<RangeControl
								label={ __( 'Maximum number', 'wiedenroth-technologies-blockforge' ) }
								value={ Math.min( 100, Math.max( 1, Number( perPage ) || 4 ) ) }
								onChange={ ( value ) => setAttributes( { perPage: value } ) }
								min={ 1 }
								max={ 100 }
							/>
							{ ! archiveMode ? (
								<>
									<TextControl
										label={ __( 'Link text', 'wiedenroth-technologies-blockforge' ) }
										value={ moreLabel || '' }
										onChange={ ( value ) => setAttributes( { moreLabel: value } ) }
										placeholder={ __( 'All', 'wiedenroth-technologies-blockforge' ) }
										help={ __( 'Appears at the top right when the list does not include all articles.', 'wiedenroth-technologies-blockforge' ) }
									/>
									<LinkField
										label={ __( 'Link URL', 'wiedenroth-technologies-blockforge' ) }
										value={ moreUrl || '' }
										onChange={ ( value ) => setAttributes( { moreUrl: value } ) }
										help={ __( 'Leave blank to use the WordPress archive for the content type or the parent page.', 'wiedenroth-technologies-blockforge' ) }
									/>
								</>
							) : null }
							<ToggleControl
								label={ __( 'Pagination', 'wiedenroth-technologies-blockforge' ) }
								checked={ !! paginate }
								onChange={ ( value ) => setAttributes( { paginate: value } ) }
							/>
							{ paginate && ! archiveMode ? (
								<RangeControl
									label={ __( 'List number', 'wiedenroth-technologies-blockforge' ) }
									value={ Math.min( 99, Math.max( 1, Number( queryId ) || 1 ) ) }
									onChange={ ( value ) => setAttributes( { queryId: value } ) }
									min={ 1 }
									max={ 99 }
									help={ __( 'If two lists use pagination on the same page, choose different numbers.', 'wiedenroth-technologies-blockforge' ) }
								/>
							) : null }
						</>
					) : null }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block="wt/latest-posts"
						attributes={ attributes }
						urlQueryArgs={ postId ? { post_id: postId } : {} }
						httpMethod="POST"
					/>
				</Disabled>
			</div>
		</>
	);
}
