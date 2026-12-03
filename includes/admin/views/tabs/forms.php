<?php
/**
 * Form submissions inbox inside the BlockForge screen.
 *
 * Optional context vars (set by custom tab views before include):
 * - $inbox_tab (string) admin tab slug
 * - $inbox_form_id (string) only this form ID
 * - $inbox_exclude_form_ids (list<string>) exclude these form IDs
 * - $inbox_heading (string)
 * - $inbox_description (string)
 *
 * @package BlockForge
 *
 * @var Wt_Admin_Ui $ui
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$inbox_tab         = isset( $inbox_tab ) ? sanitize_key( (string) $inbox_tab ) : 'forms';
$inbox_form_id     = isset( $inbox_form_id ) ? sanitize_key( (string) $inbox_form_id ) : '';
$inbox_heading     = isset( $inbox_heading ) ? (string) $inbox_heading : __( 'Formulare', 'wiedenroth-technologies-blockforge' );
$inbox_description = isset( $inbox_description ) ? (string) $inbox_description : __( 'Eingänge von Formular-Blöcken auf der Website. Benachrichtigungen gehen weiterhin per E-Mail raus. Gespeicherte Eingänge werden nach einem Jahr automatisch gelöscht (außer dauerhaft markierte).', 'wiedenroth-technologies-blockforge' );
$inbox_exclude     = isset( $inbox_exclude_form_ids ) && is_array( $inbox_exclude_form_ids )
	? array_values( array_filter( array_map( 'sanitize_key', $inbox_exclude_form_ids ) ) )
	: array();

/**
 * Exclude form IDs from the generic forms inbox.
 *
 * @param list<string> $exclude Form IDs.
 * @param string       $tab     Active tab.
 */
if ( 'forms' === $inbox_tab && '' === $inbox_form_id ) {
	$filtered = apply_filters( 'blockforge_form_inbox_exclude_form_ids', $inbox_exclude, $inbox_tab );
	if ( is_array( $filtered ) ) {
		$inbox_exclude = array_values( array_filter( array_map( 'sanitize_key', $filtered ) ) );
	}
}

$list_url = BlockForge_Form_Submissions::admin_url( array( 'tab' => $inbox_tab ) );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$notice = isset( $_GET['blockforge_forms'] ) ? sanitize_key( (string) wp_unslash( $_GET['blockforge_forms'] ) ) : '';

if ( 'deleted' === $notice ) {
	$ui->notice( 'success', __( 'Eingang gelöscht.', 'wiedenroth-technologies-blockforge' ) );
}

if ( $entry_id > 0 ) {
	$entry = get_post( $entry_id );
	if ( ! $entry instanceof WP_Post || BlockForge_Form_Submissions::POST_TYPE !== $entry->post_type ) {
		$ui->notice( 'error', __( 'Diesen Eingang gibt es nicht mehr.', 'wiedenroth-technologies-blockforge' ) );
		$entry_id = 0;
	} else {
		$form_id = (string) get_post_meta( $entry->ID, '_wtbf_form_id', true );
		if ( '' !== $inbox_form_id && $form_id !== $inbox_form_id ) {
			$ui->notice( 'error', __( 'Dieser Eingang gehört nicht zu diesem Bereich.', 'wiedenroth-technologies-blockforge' ) );
			$entry_id = 0;
		} elseif ( '' === $inbox_form_id && in_array( sanitize_key( $form_id ), $inbox_exclude, true ) ) {
			$ui->notice( 'error', __( 'Dieser Eingang wird in einem eigenen Bereich angezeigt.', 'wiedenroth-technologies-blockforge' ) );
			$entry_id = 0;
		}
	}
}

