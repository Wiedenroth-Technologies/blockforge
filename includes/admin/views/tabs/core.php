<?php
/**
 * Core block visibility tab.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui                        $ui
 * @var bool                               $can_edit
 * @var array<string,array<string,string>> $core_catalog
 * @var array<string,string>               $core_labels
 * @var array<int,string>                  $hidden_core
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

	if ( ! $can_edit ) {
		return;
	}
	?>
	<form method="post" action="options.php" <?php $ui->mark_save_form( 'blockforge-core-form' ); ?>>
		<?php settings_fields( 'blockforge_core_group' ); ?>

		<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
			<?php
			$ui->heading(
				__( 'WordPress blocks', 'wiedenroth-technologies-blockforge' ),
				__( 'Choose which included blocks appear when editing a page, including theme blocks and embeds such as YouTube. Without a custom design in theme.json, blocks are off by default. Hidden blocks remain on existing pages.', 'wiedenroth-technologies-blockforge' )
			);
			?>

			<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
				<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Block', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Enable', 'wiedenroth-technologies-blockforge' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $core_catalog as $name => $meta ) :
							$cat   = $meta['category'] ?? 'text';
							$is_on = ! in_array( $name, $hidden_core, true );
							$desc  = $core_labels[ $cat ] ?? $cat;
							?>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( $meta['title'] ); ?></span>
									<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( $desc ); ?></span>
								</th>
								<td>
									<?php
									$ui->badge(
										$is_on ? 'ok' : 'off',
										$is_on ? __( 'Visible', 'wiedenroth-technologies-blockforge' ) : __( 'Hidden', 'wiedenroth-technologies-blockforge' )
									);
									?>
								</td>
								<td>
									<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_HIDDEN_CORE ); ?>[<?php echo esc_attr( $name ); ?>]" value="0" />
									<?php
									$ui->toggle(
										BLOCKFORGE_OPTION_HIDDEN_CORE . '[' . $name . ']',
										$is_on,
										__( 'Show in editor', 'wiedenroth-technologies-blockforge' ),
										'blockforge-core-' . sanitize_key( $name )
									);
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</form>
	<?php $ui->render_save_bar( 'blockforge-core-form', __( 'Save blocks', 'wiedenroth-technologies-blockforge' ) ); ?>
	<?php
};
