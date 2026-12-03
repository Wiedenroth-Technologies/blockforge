import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl, ToggleControl } from '@wordpress/components';

function navMenuOptions() {
	const fromPhp = window.wtbfEditor?.navMenus;
	if ( Array.isArray( fromPhp ) && fromPhp.length > 0 ) {
		return fromPhp.map( ( option ) => ( {
			label: option.label || option.value || '',
			value: option.value || '',
		} ) );
	}
	return [
		{ label: __( '— Select —', 'wiedenroth-technologies-blockforge' ), value: '' },
	];
}

export default function Edit( { attributes, setAttributes } ) {
	const { location, columns, skipCurrent } = attributes;
	const cols = Math.min( 4, Math.max( 1, Number( columns ) || 3 ) );
	const blockProps = useBlockProps( {
		className: 'wtbf-nav-cards',
		style: { '--wtbf-cols': String( cols ) },
	} );
	const options = navMenuOptions();
	const values = options.map( ( option ) => option.value );
	// Keep legacy values (e.g. membergate_member) selectable so existing blocks remain editable.
	const selectOptions =
		location && ! values.includes( location )
			? [ ...options, { label: location, value: location } ]
			: options;
	const selectValue = values.includes( location ) || ( location && location.length > 0 ) ? location || '' : '';

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Menu', 'wiedenroth-technologies-blockforge' ) }
						value={ selectValue }
						options={ selectOptions }
						onChange={ ( value ) => setAttributes( { location: value } ) }
						help={ __( 'Choose a theme menu location or an existing menu. Items come from Appearance → Menus. CSS classes wtbf-icon-news, wtbf-icon-mail, wtbf-icon-book, wtbf-icon-file, wtbf-icon-archive, wtbf-icon-tag, or wtbf-icon-user set the icon.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<RangeControl
						label={ __( 'Columns', 'wiedenroth-technologies-blockforge' ) }
						value={ cols }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 4 }
					/>
					<ToggleControl
						label={ __( 'Exclude current page', 'wiedenroth-technologies-blockforge' ) }
						checked={ false !== skipCurrent }
						onChange={ ( value ) => setAttributes( { skipCurrent: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<p className="wtbf-editor-placeholder">
					{ __( 'Cards from the assigned menu. Edit the links under Appearance → Menus.', 'wiedenroth-technologies-blockforge' ) }
				</p>
			</div>
		</>
	);
}
