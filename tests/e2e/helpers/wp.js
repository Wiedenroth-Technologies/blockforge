/**
 * Shared `@wordpress/env` helpers for Playwright E2E suites.
 * Copy this module into other Wiedenroth Technologies plugins as a starting point.
 */

const { execFileSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const ROOT = path.resolve( __dirname, '../../..' );
const DEFAULT_BASE_URL = process.env.WP_BASE_URL || 'http://localhost:8888';

/**
 * Plugin basename inside the wp-env container (directory name of this repo).
 */
const PLUGIN_SLUG = path.basename( ROOT );

/**
 * Run a WP-CLI command inside the wp-env CLI container.
 *
 * @param {string[]} args WP-CLI args after `wp`.
 * @param {{ encoding?: BufferEncoding, input?: string }} [options]
 * @return {string}
 */
function wp( args, options = {} ) {
	try {
		const result = execFileSync(
			'npx',
			[ 'wp-env', 'run', 'cli', 'wp', ...args ],
			{
				cwd: ROOT,
				encoding: options.encoding || 'utf8',
				input: options.input,
				stdio: [ 'pipe', 'pipe', 'pipe' ],
				maxBuffer: 10 * 1024 * 1024,
			}
		);
		return typeof result === 'string' ? result.trim() : String( result ).trim();
	} catch ( err ) {
		const stderr = err && err.stderr ? String( err.stderr ) : '';
		const stdout = err && err.stdout ? String( err.stdout ) : '';
		throw new Error(
			`wp ${ args.join( ' ' ) } failed\n${ stdout }\n${ stderr }`.trim()
		);
	}
}

/**
 * Directory name of this plugin inside wp-content/plugins.
 * Resolved once via WP-CLI so CI checkout folder names still match.
 *
 * @return {string}
 */
function pluginDirName() {
	if ( pluginDirName.cached ) {
		return pluginDirName.cached;
	}
	const listed = wp( [ 'plugin', 'list', '--field=name' ] )
		.split( '\n' )
		.map( ( line ) => line.trim() )
		.filter( Boolean );
	const match =
		listed.find( ( name ) => name === PLUGIN_SLUG ) ||
		listed.find( ( name ) => name.includes( 'blockforge' ) ) ||
		PLUGIN_SLUG;
	pluginDirName.cached = match;
	return match;
}

/**
 * Absolute path to a repo file as seen inside the WordPress container.
 *
 * @param {string} relativePath Path relative to the plugin root.
 * @return {string}
 */
function containerPluginPath( relativePath ) {
	const clean = relativePath.replace( /^\/+/, '' );
	return `/var/www/html/wp-content/plugins/${ pluginDirName() }/${ clean }`;
}

/**
 * Activate this plugin if wp-env did not already do so.
 */
function ensurePluginActive() {
	wp( [ 'plugin', 'activate', pluginDirName() ] );
}

/**
 * Import a media file that already exists inside the mounted plugin tree.
 *
 * @param {string} relativePath Path relative to the plugin root (host + container).
 * @param {string} [title] Attachment title.
 * @return {{ id: number, url: string, relativeSrc: string }}
 */
function importMedia( relativePath, title = 'E2E test image' ) {
	const containerPath = containerPluginPath( relativePath );
	const id = Number(
		wp( [
			'media',
			'import',
			containerPath,
			`--title=${ title }`,
			'--porcelain',
		] )
	);
	if ( ! Number.isFinite( id ) || id < 1 ) {
		throw new Error( `media import failed for ${ relativePath }` );
	}

	const url = wp( [ 'post', 'get', String( id ), '--field=guid' ] );
	const siteUrl = wp( [ 'option', 'get', 'siteurl' ] ).replace( /\/$/, '' );
	let relativeSrc = url;
	if ( url.startsWith( siteUrl ) ) {
		relativeSrc = url.slice( siteUrl.length );
	} else {
		try {
			relativeSrc = new URL( url ).pathname;
		} catch ( err ) {
			relativeSrc = url;
		}
	}

	return { id, url, relativeSrc };
}

/**
 * Create or update a published page by slug.
 *
 * @param {string} slug
 * @param {string} title
 * @param {string} content Block / HTML markup.
 * @return {{ id: number, url: string }}
 */
function upsertPage( slug, title, content ) {
	// wp-env does not forward stdin to `wp --post_content=-`, so write markup
	// onto the mounted plugin tree and persist it with eval-file.
	const generatedDir = path.join( ROOT, 'tests/e2e/.generated' );
	fs.mkdirSync( generatedDir, { recursive: true } );
	fs.writeFileSync(
		path.join( generatedDir, 'upsert.json' ),
		JSON.stringify( { slug, title, content } ),
		'utf8'
	);

	const created = wp( [
		'eval-file',
		containerPluginPath( 'tests/e2e/helpers/upsert-page.php' ),
	] );
	const id = Number(
		created
			.split( '\n' )
			.map( ( line ) => line.trim() )
			.filter( ( line ) => /^\d+$/.test( line ) )
			.pop()
	);

	if ( ! Number.isFinite( id ) || id < 1 ) {
		throw new Error( `Failed to upsert page ${ slug }: ${ created }` );
	}

	const stored = wp( [ 'post', 'get', String( id ), '--field=post_content' ] );
	if ( ! stored || stored === '-' ) {
		throw new Error( `Page ${ slug } was saved without block markup.` );
	}

	const url = wp( [ 'post', 'url', String( id ) ] );
	return { id, url };
}

/**
 * Ensure permalinks use /%postname%/ so pretty routes and /wtbf-img/ work.
 */
function ensurePermalinks() {
	ensurePluginActive();
	wp( [ 'rewrite', 'structure', '/%postname%/', '--hard' ] );
	wp( [ 'rewrite', 'flush', '--hard' ] );
}

/**
 * Count stored BlockForge form entries for a form ID.
 *
 * @param {string} formId
 * @return {number}
 */
function countFormEntries( formId ) {
	const raw = wp( [
		'post',
		'list',
		'--post_type=wtbf_form_entry',
		'--post_status=publish',
		'--meta_key=_wtbf_form_id',
		`--meta_value=${ formId }`,
		'--format=count',
	] );
	const n = Number( raw );
	return Number.isFinite( n ) ? n : 0;
}

/**
 * Reset a user's password for browser login tests.
 *
 * @param {string} user
 * @param {string} password
 */
function setUserPassword( user, password ) {
	wp( [ 'user', 'update', user, `--user_pass=${ password }` ] );
}

module.exports = {
	ROOT,
	DEFAULT_BASE_URL,
	PLUGIN_SLUG,
	wp,
	pluginDirName,
	containerPluginPath,
	ensurePluginActive,
	importMedia,
	upsertPage,
	ensurePermalinks,
	countFormEntries,
	setUserPassword,
};
