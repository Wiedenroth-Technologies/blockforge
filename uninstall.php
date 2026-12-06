<?php
/**
 * Uninstall routine – removes all BlockForge data.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$blockforge_options = array(
	'wtbf_enabled_blocks',
	'wtbf_hidden_core_blocks',
	'wtbf_hide_core_details',
	'wtbf_image_optimizer',
	'wtbf_content',
	'wtbf_comments',
	'wtbf_comments_open_rev',
	'wtbf_core_catalog_rev',
	'wtbf_mail',
	'wtbf_last_folder_page',
);

foreach ( $blockforge_options as $blockforge_option ) {
	delete_option( $blockforge_option );
	delete_site_option( $blockforge_option );
}

// Form submission CPT posts and meta.
$blockforge_entries = get_posts(
	array(
		'post_type'      => 'wtbf_form_entry',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'nopaging'       => true,
	)
);
if ( is_array( $blockforge_entries ) ) {
	foreach ( $blockforge_entries as $blockforge_entry_id ) {
		wp_delete_post( (int) $blockforge_entry_id, true );
	}
}

// Transients (form rate limits and related).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wtbf\_%' OR option_name LIKE '\_transient\_timeout\_wtbf\_%' OR option_name LIKE '\_transient\_blockforge\_%' OR option_name LIKE '\_transient\_timeout\_blockforge\_%'"
);

// Optimized sidecars referenced on attachments (original uploads stay).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$blockforge_opt_meta = $wpdb->get_results(
	"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wtbf_optimized_file'"
);
if ( is_array( $blockforge_opt_meta ) ) {
	$blockforge_upload_for_opt = wp_upload_dir();
	$blockforge_basedir        = ( empty( $blockforge_upload_for_opt['error'] ) && ! empty( $blockforge_upload_for_opt['basedir'] ) )
		? trailingslashit( wp_normalize_path( (string) $blockforge_upload_for_opt['basedir'] ) )
		: '';
	foreach ( $blockforge_opt_meta as $blockforge_row ) {
		$blockforge_rel = is_object( $blockforge_row ) ? (string) $blockforge_row->meta_value : '';
		$blockforge_rel = ltrim( str_replace( '\\', '/', $blockforge_rel ), '/' );
		if ( '' !== $blockforge_basedir && '' !== $blockforge_rel && ! str_contains( $blockforge_rel, '..' ) ) {
			$blockforge_opt_path = $blockforge_basedir . $blockforge_rel;
			if ( is_file( $blockforge_opt_path ) ) {
				wp_delete_file( $blockforge_opt_path );
			}
		}
		if ( is_object( $blockforge_row ) && isset( $blockforge_row->post_id ) ) {
			delete_post_meta( (int) $blockforge_row->post_id, '_wtbf_optimized_file' );
		}
	}
}

// Image optimizer cache under uploads.
$blockforge_upload = wp_upload_dir();
if ( empty( $blockforge_upload['error'] ) && ! empty( $blockforge_upload['basedir'] ) ) {
	$blockforge_cache = trailingslashit( (string) $blockforge_upload['basedir'] ) . 'wtbf-cache';
	if ( is_dir( $blockforge_cache ) ) {
		$blockforge_files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $blockforge_cache, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $blockforge_files as $blockforge_file ) {
			if ( $blockforge_file->isDir() ) {
				rmdir( $blockforge_file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			} else {
				unlink( $blockforge_file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			}
		}
		rmdir( $blockforge_cache ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}
}

$blockforge_timestamp = wp_next_scheduled( 'blockforge_purge_form_entries' );
while ( false !== $blockforge_timestamp ) {
	wp_unschedule_event( $blockforge_timestamp, 'blockforge_purge_form_entries' );
	$blockforge_timestamp = wp_next_scheduled( 'blockforge_purge_form_entries' );
}

flush_rewrite_rules();
