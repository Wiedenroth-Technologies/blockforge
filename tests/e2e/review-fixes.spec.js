/**
 * WordPress.org review regressions (password schema/latest-posts, clean activation).
 *
 * Runs against @wordpress/env with WP_DEBUG=true (see .wp-env.json).
 */

const { test, expect } = require( '@playwright/test' );
const {
	ensurePermalinks,
	ensurePluginActive,
	upsertPage,
	wp,
	pluginDirName,
} = require( './helpers/wp' );

test.describe.configure( { mode: 'serial' } );

const SECRET_FAQ_ANSWER = 'SECRET_FAQ_ANSWER_SHOULD_NOT_LEAK';
const SECRET_EXCERPT = 'SECRET_LATEST_POSTS_EXCERPT_SHOULD_NOT_LEAK';

/**
 * Truncate debug.log so activation assertions are scoped to this run.
 */
function clearDebugLog() {
	wp( [
		'eval',
		'if ( defined( "WP_CONTENT_DIR" ) ) { @file_put_contents( WP_CONTENT_DIR . "/debug.log", "" ); echo "cleared"; }',
	] );
}

/**
 * @return {string}
 */
function readDebugLog() {
	try {
		return wp( [
			'eval',
			'if ( is_readable( WP_CONTENT_DIR . "/debug.log" ) ) { echo file_get_contents( WP_CONTENT_DIR . "/debug.log" ); }',
		] );
	} catch ( err ) {
		return String( err && err.message ? err.message : err );
	}
}

test.describe( 'WordPress.org review fixes', () => {
	/** @type {{ id: number, url: string }} */
	let faqPage;
	/** @type {{ id: number, url: string }} */
	let latestPage;
	/** @type {number} */
	let protectedPostId = 0;

	test.beforeAll( () => {
		ensurePermalinks();
		ensurePluginActive();

		// Ensure Discussion moderation stays on for the activation check.
		wp( [ 'option', 'update', 'comment_moderation', '1' ] );

		const faqContent = [
			'<!-- wp:wt/accordion -->',
			`<!-- wp:wt/accordion-item ${ JSON.stringify( {
				title: 'Hidden FAQ question?',
			} ) } -->`,
			'<!-- wp:paragraph -->',
			`<p>${ SECRET_FAQ_ANSWER }</p>`,
			'<!-- /wp:paragraph -->',
			'<!-- /wp:wt/accordion-item -->',
			'<!-- /wp:wt/accordion -->',
		].join( '\n' );

		faqPage = upsertPage( 'e2e-protected-faq', 'E2E Protected FAQ', faqContent );
		wp( [
			'post',
			'update',
			String( faqPage.id ),
			'--post_password=e2e-secret',
		] );
		// Re-fetch URL after password update.
		faqPage.url = wp( [ 'post', 'url', String( faqPage.id ) ] );

		protectedPostId = Number(
			wp( [
				'post',
				'create',
				'--post_type=post',
				'--post_status=publish',
				'--post_title=Protected Latest Item',
				`--post_excerpt=${ SECRET_EXCERPT }`,
				'--post_content=Protected body with secret details.',
				'--post_password=e2e-secret',
				'--porcelain',
			] )
		);

		const publicPostId = Number(
			wp( [
				'post',
				'create',
				'--post_type=post',
				'--post_status=publish',
				'--post_title=Public Latest Item',
				'--post_excerpt=Public teaser that guests may see.',
				'--post_content=Public body.',
				'--porcelain',
			] )
		);

		const latestContent = [
			`<!-- wp:wt/latest-posts ${ JSON.stringify( {
				postType: 'post',
				perPage: 10,
				design: 'articles',
				showExcerpt: true,
				showHeader: true,
				heading: 'Latest',
			} ) } /-->`,
			`<!-- wp:paragraph --><p>seed:${ publicPostId }</p><!-- /wp:paragraph -->`,
		].join( '\n' );

		latestPage = upsertPage( 'e2e-latest-posts', 'E2E Latest Posts', latestContent );
	} );

	test( 'clean activation with WP_DEBUG leaves no BlockForge errors and keeps comment_moderation', async ( {
		page,
	} ) => {
		clearDebugLog();

		const slug = pluginDirName();
		wp( [ 'plugin', 'deactivate', slug ] );
		wp( [ 'option', 'update', 'comment_moderation', '1' ] );
		// Fresh comments option: remove so activation seeds defaults (enabled=false).
		wp( [ 'option', 'delete', 'wtbf_comments' ] );

		wp( [ 'plugin', 'activate', slug ] );

		const moderation = wp( [ 'option', 'get', 'comment_moderation' ] ).trim();
		expect( moderation, 'WordPress comment_moderation must stay enabled' ).toBe( '1' );

		const commentsRaw = wp( [ 'option', 'get', 'wtbf_comments', '--format=json' ] );
		const comments = JSON.parse( commentsRaw );
		expect( comments.enabled, 'BlockForge comments default to disabled on fresh seed' ).toBeFalsy();
		expect(
			comments.moderation,
			'seeded moderation should inherit WordPress comment_moderation=1'
		).toBeTruthy();

		// Load the front end so runtime hooks run under WP_DEBUG=true.
		const home = await page.goto( '/', { waitUntil: 'networkidle' } );
		expect( home, 'home response' ).not.toBeNull();
		expect( home.status() ).toBeLessThan( 500 );

		const log = readDebugLog();
		const blockforgeHits = log
			.split( '\n' )
			.filter( ( line ) => /blockforge|wtbf_|wiedenroth-technologies-blockforge/i.test( line ) )
			.filter( ( line ) =>
				/(PHP (Fatal|Parse|Warning|Notice|Deprecated)|Stack trace)/i.test( line )
			);

		expect(
			blockforgeHits,
			`debug.log must not contain BlockForge PHP errors/warnings/notices:\n${ blockforgeHits.join( '\n' ) }`
		).toEqual( [] );
	} );

	test( 'password-protected FAQ post does not expose answers in JSON-LD for guests', async ( {
		page,
	} ) => {
		const response = await page.goto( faqPage.url, { waitUntil: 'networkidle' } );
		expect( response, 'FAQ page response' ).not.toBeNull();
		expect( response.status() ).toBeLessThan( 400 );

		const html = await page.content();
		expect( html ).toMatch( /post-password-form|password/i );
		expect( html ).not.toContain( SECRET_FAQ_ANSWER );

		const jsonLd = await page.locator( 'script[type="application/ld+json"]' ).allTextContents();
		const joined = jsonLd.join( '\n' );
		expect( joined ).not.toContain( SECRET_FAQ_ANSWER );
		expect( joined ).not.toContain( 'Hidden FAQ question?' );
		// Organization graph may still print; FAQPage must not.
		expect( joined ).not.toMatch( /"@type"\s*:\s*"FAQPage"/ );
	} );

	test( 'Latest Posts block does not expose password-protected excerpt to guests', async ( {
		page,
	} ) => {
		expect( protectedPostId ).toBeGreaterThan( 0 );

		const response = await page.goto( latestPage.url, { waitUntil: 'networkidle' } );
		expect( response, 'Latest Posts page response' ).not.toBeNull();
		expect( response.status() ).toBeLessThan( 400 );

		const body = await page.locator( 'body' ).innerText();
		expect( body ).not.toContain( SECRET_EXCERPT );
		expect( body ).toContain( 'Public Latest Item' );
		expect( body ).not.toContain( 'Protected Latest Item' );
	} );
} );
