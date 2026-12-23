import { store, getContext, getElement } from '@wordpress/interactivity';

/**
 * @param {HTMLInputElement|HTMLTextAreaElement|HTMLSelectElement} el
 * @return {string|null}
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

const RANKING_CSS = `
:host { display: block; container-type: inline-size; }
* { box-sizing: border-box; }
.head { margin: 0.35rem 0 0.35rem; font-size: 0.8em; font-weight: 600; letter-spacing: 0.02em; text-transform: uppercase; opacity: 0.72; }
.list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.45rem; min-height: 2.9rem; }
.ranked { padding: 0.4rem; border: 1px dashed color-mix(in srgb, currentColor 30%, transparent); border-radius: 1rem; }
.ranked.has-items { border-style: solid; border-color: color-mix(in srgb, currentColor 18%, transparent); }
.full { margin: 0.45rem 0 0; font-size: 0.9em; font-weight: 600; }
.full[hidden] { display: none; }
.empty { margin: 0; padding: 0.55rem 0.5rem; font-size: 0.9em; opacity: 0.72; }
.item { display: flex; align-items: center; gap: 0.55rem; padding: 0.4rem 0.45rem 0.4rem 0.35rem; border: 1px solid color-mix(in srgb, currentColor 18%, transparent); border-radius: 0.85rem; background: color-mix(in srgb, #fff 8%, transparent); user-select: none; -webkit-user-select: none; }
.pool .item { opacity: 0.82; }
.item.is-dragging { opacity: 1; position: relative; z-index: 2; box-shadow: 0 0.5rem 1.4rem rgb(0 0 0 / 0.28); background: color-mix(in srgb, #fff 18%, transparent); cursor: grabbing; }
.handle { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 1.9rem; height: 2.5rem; border-radius: 0.6rem; cursor: grab; touch-action: none; opacity: 0.7; }
.handle svg { width: 1rem; height: 1rem; fill: currentColor; }
.rank { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 1.8rem; height: 1.8rem; border-radius: 50%; background: color-mix(in srgb, currentColor 22%, transparent); font-weight: 700; font-size: 0.9em; }
.text { flex: 1 1 auto; min-width: 0; overflow-wrap: break-word; hyphens: auto; line-height: 1.3; font-weight: 500; }
.actions { flex: 0 0 auto; display: flex; gap: 0.3rem; }
button { display: inline-flex; align-items: center; justify-content: center; min-width: 2.5rem; height: 2.5rem; padding: 0 0.6rem; border: 1px solid color-mix(in srgb, currentColor 28%, transparent); border-radius: 0.65rem; background: transparent; color: inherit; font: inherit; font-size: 0.9em; font-weight: 600; cursor: pointer; }
button:hover { background: color-mix(in srgb, currentColor 12%, transparent); }
button:focus-visible { outline: 3px solid currentColor; outline-offset: 2px; }
button:disabled { opacity: 0.35; cursor: default; }
button svg { width: 1.05rem; height: 1.05rem; fill: currentColor; }
.add { padding: 0 0.85rem; }
.sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
:host([disabled]) { opacity: 0.5; pointer-events: none; }
@container (max-width: 30rem) {
	.ranked .item { flex-wrap: wrap; row-gap: 0.3rem; }
	.ranked .text { flex-basis: calc(100% - 5rem); }
	.ranked .actions { flex-basis: 100%; justify-content: flex-end; }
}
`;

const ICONS = {
	handle: '<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="5.5" cy="3.5" r="1.4"/><circle cx="10.5" cy="3.5" r="1.4"/><circle cx="5.5" cy="8" r="1.4"/><circle cx="10.5" cy="8" r="1.4"/><circle cx="5.5" cy="12.5" r="1.4"/><circle cx="10.5" cy="12.5" r="1.4"/></svg>',
	up: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 3.5 13.2 9l-1.1 1.1L8 5.8l-4.1 4.3L2.8 9z"/></svg>',
	down: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 12.5 2.8 7l1.1-1.1L8 10.2l4.1-4.3L13.2 7z"/></svg>',
	remove: '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.2 3.1 3.8 3.8 3.8-3.8 1.1 1.1L9.1 8l3.8 3.8-1.1 1.1L8 9.1l-3.8 3.8-1.1-1.1L6.9 8 3.1 4.2z"/></svg>',
};

/**
 * Drag-and-drop ranking field. The UI lives in a shadow root so the
 * Interactivity API never re-renders it; the light-DOM hidden input
 * carries the ranked option values as a JSON array.
 *
 * @param {HTMLElement} host
 */
