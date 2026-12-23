/**
 * BlockForge form helpers for Playwright E2E.
 *
 * Markup mirrors `includes/class-form.php` attributes (formId, field types,
 * radio options, ranking + maxRanked). Ranking is intentional: on current
 * `main` (before PR #12) the field falls back to a text input and the
 * `.wtbf-ranking` assertion fails — that is the regression signal.
 */

const FORM_ID = 'e2e-contact';
const SUCCESS_MESSAGE = 'E2E success received.';
const ADMIN_PAGE = 'wiedenroth-technologies-blockforge';

/**
 * Gutenberg block markup for the E2E contact form.
 *
 * @return {string}
 */
function formBlockMarkup() {
	const field = ( attrs ) =>
		`<!-- wp:wt/form-field ${ JSON.stringify( attrs ) } /-->`;
	return [
		`<!-- wp:wt/form ${ JSON.stringify( {
			formId: FORM_ID,
			recipient: 'admin@example.com',
			subject: 'E2E Form',
			successMessage: SUCCESS_MESSAGE,
			submitLabel: 'Send E2E',
			mailContent: 'notice',
		} ) } -->`,
		field( { fieldId: 'name', type: 'text', label: 'Name', required: true } ),
		field( { fieldId: 'email', type: 'email', label: 'Email', required: true } ),
		field( {
			fieldId: 'choice',
			type: 'radio',
			label: 'Choice',
			options: 'alpha|Alpha\nbeta|Beta',
			required: true,
		} ),
		field( {
			fieldId: 'prefs',
			type: 'ranking',
			label: 'Preferences',
			options: 'alpha|Alpha\nbeta|Beta\ngamma|Gamma',
			maxRanked: 2,
			required: true,
		} ),
		`<!-- /wp:wt/form -->`,
	].join( '\n' );
}

/**
 * Forms inbox / evaluation URL in wp-admin.
 *
 * @param {string} [formId]
 * @return {string}
 */
function evaluationAdminPath( formId = FORM_ID ) {
	return `/wp-admin/admin.php?page=${ ADMIN_PAGE }&tab=forms&form=${ encodeURIComponent( formId ) }`;
}

/**
 * Wait past BlockForge's anti-bot minimum submit age (default 2s).
 *
 * @param {import('@playwright/test').Page} page
 */
async function waitForSubmitWindow( page ) {
	await page.waitForTimeout( 2500 );
}

/**
 * Fill core fields and radio. Ranking is handled separately when the widget exists.
 *
 * @param {import('@playwright/test').Page} page
 * @param {{ name: string, email: string, choice?: string }} values
 */
async function fillBasicFields( page, values ) {
	await page.locator( 'form.wtbf-form input[name="name"]' ).fill( values.name );
	await page.locator( 'form.wtbf-form input[name="email"]' ).fill( values.email );
	const choice = values.choice || 'alpha';
	await page.locator( `form.wtbf-form input[type="radio"][name="choice"][value="${ choice }"]` ).check();
}

/**
 * Interact with the ranking shadow widget (PR #12). Selects the first two pool items.
 *
 * @param {import('@playwright/test').Page} page
 */
async function fillRankingWidget( page ) {
	const host = page.locator( '.wtbf-ranking[data-wtbf-ranking]' );
	await host.waitFor( { state: 'visible' } );
	const addButtons = host.locator( 'button[data-action="add"]' );
	await addButtons.nth( 0 ).click();
	await addButtons.nth( 0 ).click();
}

/**
 * Submit the BlockForge form and return the REST response (if captured).
 *
 * @param {import('@playwright/test').Page} page
 * @return {Promise<import('@playwright/test').Response | null>}
 */
async function submitForm( page ) {
	const responsePromise = page
		.waitForResponse(
			( response ) =>
				response.url().includes( '/wp-json/wt-blockforge/v1/form' ) &&
				response.request().method() === 'POST',
			{ timeout: 30_000 }
		)
		.catch( () => null );

	await page.locator( 'form.wtbf-form button[type="submit"]' ).click();
	return responsePromise;
}

/**
 * Log into wp-admin via the classic login form (sets auth cookies).
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} user
 * @param {string} password
 */
async function loginAs( page, user, password ) {
	await page.goto( '/wp-login.php', { waitUntil: 'networkidle' } );
	await page.locator( '#user_login' ).fill( user );
	await page.locator( '#user_pass' ).fill( password );
	await page.locator( '#wp-submit' ).click();
	await page.waitForURL( /wp-admin/, { timeout: 30_000 } );
}

module.exports = {
	FORM_ID,
	SUCCESS_MESSAGE,
	ADMIN_PAGE,
	formBlockMarkup,
	evaluationAdminPath,
	waitForSubmitWindow,
	fillBasicFields,
	fillRankingWidget,
	submitForm,
	loginAs,
};
