import { RichText, useBlockProps } from '@wordpress/block-editor';

export default function save( { attributes } ) {
	const { value, label, icon } = attributes;
	const aria = [ value, label ].filter( Boolean ).join( ', ' );
	const blockProps = useBlockProps.save( {
		className: 'wtbf-stat',
		'aria-label': aria || undefined,
	} );

	return (
		<div { ...blockProps }>
			{ icon ? <span className={ `dashicons dashicons-${ icon } wtbf-stat__icon` } aria-hidden="true" /> : null }
			<dl className="wtbf-stat__data">
				<RichText.Content tagName="dt" className="wtbf-stat__value" value={ value } />
				<RichText.Content tagName="dd" className="wtbf-stat__label" value={ label } />
			</dl>
		</div>
	);
}
