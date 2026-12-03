import { __ } from '@wordpress/i18n';
import { Button, PanelBody, TextControl } from '@wordpress/components';
import { useMemo, useState } from '@wordpress/element';
import { select, useDispatch, useSelect } from '@wordpress/data';
import { groupIdFromLabel } from './shared';
import VisibilityControls from './visibility-controls';

function normalizeGroups( groups ) {
	return Array.isArray( groups ) ? groups.filter( ( group ) => group && group.id ) : [];
}

export default function GroupsPanel( { clientId, fieldGroups, setAttributes } ) {
	const [ draftLabel, setDraftLabel ] = useState( '' );
	const { updateBlockAttributes } = useDispatch( 'core/block-editor' );

	const { siblings, usedGroupIds } = useSelect(
		( select ) => {
			const { getBlocks, getBlockAttributes } = select( 'core/block-editor' );
			const children = getBlocks( clientId );
			const fields = [];
			const used = new Set();
			children.forEach( ( block ) => {
				if ( block.name !== 'wt/form-field' ) {
					return;
				}
				const attrs = getBlockAttributes( block.clientId ) || block.attributes || {};
				const id = String( attrs.fieldId || '' ).trim();
				const type = String( attrs.type || 'text' );
				const groupId = String( attrs.groupId || '' ).trim();
				if ( groupId ) {
					used.add( groupId );
				}
				if ( id && type !== 'heading' ) {
					fields.push( {
						clientId: block.clientId,
						fieldId: id,
						label: String( attrs.label || id ).trim() || id,
						type,
						options: String( attrs.options || '' ),
					} );
				}
			} );
			return { siblings: fields, usedGroupIds: [ ...used ] };
		},
		[ clientId ]
	);

	const groups = useMemo( () => {
		const map = new Map();
		normalizeGroups( fieldGroups ).forEach( ( group ) => {
			map.set( group.id, {
				id: group.id,
				label: group.label || group.id,
				showWhenField: group.showWhenField || '',
				showWhenValue: group.showWhenValue || '',
			} );
		} );
		usedGroupIds.forEach( ( id ) => {
			if ( ! map.has( id ) ) {
				map.set( id, {
					id,
					label: id,
					showWhenField: '',
					showWhenValue: '',
				} );
			}
		} );
		return [ ...map.values() ];
	}, [ fieldGroups, usedGroupIds ] );

	const saveGroups = ( next ) => {
		setAttributes( { fieldGroups: next } );
	};

	const updateGroup = ( id, patch ) => {
		const exists = groups.some( ( group ) => group.id === id );
		const next = exists
			? groups.map( ( group ) => ( group.id === id ? { ...group, ...patch } : group ) )
			: [ ...groups, { id, label: id, showWhenField: '', showWhenValue: '', ...patch } ];
		saveGroups( next );
	};

	const addGroup = () => {
		const label = draftLabel.trim();
		if ( ! label ) {
			return;
		}
		let id = groupIdFromLabel( label );
		const existingIds = new Set( groups.map( ( group ) => group.id ) );
		if ( existingIds.has( id ) ) {
			id = `${ id }_${ Date.now().toString( 36 ).slice( -3 ) }`;
		}
		saveGroups( [
			...groups,
			{ id, label, showWhenField: '', showWhenValue: '' },
		] );
		setDraftLabel( '' );
	};

	const removeGroup = ( id ) => {
		saveGroups( groups.filter( ( group ) => group.id !== id ) );
		select( 'core/block-editor' )
			.getBlocks( clientId )
			.forEach( ( block ) => {
				if ( block.name !== 'wt/form-field' ) {
					return;
				}
				const attrs = block.attributes || {};
				if ( attrs.groupId === id ) {
					updateBlockAttributes( block.clientId, { groupId: '' } );
				}
			} );
	};

	return (
		<PanelBody title={ __( 'Gruppen', 'wiedenroth-technologies-blockforge' ) } initialOpen={ groups.length > 0 }>
			<p className="wtbf-groups-help">
				{ __( 'Felder einer Gruppe zuordnen, dann hier festlegen, wann die ganze Gruppe sichtbar ist.', 'wiedenroth-technologies-blockforge' ) }
			</p>
			{ groups.map( ( group ) => (
				<div className="wtbf-group-card" key={ group.id }>
					<TextControl
						label={ __( 'Gruppenname', 'wiedenroth-technologies-blockforge' ) }
						value={ group.label }
						onChange={ ( value ) => updateGroup( group.id, { label: value } ) }
					/>
					<VisibilityControls
						showWhenField={ group.showWhenField }
						showWhenValue={ group.showWhenValue }
						siblings={ siblings }
						onChange={ ( patch ) => updateGroup( group.id, patch ) }
						emptyLabel={ __( 'Gruppe immer sichtbar', 'wiedenroth-technologies-blockforge' ) }
					/>
					<Button isDestructive variant="tertiary" onClick={ () => removeGroup( group.id ) }>
						{ __( 'Gruppe entfernen', 'wiedenroth-technologies-blockforge' ) }
					</Button>
				</div>
			) ) }
			<div className="wtbf-group-add">
				<TextControl
					label={ __( 'Neue Gruppe', 'wiedenroth-technologies-blockforge' ) }
					value={ draftLabel }
					onChange={ setDraftLabel }
					placeholder={ __( 'z. B. Partnerangaben', 'wiedenroth-technologies-blockforge' ) }
				/>
				<Button variant="secondary" onClick={ addGroup } disabled={ ! draftLabel.trim() }>
					{ __( 'Gruppe anlegen', 'wiedenroth-technologies-blockforge' ) }
				</Button>
			</div>
		</PanelBody>
	);
}
