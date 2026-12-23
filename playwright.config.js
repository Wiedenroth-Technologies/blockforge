/**
 * Playwright E2E config — reusable template for Wiedenroth Technologies
 * WordPress plugins tested against a real site via `@wordpress/env`.
 *
 * Expects `npx wp-env start` (default http://localhost:8888) before tests.
 *
 * @typedef {import('@playwright/test').PlaywrightTestConfig} PlaywrightTestConfig
 */

const { defineConfig, devices } = require( '@playwright/test' );

/** @type {PlaywrightTestConfig} */
module.exports = defineConfig( {
	testDir: './tests/e2e',
	fullyParallel: false,
	forbidOnly: !! process.env.CI,
	retries: process.env.CI ? 1 : 0,
	workers: 1,
	reporter: process.env.CI ? [ [ 'list' ], [ 'html', { open: 'never' } ] ] : 'list',
	timeout: 120_000,
	expect: {
		timeout: 20_000,
	},
	use: {
		baseURL: process.env.WP_BASE_URL || 'http://localhost:8888',
		trace: 'on-first-retry',
		screenshot: 'only-on-failure',
		video: 'retain-on-failure',
		ignoreHTTPSErrors: true,
	},
	projects: [
		{
			name: 'chromium',
			use: { ...devices[ 'Desktop Chrome' ] },
		},
	],
	outputDir: 'test-results',
} );
