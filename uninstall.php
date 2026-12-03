<?php
/**
 * Uninstall – remove BlockForge options.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wtbf_enabled_blocks' );
delete_option( 'wtbf_hidden_core_blocks' );
delete_option( 'wtbf_hide_core_details' );
delete_option( 'wtbf_image_optimizer' );
delete_option( 'wtbf_content' );
delete_option( 'wtbf_comments' );
delete_option( 'wtbf_comments_open_rev' );
delete_option( 'wtbf_core_catalog_rev' );
delete_site_option( 'wtbf_enabled_blocks' );
delete_site_option( 'wtbf_hidden_core_blocks' );
delete_site_option( 'wtbf_hide_core_details' );
delete_site_option( 'wtbf_image_optimizer' );
delete_site_option( 'wtbf_content' );
delete_site_option( 'wtbf_comments' );
delete_site_option( 'wtbf_comments_open_rev' );
delete_site_option( 'wtbf_core_catalog_rev' );
