<?php
/**
 * Plugin Name:       Wiedenroth Technologies BlockForge
 * Plugin URI:        https://wiedenroth.tech/software/blockforge
 * Description:       Focused block editor blocks, form inbox, image optimization, SMTP and content helpers. Runs on your server with no account required.
 * Version:           1.16.6
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Wiedenroth Technologies GmbH
 * Author URI:        https://wiedenroth.tech
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wiedenroth-technologies-blockforge
 * Domain Path:       /languages
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLOCKFORGE_VERSION', '1.16.6' );
define( 'BLOCKFORGE_PLUGIN_FILE', __FILE__ );
define( 'BLOCKFORGE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BLOCKFORGE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BLOCKFORGE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'BLOCKFORGE_SLUG', 'wiedenroth-technologies-blockforge' );
define( 'BLOCKFORGE_OPTION_BLOCKS', 'wtbf_enabled_blocks' );
define( 'BLOCKFORGE_OPTION_HIDDEN_CORE', 'wtbf_hidden_core_blocks' );
define( 'BLOCKFORGE_OPTION_IMAGES', 'wtbf_image_optimizer' );
define( 'BLOCKFORGE_OPTION_CONTENT', 'wtbf_content' );

// Light dashboard: define( 'BLOCKFORGE_LIGHT', true ); in wp-config.php

/**
 * Whether the runtime meets declared PHP / WordPress requirements.
 */
function blockforge_requirements_met(): bool {
	global $wp_version;

	if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
		return false;
	}

	$wp = isset( $wp_version ) && is_string( $wp_version ) ? $wp_version : '0';
	return version_compare( $wp, '6.5', '>=' );
}

/**
 * Admin notice when requirements fail after a forced load.
 */
function blockforge_requirements_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__(
		'BlockForge requires PHP 8.1+ and WordPress 6.5+. The plugin cannot run on this site.',
		'wiedenroth-technologies-blockforge'
	);
	echo '</p></div>';
}

/**
 * Load plugin class files (activation and runtime share this).
 */
function blockforge_load_files(): void {
	static $loaded = false;
	if ( $loaded ) {
		return;
	}
	$loaded = true;

	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-blockforge-admin-ui.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-blockforge-options.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-kses.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-fonts.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-block-loader.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-form.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-form-submissions.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-latest-posts.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-core-block-manager.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-image-optimizer.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-content.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-image-scheme.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-content-schema.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-content-validity.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-pages-fold.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-mail.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-comments.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-blockforge.php';
	require_once BLOCKFORGE_PLUGIN_DIR . 'includes/admin/class-blockforge-admin.php';
}

/**
 * Activation: seed defaults and cron only. No remote requests, no mass post updates.
 */
function blockforge_activate(): void {
	if ( ! blockforge_requirements_met() ) {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		deactivate_plugins( BLOCKFORGE_PLUGIN_BASENAME, true );
		wp_die(
			esc_html__(
				'BlockForge requires PHP 8.1+ and WordPress 6.5+.',
				'wiedenroth-technologies-blockforge'
			),
			esc_html__( 'Plugin activation failed', 'wiedenroth-technologies-blockforge' ),
			array( 'back_link' => true )
		);
	}

	blockforge_load_files();
	BlockForge_Options::seed_defaults();
	BlockForge_Comments::seed_defaults();
	BlockForge_Form_Submissions::schedule_purge();
}
register_activation_hook( __FILE__, 'blockforge_activate' );

/**
 * Deactivation: clear form-entry retention cron.
 */
function blockforge_deactivate(): void {
	blockforge_load_files();
	$timestamp = wp_next_scheduled( BlockForge_Form_Submissions::CRON_HOOK );
	while ( false !== $timestamp ) {
		wp_unschedule_event( $timestamp, BlockForge_Form_Submissions::CRON_HOOK );
		$timestamp = wp_next_scheduled( BlockForge_Form_Submissions::CRON_HOOK );
	}
}
register_deactivation_hook( __FILE__, 'blockforge_deactivate' );

if ( ! blockforge_requirements_met() ) {
	add_action( 'admin_notices', 'blockforge_requirements_notice' );
	return;
}

blockforge_load_files();

/**
 * Bootstrap the plugin.
 */
function blockforge_run(): void {
	BlockForge::instance()->run();
}
blockforge_run();
