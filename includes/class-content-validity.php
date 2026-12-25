<?php
/**
 * Editorial review date and optional validity end on public content.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Content_Validity
 */
class BlockForge_Content_Validity {

	public const META_REVIEWED = 'wtbf_reviewed_at';
	public const META_UNTIL    = 'wtbf_valid_until';

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_filter( 'the_content', array( $this, 'append' ), 25 );
	}

	/**
	 * REST-visible dates for the editor sidebar.
	 */
	public function register_meta(): void {
		if ( ! BlockForge_Options::content_enabled( 'validity' ) ) {
			return;
		}

		$args = array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => array( $this, 'sanitize_date' ),
			'auth_callback'     => static function (): bool {
				return current_user_can( 'edit_posts' );
			},
		);

		foreach ( $this->post_types() as $type ) {
			register_post_meta( $type, self::META_REVIEWED, $args );
			register_post_meta( $type, self::META_UNTIL, $args );
		}
	}

	/**
	 * Y-m-d or empty.
	 *
	 * @param mixed $value Raw value.
	 */
	public function sanitize_date( mixed $value ): string {
		$raw = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $raw ) {
			return '';
		}

		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d', $raw );
		if ( ! $dt instanceof DateTimeImmutable ) {
			return '';
		}

		return $dt->format( 'Y-m-d' );
	}

	/**
	 * Append stand/validity after the main content.
	 *
	 * @param string $content Post HTML.
	 */
	public function append( string $content ): string {
		if ( ! BlockForge_Options::content_enabled( 'validity' ) ) {
			return $content;
		}

		if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		if ( str_contains( $content, 'wtbf-validity' ) ) {
			return $content;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return $content;
		}

		if ( post_password_required( $post ) ) {
			return $content;
		}

		$reviewed = $this->sanitize_date( get_post_meta( $post->ID, self::META_REVIEWED, true ) );
		$until    = $this->sanitize_date( get_post_meta( $post->ID, self::META_UNTIL, true ) );
		if ( '' === $reviewed && '' === $until ) {
			return $content;
		}

		$expired = false;
		if ( '' !== $until ) {
			$end = DateTimeImmutable::createFromFormat( 'Y-m-d', $until );
			$today = new DateTimeImmutable( 'today' );
			$expired = $end instanceof DateTimeImmutable && $end < $today;
		}

		$classes = 'wtbf-validity';
		if ( $expired ) {
			$classes .= ' wtbf-validity--expired';
		}

		$parts = array();
		if ( '' !== $reviewed ) {
			$parts[] = sprintf(
				/* translators: %s: formatted date */
				esc_html__( 'Last updated: %s', 'wiedenroth-technologies-blockforge' ),
				esc_html( $this->format_date( $reviewed ) )
			);
		}
		if ( '' !== $until ) {
			$parts[] = sprintf(
				/* translators: %s: formatted date */
				esc_html__( 'Valid until: %s', 'wiedenroth-technologies-blockforge' ),
				esc_html( $this->format_date( $until ) )
			);
		}

		$html  = '<aside class="' . esc_attr( $classes ) . '">';
		$html .= '<p class="wtbf-validity__meta">' . implode( ' · ', $parts ) . '</p>';
		if ( $expired ) {
			$html .= '<p class="wtbf-validity__note">' . esc_html__( 'This information may be out of date.', 'wiedenroth-technologies-blockforge' ) . '</p>';
		}
		$html .= '</aside>';

		return $content . $html;
	}

	/**
	 * Public post types with an editor.
	 *
	 * @return array<int, string>
	 */
	private function post_types(): array {
		$types = get_post_types(
			array(
				'public' => true,
			),
			'names'
		);

		unset( $types['attachment'] );

		$types = array_values(
			array_filter(
				$types,
				static function ( string $type ): bool {
					return post_type_supports( $type, 'editor' );
				}
			)
		);

		/**
		 * Post types that can carry review/validity dates.
		 *
		 * @param array<int, string> $types Post type slugs.
		 */
		return apply_filters( 'blockforge_validity_post_types', $types );
	}

	/**
	 * Localized date.
	 *
	 * @param string $ymd Y-m-d.
	 */
	private function format_date( string $ymd ): string {
		$ts = strtotime( $ymd . ' 00:00:00' );
		if ( ! is_int( $ts ) ) {
			return $ymd;
		}

		return date_i18n( (string) get_option( 'date_format' ), $ts );
	}
}
