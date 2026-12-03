<?php
/**
 * Sitewide content-quality settings.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool} $content
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$features   = BlockForge_Options::content_feature_meta();
$editorial  = BlockForge_Options::editorial_feature_meta();

if ( $can_edit ) {
	echo '<form method="post" action="options.php">';
	settings_fields( 'blockforge_content_group' );
}

/**
 * One settings card of toggles.
 *
 * @param Wt_Admin_Ui                                           $ui       UI helper.
 * @param bool                                                  $can_edit Whether writable.
 * @param array<string, array{label:string,toggle:string,help:string}> $items Features.
 * @param array<string, bool>                                   $content  Current values.
 */
$render_toggles = static function ( Wt_Admin_Ui $ui, bool $can_edit, array $items, array $content ): void {
	foreach ( $items as $key => $meta ) {
		if ( $can_edit ) {
			BlockForge_Admin::field_toggle(
				$ui,
				BLOCKFORGE_OPTION_CONTENT . '[' . $key . ']',
				! empty( $content[ $key ] ),
				$meta['label'],
				$meta['toggle'],
				$meta['help']
			);
			continue;
		}

		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html( $meta['label'] ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		$ui->badge(
			! empty( $content[ $key ] ) ? 'ok' : 'off',
			! empty( $content[ $key ] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
		);
		echo '</div></div>';
	}
};
?>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Inhalte', 'wiedenroth-technologies-blockforge' ),
		__( 'Diese Funktionen gelten für die ganze Website – nicht nur für BlockForge-Bausteine. Sie machen Texte, Dateien und Tabellen für Redaktion und Besucher klarer.', 'wiedenroth-technologies-blockforge' ),
		__( 'Das Theme bleibt für Aussehen zuständig. Hier geht es um Pflichtangaben, maschinenlesbare Daten und bedienbare Tabellen.', 'wiedenroth-technologies-blockforge' )
	);
	$render_toggles( $ui, $can_edit, $features, $content );
	?>
</section>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Redaktion', 'wiedenroth-technologies-blockforge' ),
		__( 'Hilfen in der WordPress-Oberfläche, ohne die Listen durch eigene Tabellen zu ersetzen.', 'wiedenroth-technologies-blockforge' )
	);
	$render_toggles( $ui, $can_edit, $editorial, $content );
	?>
</section>

<?php
if ( $can_edit ) {
	BlockForge_Admin::save_actions( $ui, __( 'Inhalt-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
	echo '</form>';
}
