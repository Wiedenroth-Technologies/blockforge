import { store, getContext, getElement } from '@wordpress/interactivity';

/**
 * @param {HTMLInputElement|HTMLTextAreaElement|HTMLSelectElement} el
 * @return {string}
 */
function fieldValue( el ) {
	if ( el instanceof HTMLInputElement && el.type === 'checkbox' ) {
		return el.checked ? el.value || '1' : '';
	}
	if ( el instanceof HTMLInputElement && el.type === 'radio' ) {
		return el.checked ? el.value || '' : null;
	}
	return el.value || '';
}

/**
 * @param {HTMLFormElement} form
 * @param {Record<string, unknown>} context
 */
function syncValues( form, context ) {
	const values = { ...( context.values || {} ) };
	form.querySelectorAll( 'input[name], textarea[name], select[name]' ).forEach( ( el ) => {
		if ( ! ( el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement || el instanceof HTMLSelectElement ) ) {
			return;
		}
		const name = el.name;
		if ( ! name || name.startsWith( 'wtbf_' ) || name.startsWith( 'sentrygate' ) ) {
			return;
		}
		const next = fieldValue( el );
		if ( next === null ) {
			if ( ! Object.prototype.hasOwnProperty.call( values, name ) ) {
				values[ name ] = '';
			}
			return;
		}
		values[ name ] = next;
	} );
	context.values = values;
	applyConditionalVisibility( form, values );
}

/**
 * @param {Element|null} wrap
 * @return {Array<{field:string,values:string[]}>}
 */
function readRules( wrap ) {
	if ( ! ( wrap instanceof HTMLElement ) ) {
		return [];
	}
	const raw = wrap.getAttribute( 'data-wtbf-show-when' ) || '';
	if ( ! raw ) {
		// Legacy attributes.
		const field = wrap.getAttribute( 'data-wtbf-show-when-field' ) || '';
		const values = ( wrap.getAttribute( 'data-wtbf-show-when-values' ) || '' )
			.split( ',' )
			.map( ( part ) => part.trim() )
			.filter( Boolean );
		return field && values.length ? [ { field, values } ] : [];
	}
	try {
		const parsed = JSON.parse( raw );
		if ( ! Array.isArray( parsed ) ) {
			return [];
		}
		return parsed
			.map( ( rule ) => ( {
				field: typeof rule?.field === 'string' ? rule.field : '',
				values: Array.isArray( rule?.values ) ? rule.values.map( String ) : [],
			} ) )
			.filter( ( rule ) => rule.field && rule.values.length );
	} catch ( err ) {
		return [];
	}
}

/**
 * @param {Element|null} wrap
 * @param {Record<string, unknown>} values
 * @return {boolean}
 */
function wrapIsVisible( wrap, values ) {
	const rules = readRules( wrap );
	if ( ! rules.length ) {
		return true;
	}
	return rules.every( ( rule ) => {
		const current = typeof values[ rule.field ] === 'string' ? values[ rule.field ] : '';
		return rule.values.includes( current );
	} );
}

/**
 * @param {HTMLFormElement} form
 * @param {Record<string, unknown>} values
 */
function applyConditionalVisibility( form, values ) {
	const selector = [
		'.wtbf-form-field--conditional',
		'.wp-block-wt-form-field.wtbf-form-field--conditional',
		'.wtbf-form-group--conditional',
		'.wp-block-wt-form-group.wtbf-form-group--conditional',
	].join( ', ' );

	form.querySelectorAll( selector ).forEach( ( wrap ) => {
		if ( ! ( wrap instanceof HTMLElement ) ) {
			return;
		}
		const visible = wrapIsVisible( wrap, values );
		wrap.classList.toggle( 'is-visible', visible );
		wrap.querySelectorAll( 'input, textarea, select' ).forEach( ( el ) => {
			if ( ! ( el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement || el instanceof HTMLSelectElement ) ) {
				return;
			}
			el.disabled = ! visible;
			if ( ! el.hasAttribute( 'data-wtbf-required' ) ) {
				return;
			}
			if ( visible ) {
				el.setAttribute( 'required', '' );
				el.setAttribute( 'aria-required', 'true' );
			} else {
				el.removeAttribute( 'required' );
			}
		} );
	} );
}

