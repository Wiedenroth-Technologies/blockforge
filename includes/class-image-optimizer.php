<?php
/**
 * Next.js-style image optimization: compress uploads, serve modern formats.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Image_Optimizer
 */
class BlockForge_Image_Optimizer {

	/**
	 * Endpoint path (site root).
	 */
	public const ENDPOINT = 'wtbf-img';

	/**
	 * Cache subdirectory under uploads.
	 */
	public const CACHE_DIR = 'wtbf-cache';

	/**
	 * Attachment ID lookup cache.
	 *
	 * @var array<string, int>
	 */
	private array $ids = array();

	/**
	 * Related attachment lookup index per upload directory.
	 *
	 * @var array<string, array<string, array<int, bool>>>
	 */
	private array $related_file_index = array();

	/**
	 * Dimension cache, keyed by filesystem path.
	 *
	 * @var array<string, array{0:int,1:int}>
	 */
	private array $dims = array();

	/**
	 * Optimized sidecars created during upload, keyed by original absolute path.
	 *
	 * @var array<string, array{path:string,width:int,height:int,mime:string,filesize:int}>
	 */
	private array $pending_optimized = array();

	/**
	 * Meta key for the optimized alternative relative to uploads basedir.
	 */
	public const OPTIMIZED_META = '_wtbf_optimized_file';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'parse_request', array( $this, 'maybe_serve' ), 0 );

		add_filter( 'jpeg_quality', array( $this, 'filter_quality' ) );
		add_filter( 'wp_editor_set_quality', array( $this, 'filter_quality' ), 10, 2 );
		add_filter( 'big_image_size_threshold', array( $this, 'filter_max_dimension' ) );
		add_filter( 'wp_handle_upload', array( $this, 'optimize_upload' ) );
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'store_optimized_metadata' ), 20, 2 );

		add_action( 'template_redirect', array( $this, 'register_delivery_hooks' ) );
	}

	/**
	 * Frontend-only HTML rewriting so the editor keeps original media URLs.
	 */
	public function register_delivery_hooks(): void {
		if ( ! $this->delivery_enabled() || is_feed() ) {
			return;
		}

		if ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) {
			return;
		}

		add_filter( 'wp_content_img_tag', array( $this, 'filter_img_tag' ), 20, 1 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter_attachment_attrs' ), 20, 3 );
		add_filter( 'the_content', array( $this, 'filter_html' ), 20 );
		add_filter( 'render_block', array( $this, 'filter_render_block' ), 5, 2 );
		add_filter( 'render_block', array( $this, 'filter_html' ), 20 );
		add_filter( 'widget_text_content', array( $this, 'filter_html' ), 20 );
		add_filter( 'widget_block_content', array( $this, 'filter_html' ), 20 );
		add_filter( 'post_thumbnail_html', array( $this, 'filter_html' ), 20 );
		add_filter( 'get_custom_logo', array( $this, 'filter_html' ), 20 );
	}

	/**
	 * Serve /wtbf-img/?src=&w=&q= like Next.js /_next/image.
	 *
	 * Only public WordPress media attachments are served. Arbitrary readable
	 * files under uploads/ (private directories, non-attachment paths) are rejected.
	 * Public GET endpoint: values are sanitized; no state is changed.
	 */
	public function maybe_serve( mixed $wp = null ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		if ( ! $this->is_endpoint_request() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only image endpoint.
		$src = isset( $_GET['src'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['src'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only image endpoint.
		$width = isset( $_GET['w'] ) ? absint( wp_unslash( $_GET['w'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only image endpoint.
		$quality = isset( $_GET['q'] ) ? absint( wp_unslash( $_GET['q'] ) ) : $this->quality();

		$src     = $this->normalize_src( $src );
		$width   = $this->snap_width( $width );
		$quality = max( 1, min( 100, $quality ) );

		$path = $this->url_to_local_path( $src );
		if ( '' === $path ) {
			status_header( 404 );
			exit;
		}

		$attachment_id = $this->attachment_id_from_url( $src );
		if ( $attachment_id > 0 && ! $this->path_belongs_to_attachment( $attachment_id, $path ) ) {
			$current = $this->current_file_for_legacy_path( $attachment_id, $path );
			if ( '' !== $current ) {
				$path = $current;
				$src  = '';
			}
		}
		if ( ! $this->is_publicly_servable_image( $attachment_id, $path ) ) {
			status_header( 404 );
			exit;
		}

		$path = $this->prefer_optimized_source( $path, $src );

		$source_mime = wp_get_image_mime( $path );
		if ( ! is_string( $source_mime ) || ! str_starts_with( $source_mime, 'image/' ) ) {
			status_header( 404 );
			exit;
		}

		if ( $this->is_animated_gif( $path ) || $this->is_svg( $path ) ) {
			$this->send_file( $path );
		}

		wp_raise_memory_limit( 'image' );

		$format = $this->negotiate_format( $path );
		$cache  = $this->cache_path( $path, $width, $quality, $format );

		if ( ! is_readable( $cache ) || filemtime( $cache ) < (int) filemtime( $path ) ) {
			if ( ! $this->generate( $path, $cache, $width, $quality, $format ) ) {
				$this->send_file( $path );
			}
		}

		$this->send_file( $cache, $format );
	}

	/**
	 * Whether the path is a publicly viewable image attachment (not private/protected).
	 */
	private function is_publicly_servable_image( int $attachment_id, string $path ): bool {
		if ( $attachment_id < 1 ) {
			return false;
		}

		$attachment = get_post( $attachment_id );
		if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
			return false;
		}

		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}

		if ( ! in_array( $attachment->post_status, array( 'inherit', 'publish' ), true ) ) {
			return false;
		}

		$parent_id = (int) $attachment->post_parent;
		if ( $parent_id > 0 ) {
			$parent = get_post( $parent_id );
			if ( ! $parent instanceof WP_Post ) {
				return false;
			}
			if ( ! is_post_publicly_viewable( $parent ) ) {
				return false;
			}
			if ( '' !== (string) $parent->post_password ) {
				return false;
			}
		}

		return $this->path_belongs_to_attachment( $attachment_id, $path );
	}

	/**
	 * Confirm the resolved filesystem path is this attachment (or a known size/sidecar).
	 */
	private function path_belongs_to_attachment( int $attachment_id, string $path ): bool {
		$path = wp_normalize_path( $path );

		$candidates = array();
		$attached   = get_attached_file( $attachment_id );
		if ( is_string( $attached ) && '' !== $attached ) {
			$candidates[] = wp_normalize_path( $attached );
		}
		if ( function_exists( 'wp_get_original_image_path' ) ) {
			$original = wp_get_original_image_path( $attachment_id );
			if ( is_string( $original ) && '' !== $original ) {
				$candidates[] = wp_normalize_path( $original );
			}
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( is_array( $meta ) ) {
			$uploads = wp_get_upload_dir();
			$basedir = ! empty( $uploads['basedir'] ) ? trailingslashit( wp_normalize_path( (string) $uploads['basedir'] ) ) : '';
			$dir     = '';
			if ( ! empty( $meta['file'] ) && is_string( $meta['file'] ) ) {
				$relative_dir = dirname( str_replace( '\\', '/', $meta['file'] ) );
				if ( '.' !== $relative_dir && '' !== $relative_dir ) {
					$dir = trailingslashit( $relative_dir );
				}
			}

			if ( '' !== $basedir && isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( ! is_array( $size ) || empty( $size['file'] ) || ! is_string( $size['file'] ) ) {
						continue;
					}
					$candidates[] = wp_normalize_path( $basedir . $dir . wp_basename( $size['file'] ) );
				}
			}
		}

		$relative = get_post_meta( $attachment_id, self::OPTIMIZED_META, true );
		if ( is_string( $relative ) && '' !== $relative ) {
			$uploads = wp_get_upload_dir();
			if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
				$candidates[] = wp_normalize_path( trailingslashit( (string) $uploads['basedir'] ) . ltrim( $relative, '/' ) );
			}
		}

		$candidates = array_values( array_unique( array_filter( $candidates ) ) );
		return in_array( $path, $candidates, true );
	}

	/**
	 * Create an optimized alternative beside the upload. Never overwrites the original.
	 *
	 * The original path in $upload stays untouched; the sidecar is linked in
	 * attachment metadata via store_optimized_metadata() (similar to core's
	 * original_image / intermediate sizes pattern).
	 *
	 * @param array<string, mixed> $upload Upload data.
	 * @return array<string, mixed>
	 */
	public function optimize_upload( array $upload ): array {
		if ( ! $this->uploads_enabled() ) {
			return $upload;
		}

		if ( ! $this->image_editor_available() ) {
			return $upload;
		}

		if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
			return $upload;
		}

		$file = (string) $upload['file'];
		$type = (string) $upload['type'];

		if ( ! $this->is_optimizable_mime( $type ) || $this->is_svg( $file ) || $this->is_animated_gif( $file ) ) {
			return $upload;
		}

		$normalized = wp_normalize_path( $file );
		if ( str_contains( $normalized, '/' . self::CACHE_DIR . '/' ) ) {
			return $upload;
		}

		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return $upload;
		}

		$basedir = wp_normalize_path( (string) $uploads['basedir'] );
		if ( ! str_starts_with( $normalized, trailingslashit( $basedir ) ) ) {
			return $upload;
		}

		$keep_alpha = $this->has_transparency( $file );

		wp_raise_memory_limit( 'image' );

		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return $upload;
		}

		$size = $editor->get_size();
		$max  = $this->max_dimension();
		$w    = (int) ( $size['width'] ?? 0 );
		$h    = (int) ( $size['height'] ?? 0 );

		if ( $keep_alpha && $w <= $max && $h <= $max ) {
			return $upload;
		}

		$needs_resize = ( $w > $max || $h > $max );
		if ( $needs_resize ) {
			$resized = $editor->resize( $max, $max, false );
			if ( is_wp_error( $resized ) ) {
				return $upload;
			}
			$size = $editor->get_size();
			$w    = (int) ( $size['width'] ?? $w );
			$h    = (int) ( $size['height'] ?? $h );
		}

		if ( $keep_alpha ) {
			$type = 'image/png';
		}

		$editor->set_quality( $keep_alpha ? 90 : $this->quality() );

		$before  = is_readable( $file ) ? (int) filesize( $file ) : 0;
		$ext     = strtolower( (string) pathinfo( $file, PATHINFO_EXTENSION ) );
		$ext     = '' !== $ext ? $ext : 'jpg';
		$dir     = dirname( $file );
		$base    = (string) pathinfo( $file, PATHINFO_FILENAME );
		$unique  = wp_unique_filename( $dir, $base . '-wtbf-opt.' . $ext );
		$dest    = trailingslashit( $dir ) . $unique;
		$saved   = $editor->save( $dest, $type );

		if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! is_readable( $saved['path'] ) ) {
			$this->unlink_if_exists( $dest );
			return $upload;
		}

		$saved_path = wp_normalize_path( (string) $saved['path'] );
		$after      = (int) filesize( $saved_path );

		if ( $after < 1 || ( $before > 0 && $after >= $before && ! $needs_resize ) ) {
			$this->unlink_if_exists( $saved_path );
			if ( $saved_path !== wp_normalize_path( $dest ) ) {
				$this->unlink_if_exists( $dest );
			}
			return $upload;
		}

		$this->pending_optimized[ $normalized ] = array(
			'path'     => $saved_path,
			'width'    => isset( $saved['width'] ) ? (int) $saved['width'] : $w,
			'height'   => isset( $saved['height'] ) ? (int) $saved['height'] : $h,
			'mime'     => isset( $saved['mime-type'] ) ? (string) $saved['mime-type'] : $type,
			'filesize' => $after,
		);

		return $upload;
	}

	/**
	 * Persist the optimized sidecar as an intermediate size + meta. Original stays.
	 *
	 * @param array<string, mixed> $metadata      Attachment metadata.
	 * @param int                  $attachment_id Attachment ID.
	 * @return array<string, mixed>
	 */
	public function store_optimized_metadata( array $metadata, int $attachment_id ): array {
		$file = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || '' === $file ) {
			return $metadata;
		}

		$key = wp_normalize_path( $file );
		if ( ! isset( $this->pending_optimized[ $key ] ) ) {
			return $metadata;
		}

		$opt = $this->pending_optimized[ $key ];
		unset( $this->pending_optimized[ $key ] );

		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			$this->unlink_if_exists( $opt['path'] );
			return $metadata;
		}

		$basedir = trailingslashit( wp_normalize_path( (string) $uploads['basedir'] ) );
		$opt_path = wp_normalize_path( $opt['path'] );
		if ( ! str_starts_with( $opt_path, $basedir ) || ! is_readable( $opt_path ) ) {
			$this->unlink_if_exists( $opt_path );
			return $metadata;
		}

		$relative = ltrim( substr( $opt_path, strlen( $basedir ) ), '/' );
		update_post_meta( $attachment_id, self::OPTIMIZED_META, $relative );

		if ( ! isset( $metadata['sizes'] ) || ! is_array( $metadata['sizes'] ) ) {
			$metadata['sizes'] = array();
		}

		$metadata['sizes']['wtbf_optimized'] = array(
			'file'      => wp_basename( $opt_path ),
			'width'     => max( 0, (int) $opt['width'] ),
			'height'    => max( 0, (int) $opt['height'] ),
			'mime-type' => (string) $opt['mime'],
			'filesize'  => max( 0, (int) $opt['filesize'] ),
		);

		return $metadata;
	}

	/**
	 * JPEG / WebP / AVIF quality for WP image editors.
	 *
	 * @param int         $quality Current quality.
	 * @param string|null $mime    Mime type when available.
	 */
	public function filter_quality( mixed $quality, mixed $mime = null ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $this->uploads_enabled() ) {
			return max( 1, min( 100, (int) $quality ) );
		}

		return $this->quality();
	}

	/**
	 * Cap the original upload edge length.
	 *
	 * @param mixed $threshold Current threshold.
	 * @return mixed
	 */
	public function filter_max_dimension( mixed $threshold ): mixed {
		if ( ! $this->uploads_enabled() ) {
			return $threshold;
		}

		return $this->max_dimension();
	}

	/**
	 * Enhance BlockForge images before the generic rewrite.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function filter_render_block( string $content, array $block ): string {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( 'wt/team-member' === $name ) {
			return $this->enhance_team_image( $content, $block );
		}

		return $content;
	}

	/**
	 * Add wp-image-{id} so core srcset/sizes kick in, then delivery rewrite runs.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function enhance_team_image( string $content, array $block ): string {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$photos = array();
		$raw    = isset( $attrs['images'] ) && is_array( $attrs['images'] ) ? $attrs['images'] : array();
		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || count( $photos ) >= 3 ) {
				continue;
			}
			$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
			if ( $id < 1 ) {
				continue;
			}
			$photos[] = array(
				'id'  => $id,
				'alt' => isset( $item['alt'] ) ? (string) $item['alt'] : '',
			);
		}

		if ( array() === $photos ) {
			$id = isset( $attrs['imageId'] ) ? (int) $attrs['imageId'] : 0;
			if ( $id > 0 ) {
				$photos[] = array(
					'id'  => $id,
					'alt' => isset( $attrs['imageAlt'] ) ? (string) $attrs['imageAlt'] : '',
				);
			}
		}

		if ( array() === $photos ) {
			return $content;
		}

		$size = isset( $attrs['photoSize'] ) ? (int) $attrs['photoSize'] : 70;
		if ( $size < 1 ) {
			$size = 70;
		}
		$size = min( 240, max( 40, $size ) );

		$processor = new WP_HTML_Tag_Processor( $content );
		$index     = 0;
		while ( $processor->next_tag( 'img' ) && isset( $photos[ $index ] ) ) {
			$photo = $photos[ $index ];
			$id    = (int) $photo['id'];
			++$index;

			$class = (string) $processor->get_attribute( 'class' );
			if ( ! str_contains( $class, 'wp-image-' ) ) {
				$processor->set_attribute( 'class', trim( $class . ' wp-image-' . $id ) );
			}

			if ( ! $processor->get_attribute( 'sizes' ) ) {
				$processor->set_attribute( 'sizes', $size . 'px' );
			}

			$meta = wp_get_attachment_image_src( $id, 'full' );
			if ( is_array( $meta ) ) {
				if ( ! $processor->get_attribute( 'width' ) && ! empty( $meta[1] ) ) {
					$processor->set_attribute( 'width', (string) (int) $meta[1] );
				}
				if ( ! $processor->get_attribute( 'height' ) && ! empty( $meta[2] ) ) {
					$processor->set_attribute( 'height', (string) (int) $meta[2] );
				}
			}

			$alt = (string) ( $photo['alt'] ?? '' );
			if ( '' !== $alt && ! $processor->get_attribute( 'alt' ) ) {
				$processor->set_attribute( 'alt', $alt );
			}
		}

		return $processor->get_updated_html();
	}

	/**
	 * Rewrite a full HTML blob.
	 *
	 * @param string $html HTML.
	 */
	public function filter_html( string $html ): string {
		if ( ! $this->delivery_enabled() || '' === $html || ! str_contains( $html, '<img' ) ) {
			return $html;
		}

		return $this->rewrite_html( $html );
	}

	/**
	 * Rewrite a single img tag from wp_filter_content_tags.
	 *
	 * @param string $html Img tag HTML.
	 */
	public function filter_img_tag( string $html ): string {
		if ( ! $this->delivery_enabled() ) {
			return $html;
		}

		return $this->rewrite_html( $html );
	}

	/**
	 * Point attachment images at the optimizer.
	 *
	 * @param array<string, mixed> $attr       Attributes.
	 * @param WP_Post              $attachment Attachment.
	 * @param mixed                $size       Size.
	 * @return array<string, mixed>
	 */
	public function filter_attachment_attrs( array $attr, WP_Post $attachment, mixed $size ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $this->delivery_enabled() || empty( $attr['src'] ) || ! is_string( $attr['src'] ) ) {
			return $attr;
		}

		$class = isset( $attr['class'] ) ? (string) $attr['class'] : '';
		if ( str_contains( $class, 'wtbf-skip-optimize' ) ) {
			return $attr;
		}

		$original = wp_get_attachment_url( $attachment->ID );
		$original = is_string( $original ) && '' !== $original ? $original : $attr['src'];

		if ( ! $this->is_local_upload( $original ) ) {
			return $attr;
		}

		$width = isset( $attr['width'] ) ? (int) $attr['width'] : 0;
		if ( $width < 1 ) {
			$dims  = $this->dimensions_for_url( $original );
			$width = $dims[0];
		}

		$attr['src'] = $this->optimizer_url( $original, $width > 0 ? $width : $this->default_width() );

		if ( ! empty( $attr['srcset'] ) && is_string( $attr['srcset'] ) ) {
			$attr['srcset'] = $this->rewrite_srcset( $attr['srcset'], $original );
		}

		if ( empty( $attr['decoding'] ) ) {
			$attr['decoding'] = 'async';
		}

		return $attr;
	}

	/**
	 * Walk img tags and rewrite src/srcset.
	 *
	 * @param string $html HTML.
	 */
	private function rewrite_html( string $html ): string {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}

		$processor = new WP_HTML_Tag_Processor( $html );
		$changed   = false;

		while ( $processor->next_tag( 'img' ) ) {
			$src = $processor->get_attribute( 'src' );
			if ( ! is_string( $src ) || '' === $src ) {
				continue;
			}

			if ( $this->should_skip_img( $processor, $src ) ) {
				continue;
			}

			$original = $this->delivery_source_url( $src, (string) $processor->get_attribute( 'class' ) );
			if ( '' === $original || ! $this->is_local_upload( $original ) ) {
				// Cannot resolve to a file the endpoint can serve: keep the original src.
				continue;
			}

			$width = (int) $processor->get_attribute( 'width' );
			$dims  = $this->dimensions_for_url( $original );

			if ( $width < 1 ) {
				$width = $dims[0];
			}

			if ( $dims[0] > 0 && ! $processor->get_attribute( 'width' ) ) {
				$processor->set_attribute( 'width', (string) $dims[0] );
			}
			if ( $dims[1] > 0 && ! $processor->get_attribute( 'height' ) ) {
				$processor->set_attribute( 'height', (string) $dims[1] );
			}

			$display_w = $width > 0 ? $width : $this->default_width();
			$processor->set_attribute( 'src', $this->optimizer_url( $original, $display_w ) );

			$srcset = $processor->get_attribute( 'srcset' );
			if ( is_string( $srcset ) && '' !== $srcset ) {
				$processor->set_attribute( 'srcset', $this->rewrite_srcset( $srcset, $original ) );
			} else {
				$built = $this->build_srcset( $original, $dims[0] > 0 ? $dims[0] : $display_w );
				if ( '' !== $built ) {
					$processor->set_attribute( 'srcset', $built );
				}
			}

			if ( ! $processor->get_attribute( 'sizes' ) && $display_w > 0 ) {
				$processor->set_attribute( 'sizes', '(max-width: ' . $display_w . 'px) 100vw, ' . $display_w . 'px' );
			}

			if ( ! $processor->get_attribute( 'decoding' ) ) {
				$processor->set_attribute( 'decoding', 'async' );
			}

			$processor->set_attribute( 'data-wtbf-img', '1' );
			$changed = true;
		}

		return $changed ? $processor->get_updated_html() : $html;
	}

	/**
	 * @param WP_HTML_Tag_Processor $processor Tag processor.
	 * @param string                $src       Current src.
	 */
	private function should_skip_img( WP_HTML_Tag_Processor $processor, string $src ): bool {
		if ( str_starts_with( $src, 'data:' ) || str_contains( $src, '/' . self::ENDPOINT ) ) {
			return true;
		}

		if ( $processor->get_attribute( 'data-wtbf-img' ) || $processor->get_attribute( 'data-wtbf-skip' ) ) {
			return true;
		}

		$class = (string) $processor->get_attribute( 'class' );
		if ( str_contains( $class, 'wtbf-skip-optimize' ) ) {
			return true;
		}

		$path = strtolower( (string) wp_parse_url( $src, PHP_URL_PATH ) );

		return str_ends_with( $path, '.svg' ) || str_ends_with( $path, '.ico' );
	}

	/**
	 * @param string $srcset   Existing srcset.
	 * @param string $original Original upload URL.
	 */
	private function rewrite_srcset( string $srcset, string $original ): string {
		$parts = array_map( 'trim', explode( ',', $srcset ) );
		$out   = array();
		$seen  = array();

		foreach ( $parts as $part ) {
			if ( '' === $part ) {
				continue;
			}

			if ( preg_match( '/\s+(\d+)w$/', $part, $match ) ) {
				$w = $this->snap_width( (int) $match[1] );
				if ( isset( $seen[ $w ] ) ) {
					continue;
				}
				$seen[ $w ] = true;
				$out[]      = $this->optimizer_url( $original, $w ) . ' ' . $w . 'w';
				continue;
			}

			$out[] = $part;
		}

		return implode( ', ', $out );
	}

	/**
	 * @param string $original Original URL.
	 * @param int    $native_w Native width.
	 */
	private function build_srcset( string $original, int $native_w ): string {
		$cap   = $native_w > 0 ? $native_w : $this->max_dimension();
		$items = array();

		foreach ( $this->allowed_widths() as $width ) {
			if ( $width <= $cap ) {
				$items[] = $this->optimizer_url( $original, $width ) . ' ' . $width . 'w';
			}
		}

		return implode( ', ', $items );
	}

	/**
	 * Public optimizer URL for a local upload.
	 *
	 * @param string $src   Source URL.
	 * @param int    $width Target width.
	 */
	public function optimizer_url( string $src, int $width ): string {
		$relative = $this->to_query_src( $src );
		$width    = $this->snap_width( $width );

		return add_query_arg(
			array(
				'src' => $relative,
				'w'   => $width,
				'q'   => $this->quality(),
			),
			home_url( '/' . self::ENDPOINT . '/' )
		);
	}

	/**
	 * Source URL to hand to the optimizer for an <img>, or '' to leave the tag untouched.
	 *
	 * Prefers the attachment ID from the wp-image-<ID> class, because edited images
	 * (-e<timestamp>) and big-image -scaled files keep intermediate size names that
	 * no longer map back to the attachment via attachment_url_to_postid().
	 * Always returns the current attached file so edited crops stay edited.
	 *
	 * @param string $src   Current src.
	 * @param string $class Class attribute.
	 */
	private function delivery_source_url( string $src, string $class ): string {
		$id = 0;
		if ( preg_match( '/(?:^|\s)wp-image-(\d+)(?:\s|$)/', $class, $m ) ) {
			$candidate = (int) $m[1];
			if ( $candidate > 0 && wp_attachment_is_image( $candidate ) ) {
				$id = $candidate;
			}
		}
		if ( $id < 1 ) {
			$id = $this->attachment_id_from_url( $src );
		}

		if ( $id > 0 ) {
			$full = wp_get_attachment_url( $id );
			if ( is_string( $full ) && '' !== $full && $this->is_local_upload( $full ) && $this->endpoint_can_serve( $full ) ) {
				return $full;
			}
			return '';
		}

		$original = $this->original_url( $src );
		if ( $this->is_local_upload( $original ) && $this->endpoint_can_serve( $original ) ) {
			return $original;
		}
		if ( $this->is_local_upload( $src ) && $this->endpoint_can_serve( $src ) ) {
			return $src;
		}

		return '';
	}

	/**
	 * Whether the /wtbf-img/ endpoint would serve this source (public attachment file).
	 *
	 * @param string $url Source URL.
	 */
	private function endpoint_can_serve( string $url ): bool {
		$path = $this->url_to_local_path( $url );
		if ( '' === $path ) {
			return false;
		}
		$id = $this->attachment_id_from_url( $url );
		if ( $id > 0 && ! $this->path_belongs_to_attachment( $id, $path ) ) {
			$current = $this->current_file_for_legacy_path( $id, $path );
			if ( '' !== $current ) {
				$path = $current;
			}
		}

		return $this->is_publicly_servable_image( $id, $path );
	}

	/**
	 * Normalize an upload basename for comparison: drop -WxH, -scaled and -e<timestamp>.
	 *
	 * @param string $file Basename.
	 */
	private function normalize_basename( string $file ): string {
		$out = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/', '', $file );
		$out = is_string( $out ) ? $out : $file;
		$out = preg_replace( '/-e\d{9,}(?=(?:-scaled)?\.[a-zA-Z0-9]+$)/', '', $out );
		$out = is_string( $out ) ? $out : $file;
		$out = preg_replace( '/-scaled(?=\.[a-zA-Z0-9]+$)/', '', $out );

		return strtolower( is_string( $out ) ? $out : $file );
	}

	/**
	 * Find the attachment for a URL that names a pre-edit backup, the unscaled
	 * original, or an intermediate size generated before an edit.
	 *
	 * @param string $url URL or site-relative path.
	 */
	private function attachment_id_from_related_file( string $url ): int {
		global $wpdb;

		$norm = $this->normalize_src( $url );
		$path = (string) wp_parse_url( $norm, PHP_URL_PATH );
		if ( '' === $path ) {
			return 0;
		}
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return 0;
		}
		$base_path = wp_parse_url( (string) $uploads['baseurl'], PHP_URL_PATH );
		$base_path = is_string( $base_path ) ? untrailingslashit( $base_path ) : '';
		if ( '' === $base_path || ! str_contains( $path, $base_path . '/' ) ) {
			return 0;
		}
		$rel = substr( $path, strpos( $path, $base_path . '/' ) + strlen( $base_path ) + 1 );
		$rel = rawurldecode( $rel );
		if ( '' === $rel || str_contains( $rel, '..' ) ) {
			return 0;
		}
		$dir  = dirname( $rel );
		$dir  = ( '.' === $dir ) ? '' : $dir;
		$want = $this->normalize_basename( wp_basename( $rel ) );

		if ( ! isset( $this->related_file_index[ $dir ] ) ) {
			$prefix = '' === $dir ? '' : $dir . '/';
			$like   = $wpdb->esc_like( $prefix ) . '%';
			// Load the directory and related file names in bulk, once per request.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk lookup; result is cached in related_file_index for the request.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT a.post_id, a.meta_value, b.meta_value AS backups FROM {$wpdb->postmeta} a LEFT JOIN {$wpdb->postmeta} b ON b.post_id = a.post_id AND b.meta_key = '_wp_attachment_backup_sizes' WHERE a.meta_key = '_wp_attached_file' AND a.meta_value LIKE %s",
					$like
				)
			);
			if ( ! is_array( $rows ) ) {
				$rows = array();
			}

			$index = array();
			$files = array();
			foreach ( $rows as $row ) {
				$file = (string) $row->meta_value;
				$fdir = dirname( $file );
				$fdir = ( '.' === $fdir ) ? '' : $fdir;
				if ( $fdir !== $dir ) {
					continue;
				}
				$id            = (int) $row->post_id;
				$files[ $id ]  = true;
				$names         = array( $file );
				$backups       = maybe_unserialize( $row->backups );
				if ( is_array( $backups ) ) {
					foreach ( $backups as $backup ) {
						if ( is_array( $backup ) && ! empty( $backup['file'] ) && is_string( $backup['file'] ) ) {
							$names[] = $backup['file'];
						}
					}
				}
				foreach ( $names as $name ) {
					$index[ $this->normalize_basename( wp_basename( $name ) ) ][ $id ] = true;
				}
			}

			if ( $files ) {
				$marker    = 's:14:"original_image";s:';
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk lookup; result is cached in related_file_index for the request.
				$originals = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT m.post_id, SUBSTRING(m.meta_value, LOCATE(%s, m.meta_value), 4096) AS original FROM {$wpdb->postmeta} a INNER JOIN {$wpdb->postmeta} m ON m.post_id = a.post_id AND m.meta_key = '_wp_attachment_metadata' WHERE a.meta_key = '_wp_attached_file' AND a.meta_value LIKE %s AND m.meta_value LIKE %s",
						$marker,
						$like,
						'%' . $wpdb->esc_like( $marker ) . '%'
					)
				);
				foreach ( is_array( $originals ) ? $originals : array() as $row ) {
					$id = (int) $row->post_id;
					if ( ! isset( $files[ $id ] ) ) {
						continue;
					}
					$original = null;
					$part     = (string) $row->original;
					if ( str_starts_with( $part, $marker ) ) {
						$rest = substr( $part, strlen( $marker ) );
						$sep  = strpos( $rest, ':"' );
						if ( false !== $sep && ctype_digit( substr( $rest, 0, $sep ) ) ) {
							$len       = (int) substr( $rest, 0, $sep );
							$value     = substr( $rest, $sep + 2, $len );
							if ( strlen( $value ) === $len && '";' === substr( $rest, $sep + 2 + $len, 2 ) ) {
								$original = $value;
							}
						}
					}
					if ( null === $original ) {
						$meta     = wp_get_attachment_metadata( $id );
						$original = is_array( $meta ) && ! empty( $meta['original_image'] ) && is_string( $meta['original_image'] ) ? $meta['original_image'] : '';
					}
					if ( '' !== $original && '0' !== $original ) {
						$index[ $this->normalize_basename( wp_basename( $original ) ) ][ $id ] = true;
					}
				}
			}
			$this->related_file_index[ $dir ] = $index;
		}

		$matches = $this->related_file_index[ $dir ][ $want ] ?? array();

		$ids = array_keys( $matches );
		if ( 1 === count( $ids ) ) {
			return (int) $ids[0];
		}
		if ( count( $ids ) > 1 ) {
			// Ambiguous: prefer the newest attachment only if exactly one is an image; otherwise give up.
			$images = array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
			if ( 1 === count( $images ) ) {
				return (int) $images[0];
			}
		}

		return 0;
	}

	/**
	 * If $path is an older version of the attachment (pre-edit backup, unscaled
	 * original or an intermediate generated before the edit), return the current
	 * attached file so the visible crop stays the edited one. '' otherwise.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $path          Resolved local path.
	 */
	private function current_file_for_legacy_path( int $attachment_id, string $path ): string {
		$attached = get_attached_file( $attachment_id );
		if ( ! is_string( $attached ) || '' === $attached || ! is_readable( $attached ) ) {
			return '';
		}
		$attached = wp_normalize_path( $attached );
		$path     = wp_normalize_path( $path );
		if ( dirname( $attached ) !== dirname( $path ) ) {
			return '';
		}
		if ( $this->normalize_basename( wp_basename( $attached ) ) !== $this->normalize_basename( wp_basename( $path ) ) ) {
			// Allow backups whose name differs from the attached file.
			$backups = get_post_meta( $attachment_id, '_wp_attachment_backup_sizes', true );
			$found   = false;
			if ( is_array( $backups ) ) {
				foreach ( $backups as $backup ) {
					if ( is_array( $backup ) && ! empty( $backup['file'] ) && is_string( $backup['file'] ) && $this->normalize_basename( wp_basename( $backup['file'] ) ) === $this->normalize_basename( wp_basename( $path ) ) ) {
						$found = true;
						break;
					}
				}
			}
			if ( ! $found ) {
				return '';
			}
		}

		return $attached;
	}

	/**
	 * Strip size suffixes and prefer the attachment original.
	 *
	 * @param string $url Image URL.
	 */
	private function original_url( string $url ): string {
		$id = $this->attachment_id_from_url( $url );
		if ( $id > 0 ) {
			// Current attached file (edited crop / -scaled), not the pre-edit original.
			$full = wp_get_attachment_url( $id );
			if ( ! is_string( $full ) || '' === $full ) {
				$full = wp_get_original_image_url( $id );
			}
			if ( is_string( $full ) && '' !== $full ) {
				return $full;
			}
		}

		$stripped = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/', '', $url );
		$stripped = is_string( $stripped ) ? $stripped : $url;
		$stripped = preg_replace( '/-scaled(?=\.[a-zA-Z0-9]+$)/', '', $stripped );

		return is_string( $stripped ) ? $stripped : $url;
	}

	/**
	 * Resolve a media URL for attachment_url_to_postid().
	 *
	 * to_query_src() stores compact site-relative paths (e.g. /wp-content/uploads/…).
	 * WordPress' attachment_url_to_postid() requires a full URL matching uploads baseurl.
	 *
	 * @param string $url Absolute or site-relative URL.
	 */
	private function absolute_attachment_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		if ( str_starts_with( $url, '//' ) ) {
			return ( is_ssl() ? 'https:' : 'http:' ) . $url;
		}

		$parts = wp_parse_url( $url );
		if ( is_array( $parts ) && ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
			return $url;
		}

		if ( ! str_starts_with( $url, '/' ) ) {
			return $url;
		}

		$uploads = wp_get_upload_dir();
		if ( empty( $uploads['error'] ) ) {
			$baseurl   = untrailingslashit( (string) $uploads['baseurl'] );
			$base_path = wp_parse_url( $baseurl, PHP_URL_PATH );
			$base_path = is_string( $base_path ) ? untrailingslashit( $base_path ) : '';

			// Preferred: rebuild from uploads baseurl (matches to_query_src; no home-path doubling).
			if ( '' !== $base_path && str_starts_with( $url, $base_path . '/' ) ) {
				return $baseurl . substr( $url, strlen( $base_path ) );
			}
			if ( '' !== $base_path && $url === $base_path ) {
				return $baseurl;
			}
		}

		$home      = untrailingslashit( home_url() );
		$home_path = wp_parse_url( $home, PHP_URL_PATH );
		$home_path = is_string( $home_path ) ? untrailingslashit( $home_path ) : '';

		// Subdirectory installs: if $url already includes the home path prefix, prepend origin only.
		if ( '' !== $home_path && ( $url === $home_path || str_starts_with( $url, $home_path . '/' ) ) ) {
			$origin = (string) preg_replace( '#^(https?://[^/]+).*$#', '$1', $home );
			return $origin . $url;
		}

		return $home . $url;
	}

	/**
	 * @param string $url URL.
	 */
	private function attachment_id_from_url( string $url ): int {
		$key = $url;
		if ( isset( $this->ids[ $key ] ) ) {
			return $this->ids[ $key ];
		}

		$lookup = $this->absolute_attachment_url( $url );

		$id = attachment_url_to_postid( $lookup );
		if ( $id < 1 ) {
			$stripped = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/', '', $lookup );
			$stripped = is_string( $stripped ) ? $stripped : $lookup;
			$stripped = preg_replace( '/-scaled(?=\.[a-zA-Z0-9]+$)/', '', $stripped );
			if ( is_string( $stripped ) && $stripped !== $lookup ) {
				$id = attachment_url_to_postid( $stripped );
			}
		}

		if ( $id < 1 ) {
			$id = $this->attachment_id_from_related_file( $key );
		}

		$this->ids[ $key ] = (int) $id;
		return $this->ids[ $key ];
	}

	/**
	 * @param string $url URL.
	 * @return array{0:int,1:int}
	 */
	private function dimensions_for_url( string $url ): array {
		$path = $this->url_to_local_path( $url );
		if ( '' === $path ) {
			return array( 0, 0 );
		}

		if ( isset( $this->dims[ $path ] ) ) {
			return $this->dims[ $path ];
		}

		$size = wp_getimagesize( $path );
		$w    = is_array( $size ) ? (int) $size[0] : 0;
		$h    = is_array( $size ) ? (int) $size[1] : 0;

		$this->dims[ $path ] = array( $w, $h );
		return $this->dims[ $path ];
	}

	/**
	 * Map a URL to an uploads path. Empty string if not a local upload.
	 *
	 * @param string $url URL or path.
	 */
	private function url_to_local_path( string $url ): string {
		$url = $this->normalize_src( $url );
		if ( '' === $url || str_starts_with( $url, 'data:' ) ) {
			return '';
		}

		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return '';
		}

		$basedir   = wp_normalize_path( (string) $uploads['basedir'] );
		$baseurl   = (string) $uploads['baseurl'];
		$base_path = wp_parse_url( $baseurl, PHP_URL_PATH );
		$base_path = is_string( $base_path ) ? untrailingslashit( $base_path ) : '';
		$src_path  = wp_parse_url( $url, PHP_URL_PATH );
		$rel       = '';

		if ( is_string( $src_path ) && '' !== $base_path && str_starts_with( $src_path, $base_path . '/' ) ) {
			$rel = substr( $src_path, strlen( $base_path ) );
		} else {
			$url_norm  = (string) set_url_scheme( $url );
			$base_norm = (string) set_url_scheme( $baseurl );
			if ( str_starts_with( $url_norm, $base_norm ) ) {
				$rel = substr( $url_norm, strlen( $base_norm ) );
			}
		}

		if ( ! is_string( $rel ) || '' === $rel ) {
			return '';
		}

		$file = wp_normalize_path( $basedir . '/' . ltrim( $rel, '/' ) );
		$real = realpath( $file );
		$root = realpath( $basedir );

		if ( ! is_string( $real ) || ! is_string( $root ) || ! is_readable( $real ) ) {
			return '';
		}

		$real = wp_normalize_path( $real );
		$root = trailingslashit( wp_normalize_path( $root ) );

		if ( ! str_starts_with( $real, $root ) ) {
			return '';
		}

		if ( str_contains( $real, '/' . self::CACHE_DIR . '/' ) ) {
			return '';
		}

		return $real;
	}

	/**
	 * @param string $url URL.
	 */
	private function is_local_upload( string $url ): bool {
		return '' !== $this->url_to_local_path( $url );
	}

	/**
	 * Compact src query value (path under uploads when possible).
	 *
	 * @param string $src URL.
	 */
	private function to_query_src( string $src ): string {
		$src     = $this->normalize_src( $src );
		$uploads = wp_get_upload_dir();
		$baseurl = (string) $uploads['baseurl'];
		$path    = (string) wp_parse_url( $baseurl, PHP_URL_PATH );
		$path    = is_string( $path ) ? untrailingslashit( $path ) : '';

		$norm = (string) set_url_scheme( $src );
		$base = (string) set_url_scheme( $baseurl );
		if ( str_starts_with( $norm, $base ) ) {
			return $path . substr( $norm, strlen( $base ) );
		}

		if ( str_starts_with( $src, '/' ) ) {
			return $src;
		}

		return $src;
	}

	/**
	 * @param string $src Raw src.
	 */
	private function normalize_src( string $src ): string {
		$src = html_entity_decode( $src, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$src = trim( $src );
		if ( '' === $src ) {
			return '';
		}

		if ( str_starts_with( $src, '//' ) ) {
			$src = ( is_ssl() ? 'https:' : 'http:' ) . $src;
		}

		$parts = wp_parse_url( $src );
		if ( ! is_array( $parts ) ) {
			return strtok( $src, '?' ) ?: $src;
		}

		if ( ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
			$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
			$host = (string) $parts['host'];
			if ( ! empty( $parts['port'] ) ) {
				$host .= ':' . $parts['port'];
			}

			return $parts['scheme'] . '://' . $host . $path;
		}

		return isset( $parts['path'] ) ? (string) $parts['path'] : $src;
	}

	/**
	 * @param string $source Source file.
	 * @param string $dest   Cache destination.
	 * @param int    $width  Target width.
	 * @param int    $quality Quality.
	 * @param string $mime   Output mime.
	 */
	private function generate( string $source, string $dest, int $width, int $quality, string $mime ): bool {
		if ( ! $this->image_editor_available() ) {
			return false;
		}

		$dir = dirname( $dest );
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$this->ensure_cache_protection( $dir );

		$editor = wp_get_image_editor( $source );
		if ( is_wp_error( $editor ) ) {
			return false;
		}

		$size  = $editor->get_size();
		$src_w = (int) ( $size['width'] ?? 0 );

		if ( $width > 0 && $src_w > 0 && $width < $src_w ) {
			$resized = $editor->resize( $width, null, false );
			if ( is_wp_error( $resized ) ) {
				return false;
			}
		}

		$source_mime = wp_get_image_mime( $source );
		if ( 'image/png' === $source_mime || $this->has_transparency( $source ) ) {
			$quality = max( $quality, 90 );
		}

		$editor->set_quality( $quality );

		$saved = $editor->save( $dest, $mime );
		if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! is_readable( $saved['path'] ) ) {
			return false;
		}

		$saved_path = (string) $saved['path'];
		if ( $saved_path !== $dest && is_readable( $saved_path ) ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
			@rename( $saved_path, $dest );
		}

		return is_readable( $dest );
	}

	/**
	 * @param string $path Source path.
	 * @param int    $width Width.
	 * @param int    $quality Quality.
	 * @param string $mime Mime.
	 */
	private function cache_path( string $path, int $width, int $quality, string $mime ): string {
		$uploads = wp_get_upload_dir();
		$ext     = $this->extension_for_mime( $mime );
		$hash    = hash( 'sha256', $path . '|a2|' . filemtime( $path ) . '|' . $width . '|' . $quality . '|' . $mime );

		return wp_normalize_path( $uploads['basedir'] . '/' . self::CACHE_DIR . '/' . substr( $hash, 0, 2 ) . '/' . $hash . '.' . $ext );
	}

	/**
	 * @param string $dir Cache directory.
	 */
	private function ensure_cache_protection( string $dir ): void {
		$root    = wp_get_upload_dir();
		$base    = wp_normalize_path( (string) $root['basedir'] . '/' . self::CACHE_DIR );
		$index   = $base . '/index.php';
		$htaccess = $base . '/.htaccess';

		if ( ! is_readable( $index ) ) {
			wp_mkdir_p( $base );
			file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		if ( ! is_readable( $htaccess ) ) {
			file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				$htaccess,
				"Options -Indexes\n<FilesMatch \"\\.php$\">\nDeny from all\n</FilesMatch>\n"
			);
		}

		unset( $dir );
	}

	/**
	 * @param string $path File path.
	 */
	private function negotiate_format( string $path ): string {
		$original = wp_get_image_mime( $path );
		$original = is_string( $original ) && '' !== $original ? $original : 'image/jpeg';

		if ( $this->has_transparency( $path ) ) {
			return $original;
		}

		if ( ! $this->modern_formats() ) {
			return $original;
		}

		$accept = isset( $_SERVER['HTTP_ACCEPT'] )
			? strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ACCEPT'] ) ) )
			: '';

		if ( str_contains( $accept, 'image/avif' ) && wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) ) ) {
			return 'image/avif';
		}

		if ( ( str_contains( $accept, 'image/webp' ) || '' === $accept ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			return 'image/webp';
		}

		return $original;
	}

	/**
	 * @param string $path File.
	 * @param string $mime Optional mime.
	 */
	private function send_file( string $path, string $mime = '' ): void {
		if ( '' === $mime ) {
			$detected = wp_get_image_mime( $path );
			$mime     = is_string( $detected ) && '' !== $detected ? $detected : 'application/octet-stream';
		}

		$mtime = (int) filemtime( $path );
		$etag  = '"' . md5( $path . $mtime . filesize( $path ) ) . '"';
		$ims   = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_IF_NONE_MATCH'] ) ) ) : '';

		header( 'Content-Type: ' . $mime );
		header( 'Cache-Control: public, max-age=31536000, immutable' );
		header( 'Vary: Accept' );
		header( 'ETag: ' . $etag );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $mtime ) . ' GMT' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );

		if ( $ims === $etag ) {
			status_header( 304 );
			exit;
		}

		header( 'Content-Length: ' . (string) filesize( $path ) );
		status_header( 200 );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Whether this request is the optimizer endpoint.
	 */
	private function is_endpoint_request(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['wtbf_img'] ) ) {
			return true;
		}

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			return false;
		}

		$path      = untrailingslashit( $path );
		$home_path = wp_parse_url( home_url( '/' . self::ENDPOINT ), PHP_URL_PATH );
		$home_path = is_string( $home_path ) ? untrailingslashit( $home_path ) : '';

		return $path === $home_path || str_ends_with( $path, '/' . self::ENDPOINT );
	}

	/**
	 * Next.js-style width list plus a few thumbnail sizes.
	 *
	 * @return array<int, int>
	 */
	public function allowed_widths(): array {
		$widths = array( 96, 128, 150, 256, 300, 384, 640, 750, 768, 828, 1024, 1080, 1200, 1536, 1920, 2048, 2560 );
		$widths = apply_filters( 'blockforge_image_allowed_widths', $widths );

		$widths = array_values(
			array_unique(
				array_filter(
					array_map( 'intval', is_array( $widths ) ? $widths : array() ),
					static fn( int $w ): bool => $w > 0
				)
			)
		);
		sort( $widths, SORT_NUMERIC );

		return $widths;
	}

	/**
	 * @param int $width Requested width.
	 */
	private function snap_width( int $width ): int {
		$allowed = $this->allowed_widths();
		if ( array() === $allowed ) {
			return 1080;
		}

		if ( $width < 1 ) {
			return $this->default_width();
		}

		foreach ( $allowed as $candidate ) {
			if ( $candidate >= $width ) {
				return $candidate;
			}
		}

		return (int) end( $allowed );
	}

	/**
	 * Default src width.
	 */
	private function default_width(): int {
		return 1080;
	}

	/**
	 * @param string $mime Mime type.
	 */
	private function extension_for_mime( string $mime ): string {
		$map = array(
			'image/avif' => 'avif',
			'image/webp' => 'webp',
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/gif'  => 'gif',
		);

		return $map[ $mime ] ?? 'img';
	}

	/**
	 * @param string $mime Mime.
	 */
	private function is_optimizable_mime( string $mime ): bool {
		return in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' ), true );
	}

	/**
	 * PNG/WebP/GIF with an alpha channel must not be flattened to JPEG/AVIF.
	 */
	private function has_transparency( string $path ): bool {
		if ( ! is_readable( $path ) ) {
			return false;
		}

		$mime = wp_get_image_mime( $path );
		if ( ! is_string( $mime ) ) {
			return false;
		}

		if ( 'image/jpeg' === $mime ) {
			return false;
		}

		if ( 'image/gif' === $mime ) {
			return true;
		}

		if ( 'image/png' === $mime ) {
			return $this->png_has_alpha( $path );
		}

		if ( 'image/webp' === $mime ) {
			return $this->webp_has_alpha( $path );
		}

		return false;
	}

	/**
	 * Read file bytes via WP_Filesystem (no fread/fopen).
	 *
	 * @param string   $path   Absolute path under uploads.
	 * @param int|null $max    Optional max bytes to keep (from start).
	 */
	private function fs_read_bytes( string $path, ?int $max = null ): string {
		if ( '' === $path || ! is_readable( $path ) ) {
			return '';
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem instanceof \WP_Filesystem_Base ) {
			WP_Filesystem();
		}

		$data = '';
		if ( $wp_filesystem instanceof \WP_Filesystem_Base ) {
			$raw = $wp_filesystem->get_contents( $path );
			if ( is_string( $raw ) ) {
				$data = $raw;
			}
		}

		// Local uploads only: keep alpha detection working if FS API is unavailable.
		if ( '' === $data ) {
			$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local path under uploads.
			$data = is_string( $raw ) ? $raw : '';
		}

		if ( '' === $data ) {
			return '';
		}

		if ( null !== $max && $max >= 0 && strlen( $data ) > $max ) {
			return substr( $data, 0, $max );
		}

		return $data;
	}

	/**
	 * PNG IHDR color type 4/6 or a tRNS chunk.
	 */
	private function png_has_alpha( string $path ): bool {
		$data = $this->fs_read_bytes( $path );
		if ( strlen( $data ) < 26 ) {
			return false;
		}

		$color = ord( $data[25] );
		if ( 4 === $color || 6 === $color ) {
			return true;
		}

		if ( 3 !== $color ) {
			return false;
		}

		$offset = 8;
		$length = strlen( $data );
		while ( $offset + 8 <= $length ) {
			$len_bytes = substr( $data, $offset, 4 );
			$type      = substr( $data, $offset + 4, 4 );
			$offset   += 8;
			$un        = unpack( 'Nlen', $len_bytes );
			$len       = is_array( $un ) ? (int) $un['len'] : 0;
			if ( $len < 0 || $len > 16 * 1024 * 1024 || $offset + $len + 4 > $length ) {
				break;
			}
			if ( 'tRNS' === $type ) {
				return true;
			}
			if ( 'IEND' === $type || 'IDAT' === $type ) {
				break;
			}
			$offset += $len + 4;
		}

		return false;
	}

	/**
	 * WebP VP8X alpha flag.
	 */
	private function webp_has_alpha( string $path ): bool {
		$header = $this->fs_read_bytes( $path, 21 );
		if ( strlen( $header ) < 21 ) {
			return false;
		}

		if ( 'RIFF' !== substr( $header, 0, 4 ) || 'WEBP' !== substr( $header, 8, 4 ) ) {
			return false;
		}

		if ( 'VP8X' === substr( $header, 12, 4 ) ) {
			return ( ord( $header[20] ) & 0x10 ) !== 0;
		}

		return false;
	}

	/**
	 * @param string $path File.
	 */
	private function is_svg( string $path ): bool {
		return str_ends_with( strtolower( $path ), '.svg' );
	}

	/**
	 * @param string $path File.
	 */
	private function is_animated_gif( string $path ): bool {
		if ( ! str_ends_with( strtolower( $path ), '.gif' ) || ! is_readable( $path ) ) {
			return false;
		}

		$blob = $this->fs_read_bytes( $path, 1024 * 1024 );

		return substr_count( $blob, "\x00\x21\xF9\x04" ) > 1;
	}

	/**
	 * @param string $path Path.
	 */
	private function unlink_if_exists( string $path ): void {
		if ( is_string( $path ) && '' !== $path && is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}

	/**
	 * Prefer the optimized sidecar when delivery rewrites a full-size upload.
	 *
	 * @param string $path Resolved local path.
	 * @param string $src  Requested src URL.
	 */
	private function prefer_optimized_source( string $path, string $src ): string {
		$id = $this->attachment_id_from_url( $src );
		if ( $id < 1 ) {
			return $path;
		}

		$relative = get_post_meta( $id, self::OPTIMIZED_META, true );
		if ( ! is_string( $relative ) || '' === $relative ) {
			return $path;
		}

		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return $path;
		}

		$candidate = wp_normalize_path( trailingslashit( (string) $uploads['basedir'] ) . ltrim( $relative, '/' ) );
		$basedir   = trailingslashit( wp_normalize_path( (string) $uploads['basedir'] ) );
		if ( ! str_starts_with( $candidate, $basedir ) || ! is_readable( $candidate ) ) {
			return $path;
		}

		$attached = get_attached_file( $id );
		if ( ! is_string( $attached ) || '' === $attached ) {
			return $path;
		}

		// Only swap the full attached file, not cropped intermediates.
		if ( wp_normalize_path( $path ) !== wp_normalize_path( $attached ) ) {
			return $path;
		}

		return $candidate;
	}

	/**
	 * GD or Imagick required before image editor use.
	 */
	private function image_editor_available(): bool {
		return (
			( extension_loaded( 'gd' ) && function_exists( 'imagecreatefromstring' ) )
			|| extension_loaded( 'imagick' )
		) && wp_image_editor_supports( array( 'mime_type' => 'image/jpeg' ) );
	}

	/**
	 * Master switch.
	 */
	private function is_enabled(): bool {
		$settings = BlockForge_Options::image_settings();
		$enabled  = ! empty( $settings['enabled'] );

		return (bool) apply_filters( 'blockforge_optimize_images', $enabled );
	}

	/**
	 * Upload processing.
	 */
	private function uploads_enabled(): bool {
		return $this->is_enabled();
	}

	/**
	 * Frontend URL rewriting.
	 */
	private function delivery_enabled(): bool {
		return $this->is_enabled() && ! is_admin();
	}

	/**
	 * Serve AVIF/WebP when the editor supports it.
	 */
	private function modern_formats(): bool {
		$settings = BlockForge_Options::image_settings();
		return ! empty( $settings['modern_formats'] );
	}

	/**
	 * 1–100, Next.js default is 75.
	 */
	private function quality(): int {
		return BlockForge_Options::image_settings()['quality'];
	}

	/**
	 * Max edge length on upload.
	 */
	private function max_dimension(): int {
		return BlockForge_Options::image_settings()['max_dimension'];
	}
}
