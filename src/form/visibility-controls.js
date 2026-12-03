import { __ } from '@wordpress/i18n';
import { CheckboxControl, SelectControl, TextControl } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { controllerOptionsFor, parseShowValues, serializeShowValues } from './shared';

export default function VisibilityControls( {
	showWhenField,
	showWhenValue,
	siblings,
	onChange,
	emptyLabel = __( 'Immer sichtbar', 'wiedenroth-technologies-blockforge' ),
} ) {
	const selectedValues = useMemo( () => parseShowValues( showWhenValue ), [ showWhenValue ] );
	const controllerOptions = useMemo(
		() => controllerOptionsFor( siblings, showWhenField ),
		[ siblings, showWhenField ]
	);

	const fieldChoices = useMemo(
		() => [
			{ label: emptyLabel, value: '' },
			...siblings.map( ( field ) => ( {
				label: field.label,
				value: field.fieldId,
			} ) ),
		],
		[ emptyLabel, siblings ]
	);

	const toggleValue = ( value, checked ) => {
		const next = checked
			? [ ...new Set( [ ...selectedValues, value ] ) ]
			: selectedValues.filter( ( item ) => item !== value );
		onChange( { showWhenField, showWhenValue: serializeShowValues( next ) } );
	};

	return (
		<>
			<SelectControl
				label={ __( 'Anzeigen, wenn dieses Feld …', 'wiedenroth-technologies-blockforge' ) }
				value={ showWhenField || '' }
				options={ fieldChoices }
				onChange={ ( value ) =>
					onChange( {
						showWhenField: value,
						showWhenValue: value ? showWhenValue : '',
					} )
				}
				help={
					siblings.length
						? __( 'Wähle ein anderes Feld in diesem Formular.', 'wiedenroth-technologies-blockforge' )
						: __( 'Noch keine steuernden Felder vorhanden.', 'wiedenroth-technologies-blockforge' )
				}
			/>
			{ showWhenField && controllerOptions.length ? (
				<fieldset className="wtbf-form-field__visibility-values">
					<legend>{ __( '… einen dieser Werte hat', 'wiedenroth-technologies-blockforge' ) }</legend>
					{ controllerOptions.map( ( option ) => (
						<CheckboxControl
							key={ option.value }
							label={ option.label }
							checked={ selectedValues.includes( option.value ) }
							onChange={ ( checked ) => toggleValue( option.value, checked ) }
						/>
					) ) }
				</fieldset>
			) : null }
			{ showWhenField && ! controllerOptions.length ? (
				<TextControl
					label={ __( '… diesen Wert hat', 'wiedenroth-technologies-blockforge' ) }
					value={ selectedValues[ 0 ] || '' }
					onChange={ ( value ) => onChange( { showWhenField, showWhenValue: value } ) }
				/>
			) : null }
		</>
	);
}
