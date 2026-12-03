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
				{ __( '+ Field', 'wiedenroth-technologies-blockforge' ) }
			</button>
			<button
				type="button"
				className="wtbf-editor-add wtbf-editor-add--group"
				onClick={ () =>
					insertBlock(
						createBlock( 'wt/form-group', {
							label: __( 'New group', 'wiedenroth-technologies-blockforge' ),
						} ),
						undefined,
						clientId
					)
				}
			>
				{ __( '+ Group', 'wiedenroth-technologies-blockforge' ) }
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
				<PanelBody title={ __( 'Delivery', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Recipient', 'wiedenroth-technologies-blockforge' ) }
						type="email"
						value={ recipient || '' }
						onChange={ ( value ) => setAttributes( { recipient: value } ) }
						help={ __( 'Blank uses the website administrator email. The address is not displayed on the website.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextControl
						label={ __( 'Email subject', 'wiedenroth-technologies-blockforge' ) }
						value={ subject || '' }
						onChange={ ( value ) => setAttributes( { subject: value } ) }
						placeholder={ __( 'Message from the website', 'wiedenroth-technologies-blockforge' ) }
					/>
					<SelectControl
						label={ __( 'Email content', 'wiedenroth-technologies-blockforge' ) }
						value={ mailContent || 'full' }
						options={ [
							{
								label: __( 'Full form', 'wiedenroth-technologies-blockforge' ),
								value: 'full',
							},
							{
								label: __( 'Notification only', 'wiedenroth-technologies-blockforge' ),
								value: 'notice',
							},
						] }
						onChange={ ( value ) => setAttributes( { mailContent: value } ) }
						help={ __( 'Email is usually unencrypted. With “Notification only,” the data remains in the dashboard and the email contains only a notice and a link.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<ToggleControl
						label={ __( 'Keep submissions permanently', 'wiedenroth-technologies-blockforge' ) }
						checked={ !! retainEntries }
						onChange={ ( value ) => setAttributes( { retainEntries: !! value } ) }
						help={ __( 'When active, entries are not automatically deleted after one year (e.g., membership applications).', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Text', 'wiedenroth-technologies-blockforge' ) }>
					<TextControl
						label={ __( 'Button', 'wiedenroth-technologies-blockforge' ) }
						value={ submitLabel || '' }
						onChange={ ( value ) => setAttributes( { submitLabel: value } ) }
						placeholder={ __( 'Send', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextareaControl
						label={ __( 'Success', 'wiedenroth-technologies-blockforge' ) }
						value={ successMessage || '' }
						onChange={ ( value ) => setAttributes( { successMessage: value } ) }
						placeholder={ __( 'Thank you. We received your message.', 'wiedenroth-technologies-blockforge' ) }
					/>
					<TextareaControl
						label={ __( 'Error', 'wiedenroth-technologies-blockforge' ) }
						value={ errorMessage || '' }
						onChange={ ( value ) => setAttributes( { errorMessage: value } ) }
						placeholder={ __( 'The message could not be sent. Please try again later.', 'wiedenroth-technologies-blockforge' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'wiedenroth-technologies-blockforge' ) }>
					<SelectControl
						label={ __( 'Background', 'wiedenroth-technologies-blockforge' ) }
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
							{ __( 'An optional security challenge is shown on the website when a compatible security plugin is active.', 'wiedenroth-technologies-blockforge' ) }
						</p>
					) : null }
					<span className="wtbf-form__submit">{ submitLabel || __( 'Send', 'wiedenroth-technologies-blockforge' ) }</span>
				</div>
			</div>
		</>
	);
}
