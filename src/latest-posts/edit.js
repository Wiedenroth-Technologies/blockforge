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
	{ label: __( 'Karte Classic', 'wiedenroth-technologies-blockforge' ), value: 'classic' },
	{ label: __( 'Karte Light', 'wiedenroth-technologies-blockforge' ), value: 'light' },
	{ label: __( 'Kompakt', 'wiedenroth-technologies-blockforge' ), value: 'cards' },
	{ label: __( 'Karte Artikel', 'wiedenroth-technologies-blockforge' ), value: 'articles' },
];

const COLUMN_OPTIONS = [
	{ label: __( '1 Spalte', 'wiedenroth-technologies-blockforge' ), value: '1' },
	{ label: __( '2 Spalten', 'wiedenroth-technologies-blockforge' ), value: '2' },
	{ label: __( '3 Spalten', 'wiedenroth-technologies-blockforge' ), value: '3' },
];

const PARENT_OPTIONS = [
	{ label: __( 'Alle Beiträge dieses Typs', 'wiedenroth-technologies-blockforge' ), value: 'none' },
	{ label: __( 'Unterseiten der aktuellen Seite', 'wiedenroth-technologies-blockforge' ), value: 'current' },
	{ label: __( 'Unterseiten einer bestimmten Seite', 'wiedenroth-technologies-blockforge' ), value: 'page' },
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
			return [ { label: __( 'Beiträge', 'wiedenroth-technologies-blockforge' ), value: 'post' } ];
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
				{ label: __( 'Alle Kategorien', 'wiedenroth-technologies-blockforge' ), value: '' },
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
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Design', 'wiedenroth-technologies-blockforge' ) }
						value={ layout }
						options={ DESIGN_OPTIONS }
						onChange={ ( value ) => setAttributes( { design: value } ) }
						help={ __( 'Classic: Nächste Events. Light: ESC-News. Kompakt: Clubnews. Artikel: Archivkarten wie News und WienBlog.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Spalten', 'wiedenroth-technologies-blockforge' ) }
						value={ String( cols ) }
						options={ COLUMN_OPTIONS }
						onChange={ ( value ) => setAttributes( { columns: parseInt( value, 10 ) } ) }
					/>
					<ToggleControl
						label={ __( 'Textauszug zeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== showExcerpt }
						onChange={ ( value ) => setAttributes( { showExcerpt: value } ) }
					/>
					<ToggleControl
						label={ __( 'Überschrift zeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== showHeader }
						onChange={ ( value ) => setAttributes( { showHeader: value } ) }
					/>
					{ false !== showHeader ? (
						<TextControl
							label={ __( 'Überschrift', 'wiedenroth-technologies-blockforge' ) }
							value={ heading || '' }
							onChange={ ( value ) => setAttributes( { heading: value } ) }
							placeholder={ __( 'Letzte Beiträge', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
				</PanelBody>
				<PanelBody title={ __( 'Inhalt', 'wiedenroth-technologies-blockforge' ) } initialOpen={ false }>
					<ToggleControl
						label={ __( 'Aktuelles Archiv verwenden', 'wiedenroth-technologies-blockforge' ) }
						checked={ archiveMode }
						onChange={ ( value ) => setAttributes( { queryMode: value ? 'archive' : 'custom' } ) }
						help={ __( 'Die Liste folgt der geöffneten Archivseite, zum Beispiel News oder WienBlog eines Jahrgangs.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Inhaltstyp', 'wiedenroth-technologies-blockforge' ) }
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
								? __( 'Nur Vorschau im Editor, wenn kein Archiv geladen ist.', 'wiedenroth-technologies-blockforge' )
								: undefined
						}
					/>
					{ ! archiveMode && 'post' === ( postType || 'post' ) ? (
						<ComboboxControl
							label={ __( 'Kategorie', 'wiedenroth-technologies-blockforge' ) }
							value={ categorySlug || '' }
							options={ categoryOptions }
							onFilterValueChange={ setCategorySearch }
							onChange={ ( value ) =>
								setAttributes( { categorySlug: value || '' } )
							}
							help={ __( 'Leer: alle Beiträge. Sonst nur diese Kategorie.', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
					{ ! archiveMode && isHierarchical ? (
						<SelectControl
							label={ __( 'Einschränkung', 'wiedenroth-technologies-blockforge' ) }
							value={ parentMode || 'none' }
							options={ PARENT_OPTIONS }
							onChange={ ( value ) => setAttributes( { parentMode: value } ) }
							help={ __( 'Zum Beispiel nur Kindseiten der aktuellen Seite.', 'wiedenroth-technologies-blockforge' ) }
						/>
					) : null }
					{ ! archiveMode && isHierarchical && 'page' === parentMode ? (
						<ComboboxControl
							label={ __( 'Elternseite', 'wiedenroth-technologies-blockforge' ) }
							value={ parentId ? String( parentId ) : '' }
							options={ pageOptions }
							onFilterValueChange={ setPageSearch }
							onChange={ ( value ) =>
								setAttributes( { parentId: value ? parseInt( value, 10 ) : 0 } )
							}
						/>
					) : null }
					<ToggleControl
						label={ __( 'Alle Artikel anzeigen', 'wiedenroth-technologies-blockforge' ) }
						checked={ ! limited }
						onChange={ ( value ) => setAttributes( { showAll: value } ) }
					/>
					{ limited ? (
						<>
							<RangeControl
								label={ __( 'Maximale Anzahl', 'wiedenroth-technologies-blockforge' ) }
								value={ Math.min( 100, Math.max( 1, Number( perPage ) || 4 ) ) }
								onChange={ ( value ) => setAttributes( { perPage: value } ) }
								min={ 1 }
								max={ 100 }
							/>
							{ ! archiveMode ? (
								<>
									<TextControl
										label={ __( 'Link-Text', 'wiedenroth-technologies-blockforge' ) }
										value={ moreLabel || '' }
										onChange={ ( value ) => setAttributes( { moreLabel: value } ) }
										placeholder={ __( 'Alle', 'wiedenroth-technologies-blockforge' ) }
										help={ __( 'Erscheint oben rechts, wenn nicht alle Artikel in der Liste stehen.', 'wiedenroth-technologies-blockforge' ) }
									/>
									<LinkField
										label={ __( 'Link-Adresse', 'wiedenroth-technologies-blockforge' ) }
										value={ moreUrl || '' }
										onChange={ ( value ) => setAttributes( { moreUrl: value } ) }
										help={ __( 'Leer lassen: WordPress-Archiv des Inhaltstyps bzw. die Elternseite.', 'wiedenroth-technologies-blockforge' ) }
									/>
								</>
							) : null }
							<ToggleControl
								label={ __( 'Seitenblätterung', 'wiedenroth-technologies-blockforge' ) }
								checked={ !! paginate }
								onChange={ ( value ) => setAttributes( { paginate: value } ) }
							/>
							{ paginate && ! archiveMode ? (
								<RangeControl
									label={ __( 'Listen-Nummer', 'wiedenroth-technologies-blockforge' ) }
									value={ Math.min( 99, Math.max( 1, Number( queryId ) || 1 ) ) }
									onChange={ ( value ) => setAttributes( { queryId: value } ) }
									min={ 1 }
									max={ 99 }
									help={ __( 'Wenn zwei Listen auf einer Seite blättern, unterschiedliche Nummern wählen.', 'wiedenroth-technologies-blockforge' ) }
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
