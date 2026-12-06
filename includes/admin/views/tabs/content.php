<?php
/**
 * Sitewide content-quality settings.
 *
 * @package BlockForge
 *
 * @var BlockForge_Admin_Ui $ui
 * @var bool        $can_edit
 * @var array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool} $content
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


return static function ( array $blockforge_ctx ): void {
	extract( $blockforge_ctx, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- admin view context from renderer.

	$features  = BlockForge_Options::content_feature_meta();
	$editorial = BlockForge_Options::editorial_feature_meta();

	if ( $can_edit ) {
		echo '<form method="post" action="options.php" ';
		$ui->mark_save_form( 'blockforge-content-form' );
		echo '>';
		settings_fields( 'blockforge_content_group' );
	}

	/**
	 * Flush settings table for feature toggles.
	 *
	 * @param BlockForge_Admin_Ui                                                          $ui       UI helper.
	 * @param bool                                                                 $can_edit Whether writable.
	 * @param array<string, array{label:string,toggle:string,help:string}>         $items    Features.
	 * @param array<string, bool>                                                  $content  Current values.
	 * @param string                                                               $title    Card title.
	 * @param string                                                               $text     Card text.
	 * @param string                                                               $tip      Optional tip.
	 */
	$render_feature_table = static function (
		BlockForge_Admin_Ui $ui,
		bool $can_edit,
		array $items,
		array $content,
		string $title,
		string $text,
		string $tip = ''
	): void {
		echo '<div class="' . esc_attr( $ui->cls( 'card', 'flush' ) ) . '">';
		$ui->heading( $title, $text, $tip );
		echo '<div class="' . esc_attr( $ui->cls( 'table-wrap' ) ) . '">';
		echo '<table class="' . esc_attr( $ui->cls( 'table' ) ) . '">';
		echo '<thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Function', 'wiedenroth-technologies-blockforge' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Status', 'wiedenroth-technologies-blockforge' ) . '</th>';
		if ( $can_edit ) {
			echo '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'Enable', 'wiedenroth-technologies-blockforge' ) . '</span></th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $items as $key => $meta ) {
			$is_on = ! empty( $content[ $key ] );
			echo '<tr>';
			echo '<th scope="row">';
			echo '<span class="' . esc_attr( $ui->cls( 'table__primary' ) ) . '">' . esc_html( $meta['label'] ) . '</span>';
			if ( '' !== ( $meta['help'] ?? '' ) ) {
				echo '<span class="' . esc_attr( $ui->cls( 'table__desc' ) ) . '">' . esc_html( $meta['help'] ) . '</span>';
			}
			echo '</th>';
			echo '<td>';
			$ui->badge(
				$is_on ? 'ok' : 'off',
				$is_on ? __( 'Active', 'wiedenroth-technologies-blockforge' ) : __( 'Off', 'wiedenroth-technologies-blockforge' )
			);
			echo '</td>';
			if ( $can_edit ) {
				echo '<td>';
				echo '<input type="hidden" name="' . esc_attr( BLOCKFORGE_OPTION_CONTENT . '[' . $key . ']' ) . '" value="0" />';
				$ui->toggle(
					BLOCKFORGE_OPTION_CONTENT . '[' . $key . ']',
					$is_on,
					$meta['toggle'],
					'blockforge-content-' . sanitize_key( $key )
				);
				echo '</td>';
			}
			echo '</tr>';
		}

		echo '</tbody></table></div></div>';
	};
	?>

	<?php
	$render_feature_table(
		$ui,
		$can_edit,
		$features,
		$content,
		__( 'Content', 'wiedenroth-technologies-blockforge' ),
		__( 'These features apply across the entire website, not just to BlockForge blocks. They make text, files, and tables clearer for editors and visitors.', 'wiedenroth-technologies-blockforge' ),
		__( 'The theme controls appearance. These settings cover required information, machine-readable data, and accessible tables.', 'wiedenroth-technologies-blockforge' )
	);

	$render_feature_table(
		$ui,
		$can_edit,
		$editorial,
		$content,
		__( 'Editorial team', 'wiedenroth-technologies-blockforge' ),
		__( 'Enhancements to the WordPress interface without replacing its lists with custom tables.', 'wiedenroth-technologies-blockforge' )
	);
	?>

	<?php
	if ( $can_edit ) {
		echo '</form>';
		$ui->render_save_bar( 'blockforge-content-form', __( 'Save content settings', 'wiedenroth-technologies-blockforge' ) );
	}
};
