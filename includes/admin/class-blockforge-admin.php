<?php
/**
 * Admin menu and Settings API.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Admin
 */
class BlockForge_Admin {

	/**
	 * Shared UI helper.
	 *
	 * @var BlockForge_Admin_Ui
	 */
	private BlockForge_Admin_Ui $ui;

	/**
	 * @param BlockForge_Admin_Ui $ui UI helper.
	 */
	public function __construct( BlockForge_Admin_Ui $ui ) {
		$this->ui = $ui;
	}

	/**
	 * Info-only dashboard, enabled exclusively via wp-config.php:
	 * define( 'BLOCKFORGE_LIGHT', true );
	 */
	public static function is_light_mode(): bool {
		return defined( 'BLOCKFORGE_LIGHT' ) && BLOCKFORGE_LIGHT;
	}

	/**
	 * Whether the current user may persist BlockForge settings.
	 */
	public static function can_save(): bool {
		return current_user_can( 'manage_options' ) && ! self::is_light_mode();
	}

	/**
	 * Admin tabs in sidebar and page order (slug => label).
	 *
	 * @param bool|null $light_mode Light dashboard; null uses current mode.
	 * @return array<string, string>
	 */
	public function get_tabs( ?bool $light_mode = null ): array {
		if ( null === $light_mode ) {
			$light_mode = self::is_light_mode();
		}

		$tabs = array(
			'blocks' => __( 'Blocks', 'wiedenroth-technologies-blockforge' ),
		);

		if ( ! $light_mode ) {
			$tabs['core'] = __( 'WordPress blocks', 'wiedenroth-technologies-blockforge' );
		}

		$tabs['content']  = __( 'Content', 'wiedenroth-technologies-blockforge' );
		$tabs['comments'] = __( 'Comments', 'wiedenroth-technologies-blockforge' );
		$tabs['images']   = __( 'Images', 'wiedenroth-technologies-blockforge' );
		$tabs['mail']     = __( 'Email', 'wiedenroth-technologies-blockforge' );
		$tabs['forms']    = __( 'Forms', 'wiedenroth-technologies-blockforge' );

		/**
		 * Extra or modified BlockForge admin tabs (slug => label).
		 *
		 * @param array<string, string> $tabs       Tabs.
		 * @param bool                  $light_mode Light dashboard.
		 */
		$tabs = apply_filters( 'blockforge_admin_tabs', $tabs, $light_mode );
		if ( ! is_array( $tabs ) ) {
			return array();
		}

		$form_count = BlockForge_Form_Submissions::published_count();
		/**
		 * Adjust the generic forms-tab badge count (e.g. exclude membership).
		 *
		 * @param int $form_count Published count.
		 */
		$form_count = (int) apply_filters( 'blockforge_admin_forms_badge_count', $form_count );
		if ( $form_count > 0 && isset( $tabs['forms'] ) ) {
			$tabs['forms'] = __( 'Forms', 'wiedenroth-technologies-blockforge' ) . ' (' . (string) $form_count . ')';
		}

		return $tabs;
	}

	/**
	 * Add top-level menu and one submenu per tab (same labels as the tab bar).
	 */
	public function add_menu(): void {
		BlockForge_Admin_Ui::ensure_menu_separator();

		$hook = add_menu_page(
			'BlockForge',
			'BlockForge',
			'manage_options',
			BLOCKFORGE_SLUG,
			array( $this, 'render_page' ),
			$this->menu_icon(),
			BlockForge_Admin_Ui::MENU_POSITION
		);
		BlockForge_Admin_Ui::register_page_hook( $hook );

		$tabs = $this->get_tabs();
		if ( array() === $tabs ) {
			return;
		}

		$first_slug  = (string) array_key_first( $tabs );
		$first_label = (string) $tabs[ $first_slug ];

		/*
		 * Register the parent slug as the first submenu with the first tab label.
		 * Otherwise the first add_submenu_page() with a different slug copies the
		 * parent menu title ("BlockForge") into $submenu automatically.
		 */
		$first_hook = add_submenu_page(
			BLOCKFORGE_SLUG,
			$first_label,
			$first_label,
			'manage_options',
			BLOCKFORGE_SLUG,
			array( $this, 'render_page' )
		);
		BlockForge_Admin_Ui::register_page_hook( $first_hook );

		foreach ( $tabs as $slug => $label ) {
			if ( $slug === $first_slug ) {
				continue;
			}

			$sub_hook = add_submenu_page(
				BLOCKFORGE_SLUG,
				$label,
				$label,
				'manage_options',
				BLOCKFORGE_SLUG . '&tab=' . $slug,
				array( $this, 'render_page' )
			);
			BlockForge_Admin_Ui::register_page_hook( $sub_hook );
		}

		$this->rename_parent_submenu_label();
	}

