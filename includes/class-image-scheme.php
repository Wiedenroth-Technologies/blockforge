<?php
/**
 * Optional second image on core/image for a dark color scheme,
 * caption alignment, and gallery crop anchor (top / center / bottom).
 *
 * Stored as block attributes only. Extra markup is injected on render so
 * Gutenberg still parses a single core image.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Image_Scheme
 */
class BlockForge_Image_Scheme {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_filter( 'register_block_type_args', array( $this, 'register_attributes' ), 10, 2 );
		add_filter( 'render_block_core/image', array( $this, 'render' ), 12, 2 );
		add_filter( 'render_block_core/gallery', array( $this, 'render_gallery' ), 12, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front_style' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Keep darkId/darkUrl, captionAlign and cropAnchor on the core image block.
	 *
	 * @param array<string, mixed> $args Block type args.
	 * @param string               $name Block name.
	 * @return array<string, mixed>
	 */
	public function register_attributes( array $args, string $name ): array {
		if ( 'core/gallery' === $name ) {
			if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
				$args['attributes'] = array();
			}
			$args['attributes']['rowCrop'] = array(
				'type'    => 'string',
				'default' => '',
			);

			return $args;
		}

		if ( 'core/image' !== $name ) {
			return $args;
		}

		if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			$args['attributes'] = array();
		}

		$args['attributes']['darkId']  = array(
			'type'    => 'number',
			'default' => 0,
		);
		$args['attributes']['darkUrl'] = array(
			'type'    => 'string',
			'default' => '',
		);
		$args['attributes']['captionAlign'] = array(
			'type'    => 'string',
			'default' => 'left',
		);
		$args['attributes']['cropAnchor'] = array(
			'type' => 'string',
		);

