<?php
/**
 * Script module asset for the hero banner view.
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
	'version'      => defined( 'BLOCKFORGE_VERSION' ) ? BLOCKFORGE_VERSION : '1.8.5',
);
