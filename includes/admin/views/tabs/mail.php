<?php
/**
 * Site-wide mail transport.
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{transport:string,host:string,port:int,encryption:string,username:string,password:string,from_name:string,from_email:string} $mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$blockforge_mail_notice = isset( $_GET['blockforge_mail'] ) ? sanitize_key( wp_unslash( (string) $_GET['blockforge_mail'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<?php if ( 'saved' === $blockforge_mail_notice ) : ?>
	<?php $ui->notice( 'success', __( 'Die E-Mail-Einstellungen sind gespeichert.', 'wiedenroth-technologies-blockforge' ) ); ?>
<?php elseif ( 'tested' === $blockforge_mail_notice ) : ?>
	<?php $ui->notice( 'success', __( 'Einstellungen gespeichert. Die Testmail ist an die Administrator-Adresse unterwegs.', 'wiedenroth-technologies-blockforge' ) ); ?>
<?php elseif ( 'failed' === $blockforge_mail_notice ) : ?>
	<?php $ui->notice( 'error', __( 'Einstellungen gespeichert, aber die Testmail konnte nicht gesendet werden. Host, Port und Anmeldung prüfen.', 'wiedenroth-technologies-blockforge' ) ); ?>
<?php endif; ?>

<form
	method="post"
	action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
	<?php
	if ( $can_edit ) {
		$ui->mark_save_form( 'blockforge-mail-form' );
	}
	?>
>
	<input type="hidden" name="action" value="blockforge_save_mail" />
	<input type="hidden" name="blockforge_mail_action" value="save" />
	<?php wp_nonce_field( 'blockforge_save_mail' ); ?>

	<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
		<?php
		$ui->heading(
			__( 'Versandweg', 'wiedenroth-technologies-blockforge' ),
			__( 'Gilt für die ganze Website, auch für Formulare und den Newsletter. WordPress nutzt den PHP-Mailer des Servers. SMTP schickt über einen Mailserver.', 'wiedenroth-technologies-blockforge' )
		);
		?>
		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Einstellung', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Wert', 'wiedenroth-technologies-blockforge' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Weg', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<label>
								<input type="radio" name="blockforge_mail[transport]" value="wordpress" <?php checked( $mail['transport'], 'wordpress' ); ?> <?php disabled( ! $can_edit ); ?> />
								<?php esc_html_e( 'WordPress-Standard', 'wiedenroth-technologies-blockforge' ); ?>
							</label>
							<br />
							<label>
								<input type="radio" name="blockforge_mail[transport]" value="smtp" <?php checked( $mail['transport'], 'smtp' ); ?> <?php disabled( ! $can_edit ); ?> />
								<?php esc_html_e( 'SMTP', 'wiedenroth-technologies-blockforge' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'SMTP-Host', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Zum Beispiel smtp.example.com.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-host" type="text" name="blockforge_mail[host]" value="<?php echo esc_attr( $mail['host'] ); ?>" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Port', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Üblich: 465 oder 587.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>" id="blockforge-mail-port" type="number" name="blockforge_mail[port]" value="<?php echo esc_attr( (string) $mail['port'] ); ?>" min="1" max="65535" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Verschlüsselung', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Bei Automatisch entscheidet der Port (465 SSL, 587 TLS).', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<select class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>" id="blockforge-mail-encryption" name="blockforge_mail[encryption]" <?php disabled( ! $can_edit ); ?>>
								<option value="auto" <?php selected( $mail['encryption'], 'auto' ); ?>><?php esc_html_e( 'Automatisch (SSL, sonst TLS)', 'wiedenroth-technologies-blockforge' ); ?></option>
								<option value="ssl" <?php selected( $mail['encryption'], 'ssl' ); ?>><?php esc_html_e( 'SSL', 'wiedenroth-technologies-blockforge' ); ?></option>
								<option value="tls" <?php selected( $mail['encryption'], 'tls' ); ?>><?php esc_html_e( 'TLS', 'wiedenroth-technologies-blockforge' ); ?></option>
								<option value="none" <?php selected( $mail['encryption'], 'none' ); ?>><?php esc_html_e( 'Keine', 'wiedenroth-technologies-blockforge' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Benutzername', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leer lassen, wenn der Server keine Anmeldung verlangt.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-user" type="text" name="blockforge_mail[username]" value="<?php echo esc_attr( $mail['username'] ); ?>" autocomplete="off" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Passwort', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-password" type="password" name="blockforge_mail[password]" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== $mail['password'] ? __( 'Gespeichert, zum Ändern neu eintragen', 'wiedenroth-technologies-blockforge' ) : '' ); ?>" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Absendername', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leer lassen übernimmt den WordPress-Standard.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-from-name" type="text" name="blockforge_mail[from_name]" value="<?php echo esc_attr( $mail['from_name'] ); ?>" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Absenderadresse', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leer lassen übernimmt die WordPress-Adresse.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-from" type="email" name="blockforge_mail[from_email]" value="<?php echo esc_attr( $mail['from_email'] ); ?>" <?php disabled( ! $can_edit ); ?> />
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php if ( $can_edit ) : ?>
			<p class="<?php echo esc_attr( $ui->cls( 'actions' ) ); ?>">
				<button type="submit" name="blockforge_mail_action" value="test" class="<?php echo esc_attr( $ui->cls( 'btn', 'secondary' ) ); ?>">
					<?php esc_html_e( 'Testmail senden', 'wiedenroth-technologies-blockforge' ); ?>
				</button>
			</p>
		<?php endif; ?>
	</div>
</form>
<?php
if ( $can_edit ) {
	$ui->render_save_bar( 'blockforge-mail-form', __( 'E-Mail-Einstellungen speichern', 'wiedenroth-technologies-blockforge' ) );
}