function initRanking( host ) {
	if ( host.shadowRoot || typeof host.attachShadow !== 'function' ) {
		return;
	}
	const input = host.querySelector( 'input.wtbf-ranking__value' );
	if ( ! ( input instanceof HTMLInputElement ) ) {
		return;
	}
	const options = Array.from( host.querySelectorAll( '.wtbf-ranking__fallback li' ) ).map( ( li ) => ( {
		value: li.getAttribute( 'data-value' ) || '',
		label: li.textContent?.trim() || '',
	} ) ).filter( ( option ) => option.value );
	const byValue = new Map( options.map( ( option ) => [ option.value, option ] ) );
	const t = ( key, fallback ) => host.getAttribute( `data-label-${ key }` ) || fallback;
	const max = Math.max( 0, parseInt( host.getAttribute( 'data-max' ) || '0', 10 ) || 0 );
	const isFull = () => max > 0 && ranked.length >= max;

	let ranked = [];
	try {
		const initial = JSON.parse( input.value || '[]' );
		if ( Array.isArray( initial ) ) {
			ranked = initial.map( String ).filter( ( value ) => byValue.has( value ) );
			if ( max > 0 ) {
				ranked = ranked.slice( 0, max );
			}
		}
	} catch ( err ) {
		ranked = [];
	}

	const root = host.attachShadow( { mode: 'open' } );
	root.innerHTML = `<style>${ RANKING_CSS }</style>
		<p class="head" id="h-ranked"></p>
		<ol class="list ranked" aria-labelledby="h-ranked"></ol>
		<p class="head" id="h-pool"></p>
		<p class="full" hidden></p>
		<ul class="list pool" aria-labelledby="h-pool"></ul>
		<span class="sr" aria-live="polite"></span>`;
	root.getElementById( 'h-ranked' ).textContent = t( 'ranked', 'Your ranking' );
	root.getElementById( 'h-pool' ).textContent = t( 'pool', 'Not selected' );
	const rankedList = root.querySelector( '.ranked' );
	const poolList = root.querySelector( '.pool' );
	const live = root.querySelector( '[aria-live]' );
	const fullNote = root.querySelector( '.full' );
	fullNote.textContent = t( 'full', '' );

	const announce = ( text ) => {
		live.textContent = '';
		window.setTimeout( () => {
			live.textContent = text;
		}, 30 );
	};

	const commit = () => {
		input.value = ranked.length ? JSON.stringify( ranked ) : '';
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	};

	const button = ( cls, html, label, action, value, disabled = false ) => {
		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = cls;
		btn.innerHTML = html;
		btn.setAttribute( 'aria-label', label );
		btn.title = label;
		btn.dataset.action = action;
		btn.dataset.value = value;
		btn.disabled = disabled;
		return btn;
	};

	const render = ( focus ) => {
		rankedList.replaceChildren();
		poolList.replaceChildren();
		rankedList.classList.toggle( 'has-items', ranked.length > 0 );
		poolList.classList.toggle( 'is-full', isFull() );
		fullNote.hidden = ! isFull();
		if ( ! ranked.length ) {
			const empty = document.createElement( 'li' );
			empty.className = 'empty';
			empty.textContent = t( 'empty', '' );
			rankedList.append( empty );
		}
		ranked.forEach( ( value, index ) => {
			const option = byValue.get( value );
			const li = document.createElement( 'li' );
			li.className = 'item';
			li.dataset.value = value;
			li.innerHTML = `<span class="handle" aria-hidden="true">${ ICONS.handle }</span><span class="rank" aria-hidden="true">${ index + 1 }</span><span class="text"></span><span class="actions"></span>`;
			li.querySelector( '.text' ).textContent = option.label;
			li.setAttribute( 'aria-label', `${ index + 1 }. ${ option.label }` );
			li.querySelector( '.actions' ).append(
				button( 'up', ICONS.up, `${ t( 'up', 'Move up' ) }: ${ option.label }`, 'up', value, index === 0 ),
				button( 'down', ICONS.down, `${ t( 'down', 'Move down' ) }: ${ option.label }`, 'down', value, index === ranked.length - 1 ),
				button( 'remove', ICONS.remove, `${ t( 'remove', 'Remove' ) }: ${ option.label }`, 'remove', value )
			);
			rankedList.append( li );
		} );
		options.filter( ( option ) => ! ranked.includes( option.value ) ).forEach( ( option ) => {
			const li = document.createElement( 'li' );
			li.className = 'item';
			li.dataset.value = option.value;
			li.innerHTML = `<span class="handle" aria-hidden="true">${ ICONS.handle }</span><span class="text"></span><span class="actions"></span>`;
			li.querySelector( '.text' ).textContent = option.label;
			const add = button( 'add', '', `${ t( 'add', 'Select' ) }: ${ option.label }`, 'add', option.value, isFull() );
			add.textContent = t( 'add', 'Select' );
			li.querySelector( '.actions' ).append( add );
			poolList.append( li );
		} );
		if ( focus ) {
			const selector = `button[data-action="${ focus.action }"][data-value="${ CSS.escape( focus.value ) }"]`;
			let target = root.querySelector( selector );
			if ( ! target || target.disabled ) {
				target = root.querySelector( `.item[data-value="${ CSS.escape( focus.value ) }"] button:not(:disabled)` );
			}
			target?.focus();
		}
	};

	const labelOf = ( value ) => byValue.get( value )?.label || value;

	root.addEventListener( 'click', ( event ) => {
		const btn = event.target instanceof Element ? event.target.closest( 'button[data-action]' ) : null;
		if ( ! btn || btn.disabled ) {
			return;
		}
		const { action, value } = btn.dataset;
		const index = ranked.indexOf( value );
		let focus = { action, value };
		if ( action === 'add' && index === -1 && isFull() ) {
			announce( t( 'full', '' ) );
			return;
		} else if ( action === 'add' && index === -1 ) {
			ranked.push( value );
			focus = { action: 'remove', value };
			announce( `${ labelOf( value ) }: ${ ranked.length }.` );
		} else if ( action === 'remove' && index > -1 ) {
			ranked.splice( index, 1 );
			const next = ranked[ index ] || ranked[ index - 1 ];
			focus = next ? { action: 'remove', value: next } : { action: 'add', value };
			announce( `${ labelOf( value ) }: ${ t( 'pool', 'Not selected' ) }` );
		} else if ( action === 'up' && index > 0 ) {
			ranked.splice( index - 1, 0, ranked.splice( index, 1 )[ 0 ] );
			announce( `${ labelOf( value ) }: ${ index }.` );
		} else if ( action === 'down' && index > -1 && index < ranked.length - 1 ) {
			ranked.splice( index + 1, 0, ranked.splice( index, 1 )[ 0 ] );
			announce( `${ labelOf( value ) }: ${ index + 2 }.` );
		} else {
			return;
		}
		render( focus );
		commit();
	} );

	// Pointer drag: whole row with a mouse, the grip handle on touch/pen.
	let drag = null;
	root.addEventListener( 'pointerdown', ( event ) => {
		const el = event.target instanceof Element ? event.target : null;
		const item = el?.closest( '.item' );
		if ( ! item || el.closest( 'button' ) || event.button > 0 ) {
			return;
		}
		if ( event.pointerType !== 'mouse' && ! el.closest( '.handle' ) ) {
			return;
		}
		event.preventDefault();
		drag = { item, id: event.pointerId, startY: event.clientY, moved: false };
		item.setPointerCapture( event.pointerId );
	} );

	const targetList = ( x, y ) => {
		for ( const list of [ rankedList, poolList ] ) {
			const rect = list.getBoundingClientRect();
			if ( y >= rect.top - 24 && y <= rect.bottom + 24 && x >= rect.left - 40 && x <= rect.right + 40 ) {
				return list;
			}
		}
		const r = rankedList.getBoundingClientRect();
		return y < r.bottom ? rankedList : poolList;
	};

	root.addEventListener( 'pointermove', ( event ) => {
		if ( ! drag || event.pointerId !== drag.id ) {
			return;
		}
		if ( ! drag.moved && Math.abs( event.clientY - drag.startY ) < 4 ) {
			return;
		}
		drag.moved = true;
		drag.item.classList.add( 'is-dragging' );
		let list = targetList( event.clientX, event.clientY );
		// A full ranking only accepts reordering, not new items from the pool.
		if ( list === rankedList && isFull() && drag.item.parentElement !== rankedList ) {
			list = poolList;
		}
		const siblings = Array.from( list.querySelectorAll( '.item' ) ).filter( ( li ) => li !== drag.item );
		const before = siblings.find( ( li ) => {
			const rect = li.getBoundingClientRect();
			return event.clientY < rect.top + rect.height / 2;
		} );
		list.querySelector( '.empty' )?.remove();
		if ( before ) {
			list.insertBefore( drag.item, before );
		} else {
			list.append( drag.item );
		}
	} );

	const endDrag = ( event ) => {
		if ( ! drag || event.pointerId !== drag.id ) {
			return;
		}
		const { item, moved } = drag;
		drag = null;
		if ( ! moved ) {
			return;
		}
		const value = item.dataset.value;
		ranked = Array.from( rankedList.querySelectorAll( '.item' ) ).map( ( li ) => li.dataset.value );
		if ( max > 0 && ranked.length > max ) {
			ranked = ranked.filter( ( v ) => v !== value ).slice( 0, max );
		}
		const pos = ranked.indexOf( value );
		announce( pos > -1 ? `${ labelOf( value ) }: ${ pos + 1 }.` : `${ labelOf( value ) }: ${ t( 'pool', 'Not selected' ) }` );
		render();
		commit();
	};
	root.addEventListener( 'pointerup', endDrag );
	root.addEventListener( 'pointercancel', endDrag );

	const form = host.closest( 'form' );
	form?.addEventListener( 'reset', () => {
		window.setTimeout( () => {
			ranked = [];
			render();
			commit();
		}, 0 );
	} );

	host.wtbfRankingFocus = () => root.querySelector( 'button:not(:disabled)' )?.focus();
	render();
	commit();
}

