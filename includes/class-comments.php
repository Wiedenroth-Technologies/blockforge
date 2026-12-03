<?php
/**
 * Site-wide comments: master switch and member-only posting.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Comments
 */
class BlockForge_Comments {

	public const OPTION = 'wtbf_comments';

	public const DELETED_META = '_wtbf_comment_deleted';

	/**
	 * Register runtime hooks.
	 */
	public function register(): void {
		self::seed_defaults();
		add_action( 'init', array( $this, 'add_post_type_support' ), 20 );
		add_action( 'init', array( $this, 'maybe_open_existing_posts' ), 30 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_front' ) );
		add_action( 'admin_post_wtbf_delete_own_comment', array( $this, 'handle_delete_own_comment' ) );
		add_filter( 'comments_open', array( $this, 'filter_comments_open' ), 20, 2 );
		add_filter( 'pings_open', array( $this, 'filter_pings_open' ), 20, 2 );
		add_filter( 'pre_option_comment_registration', array( $this, 'filter_comment_registration' ) );
		add_filter( 'pre_option_default_comment_status', array( $this, 'filter_default_comment_status' ) );
		add_filter( 'pre_option_thread_comments', array( $this, 'filter_thread_comments' ) );
		add_filter( 'pre_option_thread_comments_depth', array( $this, 'filter_thread_comments_depth' ) );
		add_filter( 'pre_option_comment_moderation', array( $this, 'filter_comment_moderation' ) );
		add_filter( 'pre_option_close_comments_for_old_posts', array( $this, 'filter_close_for_old' ) );
		add_filter( 'pre_option_close_comments_days_old', array( $this, 'filter_close_days' ) );
		add_filter( 'comment_form_defaults', array( $this, 'comment_form_defaults' ) );
		add_filter( 'render_block_core/comments', array( $this, 'filter_comments_block' ), 10, 2 );
		add_filter( 'render_block_core/post-comments-form', array( $this, 'wrap_comments_form' ), 10, 2 );
		add_filter( 'render_block_core/comment-reply-link', array( $this, 'append_delete_link' ), 10, 2 );
		add_filter( 'get_comment_text', array( $this, 'filter_soft_deleted_text' ), 10, 2 );
		add_filter( 'comment_reply_link', array( $this, 'filter_reply_link_for_deleted' ), 10, 4 );
		add_filter( 'the_comments', array( $this, 'filter_the_comments' ), 10, 2 );
		add_filter( 'rest_comment_query', array( $this, 'filter_rest_comment_query' ) );
		add_filter( 'rest_allow_anonymous_comments', array( $this, 'rest_allow_anonymous' ), 20 );
		add_filter( 'preprocess_comment', array( $this, 'preprocess_comment' ) );
	}

	/**
	 * Open the composer when replying; focus the textarea when expanded.
	 */
	public function enqueue_front(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$on_comments_page = class_exists( 'MemberGate_My_Comments' ) && MemberGate_My_Comments::is_request();
		if ( ! is_singular() && ! $on_comments_page ) {
			return;
		}

		$deps = array();
		if ( is_singular() && comments_open() && (bool) get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
			$deps[] = 'comment-reply';
		}

		$script = <<<'JS'
(function () {
	document.addEventListener("click", function (event) {
		var del = event.target.closest("[data-wtbf-delete-comment]");
		if (!del) return;
		if (!window.confirm("Kommentar wirklich löschen?")) {
			event.preventDefault();
		}
	});
	function composer() {
		return document.querySelector(".ecg-comment-composer");
	}
	function setReplyState(active, name) {
		var el = composer();
		if (!el) return;
		var label = el.querySelector(".ecg-comment-composer__label");
		var hint = el.querySelector(".ecg-comment-composer__hint");
		if (!label) return;
		if (!label.dataset.default) {
			label.dataset.default = label.textContent || "";
		}
		if (hint && !hint.dataset.default) {
			hint.dataset.default = hint.textContent || "";
		}
		if (active) {
			label.textContent = name
				? "Antwort an " + name
				: "Antwort schreiben";
			if (hint) {
				hint.hidden = true;
			}
			return;
		}
		label.textContent = label.dataset.default;
		if (hint) {
			hint.hidden = false;
			hint.textContent = hint.dataset.default;
		}
	}
	function openComposer(replyName) {
		var el = composer();
		if (!el) return;
		el.open = true;
		setReplyState(!!replyName || !!document.getElementById("cancel-comment-reply-link"), replyName || "");
		var field = el.querySelector("#comment");
		if (field) {
			window.setTimeout(function () { field.focus(); }, 0);
		}
	}
	document.addEventListener("click", function (event) {
		var reply = event.target.closest(".comment-reply-link");
		if (reply) {
			var name = "";
			var row = reply.closest(".comment, .wp-block-comment");
			if (row) {
				var author = row.querySelector(".wp-block-comment-author-name, .ecg-comment__author");
				if (author) {
					name = (author.textContent || "").trim();
				}
			}
			openComposer(name);
			return;
		}
		if (event.target.closest("#cancel-comment-reply-link")) {
			setReplyState(false);
		}
	});
	document.addEventListener("toggle", function (event) {
		var el = event.target;
		if (!(el instanceof HTMLDetailsElement) || !el.classList.contains("ecg-comment-composer") || !el.open) {
			return;
		}
		var field = el.querySelector("#comment");
		if (field) {
			field.focus();
		}
	}, true);
})();
JS;

		wp_register_script( 'blockforge-comments', false, $deps, BLOCKFORGE_VERSION, true );
		wp_enqueue_script( 'blockforge-comments' );
		wp_add_inline_script( 'blockforge-comments', $script );
	}

	/**
	 * @return array{
	 *   enabled:bool,
	 *   logged_in_only:bool,
	 *   guest_visibility:string,
	 *   post:bool,
	 *   esc_article:bool,
	 *   threading:bool,
	 *   moderation:bool,
	 *   close_after_days:int,
	 *   author_delete_minutes:int
	 * }
	 */
	public static function defaults(): array {
		return array(
			'enabled'               => true,
			'logged_in_only'        => true,
			'guest_visibility'      => 'comments_and_notice',
			'post'                  => true,
			'esc_article'           => true,
			'threading'             => true,
			'moderation'            => false,
			'close_after_days'      => 0,
			'author_delete_minutes' => 30,
		);
	}

	/**
	 * Allowed guest visibility modes.
	 *
	 * @return array<string, string>
	 */
	public static function guest_visibility_choices(): array {
		return array(
			'members'             => __( 'Komplett nur für Eingeloggte sichtbar', 'wiedenroth-technologies-blockforge' ),
			'comments_and_notice' => __( 'Kommentare sichtbar plus Hinweis und Login-Link', 'wiedenroth-technologies-blockforge' ),
			'notice_only'         => __( 'Nur Hinweis und Login-Link (ohne Kommentarliste)', 'wiedenroth-technologies-blockforge' ),
		);
	}

	/**
	 * @return array{
	 *   enabled:bool,
	 *   logged_in_only:bool,
	 *   guest_visibility:string,
	 *   post:bool,
	 *   esc_article:bool,
	 *   threading:bool,
	 *   moderation:bool,
	 *   close_after_days:int,
	 *   author_delete_minutes:int
	 * }
	 */
	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = wp_parse_args( $stored, self::defaults() );

		$merged['enabled']               = ! empty( $merged['enabled'] );
		$merged['logged_in_only']        = ! empty( $merged['logged_in_only'] );
		$merged['post']                  = ! empty( $merged['post'] );
		$merged['esc_article']           = ! empty( $merged['esc_article'] );
		$merged['threading']             = ! empty( $merged['threading'] );
		$merged['moderation']            = ! empty( $merged['moderation'] );
		$merged['close_after_days']      = max( 0, min( 3650, (int) $merged['close_after_days'] ) );
		$merged['author_delete_minutes'] = max( 0, min( 10080, (int) $merged['author_delete_minutes'] ) );

		$visibility = (string) ( $merged['guest_visibility'] ?? 'comments_and_notice' );
		if ( ! array_key_exists( $visibility, self::guest_visibility_choices() ) ) {
			$visibility = 'comments_and_notice';
		}
		$merged['guest_visibility'] = $visibility;

		return $merged;
	}

