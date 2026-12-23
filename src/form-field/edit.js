import { __, sprintf } from '@wordpress/i18n';
import { InspectorControls, useBlockEditContext, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useEffect, useMemo } from '@wordpress/element';
import { useInstanceId } from '@wordpress/compose';
import { useSelect } from '@wordpress/data';
import OptionsEditor from '../form/options-editor';
import VisibilityControls from '../form/visibility-controls';
import { controllerOptionsFor, optionLines, parseShowValues } from '../form/shared';

const TYPE_OPTIONS = [
	{ label: __( 'Text', 'wiedenroth-technologies-blockforge' ), value: 'text' },
	{ label: __( 'Email', 'wiedenroth-technologies-blockforge' ), value: 'email' },
	{ label: __( 'Phone', 'wiedenroth-technologies-blockforge' ), value: 'tel' },
	{ label: __( 'URL', 'wiedenroth-technologies-blockforge' ), value: 'url' },
	{ label: __( 'Number', 'wiedenroth-technologies-blockforge' ), value: 'number' },
	{ label: __( 'Long text', 'wiedenroth-technologies-blockforge' ), value: 'textarea' },
	{ label: __( 'Selection', 'wiedenroth-technologies-blockforge' ), value: 'select' },
	{ label: __( 'Radio', 'wiedenroth-technologies-blockforge' ), value: 'radio' },
	{ label: __( 'Checkbox', 'wiedenroth-technologies-blockforge' ), value: 'checkbox' },
	{ label: __( 'Ranking', 'wiedenroth-technologies-blockforge' ), value: 'ranking' },
	{ label: __( 'Section heading', 'wiedenroth-technologies-blockforge' ), value: 'heading' },
];

const WIDTH_OPTIONS = [
	{ label: __( 'Full width', 'wiedenroth-technologies-blockforge' ), value: 'full' },
	{ label: __( 'Half width', 'wiedenroth-technologies-blockforge' ), value: 'half' },
];

