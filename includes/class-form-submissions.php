<?php
/**
 * Persist BlockForge form submissions and expose them in wp-admin.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Form_Submissions
 */
class BlockForge_Form_Submissions {

	public const POST_TYPE = 'wtbf_form_entry';

	public const CRON_HOOK = 'blockforge_purge_form_entries';

	/** Retention for stored form submissions. */
	public const RETENTION_DAYS = 365;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_post_type' ) );
		add_action( 'init', array( self::class, 'schedule_purge' ) );
		add_action( self::CRON_HOOK, array( self::class, 'purge_expired' ) );
		add_action( 'admin_init', array( self::class, 'redirect_core_screens' ) );
		add_action( 'admin_post_blockforge_delete_form_entry', array( self::class, 'handle_delete' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( self::class, 'column_content' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, array( self::class, 'bulk_actions' ) );
	}

	/**
	 * Daily cleanup of submissions older than one year.
	 */
	public static function schedule_purge(): void {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}

		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
	}

	/**
	 * Hard-delete inbox rows past the retention window (skips retained entries).
	 *
	 * @return int Number of deleted entries.
	 */
	public static function purge_expired(): int {
		$before  = gmdate( 'Y-m-d H:i:s', time() - ( self::RETENTION_DAYS * DAY_IN_SECONDS ) );
		$deleted = 0;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => self::POST_TYPE,
					'post_status'            => 'any',
					'posts_per_page'         => 100,
					'fields'                 => 'ids',
					'orderby'                => 'date',
					'order'                  => 'ASC',
					'date_query'             => array(
						array(
							'column'    => 'post_date_gmt',
							'before'    => $before,
							'inclusive' => true,
						),
					),
					'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						'relation' => 'OR',
						array(
							'key'     => '_wtbf_form_retain',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => '_wtbf_form_retain',
							'value'   => '1',
							'compare' => '!=',
						),
					),
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			$ids = $query->posts;
			if ( ! is_array( $ids ) || array() === $ids ) {
				break;
			}

			$batch_deleted = 0;
			foreach ( $ids as $entry_id ) {
				$entry_id = (int) $entry_id;
				if ( $entry_id < 1 || self::POST_TYPE !== get_post_type( $entry_id ) ) {
					continue;
				}
				if ( self::entry_is_retained( $entry_id ) ) {
					update_post_meta( $entry_id, '_wtbf_form_retain', '1' );
					continue;
				}
				if ( wp_delete_post( $entry_id, true ) ) {
					++$deleted;
					++$batch_deleted;
				}
			}

