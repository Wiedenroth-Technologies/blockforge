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
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front' ), 5 );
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
	 * Block editor only (does not restyle wp-admin chrome).
	 */
	public function enqueue_editor(): void {
		$this->enqueue_style();
	}

	/**
	 * Front end when BlockForge blocks are present (font-face only; no global restyle).
	 */
	public function enqueue_front(): void {
		if ( is_admin() ) {
			return;
		}

		if ( ! $this->front_needs_font() ) {
			return;
		}

		$this->enqueue_style();
	}

	/**
	 * Shared enqueue after filter / registration checks.
	 */
	private function enqueue_style(): void {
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

	/**
	 * @font-face is harmless without a matching font-family, but skip when unused.
	 */
	private function front_needs_font(): bool {
		if ( ! is_singular() ) {
			return (bool) apply_filters( 'blockforge_enqueue_inter_font_front', false );
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		$content = (string) $post->post_content;
		return str_contains( $content, '<!-- wp:wt/' );
	}
}
