<?php
/**
 * Site-wide comments settings.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{
 *   enabled:bool,
 *   logged_in_only:bool,
 *   guest_visibility:string,
 *   post_types:array<int, string>,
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


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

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
			__( 'Comments', 'wiedenroth-technologies-blockforge' ),
			__( 'Master toggle for discussions below posts. Pages remain comment-free.', 'wiedenroth-technologies-blockforge' ),
			__( 'Recommended: logged-in members only. Pair with your membership or login plugin if accounts are required.', 'wiedenroth-technologies-blockforge' )
		);
		?>
		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Setting', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
						<?php if ( $can_edit ) : ?>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Control', 'wiedenroth-technologies-blockforge' ); ?></span></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Comments', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Off: comments and forms do not appear below any posts.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $comments['enabled'] ) ? 'ok' : 'off',
								! empty( $comments['enabled'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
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
									__( 'Allow comments on the website', 'wiedenroth-technologies-blockforge' ),
									'blockforge-comments-enabled'
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Members only', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'This applies regardless of what guests may see below the post.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $comments['logged_in_only'] ) ? 'ok' : 'off',
								! empty( $comments['logged_in_only'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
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
									__( 'Only logged-in users can comment', 'wiedenroth-technologies-blockforge' ),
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
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Guest visibility', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Controls what logged-out visitors see below the post.', 'wiedenroth-technologies-blockforge' ); ?></span>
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
			__( 'Content types', 'wiedenroth-technologies-blockforge' ),
			__( 'Specifies where comments are available for new posts. Existing posts keep their individual comment setting.', 'wiedenroth-technologies-blockforge' )
		);
		?>
		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Type', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
						<?php if ( $can_edit ) : ?>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Enable', 'wiedenroth-technologies-blockforge' ); ?></span></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php
					$enabled_types = array_map( 'strval', (array) ( $comments['post_types'] ?? array() ) );
					$type_choices  = BlockForge_Comments::commentable_post_types();
					// Keep orphan enabled types visible even if not currently registered as public.
					foreach ( $enabled_types as $orphan ) {
						if ( ! array_key_exists( $orphan, $type_choices ) && post_type_exists( $orphan ) ) {
							$obj = get_post_type_object( $orphan );
							$type_choices[ $orphan ] = ( $obj && isset( $obj->labels->singular_name ) ) ? (string) $obj->labels->singular_name : $orphan;
						} elseif ( ! array_key_exists( $orphan, $type_choices ) ) {
							$type_choices[ $orphan ] = $orphan;
						}
					}
					foreach ( $type_choices as $key => $label ) :
						$is_on = in_array( (string) $key, $enabled_types, true );
						$desc  = sprintf(
							/* translators: %s: post type slug */
							__( 'Post type: %s', 'wiedenroth-technologies-blockforge' ),
							(string) $key
						);
						?>
						<tr>
							<th scope="row">
								<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php echo esc_html( (string) $label ); ?></span>
								<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php echo esc_html( $desc ); ?></span>
							</th>
							<td>
								<?php
								$ui->badge(
									$is_on ? 'ok' : 'off',
									$is_on ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
								);
								?>
							</td>
							<?php if ( $can_edit ) : ?>
								<td>
									<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[post_types][<?php echo esc_attr( (string) $key ); ?>]" value="0" />
									<?php
									$ui->toggle(
										$opt . '[post_types][' . $key . ']',
										$is_on,
										$desc,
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
			__( 'Behavior', 'wiedenroth-technologies-blockforge' ),
			__( 'Moderation, replies, and automatic closing.', 'wiedenroth-technologies-blockforge' )
		);
		?>
		<div class="<?php echo esc_attr( $ui->cls( 'table-wrap' ) ); ?>">
			<table class="<?php echo esc_attr( $ui->cls( 'table' ) ); ?>">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Setting', 'wiedenroth-technologies-blockforge' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'wiedenroth-technologies-blockforge' ); ?></th>
						<?php if ( $can_edit ) : ?>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Control', 'wiedenroth-technologies-blockforge' ); ?></span></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Replies', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Allow nested replies', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $comments['threading'] ) ? 'ok' : 'off',
								! empty( $comments['threading'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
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
									__( 'Allow nested replies', 'wiedenroth-technologies-blockforge' ),
									'blockforge-comments-threading'
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Approval', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Every comment requires editorial approval.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $comments['moderation'] ) ? 'ok' : 'off',
								! empty( $comments['moderation'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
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
									__( 'Review new comments before publishing', 'wiedenroth-technologies-blockforge' ),
									'blockforge-comments-moderation'
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Close automatically', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Days after publication. 0 = never close.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
								<?php
								echo esc_html(
									(int) $comments['close_after_days'] > 0
										? sprintf(
											/* translators: %d: days */
											__( '%d days', 'wiedenroth-technologies-blockforge' ),
											(int) $comments['close_after_days']
										)
										: __( 'Never', 'wiedenroth-technologies-blockforge' )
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
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Delete your comment', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Minutes for authors. 0 = off.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>">
								<?php
								echo esc_html(
									(int) $comments['author_delete_minutes'] > 0
										? sprintf(
											/* translators: %d: minutes */
											__( '%d minutes', 'wiedenroth-technologies-blockforge' ),
											(int) $comments['author_delete_minutes']
										)
										: __( 'Off', 'wiedenroth-technologies-blockforge' )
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
		$ui->render_save_bar( 'blockforge-comments-form', __( 'Save comment settings', 'wiedenroth-technologies-blockforge' ) );
	}
};
