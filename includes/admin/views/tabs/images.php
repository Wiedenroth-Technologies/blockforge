<?php
/**
 * Image optimizer tab.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int} $images
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $can_edit ) {
	echo '<form method="post" action="options.php" ';
	$ui->mark_save_form( 'blockforge-images-form' );
	echo '>';
	settings_fields( 'blockforge_images_group' );
}
?>

<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Bilder', 'wiedenroth-technologies-blockforge' ),
		__( 'Hochgeladene Bilder werden verkleinert und auf der Website in der passenden Breite sowie als WebP oder AVIF ausgeliefert – vergleichbar mit der Image-Optimierung in Next.js.', 'wiedenroth-technologies-blockforge' ),
		__( 'SVG, animierte GIFs und Dateien außerhalb der Mediathek bleiben unverändert.', 'wiedenroth-technologies-blockforge' )
	);
	?>

	<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
		<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Einstellung', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
					<?php if ( $can_edit ) : ?>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Steuerung', 'wiedenroth-technologies-blockforge' ); ?></span></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Optimierung', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Beim Hochladen werden zu große Bilder verkleinert und komprimiert.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $images['enabled'] ) ? 'ok' : 'off',
							! empty( $images['enabled'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[enabled]" value="0" />
							<?php
							$ui->toggle(
								BLOCKFORGE_OPTION_IMAGES . '[enabled]',
								! empty( $images['enabled'] ),
								__( 'Uploads und Auslieferung optimieren', 'wiedenroth-technologies-blockforge' ),
								'blockforge-images-enabled'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Moderne Formate', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'WebP und AVIF. PNG/WebP mit Transparenz bleiben unverändert.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $images['modern_formats'] ) ? 'ok' : 'off',
							! empty( $images['modern_formats'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[modern_formats]" value="0" />
							<?php
							$ui->toggle(
								BLOCKFORGE_OPTION_IMAGES . '[modern_formats]',
								! empty( $images['modern_formats'] ),
								__( 'WebP und AVIF verwenden', 'wiedenroth-technologies-blockforge' ),
								'blockforge-images-modern'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Qualität', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( '1–100. 75 entspricht dem Next.js-Standard.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>"><?php echo esc_html( (string) (int) $images['quality'] ); ?></span>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input
								class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
								type="number"
								name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[quality]"
								value="<?php echo esc_attr( (string) (int) $images['quality'] ); ?>"
								min="1"
								max="100"
							/>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Maximale Kantenlänge', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Pixel. Größere Uploads werden heruntergerechnet (Standard 2560).', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>"><?php echo esc_html( (string) (int) $images['max_dimension'] ); ?></span>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input
								class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
								type="number"
								name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[max_dimension]"
								value="<?php echo esc_attr( (string) (int) $images['max_dimension'] ); ?>"
								min="640"
								max="4096"
							/>
						</td>
					<?php endif; ?>
				</tr>
			</tbody>
		</table>
	</div>
</div>

<?php
if ( $can_edit ) {
	echo '</form>';
	$ui->render_save_bar( 'blockforge-images-form', __( 'Bild-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
}