			// All candidates retained or nothing deleted → stop to avoid a tight loop.
			if ( 0 === $batch_deleted ) {
				break;
			}
			$blockforge_batch_count = count( $ids );
		} while ( $blockforge_batch_count >= 100 );

		return $deleted;
	}

	/**
	 * Whether an inbox entry is exempt from automatic purge.
	 */
	public static function entry_is_retained( int $entry_id ): bool {
		if ( $entry_id < 1 ) {
			return false;
		}

		if ( '1' === (string) get_post_meta( $entry_id, '_wtbf_form_retain', true ) ) {
			return true;
		}

		$form_id = sanitize_key( (string) get_post_meta( $entry_id, '_wtbf_form_id', true ) );

		/**
		 * Mark a stored form entry as permanently retained (no yearly purge).
		 *
		 * @param bool   $retain  Whether to retain.
		 * @param int    $entry_id Entry ID.
		 * @param string $form_id  Form ID.
		 */
		return (bool) apply_filters( 'blockforge_form_entry_is_retained', false, $entry_id, $form_id );
	}

	/**
	 * CPT for inbox rows. Listed inside the BlockForge settings tab, not as a WP submenu.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Form submissions', 'wiedenroth-technologies-blockforge' ),
					'singular_name'      => __( 'Form submission', 'wiedenroth-technologies-blockforge' ),
					'menu_name'          => __( 'Forms', 'wiedenroth-technologies-blockforge' ),
					'search_items'       => __( 'Search submissions', 'wiedenroth-technologies-blockforge' ),
					'not_found'          => __( 'No submissions found.', 'wiedenroth-technologies-blockforge' ),
					'not_found_in_trash' => __( 'No submissions in the Trash.', 'wiedenroth-technologies-blockforge' ),
					'view_item'          => __( 'View submission', 'wiedenroth-technologies-blockforge' ),
					'all_items'          => __( 'All submissions', 'wiedenroth-technologies-blockforge' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'hierarchical'        => false,
				// Inbox is admin-only (BlockForge settings); never map to page editor caps.
				'capability_type'     => 'wtbf_form_entry',
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'delete_posts'       => 'manage_options',
					'delete_others_posts'=> 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'create_posts'       => 'do_not_allow',
				),
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'delete_with_user'    => false,
			)
		);
	}

	/**
	 * Admin URL for the forms tab (list or single entry).
	 *
	 * @param array<string, scalar> $args Extra query args.
	 */
	public static function admin_url( array $args = array() ): string {
		$args = array_merge(
			array(
				'page' => BLOCKFORGE_SLUG,
				'tab'  => 'forms',
			),
			$args
		);

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Published inbox count (optionally for one form ID).
	 */
	public static function published_count( string $form_id = '' ): int {
		$form_id = sanitize_key( $form_id );
		if ( '' === $form_id ) {
			$counts = wp_count_posts( self::POST_TYPE );
			if ( ! is_object( $counts ) ) {
				return 0;
			}

			return (int) ( $counts->publish ?? 0 );
		}

		$query = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_wtbf_form_id',
						'value' => $form_id,
					),
				),
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Core CPT screens → BlockForge forms tab (admins only).
	 *
	 * Non-administrators are denied: the CPT no longer inherits page caps, and
	 * this guard blocks direct edit.php / post.php access as a second layer.
	 * $_GET values are sanitized; this is a read-only screen gate (no state change).
	 */
	public static function redirect_core_screens(): void {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen routing.
		$type = isset( $_GET['post_type'] ) ? sanitize_key( (string) wp_unslash( $_GET['post_type'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin screen routing.
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

		$is_list = ( 'edit.php' === $pagenow && self::POST_TYPE === $type );
		$is_edit = false;
		if ( 'post.php' === $pagenow && $post_id > 0 && self::POST_TYPE === get_post_type( $post_id ) ) {
			$is_edit = true;
		}

		if ( ! $is_list && ! $is_edit ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to manage form submissions.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Form submissions', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		if ( $is_list ) {
			wp_safe_redirect( self::admin_url() );
			exit;
		}

		wp_safe_redirect( self::admin_url( array( 'entry' => $post_id ) ) );
		exit;
	}

	/**
	 * Delete one inbox entry.
	 */
	public static function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'wiedenroth-technologies-blockforge' ) );
		}

		$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
		check_admin_referer( 'blockforge_delete_form_entry_' . $entry_id );

		$tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'forms';
		if ( '' === $tab ) {
			$tab = 'forms';
		}

		if ( $entry_id > 0 && self::POST_TYPE === get_post_type( $entry_id ) ) {
			wp_delete_post( $entry_id, true );
		}

		wp_safe_redirect(
			self::admin_url(
				array(
					'tab'              => $tab,
					'blockforge_forms' => 'deleted',
				)
			)
		);
		exit;
	}

	/**
	 * Mark an inbox entry as successfully mailed.
	 */
	public static function mark_mailed( int $entry_id ): void {
		if ( $entry_id < 1 || self::POST_TYPE !== get_post_type( $entry_id ) ) {
			return;
		}

		update_post_meta( $entry_id, '_wtbf_form_mailed', '1' );
	}

	/**
	 * Store a validated submission (before or after the notification mail).
	 *
	 * @param array<string, mixed>       $attrs  Form attributes.
	 * @param list<array<string, mixed>> $fields Declared fields.
	 * @param array<string, string>      $clean  Validated values.
	 */
	public static function store( array $attrs, array $fields, array $clean, int $post_id, bool $mailed, array $groups = array() ): int {
		$form_id   = sanitize_key( (string) ( $attrs['formId'] ?? '' ) );
		$subject   = isset( $attrs['subject'] ) ? trim( wp_strip_all_tags( (string) $attrs['subject'] ) ) : '';
		$recipient = isset( $attrs['recipient'] ) ? sanitize_email( (string) $attrs['recipient'] ) : '';
		if ( ! is_email( $recipient ) ) {
			$recipient = sanitize_email( (string) get_option( 'admin_email' ) );
		}

		$name  = trim( (string) ( $clean['name'] ?? $clean['firstname'] ?? '' ) );
		$email = '';
		foreach ( $fields as $field ) {
			$id   = sanitize_key( (string) ( $field['fieldId'] ?? $field['label'] ?? '' ) );
			$type = sanitize_key( (string) ( $field['type'] ?? 'text' ) );
			if ( 'email' === $type && isset( $clean[ $id ] ) && is_email( $clean[ $id ] ) ) {
				$email = $clean[ $id ];
				break;
			}
		}
		if ( '' === $email && isset( $clean['email'] ) && is_email( $clean['email'] ) ) {
			$email = $clean['email'];
		}

		$title_bits = array_filter(
			array(
				'' !== $subject ? $subject : ( '' !== $form_id ? $form_id : __( 'Form', 'wiedenroth-technologies-blockforge' ) ),
				'' !== $name ? $name : $email,
			)
		);
		$title = implode( ' — ', $title_bits );
		if ( '' === $title ) {
			$title = __( 'Form submission', 'wiedenroth-technologies-blockforge' );
		}

		$rows = array();
		foreach ( $fields as $field ) {
			$id = sanitize_key( (string) ( $field['fieldId'] ?? '' ) );
			if ( '' === $id ) {
				$id = sanitize_key( (string) ( $field['label'] ?? '' ) );
			}
			$type = sanitize_key( (string) ( $field['type'] ?? 'text' ) );
			if ( ! BlockForge_Form::field_is_active( $field, $clean, $groups ) ) {
				continue;
			}
			$label = isset( $field['label'] ) ? trim( wp_strip_all_tags( (string) $field['label'] ) ) : $id;
			if ( 'heading' === $type ) {
				$rows[] = array(
					'id'    => $id,
					'label' => $label,
					'type'  => $type,
					'value' => '',
				);
				continue;
			}
			$value = $clean[ $id ] ?? '';
			if ( 'checkbox' === $type ) {
				$value = '' !== $value ? __( 'Yes', 'wiedenroth-technologies-blockforge' ) : __( 'No', 'wiedenroth-technologies-blockforge' );
			}
			$rows[] = array(
				'id'    => $id,
				'label' => $label,
				'type'  => $type,
				'value' => $value,
			);
		}

		$entry_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => wp_strip_all_tags( $title ),
				'post_content' => '',
				'post_author'  => 0,
			),
			true
		);

		if ( is_wp_error( $entry_id ) || (int) $entry_id < 1 ) {
			return 0;
		}

		$entry_id = (int) $entry_id;
		update_post_meta( $entry_id, '_wtbf_form_id', $form_id );
		update_post_meta( $entry_id, '_wtbf_form_post_id', $post_id );
		update_post_meta( $entry_id, '_wtbf_form_subject', $subject );
		update_post_meta( $entry_id, '_wtbf_form_recipient', $recipient );
		update_post_meta( $entry_id, '_wtbf_form_email', $email );
		update_post_meta( $entry_id, '_wtbf_form_name', $name );
		update_post_meta( $entry_id, '_wtbf_form_mailed', $mailed ? '1' : '0' );
		update_post_meta( $entry_id, '_wtbf_form_fields', $rows );
		update_post_meta( $entry_id, '_wtbf_form_ip', isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );

		$retain = ! empty( $attrs['retainEntries'] );
		/**
		 * Whether a new form submission should be exempt from yearly purge.
		 *
		 * @param bool                 $retain  Retain flag from the form block.
		 * @param array<string, mixed> $attrs   Form attributes.
		 * @param string               $form_id Form ID.
		 * @param int                  $post_id Page/post ID.
		 */
		$retain = (bool) apply_filters( 'blockforge_form_retain_entry', $retain, $attrs, $form_id, $post_id );
		update_post_meta( $entry_id, '_wtbf_form_retain', $retain ? '1' : '0' );

		return $entry_id;
	}

	/**
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		return array(
			'cb'         => $columns['cb'] ?? '<input type="checkbox" />',
			'title'      => __( 'Submission', 'wiedenroth-technologies-blockforge' ),
			'wtbf_form'  => __( 'Form', 'wiedenroth-technologies-blockforge' ),
			'wtbf_email' => __( 'Email', 'wiedenroth-technologies-blockforge' ),
			'wtbf_mail'  => __( 'Sent', 'wiedenroth-technologies-blockforge' ),
			'date'       => __( 'Date', 'wiedenroth-technologies-blockforge' ),
		);
	}

	/**
	 * @param string $column Column key.
	 * @param int    $post_id Entry ID.
	 */
	public static function column_content( string $column, int $post_id ): void {
		if ( 'wtbf_form' === $column ) {
			$form_id = (string) get_post_meta( $post_id, '_wtbf_form_id', true );
			$subject = (string) get_post_meta( $post_id, '_wtbf_form_subject', true );
			echo esc_html( '' !== $subject ? $subject : $form_id );
			return;
		}
		if ( 'wtbf_email' === $column ) {
			$email = (string) get_post_meta( $post_id, '_wtbf_form_email', true );
			echo '' !== $email ? esc_html( $email ) : '—';
			return;
		}
		if ( 'wtbf_mail' === $column ) {
			$mailed = '1' === (string) get_post_meta( $post_id, '_wtbf_form_mailed', true );
			echo esc_html( $mailed ? __( 'Yes', 'wiedenroth-technologies-blockforge' ) : __( 'No', 'wiedenroth-technologies-blockforge' ) );
		}
	}

	/**
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public static function bulk_actions( array $actions ): array {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * Local datetime in the site date and time format.
	 */
	public static function format_datetime( string $mysql ): string {
		$mysql = trim( $mysql );
		if ( '' === $mysql || str_starts_with( $mysql, '0000-00-00' ) ) {
			return '';
		}

		$format = trim( (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ) );
		if ( '' === $format ) {
			$format = 'Y-m-d H:i';
		}

		$formatted = mysql2date( $format, $mysql, true );
		return is_string( $formatted ) ? $formatted : '';
	}
}
