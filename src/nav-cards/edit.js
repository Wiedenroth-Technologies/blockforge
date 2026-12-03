import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl, ToggleControl } from '@wordpress/components';

const LOCATION_OPTIONS = [
	{ label: __( 'Members menu', 'wiedenroth-technologies-blockforge' ), value: 'membergate_member' },
	{ label: __( 'Guests menu', 'wiedenroth-technologies-blockforge' ), value: 'membergate_guest' },
	{ label: __( 'Main menu', 'wiedenroth-technologies-blockforge' ), value: 'primary' },
];

export default function Edit( { attributes, setAttributes } ) {
	const { location, columns, skipCurrent } = attributes;
	const cols = Math.min( 4, Math.max( 1, Number( columns ) || 3 ) );
	const blockProps = useBlockProps( {
		className: 'wtbf-nav-cards',
		style: { '--wtbf-cols': String( cols ) },
	} );
	const known = LOCATION_OPTIONS.some( ( option ) => option.value === location );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Menu location', 'wiedenroth-technologies-blockforge' ) }
						value={ known ? location : 'membergate_member' }
						options={ LOCATION_OPTIONS }
						onChange={ ( value ) => setAttributes( { location: value } ) }
						help={ __( 'Items come from Appearance → Menus. The CSS class wtbf-icon-news, wtbf-icon-mail, wtbf-icon-book, wtbf-icon-file, wtbf-icon-archive, wtbf-icon-tag, or wtbf-icon-user sets the icon.', 'wiedenroth-technologies-blockforge' ) }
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