if ( $entry_id > 0 ) {
	$entry = get_post( $entry_id );
	if ( $entry instanceof WP_Post ) {
		$form_id   = (string) get_post_meta( $entry->ID, '_wtbf_form_id', true );
		$page_id   = (int) get_post_meta( $entry->ID, '_wtbf_form_post_id', true );
		$subject   = (string) get_post_meta( $entry->ID, '_wtbf_form_subject', true );
		$recipient = (string) get_post_meta( $entry->ID, '_wtbf_form_recipient', true );
		$mailed    = '1' === (string) get_post_meta( $entry->ID, '_wtbf_form_mailed', true );
		$retained  = BlockForge_Form_Submissions::entry_is_retained( $entry->ID );
		$ip        = (string) get_post_meta( $entry->ID, '_wtbf_form_ip', true );
		$fields    = get_post_meta( $entry->ID, '_wtbf_form_fields', true );
		$fields    = is_array( $fields ) ? $fields : array();
		$delete_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=blockforge_delete_form_entry&entry=' . $entry->ID . '&tab=' . rawurlencode( $inbox_tab ) ),
			'blockforge_delete_form_entry_' . $entry->ID
		);
		?>
		<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
			<?php
			$ui->heading(
				get_the_title( $entry ) ?: __( 'Formulareingang', 'wiedenroth-technologies-blockforge' ),
				BlockForge_Form_Submissions::format_datetime( (string) $entry->post_date )
			);
			?>
			<p class="<?php echo esc_attr( $ui->cls( 'actions' ) ); ?>">
				<?php $ui->button( __( 'Zurück zur Liste', 'wiedenroth-technologies-blockforge' ), 'secondary', 'button', $list_url ); ?>
				<?php $ui->button( __( 'Löschen', 'wiedenroth-technologies-blockforge' ), 'danger', 'button', $delete_url ); ?>
				<?php
				/**
				 * Extra action controls on a form-entry detail screen.
				 *
				 * @param WP_Post              $entry Entry.
				 * @param list<array<string,mixed>> $fields Stored field rows.
				 * @param string               $tab   Active admin tab.
				 * @param Wt_Admin_Ui          $ui    UI helper.
				 */
				do_action( 'blockforge_form_entry_detail_actions', $entry, $fields, $inbox_tab, $ui );
				?>
			</p>
			<?php
			/**
			 * Extra panels below the action row (e.g. site-specific workflows).
			 *
			 * @param WP_Post                   $entry Entry.
			 * @param list<array<string,mixed>> $fields Stored field rows.
			 * @param string                    $tab   Active admin tab.
			 * @param Wt_Admin_Ui               $ui    UI helper.
			 */
			do_action( 'blockforge_form_entry_detail_after_actions', $entry, $fields, $inbox_tab, $ui );
			?>
			<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
				<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Formular-ID', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td><?php echo esc_html( '' !== $form_id ? $form_id : '—' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Betreff', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td><?php echo esc_html( '' !== $subject ? $subject : '—' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Empfänger', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td><?php echo esc_html( '' !== $recipient ? $recipient : '—' ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Seite', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td>
								<?php if ( $page_id > 0 ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $page_id ) ); ?>"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
									·
									<a href="<?php echo esc_url( (string) get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ansehen', 'wiedenroth-technologies-blockforge' ); ?></a>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'E-Mail versendet', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td><?php echo esc_html( $mailed ? __( 'Ja', 'wiedenroth-technologies-blockforge' ) : __( 'Nein', 'wiedenroth-technologies-blockforge' ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Aufbewahrung', 'wiedenroth-technologies-blockforge' ); ?></th>
							<td><?php echo esc_html( $retained ? __( 'Dauerhaft (keine Auto-Löschung)', 'wiedenroth-technologies-blockforge' ) : __( 'Standard (1 Jahr)', 'wiedenroth-technologies-blockforge' ) ); ?></td>
						</tr>
						<?php if ( '' !== $ip ) : ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'IP', 'wiedenroth-technologies-blockforge' ); ?></th>
								<td><?php echo esc_html( $ip ); ?></td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php $ui->heading( __( 'Felder', 'wiedenroth-technologies-blockforge' ) ); ?>
			<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
				<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Feld', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Wert', 'wiedenroth-technologies-blockforge' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( array() === $fields ) : ?>
							<tr>
								<td colspan="2"><?php esc_html_e( 'Keine Felder gespeichert.', 'wiedenroth-technologies-blockforge' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $fields as $row ) : ?>
								<?php
								if ( ! is_array( $row ) ) {
									continue;
								}
								$label = isset( $row['label'] ) ? (string) $row['label'] : (string) ( $row['id'] ?? '' );
								$value = isset( $row['value'] ) ? (string) $row['value'] : '';
								?>
								<tr>
									<th scope="row"><?php echo esc_html( $label ); ?></th>
									<td style="white-space:pre-wrap"><?php echo esc_html( $value ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
		return;
	}
}

