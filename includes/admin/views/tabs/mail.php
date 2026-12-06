<?php
/**
 * Site-wide mail transport.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{transport:string,host:string,port:int,encryption:string,username:string,password:string,from_name:string,from_email:string} $mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

	$blockforge_mail_notice = isset( $_GET['blockforge_mail'] ) ? sanitize_key( wp_unslash( (string) $_GET['blockforge_mail'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<?php if ( 'saved' === $blockforge_mail_notice ) : ?>
		<?php $ui->notice( 'success', __( 'Email settings saved.', 'wiedenroth-technologies-blockforge' ) ); ?>
	<?php elseif ( 'tested' === $blockforge_mail_notice ) : ?>
		<?php $ui->notice( 'success', __( 'Settings saved. The test email is being sent to the administrator address.', 'wiedenroth-technologies-blockforge' ) ); ?>
	<?php elseif ( 'failed' === $blockforge_mail_notice ) : ?>
		<?php $ui->notice( 'error', __( 'Settings saved, but the test email could not be sent. Check the host, port, and login details.', 'wiedenroth-technologies-blockforge' ) ); ?>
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
				__( 'Delivery method', 'wiedenroth-technologies-blockforge' ),
				__( 'Applies to the entire website, including forms and the newsletter. WordPress uses the server’s PHP mailer. SMTP sends through a mail server.', 'wiedenroth-technologies-blockforge' )
			);
			?>
			<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
				<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Setting', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Value', 'wiedenroth-technologies-blockforge' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Path', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<label>
									<input type="radio" name="blockforge_mail[transport]" value="wordpress" <?php checked( $mail['transport'], 'wordpress' ); ?> <?php disabled( ! $can_edit ); ?> />
									<?php esc_html_e( 'WordPress default', 'wiedenroth-technologies-blockforge' ); ?>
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
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'SMTP host', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'For example, smtp.example.com.', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-host" type="text" name="blockforge_mail[host]" value="<?php echo esc_attr( $mail['host'] ); ?>" <?php disabled( ! $can_edit ); ?> />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Port', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Common values: 465 or 587.', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<input class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>" id="blockforge-mail-port" type="number" name="blockforge_mail[port]" value="<?php echo esc_attr( (string) $mail['port'] ); ?>" min="1" max="65535" <?php disabled( ! $can_edit ); ?> />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Encryption', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'In Automatic mode, the port determines the protocol (465 SSL, 587 TLS).', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<select class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>" id="blockforge-mail-encryption" name="blockforge_mail[encryption]" <?php disabled( ! $can_edit ); ?>>
									<option value="auto" <?php selected( $mail['encryption'], 'auto' ); ?>><?php esc_html_e( 'Automatic (SSL, otherwise TLS)', 'wiedenroth-technologies-blockforge' ); ?></option>
									<option value="ssl" <?php selected( $mail['encryption'], 'ssl' ); ?>><?php esc_html_e( 'SSL', 'wiedenroth-technologies-blockforge' ); ?></option>
									<option value="tls" <?php selected( $mail['encryption'], 'tls' ); ?>><?php esc_html_e( 'TLS', 'wiedenroth-technologies-blockforge' ); ?></option>
									<option value="none" <?php selected( $mail['encryption'], 'none' ); ?>><?php esc_html_e( 'None', 'wiedenroth-technologies-blockforge' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Username', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leave blank if the server does not require a login.', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-user" type="text" name="blockforge_mail[username]" value="<?php echo esc_attr( $mail['username'] ); ?>" autocomplete="off" <?php disabled( ! $can_edit ); ?> />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Password', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-password" type="password" name="blockforge_mail[password]" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== $mail['password'] ? __( 'Saved. Enter a new value to change it.', 'wiedenroth-technologies-blockforge' ) : '' ); ?>" <?php disabled( ! $can_edit ); ?> />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'From name', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leave blank to use the WordPress default.', 'wiedenroth-technologies-blockforge' ); ?></span>
							</th>
							<td>
								<input class="<?php echo esc_attr( $ui->cls( 'input' ) ); ?>" id="blockforge-mail-from-name" type="text" name="blockforge_mail[from_name]" value="<?php echo esc_attr( $mail['from_name'] ); ?>" <?php disabled( ! $can_edit ); ?> />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'From address', 'wiedenroth-technologies-blockforge' ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Leave blank to use the WordPress address.', 'wiedenroth-technologies-blockforge' ); ?></span>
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
						<?php esc_html_e( 'Send test email', 'wiedenroth-technologies-blockforge' ); ?>
					</button>
				</p>
			<?php endif; ?>
		</div>
	</form>
	<?php
	if ( $can_edit ) {
		$ui->render_save_bar( 'blockforge-mail-form', __( 'Save email settings', 'wiedenroth-technologies-blockforge' ) );
	}
};