function initRankings() {
	document.querySelectorAll( '.wtbf-ranking[data-wtbf-ranking]' ).forEach( ( host ) => {
		if ( host instanceof HTMLElement ) {
			initRanking( host );
		}
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initRankings );
} else {
	initRankings();
}

/**
 * Required ranking fields need at least one ranked option.
 *
 * @param {HTMLFormElement} form
 * @return {HTMLElement|null} First host that is missing a ranking.
 */
function missingRanking( form ) {
	return (
		Array.from( form.querySelectorAll( '.wtbf-ranking[data-wtbf-ranking-required]' ) ).find( ( host ) => {
			const input = host.querySelector( 'input.wtbf-ranking__value' );
			if ( ! ( input instanceof HTMLInputElement ) || input.disabled ) {
				return false;
			}
			const wrap = host.closest( '.wtbf-form-field--conditional, .wtbf-form-group--conditional' );
			if ( wrap && ! wrap.classList.contains( 'is-visible' ) ) {
				return false;
			}
			return ! input.value || input.value === '[]';
		} ) || null
	);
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

				const missing = missingRanking( ref );
				if ( missing ) {
					context.status = 'error';
					context.message = missing.getAttribute( 'data-label-required' ) || context.errorMessage;
					missing.scrollIntoView( { block: 'center', behavior: 'smooth' } );
					if ( typeof missing.wtbfRankingFocus === 'function' ) {
						missing.wtbfRankingFocus();
					}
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
