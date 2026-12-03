<?php
/**
 * Sitewide content quality: file links, external links, tables.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Content
 */
class BlockForge_Content {

	/**
	 * Attachment ID lookup for this request.
	 *
	 * @var array<string, int>
	 */
	private array $url_ids = array();

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
		add_filter( 'render_block_core/table', array( $this, 'wrap_table' ) );
		add_filter( 'the_content', array( $this, 'filter_html' ), 20 );
		add_filter( 'render_block', array( $this, 'filter_html' ), 20 );
		add_filter( 'widget_text_content', array( $this, 'filter_html' ), 20 );
		add_filter( 'widget_block_content', array( $this, 'filter_html' ), 20 );
	}

	/**
	 * Frontend CSS when a visible feature is on.
	 */
	public function enqueue_front(): void {
		if ( is_admin() ) {
			return;
		}

		if (
			! BlockForge_Options::content_enabled( 'file_links' )
			&& ! BlockForge_Options::content_enabled( 'external_links' )
			&& ! BlockForge_Options::content_enabled( 'tables' )
			&& ! BlockForge_Options::content_enabled( 'validity' )
		) {
			return;
		}

		$path = BLOCKFORGE_PLUGIN_DIR . 'assets/css/content.css';
		if ( ! is_readable( $path ) ) {
			return;
		}

		wp_enqueue_style(
			'wt-blockforge-content',
			BLOCKFORGE_PLUGIN_URL . 'assets/css/content.css',
			array(),
			(string) filemtime( $path )
		);
	}

	/**
	 * Gutenberg plugin: alt warnings and validity dates.
	 */
	public function enqueue_editor(): void {
		$alt      = BlockForge_Options::content_enabled( 'alt_warnings' );
		$validity = BlockForge_Options::content_enabled( 'validity' );
		if ( ! $alt && ! $validity ) {
			return;
		}

		$css = BLOCKFORGE_PLUGIN_DIR . 'assets/css/content-editor.css';
		if ( is_readable( $css ) ) {
			wp_enqueue_style(
				'wt-blockforge-content-editor',
				BLOCKFORGE_PLUGIN_URL . 'assets/css/content-editor.css',
				array(),
				(string) filemtime( $css )
			);
		}

		$js = BLOCKFORGE_PLUGIN_DIR . 'assets/js/content-editor.js';
		if ( ! is_readable( $js ) ) {
			return;
		}

		wp_enqueue_script(
			'wt-blockforge-content-editor',
			BLOCKFORGE_PLUGIN_URL . 'assets/js/content-editor.js',
			array(
				'wp-element',
				'wp-i18n',
				'wp-data',
				'wp-plugins',
				'wp-components',
				'wp-block-editor',
				'wp-hooks',
				'wp-editor',
				'wp-edit-post',
			),
			(string) filemtime( $js ),
			true
		);

		wp_localize_script(
			'wt-blockforge-content-editor',
			'wtbfContent',
			array(
				'altWarnings' => $alt,
				'validity'    => $validity,
			)
		);

		wp_set_script_translations( 'wt-blockforge-content-editor', 'wiedenroth-technologies-blockforge', BLOCKFORGE_PLUGIN_DIR . 'languages' );
	}

	/**
	 * Wrap core tables so they can scroll sideways.
	 *
	 * @param string $content Block HTML.
	 */
	public function wrap_table( string $content ): string {
		if ( ! BlockForge_Options::content_enabled( 'tables' ) || '' === $content || is_feed() ) {
			return $content;
		}

		if ( str_contains( $content, 'wtbf-table-scroll' ) ) {
			return $content;
		}

		$label = esc_attr__( 'Tabelle', 'wiedenroth-technologies-blockforge' );

		return '<div class="wtbf-table-scroll" role="region" aria-label="' . $label . '" tabindex="0">' . $content . '</div>';
	}

	/**
	 * Enhance anchors in HTML.
	 *
	 * @param string $html HTML.
	 */
	public function filter_html( string $html ): string {
		if ( is_admin() || is_feed() || '' === $html || ! str_contains( $html, '<a' ) ) {
			return $html;
		}

		if (
			! BlockForge_Options::content_enabled( 'file_links' )
			&& ! BlockForge_Options::content_enabled( 'external_links' )
		) {
			return $html;
		}

		return (string) preg_replace_callback(
			'/<a\b([^>]*)>(.*?)<\/a>/is',
			array( $this, 'replace_anchor' ),
			$html
		);
	}

	/**
	 * Preg callback for a single anchor.
	 *
	 * @param array<int, string> $match Full match.
	 */
	private function replace_anchor( array $match ): string {
		$attrs = $match[1];
		$inner = $match[2];

		if ( preg_match( '/\bdata-wtbf-enhanced=/i', $attrs ) ) {
			return $match[0];
		}

		if ( preg_match( '/\bclass=(["\'])([^"\']*)\1/i', $attrs, $class_match ) ) {
			$class = $class_match[2];
			if (
				str_contains( $class, 'wtbf-downloads__link' )
				|| str_contains( $class, 'wtbf-files__' )
			) {
				return $match[0];
			}
		}

		$href = $this->attr_value( $attrs, 'href' );
		if ( '' === $href || str_starts_with( $href, '#' ) || str_starts_with( strtolower( $href ), 'javascript:' ) ) {
			return $match[0];
		}

		$notes   = '';
		$classes = array();
		$rel_add = array();

		if ( BlockForge_Options::content_enabled( 'file_links' ) ) {
			$file = $this->file_note( $href, $inner );
			if ( '' !== $file ) {
				$notes    .= $file;
				$classes[] = 'wtbf-link--file';
			}
		}

		if ( BlockForge_Options::content_enabled( 'external_links' ) ) {
			$target = strtolower( $this->attr_value( $attrs, 'target' ) );
			if ( in_array( $target, array( '_blank', '_new' ), true ) ) {
				$notes    .= $this->sr_span( __( 'öffnet in neuem Tab', 'wiedenroth-technologies-blockforge' ) );
				$rel_add[] = 'noopener';
				$rel_add[] = 'noreferrer';
			}

			if ( $this->is_external( $href ) ) {
				$notes    .= $this->sr_span( __( 'externe Website', 'wiedenroth-technologies-blockforge' ) );
				$classes[] = 'wtbf-link--external';
			}
		}

		if ( '' === $notes && array() === $classes && array() === $rel_add ) {
			return $match[0];
		}

		$attrs = $this->set_attr( $attrs, 'data-wtbf-enhanced', '1' );

		if ( array() !== $classes ) {
			$existing = '';
			if ( preg_match( '/\bclass=(["\'])([^"\']*)\1/i', $attrs, $class_match ) ) {
				$existing = $class_match[2];
			}
			$attrs = $this->set_attr( $attrs, 'class', trim( $existing . ' ' . implode( ' ', $classes ) ) );
		}

		if ( array() !== $rel_add ) {
			$existing = preg_split( '/\s+/', $this->attr_value( $attrs, 'rel' ) ) ?: array();
			$merged   = array_unique( array_filter( array_merge( $existing, $rel_add ) ) );
			$attrs    = $this->set_attr( $attrs, 'rel', implode( ' ', $merged ) );
		}

		return '<a' . $attrs . '>' . $inner . $notes . '</a>';
	}

	/**
	 * Visible file type/size suffix if the URL is a document.
	 *
	 * @param string $href  URL.
	 * @param string $inner Inner HTML.
	 */
	private function file_note( string $href, string $inner ): string {
		$type = $this->file_type( $href );
		if ( '' === $type ) {
			return '';
		}

		$plain = wp_strip_all_tags( $inner );
		if ( '' !== $plain && str_contains( strtoupper( $plain ), $type ) ) {
			$size = $this->file_size_label( $href );
			if ( '' === $size || str_contains( strtolower( $plain ), strtolower( $size ) ) ) {
				return '';
			}

			return '<span class="wtbf-file-meta"> (' . esc_html( $size ) . ')</span>';
		}

		$parts = array( $type );
		$size  = $this->file_size_label( $href );
		if ( '' !== $size ) {
			$parts[] = $size;
		}

		return '<span class="wtbf-file-meta"> (' . esc_html( implode( ', ', $parts ) ) . ')</span>';
	}

	/**
	 * Type label from URL, or empty if not a document.
	 *
	 * @param string $href URL.
	 */
	private function file_type( string $href ): string {
		$path = (string) wp_parse_url( $href, PHP_URL_PATH );
		$ext  = strtolower( (string) pathinfo( rawurldecode( $path ), PATHINFO_EXTENSION ) );
		$map  = array(
			'pdf'  => 'PDF',
			'doc'  => 'DOC',
			'docx' => 'DOCX',
			'xls'  => 'XLS',
			'xlsx' => 'XLSX',
			'ppt'  => 'PPT',
			'pptx' => 'PPTX',
			'odt'  => 'ODT',
			'ods'  => 'ODS',
			'zip'  => 'ZIP',
			'rtf'  => 'RTF',
			'csv'  => 'CSV',
		);

		return $map[ $ext ] ?? '';
	}

	/**
	 * Human size for a local attachment URL.
	 *
	 * @param string $href URL.
	 */
	private function file_size_label( string $href ): string {
		$id = $this->url_to_id( $href );
		if ( $id < 1 ) {
			return '';
		}

		$path = get_attached_file( $id );
		if ( ! is_string( $path ) || ! is_readable( $path ) ) {
			return '';
		}

		$bytes = filesize( $path );
		if ( ! is_int( $bytes ) || $bytes < 0 ) {
			return '';
		}

		$units = array( 'B', 'KB', 'MB', 'GB' );
		$power = $bytes > 0 ? (int) floor( log( $bytes, 1024 ) ) : 0;
		$power = min( $power, count( $units ) - 1 );
		$value = $bytes / ( 1024 ** $power );

		return number_format_i18n( $value, $power > 0 ? 1 : 0 ) . ' ' . $units[ $power ];
	}

	/**
	 * Attachment ID for an upload URL.
	 *
	 * @param string $href URL.
	 */
	private function url_to_id( string $href ): int {
		$key = strtok( $href, '?' ) ?: $href;
		if ( isset( $this->url_ids[ $key ] ) ) {
			return $this->url_ids[ $key ];
		}

		$id = 0;
		if ( function_exists( 'attachment_url_to_postid' ) ) {
			$id = (int) attachment_url_to_postid( $key );
		}

		$this->url_ids[ $key ] = $id;
		return $id;
	}

	/**
	 * Off-site http(s) URL.
	 *
	 * @param string $href URL.
	 */
	private function is_external( string $href ): bool {
		$scheme = strtolower( (string) wp_parse_url( $href, PHP_URL_SCHEME ) );
		if ( in_array( $scheme, array( 'mailto', 'tel', 'sms' ), true ) ) {
			return false;
		}

		$host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return false;
		}

		$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		return $host !== $home;
	}

	/**
	 * Screen-reader-only note in parentheses.
	 *
	 * @param string $text Text.
	 */
	private function sr_span( string $text ): string {
		return '<span class="wtbf-sr-only"> (' . esc_html( $text ) . ')</span>';
	}

	/**
	 * Attribute value from a raw attribute string.
	 *
	 * @param string $attrs Raw attributes.
	 * @param string $name  Attribute name.
	 */
	private function attr_value( string $attrs, string $name ): string {
		if ( preg_match( '/\b' . preg_quote( $name, '/' ) . '\s*=\s*(["\'])(.*?)\1/i', $attrs, $match ) ) {
			return html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
		}

		return '';
	}

	/**
	 * Set or replace an HTML attribute in a raw attribute string.
	 *
	 * @param string $attrs Raw attributes.
	 * @param string $name  Name.
	 * @param string $value Value.
	 */
	private function set_attr( string $attrs, string $name, string $value ): string {
		$encoded = esc_attr( $value );
		$pattern = '/\b' . preg_quote( $name, '/' ) . '\s*=\s*(["\'])(.*?)\1/i';

		if ( preg_match( $pattern, $attrs ) ) {
			return (string) preg_replace( $pattern, $name . '="' . $encoded . '"', $attrs, 1 );
		}

		return rtrim( $attrs ) . ' ' . $name . '="' . $encoded . '"';
	}
}
