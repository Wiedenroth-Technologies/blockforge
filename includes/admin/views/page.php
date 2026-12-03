<?php
/**
 * BlockForge settings shell with tabs.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui                        $ui
 * @var string                             $tab
 * @var array<string,string>               $tabs
 * @var bool                               $light_mode
 * @var bool                               $can_edit
 * @var array<string,array<string,string>> $catalog
 * @var array<string,bool>                 $enabled
 * @var array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int} $images
 * @var array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool} $content
 * @var array{enabled:bool,logged_in_only:bool,guest_visibility:string,post:bool,esc_article:bool,threading:bool,moderation:bool,close_after_days:int,author_delete_minutes:int} $comments
 * @var array<string,array<string,string>> $core_catalog
 * @var array<string,string>               $core_labels
 * @var array<int,string>                  $hidden_core
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap <?php echo esc_attr( $ui->cls( 'app' ) ); ?>">
	<div class="wp-header-end"></div>
	<header class="<?php echo esc_attr( $ui->cls( 'header' ) ); ?>">
		<div class="<?php echo esc_attr( $ui->cls( 'header__titles' ) ); ?>">
			<img
				class="<?php echo esc_attr( $ui->cls( 'header__logo' ) ); ?>"
				src="<?php echo esc_url( BLOCKFORGE_PLUGIN_URL . 'assets/images/icon.svg' ); ?>"
				alt=""
				width="50"
				height="50"
				decoding="async"
			/>
			<div class="<?php echo esc_attr( $ui->cls( 'header__copy' ) ); ?>">
				<h1 class="<?php echo esc_attr( $ui->cls( 'title' ) ); ?>"><?php echo esc_html( get_admin_page_title() ); ?></h1>
				<p class="<?php echo esc_attr( $ui->cls( 'tagline' ) ); ?>">
					<?php esc_html_e( 'Fertige Blöcke für Hinweise, Banner, Ansprechpersonen, Formulare, Downloads und Kennzahlen.', 'wiedenroth-technologies-blockforge' ); ?>
				</p>
			</div>
		</div>
		<div class="<?php echo esc_attr( $ui->cls( 'header__actions' ) ); ?>">
			<?php $ui->inbox(); ?>
		</div>
	</header>

	<nav class="<?php echo esc_attr( $ui->cls( 'tabs' ) ); ?>" aria-label="<?php esc_attr_e( 'BlockForge Bereiche', 'wiedenroth-technologies-blockforge' ); ?>">
		<?php foreach ( $tabs as $slug => $label ) : ?>
			<a
				class="<?php echo esc_attr( $ui->cls( 'tab', $tab === $slug ? 'active' : '' ) ); ?>"
				href="<?php echo esc_url( admin_url( 'admin.php?page=' . BLOCKFORGE_SLUG . '&tab=' . $slug ) ); ?>"
				<?php echo $tab === $slug ? 'aria-current="page"' : ''; ?>
			>
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="<?php echo esc_attr( $ui->cls( 'content' ) ); ?>">
		<?php
		if ( $can_edit && isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ui->notice( 'success', __( 'Änderungen gespeichert.', 'wiedenroth-technologies-blockforge' ) );
		}

		$view = BLOCKFORGE_PLUGIN_DIR . 'includes/admin/views/tabs/' . $tab . '.php';
		/**
		 * Override or provide a custom view path for a BlockForge admin tab.
		 *
		 * @param string $view Default view path (may be missing for external tabs).
		 * @param string $tab  Active tab slug.
		 */
		$view = (string) apply_filters( 'blockforge_admin_tab_view', $view, $tab );
		if ( is_readable( $view ) ) {
			include $view;
		} else {
			$ui->notice( 'error', __( 'Bereich nicht gefunden.', 'wiedenroth-technologies-blockforge' ) );
		}
		?>
	</div>
</div>
