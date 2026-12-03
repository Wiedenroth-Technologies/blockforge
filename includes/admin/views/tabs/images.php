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
	echo '<form method="post" action="options.php">';
	settings_fields( 'blockforge_images_group' );
}
?>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Bilder', 'wiedenroth-technologies-blockforge' ),
		__( 'Hochgeladene Bilder werden verkleinert und auf der Website in der passenden Breite sowie als WebP oder AVIF ausgeliefert – vergleichbar mit der Image-Optimierung in Next.js.', 'wiedenroth-technologies-blockforge' ),
		__( 'SVG, animierte GIFs und Dateien außerhalb der Mediathek bleiben unverändert.', 'wiedenroth-technologies-blockforge' )
	);
	?>

	<?php if ( $can_edit ) : ?>
		<?php
		BlockForge_Admin::field_toggle(
			$ui,
			BLOCKFORGE_OPTION_IMAGES . '[enabled]',
			! empty( $images['enabled'] ),
			__( 'Optimierung', 'wiedenroth-technologies-blockforge' ),
			__( 'Uploads und Auslieferung optimieren', 'wiedenroth-technologies-blockforge' ),
			__( 'Beim Hochladen werden zu große Bilder verkleinert und komprimiert. Im Frontend lädt der Browser die passende Größe im modernen Format.', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_toggle(
			$ui,
			BLOCKFORGE_OPTION_IMAGES . '[modern_formats]',
			! empty( $images['modern_formats'] ),
			__( 'Moderne Formate', 'wiedenroth-technologies-blockforge' ),
			__( 'WebP und AVIF verwenden', 'wiedenroth-technologies-blockforge' ),
			__( 'Der Browser bekommt automatisch das kleinste Format, das er versteht. PNG und WebP mit Transparenz bleiben unverändert, damit der Alpha-Kanal erhalten bleibt. Ältere Browser erhalten JPEG oder PNG.', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_number(
			$ui,
			BLOCKFORGE_OPTION_IMAGES . '[quality]',
			(int) $images['quality'],
			__( 'Qualität', 'wiedenroth-technologies-blockforge' ),
			__( '1–100. 75 entspricht dem Next.js-Standard: sichtbar scharf, deutlich kleinere Dateien.', 'wiedenroth-technologies-blockforge' ),
			1,
			100
		);
		BlockForge_Admin::field_number(
			$ui,
			BLOCKFORGE_OPTION_IMAGES . '[max_dimension]',
			(int) $images['max_dimension'],
			__( 'Maximale Kantenlänge', 'wiedenroth-technologies-blockforge' ),
			__( 'Pixel. Größere Uploads werden beim Speichern auf dieses Maß heruntergerechnet (Standard 2560).', 'wiedenroth-technologies-blockforge' ),
			640,
			4096
		);
		?>
	<?php else : ?>
		<div class="<?php echo esc_attr( $ui->cls( 'field' ) ); ?>">
			<span class="<?php echo esc_attr( $ui->cls( 'field__label' ) ); ?>"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></span>
			<div class="<?php echo esc_attr( $ui->cls( 'field__control' ) ); ?>">
				<?php
				$ui->badge(
					! empty( $images['enabled'] ) ? 'ok' : 'off',
					! empty( $images['enabled'] )
						? __( 'Aktiv – Bilder werden optimiert ausgeliefert', 'wiedenroth-technologies-blockforge' )
						: __( 'Aus', 'wiedenroth-technologies-blockforge' )
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</section>

<?php
if ( $can_edit ) {
	BlockForge_Admin::save_actions( $ui, __( 'Bild-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
	echo '</form>';
}
