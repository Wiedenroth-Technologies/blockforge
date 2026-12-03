import { __ } from '@wordpress/i18n';
import {
	InspectorControls,
	useBlockEditContext,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { createBlock } from '@wordpress/blocks';
import { useDispatch, useSelect } from '@wordpress/data';
import VisibilityControls from '../form/visibility-controls';

function GroupAppender() {
	const { clientId } = useBlockEditContext();
	const { insertBlock } = useDispatch( 'core/block-editor' );

	return (
		<button
			type="button"
			className="wtbf-editor-add"
			onClick={ () =>
				insertBlock(
					createBlock( 'wt/form-field', {
						fieldId: `f${ Date.now().toString( 36 ) }`,
						type: 'text',
						label: '',
						required: false,
						width: 'full',
					} ),
					undefined,
					clientId
				)
			}
		>
			{ __( '+ Feld hinzufügen', 'wiedenroth-technologies-blockforge' ) }
		</button>
	);
}

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { label, help, showWhenField, showWhenValue } = attributes;
	const isConditional = !! ( showWhenField && String( showWhenField ).trim() );

	const siblings = useSelect(
		( selectApi ) => {
			const { getBlockRootClientId, getBlocks, getBlockAttributes } = selectApi( 'core/block-editor' );
			const formId = getBlockRootClientId( clientId );
			if ( ! formId ) {
				return [];
			}
			const out = [];
			const walk = ( blocks ) => {
				blocks.forEach( ( block ) => {
					if ( block.name === 'wt/form-field' ) {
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

	const blockProps = useBlockProps( {
		className: `wtbf-form-group${ isConditional ? ' wtbf-form-group--conditional' : '' }`,
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wtbf-form-group__fields' },
		{
			allowedBlocks: [ 'wt/form-field' ],
			template: [
				[
					'wt/form-field',
					{
						fieldId: 'group_field',
						type: 'text',
						label: '',
						width: 'full',
					},
				],
			],
			templateLock: false,
			renderAppender: GroupAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Gruppe', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Gruppenname', 'wiedenroth-technologies-blockforge' ) }
						value={ label || '' }
						onChange={ ( value ) => setAttributes( { label: value } ) }
						placeholder={ __( 'z. B. Partnerangaben', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextControl
						label={ __( 'Hinweis', 'wiedenroth-technologies-blockforge' ) }
						value={ help || '' }
						onChange={ ( value ) => setAttributes( { help: value } ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Sichtbarkeit', 'wiedenroth-technologies-blockforge' ) } initialOpen={ isConditional }>
					<p className="wtbf-groups-help">
						{ __( 'Steuert alle Felder in dieser Gruppe gemeinsam.', 'wiedenroth-technologies-blockforge' ) }
					</p>
					<VisibilityControls
						showWhenField={ showWhenField }
						showWhenValue={ showWhenValue }
						siblings={ siblings }
						onChange={ ( patch ) => setAttributes( patch ) }
						emptyLabel={ __( 'Gruppe immer sichtbar', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="wtbf-form-group__head">
					<strong className="wtbf-form-group__title">
						{ label || __( 'Gruppe', 'wiedenroth-technologies-blockforge' ) }
					</strong>
					{ isConditional ? (
						<span className="wtbf-form-group__badge">
							{ __( 'bedingt sichtbar', 'wiedenroth-technologies-blockforge' ) }
						</span>
					) : null }
					{ help ? <p className="wtbf-form-field__help">{ help }</p> : null }
				</div>
				<div { ...innerBlocksProps } />
			</div>
		</>
	);
}
