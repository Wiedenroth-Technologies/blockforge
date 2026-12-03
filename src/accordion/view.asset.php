<?php
/**
 * Script module asset for the accordion view.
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
	'version'      => '1.5.0',
);
