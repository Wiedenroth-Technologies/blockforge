/**
 * Form submit (guest + cookie-auth) and admin evaluation E2E.
 *
 * Hard regressions (expected red on current `main` until PRs land):
 * - Ranking widget (`.wtbf-ranking`) — restored in PR #12
 * - Logged-in cookie submit without `X-WP-Nonce` — `restore_cookie_user` in PR #12
 *
 * Guest submit + inbox persistence should already pass on `main`.
 */

const { test, expect } = require( '@playwright/test' );
const {
	ensurePermalinks,
	upsertPage,
	countFormEntries,
	setUserPassword,
	wp,
} = require( './helpers/wp' );
const {
	FORM_ID,
	SUCCESS_MESSAGE,
	formBlockMarkup,
	evaluationAdminPath,
	waitForSubmitWindow,
	fillBasicFields,
	fillRankingWidget,
	submitForm,
	loginAs,
} = require( './helpers/forms' );

const ADMIN_USER = 'admin';
const ADMIN_PASS = 'e2e-admin-pass';
const EDITOR_USER = 'e2eeditor';
const EDITOR_PASS = 'e2e-editor-pass';

test.describe.configure( { mode: 'serial' } );

test.describe( 'Forms: guest, cookie auth, admin evaluation', () => {
	/** @type {{ id: number, url: string }} */
	let pageInfo;
	let baselineEntries = 0;

	test.beforeAll( () => {
		ensurePermalinks();
		setUserPassword( ADMIN_USER, ADMIN_PASS );

		const existingEditor = wp( [ 'user', 'list', `--login=${ EDITOR_USER }`, '--field=ID' ] );
		if ( ! existingEditor ) {
			wp( [
				'user',
				'create',
				EDITOR_USER,
				'e2e-editor@example.com',
				`--user_pass=${ EDITOR_PASS }`,
				'--role=editor',
			] );
		} else {
			setUserPassword( EDITOR_USER, EDITOR_PASS );
		}

		pageInfo = upsertPage( 'e2e-forms', 'E2E Forms', formBlockMarkup() );
		baselineEntries = countFormEntries( FORM_ID );
	} );

	test( 'Case A — guest submit succeeds (radio + ranking when present)', async ( {
		browser,
	} ) => {
		const context = await browser.newContext();
		const page = await context.newPage();

		await page.goto( pageInfo.url, { waitUntil: 'networkidle' } );
		await expect( page.locator( 'form.wtbf-form' ) ).toBeVisible();

		// Honest ranking regression: widget must render (PR #12). Do not fall back to text.
		await expect(
			page.locator( '.wtbf-ranking[data-wtbf-ranking]' ),
			'ranking widget (.wtbf-ranking) — red on main until PR #12'
		).toBeVisible();

		await fillBasicFields( page, {
			name: 'Guest User',
			email: 'guest@example.com',
			choice: 'beta',
		} );
		await fillRankingWidget( page );
		await waitForSubmitWindow( page );

		const response = await submitForm( page );
		expect( response, 'REST submit response' ).not.toBeNull();
		const body = await response.json().catch( () => ( {} ) );
		const message = String( body?.message || '' );
		expect(
			response.status(),
			`guest submit HTTP status; body=${ message }`
		).toBe( 200 );
		expect( message.toLowerCase() ).not.toContain( 'session expired' );
		expect( message.toLowerCase() ).not.toContain( 'sitzung abgelaufen' );
		await expect( page.locator( '.wtbf-form__status.is-success' ) ).toContainText(
			SUCCESS_MESSAGE
		);

		await context.close();
	} );

	test( 'Case B — logged-in cookie submit without X-WP-Nonce', async ( { browser } ) => {
		const context = await browser.newContext();
		const page = await context.newPage();

		await loginAs( page, EDITOR_USER, EDITOR_PASS );
		await page.goto( pageInfo.url, { waitUntil: 'networkidle' } );
		await expect( page.locator( 'form.wtbf-form' ) ).toBeVisible();
		await expect( page.locator( '.wtbf-ranking[data-wtbf-ranking]' ) ).toBeVisible();

		await fillBasicFields( page, {
			name: 'Logged Editor',
			email: 'editor@example.com',
			choice: 'alpha',
		} );
		await fillRankingWidget( page );
		await waitForSubmitWindow( page );

		// Capture the request to prove we did not send X-WP-Nonce (cookie-auth path).
		const requestPromise = page.waitForRequest(
			( req ) =>
				req.url().includes( '/wp-json/wt-blockforge/v1/form' ) && req.method() === 'POST'
		);
		const response = await submitForm( page );
		const request = await requestPromise;
		const headers = request.headers();
		expect( headers[ 'x-wp-nonce' ], 'must not send X-WP-Nonce' ).toBeUndefined();

		expect( response, 'REST submit response' ).not.toBeNull();
		const status = response.status();
		const body = await response.json().catch( () => ( {} ) );
		const message = String( body?.message || '' );

		expect(
			status,
			`logged-in cookie submit status (403/session expired on main until PR #12); body=${ message }`
		).toBe( 200 );
		expect( message.toLowerCase() ).not.toContain( 'session expired' );
		expect( message.toLowerCase() ).not.toContain( 'sitzung abgelaufen' );
		await expect( page.locator( '.wtbf-form__status.is-success' ) ).toContainText(
			SUCCESS_MESSAGE
		);

		await context.close();
	} );

	test( 'Case C — both entries stored and visible in admin evaluation', async ( {
		browser,
	} ) => {
		const stored = countFormEntries( FORM_ID );
		expect(
			stored,
			`expected at least 2 new wtbf_form_entry rows for ${ FORM_ID }`
		).toBeGreaterThanOrEqual( baselineEntries + 2 );

		const titles = wp( [
			'post',
			'list',
			'--post_type=wtbf_form_entry',
			'--post_status=publish',
			'--meta_key=_wtbf_form_id',
			`--meta_value=${ FORM_ID }`,
			'--fields=post_title',
			'--format=csv',
		] );
		expect( titles.toLowerCase() ).toMatch( /guest|editor|e2e|form/i );

		const context = await browser.newContext();
		const page = await context.newPage();
		await loginAs( page, ADMIN_USER, ADMIN_PASS );

		const adminResponse = await page.goto( evaluationAdminPath( FORM_ID ), {
			waitUntil: 'networkidle',
		} );
		expect( adminResponse, 'admin evaluation response' ).not.toBeNull();
		expect( adminResponse.status(), 'admin evaluation HTTP status' ).toBeLessThan( 500 );

		const bodyText = await page.locator( 'body' ).innerText();
		expect( bodyText.toLowerCase() ).not.toContain( 'fatal error' );
		expect( bodyText.toLowerCase() ).not.toContain( 'there has been a critical error' );

		await expect( page.getByText( /form evaluation/i ) ).toBeVisible();
		await expect( page.getByText( /submission/i ).first() ).toBeVisible();
		await expect( page.locator( 'body' ) ).toContainText( /Guest User|Logged Editor/i );

		await context.close();
	} );
} );
