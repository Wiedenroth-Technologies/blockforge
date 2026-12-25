<?php
/**
 * Server render for latest posts (cards / rows / compact / articles).
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Latest_Posts
 */
class BlockForge_Latest_Posts {

	private static bool $lead_heading_used = false;

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Saved content (unused).
	 * @param mixed                $block      Block instance.
	 */
	public static function render( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$design   = self::design( $attributes );
		$columns  = self::columns( $attributes );
		$show_all = ! empty( $attributes['showAll'] );
		$query    = self::query( $attributes, $block );
		$owned    = $query instanceof WP_Query && $query !== self::main_query();
		$posts    = $query instanceof WP_Query ? $query->posts : array();
		$posts    = is_array( $posts ) ? $posts : array();
		// Main-query / archive mode may still include password-protected posts.
		$posts    = array_values(
			array_filter(
				$posts,
				static function ( $post ): bool {
					return $post instanceof WP_Post && ! post_password_required( $post );
				}
			)
		);

		$show_excerpt = ! array_key_exists( 'showExcerpt', $attributes ) || (bool) $attributes['showExcerpt'];
		$show_header  = ! array_key_exists( 'showHeader', $attributes ) || (bool) $attributes['showHeader'];
		$heading      = isset( $attributes['heading'] ) ? trim( wp_strip_all_tags( (string) $attributes['heading'] ) ) : '';
		$more_label   = isset( $attributes['moreLabel'] ) ? trim( wp_strip_all_tags( (string) $attributes['moreLabel'] ) ) : '';
		$more_url     = ( $show_all || self::is_archive_mode( $attributes ) ) ? '' : self::more_url( $attributes, $block );
		$show_more    = ! $show_all && '' !== $more_url && ! self::is_current_url( $more_url );
		$page_title   = self::consume_lead_page_title( $block );
		$use_h1       = false;

		if ( '' === $more_label ) {
			$more_label = __( 'All', 'wiedenroth-technologies-blockforge' );
		}
		if ( '' !== $page_title ) {
			$show_header = true;
			if ( '' === $heading ) {
				$heading   = $page_title;
				$use_h1    = true;
				$show_more = false;
			}
		} elseif ( '' === $heading ) {
			$heading = self::default_heading( $attributes );
		}

		$show_bar = $show_header || $show_more;
		$classes  = 'wtbf-latest wtbf-latest--' . $design . ' wtbf-latest--cols-' . $columns;
		if ( in_array( $design, array( 'classic', 'light' ), true ) ) {
			$classes .= ' wtbf-latest--card';
		}
		if ( ! $show_bar ) {
			$classes .= ' wtbf-latest--flush';
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class' => $classes,
				'style' => '--wtbf-latest-cols:' . $columns,
			)
		);

