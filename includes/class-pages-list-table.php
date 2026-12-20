<?php
/**
 * Pages list table that paginates the visible (expanded) tree.
 *
 * Core walks every page for paging. Folded children are skipped so
 * “20 per page” means 20 visible rows, not 20 rows with most hidden.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Pages_List_Table
 */
class BlockForge_Pages_List_Table extends WP_Posts_List_Table {

	/**
	 * Visible nodes in tree order: page ID => depth.
	 *
	 * @var array<int, int>
	 */
	private array $wtbf_visible = array();

	/**
	 * Direct child counts keyed by parent ID.
	 *
	 * @var array<int, int>
	 */
	private array $wtbf_child_counts = array();

	/**
	 * Whether the visible tree was built for this request.
	 */
	private bool $wtbf_built = false;

	/**
	 * Recount pagination after the core hierarchical query.
	 */
	public function prepare_items(): void {
		parent::prepare_items();

		if ( ! $this->wtbf_folding() ) {
			return;
		}

		$this->wtbf_build_tree();

		$post_type = $this->screen->post_type;
		// Prefer the per-page value already resolved by parent::prepare_items()
		// (user option + edit_{$post_type}_per_page + edit_posts_per_page via core).
		$per_page = 0;
		if ( isset( $this->_pagination_args['per_page'] ) ) {
			$per_page = (int) $this->_pagination_args['per_page'];
		}
		if ( $per_page < 1 ) {
			$per_page = $this->get_items_per_page( 'edit_' . $post_type . '_per_page' );
		}
		/**
		 * Filters the pages-fold list table rows per page after core resolution.
		 *
		 * @param int    $per_page  Items per page.
		 * @param string $post_type Post type.
		 */
		$per_page = (int) apply_filters( 'wtbf_edit_posts_per_page', $per_page, $post_type );
		if ( $per_page < 1 ) {
			$per_page = 20;
		}

		$this->set_pagination_args(
			array(
				'total_items' => count( $this->wtbf_visible ),
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Output only the visible slice, not the full hierarchical walk.
	 *
	 * @param array<int, mixed> $posts Pages from the query.
	 * @param int               $level Unused; depth comes from the tree walk.
	 */
	public function display_rows( $posts = array(), $level = 0 ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.levelFound
		global $wp_query, $per_page;

		if ( empty( $posts ) ) {
			$posts = $wp_query->posts;
		}

		add_filter( 'the_title', 'esc_html' );

		if ( ! $this->wtbf_folding() ) {
			parent::display_rows( $posts, $level );
			return;
		}

		$this->wtbf_build_tree( is_array( $posts ) ? $posts : array() );

		$pagenum = $this->get_pagenum();
		$limit   = (int) $per_page;
		if ( $limit < 1 ) {
			$limit = 20;
		}

		$start = ( $pagenum - 1 ) * $limit;
		$slice = array_slice( $this->wtbf_visible, $start, $limit, true );
		$to_display = array();

		if ( array() !== $slice ) {
			$first_id = (int) array_key_first( $slice );
			if ( isset( $this->wtbf_visible[ $first_id ] ) && $this->wtbf_visible[ $first_id ] > 0 ) {
				$ancestors = array_reverse( get_post_ancestors( $first_id ) );
				foreach ( $ancestors as $ancestor_id ) {
					$ancestor_id = (int) $ancestor_id;
					if ( isset( $this->wtbf_visible[ $ancestor_id ] ) ) {
						$to_display[ $ancestor_id ] = $this->wtbf_visible[ $ancestor_id ];
					}
				}
			}

			foreach ( $slice as $page_id => $depth ) {
				$to_display[ (int) $page_id ] = (int) $depth;
			}
		}

		$ids = array_keys( $to_display );
		if ( array() === $ids ) {
			return;
		}

		_prime_post_caches( $ids );
		$_posts = array_map( 'get_post', $ids );
		update_post_author_caches( $_posts );

		if ( ! isset( $GLOBALS['post'] ) ) {
			$GLOBALS['post'] = reset( $ids );
		}

		add_filter( 'post_class', array( $this, 'row_class' ), 10, 3 );

		foreach ( $to_display as $page_id => $depth ) {
			echo "\t";
			$this->single_row( $page_id, $depth );
		}

		remove_filter( 'post_class', array( $this, 'row_class' ), 10 );
	}

	/**
	 * Mark parents so the toggle works when children are on another page.
	 *
	 * @param array<int, string> $classes CSS classes.
	 * @param mixed              $class   Unused extra classes.
	 * @param mixed              $post_id Page ID.
	 * @return array<int, string>
	 */
	public function row_class( array $classes, mixed $class, mixed $post_id ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$post_id = (int) $post_id;
		if ( isset( $this->wtbf_child_counts[ $post_id ] ) ) {
			$classes[] = 'wtbf-has-children';
			if ( BlockForge_Pages_Fold::is_expanded( $post_id, $this->screen->post_type ) ) {
				$classes[] = 'wtbf-is-expanded';
			}
		}

		return $classes;
	}

	/**
	 * Hierarchical list in default order, folding enabled.
	 */
	private function wtbf_folding(): bool {
		return $this->hierarchical_display && BlockForge_Pages_Fold::should_fold();
	}

	/**
	 * Walk the queried pages and keep only the expanded branches.
	 *
	 * @param array<int, mixed>|null $pages Query posts (ID + parent).
	 */
	private function wtbf_build_tree( ?array $pages = null ): void {
		if ( $this->wtbf_built ) {
			return;
		}

		global $wp_query, $wpdb;

		$this->wtbf_built = true;

		if ( null === $pages ) {
			$pages = ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) ? $wp_query->posts : array();
		}

		$top      = array();
		$children = array();
		$by_id    = array();

		foreach ( $pages as $page ) {
			if ( ! is_object( $page ) || ! isset( $page->ID ) ) {
				continue;
			}

			$page_id = (int) $page->ID;
			$parent  = isset( $page->post_parent ) ? (int) $page->post_parent : 0;

			if ( $parent === $page_id ) {
				$parent            = 0;
				$page->post_parent = 0;
				// Self-parent cycles break hierarchical paging; wp_update_post would recurse heavily here.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cycle repair keyed by ID.
				$wpdb->update( $wpdb->posts, array( 'post_parent' => 0 ), array( 'ID' => $page_id ) );
				clean_post_cache( $page_id );
			}

			$by_id[ $page_id ] = $page;

			if ( $parent > 0 ) {
				$children[ $parent ][] = $page;
			} else {
				$top[] = $page;
			}
		}

		$folder = BlockForge_Pages_Fold::current_folder();
		if ( $folder > 0 && isset( $by_id[ $folder ] ) ) {
			// Focused folder: only this page and its contents.
			$this->wtbf_walk( array( $by_id[ $folder ] ), $children, 0 );
		} else {
			// Overview: top-level pages only (children open via folder view).
			$this->wtbf_walk( $top, $children, 0 );

			foreach ( $children as $orphans ) {
				foreach ( $orphans as $orphan ) {
					$id = (int) $orphan->ID;
					$this->wtbf_visible[ $id ] = 0;
				}
			}
		}

		BlockForge_Pages_Fold::set_child_counts( $this->wtbf_child_counts );
	}

	/**
	 * Depth-first visible nodes. Collapsed children are dropped, not paged.
	 *
	 * @param array<int, object>            $nodes    Pages at this depth.
	 * @param array<int, array<int, object>> $children Remaining children by parent.
	 * @param int                           $level    Depth.
	 */
	private function wtbf_walk( array $nodes, array &$children, int $level ): void {
		$post_type = $this->screen->post_type;

		foreach ( $nodes as $page ) {
			$id = (int) $page->ID;
			$this->wtbf_visible[ $id ] = $level;

			if ( empty( $children[ $id ] ) ) {
				continue;
			}

			$this->wtbf_child_counts[ $id ] = count( $children[ $id ] );
			$branch                         = $children[ $id ];
			unset( $children[ $id ] );

			if ( BlockForge_Pages_Fold::is_expanded( $id, $post_type ) ) {
				$this->wtbf_walk( $branch, $children, $level + 1 );
				continue;
			}

			foreach ( $branch as $child ) {
				$this->wtbf_drop_branch( (int) $child->ID, $children );
			}
		}
	}

	/**
	 * Remove a collapsed subtree so grandchildren are not treated as orphans.
	 *
	 * @param int                             $id       Parent ID.
	 * @param array<int, array<int, object>> $children Remaining children by parent.
	 */
	private function wtbf_drop_branch( int $id, array &$children ): void {
		if ( empty( $children[ $id ] ) ) {
			return;
		}

		$branch = $children[ $id ];
		unset( $children[ $id ] );

		foreach ( $branch as $page ) {
			$this->wtbf_drop_branch( (int) $page->ID, $children );
		}
	}
}
