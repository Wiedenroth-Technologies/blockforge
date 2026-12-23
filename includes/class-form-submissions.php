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
		add_action( 'admin_post_blockforge_export_form_entries', array( self::class, 'handle_export' ) );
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

		$name = self::extract_sender_name( $rows );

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

	/**
	 * Distinct forms present in the inbox (optionally excluding IDs).
	 *
	 * @param list<string> $exclude Form IDs to skip.
	 * @return list<array{id:string,label:string,count:int}>
	 */
	public static function list_forms( array $exclude = array() ): array {
		$exclude = array_values( array_filter( array_map( 'sanitize_key', $exclude ) ) );
		$ids     = self::query_entry_ids( '', '', '', $exclude );
		$forms   = array();

		foreach ( $ids as $entry_id ) {
			$form_id = sanitize_key( (string) get_post_meta( $entry_id, '_wtbf_form_id', true ) );
			if ( '' === $form_id ) {
				$form_id = '_unknown';
			}
			if ( ! isset( $forms[ $form_id ] ) ) {
				$subject = trim( (string) get_post_meta( $entry_id, '_wtbf_form_subject', true ) );
				$forms[ $form_id ] = array(
					'id'    => $form_id,
					'label' => '' !== $subject ? $subject : ( '_unknown' === $form_id ? __( 'Unknown form', 'wiedenroth-technologies-blockforge' ) : $form_id ),
					'count' => 0,
				);
			}
			++$forms[ $form_id ]['count'];
		}

		$out = array_values( $forms );
		usort(
			$out,
			static function ( array $a, array $b ): int {
				return strcasecmp( (string) $a['label'], (string) $b['label'] );
			}
		);

		return $out;
	}

	/**
	 * Field catalog for a form, derived from stored submissions.
	 *
	 * @return list<array{id:string,label:string,type:string,values:list<string>}>
	 */
	public static function list_form_fields( string $form_id ): array {
		$form_id = sanitize_key( $form_id );
		if ( '' === $form_id ) {
			return array();
		}

		$fields = array();
		foreach ( self::query_entry_ids( $form_id ) as $entry_id ) {
			$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$id   = sanitize_key( (string) ( $row['id'] ?? '' ) );
				$type = sanitize_key( (string) ( $row['type'] ?? 'text' ) );
				if ( '' === $id || 'heading' === $type ) {
					continue;
				}
				$label = trim( wp_strip_all_tags( (string) ( $row['label'] ?? $id ) ) );
				$value = $row['value'] ?? '';
				if ( ! isset( $fields[ $id ] ) ) {
					$fields[ $id ] = array(
						'id'     => $id,
						'label'  => '' !== $label ? $label : $id,
						'type'   => $type,
						'values' => array(),
					);
				}
				if ( '' !== $label && $fields[ $id ]['label'] === $id ) {
					$fields[ $id ]['label'] = $label;
				}
				if ( ! self::is_choice_field_type( $type ) ) {
					continue;
				}
				if ( 'ranking' === $type ) {
					foreach ( self::parse_ranking_entries( $value ) as $ranked ) {
						$option_label = (string) $ranked['label'];
						$fields[ $id ]['values'][ $option_label ] = $option_label;
					}
					continue;
				}
				$value = trim( (string) $value );
				if ( '' === $value ) {
					continue;
				}
				foreach ( self::split_field_values( $value ) as $part ) {
					$fields[ $id ]['values'][ $part ] = $part;
				}
			}
		}

		$out = array();
		foreach ( $fields as $field ) {
			$values = array_values( $field['values'] );
			natcasesort( $values );
			$field['values'] = array_values( $values );
			$out[]           = $field;
		}

		usort(
			$out,
			static function ( array $a, array $b ): int {
				return strcasecmp( (string) $a['label'], (string) $b['label'] );
			}
		);

		return $out;
	}

	/**
	 * Choice-type fields used for filters and value grouping.
	 */
	public static function is_choice_field_type( string $type ): bool {
		return in_array( sanitize_key( $type ), array( 'select', 'radio', 'checkbox', 'ranking' ), true );
	}

	/**
	 * Multi-option choice fields included in Form evaluation.
	 *
	 * Boolean / single checkboxes (e.g. privacy consent) are not evaluable.
	 * Select and radio always are; checkbox only when 2+ non-boolean options
	 * were observed (multi-option groups). Ranking is evaluated separately.
	 */
	public static function is_evaluable_choice_field_type( string $type ): bool {
		return in_array( sanitize_key( $type ), array( 'select', 'radio' ), true );
	}

	/**
	 * Parse a stored ranking field value into ranked option entries.
	 *
	 * Accepts the numbered string format (e.g. "1. Option A, 2. Option B"),
	 * newline-separated variants, and simple arrays of the same strings.
	 *
	 * @param mixed $raw Stored field value.
	 * @return list<array{rank:int,label:string}>
	 */
	public static function parse_ranking_entries( $raw ): array {
		if ( is_array( $raw ) ) {
			$chunks = array();
			foreach ( $raw as $item ) {
				if ( is_array( $item ) ) {
					continue;
				}
				$item = trim( (string) $item );
				if ( '' !== $item ) {
					$chunks[] = $item;
				}
			}
			$raw = implode( ', ', $chunks );
		} else {
			$raw = (string) $raw;
		}

		$raw = trim( $raw );
		if ( '' === $raw ) {
			return array();
		}

		$raw = preg_replace( '/\R+/u', ', ', $raw );
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}

		if ( ! preg_match_all( '/(?:^|,\s*)(\d+)\.\s*(.+?)(?=(?:,\s*\d+\.\s*)|$)/u', $raw, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$out = array();
		foreach ( $matches as $match ) {
			$rank  = isset( $match[1] ) ? (int) $match[1] : 0;
			$label = isset( $match[2] ) ? trim( (string) $match[2] ) : '';
			if ( $rank < 1 || '' === $label ) {
				continue;
			}
			$out[] = array(
				'rank'  => $rank,
				'label' => $label,
			);
		}

		return $out;
	}

	/**
	 * Whether aggregated checkbox options look like a multi-choice group.
	 *
	 * @param array<string, mixed> $options Option map keyed by observed value.
	 */
	public static function is_multi_option_checkbox_field( array $options ): bool {
		if ( count( $options ) < 2 ) {
			return false;
		}

		$normalized = array();
		foreach ( array_keys( $options ) as $value ) {
			$normalized[] = strtolower( trim( (string) $value ) );
		}
		$normalized = array_values( array_unique( $normalized ) );
		sort( $normalized );

		if ( count( $normalized ) < 2 ) {
			return false;
		}

		$yes = strtolower( __( 'Yes', 'wiedenroth-technologies-blockforge' ) );
		$no  = strtolower( __( 'No', 'wiedenroth-technologies-blockforge' ) );
		$boolean_sets = array(
			array( '0', '1' ),
			array( 'no', 'yes' ),
			array( $no, $yes ),
		);
		foreach ( $boolean_sets as $pair ) {
			$pair = array_values( array_unique( $pair ) );
			sort( $pair );
			if ( $normalized === $pair ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Split multi-value field payloads (comma-separated) into option tokens.
	 *
	 * @return list<string>
	 */
	public static function split_field_values( string $value ): array {
		$value = trim( $value );
		if ( '' === $value ) {
			return array();
		}
		if ( ! str_contains( $value, ',' ) ) {
			return array( $value );
		}
		$parts = array_map( 'trim', explode( ',', $value ) );
		return array_values( array_filter( $parts, static fn( string $part ): bool => '' !== $part ) );
	}

	/**
	 * Resolve a person name from stored field rows (or mail-row shaped arrays).
	 *
	 * Prefers first + last name when both are present, otherwise a combined
	 * name field, then a single first/last value. Email-looking values are ignored.
	 *
	 * @param list<array<string, mixed>> $rows Field rows with id/label/value.
	 */
	public static function extract_sender_name( array $rows ): string {
		$first = '';
		$last  = '';
		$full  = '';

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$value = trim( (string) ( $row['value'] ?? '' ) );
			if ( '' === $value || ! self::is_plausible_person_name( $value ) ) {
				continue;
			}

			$role = self::field_name_role(
				(string) ( $row['id'] ?? '' ),
				(string) ( $row['label'] ?? '' )
			);
			if ( 'first' === $role && '' === $first ) {
				$first = $value;
			} elseif ( 'last' === $role && '' === $last ) {
				$last = $value;
			} elseif ( 'full' === $role && '' === $full ) {
				$full = $value;
			}
		}

		if ( '' !== $first && '' !== $last ) {
			return trim( $first . ' ' . $last );
		}

		// Prefer a dedicated full-name field over a lone first/last value.
		if ( '' !== $full ) {
			return $full;
		}

		if ( '' !== $first ) {
			return $first;
		}

		return $last;
	}

	/**
	 * Whether a stored value looks like a person name (not an email address).
	 */
	public static function is_plausible_person_name( string $value ): bool {
		$value = trim( $value );
		if ( '' === $value ) {
			return false;
		}
		return ! is_email( $value );
	}

	/**
	 * Classify a field as first name, last name, full name, or unrelated.
	 *
	 * @return 'first'|'last'|'full'|''
	 */
	public static function field_name_role( string $id, string $label = '' ): string {
		$id = sanitize_key( $id );

		$first_ids = array(
			'vorname',
			'first_name',
			'firstname',
			'given_name',
			'fname',
			'first-name',
		);
		$last_ids  = array(
			'nachname',
			'last_name',
			'lastname',
			'family_name',
			'lname',
			'last-name',
			'surname',
		);
		$full_ids  = array(
			'name',
			'full_name',
			'fullname',
			'vollstaendiger_name',
			'vollstandiger_name',
			'vollstndiger_name',
			'voller_name',
			'your_name',
		);

		if ( in_array( $id, $first_ids, true ) ) {
			return 'first';
		}
		if ( in_array( $id, $last_ids, true ) ) {
			return 'last';
		}
		if ( in_array( $id, $full_ids, true ) ) {
			return 'full';
		}

		$norm = self::normalize_name_label( $label );
		if ( '' === $norm ) {
			return '';
		}

		$first_labels = array(
			'vorname',
			'first name',
			'firstname',
			'given name',
		);
		$last_labels  = array(
			'nachname',
			'last name',
			'lastname',
			'family name',
			'surname',
		);
		$full_labels  = array(
			'name',
			'vollstandiger name',
			'voller name',
			'full name',
			'your name',
		);

		if ( in_array( $norm, $first_labels, true ) ) {
			return 'first';
		}
		if ( in_array( $norm, $last_labels, true ) ) {
			return 'last';
		}
		if ( in_array( $norm, $full_labels, true ) ) {
			return 'full';
		}

		return '';
	}

	/**
	 * Normalize a field label for name-role matching.
	 */
	public static function normalize_name_label( string $label ): string {
		$label = trim( wp_strip_all_tags( $label ) );
		if ( '' === $label ) {
			return '';
		}
		if ( function_exists( 'remove_accents' ) ) {
			$label = remove_accents( $label );
		}
		$label = strtolower( $label );
		$label = preg_replace( '/\s+/u', ' ', $label );
		return is_string( $label ) ? trim( $label ) : '';
	}

	/**
	 * Human label for an inbox entry (fields → stored name → email → title).
	 *
	 * Resolves first/last name from `_wtbf_form_fields` at display time so older
	 * entries that only stored the first name still show the full name.
	 */
	public static function entry_display_name( int $entry_id ): string {
		if ( $entry_id < 1 ) {
			return '';
		}

		$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
		if ( is_array( $rows ) ) {
			$from_fields = self::extract_sender_name( $rows );
			if ( '' !== $from_fields ) {
				return $from_fields;
			}
		}

		$name = trim( (string) get_post_meta( $entry_id, '_wtbf_form_name', true ) );
		if ( '' !== $name ) {
			return $name;
		}
		$email = trim( (string) get_post_meta( $entry_id, '_wtbf_form_email', true ) );
		if ( '' !== $email ) {
			return $email;
		}
		$title = trim( (string) get_the_title( $entry_id ) );
		return '' !== $title ? $title : sprintf(
			/* translators: %d: entry ID */
			__( 'Entry #%d', 'wiedenroth-technologies-blockforge' ),
			$entry_id
		);
	}

	/**
	 * Display title for list/detail views (subject — resolved sender).
	 *
	 * Does not rewrite the stored post_title; rebuilds the visible label only.
	 */
	public static function entry_display_title( int $entry_id ): string {
		if ( $entry_id < 1 ) {
			return __( 'Form submission', 'wiedenroth-technologies-blockforge' );
		}

		$subject = trim( (string) get_post_meta( $entry_id, '_wtbf_form_subject', true ) );
		$form_id = sanitize_key( (string) get_post_meta( $entry_id, '_wtbf_form_id', true ) );
		$email   = trim( (string) get_post_meta( $entry_id, '_wtbf_form_email', true ) );

		$who = '';
		$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
		if ( is_array( $rows ) ) {
			$who = self::extract_sender_name( $rows );
		}
		if ( '' === $who ) {
			$who = trim( (string) get_post_meta( $entry_id, '_wtbf_form_name', true ) );
		}
		if ( '' === $who ) {
			$who = $email;
		}

		$title_bits = array_filter(
			array(
				'' !== $subject ? $subject : ( '' !== $form_id ? $form_id : __( 'Form', 'wiedenroth-technologies-blockforge' ) ),
				$who,
			)
		);
		$title = implode( ' — ', $title_bits );
		if ( '' !== $title ) {
			return $title;
		}

		$stored = trim( (string) get_the_title( $entry_id ) );
		return '' !== $stored ? $stored : __( 'Form submission', 'wiedenroth-technologies-blockforge' );
	}

	/**
	 * Whether a stored field row matches a filter value.
	 *
	 * @param array<string, mixed> $row Field row.
	 */
	public static function entry_field_matches( array $row, string $field_id, string $field_value ): bool {
		$id = sanitize_key( (string) ( $row['id'] ?? '' ) );
		if ( $id !== $field_id ) {
			return false;
		}
		$type = sanitize_key( (string) ( $row['type'] ?? '' ) );
		$raw  = $row['value'] ?? '';
		if ( 'ranking' === $type ) {
			foreach ( self::parse_ranking_entries( $raw ) as $ranked ) {
				if ( (string) $ranked['label'] === $field_value ) {
					return true;
				}
			}
			$raw_string = is_scalar( $raw ) ? trim( (string) $raw ) : '';
			return '' !== $raw_string && $raw_string === $field_value;
		}
		$raw = trim( (string) $raw );
		if ( $raw === $field_value ) {
			return true;
		}
		return in_array( $field_value, self::split_field_values( $raw ), true );
	}

	/**
	 * Entry IDs for a form / field filter (newest first).
	 *
	 * @param list<string> $exclude Form IDs to exclude when $form_id is empty.
	 * @return list<int>
	 */
	public static function query_entry_ids( string $form_id = '', string $field_id = '', string $field_value = '', array $exclude = array() ): array {
		$form_id     = sanitize_key( $form_id );
		$field_id    = sanitize_key( $field_id );
		$field_value = (string) $field_value;
		$exclude     = array_values( array_filter( array_map( 'sanitize_key', $exclude ) ) );

		$query_args = array(
			'post_type'              => self::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);

		$meta_query = array();
		if ( '' !== $form_id ) {
			$meta_query[] = array(
				'key'   => '_wtbf_form_id',
				'value' => $form_id,
			);
		} elseif ( array() !== $exclude ) {
			foreach ( $exclude as $exclude_id ) {
				$meta_query[] = array(
					'key'     => '_wtbf_form_id',
					'value'   => $exclude_id,
					'compare' => '!=',
				);
			}
		}
		if ( array() !== $meta_query ) {
			if ( count( $meta_query ) > 1 ) {
				$meta_query['relation'] = 'AND';
			}
			$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$query = new WP_Query( $query_args );
		$ids   = is_array( $query->posts ) ? array_map( 'intval', $query->posts ) : array();

		if ( '' === $field_id || '' === $field_value ) {
			return $ids;
		}

		$matched = array();
		foreach ( $ids as $entry_id ) {
			$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $row ) {
				if ( is_array( $row ) && self::entry_field_matches( $row, $field_id, $field_value ) ) {
					$matched[] = $entry_id;
					break;
				}
			}
		}

		return $matched;
	}

	/**
	 * Evaluation summary for choice fields of one form.
	 *
	 * Ranking fields include first-place counts and average rank per option.
	 *
	 * @return array{total:int,fields:list<array{id:string,label:string,type:string,options:list<array<string,mixed>>}>}
	 */
	public static function evaluation_for_form( string $form_id ): array {
		$form_id = sanitize_key( $form_id );
		$empty   = array(
			'total'  => 0,
			'fields' => array(),
		);
		if ( '' === $form_id ) {
			return $empty;
		}

		$entry_ids = self::query_entry_ids( $form_id );
		$total     = count( $entry_ids );
		if ( 0 === $total ) {
			return $empty;
		}

		/**
		 * @var array<string, array{id:string,label:string,type:string,options:array<string, array{value:string,label:string,count:int,names:list<string>,first_count?:int,rank_sum?:int,ranked_names?:list<array{name:string,rank:int}>}>}> $fields
		 */
		$fields = array();

		foreach ( $entry_ids as $entry_id ) {
			$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			$display = self::entry_display_name( $entry_id );
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$type = sanitize_key( (string) ( $row['type'] ?? '' ) );
				if ( ! self::is_choice_field_type( $type ) ) {
					continue;
				}
				$id = sanitize_key( (string) ( $row['id'] ?? '' ) );
				if ( '' === $id ) {
					continue;
				}
				$label = trim( wp_strip_all_tags( (string) ( $row['label'] ?? $id ) ) );
				if ( ! isset( $fields[ $id ] ) ) {
					$fields[ $id ] = array(
						'id'      => $id,
						'label'   => '' !== $label ? $label : $id,
						'type'    => $type,
						'options' => array(),
					);
				}

				if ( 'ranking' === $type ) {
					foreach ( self::parse_ranking_entries( $row['value'] ?? '' ) as $ranked ) {
						$option_value = (string) $ranked['label'];
						$rank         = (int) $ranked['rank'];
						if ( ! isset( $fields[ $id ]['options'][ $option_value ] ) ) {
							$fields[ $id ]['options'][ $option_value ] = array(
								'value'         => $option_value,
								'label'         => $option_value,
								'count'         => 0,
								'first_count'   => 0,
								'rank_sum'      => 0,
								'names'         => array(),
								'ranked_names'  => array(),
							);
						}
						++$fields[ $id ]['options'][ $option_value ]['count'];
						$fields[ $id ]['options'][ $option_value ]['rank_sum'] += $rank;
						if ( 1 === $rank ) {
							++$fields[ $id ]['options'][ $option_value ]['first_count'];
						}
						if ( '' === $display ) {
							continue;
						}
						$already = false;
						foreach ( $fields[ $id ]['options'][ $option_value ]['ranked_names'] as $existing ) {
							if ( (string) $existing['name'] === $display ) {
								$already = true;
								break;
							}
						}
						if ( $already ) {
							continue;
						}
						$fields[ $id ]['options'][ $option_value ]['ranked_names'][] = array(
							'name' => $display,
							'rank' => $rank,
						);
						$fields[ $id ]['options'][ $option_value ]['names'][] = $display;
					}
					continue;
				}

				$raw = trim( (string) ( $row['value'] ?? '' ) );
				if ( '' === $raw ) {
					continue;
				}
				foreach ( self::split_field_values( $raw ) as $option_value ) {
					if ( ! isset( $fields[ $id ]['options'][ $option_value ] ) ) {
						$fields[ $id ]['options'][ $option_value ] = array(
							'value' => $option_value,
							'label' => $option_value,
							'count' => 0,
							'names' => array(),
						);
					}
					++$fields[ $id ]['options'][ $option_value ]['count'];
					if ( '' !== $display && ! in_array( $display, $fields[ $id ]['options'][ $option_value ]['names'], true ) ) {
						$fields[ $id ]['options'][ $option_value ]['names'][] = $display;
					}
				}
			}
		}

		$out_fields = array();
		foreach ( $fields as $field ) {
			$type = sanitize_key( (string) $field['type'] );

			if ( 'ranking' === $type ) {
				$options = array_values( $field['options'] );
				usort(
					$options,
					static function ( array $a, array $b ): int {
						$first_a = (int) ( $a['first_count'] ?? 0 );
						$first_b = (int) ( $b['first_count'] ?? 0 );
						if ( $first_a !== $first_b ) {
							return $first_b <=> $first_a;
						}
						$count_a = (int) $a['count'];
						$count_b = (int) $b['count'];
						$avg_a   = $count_a > 0 ? ( (int) ( $a['rank_sum'] ?? 0 ) / $count_a ) : PHP_FLOAT_MAX;
						$avg_b   = $count_b > 0 ? ( (int) ( $b['rank_sum'] ?? 0 ) / $count_b ) : PHP_FLOAT_MAX;
						$avg_cmp = $avg_a <=> $avg_b;
						if ( 0 !== $avg_cmp ) {
							return $avg_cmp;
						}
						if ( $count_a !== $count_b ) {
							return $count_b <=> $count_a;
						}
						return strcasecmp( (string) $a['label'], (string) $b['label'] );
					}
				);
				$mapped = array();
				foreach ( $options as $option ) {
					$count = (int) $option['count'];
					if ( $count < 1 ) {
						continue;
					}
					$ranked_names = isset( $option['ranked_names'] ) && is_array( $option['ranked_names'] )
						? array_values( $option['ranked_names'] )
						: array();
					usort(
						$ranked_names,
						static function ( array $a, array $b ): int {
							if ( (int) $a['rank'] === (int) $b['rank'] ) {
								return strcasecmp( (string) $a['name'], (string) $b['name'] );
							}
							return (int) $a['rank'] <=> (int) $b['rank'];
						}
					);
					$mapped[] = array(
						'value'       => (string) $option['value'],
						'label'       => (string) $option['label'],
						'count'       => $count,
						'percent'     => $total > 0 ? round( ( $count / $total ) * 100, 1 ) : 0.0,
						'first_count' => (int) ( $option['first_count'] ?? 0 ),
						'avg_rank'    => round( ( (int) ( $option['rank_sum'] ?? 0 ) ) / $count, 1 ),
						'names'        => array_values( $option['names'] ),
						'ranked_names' => $ranked_names,
					);
				}
				if ( array() === $mapped ) {
					continue;
				}
				$out_fields[] = array(
					'id'      => (string) $field['id'],
					'label'   => (string) $field['label'],
					'type'    => 'ranking',
					'options' => $mapped,
				);
				continue;
			}

			/*
			 * Evaluate select/radio always. Checkbox in BlockForge is a boolean
			 * consent control; only treat it as evaluable when 2+ distinct
			 * non-boolean options appear (future multi-option groups).
			 */
			if ( ! self::is_evaluable_choice_field_type( $type ) ) {
				if ( 'checkbox' !== $type || ! self::is_multi_option_checkbox_field( $field['options'] ) ) {
					continue;
				}
			}
			$options = array_values( $field['options'] );
			usort(
				$options,
				static function ( array $a, array $b ): int {
					if ( $a['count'] === $b['count'] ) {
						return strcasecmp( (string) $a['label'], (string) $b['label'] );
					}
					return $b['count'] <=> $a['count'];
				}
			);
			$mapped = array();
			foreach ( $options as $option ) {
				$mapped[] = array(
					'value'   => (string) $option['value'],
					'label'   => (string) $option['label'],
					'count'   => (int) $option['count'],
					'percent' => $total > 0 ? round( ( (int) $option['count'] / $total ) * 100, 1 ) : 0.0,
					'names'   => array_values( $option['names'] ),
				);
			}
			if ( array() === $mapped ) {
				continue;
			}
			$out_fields[] = array(
				'id'      => (string) $field['id'],
				'label'   => (string) $field['label'],
				'type'    => (string) $field['type'],
				'options' => $mapped,
			);
		}

		return array(
			'total'  => $total,
			'fields' => $out_fields,
		);
	}

	/**
	 * CSV export of filtered form submissions.
	 */
	public static function handle_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'wiedenroth-technologies-blockforge' ) );
		}

		check_admin_referer( 'blockforge_export_form_entries' );

		$form_id     = isset( $_REQUEST['form'] ) ? sanitize_key( (string) wp_unslash( $_REQUEST['form'] ) ) : '';
		$field_id    = isset( $_REQUEST['field'] ) ? sanitize_key( (string) wp_unslash( $_REQUEST['field'] ) ) : '';
		$field_value = isset( $_REQUEST['value'] ) ? sanitize_text_field( (string) wp_unslash( $_REQUEST['value'] ) ) : '';
		$tab         = isset( $_REQUEST['tab'] ) ? sanitize_key( (string) wp_unslash( $_REQUEST['tab'] ) ) : 'forms';
		$exclude     = array();

		/**
		 * Exclude form IDs from the generic forms inbox export.
		 *
		 * @param list<string> $exclude Form IDs.
		 * @param string       $tab     Active tab.
		 */
		if ( 'forms' === $tab && '' === $form_id ) {
			$filtered = apply_filters( 'blockforge_form_inbox_exclude_form_ids', $exclude, $tab );
			if ( is_array( $filtered ) ) {
				$exclude = array_values( array_filter( array_map( 'sanitize_key', $filtered ) ) );
			}
		}

		$entry_ids = self::query_entry_ids( $form_id, $field_id, $field_value, $exclude );
		$columns   = array(
			'entry_id' => __( 'Entry ID', 'wiedenroth-technologies-blockforge' ),
			'submitted'=> __( 'Submitted', 'wiedenroth-technologies-blockforge' ),
			'form_id'  => __( 'Form ID', 'wiedenroth-technologies-blockforge' ),
			'subject'  => __( 'Subject', 'wiedenroth-technologies-blockforge' ),
			'email'    => __( 'Email', 'wiedenroth-technologies-blockforge' ),
			'name'     => __( 'Name', 'wiedenroth-technologies-blockforge' ),
		);
		$field_cols = array();

		foreach ( $entry_ids as $entry_id ) {
			$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$id   = sanitize_key( (string) ( $row['id'] ?? '' ) );
				$type = sanitize_key( (string) ( $row['type'] ?? 'text' ) );
				if ( '' === $id || 'heading' === $type || isset( $field_cols[ $id ] ) ) {
					continue;
				}
				$label = trim( wp_strip_all_tags( (string) ( $row['label'] ?? $id ) ) );
				$field_cols[ $id ] = '' !== $label ? $label : $id;
			}
		}

		foreach ( $field_cols as $id => $label ) {
			$columns[ 'field_' . $id ] = $label;
		}

		$filename = 'blockforge-form-entries';
		if ( '' !== $form_id ) {
			$filename .= '-' . $form_id;
		}
		$filename .= '-' . gmdate( 'Ymd-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming download to php://output.
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			wp_die( esc_html__( 'The export could not be started.', 'wiedenroth-technologies-blockforge' ) );
		}

		// UTF-8 BOM for Excel.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- binary BOM streamed to php://output for CSV download.
		fwrite( $out, "\xEF\xBB\xBF" );
		self::csv_put_row( $out, array_values( $columns ) );

		foreach ( $entry_ids as $entry_id ) {
			$post = get_post( $entry_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$values = array_fill_keys( array_keys( $columns ), '' );
			$values['entry_id']  = (string) $entry_id;
			$values['submitted'] = self::format_datetime( (string) $post->post_date );
			$values['form_id']   = (string) get_post_meta( $entry_id, '_wtbf_form_id', true );
			$values['subject']   = (string) get_post_meta( $entry_id, '_wtbf_form_subject', true );
			$values['email'] = (string) get_post_meta( $entry_id, '_wtbf_form_email', true );

			$rows = get_post_meta( $entry_id, '_wtbf_form_fields', true );
			$rows = is_array( $rows ) ? $rows : array();
			$name = self::extract_sender_name( $rows );
			if ( '' === $name ) {
				$name = trim( (string) get_post_meta( $entry_id, '_wtbf_form_name', true ) );
			}
			$values['name'] = $name;

			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$id = sanitize_key( (string) ( $row['id'] ?? '' ) );
				if ( '' === $id || ! isset( $field_cols[ $id ] ) ) {
					continue;
				}
				$values[ 'field_' . $id ] = (string) ( $row['value'] ?? '' );
			}

			$line = array();
			foreach ( array_keys( $columns ) as $key ) {
				$line[] = self::csv_neutralize( (string) ( $values[ $key ] ?? '' ) );
			}
			self::csv_put_row( $out, $line );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $out );
		exit;
	}

	/**
	 * Write one CSV row with semicolon delimiter and RFC-4180 escaping.
	 *
	 * @param resource             $handle Output handle.
	 * @param list<string>         $fields Row values.
	 */
	private static function csv_put_row( $handle, array $fields ): void {
		$escaped = array();
		foreach ( $fields as $field ) {
			$field     = (string) $field;
			$needs_q   = str_contains( $field, ';' ) || str_contains( $field, '"' ) || str_contains( $field, "\n" ) || str_contains( $field, "\r" );
			$field     = str_replace( '"', '""', $field );
			$escaped[] = $needs_q ? '"' . $field . '"' : $field;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CSV download stream to php://output.
		fwrite( $handle, implode( ';', $escaped ) . "\r\n" );
	}

	/**
	 * Neutralize CSV formula injection for spreadsheet apps.
	 */
	private static function csv_neutralize( string $value ): string {
		if ( '' === $value ) {
			return $value;
		}
		$first = $value[0];
		if ( in_array( $first, array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Admin URL for CSV export with current filters.
	 *
	 * @param array<string, scalar> $args Query args (form, field, value, tab).
	 */
	public static function export_url( array $args = array() ): string {
		$args = array_merge(
			array(
				'action' => 'blockforge_export_form_entries',
				'tab'    => 'forms',
			),
			$args
		);

		return wp_nonce_url(
			add_query_arg( $args, admin_url( 'admin-post.php' ) ),
			'blockforge_export_form_entries'
		);
	}
}
