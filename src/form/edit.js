import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockEditContext, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, TextareaControl, ToggleControl } from '@wordpress/components';
import { useEffect } from '@wordpress/element';
import { useInstanceId } from '@wordpress/compose';
import { createBlock } from '@wordpress/blocks';
import { useDispatch } from '@wordpress/data';
import { SURFACE_OPTIONS, surfaceClass } from '../surface';

const TEMPLATE = [
	[ 'wt/form-field', { fieldId: 'name', type: 'text', label: 'Name', required: true, width: 'half' } ],
	[ 'wt/form-field', { fieldId: 'email', type: 'email', label: 'E-Mail', required: true, width: 'half' } ],
	[ 'wt/form-field', { fieldId: 'message', type: 'textarea', label: 'Nachricht', required: true, width: 'full' } ],
	[
		'wt/form-field',
		{
			fieldId: 'privacy',
			type: 'checkbox',
			label: 'Ich willige ein, dass meine Angaben zur Bearbeitung der Anfrage gespeichert werden.',
			required: true,
			width: 'full',
		},
	],
];

function FormAppender() {
	const { clientId } = useBlockEditContext();
	const { insertBlock } = useDispatch( 'core/block-editor' );

	return (
		<div className="wtbf-editor-add-row">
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
				{ __( '+ Feld', 'wiedenroth-technologies-blockforge' ) }
			</button>
			<button
				type="button"
				className="wtbf-editor-add wtbf-editor-add--group"
				onClick={ () =>
					insertBlock(
						createBlock( 'wt/form-group', {
							label: __( 'Neue Gruppe', 'wiedenroth-technologies-blockforge' ),
						} ),
						undefined,
						clientId
					)
				}
			>
				{ __( '+ Gruppe', 'wiedenroth-technologies-blockforge' ) }
			</button>
		</div>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { formId, recipient, subject, mailContent, retainEntries, submitLabel, successMessage, errorMessage, surface } = attributes;
	const instanceId = useInstanceId( Edit, 'wtbf-form' );

	useEffect( () => {
		if ( ! formId ) {
			setAttributes( { formId: instanceId } );
		}
	}, [ formId, instanceId, setAttributes ] );

	const blockProps = useBlockProps( {
		className: `wtbf-form ${ surfaceClass( surface ) }`,
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wtbf-form__fields' },
		{
			allowedBlocks: [ 'wt/form-field', 'wt/form-group' ],
			template: TEMPLATE,
			renderAppender: FormAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Versand', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Empfänger', 'wiedenroth-technologies-blockforge' ) }
						type="email"
						value={ recipient || '' }
						onChange={ ( value ) => setAttributes( { recipient: value } ) }
						help={ __( 'Leer = Admin-E-Mail der Website. Die Adresse erscheint nicht auf der Website.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextControl
						label={ __( 'Betreff der E-Mail', 'wiedenroth-technologies-blockforge' ) }
						value={ subject || '' }
						onChange={ ( value ) => setAttributes( { subject: value } ) }
						placeholder={ __( 'Nachricht über die Website', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Inhalt der E-Mail', 'wiedenroth-technologies-blockforge' ) }
						value={ mailContent || 'full' }
						options={ [
							{
								label: __( 'Ganzes Formular', 'wiedenroth-technologies-blockforge' ),
								value: 'full',
							},
							{
								label: __( 'Nur Benachrichtigung', 'wiedenroth-technologies-blockforge' ),
								value: 'notice',
							},
						] }
						onChange={ ( value ) => setAttributes( { mailContent: value } ) }
						help={ __( 'E-Mails sind meist unverschlüsselt. Bei „Nur Benachrichtigung“ bleiben die Angaben im Backend; die Mail enthält nur einen Hinweis und einen Link.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<ToggleControl
						label={ __( 'Eingänge dauerhaft behalten', 'wiedenroth-technologies-blockforge' ) }
						checked={ !! retainEntries }
						onChange={ ( value ) => setAttributes( { retainEntries: !! value } ) }
						help={ __( 'Wenn aktiv, werden Einträge nicht nach einem Jahr automatisch gelöscht (z. B. Mitgliedsanträge).', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Texte', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Button', 'wiedenroth-technologies-blockforge' ) }
						value={ submitLabel || '' }
						onChange={ ( value ) => setAttributes( { submitLabel: value } ) }
						placeholder={ __( 'Senden', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextareaControl
						label={ __( 'Erfolg', 'wiedenroth-technologies-blockforge' ) }
						value={ successMessage || '' }
						onChange={ ( value ) => setAttributes( { successMessage: value } ) }
						placeholder={ __( 'Danke, deine Nachricht ist bei uns angekommen.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextareaControl
						label={ __( 'Fehler', 'wiedenroth-technologies-blockforge' ) }
						value={ errorMessage || '' }
						onChange={ ( value ) => setAttributes( { errorMessage: value } ) }
						placeholder={ __( 'Die Nachricht konnte nicht gesendet werden. Bitte versuche es später erneut.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Darstellung', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Hintergrund', 'wiedenroth-technologies-blockforge' ) }
						value={ surface || 'navy' }
						options={ SURFACE_OPTIONS }
						onChange={ ( value ) => setAttributes( { surface: value } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div { ...innerBlocksProps } />
				<div className="wtbf-form__footer">
					{ window.wtbfEditor?.sentrygateForms ? (
						<p className="wtbf-form__captcha-note">
							{ __( 'Symbolprüfung (SentryGate) erscheint auf der Website.', 'wiedenroth-technologies-blockforge' ) }
						</p>
					) : null }
					<span className="wtbf-form__submit">{ submitLabel || __( 'Senden', 'wiedenroth-technologies-blockforge' ) }</span>
				</div>
			</div>
		</>
	);
}
