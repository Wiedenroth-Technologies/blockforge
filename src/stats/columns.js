export function statsColumns( attributes ) {
	const raw = parseInt( attributes.columns, 10 );
	if ( raw >= 1 && raw <= 6 ) {
		return raw;
	}
	return attributes.layout === 'stack' ? 1 : 3;
}

export function statsLayout( columns ) {
	return 1 === columns ? 'stack' : 'row';
}

export function statsBlockProps( attributes, extra = {} ) {
	const columns = statsColumns( attributes );
	const layout = statsLayout( columns );
	const className = [ extra.className, `wtbf-stats wtbf-stats--${ layout } wtbf-stats--cols-${ columns }` ]
		.filter( Boolean )
		.join( ' ' );

	return {
		...extra,
		className,
		style: {
			...( extra.style || {} ),
			'--wtbf-stats-columns': String( columns ),
		},
	};
}

