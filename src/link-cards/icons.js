import { __ } from '@wordpress/i18n';

export const LINK_CARD_ICONS = {
	news: 'M4 5h12v14H4zM16 8h4v11h-4M7 9h6M7 13h6M7 17h4',
	mail: 'M4 7h16v10H4zM4 7l8 6 8-6',
	book: 'M5 5h6a3 3 0 0 1 3 3v11H8a3 3 0 0 0-3 3V5zM14 8h5v11h-5',
	file: 'M7 3h7l5 5v13H7zM14 3v5h5M9 13h6M9 17h4',
	archive: 'M4 6h16v4H4zM6 10v8h12v-8M9 14h6',
	tag: 'M4 12 12 4h7v7l-8 8-7-7zM16 8h.01',
	user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM5 20a7 7 0 0 1 14 0',
	chat: 'M5 6h14v10H9l-4 3V6z',
	home: 'm3 11 9-8 9 8M6 10v10h12V10',
	link: 'M9 12h6M8 8H7a4 4 0 0 0 0 8h1M16 8h1a4 4 0 0 1 0 8h-1',
};

export const LINK_CARD_ICON_OPTIONS = [
	{ label: __( 'Aktuelles', 'wiedenroth-technologies-blockforge' ), value: 'news' },
	{ label: __( 'E-Mail', 'wiedenroth-technologies-blockforge' ), value: 'mail' },
	{ label: __( 'Buch', 'wiedenroth-technologies-blockforge' ), value: 'book' },
	{ label: __( 'Datei', 'wiedenroth-technologies-blockforge' ), value: 'file' },
	{ label: __( 'Archiv', 'wiedenroth-technologies-blockforge' ), value: 'archive' },
	{ label: __( 'Rabatt', 'wiedenroth-technologies-blockforge' ), value: 'tag' },
	{ label: __( 'Konto', 'wiedenroth-technologies-blockforge' ), value: 'user' },
	{ label: __( 'Kommentare', 'wiedenroth-technologies-blockforge' ), value: 'chat' },
	{ label: __( 'Start', 'wiedenroth-technologies-blockforge' ), value: 'home' },
	{ label: __( 'Link', 'wiedenroth-technologies-blockforge' ), value: 'link' },
];

export function LinkCardIcon( { name } ) {
	const d = LINK_CARD_ICONS[ name ] || LINK_CARD_ICONS.link;

	return (
		<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path
				d={ d }
				fill="none"
				stroke="currentColor"
				strokeWidth="1.6"
				strokeLinecap="round"
				strokeLinejoin="round"
			/>
		</svg>
	);
}