	/**
	 * What guests see under posts.
	 */
	public static function guest_visibility(): string {
		return self::settings()['guest_visibility'];
	}

	/**
	 * Whether the current viewer may see the comment list.
	 */
	public static function viewer_sees_comments(): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}
		if ( is_user_logged_in() ) {
			return true;
		}

		return 'comments_and_notice' === self::guest_visibility();
	}

	/**
	 * Whether guests should see the members-only notice (when writing is members-only).
	 */
	public static function viewer_sees_guest_notice(): bool {
		if ( ! self::is_enabled() || is_user_logged_in() ) {
			return false;
		}
		if ( ! self::settings()['logged_in_only'] ) {
			return false;
		}

		$mode = self::guest_visibility();

		return 'comments_and_notice' === $mode || 'notice_only' === $mode;
	}

	/**
	 * Whether comments are globally on.
	 */
	public static function is_enabled(): bool {
		return self::settings()['enabled'];
	}

	/**
	 * Post types that may receive comments.
	 *
	 * @return array<int, string>
	 */
	public static function allowed_post_types(): array {
		$settings = self::settings();
		$types    = array();

		if ( ! empty( $settings['post'] ) ) {
			$types[] = 'post';
		}
		if ( ! empty( $settings['esc_article'] ) && post_type_exists( 'esc_article' ) ) {
			$types[] = 'esc_article';
		}

		/**
		 * Filter post types that BlockForge comments apply to.
		 *
		 * @param array<int, string> $types Post type slugs.
		 */
		$filtered = apply_filters( 'blockforge_comment_post_types', $types );

		return is_array( $filtered ) ? array_values( array_filter( array_map( 'sanitize_key', $filtered ) ) ) : $types;
	}

	/**
	 * Whether a post type is in scope.
	 */
	public static function post_type_allowed( string $post_type ): bool {
		return in_array( $post_type, self::allowed_post_types(), true );
	}

	/**
	 * Seed option on activation.
	 */
	public static function seed_defaults(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Sanitize settings from the admin form.
	 *
	 * @param mixed $input Raw input.
	 * @return array{
	 *   enabled:bool,
	 *   logged_in_only:bool,
	 *   guest_visibility:string,
	 *   post:bool,
	 *   esc_article:bool,
	 *   threading:bool,
	 *   moderation:bool,
	 *   close_after_days:int,
	 *   author_delete_minutes:int
	 * }
	 */
	public static function sanitize( mixed $input ): array {
		if ( ! BlockForge_Admin::can_save() ) {
			return self::settings();
		}

		$data     = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$visibility = sanitize_key( (string) ( $data['guest_visibility'] ?? $defaults['guest_visibility'] ) );
		if ( ! array_key_exists( $visibility, self::guest_visibility_choices() ) ) {
			$visibility = $defaults['guest_visibility'];
		}

		$out = array(
			'enabled'               => ! empty( $data['enabled'] ),
			'logged_in_only'        => ! empty( $data['logged_in_only'] ),
			'guest_visibility'      => $visibility,
			'post'                  => ! empty( $data['post'] ),
			'esc_article'           => ! empty( $data['esc_article'] ),
			'threading'             => ! empty( $data['threading'] ),
			'moderation'            => ! empty( $data['moderation'] ),
			'close_after_days'      => max( 0, min( 3650, isset( $data['close_after_days'] ) ? (int) $data['close_after_days'] : $defaults['close_after_days'] ) ),
			'author_delete_minutes' => max( 0, min( 10080, isset( $data['author_delete_minutes'] ) ? (int) $data['author_delete_minutes'] : $defaults['author_delete_minutes'] ) ),
		);

		if ( $out['enabled'] ) {
			self::open_comments_on_allowed_posts( $out );
		}

		return $out;
	}

	/**
	 * Add comments support to allowed post types while the feature is on.
	 */
	public function add_post_type_support(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		foreach ( self::allowed_post_types() as $post_type ) {
			add_post_type_support( $post_type, 'comments' );
		}
	}

	/**
	 * One-time: open comments on existing posts of allowed types.
	 */
	public function maybe_open_existing_posts(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$rev = (int) get_option( 'wtbf_comments_open_rev', 0 );
		if ( $rev >= 1 ) {
			return;
		}

		self::open_comments_on_allowed_posts( self::settings() );
		update_option( 'wtbf_comments_open_rev', 1, false );
	}

	/**
	 * Set comment_status=open for published (and draft) posts of the enabled types.
	 *
	 * @param array<string, mixed> $settings Settings snapshot.
	 */
	public static function open_comments_on_allowed_posts( array $settings ): void {
		global $wpdb;

		$types = array();
		if ( ! empty( $settings['post'] ) ) {
			$types[] = 'post';
		}
		if ( ! empty( $settings['esc_article'] ) ) {
			$types[] = 'esc_article';
		}
		if ( array() === $types ) {
			return;
		}

		$placeholders = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} SET comment_status = 'open' WHERE post_type IN ($placeholders) AND post_status IN ('publish','future','draft','pending','private') AND comment_status <> 'open'",
				...$types
			)
		);
	}

	/**
	 * Close comments when the feature is off or the post type is out of scope.
	 *
	 * @param bool $open    Current value.
	 * @param int  $post_id Post ID.
	 */
	public function filter_comments_open( bool $open, int $post_id ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		if ( ! self::post_type_allowed( $post->post_type ) ) {
			return false;
		}

		return $open;
	}

	/**
	 * Keep trackbacks off with this feature.
	 *
	 * @param bool $open    Current value.
	 * @param int  $post_id Post ID.
	 */
	public function filter_pings_open( bool $open, int $post_id ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return false;
	}

	/**
	 * Force login-only comments when configured.
	 *
	 * @return int|false
	 */
	public function filter_comment_registration(): int|false {
		if ( ! self::is_enabled() ) {
			return false;
		}

		return self::settings()['logged_in_only'] ? 1 : 0;
	}

	/**
	 * Default open/closed for new posts.
	 *
	 * @return string|false
	 */
	public function filter_default_comment_status(): string|false {
		if ( ! self::is_enabled() ) {
			return 'closed';
		}

		return 'open';
	}

	/**
	 * @return int|false
	 */
	public function filter_thread_comments(): int|false {
		if ( ! self::is_enabled() ) {
			return false;
		}

		return self::settings()['threading'] ? 1 : 0;
	}

	/**
	 * Nested reply depth while threading is on.
	 *
	 * @return int|false
	 */
	public function filter_thread_comments_depth(): int|false {
		if ( ! self::is_enabled() || ! self::settings()['threading'] ) {
			return false;
		}

		return 5;
	}

	/**
	 * @return int|false
	 */
	public function filter_comment_moderation(): int|false {
		if ( ! self::is_enabled() ) {
			return false;
		}

		return self::settings()['moderation'] ? 1 : 0;
	}

	/**
	 * @return int|false
	 */
	public function filter_close_for_old(): int|false {
		if ( ! self::is_enabled() ) {
			return false;
		}

		return self::settings()['close_after_days'] > 0 ? 1 : 0;
	}

	/**
	 * @return int|false
	 */
	public function filter_close_days(): int|false {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$days = self::settings()['close_after_days'];

		return $days > 0 ? $days : 0;
	}

	/**
	 * Compact form copy; MemberGate login when available.
	 *
	 * @param array<string, mixed> $defaults Form defaults.
	 * @return array<string, mixed>
	 */
	public function comment_form_defaults( array $defaults ): array {
		if ( ! self::is_enabled() ) {
			return $defaults;
		}

		$user     = wp_get_current_user();
		$account  = self::account_url();
		$logout   = wp_logout_url( get_permalink() ?: home_url( '/' ) );
		$login    = self::login_url( get_permalink() ?: '' );

		$defaults['title_reply']          = '';
		$defaults['title_reply_to']       = __( 'Antwort an %s', 'wiedenroth-technologies-blockforge' );
		$defaults['title_reply_before']   = '<h3 id="reply-title" class="comment-reply-title ecg-comment-composer__reply-title">';
		$defaults['title_reply_after']    = '</h3>';
		$defaults['cancel_reply_before']  = ' <small class="ecg-comment-composer__cancel">';
		$defaults['cancel_reply_after']   = '</small>';
		$defaults['cancel_reply_link']    = __( 'Abbrechen', 'wiedenroth-technologies-blockforge' );
		$defaults['label_submit']         = __( 'Senden', 'wiedenroth-technologies-blockforge' );
		$defaults['comment_notes_before'] = '';
		$defaults['comment_notes_after']  = '';
		$defaults['submit_button']        = '<input name="%1$s" type="submit" id="%2$s" class="%3$s" value="%4$s" />';
		$defaults['submit_field']         = '<p class="form-submit ecg-comment-composer__submit">%1$s %2$s</p>';
		$defaults['comment_field']        = sprintf(
			'<p class="comment-form-comment ecg-comment-composer__field"><label class="screen-reader-text" for="comment">%1$s</label><textarea id="comment" name="comment" cols="45" rows="3" maxlength="65525" required placeholder="%2$s"></textarea></p>',
			esc_html__( 'Kommentar', 'wiedenroth-technologies-blockforge' ),
			esc_attr__( 'Dein Kommentar …', 'wiedenroth-technologies-blockforge' )
		);

		if ( $user instanceof WP_User && $user->ID > 0 ) {
			$defaults['logged_in_as'] = sprintf(
				'<p class="logged-in-as ecg-comment-composer__meta">%s <a href="%s">%s</a> · <a href="%s">%s</a></p>',
				esc_html(
					sprintf(
						/* translators: %s: display name */
						__( 'Als %s', 'wiedenroth-technologies-blockforge' ),
						$user->display_name
					)
				),
				esc_url( $account ),
				esc_html__( 'Profil', 'wiedenroth-technologies-blockforge' ),
				esc_url( $logout ),
				esc_html__( 'Abmelden', 'wiedenroth-technologies-blockforge' )
			);
		}

		if ( self::settings()['logged_in_only'] ) {
			$defaults['must_log_in'] = self::guest_notice_inner_html();
		}

		return $defaults;
	}

	/**
	 * Hide or replace the comments block for guests.
	 *
	 * @param string               $block_content Rendered HTML.
	 * @param array<string, mixed> $block         Parsed block.
	 */
	public function filter_comments_block( string $block_content, array $block ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! self::is_enabled() || is_user_logged_in() ) {
			return $block_content;
		}

		$mode = self::guest_visibility();
		if ( 'members' === $mode ) {
			return '';
		}
		if ( 'notice_only' === $mode ) {
			return self::guest_notice_section_html();
		}

		return $block_content;
	}

	/**
	 * Empty public frontend comment lists for guests when the list is hidden.
	 *
	 * @param array<int, WP_Comment> $comments Comments.
	 * @param WP_Comment_Query       $query    Query.
	 * @return array<int, WP_Comment>
	 */
	public function filter_the_comments( array $comments, $query ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( self::viewer_sees_comments() ) {
			return $comments;
		}
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $comments;
		}
		if ( ! is_singular() ) {
			return $comments;
		}

		return array();
	}

	/**
	 * Block REST comment listing for guests when comments are hidden.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public function filter_rest_comment_query( array $args ): array {
		if ( self::viewer_sees_comments() ) {
			return $args;
		}

		$args['comment__in'] = array( 0 );

		return $args;
	}

	/**
	 * Guest notice markup (used as must-log-in fallback).
	 */
	public static function guest_notice_inner_html(): string {
		return self::guest_notice_card_html();
	}

	/**
	 * Compact login CTA for guests (matches comment composer look).
	 */
	public static function guest_notice_card_html(): string {
		$login = self::login_url( get_permalink() ?: '' );
		$icon = '<svg class="ecg-comment-guest-notice__glyph" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';

		return '<div class="ecg-comment-guest-notice">' .
			'<span class="ecg-comment-guest-notice__icon" aria-hidden="true">' . $icon . '</span>' .
			'<div class="ecg-comment-guest-notice__text">' .
			'<p class="ecg-comment-guest-notice__title"><strong>' . esc_html__( 'Mitdiskutieren', 'wiedenroth-technologies-blockforge' ) . '</strong></p>' .
			'<p class="ecg-comment-guest-notice__copy">' . esc_html__( 'Kommentieren können nur Mitglieder.', 'wiedenroth-technologies-blockforge' ) . '</p>' .
			'</div>' .
			'<a class="ecg-comment-guest-notice__cta wp-element-button" href="' . esc_url( $login ) . '">' .
			esc_html__( 'Anmelden', 'wiedenroth-technologies-blockforge' ) .
			'</a>' .
			'</div>';
	}

	/**
	 * Full comments shell with only the guest notice (no list).
	 */
	public static function guest_notice_section_html(): string {
		return '<div class="wp-block-comments ecg-comments">' .
			'<h2 class="wp-block-heading ecg-comments__title">' . esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ) . '</h2>' .
			self::guest_notice_card_html() .
			'</div>';
	}

	/**
	 * Wrap the comments form in a compact expandable card.
	 *
	 * @param string               $block_content Rendered HTML.
	 * @param array<string, mixed> $block         Parsed block.
	 */
	public function wrap_comments_form( string $block_content, array $block ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! self::is_enabled() ) {
			return $block_content;
		}

		if ( ! is_user_logged_in() && self::viewer_sees_guest_notice() ) {
			return self::guest_notice_card_html();
		}

		if ( '' === trim( $block_content ) ) {
			return $block_content;
		}

		$open = ! empty( $_GET['replytocom'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user = wp_get_current_user();
		$hint = '';

		if ( $user instanceof WP_User && $user->ID > 0 ) {
			$hint = sprintf(
				/* translators: %s: display name */
				__( 'als %s', 'wiedenroth-technologies-blockforge' ),
				$user->display_name
			);
		}

		$summary_label = __( 'Kommentar schreiben', 'wiedenroth-technologies-blockforge' );

		ob_start();
		?>
		<details class="ecg-comment-composer"<?php echo $open ? ' open' : ''; ?>>
			<summary class="ecg-comment-composer__summary">
				<span class="ecg-comment-composer__summary-text">
					<span class="ecg-comment-composer__label"><?php echo esc_html( $summary_label ); ?></span>
					<?php if ( '' !== $hint ) : ?>
						<span class="ecg-comment-composer__hint"><?php echo esc_html( $hint ); ?></span>
					<?php endif; ?>
				</span>
				<span class="ecg-comment-composer__chevron" aria-hidden="true"></span>
			</summary>
			<div class="ecg-comment-composer__body">
				<?php echo $block_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block HTML. ?>
			</div>
		</details>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Account URL, MemberGate when available.
	 */
	public static function account_url(): string {
		if ( class_exists( 'MemberGate_Options' ) && method_exists( 'MemberGate_Options', 'account_url' ) ) {
			return (string) MemberGate_Options::account_url();
		}

		return get_edit_profile_url();
	}

	/**
	 * Block anonymous REST comments when login-only is on.
	 *
	 * @param bool $allow Current value.
	 */
	public function rest_allow_anonymous( bool $allow ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		if ( self::settings()['logged_in_only'] ) {
			return false;
		}

		return $allow;
	}

	/**
	 * Hard-stop guest comments when login-only is required.
	 *
	 * @param array<string, mixed> $commentdata Comment data.
	 * @return array<string, mixed>
	 */
	public function preprocess_comment( array $commentdata ): array {
		if ( ! self::is_enabled() ) {
			wp_die(
				esc_html__( 'Kommentare sind derzeit deaktiviert.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		$post_id = isset( $commentdata['comment_post_ID'] ) ? (int) $commentdata['comment_post_ID'] : 0;
		$post    = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! self::post_type_allowed( $post->post_type ) ) {
			wp_die(
				esc_html__( 'Zu diesem Beitrag sind keine Kommentare möglich.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		if ( self::settings()['logged_in_only'] && ! is_user_logged_in() ) {
			wp_die(
				esc_html__( 'Bitte melden Sie sich an, um zu kommentieren.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		return $commentdata;
	}

	/**
	 * Login URL, MemberGate when available.
	 */
	public static function login_url( string $redirect = '' ): string {
		if ( class_exists( 'MemberGate_Options' ) && method_exists( 'MemberGate_Options', 'login_url' ) ) {
			return (string) MemberGate_Options::login_url( $redirect );
		}

		return wp_login_url( $redirect );
	}

	/**
	 * Minutes authors may delete their own comments (0 = off).
	 */
	public static function author_delete_minutes(): int {
		return (int) self::settings()['author_delete_minutes'];
	}

	/**
	 * Whether a comment was soft-deleted by its author.
	 */
	public static function is_soft_deleted( WP_Comment|int $comment ): bool {
		$comment = get_comment( $comment );
		if ( ! $comment instanceof WP_Comment ) {
			return false;
		}

		return (int) get_comment_meta( (int) $comment->comment_ID, self::DELETED_META, true ) > 0;
	}

	/**
	 * Whether the current user may delete this comment.
	 */
	public static function user_can_delete( WP_Comment|int $comment ): bool {
		if ( ! self::is_enabled() || self::author_delete_minutes() < 1 || ! is_user_logged_in() ) {
			return false;
		}

		$comment = get_comment( $comment );
		if ( ! $comment instanceof WP_Comment ) {
			return false;
		}

		if ( self::is_soft_deleted( $comment ) ) {
			return false;
		}

		$user_id = (int) get_current_user_id();
		if ( $user_id < 1 || (int) $comment->user_id !== $user_id ) {
			return false;
		}

		$created = strtotime( (string) $comment->comment_date_gmt . ' GMT' );
		if ( ! is_int( $created ) || $created < 1 ) {
			return false;
		}

		$deadline = $created + ( self::author_delete_minutes() * MINUTE_IN_SECONDS );

		return time() <= $deadline;
	}

	/**
	 * Approved child replies under a comment.
	 */
	public static function has_replies( WP_Comment|int $comment ): bool {
		$comment = get_comment( $comment );
		if ( ! $comment instanceof WP_Comment ) {
			return false;
		}

		$count = (int) get_comments(
			array(
				'parent' => (int) $comment->comment_ID,
				'status' => 'approve',
				'count'  => true,
			)
		);

		return $count > 0;
	}

	/**
	 * HTML for the author delete control.
	 */
	public static function delete_control_html( WP_Comment|int $comment ): string {
		$comment = get_comment( $comment );
		if ( ! $comment instanceof WP_Comment || ! self::user_can_delete( $comment ) ) {
			return '';
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'wtbf_delete_own_comment',
					'comment_id' => (int) $comment->comment_ID,
				),
				admin_url( 'admin-post.php' )
			),
			'wtbf_delete_own_comment_' . (int) $comment->comment_ID
		);

		return sprintf(
			'<div class="ecg-comment-delete has-small-font-size"><a class="ecg-comment-delete__link" href="%1$s" data-wtbf-delete-comment="%2$d">%3$s</a></div>',
			esc_url( $url ),
			(int) $comment->comment_ID,
			esc_html__( 'Löschen', 'wiedenroth-technologies-blockforge' )
		);
	}

	/**
	 * Append delete control next to the reply link.
	 *
	 * @param string               $block_content Rendered HTML.
	 * @param array<string, mixed> $block         Parsed block.
	 */
	public function append_delete_link( string $block_content, array $block ): string {
		if ( ! self::is_enabled() ) {
			return $block_content;
		}

		$comment_id = 0;
		if ( isset( $block['context']['commentId'] ) ) {
			$comment_id = (int) $block['context']['commentId'];
		}
		if ( $comment_id < 1 ) {
			$comment_id = (int) get_comment_ID();
		}

		$control = self::delete_control_html( $comment_id );
		if ( '' === $control ) {
			return $block_content;
		}

		return $block_content . $control;
	}

	/**
	 * Soft-deleted comments show a placeholder instead of the original text.
	 *
	 * @param string          $text    Comment text.
	 * @param WP_Comment|null $comment Comment.
	 */
	public function filter_soft_deleted_text( string $text, $comment = null ): string {
		if ( ! $comment instanceof WP_Comment || ! self::is_soft_deleted( $comment ) ) {
			return $text;
		}

		return '<em class="ecg-comment-deleted">' . esc_html__( 'Dieser Kommentar wurde gelöscht.', 'wiedenroth-technologies-blockforge' ) . '</em>';
	}

	/**
	 * No replies to soft-deleted comments.
	 *
	 * @param string     $link    Reply link HTML.
	 * @param array      $args    Args.
	 * @param WP_Comment $comment Comment.
	 * @param WP_Post    $post    Post.
	 */
	public function filter_reply_link_for_deleted( string $link, array $args, $comment, $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( $comment instanceof WP_Comment && self::is_soft_deleted( $comment ) ) {
			return '';
		}

		return $link;
	}

	/**
	 * Delete or soft-delete the author's own comment within the time window.
	 */
	public function handle_delete_own_comment(): void {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( self::login_url( wp_get_referer() ?: home_url( '/' ) ) );
			exit;
		}

		$comment_id = isset( $_GET['comment_id'] ) ? (int) $_GET['comment_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $comment_id < 1 || ! wp_verify_nonce( $nonce, 'wtbf_delete_own_comment_' . $comment_id ) ) {
			wp_die(
				esc_html__( 'Sicherheitsprüfung fehlgeschlagen.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		$comment = get_comment( $comment_id );
		if ( ! $comment instanceof WP_Comment || ! self::user_can_delete( $comment ) ) {
			wp_die(
				esc_html__( 'Dieser Kommentar kann nicht mehr gelöscht werden.', 'wiedenroth-technologies-blockforge' ),
				esc_html__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				array( 'response' => 403 )
			);
		}

		$post_id = (int) $comment->comment_post_ID;
		$redirect = wp_get_referer();
		if ( ! is_string( $redirect ) || '' === $redirect ) {
			$redirect = get_permalink( $post_id );
		}
		if ( ! is_string( $redirect ) || '' === $redirect ) {
			$redirect = home_url( '/' );
		}

		if ( self::has_replies( $comment ) ) {
			update_comment_meta( $comment_id, self::DELETED_META, time() );
			wp_update_comment(
				array(
					'comment_ID'      => $comment_id,
					'comment_content' => '',
				)
			);
		} else {
			wp_delete_comment( $comment_id, true );
		}

		wp_safe_redirect( $redirect );
		exit;
	}
}
