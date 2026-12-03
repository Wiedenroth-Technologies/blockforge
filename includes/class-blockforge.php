<?php
/**
 * Main plugin bootstrap.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge
 */
final class BlockForge {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Shared admin UI helper.
	 *
	 * @var Wt_Admin_Ui
	 */
	private Wt_Admin_Ui $ui;

	/**
	 * Get singleton.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->ui = new Wt_Admin_Ui(
			BLOCKFORGE_SLUG,
			BLOCKFORGE_PLUGIN_DIR . 'assets/css/wt-admin.css',
			BLOCKFORGE_PLUGIN_URL . 'assets/js/wt-admin.js',
			BLOCKFORGE_VERSION
		);
	}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserialize.
	 *
	 * @throws \Exception Always.
	 */
	public function __wakeup(): void {
		throw new \Exception( 'Cannot unserialize singleton.' );
	}

	/**
	 * Register hooks.
	 */
	public function run(): void {
		$admin     = new BlockForge_Admin( $this->ui );
		$loader    = new BlockForge_Block_Loader();
		$core      = new BlockForge_Core_Block_Manager();
		$images    = new BlockForge_Image_Optimizer();
		$content   = new BlockForge_Content();
		$scheme    = new BlockForge_Image_Scheme();
		$schema    = new BlockForge_Content_Schema();
		$validity  = new BlockForge_Content_Validity();
		$fold      = new BlockForge_Pages_Fold();
		$mail      = new BlockForge_Mail();
		$comments  = new BlockForge_Comments();
		$fonts     = new BlockForge_Fonts();
		$this->ui->register_admin_hooks();
		$mail->register();
		$comments->register();
		$images->register();
		$content->register();
		$scheme->register();
		$schema->register();
		$validity->register();
		$fold->register();
		$fonts->register();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_menu', array( $admin, 'add_menu' ) );
		add_action( 'admin_menu', array( $admin, 'rename_parent_submenu_label' ), 999 );
		add_action( 'admin_init', array( $admin, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $admin, 'enqueue_assets' ) );
		add_action( 'in_admin_footer', array( $admin, 'render_wp_footer_brand' ) );
		add_filter( 'submenu_file', array( $admin, 'filter_submenu_file' ) );
		add_filter( 'plugin_action_links_' . BLOCKFORGE_PLUGIN_BASENAME, array( $admin, 'action_links' ) );

		add_action( 'init', array( 'BlockForge_Options', 'maybe_upgrade_hidden_core' ), 99 );
		add_action( 'init', array( $loader, 'register_blocks' ) );
		BlockForge_Form::register();
		BlockForge_Form_Submissions::register();
		add_action( 'pre_get_posts', array( 'BlockForge_Latest_Posts', 'apply_archive_query' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $loader, 'enqueue_front_assets' ) );
		add_filter( 'render_block_wt/cta-banner', array( $loader, 'add_cta_role' ), 10, 2 );
		add_filter( 'render_block_wt/accordion', array( $loader, 'apply_surface_class' ), 10, 2 );
		add_filter( 'render_block_wt/accordion', array( $loader, 'enhance_accordion' ), 11, 2 );
		add_filter( 'render_block_wt/accordion-item', array( $loader, 'apply_surface_class' ), 10, 2 );
		add_filter( 'render_block_wt/accordion-item', array( $loader, 'enhance_accordion_item' ), 11, 2 );
		add_filter( 'render_block_wt/stats', array( $loader, 'apply_surface_class' ), 10, 2 );
		add_filter( 'block_categories_all', array( $loader, 'register_category' ), 10, 2 );

		add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor_appender_styles' ) );
		add_action( 'enqueue_block_editor_assets', array( $core, 'enqueue_editor_assets' ) );
		add_filter( 'allowed_block_types_all', array( $core, 'filter_allowed_blocks' ), 10, 2 );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'wiedenroth-technologies-blockforge', false, dirname( BLOCKFORGE_PLUGIN_BASENAME ) . '/languages' );
	}

	/**
	 * Editor: Plus-Kreis als Textlink, auch bei Core-Blöcken.
	 */
	public function enqueue_editor_appender_styles(): void {
		if ( ! is_admin() ) {
			return;
		}

		$path = BLOCKFORGE_PLUGIN_DIR . 'assets/css/editor-appender.css';
		if ( ! is_readable( $path ) ) {
			return;
		}

		wp_enqueue_style(
			'wt-blockforge-editor-appender',
			BLOCKFORGE_PLUGIN_URL . 'assets/css/editor-appender.css',
			array(),
			(string) filemtime( $path )
		);
	}

	/**
	 * Expose the UI helper.
	 */
	public function ui(): Wt_Admin_Ui {
		return $this->ui;
	}
}
