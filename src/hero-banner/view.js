import { getContext, getElement, store } from '@wordpress/interactivity';

const timers = new WeakMap();

function rootOf( el ) {
	return el?.closest?.( '[data-wp-interactive="wt/hero-banner"]' ) || el;
}

function paint( root, index ) {
	if ( ! root ) {
		return;
	}
	root.querySelectorAll( '.feature-slide' ).forEach( ( slide, i ) => {
		slide.classList.toggle( 'is-active', i === index );
	} );
	root.querySelectorAll( '.news-banner-dot' ).forEach( ( dot, i ) => {
		dot.classList.toggle( 'is-active', i === index );
	} );
}

function start( ctx, root ) {
	stop( root );
	if ( ! ctx || ctx.count < 2 || ! root ) {
		return;
	}
	timers.set(
		root,
		window.setInterval( () => {
			ctx.index = ( ctx.index + 1 ) % ctx.count;
			paint( root, ctx.index );
		}, 8000 )
	);
}

function stop( root ) {
	const id = timers.get( root );
	if ( id ) {
		window.clearInterval( id );
		timers.delete( root );
	}
}

store(
	'wt/hero-banner',
	{
		actions: {
			next() {
				const { banner } = getContext();
				const root = rootOf( getElement()?.ref );
				if ( ! banner ) {
					return;
				}
				banner.index = ( banner.index + 1 ) % banner.count;
				paint( root, banner.index );
				start( banner, root );
			},
			prev() {
				const { banner } = getContext();
				const root = rootOf( getElement()?.ref );
				if ( ! banner ) {
					return;
				}
				banner.index = ( banner.index - 1 + banner.count ) % banner.count;
				paint( root, banner.index );
				start( banner, root );
			},
			goTo() {
				const { banner } = getContext();
				const { ref } = getElement();
				const root = rootOf( ref );
				if ( ! banner || ! ref ) {
					return;
				}
				const next = Number( ref.getAttribute( 'data-slide' ) );
				if ( Number.isFinite( next ) ) {
					banner.index = next;
				}
				paint( root, banner.index );
				start( banner, root );
			},
		},
		callbacks: {
			autoplay() {
				const { banner } = getContext();
				const { ref } = getElement();
				if ( ! banner || ! ref ) {
					return;
				}
				start( banner, ref );
			},
		},
	},
	{ lock: true }
);
