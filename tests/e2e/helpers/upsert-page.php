<?php
/**
 * Set published page content from a generated markup file.
 *
 * Invoked inside the wp-env CLI container:
 *   wp eval-file /var/www/html/wp-content/plugins/<plugin>/tests/e2e/helpers/upsert-page.php
 *
 * Reads tests/e2e/.generated/upsert.json written by the Playwright helper.
 *
 * @package BlockForge
 */

// WP-CLI eval-file prepends bootstrap code, so declare(strict_types) is invalid here.

$payload_file = dirname( __DIR__ ) . '/.generated/upsert.json';
if ( ! is_readable( $payload_file ) ) {
	fwrite( STDERR, "Missing upsert payload: {$payload_file}\n" );
	exit( 1 );
}

$payload = json_decode( (string) file_get_contents( $payload_file ), true );
if ( ! is_array( $payload ) ) {
	fwrite( STDERR, "Invalid upsert payload JSON.\n" );
	exit( 1 );
}

$slug    = isset( $payload['slug'] ) ? sanitize_title( (string) $payload['slug'] ) : '';
$title   = isset( $payload['title'] ) ? (string) $payload['title'] : '';
$content = isset( $payload['content'] ) ? (string) $payload['content'] : '';
if ( '' === $slug || '' === $title ) {
	fwrite( STDERR, "Upsert payload requires slug and title.\n" );
	exit( 1 );
}

$existing = get_posts(
	array(
		'name'           => $slug,
		'post_type'      => 'page',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	)
);

$postarr = array(
	'post_type'    => 'page',
	'post_title'   => $title,
	'post_name'    => $slug,
	'post_status'  => 'publish',
	// wp_insert_post()/wp_update_post() unslash; keep JSON `\n` in block attrs.
	'post_content' => wp_slash( $content ),
);

if ( ! empty( $existing[0] ) ) {
	$postarr['ID'] = (int) $existing[0];
	$post_id       = wp_update_post( $postarr, true );
} else {
	$post_id = wp_insert_post( $postarr, true );
}

if ( is_wp_error( $post_id ) || (int) $post_id < 1 ) {
	$message = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'unknown error';
	fwrite( STDERR, "Failed to upsert page {$slug}: {$message}\n" );
	exit( 1 );
}

echo (string) (int) $post_id;
