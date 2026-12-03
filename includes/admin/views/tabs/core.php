<?php
/**
 * Core block visibility tab.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui                        $ui
 * @var bool                               $can_edit
 * @var array<string,array<string,string>> $core_catalog
 * @var array<string,string>               $core_labels
 * @var array<int,string>                  $hidden_core
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $can_edit ) {
	return;
}
?>
<form method="post" action="options.php" <?php $ui->mark_save_form( 'blockforge-core-form' ); ?>>
	<?php settings_fields( 'blockforge_core_group' ); ?>

	<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
		<?php
		$ui->heading(
			__( 'WordPress-Bausteine', 'wiedenroth-technologies-blockforge' ),
			__( 'Legen Sie fest, welche mitgelieferten Bausteine beim Bearbeiten einer Seite erscheinen – inklusive Theme-Blöcke und Einbettungen wie YouTube. Ohne eigenes Design in der theme.json sind Bausteine standardmäßig aus. Ausgeblendete Bausteine bleiben in vorhandenen Seiten erhalten.', 'wiedenroth-technologies-blockforge' )
		);
		?>

		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Baustein', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Aktivieren', 'wiedenroth-technologies-blockforge' ); ?></span></th>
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
									$is_on ? __( 'Sichtbar', 'wiedenroth-technologies-blockforge' ) : __( 'Ausgeblendet', 'wiedenroth-technologies-blockforge' )
								);
								?>
							</td>
							<td>
								<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_HIDDEN_CORE ); ?>[<?php echo esc_attr( $name ); ?>]" value="0" />
								<?php
								$ui->toggle(
									BLOCKFORGE_OPTION_HIDDEN_CORE . '[' . $name . ']',
									$is_on,
									__( 'Im Editor zeigen', 'wiedenroth-technologies-blockforge' ),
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
<?php $ui->render_save_bar( 'blockforge-core-form', __( 'Bausteine speichern', 'wiedenroth-technologies-blockforge' ) ); ?>