function useSiblingFields( clientId ) {
	return useSelect(
		( selectApi ) => {
			const { getBlockParentsByBlockName, getBlocks, getBlockAttributes } = selectApi( 'core/block-editor' );
			const formIds = getBlockParentsByBlockName( clientId, 'wt/form' );
			const formId = formIds[ 0 ];
			if ( ! formId ) {
				return [];
			}
			const out = [];
			const walk = ( blocks ) => {
				blocks.forEach( ( block ) => {
					if ( block.name === 'wt/form-field' && block.clientId !== clientId ) {
						const attrs = getBlockAttributes( block.clientId ) || block.attributes || {};
						const id = String( attrs.fieldId || '' ).trim();
						const type = String( attrs.type || 'text' );
						if ( id && type !== 'heading' ) {
							out.push( {
								clientId: block.clientId,
								fieldId: id,
								label: String( attrs.label || id ).trim() || id,
								type,
								options: String( attrs.options || '' ),
							} );
						}
					}
					if ( block.innerBlocks?.length ) {
						walk( block.innerBlocks );
					}
				} );
			};
			walk( getBlocks( formId ) );
			return out;
		},
		[ clientId ]
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		fieldId,
		type,
		label,
		placeholder,
		help,
		options,
		maxRanked,
		required,
		width,
		showWhenField,
		showWhenValue,
	} = attributes;
	const { clientId } = useBlockEditContext();
	const instanceId = useInstanceId( Edit, 'f' );
	const siblings = useSiblingFields( clientId );
	const isCheckbox = type === 'checkbox';
	const isSelect = type === 'select';
	const isRadio = type === 'radio';
	const isTextarea = type === 'textarea';
	const isHeading = type === 'heading';
	const isRanking = type === 'ranking';
	const selectOptions = optionLines( options );
	const isChoice = isSelect || isRadio || isRanking;
	const isConditional = !! ( showWhenField && String( showWhenField ).trim() );
	const selectedValues = useMemo( () => parseShowValues( showWhenValue ), [ showWhenValue ] );
	const controller = useMemo(
		() => siblings.find( ( field ) => field.fieldId === showWhenField ) || null,
		[ siblings, showWhenField ]
	);
	const previewLabels = useMemo( () => {
		const opts = controllerOptionsFor( siblings, showWhenField );
		if ( ! selectedValues.length ) {
			return [];
		}
		if ( ! opts.length ) {
			return selectedValues;
		}
		return selectedValues.map( ( value ) => {
			const match = opts.find( ( option ) => option.value === value );
			return match ? match.label : value;
		} );
	}, [ siblings, showWhenField, selectedValues ] );

	useEffect( () => {
		if ( ! fieldId ) {
			setAttributes( { fieldId: instanceId } );
		}
	}, [ fieldId, instanceId, setAttributes ] );

	const blockProps = useBlockProps( {
		className: `wtbf-form-field${ isHeading ? ' wtbf-form-field--heading' : '' }${ width === 'half' && ! isHeading ? ' wtbf-form-field--half' : '' }${ isCheckbox ? ' wtbf-form-field--checkbox' : '' }${ isRadio ? ' wtbf-form-field--radio' : '' }${ isRanking ? ' wtbf-form-field--ranking' : '' }${ isConditional ? ' wtbf-form-field--conditional' : '' }`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Field', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Type', 'wiedenroth-technologies-blockforge' ) }
						value={ type || 'text' }
						options={ TYPE_OPTIONS }
						onChange={ ( value ) => setAttributes( { type: value } ) }
					/>
					<TextControl
						label={ __( 'Label', 'wiedenroth-technologies-blockforge' ) }
						value={ label || '' }
						onChange={ ( value ) => setAttributes( { label: value } ) }
					/>
					{ ! isCheckbox && ! isHeading && ! isRadio && ! isRanking ? (
						<TextControl
							label={ __( 'Placeholder', 'wiedenroth-technologies-blockforge' ) }
							value={ placeholder || '' }
							onChange={ ( value ) => setAttributes( { placeholder: value } ) }
						/>
					) : null }
					<TextControl
						label={ __( 'Notice', 'wiedenroth-technologies-blockforge' ) }
						value={ help || '' }
						onChange={ ( value ) => setAttributes( { help: value } ) }
					/>
					{ isChoice ? <OptionsEditor value={ options || '' } onChange={ ( value ) => setAttributes( { options: value } ) } /> : null }
					{ isRanking ? (
						<TextControl
							type="number"
							min={ 0 }
							step={ 1 }
							label={ __( 'Maximum selectable', 'wiedenroth-technologies-blockforge' ) }
							help={ __( 'Empty or 0 = unlimited.', 'wiedenroth-technologies-blockforge' ) }
							value={ maxRanked ? String( maxRanked ) : '' }
							onChange={ ( value ) => {
								const next = parseInt( value, 10 );
								setAttributes( { maxRanked: Number.isFinite( next ) && next > 0 ? next : 0 } );
							} }
						/>
					) : null }
					{ ! isHeading ? (
						<ToggleControl
							label={ __( 'Required field', 'wiedenroth-technologies-blockforge' ) }
							checked={ !! required }
							onChange={ ( value ) => setAttributes( { required: value } ) }
						/>
					) : null }
					{ ! isHeading ? (
						<SelectControl
							label={ __( 'Width', 'wiedenroth-technologies-blockforge' ) }
							value={ width || 'full' }
							options={ WIDTH_OPTIONS }
							onChange={ ( value ) => setAttributes( { width: value } ) }
						/>
					) : null }
				</PanelBody>
				<PanelBody title={ __( 'Visibility', 'wiedenroth-technologies-blockforge' ) } initialOpen={ isConditional }>
					<p className="wtbf-groups-help">
						{ __( 'Optional. Use a form group for multiple fields.', 'wiedenroth-technologies-blockforge' ) }
					</p>
					<VisibilityControls
						showWhenField={ showWhenField }
						showWhenValue={ showWhenValue }
						siblings={ siblings }
						onChange={ ( patch ) => setAttributes( patch ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ isConditional ? (
					<p className="wtbf-form-field__condition">
						{ __( 'Visible when', 'wiedenroth-technologies-blockforge' ) }{ ' ' }
						<strong>{ controller?.label || showWhenField }</strong>
						{ previewLabels.length ? `: ${ previewLabels.join( ', ' ) }` : null }
					</p>
				) : null }
				{ isHeading ? (
					<h3 className="wtbf-form-field__heading">
						{ label || __( 'Section', 'wiedenroth-technologies-blockforge' ) }
					</h3>
				) : null }
				{ isCheckbox ? (
					<label className="wtbf-form-field__check">
						<input type="checkbox" disabled checked={ false } readOnly />
						<span>
							{ label || __( 'Label', 'wiedenroth-technologies-blockforge' ) }
							{ required ? <span className="wtbf-form-field__req" aria-hidden="true">*</span> : null }
						</span>
					</label>
				) : null }
				{ isRadio ? (
					<fieldset className="wtbf-form-field__radios">
						<legend className="wtbf-form-field__label">
							{ label || __( 'Label', 'wiedenroth-technologies-blockforge' ) }
							{ required ? <span className="wtbf-form-field__req" aria-hidden="true">*</span> : null }
						</legend>
						{ selectOptions.length ? (
							selectOptions.map( ( option ) => (
								<label className="wtbf-form-field__radio" key={ option.value }>
									<input type="radio" disabled readOnly name={ fieldId || 'preview' } value={ option.value } />
									<span>{ option.label }</span>
								</label>
							) )
						) : (
							<label className="wtbf-form-field__radio">
								<input type="radio" disabled readOnly />
								<span>{ __( 'Option', 'wiedenroth-technologies-blockforge' ) }</span>
							</label>
						) }
					</fieldset>
				) : null }
				{ ! isHeading && ! isCheckbox && ! isRadio ? (
					<>
						<span className="wtbf-form-field__label">
							{ label || __( 'Label', 'wiedenroth-technologies-blockforge' ) }
							{ required ? <span className="wtbf-form-field__req" aria-hidden="true">*</span> : null }
						</span>
						{ isTextarea ? (
							<textarea className="wtbf-form-field__control" placeholder={ placeholder || '' } disabled readOnly rows={ 4 } />
						) : null }
						{ isSelect ? (
							<select className="wtbf-form-field__control" disabled>
								<option>{ __( 'Select', 'wiedenroth-technologies-blockforge' ) }</option>
								{ selectOptions.map( ( option ) => (
									<option key={ option.value } value={ option.value }>
										{ option.label }
									</option>
								) ) }
							</select>
						) : null }
						{ isRanking ? (
							<ol className="wtbf-form-field__ranking-preview">
								{ selectOptions.length ? (
									selectOptions.map( ( option ) => <li key={ option.value }>{ option.label }</li> )
								) : (
									<li>{ __( 'No options yet', 'wiedenroth-technologies-blockforge' ) }</li>
								) }
							</ol>
						) : null }
						{ isRanking && maxRanked > 0 ? (
							<p className="wtbf-form-field__help">
								{ sprintf(
									/* translators: %d: maximum number of ranked options */
									__( 'Maximum %d selectable', 'wiedenroth-technologies-blockforge' ),
									maxRanked
								) }
							</p>
						) : null }
						{ ! isTextarea && ! isSelect && ! isRanking ? (
							<input
								className="wtbf-form-field__control"
								type={ type === 'number' ? 'number' : 'text' }
								placeholder={ placeholder || '' }
								disabled
								readOnly
							/>
						) : null }
					</>
				) : null }
				{ help ? <p className="wtbf-form-field__help">{ help }</p> : null }
			</div>
		</>
	);
}
