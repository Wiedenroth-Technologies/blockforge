<?php
/**
 * Hierarchical pages list: folder drill-down + folding.
 *
 * Overview shows only top-level pages. Opening a page focuses the list on
 * that page and its contents. Nested pages open the same way.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Pages_Fold
 */
class BlockForge_Pages_Fold {

	public const USER_OPTION_PREFIX = 'wtbf_expanded_';

	public const LAST_FOLDER_OPTION = 'wtbf_last_folder_page';

	public const FOLDER_PARAM = 'wtbf_folder';

	public const FOLDER_NONCE_ACTION = 'wtbf_pages_folder';

	/**
	 * Direct child counts for the current list request.
	 *
	 * @var array<int, int>
	 */
	private static array $child_counts = array();

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_filter( 'wp_list_table_class_name', array( $this, 'list_table_class' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'manage_posts_extra_tablenav', array( $this, 'tablenav' ) );
		add_action( 'admin_notices', array( $this, 'folder_notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_set_per_page' ) );
		add_action( 'load-edit.php', array( $this, 'maybe_restore_folder' ) );
		add_filter( 'edit_page_per_page', array( $this, 'default_per_page' ) );
		add_action( 'wp_ajax_wtbf_pages_fold', array( $this, 'ajax_save' ) );
	}

	/**
	 * Default to 100 rows when the user has no screen option yet.
	 *
	 * @param int $per_page Current value.
	 */
	public function default_per_page( int $per_page ): int {
		return $per_page > 0 ? $per_page : 100;
	}

	/**
	 * One-time bump of the pages screen option to 100.
	 */
	public function maybe_set_per_page(): void {
		if ( ! self::should_fold() ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id < 1 ) {
			return;
		}

		if ( '1' === (string) get_user_meta( $user_id, 'wtbf_page_per_page_100', true ) ) {
			return;
		}

		$current = get_user_option( 'edit_page_per_page', $user_id );
		if ( false === $current || null === $current || '' === $current || 20 === (int) $current ) {
			update_user_option( $user_id, 'edit_page_per_page', 100 );
		}

		update_user_meta( $user_id, 'wtbf_page_per_page_100', '1' );
	}

