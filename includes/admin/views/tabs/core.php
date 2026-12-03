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
<form method="post" action="options.php">
	<?php settings_fields( 'blockforge_core_group' ); ?>

	<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
		<?php
		$ui->heading(
			__( 'WordPress-Bausteine', 'wiedenroth-technologies-blockforge' ),
			__( 'Legen Sie fest, welche mitgelieferten Bausteine beim Bearbeiten einer Seite erscheinen – inklusive Theme-Blöcke und Einbettungen wie YouTube. Ohne eigenes Design in der theme.json sind Bausteine standardmäßig aus. Ausgeblendete Bausteine bleiben in vorhandenen Seiten erhalten.', 'wiedenroth-technologies-blockforge' )
		);
		?>

		<?php
		$current_cat = '';
		foreach ( $core_catalog as $name => $meta ) :
			$cat = $meta['category'] ?? 'text';
			if ( $cat !== $current_cat ) :
				$current_cat = $cat;
				?>
				<p class="<?php echo esc_attr( $ui->cls( 'card__section' ) ); ?>">
					<?php echo esc_html( $core_labels[ $cat ] ?? $cat ); ?>
				</p>
			<?php endif; ?>
			<div class="<?php echo esc_attr( $ui->cls( 'field' ) ); ?>">
				<span class="<?php echo esc_attr( $ui->cls( 'field__label' ) ); ?>"><?php echo esc_html( $meta['title'] ); ?></span>
				<div class="<?php echo esc_attr( $ui->cls( 'field__control' ) ); ?>">
					<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_HIDDEN_CORE ); ?>[<?php echo esc_attr( $name ); ?>]" value="0" />
					<?php
					$ui->toggle(
						BLOCKFORGE_OPTION_HIDDEN_CORE . '[' . $name . ']',
						! in_array( $name, $hidden_core, true ),
						__( 'Im Editor zeigen', 'wiedenroth-technologies-blockforge' ),
						'blockforge-core-' . sanitize_key( $name )
					);
					?>
				</div>
			</div>
		<?php endforeach; ?>
	</section>

	<?php BlockForge_Admin::save_actions( $ui, __( 'Bausteine speichern', 'wiedenroth-technologies-blockforge' ) ); ?>
</form>