$page = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$query_args = array(
	'post_type'      => BlockForge_Form_Submissions::POST_TYPE,
	'post_status'    => 'publish',
	'posts_per_page' => 20,
	'paged'          => max( 1, $page ),
	'orderby'        => 'date',
	'order'          => 'DESC',
);

$meta_query = array();
if ( '' !== $inbox_form_id ) {
	$meta_query[] = array(
		'key'   => '_wtbf_form_id',
		'value' => $inbox_form_id,
	);
} elseif ( array() !== $inbox_exclude ) {
	foreach ( $inbox_exclude as $exclude_id ) {
		$meta_query[] = array(
			'key'     => '_wtbf_form_id',
			'value'   => $exclude_id,
			'compare' => '!=',
		);
	}
}
if ( array() !== $meta_query ) {
	if ( count( $meta_query ) > 1 ) {
		$meta_query['relation'] = 'AND';
	}
	$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
}

$query = new WP_Query( $query_args );
$pages = max( 1, (int) $query->max_num_pages );
?>
<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
	<?php $ui->heading( $inbox_heading, $inbox_description ); ?>
	<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
		<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Eingang', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Formular', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'E-Mail', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Versendet', 'wiedenroth-technologies-blockforge' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Datum', 'wiedenroth-technologies-blockforge' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $query->have_posts() ) : ?>
					<tr>
						<td colspan="5"><?php esc_html_e( 'Noch keine Formulareingänge.', 'wiedenroth-technologies-blockforge' ); ?></td>
					</tr>
				<?php else : ?>
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						$post_id = (int) get_the_ID();
						$title   = get_the_title();
						if ( '' === $title ) {
							$title = __( 'Formulareingang', 'wiedenroth-technologies-blockforge' );
						}
						$row_form_id = (string) get_post_meta( $post_id, '_wtbf_form_id', true );
						$subject     = (string) get_post_meta( $post_id, '_wtbf_form_subject', true );
						$email       = (string) get_post_meta( $post_id, '_wtbf_form_email', true );
						$mailed      = '1' === (string) get_post_meta( $post_id, '_wtbf_form_mailed', true );
						$form        = '' !== $subject ? $subject : $row_form_id;
						?>
						<tr>
							<td>
								<a href="<?php echo esc_url( BlockForge_Form_Submissions::admin_url( array( 'tab' => $inbox_tab, 'entry' => $post_id ) ) ); ?>"><?php echo esc_html( $title ); ?></a>
							</td>
							<td><?php echo esc_html( '' !== $form ? $form : '—' ); ?></td>
							<td><?php echo '' !== $email ? esc_html( $email ) : '—'; ?></td>
							<td><?php $ui->badge( $mailed ? 'ok' : 'warn', $mailed ? __( 'Ja', 'wiedenroth-technologies-blockforge' ) : __( 'Nein', 'wiedenroth-technologies-blockforge' ) ); ?></td>
							<td><?php echo esc_html( BlockForge_Form_Submissions::format_datetime( (string) get_post_time( 'Y-m-d H:i:s', false ) ) ); ?></td>
						</tr>
					<?php endwhile; ?>
					<?php wp_reset_postdata(); ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
	$ui->pagination(
		max( 1, $page ),
		$pages,
		(int) $query->found_posts,
		20,
		array(
			'base' => add_query_arg(
				array(
					'tab'   => $inbox_tab,
					'paged' => '%#%',
				)
			),
		)
	);
	?>
</div>
