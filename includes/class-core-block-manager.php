<?php
/**
 * Hide selected core blocks in the editor.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Core_Block_Manager
 */
class BlockForge_Core_Block_Manager {

	/**
	 * Unregister hidden core blocks in the editor.
	 */
	public function enqueue_editor_assets(): void {
		$names      = BlockForge_Options::core_blocks_to_unregister();
		$variations = BlockForge_Options::variations_to_unregister();
		$allowed    = BlockForge_Options::variations_allowed();
		if ( array() === $names && array() === $variations ) {
			return;
		}

		wp_enqueue_script(
			'wt-blockforge-hide-core-blocks',
			BLOCKFORGE_PLUGIN_URL . 'assets/js/hide-core-blocks.js',
			array( 'wp-blocks', 'wp-dom-ready' ),
			BLOCKFORGE_VERSION,
			true
		);

		wp_localize_script(
			'wt-blockforge-hide-core-blocks',
			'wtbfHiddenCore',
			array(
				'names'              => $names,
				'variations'         => $variations,
				'allowedVariations'  => $allowed,
			)
		);
	}

	/**
	 * Server-side fallback if an allow-list is already in use.
	 *
	 * @param bool|array<int, string> $allowed Allowed blocks.
	 * @param mixed                   $context Editor context.
	 * @return bool|array<int, string>
	 */
	public function filter_allowed_blocks( mixed $allowed, mixed $context ): mixed { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$hidden = BlockForge_Options::core_blocks_to_unregister();
		if ( array() === $hidden || ! is_array( $allowed ) ) {
			return $allowed;
		}

		return array_values(
			array_filter(
				$allowed,
				static fn( $name ) => ! in_array( $name, $hidden, true )
			)
		);
	}
}
