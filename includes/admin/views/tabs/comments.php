<?php
/**
 * Site-wide comments settings.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{
 *   enabled:bool,
 *   logged_in_only:bool,
 *   guest_visibility:string,
 *   post:bool,
 *   esc_article:bool,
 *   threading:bool,
 *   moderation:bool,
 *   close_after_days:int,
 *   author_delete_minutes:int
 * } $comments
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$opt = BlockForge_Comments::OPTION;

if ( $can_edit ) {
	echo '<form method="post" action="options.php">';
	settings_fields( 'blockforge_comments_group' );
}
?>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
		__( 'Zentraler Schalter für Diskussionen unter Beiträgen. Seiten bleiben ohne Kommentare.', 'wiedenroth-technologies-blockforge' ),
		__( 'Empfohlen: nur eingeloggte Mitglieder. Accounts kommen über MemberGate (zahlende Mitglieder).', 'wiedenroth-technologies-blockforge' )
	);

	if ( $can_edit ) {
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[enabled]',
			! empty( $comments['enabled'] ),
			__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
			__( 'Kommentare auf der Website erlauben', 'wiedenroth-technologies-blockforge' ),
			__( 'Aus: unter keinem Beitrag erscheinen Kommentare oder Formulare.', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[logged_in_only]',
			! empty( $comments['logged_in_only'] ),
			__( 'Nur Mitglieder', 'wiedenroth-technologies-blockforge' ),
			__( 'Nur eingeloggte Nutzer dürfen schreiben', 'wiedenroth-technologies-blockforge' ),
			__( 'Unabhängig davon, was Gäste unter dem Beitrag sehen dürfen.', 'wiedenroth-technologies-blockforge' )
		);

		$guest_visibility = (string) ( $comments['guest_visibility'] ?? 'comments_and_notice' );
		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html__( 'Sichtbarkeit für Gäste', 'wiedenroth-technologies-blockforge' ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		foreach ( BlockForge_Comments::guest_visibility_choices() as $value => $label ) {
			echo '<label style="display:flex;gap:0.5rem;align-items:flex-start;margin:0.35rem 0;">';
			printf(
				'<input type="radio" name="%1$s[guest_visibility]" value="%2$s" %3$s />',
				esc_attr( $opt ),
				esc_attr( $value ),
				checked( $guest_visibility, $value, false )
			);
			echo '<span>' . esc_html( $label ) . '</span>';
			echo '</label>';
		}
		$ui->help(
			__( 'Steuert, was nicht eingeloggte Besucher unter dem Beitrag sehen. Schreiben bleibt über „Nur Mitglieder“ geregelt.', 'wiedenroth-technologies-blockforge' )
		);
		echo '</div></div>';
	} else {
		foreach (
			array(
				'enabled'        => __( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
				'logged_in_only' => __( 'Nur Mitglieder', 'wiedenroth-technologies-blockforge' ),
			) as $key => $label
		) {
			echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
			echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html( $label ) . '</span>';
			echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
			$ui->badge(
				! empty( $comments[ $key ] ) ? 'ok' : 'off',
				! empty( $comments[ $key ] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
			);
			echo '</div></div>';
		}
		$choices = BlockForge_Comments::guest_visibility_choices();
		$current = (string) ( $comments['guest_visibility'] ?? 'comments_and_notice' );
		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html__( 'Sichtbarkeit für Gäste', 'wiedenroth-technologies-blockforge' ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		echo '<p>' . esc_html( $choices[ $current ] ?? $current ) . '</p>';
		echo '</div></div>';
	}
	?>
</section>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Inhaltstypen', 'wiedenroth-technologies-blockforge' ),
		__( 'Wo Kommentare möglich sind. Beim Speichern werden bestehende Beiträge dieser Typen freigeschaltet.', 'wiedenroth-technologies-blockforge' )
	);

	if ( $can_edit ) {
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[post]',
			! empty( $comments['post'] ),
			__( 'Beiträge', 'wiedenroth-technologies-blockforge' ),
			__( 'Standard-Beiträge (post)', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[esc_article]',
			! empty( $comments['esc_article'] ),
			__( 'ESC-Beiträge', 'wiedenroth-technologies-blockforge' ),
			__( 'ESC-Artikel (esc_article)', 'wiedenroth-technologies-blockforge' )
		);
	} else {
		foreach (
			array(
				'post'        => __( 'Beiträge', 'wiedenroth-technologies-blockforge' ),
				'esc_article' => __( 'ESC-Beiträge', 'wiedenroth-technologies-blockforge' ),
			) as $key => $label
		) {
			echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
			echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html( $label ) . '</span>';
			echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
			$ui->badge(
				! empty( $comments[ $key ] ) ? 'ok' : 'off',
				! empty( $comments[ $key ] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
			);
			echo '</div></div>';
		}
	}
	?>
</section>

<section class="<?php echo esc_attr( $ui->cls( 'card' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Verhalten', 'wiedenroth-technologies-blockforge' ),
		__( 'Moderation, Antworten und automatisches Schließen.', 'wiedenroth-technologies-blockforge' )
	);

	if ( $can_edit ) {
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[threading]',
			! empty( $comments['threading'] ),
			__( 'Antworten', 'wiedenroth-technologies-blockforge' ),
			__( 'Verschachtelte Antworten erlauben', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_toggle(
			$ui,
			$opt . '[moderation]',
			! empty( $comments['moderation'] ),
			__( 'Freigabe', 'wiedenroth-technologies-blockforge' ),
			__( 'Neue Kommentare vor Veröffentlichung prüfen', 'wiedenroth-technologies-blockforge' ),
			__( 'Jeder Kommentar wartet auf Freigabe durch die Redaktion.', 'wiedenroth-technologies-blockforge' )
		);
		BlockForge_Admin::field_number(
			$ui,
			$opt . '[close_after_days]',
			(int) $comments['close_after_days'],
			__( 'Automatisch schließen', 'wiedenroth-technologies-blockforge' ),
			__( 'Tage nach Veröffentlichung, danach keine neuen Kommentare. 0 = nie schließen.', 'wiedenroth-technologies-blockforge' ),
			0,
			3650
		);
		BlockForge_Admin::field_number(
			$ui,
			$opt . '[author_delete_minutes]',
			(int) $comments['author_delete_minutes'],
			__( 'Selbst löschen', 'wiedenroth-technologies-blockforge' ),
			__( 'Minuten, in denen Autoren den eigenen Kommentar löschen dürfen. Mit Antworten: Platzhalter statt hartem Löschen. 0 = aus.', 'wiedenroth-technologies-blockforge' ),
			0,
			10080
		);
	} else {
		foreach (
			array(
				'threading'  => __( 'Antworten', 'wiedenroth-technologies-blockforge' ),
				'moderation' => __( 'Freigabe', 'wiedenroth-technologies-blockforge' ),
			) as $key => $label
		) {
			echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
			echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html( $label ) . '</span>';
			echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
			$ui->badge(
				! empty( $comments[ $key ] ) ? 'ok' : 'off',
				! empty( $comments[ $key ] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
			);
			echo '</div></div>';
		}
		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html__( 'Automatisch schließen', 'wiedenroth-technologies-blockforge' ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		echo '<p>' . esc_html(
			(int) $comments['close_after_days'] > 0
				? sprintf(
					/* translators: %d: days */
					__( '%d Tage', 'wiedenroth-technologies-blockforge' ),
					(int) $comments['close_after_days']
				)
				: __( 'Nie', 'wiedenroth-technologies-blockforge' )
		) . '</p>';
		echo '</div></div>';
		echo '<div class="' . esc_attr( $ui->cls( 'field' ) ) . '">';
		echo '<span class="' . esc_attr( $ui->cls( 'field__label' ) ) . '">' . esc_html__( 'Selbst löschen', 'wiedenroth-technologies-blockforge' ) . '</span>';
		echo '<div class="' . esc_attr( $ui->cls( 'field__control' ) ) . '">';
		echo '<p>' . esc_html(
			(int) $comments['author_delete_minutes'] > 0
				? sprintf(
					/* translators: %d: minutes */
					__( '%d Minuten', 'wiedenroth-technologies-blockforge' ),
					(int) $comments['author_delete_minutes']
				)
				: __( 'Aus', 'wiedenroth-technologies-blockforge' )
		) . '</p>';
		echo '</div></div>';
	}
	?>
</section>

<?php
if ( $can_edit ) {
	BlockForge_Admin::save_actions( $ui, __( 'Kommentar-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
	echo '</form>';
}