	/**
	 * Ensure the parent-slug submenu uses the first tab label (e.g. Bausteine).
	 * Matches by menu slug (index 2). Also hooked late on admin_menu (999).
	 */
	public function rename_parent_submenu_label(): void {
		global $submenu;

		if ( ! isset( $submenu[ BLOCKFORGE_SLUG ] ) || ! is_array( $submenu[ BLOCKFORGE_SLUG ] ) ) {
			return;
		}

		$tabs = $this->get_tabs();
		if ( array() === $tabs ) {
			return;
		}

		$label = (string) reset( $tabs );

		foreach ( $submenu[ BLOCKFORGE_SLUG ] as $index => $item ) {
			if ( ! is_array( $item ) || ! isset( $item[2] ) ) {
				continue;
			}
			if ( BLOCKFORGE_SLUG !== (string) $item[2] ) {
				continue;
			}
			$submenu[ BLOCKFORGE_SLUG ][ $index ][0] = $label;
			if ( isset( $submenu[ BLOCKFORGE_SLUG ][ $index ][3] ) ) {
				$submenu[ BLOCKFORGE_SLUG ][ $index ][3] = $label;
			}
			break;
		}
	}

	/**
	 * Highlight the matching sidebar submenu for the active tab.
	 *
	 * @param string|null $submenu_file Current submenu file.
	 * @return string|null
	 */
	public function filter_submenu_file( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';
		if ( BLOCKFORGE_SLUG !== $page ) {
			return $submenu_file;
		}

		$tabs = $this->get_tabs();
		if ( array() === $tabs ) {
			return $submenu_file;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab        = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : '';
		$first_slug = (string) array_key_first( $tabs );

		if ( '' === $tab || $tab === $first_slug || ! isset( $tabs[ $tab ] ) ) {
			return BLOCKFORGE_SLUG;
		}

		return BLOCKFORGE_SLUG . '&tab=' . $tab;
	}

	/**
	 * Base64 menu icon from the BlockForge mark.
	 */
	private function menu_icon(): string {
		$path = BLOCKFORGE_PLUGIN_DIR . 'assets/images/icon-menu.svg';
		if ( ! is_readable( $path ) ) {
			return 'dashicons-block-default';
		}

		$svg = file_get_contents( $path );
		if ( ! is_string( $svg ) || '' === $svg ) {
			return 'dashicons-block-default';
		}

		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Register settings. Saving is blocked in light mode inside sanitize.
	 */
	public function register_settings(): void {
		register_setting(
			'blockforge_blocks_group',
			BLOCKFORGE_OPTION_BLOCKS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BlockForge_Options', 'sanitize_enabled_blocks' ),
				'default'           => BlockForge_Options::default_enabled_blocks(),
				'show_in_rest'      => false,
			)
		);

		register_setting(
			'blockforge_images_group',
			BLOCKFORGE_OPTION_IMAGES,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BlockForge_Options', 'sanitize_image_settings' ),
				'default'           => BlockForge_Options::default_image_settings(),
				'show_in_rest'      => false,
			)
		);

		register_setting(
			'blockforge_content_group',
			BLOCKFORGE_OPTION_CONTENT,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BlockForge_Options', 'sanitize_content_settings' ),
				'default'           => BlockForge_Options::default_content_settings(),
				'show_in_rest'      => false,
			)
		);

