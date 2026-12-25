<?php
/**
 * Form builder: server render, REST submission, mail.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Form
 */
class BlockForge_Form {

	public const REST_NAMESPACE = 'wt-blockforge/v1';

	/**
	 * REST route and related hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_rest' ) );
	}

	/**
	 * POST /wt-blockforge/v1/form
	 *
	 * Public on purpose: anonymous visitors must submit contact forms.
	 * Auth is enforced in handle() via nonce (post+form), public post checks,
	 * password gate, honeypot/timing, and field validation — not via login.
	 */
	public static function register_rest(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/form',
			array(
				'methods'             => 'POST',
				/*
				 * Intentionally public: form submissions are visitor-facing.
				 * Access control lives in handle() (nonce, publishability, content).
				 */
				'permission_callback' => '__return_true',
				'callback'            => array( self::class, 'handle' ),
				'args'                => array(
					'formId' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
					'postId' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'nonce'  => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					't'      => array(
						'required'          => true,
						'type'              => 'integer',
					),
					'hp'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'sentrygateToken'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'sentrygateChoice' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'values' => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * Frontend markup for the form wrapper. Inner fields come from child blocks.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Rendered inner blocks.
	 * @param mixed                $block      Block instance.
	 */
	public static function render_form( array $attributes, string $content = '', $block = null ): string {
		$form_id = self::form_id( $attributes );
		if ( '' === $form_id ) {
			return '';
		}

		$post_id = 0;
		if ( $block instanceof WP_Block ) {
			$post_id = (int) ( $block->context['postId'] ?? 0 );
		}
		if ( $post_id < 1 ) {
			$post_id = (int) get_the_ID();
		}

		$submit  = isset( $attributes['submitLabel'] ) ? trim( wp_strip_all_tags( (string) $attributes['submitLabel'] ) ) : '';
		$success = isset( $attributes['successMessage'] ) ? trim( wp_strip_all_tags( (string) $attributes['successMessage'] ) ) : '';
		$error   = isset( $attributes['errorMessage'] ) ? trim( wp_strip_all_tags( (string) $attributes['errorMessage'] ) ) : '';
		if ( '' === $submit ) {
			$submit = __( 'Send', 'wiedenroth-technologies-blockforge' );
		}
		if ( '' === $success ) {
			$success = __( 'Thank you. We received your message.', 'wiedenroth-technologies-blockforge' );
		}
		if ( '' === $error ) {
			$error = __( 'The message could not be sent. Please try again later.', 'wiedenroth-technologies-blockforge' );
		}

		$rendered = time();
		$nonce    = wp_create_nonce( self::nonce_action( $post_id, $form_id ) );
		$wrap     = get_block_wrapper_attributes(
			array(
				'class'                   => 'wtbf-form ' . self::surface_class( $attributes ),
				'data-wp-interactive'      => 'wt/form',
				'data-wp-on--submit'      => 'actions.submit',
				'data-wp-bind--aria-busy' => 'state.isSubmitting',
			)
		);

		$context = wp_interactivity_data_wp_context(
			array(
				'restUrl'        => rest_url( self::REST_NAMESPACE . '/form' ),
				'nonce'          => $nonce,
				'formId'         => $form_id,
				'postId'         => $post_id,
				't'              => $rendered,
				'status'         => 'idle',
				'message'        => '',
				'successMessage' => $success,
				'errorMessage'   => $error,
				'values'         => array(),
			)
		);

		ob_start();
		?>
		<form
			<?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo $context; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			data-wp-init="actions.syncValues"
			data-wp-on--change="actions.syncValues"
			data-wp-on--input="actions.syncValues"
			method="post"
			action="#"
		>
			<div class="wtbf-form__fields" data-wp-bind--hidden="state.fieldsHidden">
				<?php echo wp_kses( $content, BlockForge_Kses::form_allowed_html() ); ?>
				<?php
				if ( self::sentrygate_enabled() && ! is_user_logged_in() ) {
					echo wp_kses( SentryGate_Form_Challenge::widget(), BlockForge_Kses::challenge_allowed_html() );
				}
				?>
				<div class="wtbf-form__hp" aria-hidden="true">
					<label><?php esc_html_e( 'Website', 'wiedenroth-technologies-blockforge' ); ?>
						<input type="text" name="wtbf_hp" value="" tabindex="-1" autocomplete="off">
					</label>
				</div>
				<input type="hidden" name="wtbf_t" value="<?php echo esc_attr( (string) $rendered ); ?>">
			</div>
			<div class="wtbf-form__footer" data-wp-bind--hidden="state.fieldsHidden">
				<button
					type="submit"
					class="wtbf-form__submit"
					data-wp-bind--disabled="state.isSubmitting"
				><?php echo esc_html( $submit ); ?></button>
			</div>
			<p
				class="wtbf-form__status"
				role="status"
				aria-live="polite"
				data-wp-bind--hidden="state.statusHidden"
				data-wp-text="state.message"
				data-wp-class--is-success="state.isSuccess"
				data-wp-class--is-error="state.isError"
			></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Optional field group wrapper. Inner fields come from child blocks.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Rendered inner blocks.
	 */
	public static function render_group( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$label = isset( $attributes['label'] ) ? trim( wp_strip_all_tags( (string) $attributes['label'] ) ) : '';
		$help  = isset( $attributes['help'] ) ? trim( wp_strip_all_tags( (string) $attributes['help'] ) ) : '';
		$rules = array();
		$dep   = self::show_when_field( $attributes );
		$vals  = self::show_when_values( $attributes );
		if ( '' !== $dep && array() !== $vals ) {
			$rules[] = array(
				'field'  => $dep,
				'values' => $vals,
			);
		}
		$conditional = array() !== $rules;
		$classes     = 'wtbf-form-group';
		if ( $conditional ) {
			$classes .= ' wtbf-form-group--conditional';
		}

		$wrap_attrs = array( 'class' => $classes );
		if ( $conditional ) {
			$wrap_attrs['data-wtbf-show-when'] = wp_json_encode( $rules );
		}
		$wrap = get_block_wrapper_attributes( $wrap_attrs );

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( '' !== $label || '' !== $help ) : ?>
				<div class="wtbf-form-group__head">
					<?php if ( '' !== $label ) : ?>
						<h3 class="wtbf-form-group__title"><?php echo esc_html( $label ); ?></h3>
					<?php endif; ?>
					<?php if ( '' !== $help ) : ?>
						<p class="wtbf-form-field__help"><?php echo esc_html( $help ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="wtbf-form-group__fields">
				<?php echo wp_kses( $content, BlockForge_Kses::form_allowed_html() ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * One form field. No inputs in saved markup.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public static function render_field( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$field_id = self::field_id( $attributes );
		$type     = self::field_type( $attributes );
		if ( '' === $field_id || '' === $type ) {
			return '';
		}

		$label       = isset( $attributes['label'] ) ? trim( wp_strip_all_tags( (string) $attributes['label'] ) ) : '';
		$placeholder = isset( $attributes['placeholder'] ) ? trim( wp_strip_all_tags( (string) $attributes['placeholder'] ) ) : '';
		$help        = isset( $attributes['help'] ) ? trim( wp_strip_all_tags( (string) $attributes['help'] ) ) : '';
		$required    = ! empty( $attributes['required'] );
		$width       = ( isset( $attributes['width'] ) && 'half' === $attributes['width'] ) ? 'half' : 'full';
		// Field-level conditions only; group blocks handle their own wrapper visibility.
		$rules       = self::visibility_rules( $attributes, array(), false );
		$conditional = array() !== $rules;
		$input_id    = 'wtbf-' . $field_id;
		$help_id     = '' !== $help ? $input_id . '-help' : '';
		$is_heading  = 'heading' === $type;
		$classes     = 'wtbf-form-field';
		if ( $is_heading ) {
			$classes .= ' wtbf-form-field--heading';
		}
		if ( 'half' === $width && ! $is_heading ) {
			$classes .= ' wtbf-form-field--half';
		}
		if ( 'checkbox' === $type ) {
			$classes .= ' wtbf-form-field--checkbox';
		}
		if ( 'radio' === $type ) {
			$classes .= ' wtbf-form-field--radio';
		}
		if ( 'ranking' === $type ) {
			$classes .= ' wtbf-form-field--ranking';
		}
		if ( $conditional ) {
			$classes .= ' wtbf-form-field--conditional';
		}

		$wrap_attrs = array( 'class' => $classes );
		if ( $conditional ) {
			$wrap_attrs['data-wtbf-show-when'] = wp_json_encode( $rules );
		}
		$wrap = get_block_wrapper_attributes( $wrap_attrs );
		// Conditional fields get required only while visible (client JS + server validate).
		$req  = ( $required && ! $conditional && ! $is_heading ) ? ' required' : '';
		$aria = ( $required && ! $is_heading ) ? ' aria-required="true"' : '';
		$desc = '' !== $help_id ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';
		$need = ( $required && $conditional && ! $is_heading ) ? ' data-wtbf-required="1"' : '';

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( $is_heading ) : ?>
				<h3 class="wtbf-form-field__heading" id="<?php echo esc_attr( $input_id ); ?>">
					<?php echo esc_html( '' !== $label ? $label : $field_id ); ?>
				</h3>
				<?php if ( '' !== $help ) : ?>
					<p class="wtbf-form-field__help" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
				<?php endif; ?>
			<?php elseif ( 'checkbox' === $type ) : ?>
				<label class="wtbf-form-field__check" for="<?php echo esc_attr( $input_id ); ?>">
					<input
						id="<?php echo esc_attr( $input_id ); ?>"
						name="<?php echo esc_attr( $field_id ); ?>"
						type="checkbox"
						value="1"
						<?php echo $req . $aria . $desc . $need; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					>
					<span>
						<?php echo esc_html( '' !== $label ? $label : __( 'I agree', 'wiedenroth-technologies-blockforge' ) ); ?>
						<?php if ( $required ) : ?>
							<span class="wtbf-form-field__req" aria-hidden="true">*</span>
						<?php endif; ?>
					</span>
				</label>
			<?php elseif ( 'radio' === $type ) : ?>
				<fieldset class="wtbf-form-field__radios"<?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<legend class="wtbf-form-field__label">
						<?php echo esc_html( '' !== $label ? $label : $field_id ); ?>
						<?php if ( $required ) : ?>
							<span class="wtbf-form-field__req" aria-hidden="true">*</span>
						<?php endif; ?>
					</legend>
					<?php
					$radio_index = 0;
					foreach ( self::select_options( (string) ( $attributes['options'] ?? '' ) ) as $option ) {
						$option_id   = $input_id . '-' . $radio_index;
						$radio_req   = ( 0 === $radio_index ) ? $req : '';
						$radio_aria  = ( 0 === $radio_index ) ? $aria : '';
						$radio_need  = ( 0 === $radio_index ) ? $need : '';
						printf(
							'<label class="wtbf-form-field__radio" for="%1$s"><input id="%1$s" name="%2$s" type="radio" value="%3$s"%4$s%5$s%6$s><span>%7$s</span></label>',
							esc_attr( $option_id ),
							esc_attr( $field_id ),
							esc_attr( $option['value'] ),
							$radio_req, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							$radio_aria, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							$radio_need, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							esc_html( $option['label'] )
						);
						++$radio_index;
					}
					?>
				</fieldset>
			<?php elseif ( 'ranking' === $type ) : ?>
				<?php echo self::render_ranking( $field_id, $input_id, $label, $help_id, $required, self::ranking_max( $attributes ), self::select_options( (string) ( $attributes['options'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<?php else : ?>
				<label class="wtbf-form-field__label" for="<?php echo esc_attr( $input_id ); ?>">
					<?php echo esc_html( '' !== $label ? $label : $field_id ); ?>
					<?php if ( $required ) : ?>
						<span class="wtbf-form-field__req" aria-hidden="true">*</span>
					<?php endif; ?>
				</label>
				<?php
				if ( 'textarea' === $type ) {
					printf(
						'<textarea class="wtbf-form-field__control" id="%1$s" name="%2$s" placeholder="%3$s" rows="6"%4$s%5$s%6$s%7$s></textarea>',
						esc_attr( $input_id ),
						esc_attr( $field_id ),
						esc_attr( $placeholder ),
						$req, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$aria, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$need // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
				} elseif ( 'select' === $type ) {
					echo '<select class="wtbf-form-field__control" id="' . esc_attr( $input_id ) . '" name="' . esc_attr( $field_id ) . '"' . $req . $aria . $desc . $need . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '<option value="">' . esc_html__( 'Select', 'wiedenroth-technologies-blockforge' ) . '</option>';
					foreach ( self::select_options( (string) ( $attributes['options'] ?? '' ) ) as $option ) {
						printf(
							'<option value="%1$s">%2$s</option>',
							esc_attr( $option['value'] ),
							esc_html( $option['label'] )
						);
					}
					echo '</select>';
				} else {
					$input_type = in_array( $type, array( 'email', 'tel', 'url', 'number' ), true ) ? $type : 'text';
					printf(
						'<input class="wtbf-form-field__control" id="%1$s" name="%2$s" type="%3$s" placeholder="%4$s"%5$s%6$s%7$s%8$s>',
						esc_attr( $input_id ),
						esc_attr( $field_id ),
						esc_attr( $input_type ),
						esc_attr( $placeholder ),
						$req, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$aria, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$desc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$need // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
				}
				?>
			<?php endif; ?>
			<?php if ( '' !== $help && ! $is_heading ) : ?>
				<p class="wtbf-form-field__help" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle a public form POST.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle( WP_REST_Request $request ) {
		$form_id = sanitize_key( (string) $request->get_param( 'formId' ) );
		$post_id = (int) $request->get_param( 'postId' );
		$nonce   = (string) $request->get_param( 'nonce' );
		$stamp   = (int) $request->get_param( 't' );
		$hp      = trim( (string) $request->get_param( 'hp' ) );
		$values = $request->get_param( 'values' );
		if ( ! is_array( $values ) ) {
			$json   = $request->get_json_params();
			$values = is_array( $json ) && isset( $json['values'] ) && is_array( $json['values'] ) ? $json['values'] : array();
		}

		if ( '' === $form_id || $post_id < 1 ) {
			return self::error( 'wtbf_form_missing', __( 'The form could not be found.', 'wiedenroth-technologies-blockforge' ), 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return self::error( 'wtbf_form_unknown', __( 'The form could not be found.', 'wiedenroth-technologies-blockforge' ), 404 );
		}

		if ( ! is_post_publicly_viewable( $post ) ) {
			return self::error( 'wtbf_form_forbidden', __( 'The form could not be found.', 'wiedenroth-technologies-blockforge' ), 403 );
		}

		if ( post_password_required( $post ) ) {
			return self::error( 'wtbf_form_forbidden', __( 'The form could not be found.', 'wiedenroth-technologies-blockforge' ), 403 );
		}

		// REST cookie auth drops the logged-in user when X-WP-Nonce is missing.
		self::restore_cookie_user();

		if ( ! wp_verify_nonce( $nonce, self::nonce_action( $post_id, $form_id ) ) ) {
			return self::error( 'wtbf_form_nonce', __( 'Your session has expired. Please reload the page.', 'wiedenroth-technologies-blockforge' ), 403 );
		}

		$block = self::find_form( $post_id, $form_id );
		if ( ! is_array( $block ) ) {
			return self::error( 'wtbf_form_unknown', __( 'The form could not be found.', 'wiedenroth-technologies-blockforge' ), 404 );
		}

		$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$success = isset( $attrs['successMessage'] ) ? trim( wp_strip_all_tags( (string) $attrs['successMessage'] ) ) : '';
		if ( '' === $success ) {
			$success = __( 'Thank you. We received your message.', 'wiedenroth-technologies-blockforge' );
		}

		if ( '' !== $hp ) {
			return rest_ensure_response(
				array(
					'ok'      => true,
					'message' => $success,
				)
			);
		}

		$min = (int) apply_filters( 'blockforge_form_min_seconds', 2, $form_id, $post_id );
		$age = time() - $stamp;
		if ( $stamp < 1 || $age < $min || $age > DAY_IN_SECONDS ) {
			return self::error( 'wtbf_form_timing', __( 'Please wait a moment, then submit the form again.', 'wiedenroth-technologies-blockforge' ), 400 );
		}

		if ( self::sentrygate_enabled() && ! is_user_logged_in() ) {
			$token  = (string) $request->get_param( 'sentrygateToken' );
			$choice = (string) $request->get_param( 'sentrygateChoice' );
			$gate   = SentryGate_Form_Challenge::verify( $token, $choice );
			if ( is_wp_error( $gate ) ) {
				$data   = $gate->get_error_data();
				$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
				return self::error(
					(string) $gate->get_error_code(),
					wp_strip_all_tags( $gate->get_error_message() ),
					$status > 0 ? $status : 400
				);
			}
		}

		if ( self::is_rate_limited( $form_id ) ) {
			return self::error( 'wtbf_form_limit', __( 'Too many messages. Please try again later.', 'wiedenroth-technologies-blockforge' ), 429 );
		}

		$fields = self::fields_from_block( $block );
		if ( array() === $fields ) {
			return self::error( 'wtbf_form_empty', __( 'The form has no fields.', 'wiedenroth-technologies-blockforge' ), 400 );
		}

		$groups = self::form_groups( $attrs );
		$clean  = self::validate( $fields, $values, $groups );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		// Count accepted submissions toward the hourly limit before store/mail so
		// mail outages cannot flood the inbox with unlimited entries.
		self::bump_rate_limit( $form_id );

		$entry_id = 0;
		if ( class_exists( 'BlockForge_Form_Submissions', false ) ) {
			$entry_id = BlockForge_Form_Submissions::store( $attrs, $fields, $clean, $post_id, false, $groups );
		}

		$sent = self::send( $attrs, $fields, $clean, $post_id, $entry_id, $groups );
		if ( is_wp_error( $sent ) ) {
			return $sent;
		}

		if ( $entry_id > 0 && class_exists( 'BlockForge_Form_Submissions', false ) ) {
			BlockForge_Form_Submissions::mark_mailed( $entry_id );
		}

		return rest_ensure_response(
			array(
				'ok'      => true,
				'message' => $success,
			)
		);
	}

	/**
	 * Find a form block in a post, including reusable blocks.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function find_form( int $post_id, string $form_id ): ?array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		return self::find_form_in_blocks( parse_blocks( (string) $post->post_content ), $form_id );
	}

	/**
	 * @param array<int, mixed> $blocks Parsed blocks.
	 * @return array<string, mixed>|null
	 */
	private static function find_form_in_blocks( array $blocks, string $form_id ): ?array {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
			if ( 'wt/form' === $name ) {
				$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
				if ( self::form_id( $attrs ) === $form_id ) {
					return $block;
				}
			}

			if ( 'core/block' === $name ) {
				$ref = isset( $block['attrs']['ref'] ) ? (int) $block['attrs']['ref'] : 0;
				if ( $ref > 0 ) {
					$reusable = get_post( $ref );
					if ( $reusable instanceof WP_Post ) {
						$found = self::find_form_in_blocks( parse_blocks( (string) $reusable->post_content ), $form_id );
						if ( is_array( $found ) ) {
							return $found;
						}
					}
				}
			}

			$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
			if ( array() !== $inner ) {
				$found = self::find_form_in_blocks( $inner, $form_id );
				if ( is_array( $found ) ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * Declared fields of a form block (including nested groups).
	 *
	 * @param array<string, mixed> $block Parsed form block.
	 * @return list<array<string, mixed>>
	 */
	private static function fields_from_block( array $block ): array {
		$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
		return self::collect_fields( $inner, array() );
	}

	/**
	 * @param array<int, mixed>                      $blocks           Parsed blocks.
	 * @param list<array{field:string,values:list<string>}> $inherited_rules Parent group rules.
	 * @return list<array<string, mixed>>
	 */
	private static function collect_fields( array $blocks, array $inherited_rules ): array {
		$fields = array();
		$seen   = array();

		foreach ( $blocks as $child ) {
			if ( ! is_array( $child ) ) {
				continue;
			}
			$name = isset( $child['blockName'] ) ? (string) $child['blockName'] : '';

			if ( 'wt/form-group' === $name ) {
				$attrs = isset( $child['attrs'] ) && is_array( $child['attrs'] ) ? $child['attrs'] : array();
				$rules = $inherited_rules;
				$dep   = self::show_when_field( $attrs );
				$vals  = self::show_when_values( $attrs );
				if ( '' !== $dep && array() !== $vals ) {
					$rules[] = array(
						'field'  => $dep,
						'values' => $vals,
					);
				}
				$label = isset( $attrs['label'] ) ? trim( wp_strip_all_tags( (string) $attrs['label'] ) ) : '';
				if ( '' !== $label ) {
					$fields[] = array(
						'fieldId'          => 'group_' . sanitize_key( $label ),
						'type'             => 'heading',
						'label'            => $label,
						'_inheritedRules'  => $rules,
					);
				}
				$inner   = isset( $child['innerBlocks'] ) && is_array( $child['innerBlocks'] ) ? $child['innerBlocks'] : array();
				$fields  = array_merge( $fields, self::collect_fields( $inner, $rules ) );
				continue;
			}

			if ( 'wt/form-field' !== $name ) {
				continue;
			}

			$attrs = isset( $child['attrs'] ) && is_array( $child['attrs'] ) ? $child['attrs'] : array();
			$id    = self::field_id( $attrs );
			$type  = self::field_type( $attrs );
			if ( '' === $id || '' === $type || isset( $seen[ $id ] ) ) {
				continue;
			}
			if ( str_starts_with( $id, 'wtbf_' ) ) {
				continue;
			}
			$seen[ $id ]               = true;
			$attrs['_inheritedRules']  = $inherited_rules;
			$fields[]                  = $attrs;
		}

		return $fields;
	}

	/**
	 * Validate posted values against declared fields.
	 *
	 * @param list<array<string, mixed>> $fields Declared fields.
	 * @param array<string, mixed>       $values Posted values.
	 * @param list<array<string, mixed>> $groups Form field groups.
	 * @return array<string, string>|WP_Error
	 */
	private static function validate( array $fields, array $values, array $groups = array() ) {
		$posted = array();
		foreach ( $fields as $field ) {
			$id  = self::field_id( $field );
			$raw = $values[ $id ] ?? '';
			if ( is_array( $raw ) ) {
				$raw = implode( ', ', array_map( 'strval', $raw ) );
			}
			$posted[ $id ] = is_scalar( $raw ) ? trim( (string) $raw ) : '';
		}

		$clean = array();

		foreach ( $fields as $field ) {
			$id    = self::field_id( $field );
			$type  = self::field_type( $field );
			$label = isset( $field['label'] ) ? trim( wp_strip_all_tags( (string) $field['label'] ) ) : $id;

			if ( 'heading' === $type ) {
				continue;
			}

			if ( ! self::field_is_active( $field, $posted, $groups ) ) {
				$clean[ $id ] = '';
				continue;
			}

			if ( 'ranking' === $type ) {
				$value = self::ranking_value( $values[ $id ] ?? '', (string) ( $field['options'] ?? '' ), self::ranking_max( $field ) );
				if ( is_wp_error( $value ) ) {
					return $value;
				}
				if ( ! empty( $field['required'] ) && '' === $value ) {
					return self::error(
						'wtbf_form_required',
						sprintf(
							/* translators: %s: field label */
							__( 'Please select at least one option for “%s”.', 'wiedenroth-technologies-blockforge' ),
							$label
						),
						400
					);
				}
				$clean[ $id ] = $value;
				continue;
			}

			$value = $posted[ $id ] ?? '';

			if ( 'textarea' === $type ) {
				$value = sanitize_textarea_field( $value );
				if ( strlen( $value ) > 8000 ) {
					$value = substr( $value, 0, 8000 );
				}
			} else {
				$value = sanitize_text_field( $value );
				if ( strlen( $value ) > 500 ) {
					$value = substr( $value, 0, 500 );
				}
			}

			if ( ! empty( $field['required'] ) && '' === $value ) {
				return self::error(
					'wtbf_form_required',
					sprintf(
						/* translators: %s: field label */
						__( 'Please fill in the field “%s”.', 'wiedenroth-technologies-blockforge' ),
						$label
					),
					400
				);
			}

			if ( '' === $value ) {
				$clean[ $id ] = '';
				continue;
			}

			if ( 'email' === $type && ! is_email( $value ) ) {
				return self::error( 'wtbf_form_email', __( 'Please enter a valid email address.', 'wiedenroth-technologies-blockforge' ), 400 );
			}

			if ( 'url' === $type ) {
				$url = esc_url_raw( $value );
				if ( '' === $url || ! wp_http_validate_url( $url ) ) {
					return self::error( 'wtbf_form_url', __( 'Please enter a valid address.', 'wiedenroth-technologies-blockforge' ), 400 );
				}
				$value = $url;
			}

			if ( 'number' === $type && ! is_numeric( $value ) ) {
				return self::error( 'wtbf_form_number', __( 'Please enter a number.', 'wiedenroth-technologies-blockforge' ), 400 );
			}

			if ( 'select' === $type || 'radio' === $type ) {
				$allowed = array();
				foreach ( self::select_options( (string) ( $field['options'] ?? '' ) ) as $option ) {
					$allowed[] = $option['value'];
				}
				if ( ! in_array( $value, $allowed, true ) ) {
					return self::error( 'wtbf_form_option', __( 'Please select a valid option.', 'wiedenroth-technologies-blockforge' ), 400 );
				}
			}

			if ( 'checkbox' === $type ) {
				$value = '1';
			}

			$clean[ $id ] = $value;
		}

		return $clean;
	}

	/**
	 * Send the notification mail.
	 *
	 * @param array<string, mixed>       $attrs    Form attributes.
	 * @param list<array<string, mixed>> $fields   Declared fields.
	 * @param array<string, string>      $clean    Validated values.
	 * @param int                        $entry_id Stored inbox entry ID, if any.
	 * @return true|WP_Error
	 */
	private static function send( array $attrs, array $fields, array $clean, int $post_id, int $entry_id = 0, array $groups = array() ) {
		$recipient = isset( $attrs['recipient'] ) ? sanitize_email( (string) $attrs['recipient'] ) : '';
		if ( ! is_email( $recipient ) ) {
			$recipient = sanitize_email( (string) get_option( 'admin_email' ) );
		}

		$recipient = (string) apply_filters( 'blockforge_form_recipient', $recipient, $attrs, $post_id );
		if ( ! is_email( $recipient ) ) {
			return self::error( 'wtbf_form_recipient', __( 'The message could not be sent. Please try again later.', 'wiedenroth-technologies-blockforge' ), 500 );
		}

		$subject = isset( $attrs['subject'] ) ? trim( wp_strip_all_tags( (string) $attrs['subject'] ) ) : '';
		if ( '' === $subject ) {
			$subject = __( 'Message from the website', 'wiedenroth-technologies-blockforge' );
		}

		$mail_content = self::mail_content( $attrs );
		$headers      = array( 'Content-Type: text/html; charset=UTF-8' );
		$inner_html   = '';
		$reply        = '';
		$reply_n      = '';

		if ( 'notice' === $mail_content ) {
			$page  = $post_id > 0 ? (string) get_permalink( $post_id ) : '';
			$inbox = class_exists( 'BlockForge_Form_Submissions', false )
				? BlockForge_Form_Submissions::admin_url( $entry_id > 0 ? array( 'entry' => $entry_id ) : array() )
				: admin_url( 'admin.php?page=' . BLOCKFORGE_SLUG . '&tab=forms' );

			$inner_html  = self::mail_p( esc_html__( 'A new form message has arrived.', 'wiedenroth-technologies-blockforge' ) );
			$inner_html .= self::mail_p( '<strong>' . esc_html__( 'Form:', 'wiedenroth-technologies-blockforge' ) . '</strong> ' . esc_html( $subject ) );
			if ( '' !== $page ) {
				$inner_html .= self::mail_p(
					'<strong>' . esc_html__( 'Page:', 'wiedenroth-technologies-blockforge' ) . '</strong> '
					. '<a href="' . esc_url( $page ) . '" style="color:#1c2542;word-break:break-all;">' . esc_html( $page ) . '</a>'
				);
			}
			$inner_html .= self::mail_button( $inbox, __( 'Open submission in the dashboard', 'wiedenroth-technologies-blockforge' ) );
			$inner_html .= self::mail_p(
				esc_html__( 'For privacy, this email does not contain form data. Email is generally unencrypted.', 'wiedenroth-technologies-blockforge' ),
				'13px',
				'#444444'
			);
		} else {
			if ( isset( $clean['subject'] ) && '' !== $clean['subject'] ) {
				$subject .= ': ' . $clean['subject'];
			}

			$rows      = array();
			$name_rows = array();
			foreach ( $fields as $field ) {
				$id   = self::field_id( $field );
				$type = self::field_type( $field );
				if ( 'heading' === $type ) {
					if ( ! self::field_is_active( $field, $clean, $groups ) ) {
						continue;
					}
					$label  = isset( $field['label'] ) ? trim( wp_strip_all_tags( (string) $field['label'] ) ) : $id;
					$rows[] = array(
						'type'  => 'heading',
						'label' => $label,
						'value' => '',
					);
					continue;
				}
				if ( ! self::field_is_active( $field, $clean, $groups ) ) {
					continue;
				}
				$label = isset( $field['label'] ) ? trim( wp_strip_all_tags( (string) $field['label'] ) ) : $id;
				$value = $clean[ $id ] ?? '';
				if ( 'checkbox' === $type ) {
					$value = '' !== $value ? __( 'Yes', 'wiedenroth-technologies-blockforge' ) : __( 'No', 'wiedenroth-technologies-blockforge' );
				} elseif ( ( 'select' === $type || 'radio' === $type ) && '' !== $value ) {
					foreach ( self::select_options( (string) ( $field['options'] ?? '' ) ) as $option ) {
						if ( $option['value'] === $value ) {
							$value = $option['label'];
							break;
						}
					}
				}
				$rows[] = array(
					'type'  => 'field',
					'label' => $label,
					'value' => $value,
				);
				$name_rows[] = array(
					'id'    => $id,
					'label' => $label,
					'value' => $value,
				);
				if ( 'email' === $type && '' === $reply && is_email( $value ) ) {
					$reply = $value;
				}
			}
			if ( class_exists( 'BlockForge_Form_Submissions', false ) ) {
				$reply_n = BlockForge_Form_Submissions::extract_sender_name( $name_rows );
			}

			$page = $post_id > 0 ? (string) get_permalink( $post_id ) : '';
			$inner_html  = self::mail_p( esc_html__( 'New message from the website form:', 'wiedenroth-technologies-blockforge' ) );
			$inner_html .= self::mail_p( '<strong>' . esc_html( $subject ) . '</strong>' );
			if ( '' !== $page ) {
				$inner_html .= self::mail_p(
					'<strong>' . esc_html__( 'Page:', 'wiedenroth-technologies-blockforge' ) . '</strong> '
					. '<a href="' . esc_url( $page ) . '" style="color:#1c2542;word-break:break-all;">' . esc_html( $page ) . '</a>',
					'13px',
					'#444444'
				);
			}
			$inner_html .= self::mail_fields_table( $rows );

			if ( $entry_id > 0 && class_exists( 'BlockForge_Form_Submissions', false ) ) {
				$inbox       = BlockForge_Form_Submissions::admin_url( array( 'entry' => $entry_id ) );
				$inner_html .= self::mail_button( $inbox, __( 'Open in the dashboard', 'wiedenroth-technologies-blockforge' ) );
			}

			if ( is_email( $reply ) ) {
				$reply_n   = str_replace( array( "\r", "\n", '<', '>', '"' ), '', $reply_n );
				$headers[] = '' !== $reply_n
					? 'Reply-To: ' . $reply_n . ' <' . $reply . '>'
					: 'Reply-To: ' . $reply;
			}
		}

		if ( class_exists( 'MemberGate_Mail', false ) && method_exists( 'MemberGate_Mail', 'subject' ) ) {
			$subject = (string) MemberGate_Mail::subject( $subject );
		}

		$body = self::mail_wrap( $inner_html );

		$subject = (string) apply_filters( 'blockforge_form_mail_subject', $subject, $attrs, $clean, $post_id );
		$body    = (string) apply_filters( 'blockforge_form_mail_body', $body, $attrs, $clean, $post_id );

		$sent = wp_mail( $recipient, $subject, $body, $headers );
		if ( ! $sent ) {
			return self::error( 'wtbf_form_mail', __( 'The message could not be sent. Please try again later.', 'wiedenroth-technologies-blockforge' ), 500 );
		}

		return true;
	}

	/**
	 * Wrap mail body in an optional membership-plugin HTML shell when available.
	 */
	private static function mail_wrap( string $content ): string {
		if ( class_exists( 'MemberGate_Mail', false ) && method_exists( 'MemberGate_Mail', 'wrap' ) ) {
			return (string) MemberGate_Mail::wrap( $content );
		}

		$site = esc_html( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
		$home = esc_url( home_url( '/' ) );

		return '<!DOCTYPE html><html lang="de"><body style="margin:0;padding:0;background:#f4f5f7;">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;">'
			. '<tr><td align="center" style="padding:24px 12px;">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;">'
			. '<tr><td style="padding:28px;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:16px;line-height:1.5;color:#1c2542;text-align:left;">'
			. $content
			. '</td></tr>'
			. '<tr><td><div style="padding:20px 28px 28px;border-top:1px solid #e5e7eb;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:13px;line-height:1.5;color:#444444;">'
			. '<p style="margin:0;"><a href="' . $home . '" style="color:#1c2542;">' . $site . '</a></p>'
			. '</div></td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	/**
	 * Paragraph with inline mail styles.
	 */
	private static function mail_p( string $html, string $size = '16px', string $color = '#1c2542' ): string {
		return '<p style="margin:0 0 16px;padding:0;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:'
			. esc_attr( $size ) . ';line-height:1.5;color:' . esc_attr( $color ) . ';">'
			. $html
			. '</p>';
	}

	/**
	 * Primary CTA button for HTML mails.
	 */
	private static function mail_button( string $url, string $label ): string {
		return '<p style="margin:0 0 20px;padding:0;">'
			. '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 22px;border-radius:8px;background:#1c2542;color:#ffffff;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:16px;font-weight:600;line-height:1.25;text-decoration:none;">'
			. esc_html( $label )
			. '</a></p>';
	}

	/**
	 * Field values as a compact HTML table.
	 *
	 * @param list<array{type:string,label:string,value:string}> $rows Field rows.
	 */
	private static function mail_fields_table( array $rows ): string {
		if ( ! $rows ) {
			return '';
		}

		$html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">';
		foreach ( $rows as $row ) {
			$label = esc_html( (string) ( $row['label'] ?? '' ) );
			if ( 'heading' === ( $row['type'] ?? '' ) ) {
				$html .= '<tr><td colspan="2" style="padding:16px 0 8px;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:14px;font-weight:700;line-height:1.4;color:#1c2542;border-top:1px solid #e5e7eb;">'
					. $label
					. '</td></tr>';
				continue;
			}
			$value = nl2br( esc_html( (string) ( $row['value'] ?? '' ) ) );
			$html .= '<tr>'
				. '<td valign="top" style="padding:8px 12px 8px 0;width:38%;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:14px;line-height:1.45;color:#444444;border-bottom:1px solid #f0f1f3;">'
				. $label
				. '</td>'
				. '<td valign="top" style="padding:8px 0;font-family:Inter, ui-sans-serif, system-ui, sans-serif;font-size:14px;line-height:1.45;color:#1c2542;border-bottom:1px solid #f0f1f3;word-break:break-word;">'
				. $value
				. '</td>'
				. '</tr>';
		}
		$html .= '</table>';

		return $html;
	}

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function mail_content( array $attributes ): string {
		$mode = isset( $attributes['mailContent'] ) ? sanitize_key( (string) $attributes['mailContent'] ) : 'full';
		return 'notice' === $mode ? 'notice' : 'full';
	}

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function form_id( array $attributes ): string {
		return sanitize_key( (string) ( $attributes['formId'] ?? '' ) );
	}

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function field_id( array $attributes ): string {
		$id = sanitize_key( (string) ( $attributes['fieldId'] ?? '' ) );
		if ( '' !== $id ) {
			return $id;
		}

		$from_label = sanitize_key( (string) ( $attributes['label'] ?? '' ) );
		return $from_label;
	}

	/**
	 * Controlling field id for conditional visibility.
	 *
	 * @param array<string, mixed> $attributes Field attributes.
	 */
	private static function show_when_field( array $attributes ): string {
		return sanitize_key( (string) ( $attributes['showWhenField'] ?? '' ) );
	}

	/**
	 * Accepted values that make a conditional field visible.
	 *
	 * @param array<string, mixed> $attributes Field attributes.
	 * @return list<string>
	 */
	private static function show_when_values( array $attributes ): array {
		$raw = (string) ( $attributes['showWhenValue'] ?? '' );
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$parts = preg_split( '/[\n,]+/', $raw );
		$parts = is_array( $parts ) ? $parts : array();
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			if ( '' === $part ) {
				continue;
			}
			$out[] = $part;
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * Normalized group definitions from form attributes.
	 *
	 * @param array<string, mixed> $attributes Form attributes.
	 * @return list<array{id:string,label:string,showWhenField:string,showWhenValue:string}>
	 */
	private static function form_groups( array $attributes ): array {
		$raw = isset( $attributes['fieldGroups'] ) && is_array( $attributes['fieldGroups'] ) ? $attributes['fieldGroups'] : array();
		$out = array();
		foreach ( $raw as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}
			$id = sanitize_key( (string) ( $group['id'] ?? '' ) );
			if ( '' === $id ) {
				continue;
			}
			$out[] = array(
				'id'            => $id,
				'label'         => trim( wp_strip_all_tags( (string) ( $group['label'] ?? $id ) ) ),
				'showWhenField' => (string) ( $group['showWhenField'] ?? '' ),
				'showWhenValue' => (string) ( $group['showWhenValue'] ?? '' ),
			);
		}
		return $out;
	}

	/**
	 * Visibility rules for a field (inherited group blocks + optional field conditions).
	 *
	 * @param array<string, mixed>       $field             Field attributes.
	 * @param list<array<string, mixed>> $groups            Legacy form fieldGroups.
	 * @param bool                       $include_inherited Include nested form-group rules.
	 * @return list<array{field:string,values:list<string>}>
	 */
	private static function visibility_rules( array $field, array $groups = array(), bool $include_inherited = true ): array {
		$rules = array();

		if ( $include_inherited && isset( $field['_inheritedRules'] ) && is_array( $field['_inheritedRules'] ) ) {
			foreach ( $field['_inheritedRules'] as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}
				$dep = sanitize_key( (string) ( $rule['field'] ?? '' ) );
				$vals = isset( $rule['values'] ) && is_array( $rule['values'] ) ? array_values( array_filter( array_map( 'strval', $rule['values'] ) ) ) : array();
				if ( '' !== $dep && array() !== $vals ) {
					$rules[] = array(
						'field'  => $dep,
						'values' => $vals,
					);
				}
			}
		}

		$group_id = sanitize_key( (string) ( $field['groupId'] ?? '' ) );
		if ( '' !== $group_id ) {
			foreach ( $groups as $group ) {
				if ( ! is_array( $group ) || sanitize_key( (string) ( $group['id'] ?? '' ) ) !== $group_id ) {
					continue;
				}
				$dep     = self::show_when_field( $group );
				$allowed = self::show_when_values( $group );
				if ( '' !== $dep && array() !== $allowed ) {
					$rules[] = array(
						'field'  => $dep,
						'values' => $allowed,
					);
				}
				break;
			}
		}

		$dep     = self::show_when_field( $field );
		$allowed = self::show_when_values( $field );
		if ( '' === $dep || array() === $allowed ) {
			return $rules;
		}

		foreach ( $rules as &$rule ) {
			if ( $rule['field'] === $dep ) {
				$rule['values'] = array_values( array_intersect( $rule['values'], $allowed ) );
				if ( array() === $rule['values'] ) {
					$rule['values'] = $allowed;
				}
				return $rules;
			}
		}
		unset( $rule );

		$rules[] = array(
			'field'  => $dep,
			'values' => $allowed,
		);

		return $rules;
	}

	/**
	 * Whether a field should be collected for the current answers.
	 *
	 * @param array<string, mixed>       $field  Field attributes.
	 * @param array<string, string>      $values Current answers (posted or cleaned).
	 * @param list<array<string, mixed>> $groups Form groups.
	 */
	public static function field_is_active( array $field, array $values, array $groups = array() ): bool {
		foreach ( self::visibility_rules( $field, $groups ) as $rule ) {
			$dep     = (string) ( $rule['field'] ?? '' );
			$allowed = isset( $rule['values'] ) && is_array( $rule['values'] ) ? $rule['values'] : array();
			if ( '' === $dep || array() === $allowed ) {
				continue;
			}
			$current = isset( $values[ $dep ] ) ? trim( (string) $values[ $dep ] ) : '';
			if ( ! in_array( $current, $allowed, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function field_type( array $attributes ): string {
		$type    = isset( $attributes['type'] ) ? sanitize_key( (string) $attributes['type'] ) : 'text';
		$allowed = array( 'text', 'email', 'tel', 'url', 'number', 'textarea', 'select', 'radio', 'checkbox', 'ranking', 'heading' );
		return in_array( $type, $allowed, true ) ? $type : 'text';
	}

	/**
	 * @return list<array{value:string,label:string}>
	 */
	private static function select_options( string $raw ): array {
		$lines = preg_split( '/\R/', $raw );
		$lines = is_array( $lines ) ? $lines : array();
		$out   = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( str_contains( $line, '|' ) ) {
				$parts = explode( '|', $line, 2 );
				$value = trim( $parts[0] );
				$label = trim( $parts[1] ?? '' );
			} else {
				$value = $line;
				$label = $line;
			}
			if ( '' === $value ) {
				continue;
			}
			$out[] = array(
				'value' => $value,
				'label' => '' !== $label ? $label : $value,
			);
		}

		return $out;
	}

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function surface_class( array $attributes ): string {
		return ( isset( $attributes['surface'] ) && 'glass' === $attributes['surface'] )
			? 'wtbf-surface--glass'
			: 'wtbf-surface--navy';
	}

	/**
	 * Sortable ranking list. JS builds the drag-and-drop UI; the hidden input
	 * carries the ranked option values as a JSON array.
	 *
	 * @param list<array{value:string,label:string}> $options Options.
	 */
	private static function render_ranking( string $field_id, string $input_id, string $label, string $help_id, bool $required, int $max, array $options ): string {
		$label_id = $input_id . '-label';
		$attrs    = ' data-wtbf-ranking=""';
		if ( $required ) {
			$attrs .= ' data-wtbf-ranking-required="1"';
		}
		if ( $max > 0 ) {
			$attrs .= ' data-max="' . esc_attr( (string) $max ) . '"';
			$attrs .= ' data-label-full="' . esc_attr(
				sprintf(
					/* translators: %d: maximum number of ranked options */
					_n( 'You can select at most %d option.', 'You can select at most %d options.', $max, 'wiedenroth-technologies-blockforge' ),
					$max
				)
			) . '"';
		}
		$described = '' !== $help_id ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';

		$html  = '<span class="wtbf-form-field__label" id="' . esc_attr( $label_id ) . '">';
		$html .= esc_html( '' !== $label ? $label : $field_id );
		if ( $required ) {
			$html .= '<span class="wtbf-form-field__req" aria-hidden="true">*</span>';
		}
		$html .= '</span>';
		$html .= '<div class="wtbf-ranking" id="' . esc_attr( $input_id ) . '" role="group" aria-labelledby="' . esc_attr( $label_id ) . '"' . $described . $attrs;
		$html .= ' data-label-ranked="' . esc_attr__( 'Your ranking', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-pool="' . esc_attr__( 'Not selected', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-empty="' . esc_attr__( 'Nothing selected yet. Tap “Select” or drag an option here.', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-add="' . esc_attr__( 'Select', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-remove="' . esc_attr__( 'Remove', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-up="' . esc_attr__( 'Move up', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-down="' . esc_attr__( 'Move down', 'wiedenroth-technologies-blockforge' ) . '"';
		$html .= ' data-label-required="' . esc_attr(
			sprintf(
				/* translators: %s: field label */
				__( 'Please select at least one option for “%s”.', 'wiedenroth-technologies-blockforge' ),
				'' !== $label ? $label : $field_id
			)
		) . '"';
		$html .= '>';
		$html .= '<ul class="wtbf-ranking__fallback">';
		foreach ( $options as $option ) {
			$html .= '<li data-value="' . esc_attr( $option['value'] ) . '">' . esc_html( $option['label'] ) . '</li>';
		}
		$html .= '</ul>';
		$html .= '<input type="hidden" class="wtbf-ranking__value" name="' . esc_attr( $field_id ) . '">';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Turn a posted ranking (JSON array or list of option values) into
	 * "1. Label, 2. Label". Unknown or duplicate values are rejected.
	 *
	 * @param mixed $raw Posted value.
	 * @return string|WP_Error
	 */
	private static function ranking_value( $raw, string $options_raw, int $max = 0 ) {
		if ( is_string( $raw ) ) {
			$raw     = trim( $raw );
			$decoded = '' === $raw ? array() : json_decode( $raw, true );
			$raw     = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $raw ) ) {
			return '';
		}

		$labels = array();
		foreach ( self::select_options( $options_raw ) as $option ) {
			$labels[ $option['value'] ] = $option['label'];
		}

		$parts = array();
		$seen  = array();
		foreach ( array_values( $raw ) as $item ) {
			$item = is_scalar( $item ) ? trim( (string) $item ) : '';
			if ( '' === $item ) {
				continue;
			}
			if ( ! isset( $labels[ $item ] ) || isset( $seen[ $item ] ) ) {
				return self::error( 'wtbf_form_option', __( 'Please select a valid option.', 'wiedenroth-technologies-blockforge' ), 400 );
			}
			$seen[ $item ] = true;
			$parts[]       = ( count( $parts ) + 1 ) . '. ' . $labels[ $item ];
		}

		if ( $max > 0 && count( $parts ) > $max ) {
			return self::error(
				'wtbf_form_ranking_max',
				sprintf(
					/* translators: %d: maximum number of ranked options */
					_n( 'You can select at most %d option.', 'You can select at most %d options.', $max, 'wiedenroth-technologies-blockforge' ),
					$max
				),
				400
			);
		}

		return implode( ', ', $parts );
	}

	/**
	 * Maximum number of ranked options (0 = no limit).
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 */
	private static function ranking_max( array $attributes ): int {
		$max = isset( $attributes['maxRanked'] ) && is_numeric( $attributes['maxRanked'] ) ? (int) $attributes['maxRanked'] : 0;
		return max( 0, $max );
	}

	/**
	 * Nonce action bound to both post and form so a nonce from another post
	 * with the same form ID cannot authorize submissions.
	 */
	private static function nonce_action( int $post_id, string $form_id ): string {
		return 'wtbf_form_' . $post_id . '_' . $form_id;
	}

	/**
	 * REST cookie auth drops the logged-in user when X-WP-Nonce is missing.
	 * The form sends its own nonce, so restore the cookie user before checking it.
	 */
	private static function restore_cookie_user(): void {
		if ( is_user_logged_in() ) {
			return;
		}

		$user_id = wp_validate_auth_cookie( '', 'logged_in' );
		if ( $user_id ) {
			wp_set_current_user( (int) $user_id );
		}
	}

	private static function sentrygate_enabled(): bool {
		return class_exists( 'SentryGate_Form_Challenge' ) && SentryGate_Form_Challenge::is_enabled();
	}

	private static function client_ip(): string {
		if ( ! isset( $_SERVER['REMOTE_ADDR'] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) );
	}

	private static function is_rate_limited( string $form_id ): bool {
		$limit = (int) apply_filters( 'blockforge_form_rate_limit', 5, $form_id );
		if ( $limit < 1 ) {
			return false;
		}

		$count = (int) get_transient( self::rate_key( $form_id ) );
		return $count >= $limit;
	}

	private static function bump_rate_limit( string $form_id ): void {
		$key   = self::rate_key( $form_id );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	}

	private static function rate_key( string $form_id ): string {
		return 'wtbf_form_' . md5( self::client_ip() . '|' . $form_id );
	}

	private static function error( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
