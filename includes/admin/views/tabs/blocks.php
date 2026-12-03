<?php
/**
 * BlockForge product blocks tab.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui                        $ui
 * @var bool                               $can_edit
 * @var array<string,array<string,string>> $catalog
 * @var array<string,bool>                 $enabled
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $can_edit ) {
	echo '<form method="post" action="options.php" ';
	$ui->mark_save_form( 'blockforge-blocks-form' );
	echo '>';
	settings_fields( 'blockforge_blocks_group' );
}
?>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Diese Bausteine stehen bereit', 'wiedenroth-technologies-blockforge' ),
		__( 'Beim Bearbeiten einer Seite finden Sie sie unter „BlockForge“. Alle gewohnten WordPress-Bausteine bleiben verfügbar.', 'wiedenroth-technologies-blockforge' )
	);
	?>

	<div class="<?php echo esc_attr( $ui->cls( 'tiles' ) ); ?>">
		<?php foreach ( $catalog as $slug => $meta ) : ?>
			<article class="<?php echo esc_attr( $ui->cls( 'tile' ) ); ?>">
				<span class="<?php echo esc_attr( $ui->cls( 'tile__icon' ) ); ?>" aria-hidden="true">
					<span class="dashicons dashicons-<?php echo esc_attr( $meta['icon'] ); ?>"></span>
				</span>
				<span class="<?php echo esc_attr( $ui->cls( 'tile__title' ) ); ?>"><?php echo esc_html( $meta['title'] ); ?></span>
				<span class="<?php echo esc_attr( $ui->cls( 'tile__text' ) ); ?>"><?php echo esc_html( $meta['description'] ); ?></span>
				<?php if ( $can_edit ) : ?>
					<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_BLOCKS ); ?>[<?php echo esc_attr( $slug ); ?>]" value="0" />
					<?php
					$ui->toggle(
						BLOCKFORGE_OPTION_BLOCKS . '[' . $slug . ']',
						! empty( $enabled[ $slug ] ),
						__( 'Baustein verwenden', 'wiedenroth-technologies-blockforge' ),
						'blockforge-block-' . $slug
					);
					?>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</section>

<?php
do_action( 'blockforge_blocks_tab_extras', $ui, $can_edit, $enabled );

if ( $can_edit ) {
	echo '</form>';
	$ui->render_save_bar( 'blockforge-blocks-form', __( 'Bausteine speichern', 'wiedenroth-technologies-blockforge' ) );
}
