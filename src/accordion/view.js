import { store, getContext } from '@wordpress/interactivity';

store(
	'wt/accordion',
	{
		state: {
			get isOpen() {
				const { id, accordionItems = [] } = getContext();
				const item = accordionItems.find( ( entry ) => entry.id === id );
				return item ? item.isOpen : false;
			},
			get isHidden() {
				const { id, accordionItems = [] } = getContext();
				const item = accordionItems.find( ( entry ) => entry.id === id );
				return item?.isOpen ? null : 'until-found';
			},
		},
		actions: {
			toggle: () => {
				const { id, accordionItems = [] } = getContext();
				const item = accordionItems.find( ( entry ) => entry.id === id );
				if ( item ) {
					item.isOpen = ! item.isOpen;
				}
			},
			handleBeforeMatch: () => {
				const { id, accordionItems = [] } = getContext();
				const item = accordionItems.find( ( entry ) => entry.id === id );
				if ( item ) {
					item.isOpen = true;
				}
			},
		},
		callbacks: {
			initAccordionItems: () => {
				const { id, openByDefault, accordionItems } = getContext();
				if ( ! accordionItems ) {
					return;
				}
				accordionItems.push( {
					id,
					isOpen: !! openByDefault,
				} );
			},
		},
	},
	{ lock: true }
);
