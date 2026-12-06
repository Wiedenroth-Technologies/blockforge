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
 * @var BlockForge_Admin_Ui $ui
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

	$inbox_tab         = isset( $inbox_tab ) ? sanitize_key( (string) $inbox_tab ) : 'forms';
	$inbox_form_id     = isset( $inbox_form_id ) ? sanitize_key( (string) $inbox_form_id ) : '';
	$inbox_heading     = isset( $inbox_heading ) ? (string) $inbox_heading : __( 'Forms', 'wiedenroth-technologies-blockforge' );
	$inbox_description = isset( $inbox_description ) ? (string) $inbox_description : __( 'Submissions from form blocks on the website. Notifications are still sent by email. Saved submissions are automatically deleted after one year unless marked as permanent.', 'wiedenroth-technologies-blockforge' );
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
		$ui->notice( 'success', __( 'Submission deleted.', 'wiedenroth-technologies-blockforge' ) );
	}

	if ( $entry_id > 0 ) {
		$entry = get_post( $entry_id );
		if ( ! $entry instanceof WP_Post || BlockForge_Form_Submissions::POST_TYPE !== $entry->post_type ) {
			$ui->notice( 'error', __( 'This submission no longer exists.', 'wiedenroth-technologies-blockforge' ) );
			$entry_id = 0;
		} else {
			$form_id = (string) get_post_meta( $entry->ID, '_wtbf_form_id', true );
			if ( '' !== $inbox_form_id && $form_id !== $inbox_form_id ) {
				$ui->notice( 'error', __( 'This submission does not belong to this section.', 'wiedenroth-technologies-blockforge' ) );
				$entry_id = 0;
			} elseif ( '' === $inbox_form_id && in_array( sanitize_key( $form_id ), $inbox_exclude, true ) ) {
				$ui->notice( 'error', __( 'This submission is displayed in a separate section.', 'wiedenroth-technologies-blockforge' ) );
				$entry_id = 0;
			}
		}
	}

	if ( $entry_id > 0 ) {
		$entry = get_post( $entry_id );
		if ( $entry instanceof WP_Post ) {
			$form_id    = (string) get_post_meta( $entry->ID, '_wtbf_form_id', true );
			$page_id    = (int) get_post_meta( $entry->ID, '_wtbf_form_post_id', true );
			$subject    = (string) get_post_meta( $entry->ID, '_wtbf_form_subject', true );
			$recipient  = (string) get_post_meta( $entry->ID, '_wtbf_form_recipient', true );
			$mailed     = '1' === (string) get_post_meta( $entry->ID, '_wtbf_form_mailed', true );
			$retained   = BlockForge_Form_Submissions::entry_is_retained( $entry->ID );
			$ip         = (string) get_post_meta( $entry->ID, '_wtbf_form_ip', true );
			$fields     = get_post_meta( $entry->ID, '_wtbf_form_fields', true );
			$fields     = is_array( $fields ) ? $fields : array();
			$delete_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=blockforge_delete_form_entry&entry=' . $entry->ID . '&tab=' . rawurlencode( $inbox_tab ) ),
				'blockforge_delete_form_entry_' . $entry->ID
			);
			$entry_title = get_the_title( $entry );
			if ( '' === $entry_title ) {
				$entry_title = __( 'Form submission', 'wiedenroth-technologies-blockforge' );
			}
			?>
			<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
				<?php
				$ui->heading(
					$entry_title,
					BlockForge_Form_Submissions::format_datetime( (string) $entry->post_date )
				);
				?>
				<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
					<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Information', 'wiedenroth-technologies-blockforge' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Value', 'wiedenroth-technologies-blockforge' ); ?></th>
								<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wiedenroth-technologies-blockforge' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Form ID', 'wiedenroth-technologies-blockforge' ); ?></span>
								</th>
								<td><?php echo esc_html( '' !== $form_id ? $form_id : '—' ); ?></td>
								<td>
									<div class="<?php echo esc_attr( $ui->cls( 'table__actions' ) ); ?>">
										<a class="<?php echo esc_attr( $ui->cls( 'table__action' ) ); ?>" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Back to list', 'wiedenroth-technologies-blockforge' ); ?></a>
										<a class="<?php echo esc_attr( $ui->cls( 'table__action', 'danger' ) ); ?>" href="<?php echo esc_url( $delete_url ); ?>"><?php esc_html_e( 'Delete', 'wiedenroth-technologies-blockforge' ); ?></a>
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Subject', 'wiedenroth-technologies-blockforge' ); ?></span>
								</th>
								<td><?php echo esc_html( '' !== $subject ? $subject : '—' ); ?></td>
								<td></td>
							</tr>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Recipient', 'wiedenroth-technologies-blockforge' ); ?></span>
								</th>
								<td><?php echo esc_html( '' !== $recipient ? $recipient : '—' ); ?></td>
								<td></td>
							</tr>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Page', 'wiedenroth-technologies-blockforge' ); ?></span>
								</th>
								<td>
									<?php if ( $page_id > 0 ) : ?>
										<?php echo esc_html( get_the_title( $page_id ) ); ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $page_id > 0 ) : ?>
										<div class="<?php echo esc_attr( $ui->cls( 'table__actions' ) ); ?>">
											<a class="<?php echo esc_attr( $ui->cls( 'table__action' ) ); ?>" href="<?php echo esc_url( (string) get_edit_post_link( $page_id ) ); ?>"><?php esc_html_e( 'Edit', 'wiedenroth-technologies-blockforge' ); ?></a>
											<a class="<?php echo esc_attr( $ui->cls( 'table__action' ) ); ?>" href="<?php echo esc_url( (string) get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'wiedenroth-technologies-blockforge' ); ?></a>
										</div>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Email sent', 'wiedenroth-technologies-blockforge' ); ?></span>
								</th>
								<td>
									<?php $ui->badge( $mailed ? 'ok' : 'warn', $mailed ? __( 'Yes', 'wiedenroth-technologies-blockforge' ) : __( 'No', 'wiedenroth-technologies-blockforge' ) ); ?>
								</td>
								<td></td>
							</tr>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Retention', 'wiedenroth-technologies-blockforge' ); ?></span>
									<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>">
										<?php echo esc_html( $retained ? __( 'No automatic deletion', 'wiedenroth-technologies-blockforge' ) : __( 'Default: 1 year', 'wiedenroth-technologies-blockforge' ) ); ?>
									</span>
								</th>
								<td>
									<?php $ui->badge( $retained ? 'ok' : 'off', $retained ? __( 'Permanent', 'wiedenroth-technologies-blockforge' ) : __( 'Default', 'wiedenroth-technologies-blockforge' ) ); ?>
								</td>
								<td></td>
							</tr>
							<?php if ( '' !== $ip ) : ?>
								<tr>
									<th scope="row">
										<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'IP', 'wiedenroth-technologies-blockforge' ); ?></span>
									</th>
									<td><span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>"><?php echo esc_html( $ip ); ?></span></td>
									<td></td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
				<?php
				/**
				 * Extra action controls on a form-entry detail screen.
				 *
				 * @param WP_Post                   $entry  Entry.
				 * @param list<array<string,mixed>> $fields Stored field rows.
				 * @param string                    $tab    Active admin tab.
				 * @param BlockForge_Admin_Ui               $ui     UI helper.
				 */
				do_action( 'blockforge_form_entry_detail_actions', $entry, $fields, $inbox_tab, $ui );
				/**
				 * Extra panels below the action row (e.g. site-specific workflows).
				 *
				 * @param WP_Post                   $entry  Entry.
				 * @param list<array<string,mixed>> $fields Stored field rows.
				 * @param string                    $tab    Active admin tab.
				 * @param BlockForge_Admin_Ui               $ui     UI helper.
				 */
				do_action( 'blockforge_form_entry_detail_after_actions', $entry, $fields, $inbox_tab, $ui );
				?>
			</div>

			<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
				<?php $ui->heading( __( 'Fields', 'wiedenroth-technologies-blockforge' ) ); ?>
				<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
					<?php if ( array() === $fields ) : ?>
						<?php BlockForge_Admin::empty_state( $ui, __( 'No fields saved.', 'wiedenroth-technologies-blockforge' ), '', 'list' ); ?>
					<?php else : ?>
						<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Field', 'wiedenroth-technologies-blockforge' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Value', 'wiedenroth-technologies-blockforge' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $fields as $row ) : ?>
									<?php
									if ( ! is_array( $row ) ) {
										continue;
									}
									$label = isset( $row['label'] ) ? (string) $row['label'] : (string) ( $row['id'] ?? '' );
									$value = isset( $row['value'] ) ? (string) $row['value'] : '';
									?>
									<tr>
										<th scope="row">
											<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( $label ); ?></span>
										</th>
										<td style="white-space:pre-wrap"><?php echo esc_html( $value ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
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
			<?php if ( ! $query->have_posts() ) : ?>
				<?php
				BlockForge_Admin::empty_state(
					$ui,
					__( 'No form submissions yet.', 'wiedenroth-technologies-blockforge' ),
					__( 'Submissions appear here when visitors submit forms.', 'wiedenroth-technologies-blockforge' ),
					'inbox'
				);
				?>
			<?php else : ?>
				<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Submission', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Sent', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Date', 'wiedenroth-technologies-blockforge' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wiedenroth-technologies-blockforge' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php
						while ( $query->have_posts() ) :
							$query->the_post();
							$post_id = (int) get_the_ID();
							$title   = get_the_title();
							if ( '' === $title ) {
								$title = __( 'Form submission', 'wiedenroth-technologies-blockforge' );
							}
							$row_form_id = (string) get_post_meta( $post_id, '_wtbf_form_id', true );
							$subject     = (string) get_post_meta( $post_id, '_wtbf_form_subject', true );
							$email       = (string) get_post_meta( $post_id, '_wtbf_form_email', true );
							$mailed      = '1' === (string) get_post_meta( $post_id, '_wtbf_form_mailed', true );
							$form        = '' !== $subject ? $subject : $row_form_id;
							$desc_parts  = array_filter(
								array(
									'' !== $form ? $form : '',
									'' !== $email ? $email : '',
								)
							);
							$entry_url   = BlockForge_Form_Submissions::admin_url(
								array(
									'tab'   => $inbox_tab,
									'entry' => $post_id,
								)
							);
							?>
							<tr>
								<th scope="row">
									<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( $title ); ?></span>
									<?php if ( $desc_parts ) : ?>
										<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( implode( ' · ', $desc_parts ) ); ?></span>
									<?php endif; ?>
								</th>
								<td>
									<?php $ui->badge( $mailed ? 'ok' : 'warn', $mailed ? __( 'Yes', 'wiedenroth-technologies-blockforge' ) : __( 'No', 'wiedenroth-technologies-blockforge' ) ); ?>
								</td>
								<td>
									<span class="<?php echo esc_attr( $ui->cls( 'table__date' ) ); ?>">
										<?php echo esc_html( BlockForge_Form_Submissions::format_datetime( (string) get_post_time( 'Y-m-d H:i:s', false ) ) ); ?>
									</span>
								</td>
								<td>
									<div class="<?php echo esc_attr( $ui->cls( 'table__actions' ) ); ?>">
										<a class="<?php echo esc_attr( $ui->cls( 'table__action' ) ); ?>" href="<?php echo esc_url( $entry_url ); ?>"><?php esc_html_e( 'Open', 'wiedenroth-technologies-blockforge' ); ?></a>
									</div>
								</td>
							</tr>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					</tbody>
				</table>
			<?php endif; ?>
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
	<?php
};
