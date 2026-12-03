import { getContext, getElement, store } from '@wordpress/interactivity';

store(
	'wt/file-cards',
	{
		state: {
			get previewUrl() {
				return getContext().openUrl || '';
			},
			get previewTitle() {
				return getContext().openTitle || '';
			},
		},
		actions: {
			open( event ) {
				if ( event ) {
					event.preventDefault();
				}
				const ctx = getContext();
				const { ref } = getElement();
				if ( ! ref ) {
					return;
				}
				ctx.openUrl = ref.getAttribute( 'href' ) || '';
				ctx.openTitle = ref.getAttribute( 'data-file-title' ) || '';
			},
			close() {
				const ctx = getContext();
				ctx.openUrl = '';
				ctx.openTitle = '';
			},
			backdrop( event ) {
				const { ref } = getElement();
				if ( ref && event.target === ref ) {
					const ctx = getContext();
					ctx.openUrl = '';
					ctx.openTitle = '';
				}
			},
		},
		callbacks: {
			syncDialog() {
				const { ref } = getElement();
				const { openUrl } = getContext();
				if ( ! ref || ref.tagName !== 'DIALOG' ) {
					return;
				}
				if ( openUrl ) {
					if ( ! ref.open ) {
						ref.showModal();
					}
					return;
				}
				if ( ref.open ) {
					ref.close();
				}
			},
		},
	},
	{ lock: true }
);
