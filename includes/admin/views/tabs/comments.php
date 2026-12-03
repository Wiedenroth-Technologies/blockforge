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
	echo '<form method="post" action="options.php" ';
	$ui->mark_save_form( 'blockforge-comments-form' );
	echo '>';
	settings_fields( 'blockforge_comments_group' );
}
?>

<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Kommentare', 'wiedenroth-technologies-blockforge' ),
		__( 'Zentraler Schalter für Diskussionen unter Beiträgen. Seiten bleiben ohne Kommentare.', 'wiedenroth-technologies-blockforge' ),
		__( 'Empfohlen: nur eingeloggte Mitglieder. Accounts kommen über MemberGate (zahlende Mitglieder).', 'wiedenroth-technologies-blockforge' )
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
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Kommentare', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Aus: unter keinem Beitrag erscheinen Kommentare oder Formulare.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $comments['enabled'] ) ? 'ok' : 'off',
							! empty( $comments['enabled'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[enabled]" value="0" />
							<?php
							$ui->toggle(
								$opt . '[enabled]',
								! empty( $comments['enabled'] ),
								__( 'Kommentare auf der Website erlauben', 'wiedenroth-technologies-blockforge' ),
								'blockforge-comments-enabled'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Nur Mitglieder', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Unabhängig davon, was Gäste unter dem Beitrag sehen dürfen.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $comments['logged_in_only'] ) ? 'ok' : 'off',
							! empty( $comments['logged_in_only'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[logged_in_only]" value="0" />
							<?php
							$ui->toggle(
								$opt . '[logged_in_only]',
								! empty( $comments['logged_in_only'] ),
								__( 'Nur eingeloggte Nutzer dürfen schreiben', 'wiedenroth-technologies-blockforge' ),
								'blockforge-comments-logged-in'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<?php
				$guest_visibility = (string) ( $comments['guest_visibility'] ?? 'comments_and_notice' );
				$choices          = BlockForge_Comments::guest_visibility_choices();
				?>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Sichtbarkeit für Gäste', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Steuert, was nicht eingeloggte Besucher unter dem Beitrag sehen.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( $choices[ $guest_visibility ] ?? $guest_visibility ); ?></span>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<?php foreach ( $choices as $value => $label ) : ?>
								<label style="display:flex;gap:0.5rem;align-items:flex-start;margin:0.35rem 0;">
									<input type="radio" name="<?php echo esc_attr( $opt ); ?>[guest_visibility]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $guest_visibility, $value ); ?> />
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</td>
					<?php endif; ?>
				</tr>
			</tbody>
		</table>
	</div>
</div>

<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Inhaltstypen', 'wiedenroth-technologies-blockforge' ),
		__( 'Wo Kommentare möglich sind. Beim Speichern werden bestehende Beiträge dieser Typen freigeschaltet.', 'wiedenroth-technologies-blockforge' )
	);
	?>
	<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
		<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Typ', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
					<?php if ( $can_edit ) : ?>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Aktivieren', 'wiedenroth-technologies-blockforge' ); ?></span></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach (
					array(
						'post'        => array(
							'label' => __( 'Beiträge', 'wiedenroth-technologies-blockforge' ),
							'desc'  => __( 'Standard-Beiträge (post)', 'wiedenroth-technologies-blockforge' ),
						),
						'esc_article' => array(
							'label' => __( 'ESC-Beiträge', 'wiedenroth-technologies-blockforge' ),
							'desc'  => __( 'ESC-Artikel (esc_article)', 'wiedenroth-technologies-blockforge' ),
						),
					) as $key => $meta
				) :
					$is_on = ! empty( $comments[ $key ] );
					?>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( $meta['label'] ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( $meta['desc'] ); ?></span>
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
								<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $key ); ?>]" value="0" />
								<?php
								$ui->toggle(
									$opt . '[' . $key . ']',
									$is_on,
									$meta['desc'],
									'blockforge-comments-' . $key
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

<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php
	$ui->heading(
		__( 'Verhalten', 'wiedenroth-technologies-blockforge' ),
		__( 'Moderation, Antworten und automatisches Schließen.', 'wiedenroth-technologies-blockforge' )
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
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Antworten', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Verschachtelte Antworten erlauben', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $comments['threading'] ) ? 'ok' : 'off',
							! empty( $comments['threading'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[threading]" value="0" />
							<?php
							$ui->toggle(
								$opt . '[threading]',
								! empty( $comments['threading'] ),
								__( 'Verschachtelte Antworten erlauben', 'wiedenroth-technologies-blockforge' ),
								'blockforge-comments-threading'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Freigabe', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Jeder Kommentar wartet auf Freigabe durch die Redaktion.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<?php
						$ui->badge(
							! empty( $comments['moderation'] ) ? 'ok' : 'off',
							! empty( $comments['moderation'] ) ? __( 'Aktiv', 'wiedenroth-technologies-blockforge' ) : __( 'Aus', 'wiedenroth-technologies-blockforge' )
						);
						?>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[moderation]" value="0" />
							<?php
							$ui->toggle(
								$opt . '[moderation]',
								! empty( $comments['moderation'] ),
								__( 'Neue Kommentare vor Veröffentlichung prüfen', 'wiedenroth-technologies-blockforge' ),
								'blockforge-comments-moderation'
							);
							?>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Automatisch schließen', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Tage nach Veröffentlichung. 0 = nie schließen.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
							<?php
							echo esc_html(
								(int) $comments['close_after_days'] > 0
									? sprintf(
										/* translators: %d: days */
										__( '%d Tage', 'wiedenroth-technologies-blockforge' ),
										(int) $comments['close_after_days']
									)
									: __( 'Nie', 'wiedenroth-technologies-blockforge' )
							);
							?>
						</span>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input
								class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
								type="number"
								name="<?php echo esc_attr( $opt ); ?>[close_after_days]"
								value="<?php echo esc_attr( (string) (int) $comments['close_after_days'] ); ?>"
								min="0"
								max="3650"
							/>
						</td>
					<?php endif; ?>
				</tr>
				<tr>
					<th scope="row">
						<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Selbst löschen', 'wiedenroth-technologies-blockforge' ); ?></span>
						<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Minuten für Autoren. 0 = aus.', 'wiedenroth-technologies-blockforge' ); ?></span>
					</th>
					<td>
						<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
							<?php
							echo esc_html(
								(int) $comments['author_delete_minutes'] > 0
									? sprintf(
										/* translators: %d: minutes */
										__( '%d Minuten', 'wiedenroth-technologies-blockforge' ),
										(int) $comments['author_delete_minutes']
									)
									: __( 'Aus', 'wiedenroth-technologies-blockforge' )
							);
							?>
						</span>
					</td>
					<?php if ( $can_edit ) : ?>
						<td>
							<input
								class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
								type="number"
								name="<?php echo esc_attr( $opt ); ?>[author_delete_minutes]"
								value="<?php echo esc_attr( (string) (int) $comments['author_delete_minutes'] ); ?>"
								min="0"
								max="10080"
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
	$ui->render_save_bar( 'blockforge-comments-form', __( 'Kommentar-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
}
