import { __ } from '@wordpress/i18n';
import { LinkControl } from '@wordpress/block-editor';
import { BaseControl, Button, Modal } from '@wordpress/components';
import { useState } from '@wordpress/element';

/**
 * Compact link picker: preview in the inspector, search/edit in a dialog.
 *
 * @param {Object}   props
 * @param {string}   props.label
 * @param {string}   props.value
 * @param {Function} props.onChange
 * @param {string}   [props.help]
 * @param {string}   [props.searchInputPlaceholder]
 */
export default function LinkField( {
	label,
	value,
	onChange,
	help,
	searchInputPlaceholder = __( 'Seite oder Beitrag suchen…', 'wiedenroth-technologies-blockforge' ),
} ) {
	const [ open, setOpen ] = useState( false );
	const url = typeof value === 'string' ? value : '';

	return (
		<>
			<BaseControl
				label={ label }
				help={ help }
				className="wtbf-link-field"
				__nextHasNoMarginBottom
			>
				<div className="wtbf-link-field__row">
					{ url ? (
						<code className="wtbf-link-field__url" title={ url }>
							{ url }
						</code>
					) : (
						<span className="wtbf-link-field__empty">
							{ __( 'Kein Link gesetzt', 'wiedenroth-technologies-blockforge' ) }
						</span>
					) }
					<div className="wtbf-link-field__actions">
						<Button
							variant="secondary"
							size="small"
							onClick={ () => setOpen( true ) }
						>
							{ url
								? __( 'Ändern', 'wiedenroth-technologies-blockforge' )
								: __( 'Link wählen', 'wiedenroth-technologies-blockforge' ) }
						</Button>
						{ url ? (
							<Button
								variant="tertiary"
								size="small"
								isDestructive
								onClick={ () => onChange( '' ) }
							>
								{ __( 'Entfernen', 'wiedenroth-technologies-blockforge' ) }
							</Button>
						) : null }
					</div>
				</div>
			</BaseControl>
			{ open ? (
				<Modal
					title={ label || __( 'Link', 'wiedenroth-technologies-blockforge' ) }
					onRequestClose={ () => setOpen( false ) }
					className="wtbf-link-field-modal"
				>
					<p className="wtbf-link-field-modal__help">
						{ __(
							'Suche nach einer Seite oder einem Beitrag, oder gib eine URL ein.',
							'wiedenroth-technologies-blockforge'
						) }
					</p>
					<div className="wtbf-link-field-modal__control">
						<LinkControl
							value={ url ? { url } : undefined }
							onChange={ ( next ) => {
								onChange( next?.url || '' );
								setOpen( false );
							} }
							onRemove={
								url
									? () => {
											onChange( '' );
											setOpen( false );
									  }
									: undefined
							}
							settings={ [] }
							showInitialSuggestions
							searchInputPlaceholder={ searchInputPlaceholder }
						/>
					</div>
					<div className="wtbf-link-field-modal__footer">
						<Button variant="tertiary" onClick={ () => setOpen( false ) }>
							{ __( 'Schließen', 'wiedenroth-technologies-blockforge' ) }
						</Button>
					</div>
				</Modal>
			) : null }
		</>
	);
}
