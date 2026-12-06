<?php
/**
 * BlockForge product blocks tab.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui                        $ui
 * @var bool                               $can_edit
 * @var array<string,array<string,string>> $catalog
 * @var array<string,bool>                 $enabled
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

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
			__( 'Available blocks', 'wiedenroth-technologies-blockforge' ),
			__( 'When editing a page, you can find them under “BlockForge.” All standard WordPress blocks remain available.', 'wiedenroth-technologies-blockforge' )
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
							__( 'Use block', 'wiedenroth-technologies-blockforge' ),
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
		$ui->render_save_bar( 'blockforge-blocks-form', __( 'Save blocks', 'wiedenroth-technologies-blockforge' ) );
	}
};
