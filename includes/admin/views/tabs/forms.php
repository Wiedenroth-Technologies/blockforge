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

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
	$filter_form = isset( $_GET['form'] ) ? sanitize_key( (string) wp_unslash( $_GET['form'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
	$filter_field = isset( $_GET['field'] ) ? sanitize_key( (string) wp_unslash( $_GET['field'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
	$filter_value = isset( $_GET['value'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['value'] ) ) : '';

	if ( '' !== $inbox_form_id ) {
		$filter_form = $inbox_form_id;
	}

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
	$page = max( 1, $page );

	$available_forms  = BlockForge_Form_Submissions::list_forms( '' !== $inbox_form_id ? array() : $inbox_exclude );
	$form_fields      = '' !== $filter_form ? BlockForge_Form_Submissions::list_form_fields( $filter_form ) : array();
	$selected_field   = null;
	foreach ( $form_fields as $candidate ) {
		if ( (string) $candidate['id'] === $filter_field ) {
			$selected_field = $candidate;
			break;
		}
	}
	if ( null === $selected_field ) {
		$filter_field = '';
		$filter_value = '';
	} elseif ( '' !== $filter_value && BlockForge_Form_Submissions::is_choice_field_type( (string) $selected_field['type'] ) ) {
		if ( ! in_array( $filter_value, $selected_field['values'], true ) ) {
			$filter_value = '';
		}
	}

	$matched_ids = BlockForge_Form_Submissions::query_entry_ids(
		$filter_form,
		$filter_field,
		$filter_value,
		'' !== $inbox_form_id ? array() : $inbox_exclude
	);
	$total_items = count( $matched_ids );
	$per_page    = 20;
	$pages       = max( 1, (int) ceil( $total_items / $per_page ) );
	if ( $page > $pages ) {
		$page = $pages;
	}
	$offset      = ( $page - 1 ) * $per_page;
	$page_ids    = array_slice( $matched_ids, $offset, $per_page );
	$evaluation  = '' !== $filter_form ? BlockForge_Form_Submissions::evaluation_for_form( $filter_form ) : array( 'total' => 0, 'fields' => array() );

	$filter_query = array_filter(
		array(
			'tab'   => $inbox_tab,
			'form'  => $filter_form,
			'field' => $filter_field,
			'value' => $filter_value,
		),
		static fn( $v ): bool => '' !== (string) $v
	);
	$export_url = BlockForge_Form_Submissions::export_url(
		array(
			'tab'   => $inbox_tab,
			'form'  => $filter_form,
			'field' => $filter_field,
			'value' => $filter_value,
		)
	);
	$clear_url = BlockForge_Form_Submissions::admin_url( array( 'tab' => $inbox_tab ) );
	?>
	<?php if ( '' !== $filter_form && array() !== $evaluation['fields'] ) : ?>
		<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
			<?php
			$ui->heading(
				__( 'Form evaluation', 'wiedenroth-technologies-blockforge' ),
				sprintf(
					/* translators: %d: number of submissions */
					_n( '%d submission for this form.', '%d submissions for this form.', $evaluation['total'], 'wiedenroth-technologies-blockforge' ),
					(int) $evaluation['total']
				)
			);
			?>
			<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
				<?php foreach ( $evaluation['fields'] as $eval_field ) : ?>
					<?php
					$eval_type     = sanitize_key( (string) ( $eval_field['type'] ?? '' ) );
					$is_ranking    = ( 'ranking' === $eval_type );
					$table_classes = $is_ranking
						? $ui->cls( 'table', 'ranking' )
						: $ui->cls( 'table' );
					?>
					<div class="<?php echo esc_attr( $ui->cls( 'card__section' ) ); ?>">
						<p class="<?php echo esc_attr( $ui->cls( 'card__text' ) ); ?>">
							<strong><?php echo esc_html( (string) $eval_field['label'] ); ?></strong>
						</p>
					</div>
					<table class="<?php echo esc_attr( $table_classes ); ?>">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Option', 'wiedenroth-technologies-blockforge' ); ?></th>
								<?php if ( $is_ranking ) : ?>
									<th scope="col"><?php esc_html_e( 'First choices', 'wiedenroth-technologies-blockforge' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Avg. place', 'wiedenroth-technologies-blockforge' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Mentions', 'wiedenroth-technologies-blockforge' ); ?></th>
								<?php else : ?>
									<th scope="col"><?php esc_html_e( 'Count', 'wiedenroth-technologies-blockforge' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Share', 'wiedenroth-technologies-blockforge' ); ?></th>
								<?php endif; ?>
								<th scope="col"><?php esc_html_e( 'Submitters', 'wiedenroth-technologies-blockforge' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $eval_field['options'] as $option ) : ?>
								<?php
								$submitter_items = array();
								if ( $is_ranking ) {
									$ranked_names = isset( $option['ranked_names'] ) && is_array( $option['ranked_names'] )
										? $option['ranked_names']
										: array();
									foreach ( $ranked_names as $ranked_name ) {
										if ( ! is_array( $ranked_name ) ) {
											continue;
										}
										$name = trim( (string) ( $ranked_name['name'] ?? '' ) );
										if ( '' === $name ) {
											continue;
										}
										$item = array( 'name' => $name );
										$rank = (int) ( $ranked_name['rank'] ?? 0 );
										if ( $rank > 0 ) {
											$item['rank'] = $rank;
										}
										$submitter_items[] = $item;
									}
								} else {
									$names = isset( $option['names'] ) && is_array( $option['names'] ) ? $option['names'] : array();
									foreach ( $names as $name ) {
										$name = trim( (string) $name );
										if ( '' === $name ) {
											continue;
										}
										$submitter_items[] = array( 'name' => $name );
									}
								}
								$submitter_count = count( $submitter_items );
								?>
								<tr>
									<th scope="row">
										<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>">
											<?php echo esc_html( (string) $option['label'] ); ?>
										</span>
									</th>
									<?php if ( $is_ranking ) : ?>
										<td>
											<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
												<?php echo esc_html( (string) (int) ( $option['first_count'] ?? 0 ) ); ?>
											</span>
										</td>
										<td>
											<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
												<?php echo esc_html( number_format_i18n( (float) ( $option['avg_rank'] ?? 0 ), 1 ) ); ?>
											</span>
										</td>
										<td>
											<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
												<?php
												echo esc_html(
													sprintf(
														/* translators: 1: mention count, 2: percentage share */
														__( '%1$d (%2$s%%)', 'wiedenroth-technologies-blockforge' ),
														(int) $option['count'],
														number_format_i18n( (float) $option['percent'], 1 )
													)
												);
												?>
											</span>
										</td>
									<?php else : ?>
										<td>
											<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
												<?php echo esc_html( (string) (int) $option['count'] ); ?>
											</span>
										</td>
										<td>
											<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
												<?php echo esc_html( number_format_i18n( (float) $option['percent'], 1 ) . '%' ); ?>
											</span>
										</td>
									<?php endif; ?>
									<td class="<?php echo esc_attr( $ui->cls( 'table__names-cell' ) ); ?>">
										<?php if ( 0 === $submitter_count ) : ?>
											<span class="<?php echo esc_attr( $ui->cls( 'table__empty' ) ); ?>"></span>
										<?php else : ?>
											<?php
											$submitters_json = wp_json_encode( $submitter_items );
											if ( false === $submitters_json ) {
												$submitters_json = '[]';
											}
											?>
											<button
												type="button"
												class="<?php echo esc_attr( $ui->cls( 'table__submitters-btn' ) ); ?>"
												data-wt-submitters
												data-wt-option="<?php echo esc_attr( (string) $option['label'] ); ?>"
												data-wt-field="<?php echo esc_attr( (string) $eval_field['label'] ); ?>"
												data-wt-items="<?php echo esc_attr( $submitters_json ); ?>"
											>
												<?php
												echo esc_html(
													sprintf(
														/* translators: %d: number of submitters */
														_n( '%d submitter', '%d submitters', $submitter_count, 'wiedenroth-technologies-blockforge' ),
														$submitter_count
													)
												);
												?>
											</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>
			</div>
			<dialog
				class="<?php echo esc_attr( $ui->cls( 'dialog' ) ); ?>"
				data-wt-submitters-dialog
				aria-labelledby="blockforge-submitters-title"
			>
				<div class="<?php echo esc_attr( $ui->cls( 'dialog__panel', 'submitters' ) ); ?>" data-wt-submitters-panel>
					<div class="<?php echo esc_attr( $ui->cls( 'dialog__head' ) ); ?>">
						<div>
							<h2
								class="<?php echo esc_attr( $ui->cls( 'dialog__title' ) ); ?>"
								id="blockforge-submitters-title"
								data-wt-submitters-title
							></h2>
							<p class="<?php echo esc_attr( $ui->cls( 'dialog__text' ) ); ?>" data-wt-submitters-meta></p>
						</div>
						<button
							type="button"
							class="<?php echo esc_attr( $ui->cls( 'dialog__close' ) ); ?>"
							data-wt-submitters-close
							aria-label="<?php esc_attr_e( 'Close', 'wiedenroth-technologies-blockforge' ); ?>"
						>&times;</button>
					</div>
					<div class="<?php echo esc_attr( $ui->cls( 'dialog__body' ) ); ?>">
						<ul class="<?php echo esc_attr( $ui->cls( 'submitters-list' ) ); ?>" data-wt-submitters-list></ul>
					</div>
					<div class="<?php echo esc_attr( $ui->cls( 'dialog__footer' ) ); ?>">
						<button
							type="button"
							class="<?php echo esc_attr( $ui->cls( 'btn', 'secondary' ) ); ?>"
							data-wt-submitters-close
						>
							<?php esc_html_e( 'Close', 'wiedenroth-technologies-blockforge' ); ?>
						</button>
					</div>
				</div>
			</dialog>
		</div>
	<?php endif; ?>

	<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
		<?php $ui->heading( $inbox_heading, $inbox_description ); ?>
		<form class="<?php echo esc_attr( $ui->cls( 'toolbar' ) ); ?>" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( BLOCKFORGE_SLUG ); ?>" />
			<input type="hidden" name="tab" value="<?php echo esc_attr( $inbox_tab ); ?>" />
			<div class="<?php echo esc_attr( $ui->cls( 'toolbar__fields' ) ); ?>">
				<?php if ( '' === $inbox_form_id ) : ?>
					<label class="screen-reader-text" for="blockforge-filter-form"><?php esc_html_e( 'Form', 'wiedenroth-technologies-blockforge' ); ?></label>
					<select class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>" name="form" id="blockforge-filter-form">
						<option value=""><?php esc_html_e( 'All forms', 'wiedenroth-technologies-blockforge' ); ?></option>
						<?php foreach ( $available_forms as $form_row ) : ?>
							<option value="<?php echo esc_attr( (string) $form_row['id'] ); ?>" <?php selected( $filter_form, (string) $form_row['id'] ); ?>>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: form label, 2: submission count */
										__( '%1$s (%2$d)', 'wiedenroth-technologies-blockforge' ),
										(string) $form_row['label'],
										(int) $form_row['count']
									)
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="hidden" name="form" value="<?php echo esc_attr( $filter_form ); ?>" />
				<?php endif; ?>

				<?php if ( '' !== $filter_form && array() !== $form_fields ) : ?>
					<label class="screen-reader-text" for="blockforge-filter-field"><?php esc_html_e( 'Field', 'wiedenroth-technologies-blockforge' ); ?></label>
					<select class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>" name="field" id="blockforge-filter-field">
						<option value=""><?php esc_html_e( 'All fields', 'wiedenroth-technologies-blockforge' ); ?></option>
						<?php foreach ( $form_fields as $field_row ) : ?>
							<option value="<?php echo esc_attr( (string) $field_row['id'] ); ?>" <?php selected( $filter_field, (string) $field_row['id'] ); ?>>
								<?php echo esc_html( (string) $field_row['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>

				<?php if ( null !== $selected_field ) : ?>
					<?php if ( BlockForge_Form_Submissions::is_choice_field_type( (string) $selected_field['type'] ) && array() !== $selected_field['values'] ) : ?>
						<label class="screen-reader-text" for="blockforge-filter-value"><?php esc_html_e( 'Value', 'wiedenroth-technologies-blockforge' ); ?></label>
						<select class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>" name="value" id="blockforge-filter-value">
							<option value=""><?php esc_html_e( 'All values', 'wiedenroth-technologies-blockforge' ); ?></option>
							<?php foreach ( $selected_field['values'] as $value_option ) : ?>
								<option value="<?php echo esc_attr( (string) $value_option ); ?>" <?php selected( $filter_value, (string) $value_option ); ?>>
									<?php echo esc_html( (string) $value_option ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<label class="screen-reader-text" for="blockforge-filter-value"><?php esc_html_e( 'Value', 'wiedenroth-technologies-blockforge' ); ?></label>
						<input
							class="<?php echo esc_attr( $ui->cls( 'select' ) ); ?>"
							type="text"
							name="value"
							id="blockforge-filter-value"
							value="<?php echo esc_attr( $filter_value ); ?>"
							placeholder="<?php esc_attr_e( 'Field value', 'wiedenroth-technologies-blockforge' ); ?>"
						/>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<div class="<?php echo esc_attr( $ui->cls( 'toolbar__actions' ) ); ?>">
				<?php $ui->button( __( 'Apply filter', 'wiedenroth-technologies-blockforge' ), 'secondary', 'submit' ); ?>
				<?php if ( '' !== $filter_form || '' !== $filter_field || '' !== $filter_value ) : ?>
					<?php $ui->button( __( 'Reset', 'wiedenroth-technologies-blockforge' ), 'ghost', 'button', $clear_url ); ?>
				<?php endif; ?>
				<?php $ui->button( __( 'Export CSV', 'wiedenroth-technologies-blockforge' ), 'primary', 'button', $export_url ); ?>
			</div>
		</form>
		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<?php if ( array() === $page_ids ) : ?>
				<?php
				BlockForge_Admin::empty_state(
					$ui,
					__( 'No form submissions yet.', 'wiedenroth-technologies-blockforge' ),
					'' !== $filter_form || '' !== $filter_field || '' !== $filter_value
						? __( 'No submissions match the current filter.', 'wiedenroth-technologies-blockforge' )
						: __( 'Submissions appear here when visitors submit forms.', 'wiedenroth-technologies-blockforge' ),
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
						<?php foreach ( $page_ids as $post_id ) : ?>
							<?php
							$post_id = (int) $post_id;
							$post    = get_post( $post_id );
							if ( ! $post instanceof WP_Post ) {
								continue;
							}
							$title = get_the_title( $post );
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
								array_merge(
									$filter_query,
									array( 'entry' => $post_id )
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
										<?php echo esc_html( BlockForge_Form_Submissions::format_datetime( (string) $post->post_date ) ); ?>
									</span>
								</td>
								<td>
									<div class="<?php echo esc_attr( $ui->cls( 'table__actions' ) ); ?>">
										<a class="<?php echo esc_attr( $ui->cls( 'table__action' ) ); ?>" href="<?php echo esc_url( $entry_url ); ?>"><?php esc_html_e( 'Open', 'wiedenroth-technologies-blockforge' ); ?></a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php if ( $total_items > 0 ) : ?>
			<div class="<?php echo esc_attr( $ui->cls( 'card__footer' ) ); ?>">
				<?php
				$pagination_args = array(
					'tab' => $inbox_tab,
				);
				if ( '' !== $filter_form ) {
					$pagination_args['form'] = $filter_form;
				}
				if ( '' !== $filter_field ) {
					$pagination_args['field'] = $filter_field;
				}
				if ( '' !== $filter_value ) {
					$pagination_args['value'] = $filter_value;
				}
				$ui->pagination(
					$page,
					$pages,
					$total_items,
					$per_page,
					array(
						'base' => add_query_arg(
							array_merge(
								$pagination_args,
								array( 'paged' => '%#%' )
							)
						),
					)
				);
				?>
			</div>
		<?php endif; ?>
	</div>
	<?php
};