store(
	'wt/form',
	{
		state: {
			get isSubmitting() {
				return getContext().status === 'submitting';
			},
			get isSuccess() {
				return getContext().status === 'success';
			},
			get isError() {
				return getContext().status === 'error';
			},
			get statusHidden() {
				return getContext().message ? null : true;
			},
			get fieldsHidden() {
				return getContext().status === 'success' ? true : null;
			},
			get message() {
				return getContext().message || '';
			},
		},
		actions: {
			syncValues() {
				const context = getContext();
				const { ref } = getElement();
				const form =
					ref instanceof HTMLFormElement
						? ref
						: ref instanceof Element
							? ref.closest( 'form' )
							: null;
				if ( form instanceof HTMLFormElement ) {
					syncValues( form, context );
				}
			},
			*submit( event ) {
				event.preventDefault();

				const context = getContext();
				if ( context.status === 'submitting' || context.status === 'success' ) {
					return;
				}

				const { ref } = getElement();
				if ( ! ( ref instanceof HTMLFormElement ) ) {
					return;
				}

				syncValues( ref, context );

				if ( typeof ref.checkValidity === 'function' && ! ref.checkValidity() ) {
					ref.reportValidity();
					return;
				}

				const values = {};
				ref.querySelectorAll( 'input, textarea, select' ).forEach( ( el ) => {
					const name = el.name;
					if ( ! name || name.startsWith( 'wtbf_' ) || name.startsWith( 'sentrygate' ) ) {
						return;
					}
					if ( el.disabled ) {
						return;
					}
					const wrap = el.closest(
						'.wtbf-form-field--conditional, .wp-block-wt-form-field.wtbf-form-field--conditional, .wtbf-form-group--conditional, .wp-block-wt-form-group.wtbf-form-group--conditional'
					);
					if ( wrap && ! wrap.classList.contains( 'is-visible' ) ) {
						return;
					}
					if ( el.type === 'checkbox' ) {
						values[ name ] = el.checked ? el.value || '1' : '';
						return;
					}
					if ( el.type === 'radio' ) {
						if ( ! Object.prototype.hasOwnProperty.call( values, name ) ) {
							values[ name ] = '';
						}
						if ( el.checked ) {
							values[ name ] = el.value || '';
						}
						return;
					}
					values[ name ] = el.value;
				} );

				context.status = 'submitting';
				context.message = '';

				const selected = ref.querySelector( 'input[name="sentrygate_choice"]:checked' );

				try {
					const response = yield fetch( context.restUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
						},
						body: JSON.stringify( {
							formId: context.formId,
							postId: context.postId,
							nonce: context.nonce,
							t: Number( ref.elements.wtbf_t?.value || context.t || 0 ),
							hp: ref.elements.wtbf_hp?.value || '',
							sentrygateToken:
								ref.elements.sentrygate_challenge_token?.value || '',
							sentrygateChoice: selected ? selected.value : '',
							values,
						} ),
					} );

					const data = yield response.json();
					if ( ! response.ok ) {
						context.status = 'error';
						context.message = data?.message || context.errorMessage;
						if ( typeof window.SentryGateFormChallenge?.refresh === 'function' ) {
							window.SentryGateFormChallenge.refresh( ref );
						}
						return;
					}

					context.status = 'success';
					context.message = data?.message || context.successMessage;
					ref.reset();
					syncValues( ref, context );
					if ( typeof window.SentryGateFormChallenge?.refresh === 'function' ) {
						window.SentryGateFormChallenge.refresh( ref );
					}
				} catch ( err ) {
					context.status = 'error';
					context.message = context.errorMessage;
					if ( typeof window.SentryGateFormChallenge?.refresh === 'function' ) {
						window.SentryGateFormChallenge.refresh( ref );
					}
				}
			},
		},
	},
	{ lock: true }
);
