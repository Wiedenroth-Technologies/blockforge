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

<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Diese Bausteine stehen bereit', 'wiedenroth-technologies-blockforge' ),
		__( 'Beim Bearbeiten einer Seite finden Sie sie unter „BlockForge“. Alle gewohnten WordPress-Bausteine bleiben verfügbar.', 'wiedenroth-technologies-blockforge' )
	);
	?>

	<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
		<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Baustein', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
					<?php if ( $can_edit ) : ?>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Aktivieren', 'wiedenroth-technologies-blockforge' ); ?></span></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $catalog as $slug => $meta ) : ?>
					<?php $is_on = ! empty( $enabled[ $slug ] ); ?>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( $meta['title'] ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( $meta['description'] ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								$is_on ? 'ok' : 'off',
								$is_on ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
							);
							?>
						</td>
						<?php if ( $can_edit ) : ?>
							<td>
								<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_BLOCKS ); ?>[<?php echo esc_attr( $slug ); ?>]" value="0" />
								<?php
								$ui->toggle(
									BLOCKFORGE_OPTION_BLOCKS . '[' . $slug . ']',
									$is_on,
									__( 'Baustein verwenden', 'wiedenroth-technologies-blockforge' ),
									'blockforge-block-' . $slug
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php
do_action( 'blockforge_blocks_tab_extras', $ui, $can_edit, $enabled );

if ( $can_edit ) {
	echo '</form>';
	$ui->render_save_bar( 'blockforge-blocks-form', __( 'Bausteine speichern', 'wiedenroth-technologies-blockforge' ) );
}
