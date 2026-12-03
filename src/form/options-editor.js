import { __ } from '@wordpress/i18n';
import { Button, Modal, TextControl } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { optionLines, serializeOptions, slugify } from './shared';

function rowsFromRaw( raw ) {
	const rows = optionLines( raw ).map( ( row ) => ( { ...row } ) );
	return rows.length ? rows : [ { value: '', label: '' } ];
}

export default function OptionsEditor( { value, onChange } ) {
	const [ open, setOpen ] = useState( false );
	const [ rows, setRows ] = useState( () => rowsFromRaw( value ) );

	useEffect( () => {
		if ( open ) {
			setRows( rowsFromRaw( value ) );
		}
	}, [ open, value ] );

	const updateRow = ( index, key, next ) => {
		setRows( ( current ) =>
			current.map( ( row, i ) => {
				if ( i !== index ) {
					return row;
				}
				const updated = { ...row, [ key ]: next };
				if ( key === 'label' && ( ! row.value || row.value === slugify( row.label ) ) ) {
					updated.value = slugify( next );
				}
				return updated;
			} )
		);
	};

	const save = () => {
		onChange( serializeOptions( rows ) );
		setOpen( false );
	};

	const count = optionLines( value ).length;

	return (
		<>
			<div className="wtbf-options-editor-trigger">
				<Button variant="secondary" onClick={ () => setOpen( true ) }>
					{ count
						? __( 'Optionen bearbeiten', 'wiedenroth-technologies-blockforge' ) + ` (${ count })`
						: __( 'Optionen hinzufügen', 'wiedenroth-technologies-blockforge' ) }
				</Button>
				{ count ? (
					<p className="wtbf-options-editor-preview">
						{ optionLines( value )
							.map( ( row ) => row.label )
							.join( ' · ' ) }
					</p>
				) : (
					<p className="wtbf-options-editor-preview">
						{ __( 'Noch keine Optionen.', 'wiedenroth-technologies-blockforge' ) }
					</p>
				) }
			</div>
			{ open ? (
				<Modal
					title={ __( 'Auswahl-Optionen', 'wiedenroth-technologies-blockforge' ) }
					onRequestClose={ () => setOpen( false ) }
					className="wtbf-options-editor-modal"
				>
					<p className="wtbf-options-editor-help">
						{ __( 'Beschriftung ist das, was Besucher sehen. Der interne Wert wird automatisch gesetzt.', 'wiedenroth-technologies-blockforge' ) }
					</p>
					<div className="wtbf-options-editor-list">
						{ rows.map( ( row, index ) => (
							<div className="wtbf-options-editor-row" key={ `opt-${ index }` }>
								<TextControl
									label={ __( 'Beschriftung', 'wiedenroth-technologies-blockforge' ) }
									value={ row.label }
									onChange={ ( next ) => updateRow( index, 'label', next ) }
								/>
								<TextControl
									label={ __( 'Wert (technisch)', 'wiedenroth-technologies-blockforge' ) }
									value={ row.value }
									onChange={ ( next ) => updateRow( index, 'value', next ) }
									help={ __( 'Nur ändern, wenn du den gespeicherten Wert bewusst steuern willst.', 'wiedenroth-technologies-blockforge' ) }
								/>
								<div className="wtbf-options-editor-row__actions">
									<Button
										variant="tertiary"
										disabled={ index === 0 }
										onClick={ () =>
											setRows( ( current ) => {
												const next = [ ...current ];
												[ next[ index - 1 ], next[ index ] ] = [ next[ index ], next[ index - 1 ] ];
												return next;
											} )
										}
									>
										{ __( 'Hoch', 'wiedenroth-technologies-blockforge' ) }
									</Button>
									<Button
										variant="tertiary"
										disabled={ index >= rows.length - 1 }
										onClick={ () =>
											setRows( ( current ) => {
												const next = [ ...current ];
												[ next[ index + 1 ], next[ index ] ] = [ next[ index ], next[ index + 1 ] ];
												return next;
											} )
										}
									>
										{ __( 'Runter', 'wiedenroth-technologies-blockforge' ) }
									</Button>
									<Button
										isDestructive
										variant="tertiary"
										disabled={ rows.length <= 1 }
										onClick={ () => setRows( ( current ) => current.filter( ( _, i ) => i !== index ) ) }
									>
										{ __( 'Entfernen', 'wiedenroth-technologies-blockforge' ) }
									</Button>
								</div>
							</div>
						) ) }
					</div>
					<div className="wtbf-options-editor-footer">
						<Button
							variant="secondary"
							onClick={ () => setRows( ( current ) => [ ...current, { value: '', label: '' } ] ) }
						>
							{ __( '+ Option', 'wiedenroth-technologies-blockforge' ) }
						</Button>
						<div className="wtbf-options-editor-footer__right">
							<Button variant="tertiary" onClick={ () => setOpen( false ) }>
								{ __( 'Abbrechen', 'wiedenroth-technologies-blockforge' ) }
							</Button>
							<Button variant="primary" onClick={ save }>
								{ __( 'Übernehmen', 'wiedenroth-technologies-blockforge' ) }
							</Button>
						</div>
					</div>
				</Modal>
			) : null }
		</>
	);
}