	/**
	 * After editing a page, return to the same folder instead of the overview.
	 *
	 * Remembers the current folder only when the folder-switch request carries
	 * a valid nonce (links and JS include it via list_url() / folderNonce).
	 */
	public function maybe_restore_folder(): void {
		if ( ! self::should_fold() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only; preference save is nonce-gated below.
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( (string) wp_unslash( $_GET['post_type'] ) ) : '';
		if ( 'page' !== $post_type ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
		if ( ! empty( $_REQUEST['s'] ) || ! empty( $_GET['orderby'] ) ) {
			return;
		}

		$user_id = get_current_user_id();
		if ( $user_id < 1 || ! current_user_can( 'edit_pages' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- presence check; save requires nonce.
		$has_folder_param = isset( $_GET[ self::FOLDER_PARAM ] );
		$folder           = self::current_folder();

		if ( ! $has_folder_param ) {
			$last = (int) get_user_option( self::LAST_FOLDER_OPTION, $user_id );
			if ( $last > 0 && self::referer_is_editor() && self::is_valid_folder( $last ) ) {
				wp_safe_redirect( self::list_url( $last ) );
				exit;
			}
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified immediately below.
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::FOLDER_NONCE_ACTION ) ) {
			return;
		}

		update_user_option( $user_id, self::LAST_FOLDER_OPTION, $folder );
	}

	/**
	 * Whether the request came from the block/classic editor.
	 */
	private static function referer_is_editor(): bool {
		$referer = wp_get_referer();
		if ( ! is_string( $referer ) || '' === $referer ) {
			return false;
		}

		$path = (string) wp_parse_url( $referer, PHP_URL_PATH );
		if ( '' === $path ) {
			return false;
		}

		return (bool) preg_match( '#/(?:wp-admin/)?(?:post\.php|post-new\.php)$#', $path );
	}

	/**
	 * @param int $folder Page ID.
	 */
	private static function is_valid_folder( int $folder ): bool {
		$post = get_post( $folder );
		return $post instanceof WP_Post && 'page' === $post->post_type;
	}

	/**
	 * Focused folder from the request, or 0 for the overview.
	 */
	public static function current_folder(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$folder = isset( $_GET[ self::FOLDER_PARAM ] ) ? absint( $_GET[ self::FOLDER_PARAM ] ) : 0;
		if ( $folder < 1 ) {
			return 0;
		}

		$post = get_post( $folder );
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
			return 0;
		}

		return $folder;
	}

	/**
	 * Admin URL for the pages list, optionally focused on a folder.
	 *
	 * Includes a nonce so maybe_restore_folder() can safely persist the choice.
	 *
	 * @param int                   $folder Folder page ID, or 0 for overview.
	 * @param array<string, scalar> $extra  Extra query args to keep.
	 */
	public static function list_url( int $folder = 0, array $extra = array() ): string {
		$args = array_merge(
			array(
				'post_type' => 'page',
			),
			$extra
		);

		if ( $folder > 0 ) {
			$args[ self::FOLDER_PARAM ] = $folder;
		} else {
			$args[ self::FOLDER_PARAM ] = 0;
		}

		$url = add_query_arg( $args, admin_url( 'edit.php' ) );

		return wp_nonce_url( $url, self::FOLDER_NONCE_ACTION );
	}

	/**
	 * Swap in the folding list table while the core class is already loaded.
	 *
	 * @param string               $class_name Core list table class.
	 * @param array<string, mixed> $args       _get_list_table args.
	 */
	public function list_table_class( string $class_name, array $args ): string {
		if ( 'WP_Posts_List_Table' !== $class_name || ! self::should_fold() ) {
			return $class_name;
		}

		$screen = isset( $args['screen'] ) ? $args['screen'] : get_current_screen();
		if ( ! $screen instanceof WP_Screen || 'edit' !== $screen->base ) {
			return $class_name;
		}

		if ( ! is_post_type_hierarchical( $screen->post_type ) ) {
			return $class_name;
		}

		if ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $class_name;
		}

		if ( ! empty( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $class_name;
		}

		require_once BLOCKFORGE_PLUGIN_DIR . 'includes/class-pages-list-table.php';

		return 'BlockForge_Pages_List_Table';
	}

	/**
	 * Whether folding is enabled (feature flag only).
	 */
	public static function should_fold(): bool {
		return is_admin() && BlockForge_Options::content_enabled( 'pages_fold' );
	}

	/**
	 * Child counts from the current table build.
	 *
	 * @param array<int, int> $counts Parent ID => number of children.
	 */
	public static function set_child_counts( array $counts ): void {
		self::$child_counts = $counts;
	}

	/**
	 * Overview: nothing expanded (open via folder view).
	 * Folder view: only the focused page is expanded → one level of contents.
	 */
	public static function is_expanded( int $post_id, string $post_type ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$folder = self::current_folder();
		if ( $folder < 1 ) {
			return false;
		}

		return $post_id === $folder;
	}

	/**
	 * Context notice above the list.
	 */
	public function folder_notice(): void {
		if ( ! $this->is_active_screen() ) {
			return;
		}

		$folder = self::current_folder();
		echo '<div class="notice notice-info wtbf-page-folder-notice"><p>';

		if ( $folder < 1 ) {
			esc_html_e( 'Overview: Only top-level pages are shown. Use the arrow to open a page and view only that page and its content.', 'wiedenroth-technologies-blockforge' );
			echo '</p></div>';
			return;
		}

		$crumbs   = array();
		$cursor   = $folder;
		$guard    = 0;
		while ( $cursor > 0 && $guard < 40 ) {
			$post = get_post( $cursor );
			if ( ! $post instanceof WP_Post ) {
				break;
			}
			array_unshift(
				$crumbs,
				array(
					'id'    => (int) $post->ID,
					'title' => get_the_title( $post ) ?: ( '#' . $post->ID ),
				)
			);
			$cursor = (int) $post->post_parent;
			++$guard;
		}

		esc_html_e( 'Folder view:', 'wiedenroth-technologies-blockforge' );
		echo ' ';

		$parts = array();
		$parts[] = '<a href="' . esc_url( self::list_url( 0 ) ) . '">' . esc_html__( 'All pages', 'wiedenroth-technologies-blockforge' ) . '</a>';
		$last    = count( $crumbs ) - 1;
		foreach ( $crumbs as $i => $crumb ) {
			$label = esc_html( $crumb['title'] );
			if ( $i === $last ) {
				$parts[] = '<strong>' . $label . '</strong>';
			} else {
				$parts[] = '<a href="' . esc_url( self::list_url( (int) $crumb['id'] ) ) . '">' . $label . '</a>';
			}
		}

		echo wp_kses(
			implode( ' <span aria-hidden="true">›</span> ', $parts ),
			array(
				'a'      => array( 'href' => true ),
				'strong' => array(),
				'span'   => array( 'aria-hidden' => true ),
			)
		);
		echo ' — ';
		esc_html_e( 'Only this page and its content. Arrow opens the next folder.', 'wiedenroth-technologies-blockforge' );
		echo '</p></div>';
	}

	/**
	 * Scripts on hierarchical edit.php lists.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function enqueue( string $hook ): void {
		if ( 'edit.php' !== $hook || ! $this->is_active_screen() ) {
			return;
		}

		$css = BLOCKFORGE_PLUGIN_DIR . 'assets/css/pages-fold.css';
		$js  = BLOCKFORGE_PLUGIN_DIR . 'assets/js/pages-fold.js';
		if ( ! is_readable( $css ) || ! is_readable( $js ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$folder  = self::current_folder();
		$parents = array_map( 'intval', array_keys( self::$child_counts ) );

		wp_enqueue_style(
			'wt-blockforge-pages-fold',
			BLOCKFORGE_PLUGIN_URL . 'assets/css/pages-fold.css',
			array( 'list-tables', 'dashicons' ),
			BLOCKFORGE_VERSION . '.' . (string) filemtime( $css )
		);

		wp_enqueue_script(
			'wt-blockforge-pages-fold',
			BLOCKFORGE_PLUGIN_URL . 'assets/js/pages-fold.js',
			array(),
			BLOCKFORGE_VERSION . '.' . (string) filemtime( $js ),
			true
		);

		wp_localize_script(
			'wt-blockforge-pages-fold',
			'wtbfPagesFold',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'wtbf_pages_fold' ),
				'folderNonce'  => wp_create_nonce( self::FOLDER_NONCE_ACTION ),
				'postType'     => $screen->post_type,
				'folder'       => $folder,
				'folderParam'  => self::FOLDER_PARAM,
				'listBase'     => admin_url( 'edit.php?post_type=' . rawurlencode( $screen->post_type ) ),
				'expanded'     => $folder > 0 ? array( $folder ) : array(),
				'parentIds'    => $parents,
				'childCounts'  => self::$child_counts,
				'expand'       => /* translators: %s: page title */
				__( 'Open “%s” (this page and its content only)', 'wiedenroth-technologies-blockforge' ),
				'collapse'     => /* translators: %s: page title */
				__( 'Hide child pages of “%s”', 'wiedenroth-technologies-blockforge' ),
			)
		);
	}

	/**
	 * Core tablenav buttons next to the filters.
	 *
	 * @param string $which top or bottom.
	 */
	public function tablenav( string $which ): void {
		if ( 'top' !== $which || ! $this->is_active_screen() ) {
			return;
		}

		$folder = self::current_folder();
		echo '<div class="alignleft actions wtbf-page-fold-nav hide-if-no-js">';
		if ( $folder > 0 ) {
			$parent = (int) get_post_field( 'post_parent', $folder );
			printf(
				'<a class="button" href="%s">%s</a> ',
				esc_url( self::list_url( $parent > 0 ? $parent : 0 ) ),
				esc_html__( 'Up one level', 'wiedenroth-technologies-blockforge' )
			);
			printf(
				'<a class="button" href="%s">%s</a>',
				esc_url( self::list_url( 0 ) ),
				esc_html__( 'Back to overview', 'wiedenroth-technologies-blockforge' )
			);
		} else {
			printf(
				'<span class="wtbf-page-fold-hint">%s</span>',
				esc_html__( 'Arrow = open folder', 'wiedenroth-technologies-blockforge' )
			);
		}
		echo '</div>';
	}

	/**
	 * Persist expanded parent IDs for the current user (legacy / nested).
	 */
	public function ajax_save(): void {
		check_ajax_referer( 'wtbf_pages_fold', 'nonce' );

		$post_type = isset( $_POST['postType'] ) ? sanitize_key( (string) wp_unslash( $_POST['postType'] ) ) : '';
		if ( '' === $post_type || ! is_post_type_hierarchical( $post_type ) ) {
			wp_send_json_error( null, 400 );
		}

		$pto = get_post_type_object( $post_type );
		if ( ! $pto || ! current_user_can( $pto->cap->edit_posts ) ) {
			wp_send_json_error( null, 403 );
		}

		$raw = '';
		if ( isset( $_POST['expanded'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized immediately below.
			$expanded = wp_unslash( $_POST['expanded'] );
			if ( is_array( $expanded ) ) {
				$raw = implode( ',', array_map( 'sanitize_text_field', $expanded ) );
			} elseif ( is_string( $expanded ) ) {
				$raw = sanitize_text_field( trim( $expanded ) );
			}
		}

		$key = self::USER_OPTION_PREFIX . $post_type;

		if ( 'all' === $raw ) {
			update_user_option( get_current_user_id(), $key, 'all' );
			wp_send_json_success();
		}

		$ids = array();
		foreach ( explode( ',', $raw ) as $part ) {
			$id = absint( $part );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
			if ( count( $ids ) >= 2000 ) {
				break;
			}
		}

		update_user_option( get_current_user_id(), $key, array_values( array_unique( $ids ) ) );

		wp_send_json_success();
	}

	/**
	 * Hierarchical pages list in tree order, not search.
	 */
	private function is_active_screen(): bool {
		if ( ! self::should_fold() ) {
			return false;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base || ! is_post_type_hierarchical( $screen->post_type ) ) {
			return false;
		}

		if ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		global $wp_query;
		$orderby = ( isset( $wp_query->query['orderby'] ) && is_string( $wp_query->query['orderby'] ) )
			? $wp_query->query['orderby']
			: 'menu_order title';

		return 'menu_order title' === $orderby;
	}

	/**
	 * Stored expand state for this user and post type.
	 *
	 * @return array{mode: 'all'|'ids', ids: array<int, int>}
	 */
	private static function expanded_state( string $post_type ): array {
		$stored = get_user_option( self::USER_OPTION_PREFIX . $post_type, get_current_user_id() );
		if ( 'all' === $stored ) {
			return array(
				'mode' => 'all',
				'ids'  => array(),
			);
		}

		$ids = array();
		if ( is_array( $stored ) ) {
			foreach ( $stored as $id ) {
				$id = absint( $id );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}

		return array(
			'mode' => 'ids',
			'ids'  => array_values( array_unique( $ids ) ),
		);
	}
}
