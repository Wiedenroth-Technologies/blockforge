import { __ } from '@wordpress/i18n';

export const SURFACE_OPTIONS = [
	{ label: __( 'Blau', 'wiedenroth-technologies-blockforge' ), value: 'navy' },
	{ label: __( 'Glas', 'wiedenroth-technologies-blockforge' ), value: 'glass' },
];

export function surfaceClass( surface ) {
	return surface === 'glass' ? 'wtbf-surface--glass' : 'wtbf-surface--navy';
}