		$empty = self::is_archive_mode( $attributes )
			? __( 'No posts in this category.', 'wiedenroth-technologies-blockforge' )
			: __( 'No posts.', 'wiedenroth-technologies-blockforge' );

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( $show_bar ) : ?>
				<div class="column-header">
					<?php if ( $show_header ) : ?>
						<?php if ( $use_h1 ) : ?>
							<h1 class="column-title page-title"><?php echo esc_html( $heading ); ?></h1>
						<?php else : ?>
							<h2 class="column-title"><?php echo esc_html( $heading ); ?></h2>
						<?php endif; ?>
					<?php else : ?>
						<span class="column-title"></span>
					<?php endif; ?>
					<?php if ( $show_more ) : ?>
						<a class="column-more" href="<?php echo esc_url( $more_url ); ?>"><?php echo esc_html( $more_label ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( array() === $posts ) : ?>
				<p class="wtbf-latest__empty"><?php echo esc_html( $empty ); ?></p>
			<?php elseif ( 'articles' === $design ) : ?>
				<ul class="wtbf-article-list">
					<?php foreach ( $posts as $index => $post ) : ?>
						<?php if ( $post instanceof WP_Post ) : ?>
							<?php echo self::item_articles( $post, (int) $index, $show_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( 'cards' === $design ) : ?>
				<div class="club-list">
					<?php foreach ( $posts as $index => $post ) : ?>
						<?php if ( $post instanceof WP_Post ) : ?>
							<?php echo self::item_cards( $post, (int) $index, $show_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php elseif ( 'classic' === $design ) : ?>
				<ul class="event-list">
					<?php foreach ( $posts as $index => $post ) : ?>
						<?php if ( $post instanceof WP_Post ) : ?>
							<?php echo self::item_rows( $post, (int) $index, $show_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<ul class="wtbf-latest__list">
					<?php foreach ( $posts as $index => $post ) : ?>
						<?php if ( $post instanceof WP_Post ) : ?>
							<li><?php echo self::item_compact( $post, (int) $index, $show_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php echo self::pagination( $attributes, $query, $block ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php

		if ( $owned ) {
			wp_reset_postdata();
		}

		return (string) ob_get_clean();
	}

	/**
	 * Sync posts_per_page with archive-mode blocks in the matching template.
	 */
	public static function apply_archive_query( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || $query->is_singular() ) {
			return;
		}

		$attrs = self::archive_attrs_for_query( $query );
		if ( null === $attrs ) {
			return;
		}

		if ( ! empty( $attrs['showAll'] ) ) {
			$query->set( 'posts_per_page', -1 );
			return;
		}

		$per_page = isset( $attrs['perPage'] ) ? (int) $attrs['perPage'] : 12;
		$query->set( 'posts_per_page', min( 100, max( 1, $per_page ) ) );
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function design( array $attributes ): string {
		$design = isset( $attributes['design'] ) ? sanitize_key( (string) $attributes['design'] ) : 'classic';
		$map    = array(
			'classic'    => 'classic',
			'events'     => 'classic',
			'rows'       => 'classic',
			'light'      => 'light',
			'escnews'    => 'light',
			'compact'    => 'light',
			'cards'      => 'cards',
			'clubnews'   => 'cards',
			'articles'   => 'articles',
			'archive'    => 'articles',
			'escarticle' => 'articles',
		);

		return $map[ $design ] ?? 'classic';
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function columns( array $attributes ): int {
		$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 1;

		return min( 3, max( 1, $columns ) );
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function is_archive_mode( array $attributes ): bool {
		$mode = isset( $attributes['queryMode'] ) ? sanitize_key( (string) $attributes['queryMode'] ) : 'custom';

		return in_array( $mode, array( 'archive', 'inherit', 'current' ), true );
	}

	private static function main_query(): ?WP_Query {
		return isset( $GLOBALS['wp_query'] ) && $GLOBALS['wp_query'] instanceof WP_Query ? $GLOBALS['wp_query'] : null;
	}

	private static function can_use_main_query(): bool {
		if ( is_admin() || wp_doing_ajax() ) {
			return false;
		}
		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return false;
		}

		$query = self::main_query();
		if ( ! $query instanceof WP_Query || $query->is_singular() ) {
			return false;
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function query( array $attributes, mixed $block ): ?WP_Query {
		if ( self::is_archive_mode( $attributes ) && self::can_use_main_query() ) {
			return self::main_query();
		}

		$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
		// Only publicly viewable types (rejects private CPTs such as form submissions).
		if ( '' === $post_type || ! post_type_exists( $post_type ) || ! is_post_type_viewable( $post_type ) ) {
			return null;
		}

		$show_all = ! empty( $attributes['showAll'] );
		$per_page = isset( $attributes['perPage'] ) ? (int) $attributes['perPage'] : 4;
		$per_page = $show_all ? -1 : min( 100, max( 1, $per_page ) );
		$paginate = ! $show_all && ! empty( $attributes['paginate'] );
		$page_key = self::page_key( $attributes );
		$paged    = 1;
		// Public pagination query arg: sanitized with absint; read-only (no state change).
		if ( $paginate && isset( $_GET[ $page_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$paged = max( 1, absint( wp_unslash( $_GET[ $page_key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => ! $paginate,
			'orderby'             => 'date',
			'order'               => 'DESC',
		);

		$category = isset( $attributes['categorySlug'] ) ? sanitize_title( (string) $attributes['categorySlug'] ) : '';
		if ( 'post' === $post_type && '' !== $category ) {
			$args['category_name'] = $category;
		}

		$tax_query = array();
		$year      = isset( $attributes['yearSlug'] ) ? sanitize_title( (string) $attributes['yearSlug'] ) : '';
		$rubric    = isset( $attributes['rubricSlug'] ) ? sanitize_title( (string) $attributes['rubricSlug'] ) : '';
		if ( '' !== $year && taxonomy_exists( 'esc_year' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'esc_year',
				'field'    => 'slug',
				'terms'    => $year,
			);
		}
		if ( '' !== $rubric && taxonomy_exists( 'esc_rubric' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'esc_rubric',
				'field'    => 'slug',
				'terms'    => $rubric,
			);
		}
		if ( array() !== $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$exclude_ids = array();
		if ( ! self::is_archive_mode( $attributes ) ) {
			$parent = self::parent_id( $attributes, $block );
			if ( $parent > 0 ) {
				$args['post_parent'] = $parent;
			} else {
				$current = self::context_post_id( $block );
				if ( $current > 0 && $post_type === get_post_type( $current ) ) {
					$exclude_ids[] = $current;
				}
			}
		}

		if ( array() === $exclude_ids ) {
			return new WP_Query( $args );
		}

		// Avoid post__not_in (VIP / Plugin Check): fetch IDs, filter in PHP, then load the page slice.
		return self::query_excluding( $args, $exclude_ids );
	}

	/**
	 * Run a listing query while excluding post IDs without using post__not_in.
	 *
	 * @param array<string, mixed> $args        WP_Query args (without post__not_in).
	 * @param list<int>            $exclude_ids Post IDs to drop while preserving order and pagination.
	 */
	private static function query_excluding( array $args, array $exclude_ids ): WP_Query {
		$wanted = (int) ( $args['posts_per_page'] ?? 4 );
		$paged  = max( 1, (int) ( $args['paged'] ?? 1 ) );
		$lookup = array_fill_keys( array_map( 'intval', $exclude_ids ), true );

		$id_args                     = $args;
		$id_args['fields']           = 'ids';
		$id_args['posts_per_page']   = -1;
		$id_args['nopaging']         = true;
		$id_args['no_found_rows']    = true;
		unset( $id_args['paged'], $id_args['offset'] );

		$id_query = new WP_Query( $id_args );
		$ids      = array();
		foreach ( $id_query->posts as $post_id ) {
			$post_id = (int) $post_id;
			if ( $post_id > 0 && ! isset( $lookup[ $post_id ] ) ) {
				$ids[] = $post_id;
			}
		}

		$total = count( $ids );
		if ( $wanted < 1 ) {
			$page_ids  = $ids;
			$max_pages = $total > 0 ? 1 : 0;
		} else {
			$offset    = ( $paged - 1 ) * $wanted;
			$page_ids  = array_slice( $ids, $offset, $wanted );
			$max_pages = (int) ceil( $total / $wanted );
		}

		if ( array() === $page_ids ) {
			$empty               = new WP_Query();
			$empty->posts        = array();
			$empty->post_count   = 0;
			$empty->found_posts  = $total;
			$empty->max_num_pages = $max_pages;
			$empty->set( 'paged', $paged );
			$empty->set( 'posts_per_page', $wanted < 1 ? -1 : $wanted );
			return $empty;
		}

		$query = new WP_Query(
			array(
				'post_type'           => $args['post_type'] ?? 'post',
				'post_status'         => $args['post_status'] ?? 'publish',
				'has_password'        => false,
				'post__in'            => $page_ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => count( $page_ids ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		$query->found_posts   = $total;
		$query->max_num_pages = max( 0, $max_pages );
		$query->set( 'paged', $paged );
		$query->set( 'posts_per_page', $wanted < 1 ? -1 : $wanted );

		return $query;
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function parent_id( array $attributes, mixed $block ): int {
		$mode = isset( $attributes['parentMode'] ) ? sanitize_key( (string) $attributes['parentMode'] ) : 'none';
		if ( 'current' === $mode ) {
			return self::context_post_id( $block );
		}
		if ( 'page' === $mode ) {
			return isset( $attributes['parentId'] ) ? max( 0, (int) $attributes['parentId'] ) : 0;
		}

		return 0;
	}

	private static function context_post_id( mixed $block ): int {
		$id = 0;
		if ( $block instanceof WP_Block ) {
			$id = (int) ( $block->context['postId'] ?? 0 );
		}
		if ( $id < 1 ) {
			$id = (int) get_the_ID();
		}
		if ( $id < 1 && isset( $_REQUEST['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$id = absint( wp_unslash( $_REQUEST['post_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		return $id;
	}

	/**
	 * True when Letzte Beiträge is the first content block of a singular page or post.
	 */
	public static function leads_singular_content( mixed $block = null ): bool {
		unset( $block );
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		return 'wt/latest-posts' === self::first_named_block( parse_blocks( (string) $post->post_content ) );
	}

	/**
	 * Page title for the leading Letzte-Beiträge-Block, consumed once per request.
	 */
	private static function consume_lead_page_title( mixed $block ): string {
		if ( self::$lead_heading_used ) {
			return '';
		}
		if ( ! self::leads_singular_content( $block ) ) {
			return '';
		}

		$title = self::singular_title( $block );
		if ( '' === $title ) {
			return '';
		}

		self::$lead_heading_used = true;

		return $title;
	}

	/**
	 * @param array<int, mixed> $blocks Parsed blocks.
	 */
	private static function first_named_block( array $blocks ): string {
		foreach ( $blocks as $parsed ) {
			if ( ! is_array( $parsed ) ) {
				continue;
			}

			$name = isset( $parsed['blockName'] ) ? (string) $parsed['blockName'] : '';
			if ( '' === $name ) {
				continue;
			}

			if ( self::is_layout_block( $name ) ) {
				$inner = isset( $parsed['innerBlocks'] ) && is_array( $parsed['innerBlocks'] )
					? $parsed['innerBlocks']
					: array();
				$found = self::first_named_block( $inner );
				if ( '' !== $found ) {
					return $found;
				}
				continue;
			}

			return $name;
		}

		return '';
	}

	private static function is_layout_block( string $name ): bool {
		return in_array(
			$name,
			array( 'core/group', 'core/columns', 'core/column', 'core/row', 'core/stack', 'core/grid' ),
			true
		);
	}

	private static function singular_title( mixed $block ): string {
		unset( $block );
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$title = get_the_title( $post );

		return is_string( $title ) ? trim( wp_strip_all_tags( $title ) ) : '';
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function page_key( array $attributes ): string {
		$query_id = isset( $attributes['queryId'] ) ? (int) $attributes['queryId'] : 1;
		$query_id = max( 1, $query_id );

		return 'wtbf-lp-' . $query_id . '-page';
	}

	private static function item_articles( WP_Post $post, int $index, bool $show_excerpt ): string {
		$excerpt = $show_excerpt ? self::excerpt( $post, 28 ) : '';
		$author  = trim( (string) get_the_author_meta( 'display_name', (int) $post->post_author ) );
		$thumb   = get_the_post_thumbnail(
			$post,
			'medium',
			array(
				'class'    => 'wtbf-article__thumb',
				'alt'      => '',
				'loading'  => $index > 0 ? 'lazy' : 'eager',
				'decoding' => 'async',
			)
		);
		$thumb = is_string( $thumb ) ? $thumb : '';
		ob_start();
		?>
		<li>
			<a class="wtbf-article" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
				<?php if ( '' !== $thumb ) : ?>
					<span class="wtbf-article__media"><?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php endif; ?>
				<span class="wtbf-article__body">
					<h2 class="wtbf-article__title"><?php echo esc_html( get_the_title( $post ) ); ?></h2>
					<span class="wtbf-article__meta">
						<time class="wtbf-article__date" datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( '', $post ) ); ?></time>
						<?php if ( '' !== $author ) : ?>
							<span class="wtbf-article__author"><?php echo esc_html( $author ); ?></span>
						<?php endif; ?>
					</span>
					<?php if ( '' !== $excerpt ) : ?>
						<span class="wtbf-article__excerpt"><?php echo esc_html( $excerpt ); ?></span>
					<?php endif; ?>
				</span>
			</a>
		</li>
		<?php
		return (string) ob_get_clean();
	}

	private static function item_cards( WP_Post $post, int $index, bool $show_excerpt ): string {
		$tag     = self::first_term( (int) $post->ID, 'category' );
		$excerpt = $show_excerpt ? self::excerpt( $post ) : '';
		ob_start();
		?>
		<a class="news-card" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
			<?php echo self::thumb( $post, $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="media-body">
				<?php if ( '' !== $tag ) : ?>
					<p class="news-card-tag"><?php echo esc_html( $tag ); ?></p>
				<?php endif; ?>
				<h3 class="news-card-title"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
				<?php if ( '' !== $excerpt ) : ?>
					<p class="news-card-text"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>
				<p class="news-card-date"><?php echo esc_html( self::card_date( $post ) ); ?></p>
			</div>
		</a>
		<?php
		return (string) ob_get_clean();
	}

	private static function item_rows( WP_Post $post, int $index, bool $show_excerpt ): string {
		$city    = self::city( $post );
		$excerpt = $show_excerpt ? self::excerpt( $post ) : '';
		ob_start();
		?>
		<li class="event-item">
			<a class="event-item-link" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
				<?php echo self::thumb( $post, $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="media-body">
					<span class="event-date"><?php echo esc_html( self::row_date( $post ) ); ?></span>
					<span class="event-title"><?php echo esc_html( get_the_title( $post ) ); ?></span>
					<?php if ( '' !== $excerpt ) : ?>
						<span class="news-card-text"><?php echo esc_html( $excerpt ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $city ) : ?>
						<span class="event-city"><?php echo esc_html( $city ); ?></span>
					<?php endif; ?>
				</span>
			</a>
		</li>
		<?php
		return (string) ob_get_clean();
	}

	private static function item_compact( WP_Post $post, int $index, bool $show_excerpt ): string {
		$source = self::first_term( (int) $post->ID, 'esc_rubric' );
		if ( '' === $source ) {
			$source = self::first_term( (int) $post->ID, 'category' );
		}
		$excerpt = $show_excerpt ? self::excerpt( $post ) : '';
		ob_start();
		?>
		<a class="wtbf-latest__item" href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>">
			<?php echo self::thumb( $post, $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="media-body">
				<?php if ( '' !== $source ) : ?>
					<p class="wtbf-latest__source"><?php echo esc_html( $source ); ?></p>
				<?php endif; ?>
				<p class="wtbf-latest__title"><?php echo esc_html( get_the_title( $post ) ); ?></p>
				<?php if ( '' !== $excerpt ) : ?>
					<p class="news-card-text"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>
				<p class="wtbf-latest__date"><?php echo esc_html( self::card_date( $post ) ); ?></p>
			</span>
		</a>
		<?php
		return (string) ob_get_clean();
	}

	private static function card_date( WP_Post $post ): string {
		return (string) get_the_date( 'j. F Y', $post );
	}

	private static function row_date( WP_Post $post ): string {
		$date = (string) get_the_date( 'j. M Y', $post );

		return (string) preg_replace( '/(\p{L}+)\./u', '$1', $date );
	}

	private static function thumb( WP_Post $post, int $index ): string {
		$html = get_the_post_thumbnail(
			$post,
			'thumbnail',
			array(
				'class'    => 'media-thumb',
				'alt'      => '',
				'loading'  => $index > 0 ? 'lazy' : 'eager',
				'decoding' => 'async',
			)
		);
		return is_string( $html ) ? $html : '';
	}

	private static function excerpt( WP_Post $post, int $words = 18 ): string {
		if ( post_password_required( $post ) ) {
			return '';
		}

		$raw = trim( wp_strip_all_tags( (string) $post->post_excerpt ) );
		if ( '' === $raw ) {
			$raw = trim( wp_strip_all_tags( (string) $post->post_content ) );
		}
		if ( '' === $raw ) {
			return '';
		}

		$raw        = html_entity_decode( $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$normalized = preg_replace( '/\s+/', ' ', $raw );

		return wp_trim_words( is_string( $normalized ) ? $normalized : $raw, $words, '…' );
	}

	private static function first_term( int $post_id, string $taxonomy ): string {
		if ( $post_id < 1 || ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}

		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) || array() === $terms || ! $terms[0] instanceof WP_Term ) {
			return '';
		}

		return $terms[0]->name;
	}

	private static function city( WP_Post $post ): string {
		foreach ( array( '_wtbf_city', '_ecg_city', 'city' ) as $key ) {
			$value = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, $key, true ) ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function default_heading( array $attributes ): string {
		$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
		$object    = '' !== $post_type ? get_post_type_object( $post_type ) : null;
		if ( $object instanceof WP_Post_Type && isset( $object->labels->name ) && '' !== (string) $object->labels->name ) {
			return (string) $object->labels->name;
		}

		return __( 'Latest posts', 'wiedenroth-technologies-blockforge' );
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function more_url( array $attributes, mixed $block ): string {
		$custom = isset( $attributes['moreUrl'] ) ? trim( (string) $attributes['moreUrl'] ) : '';
		if ( '' !== $custom ) {
			$safe = esc_url_raw( $custom );

			return is_string( $safe ) ? $safe : '';
		}

		$parent = self::parent_id( $attributes, $block );
		if ( $parent > 0 ) {
			$link = get_permalink( $parent );

			return is_string( $link ) ? $link : '';
		}

		$post_type = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'post';
		if ( 'post' === $post_type ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );
			if ( $page_for_posts > 0 ) {
				$link = get_permalink( $page_for_posts );
				if ( is_string( $link ) && '' !== $link ) {
					return $link;
				}
			}
		}

		if ( '' === $post_type || ! post_type_exists( $post_type ) ) {
			return '';
		}

		$link = get_post_type_archive_link( $post_type );

		return is_string( $link ) ? $link : '';
	}

	private static function is_current_url( string $url ): bool {
		if ( '' === $url ) {
			return true;
		}

		$current = '';
		$id      = get_queried_object_id();
		if ( $id > 0 ) {
			$permalink = get_permalink( $id );
			$current   = is_string( $permalink ) ? $permalink : '';
		}
		if ( '' === $current ) {
			$current = home_url( '/' );
		}

		$normalize = static function ( string $value ): string {
			$path = (string) wp_parse_url( $value, PHP_URL_PATH );

			return untrailingslashit( is_string( $path ) && '' !== $path ? $path : '/' );
		};

		return $normalize( $url ) === $normalize( $current );
	}

	/**
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private static function pagination( array $attributes, ?WP_Query $query, mixed $block ): string {
		if ( ! empty( $attributes['showAll'] ) || empty( $attributes['paginate'] ) || ! $query instanceof WP_Query || $query->max_num_pages < 2 ) {
			return '';
		}

		$current = max( 1, (int) $query->get( 'paged' ) );
		if ( $current < 2 ) {
			$current = max( 1, (int) get_query_var( 'paged' ) );
		}

		$main = self::main_query();
		if ( self::is_archive_mode( $attributes ) && $query === $main ) {
			$big     = 999999999;
			$pattern = str_replace( (string) $big, '%#%', esc_url( get_pagenum_link( $big ) ) );
		} else {
			$page_key = self::page_key( $attributes );
			$current  = max( 1, (int) $query->get( 'paged' ) );
			$base_id  = self::context_post_id( $block );
			$base     = $base_id > 0 ? get_permalink( $base_id ) : '';
			$base     = is_string( $base ) && '' !== $base ? $base : home_url( '/' );
			$pattern  = add_query_arg( $page_key, 'WTBF_PAGE', $base );
			$pattern  = is_string( $pattern ) ? str_replace( 'WTBF_PAGE', '%#%', $pattern ) : $base;
		}

		$links = paginate_links(
			array(
				'base'      => $pattern,
				'format'    => '',
				'current'   => $current,
				'total'     => (int) $query->max_num_pages,
				'type'      => 'array',
				'mid_size'  => 1,
				'prev_text' => __( 'Back', 'wiedenroth-technologies-blockforge' ),
				'next_text' => __( 'Next', 'wiedenroth-technologies-blockforge' ),
			)
		);
		if ( ! is_array( $links ) || array() === $links ) {
			return '';
		}

		$prev = '';
		$next = '';
		$nums = array();
		foreach ( $links as $link ) {
			if ( ! is_string( $link ) ) {
				continue;
			}
			if ( str_contains( $link, 'prev page-numbers' ) ) {
				$prev = str_replace( 'prev page-numbers', 'wp-block-query-pagination-previous', $link );
				continue;
			}
			if ( str_contains( $link, 'next page-numbers' ) ) {
				$next = str_replace( 'next page-numbers', 'wp-block-query-pagination-next', $link );
				continue;
			}
			$nums[] = $link;
		}

		$html  = '<nav class="wp-block-query-pagination wtbf-latest__pagination" aria-label="' . esc_attr__( 'Pages', 'wiedenroth-technologies-blockforge' ) . '">';
		$html .= $prev;
		if ( array() !== $nums ) {
			$html .= '<div class="wp-block-query-pagination-numbers">' . implode( '', $nums ) . '</div>';
		}
		$html .= $next;
		$html .= '</nav>';

		return $html;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function archive_attrs_for_query( WP_Query $query ): ?array {
		foreach ( self::template_slugs_for_query( $query ) as $slug ) {
			$attrs = self::archive_block_attrs( self::template_content( $slug ) );
			if ( null !== $attrs ) {
				return $attrs;
			}
		}

		return null;
	}

	/**
	 * @return array<int, string>
	 */
	private static function template_slugs_for_query( WP_Query $query ): array {
		$slugs     = array();
		$post_type = $query->get( 'post_type' );
		$post_type = is_array( $post_type ) ? (string) ( $post_type[0] ?? '' ) : (string) $post_type;
		$year      = (string) $query->get( 'esc_year' );
		$rubric    = (string) $query->get( 'esc_rubric' );

		if ( '' !== $year && '' !== $rubric ) {
			$slugs[] = 'taxonomy-esc_rubric-' . $rubric;
			$slugs[] = 'taxonomy-esc_rubric';
			if ( '' !== $post_type ) {
				$slugs[] = 'archive-' . $post_type;
			}
		}

		foreach ( array( 'esc_rubric', 'esc_year', 'category', 'post_tag' ) as $taxonomy ) {
			$value = $query->get( $taxonomy );
			if ( is_string( $value ) && '' !== $value ) {
				$slugs[] = 'taxonomy-' . $taxonomy . '-' . $value;
				$slugs[] = 'taxonomy-' . $taxonomy;
			}
		}

		if ( $query->is_post_type_archive() && '' !== $post_type ) {
			$slugs[] = 'archive-' . $post_type;
			$slugs[] = 'archive';
		}

		if ( $query->is_home() ) {
			$slugs[] = 'home';
			$slugs[] = 'index';
		}

		return array_values( array_unique( $slugs ) );
	}

	private static function template_content( string $slug ): string {
		static $cache = array();
		if ( array_key_exists( $slug, $cache ) ) {
			return $cache[ $slug ];
		}

		$content = '';
		if ( function_exists( 'get_block_template' ) ) {
			$template = get_block_template( get_stylesheet() . '//' . $slug );
			if ( $template && isset( $template->content ) && is_string( $template->content ) ) {
				$content = $template->content;
			}
		}
		if ( '' === $content ) {
			$path = get_theme_file_path( 'templates/' . $slug . '.html' );
			if ( is_readable( $path ) ) {
				$raw = file_get_contents( $path );
				$content = is_string( $raw ) ? $raw : '';
			}
		}

		$cache[ $slug ] = $content;

		return $content;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function archive_block_attrs( string $content ): ?array {
		if ( '' === $content ) {
			return null;
		}

		return self::find_archive_block( parse_blocks( $content ) );
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @return array<string, mixed>|null
	 */
	private static function find_archive_block( array $blocks ): ?array {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( isset( $block['blockName'] ) && 'wt/latest-posts' === $block['blockName'] ) {
				$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
				if ( self::is_archive_mode( $attrs ) ) {
					return $attrs;
				}
			}
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) && array() !== $block['innerBlocks'] ) {
				$found = self::find_archive_block( $block['innerBlocks'] );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}
}
