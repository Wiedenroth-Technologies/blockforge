<?php
/**
 * Plugin Name: BlockForge E2E mail stub
 * Description: Makes wp_mail succeed in @wordpress/env, which has no MTA.
 *
 * Form submit stores the inbox entry first, then sends mail. Without this stub
 * REST returns HTTP 500 even when validation and persistence succeeded.
 *
 * @package BlockForge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'pre_wp_mail', '__return_true' );
