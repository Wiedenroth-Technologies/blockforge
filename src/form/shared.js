import { __ } from '@wordpress/i18n';

export function optionLines( raw ) {
	return String( raw || '' )
		.split( /\n+/ )
		.map( ( line ) => line.trim() )
		.filter( Boolean )
		.map( ( line ) => {
			const pipe = line.indexOf( '|' );
			if ( pipe === -1 ) {
				return { value: line, label: line };
			}
			return {
				value: line.slice( 0, pipe ).trim(),
				label: line.slice( pipe + 1 ).trim() || line.slice( 0, pipe ).trim(),
			};
		} );
}

export function serializeOptions( rows ) {
	return rows
		.map( ( row ) => {
			const label = String( row.label || '' ).trim();
			const value = String( row.value || '' ).trim() || slugify( label );
			if ( ! label && ! value ) {
				return '';
			}
			if ( ! label || label === value ) {
				return value;
			}
			return `${ value }|${ label }`;
		} )
		.filter( Boolean )
		.join( '\n' );
}

export function parseShowValues( raw ) {
	return String( raw || '' )
		.split( /[\n,]+/ )
		.map( ( part ) => part.trim() )
		.filter( Boolean );
}

export function serializeShowValues( values ) {
	return values.filter( Boolean ).join( '\n' );
}

export function slugify( text ) {
	return String( text || '' )
		.toLowerCase()
		.normalize( 'NFKD' )
		.replace( /[\u0300-\u036f]/g, '' )
		.replace( /ä/g, 'ae' )
		.replace( /ö/g, 'oe' )
		.replace( /ü/g, 'ue' )
		.replace( /ß/g, 'ss' )
		.replace( /[^a-z0-9]+/g, '_' )
		.replace( /^_+|_+$/g, '' )
		.slice( 0, 48 );
}

export function groupIdFromLabel( label ) {
	const base = slugify( label ) || `gruppe_${ Date.now().toString( 36 ) }`;
	return base;
}

/**
 * @param {Array<{fieldId:string,label:string,type:string,options:string}>} siblings
 * @param {string} showWhenField
 */
export function controllerOptionsFor( siblings, showWhenField ) {
	const controller = siblings.find( ( field ) => field.fieldId === showWhenField );
	if ( ! controller ) {
		return [];
	}
	if ( controller.type === 'select' || controller.type === 'radio' ) {
		return optionLines( controller.options );
	}
	if ( controller.type === 'checkbox' ) {
		return [ { value: '1', label: __( 'Enabled (checked)', 'wiedenroth-technologies-blockforge' ) } ];
	}
	return [];
}