		register_setting(
			'blockforge_core_group',
			BLOCKFORGE_OPTION_HIDDEN_CORE,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BlockForge_Options', 'sanitize_hidden_core_blocks' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);

		register_setting(
			'blockforge_comments_group',
			BlockForge_Comments::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BlockForge_Comments', 'sanitize' ),
				'default'           => BlockForge_Comments::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Field row with toggle.
	 *
	 * @param BlockForge_Admin_Ui $ui           UI helper.
	 * @param string      $name         Input name.
	 * @param bool        $checked      Current value.
	 * @param string      $label        Field label.
	 * @param string      $toggle_label Toggle text.
	 * @param string      $help         Optional help.
	 */
	public static function field_toggle( BlockForge_Admin_Ui $ui, string $name, bool $checked, string $label, string $toggle_label, string $help = '' ): void {
		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html( $label ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		printf(
			'<input type="hidden" name="%s" value="0" />',
			esc_attr( $name )
		);
		$ui->toggle( $name, $checked, $toggle_label, 'blockforge-' . sanitize_key( $name ) );
		if ( '' !== $help ) {
			$ui->help( $help );
		}
		echo '</div></div>';
	}

	/**
	 * Field row with number input.
	 *
	 * @param BlockForge_Admin_Ui $ui    UI helper.
	 * @param string      $name  Input name.
	 * @param int         $value Current value.
	 * @param string      $label Label.
	 * @param string      $help  Help text.
	 * @param int         $min   Min.
	 * @param int         $max   Max.
	 */
	public static function field_number( BlockForge_Admin_Ui $ui, string $name, int $value, string $label, string $help, int $min, int $max ): void {
		$id = 'blockforge-' . sanitize_key( $name );

		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<label class="' . esc_attr( $ui->cls( 'field__label' ) ) . '" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		printf(
			'<input type="number" class="%1$s" id="%2$s" name="%3$s" value="%4$s" min="%5$s" max="%6$s" />',
			esc_attr( $ui->cls( 'input', 'narrow' ) ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $value ),
			esc_attr( (string) $min ),
			esc_attr( (string) $max )
		);
		if ( '' !== $help ) {
			$ui->help( $help );
		}
		echo '</div></div>';
	}

	/**
	 * Enqueue assets only on this plugin screen.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! BlockForge_Admin_Ui::is_registered_page_hook( $hook ) ) {
			return;
		}

		$this->ui->enqueue();
		$this->ui->enqueue_extra_css( BLOCKFORGE_PLUGIN_DIR . 'assets/css/blockforge-admin.css' );
		wp_enqueue_style( 'dashicons' );
	}

	/**
	 * Plugin action links.
	 *
	 * @param array<int, string> $links Links.
	 * @return array<int, string>
	 */
	public function action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=' . BLOCKFORGE_SLUG );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wiedenroth-technologies-blockforge' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Wiedenroth-Footer im WordPress-#wpfooter.
	 */
	public function render_wp_footer_brand(): void {
		if ( ! $this->ui->is_own_screen() ) {
			return;
		}

		$product_url = 'https://wiedenroth.tech';
		$impressum   = 'https://wiedenroth.tech/impressum';
		$datenschutz = 'https://wiedenroth.tech/datenschutz';
		$brand_img   = '';

		$avif = BLOCKFORGE_PLUGIN_DIR . 'assets/images/wiedenroth-technologies.avif';
		$png  = BLOCKFORGE_PLUGIN_DIR . 'assets/images/wiedenroth-technologies.png';

		if ( is_readable( $avif ) ) {
			$brand_img = BLOCKFORGE_PLUGIN_URL . 'assets/images/wiedenroth-technologies.avif';
		} elseif ( is_readable( $png ) ) {
			$brand_img = BLOCKFORGE_PLUGIN_URL . 'assets/images/wiedenroth-technologies.png';
		}

		$this->ui->footer(
			array(
				__( 'Legal notice', 'wiedenroth-technologies-blockforge' )   => $impressum,
				__( 'Privacy', 'wiedenroth-technologies-blockforge' ) => $datenschutz,
				'BlockForge'                         => $product_url,
			),
			$product_url,
			$brand_img
		);
	}

	/**
	 * Render settings page with tabs.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$light_mode = self::is_light_mode();
		$can_edit   = self::can_save();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'blocks';

		$tabs = $this->get_tabs( $light_mode );
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = (string) ( array_key_first( $tabs ) ?: 'blocks' );
		}

		$ui       = $this->ui;
		$catalog  = BlockForge_Options::catalog();
		$enabled  = BlockForge_Options::enabled_blocks();
		$images   = BlockForge_Options::image_settings();
		$content  = BlockForge_Options::content_settings();
		$comments = BlockForge_Comments::settings();
		$mail     = BlockForge_Mail::settings();

		$core_catalog = array();
		$core_labels  = array();
		$hidden_core  = array();

		if ( 'core' === $tab && ! $light_mode ) {
			$core_catalog = BlockForge_Options::core_catalog_for_admin();
			$core_labels  = BlockForge_Options::core_category_labels();
			$hidden_core  = BlockForge_Options::hidden_core_blocks();
		}

		$blockforge_ctx = compact(
			'ui',
			'tab',
			'tabs',
			'light_mode',
			'can_edit',
			'catalog',
			'enabled',
			'images',
			'content',
			'comments',
			'mail',
			'core_catalog',
			'core_labels',
			'hidden_core'
		);

		$blockforge_render = include BLOCKFORGE_PLUGIN_DIR . 'includes/admin/views/page.php';
		if ( is_callable( $blockforge_render ) ) {
			$blockforge_render( $blockforge_ctx );
		}
	}

	/**
	 * Allowed HTML for empty-state stroke SVGs.
	 *
	 * @return array<string, array<string, bool>>
	 */
	private static function empty_svg_allowed_html(): array {
		return array(
			'svg'    => array(
				'xmlns'          => true,
				'width'          => true,
				'height'         => true,
				'viewbox'        => true,
				'fill'           => true,
				'stroke'         => true,
				'stroke-width'   => true,
				'stroke-linecap' => true,
				'stroke-linejoin' => true,
				'aria-hidden'    => true,
				'focusable'      => true,
			),
			'path'   => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'circle' => array(
				'cx'     => true,
				'cy'     => true,
				'r'      => true,
				'fill'   => true,
				'stroke' => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
				'fill'   => true,
				'stroke' => true,
			),
			'line'   => array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			),
		);
	}

	/**
	 * Stroke SVG markup for empty states (kit empty__icon tile).
	 *
	 * @param string $icon Icon key: inbox|list|mail.
	 */
	public static function empty_svg( string $icon ): string {
		$paths = array(
			'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
			'mail'  => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>',
			'list'  => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
		);

		$inner = $paths[ $icon ] ?? $paths['inbox'];

		return '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}

	/**
	 * Empty-state icon tile with kit class empty__icon.
	 *
	 * @param BlockForge_Admin_Ui $ui   UI helper.
	 * @param string      $icon Icon key for empty_svg().
	 */
	public static function empty_icon( BlockForge_Admin_Ui $ui, string $icon ): void {
		echo '<div class="' . esc_attr( $ui->cls( 'empty__icon' ) ) . '" aria-hidden="true">';
		echo wp_kses( self::empty_svg( $icon ), self::empty_svg_allowed_html() );
		echo '</div>';
	}

	/**
	 * Leerzustand mit SVG-Icon (ersetzt den Kit-Text-Standard ∅ in BlockForge-Views).
	 *
	 * @param BlockForge_Admin_Ui $ui    UI helper.
	 * @param string      $title Kurztitel.
	 * @param string      $text  Erklärung.
	 * @param string      $icon  Icon key for empty_svg().
	 */
	public static function empty_state( BlockForge_Admin_Ui $ui, string $title, string $text = '', string $icon = 'inbox' ): void {
		echo '<div class="' . esc_attr( $ui->cls( 'empty' ) ) . '">';
		self::empty_icon( $ui, $icon );
		echo '<p class="' . esc_attr( $ui->cls( 'empty__title' ) ) . '">' . esc_html( $title ) . '</p>';
		if ( '' !== $text ) {
			echo '<p class="' . esc_attr( $ui->cls( 'empty__text' ) ) . '">' . esc_html( $text ) . '</p>';
		}
		echo '</div>';
	}
}
