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
						? __( 'Edit options', 'wiedenroth-technologies-blockforge' ) + ` (${ count })`
						: __( 'Add options', 'wiedenroth-technologies-blockforge' ) }
				</Button>
				{ count ? (
					<p className="wtbf-options-editor-preview">
						{ optionLines( value )
							.map( ( row ) => row.label )
							.join( ' · ' ) }
					</p>
				) : (
					<p className="wtbf-options-editor-preview">
						{ __( 'No options yet.', 'wiedenroth-technologies-blockforge' ) }
					</p>
				) }
			</div>
			{ open ? (
				<Modal
					title={ __( 'Selection options', 'wiedenroth-technologies-blockforge' ) }
					onRequestClose={ () => setOpen( false ) }
					className="wtbf-options-editor-modal"
				>
					<p className="wtbf-options-editor-help">
						{ __( 'The label is visible to visitors. The internal value is set automatically.', 'wiedenroth-technologies-blockforge' ) }
					</p>
					<div className="wtbf-options-editor-list">
						{ rows.map( ( row, index ) => (
							<div className="wtbf-options-editor-row" key={ `opt-${ index }` }>
								<TextControl
									label={ __( 'Label', 'wiedenroth-technologies-blockforge' ) }
									value={ row.label }
									onChange={ ( next ) => updateRow( index, 'label', next ) }
								/>
								<TextControl
									label={ __( 'Value (technical)', 'wiedenroth-technologies-blockforge' ) }
									value={ row.value }
									onChange={ ( next ) => updateRow( index, 'value', next ) }
									help={ __( 'Change only if you intentionally need to control the stored value.', 'wiedenroth-technologies-blockforge' ) }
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
										{ __( 'Up', 'wiedenroth-technologies-blockforge' ) }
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
										{ __( 'Down', 'wiedenroth-technologies-blockforge' ) }
									</Button>
									<Button
										isDestructive
										variant="tertiary"
										disabled={ rows.length <= 1 }
										onClick={ () => setRows( ( current ) => current.filter( ( _, i ) => i !== index ) ) }
									>
										{ __( 'Remove', 'wiedenroth-technologies-blockforge' ) }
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
								{ __( 'Cancel', 'wiedenroth-technologies-blockforge' ) }
							</Button>
							<Button variant="primary" onClick={ save }>
								{ __( 'Apply', 'wiedenroth-technologies-blockforge' ) }
							</Button>
						</div>
					</div>
				</Modal>
			) : null }
		</>
	);
}
