<?php
/**
 * Script module asset for the form view.
 *
 * @package BlockForge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array(
		array(
			'id'     => '@wordpress/interactivity',
			'import' => 'static',
		),
	),
	'version'      => '1.15.0',
);