		return $args;
	}

	/**
	 * Shared stylesheet registration/enqueue.
	 */
	private function enqueue_style(): void {
		$path = BLOCKFORGE_PLUGIN_DIR . 'assets/css/image-scheme.css';
		if ( ! is_readable( $path ) ) {
			return;
		}

		wp_enqueue_style(
			'wt-blockforge-image-scheme',
			BLOCKFORGE_PLUGIN_URL . 'assets/css/image-scheme.css',
			array(),
			(string) filemtime( $path )
		);
	}

	/**
	 * Front end only when the content uses core/image or gallery.
	 */
	public function enqueue_front_style(): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$content = (string) $post->post_content;
		if (
			! str_contains( $content, '<!-- wp:image' )
			&& ! str_contains( $content, '<!-- wp:gallery' )
		) {
			return;
		}

		$this->enqueue_style();
	}

	/**
	 * Inspector: pick the dark-scheme file from the media library.
	 */
	public function enqueue_editor(): void {
		$this->enqueue_style();

		$js = BLOCKFORGE_PLUGIN_DIR . 'assets/js/image-scheme.js';
		if ( ! is_readable( $js ) ) {
			return;
		}

		wp_enqueue_script(
			'wt-blockforge-image-scheme',
			BLOCKFORGE_PLUGIN_URL . 'assets/js/image-scheme.js',
			array(
				'wp-blocks',
				'wp-hooks',
				'wp-element',
				'wp-i18n',
				'wp-components',
				'wp-block-editor',
				'wp-data',
			),
			(string) filemtime( $js ),
			true
		);

		wp_set_script_translations( 'wt-blockforge-image-scheme', 'wiedenroth-technologies-blockforge', BLOCKFORGE_PLUGIN_DIR . 'languages' );
	}

	/**
	 * Crop anchor, caption alignment, then optional dark-scheme img. Before core lightbox (15).
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function render( string $content, array $block ): string {
		if ( '' === $content ) {
			return $content;
		}

		$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$content = $this->apply_crop_anchor( $content, $attrs );
		$content = $this->apply_caption_align( $content, $attrs );

		$dark_id  = isset( $attrs['darkId'] ) ? (int) $attrs['darkId'] : 0;
		$dark_url = isset( $attrs['darkUrl'] ) ? trim( (string) $attrs['darkUrl'] ) : '';

		if ( $dark_id < 1 && '' === $dark_url ) {
			return $content;
		}

		if ( str_contains( $content, 'wtbf-scheme__dark' ) ) {
			return $content;
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		if ( $processor->next_tag( 'figure' ) ) {
			$processor->add_class( 'wtbf-scheme' );
		}

		$copied = array(
			'alt'    => '',
			'width'  => '',
			'height' => '',
			'style'  => '',
			'sizes'  => '',
		);

		if ( $processor->next_tag( 'img' ) ) {
			$processor->add_class( 'wtbf-scheme__light' );
			$copied['alt']    = (string) $processor->get_attribute( 'alt' );
			$copied['width']  = (string) $processor->get_attribute( 'width' );
			$copied['height'] = (string) $processor->get_attribute( 'height' );
			$copied['style']  = (string) $processor->get_attribute( 'style' );
			$copied['sizes']  = (string) $processor->get_attribute( 'sizes' );
		}

		$html = $processor->get_updated_html();
		$dark = $this->dark_img_html( $dark_id, $dark_url, $attrs, $copied );
		if ( '' === $dark ) {
			return $html;
		}

		if ( ! preg_match( '/<img\b[^>]*>/i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}

		$at = (int) $match[0][1] + strlen( $match[0][0] );

		return substr( $html, 0, $at ) . $dark . substr( $html, $at );
	}

	/**
	 * Gallery crop follows the editor aspect ratio. Original (auto) keeps each photo intact.
	 *
	 * @param string               $content  Block HTML.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param WP_Block|null        $instance Block instance.
	 */
	public function render_gallery( string $content, array $block, $instance = null ): string {
		if ( '' === $content || ! str_contains( $content, '<img' ) ) {
			return $content;
		}

		$attrs  = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$fixed  = $this->gallery_fixed_ratio( $attrs, $content );
		$cropped = str_contains( $content, 'is-cropped' );
		if ( '' === $fixed && ! $cropped ) {
			return $content;
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		if ( $processor->next_tag( 'figure' ) ) {
			if ( '' === $fixed ) {
				$processor->remove_attribute( 'data-wtbf-aspect' );
			} else {
				$processor->set_attribute( 'data-wtbf-aspect', str_replace( ' ', '', $fixed ) );
			}
		}
		$content = $processor->get_updated_html();

		if ( '' === $fixed ) {
			return $this->gallery_intrinsic_ratios( $content );
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		while ( $processor->next_tag( 'img' ) ) {
			$style = trim( (string) $processor->get_attribute( 'style' ) );
			$extra = '--wtbf-row-aspect:' . $fixed . ';aspect-ratio:' . $fixed . ';';
			$processor->set_attribute( 'style', '' === $style ? $extra : rtrim( $style, ';' ) . ';' . $extra );
		}

		return $processor->get_updated_html();
	}

	/**
	 * CSS aspect-ratio from the gallery attribute. Empty means show the whole photo.
	 *
	 * An older rowCrop value is used only when the editor has not stored an aspect ratio yet.
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	private function gallery_fixed_ratio( array $attrs, string $content ): string {
		$ratio = isset( $attrs['aspectRatio'] ) ? trim( (string) $attrs['aspectRatio'] ) : '';
		if ( '1' === $ratio ) {
			$ratio = '1/1';
		}
		if ( preg_match( '#^(\d+(?:\.\d+)?)\s*/\s*(\d+(?:\.\d+)?)$#', $ratio, $m ) ) {
			return $m[1] . ' / ' . $m[2];
		}
		if ( '' !== $ratio || ( $attrs['rowCrop'] ?? '' ) !== 'ratio' ) {
			return '';
		}

		$class = (string) ( $attrs['className'] ?? '' );
		if ( str_contains( $class, 'wtbf-photos-guests' ) || str_contains( $class, 'ecg-photos-guests' ) || str_contains( $content, 'wtbf-photos-guests' ) || str_contains( $content, 'ecg-photos-guests' ) ) {
			return '3 / 4';
		}

		return '4 / 3';
	}

	/**
	 * Keep each photo's own width/height ratio so a cropped gallery row does not clip it.
	 */
	private function gallery_intrinsic_ratios( string $content ): string {
		$processor = new WP_HTML_Tag_Processor( $content );
		while ( $processor->next_tag( 'img' ) ) {
			$width  = (string) $processor->get_attribute( 'width' );
			$height = (string) $processor->get_attribute( 'height' );
			if ( ! preg_match( '/^\d+$/', $width ) || ! preg_match( '/^\d+$/', $height ) || '0' === $width || '0' === $height ) {
				continue;
			}
			$style = trim( (string) $processor->get_attribute( 'style' ) );
			$extra = 'aspect-ratio:' . $width . ' / ' . $height . ';';
			$processor->set_attribute( 'style', '' === $style ? $extra : rtrim( $style, ';' ) . ';' . $extra );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Which part of a cropped gallery image stays visible: top, center, bottom.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $attrs   Block attributes.
	 */
	private function apply_crop_anchor( string $content, array $attrs ): string {
		$anchor = isset( $attrs['cropAnchor'] ) ? (string) $attrs['cropAnchor'] : 'center';
		if ( ! in_array( $anchor, array( 'top', 'center', 'bottom' ), true ) ) {
			$anchor = 'center';
		}

		if ( 'center' === $anchor ) {
			return $content;
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( 'figure' ) ) {
			return $content;
		}

		$processor->add_class( 'has-crop-anchor-' . $anchor );

		return $processor->get_updated_html();
	}

	/**
	 * Caption text alignment: left (default), center, right.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $attrs   Block attributes.
	 */
	private function apply_caption_align( string $content, array $attrs ): string {
		$align = isset( $attrs['captionAlign'] ) ? (string) $attrs['captionAlign'] : 'left';
		if ( ! in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
			$align = 'left';
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( 'figure' ) ) {
			return $content;
		}

		$processor->add_class( 'has-caption-align-' . $align );

		if ( $processor->next_tag( 'figcaption' ) ) {
			$processor->add_class( 'has-text-align-' . $align );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Dark-scheme img, matching the light image box where possible.
	 *
	 * @param array<string, mixed>  $attrs  Block attributes.
	 * @param array<string, string> $copied Light img attributes.
	 */
	private function dark_img_html( int $id, string $url, array $attrs, array $copied ): string {
		$size = isset( $attrs['sizeSlug'] ) ? (string) $attrs['sizeSlug'] : 'medium_large';
		if ( '' === $size ) {
			$size = 'medium_large';
		}

		$img_atts = array(
			'class'    => 'wtbf-scheme__dark',
			'alt'      => $copied['alt'],
			'decoding' => 'async',
		);

		if ( '' !== $copied['width'] ) {
			$img_atts['width'] = $copied['width'];
		}
		if ( '' !== $copied['height'] ) {
			$img_atts['height'] = $copied['height'];
		}
		if ( '' !== $copied['style'] ) {
			$img_atts['style'] = $copied['style'];
		}
		if ( '' !== $copied['sizes'] ) {
			$img_atts['sizes'] = $copied['sizes'];
		}

		if ( $id > 0 ) {
			$img_atts['class'] .= ' wp-image-' . $id;
			$html               = wp_get_attachment_image( $id, $size, false, $img_atts );
			if ( is_string( $html ) && '' !== $html ) {
				return $html;
			}

			$from_id = wp_get_attachment_image_url( $id, $size );
			if ( is_string( $from_id ) && '' !== $from_id ) {
				$url = $from_id;
			}
		}

		if ( '' === $url ) {
			return '';
		}

		$html = sprintf(
			'<img class="%1$s" src="%2$s" alt="%3$s" decoding="async"',
			esc_attr( $img_atts['class'] ),
			esc_url( $url ),
			esc_attr( $copied['alt'] )
		);

		foreach ( array( 'width', 'height', 'style', 'sizes' ) as $key ) {
			if ( '' !== $copied[ $key ] ) {
				$html .= sprintf( ' %s="%s"', $key, esc_attr( $copied[ $key ] ) );
			}
		}

		return $html . ' />';
	}
}
