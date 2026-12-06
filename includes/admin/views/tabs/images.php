<?php
/**
 * Image optimizer tab.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int} $images
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

	if ( $can_edit ) {
		echo '<form method="post" action="options.php" ';
		$ui->mark_save_form( 'blockforge-images-form' );
		echo '>';
		settings_fields( 'blockforge_images_group' );
	}
	?>

	<div class="<?php echo esc_attr( $ui->cls( 'card', 'flush' ) ); ?>">
		<?php
		$ui->heading(
			__( 'Images', 'wiedenroth-technologies-blockforge' ),
			__( 'Uploaded images are resized and delivered at the appropriate width as WebP or AVIF, similar to image optimization in Next.js.', 'wiedenroth-technologies-blockforge' ),
			__( 'SVG files, animated GIFs, and files outside the Media Library remain unchanged.', 'wiedenroth-technologies-blockforge' )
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
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Optimization', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Oversized images are resized and compressed during upload.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $images['enabled'] ) ? 'ok' : 'off',
								! empty( $images['enabled'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
							);
							?>
						</td>
						<?php if ( $can_edit ) : ?>
							<td>
								<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[enabled]" value="0" />
								<?php
								$ui->toggle(
									BLOCKFORGE_OPTION_IMAGES . '[enabled]',
									! empty( $images['enabled'] ),
									__( 'Optimize uploads and delivery', 'wiedenroth-technologies-blockforge' ),
									'blockforge-images-enabled'
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Modern formats', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'WebP and AVIF. Transparent PNG and WebP images remain unchanged.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<?php
							$ui->badge(
								! empty( $images['modern_formats'] ) ? 'ok' : 'off',
								! empty( $images['modern_formats'] ) ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
							);
							?>
						</td>
						<?php if ( $can_edit ) : ?>
							<td>
								<input type="hidden" name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[modern_formats]" value="0" />
								<?php
								$ui->toggle(
									BLOCKFORGE_OPTION_IMAGES . '[modern_formats]',
									! empty( $images['modern_formats'] ),
									__( 'Use WebP and AVIF', 'wiedenroth-technologies-blockforge' ),
									'blockforge-images-modern'
								);
								?>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Quality', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( '1–100. 75 is the Next.js default.', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>"><?php echo esc_html( (string) (int) $images['quality'] ); ?></span>
						</td>
						<?php if ( $can_edit ) : ?>
							<td>
								<input
									class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
									type="number"
									name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[quality]"
									value="<?php echo esc_attr( (string) (int) $images['quality'] ); ?>"
									min="1"
									max="100"
								/>
							</td>
						<?php endif; ?>
					</tr>
					<tr>
						<th scope="row">
							<span class="<?php echo esc_attr( $ui->cls( 'table__primary' ) ); ?>"><?php esc_html_e( 'Maximum edge length', 'wiedenroth-technologies-blockforge' ); ?></span>
							<span class="<?php echo esc_attr( $ui->cls( 'table__desc' ) ); ?>"><?php esc_html_e( 'Pixels. Larger uploads are resized (default: 2560).', 'wiedenroth-technologies-blockforge' ); ?></span>
						</th>
						<td>
							<span class="<?php echo esc_attr( $ui->cls( 'table__num' ) ); ?>"><?php echo esc_html( (string) (int) $images['max_dimension'] ); ?></span>
						</td>
						<?php if ( $can_edit ) : ?>
							<td>
								<input
									class="<?php echo esc_attr( $ui->cls( 'input', 'narrow' ) ); ?>"
									type="number"
									name="<?php echo esc_attr( BLOCKFORGE_OPTION_IMAGES ); ?>[max_dimension]"
									value="<?php echo esc_attr( (string) (int) $images['max_dimension'] ); ?>"
									min="640"
									max="4096"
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
		$ui->render_save_bar( 'blockforge-images-form', __( 'Save image settings', 'wiedenroth-technologies-blockforge' ) );
	}
};
