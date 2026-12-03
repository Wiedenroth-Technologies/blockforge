<?php
/**
 * Locally hosted webfonts (no third-party CDNs).
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and enqueues Inter from plugin assets.
 */
final class BlockForge_Fonts {

	public const STYLE_HANDLE = 'wt-blockforge-inter';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_style' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 5 );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue' ) );
	}

	/**
	 * Register the Inter stylesheet.
	 */
	public function register_style(): void {
		$path = BLOCKFORGE_PLUGIN_DIR . 'assets/css/fonts-inter.css';
		if ( ! is_readable( $path ) ) {
			return;
		}

		wp_register_style(
			self::STYLE_HANDLE,
			BLOCKFORGE_PLUGIN_URL . 'assets/css/fonts-inter.css',
			array(),
			(string) filemtime( $path )
		);
	}

	/**
	 * Enqueue Inter on front and in the block editor.
	 */
	public function enqueue(): void {
		if ( ! (bool) apply_filters( 'blockforge_enqueue_inter_font', true ) ) {
			return;
		}

		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			$this->register_style();
		}

		if ( wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			wp_enqueue_style( self::STYLE_HANDLE );
		}
	}
}
