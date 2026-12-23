/**
 * Images & Image Optimizer E2E against a real WordPress via @wordpress/env.
 *
 * Intentionally asserts both absolute and relative `/wtbf-img/?src=` URLs.
 * Relative paths currently 404 on `main` until PR #11 lands — keep the
 * assertion strict so CI documents the regression instead of hiding it.
 */

const { test, expect } = require( '@playwright/test' );
const {
	ensurePermalinks,
	importMedia,
	upsertPage,
} = require( './helpers/wp' );

test.describe.configure( { mode: 'serial' } );

test.describe( 'Images & Image Optimizer', () => {
	/** @type {{ id: number, url: string, relativeSrc: string }} */
	let media;
	/** @type {{ id: number, url: string }} */
	let pageInfo;

	test.beforeAll( () => {
		ensurePermalinks();
		media = importMedia( 'tests/e2e/fixtures/test-image.png', 'BlockForge E2E image' );

		const absoluteImg = `/wtbf-img/?src=${ encodeURIComponent( media.url ) }&w=640&q=75`;
		const relativeImg = `/wtbf-img/?src=${ encodeURIComponent( media.relativeSrc ) }&w=640&q=75`;

		const content = [
			'<!-- wp:image {"id":' + media.id + ',"sizeSlug":"full","linkDestination":"none"} -->',
			`<figure class="wp-block-image size-full"><img src="${ media.url }" alt="core image" class="wp-image-${ media.id }"/></figure>`,
			'<!-- /wp:image -->',
			'',
			'<!-- wp:paragraph -->',
			`<p><img src="${ absoluteImg }" alt="wtbf absolute" data-wtbf-skip="1" width="64" height="64" /></p>`,
			'<!-- /wp:paragraph -->',
			'',
			'<!-- wp:paragraph -->',
			`<p><img src="${ relativeImg }" alt="wtbf relative" data-wtbf-skip="1" width="64" height="64" /></p>`,
			'<!-- /wp:paragraph -->',
		].join( '\n' );

		pageInfo = upsertPage( 'e2e-images', 'E2E Images', content );
	} );

	test( 'serves page and optimized images without 404/500; imgs decode', async ( {
		page,
	} ) => {
		const failed = [];
		page.on( 'response', ( response ) => {
			const url = response.url();
			const status = response.status();
			const isPage = url.includes( '/e2e-images' );
			const isImg =
				response.request().resourceType() === 'image' ||
				url.includes( '/wtbf-img/' ) ||
				url.includes( '/wp-content/uploads/' );
			if ( ( isPage || isImg ) && ( status === 404 || status >= 500 ) ) {
				failed.push( `${ status } ${ url }` );
			}
		} );

		const response = await page.goto( pageInfo.url, { waitUntil: 'networkidle' } );
		expect( response, 'page response' ).not.toBeNull();
		expect( response.status(), 'page HTTP status' ).toBeLessThan( 400 );

		const imgs = page.locator( 'main img' );
		await expect( imgs ).toHaveCount( 3 );

		const decoded = await imgs.evaluateAll( ( nodes ) =>
			nodes.map( ( img ) => ( {
				alt: img.getAttribute( 'alt' ) || '',
				src: img.currentSrc || img.getAttribute( 'src' ) || '',
				complete: img.complete,
				naturalWidth: img.naturalWidth,
				naturalHeight: img.naturalHeight,
			} ) )
		);

		for ( const img of decoded ) {
			expect(
				img.complete && img.naturalWidth > 0,
				`image "${ img.alt }" should decode (src=${ img.src })`
			).toBeTruthy();
		}

		expect(
			failed,
			'no HTTP 404/500 on page or image requests (relative /wtbf-img/ needs PR #11)'
		).toEqual( [] );

		// Explicit relative-path regression: must be a real image response, not 404.
		const relativeProbe = await page.request.get(
			`/wtbf-img/?src=${ encodeURIComponent( media.relativeSrc ) }&w=320&q=75`
		);
		expect(
			relativeProbe.status(),
			`relative /wtbf-img/?src=${ media.relativeSrc } (fails on main until PR #11)`
		).toBeLessThan( 400 );
		expect( relativeProbe.headers()[ 'content-type' ] || '' ).toMatch( /^image\// );
	} );
} );
