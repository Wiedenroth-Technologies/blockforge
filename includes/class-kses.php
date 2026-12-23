<?php
/**
 * Shared late-escaping allowlists for trusted plugin HTML.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Kses
 */
class BlockForge_Kses {

	/**
	 * @return array<string, array<string, bool>>
	 */
	public static function form_allowed_html(): array {
		$global = self::global_attrs();
		$extra  = array(
			'form'     => array_merge(
				$global,
				array(
					'method'     => true,
					'action'     => true,
					'novalidate' => true,
					'name'       => true,
				)
			),
			'fieldset' => array_merge( $global, array( 'disabled' => true ) ),
			'legend'   => $global,
			'label'    => array_merge( $global, array( 'for' => true ) ),
			'input'    => array_merge(
				$global,
				array(
					'type'         => true,
					'name'         => true,
					'value'        => true,
					'placeholder'  => true,
					'checked'      => true,
					'disabled'     => true,
					'readonly'     => true,
					'required'     => true,
					'min'          => true,
					'max'          => true,
					'step'         => true,
					'minlength'    => true,
					'maxlength'    => true,
					'pattern'      => true,
					'autocomplete' => true,
					'inputmode'    => true,
					'size'         => true,
					'multiple'     => true,
					'accept'       => true,
				)
			),
			'textarea' => array_merge(
				$global,
				array(
					'name'         => true,
					'rows'         => true,
					'cols'         => true,
					'placeholder'  => true,
					'disabled'     => true,
					'readonly'     => true,
					'required'     => true,
					'minlength'    => true,
					'maxlength'    => true,
					'autocomplete' => true,
				)
			),
			'select'   => array_merge(
				$global,
				array(
					'name'     => true,
					'disabled' => true,
					'required' => true,
					'multiple' => true,
					'size'     => true,
				)
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
				'label'    => true,
				'class'    => true,
			),
			'optgroup' => array(
				'label'    => true,
				'disabled' => true,
				'class'    => true,
			),
			'button'   => array_merge(
				$global,
				array(
					'type'     => true,
					'name'     => true,
					'value'    => true,
					'disabled' => true,
				)
			),
			'details'  => array_merge( $global, array( 'open' => true ) ),
			'summary'  => $global,
		);

		return array_merge( wp_kses_allowed_html( 'post' ), $extra );
	}

	/**
	 * @return array<string, array<string, bool>>
	 */
	public static function challenge_allowed_html(): array {
		$global = self::global_attrs();

		return array_merge(
			self::svg_allowed_html(),
			array(
				'div'      => $global,
				'p'        => $global,
				'span'     => $global,
				'strong'   => $global,
				'fieldset' => $global,
				'legend'   => $global,
				'label'    => array_merge( $global, array( 'for' => true ) ),
				'input'    => array_merge(
					$global,
					array(
						'type'         => true,
						'name'         => true,
						'value'        => true,
						'required'     => true,
						'checked'      => true,
						'autocomplete' => true,
					)
				),
				'button'   => array_merge(
					$global,
					array(
						'type' => true,
					)
				),
			)
		);
	}

	/**
	 * @return array<string, array<string, bool>>
	 */
	public static function slides_allowed_html(): array {
		$global = self::global_attrs();
		$extra  = array(
			'article' => $global,
			'section' => $global,
			'div'     => $global,
			'span'    => $global,
			'a'       => array_merge(
				$global,
				array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'title'  => true,
				)
			),
			'img'     => array_merge(
				$global,
				array(
					'src'           => true,
					'srcset'        => true,
					'sizes'         => true,
					'alt'           => true,
					'width'         => true,
					'height'        => true,
					'loading'       => true,
					'decoding'      => true,
					'fetchpriority' => true,
				)
			),
			'picture' => $global,
			'source'  => array(
				'src'    => true,
				'srcset' => true,
				'sizes'  => true,
				'type'   => true,
				'media'  => true,
			),
			'button'  => array_merge(
				$global,
				array(
					'type' => true,
				)
			),
		);

		return array_merge( wp_kses_allowed_html( 'post' ), self::svg_allowed_html(), $extra );
	}

	/**
	 * @return array<string, array<string, bool>>
	 */
	private static function svg_allowed_html(): array {
		return array(
			'svg'    => array(
				'xmlns'           => true,
				'width'           => true,
				'height'          => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
				'role'            => true,
				'class'           => true,
			),
			'path'   => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'class'           => true,
			),
			'circle' => array(
				'cx'     => true,
				'cy'     => true,
				'r'      => true,
				'fill'   => true,
				'stroke' => true,
				'class'  => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
				'fill'   => true,
				'stroke' => true,
				'class'  => true,
			),
			'g'      => array(
				'fill'   => true,
				'stroke' => true,
				'class'  => true,
			),
		);
	}

	/**
	 * Shared attributes including Interactivity / BlockForge / SentryGate data-*.
	 *
	 * @return array<string, bool>
	 */
	private static function global_attrs(): array {
		return array(
			'id'                             => true,
			'class'                          => true,
			'style'                          => true,
			'title'                          => true,
			'role'                           => true,
			'aria-label'                     => true,
			'aria-labelledby'                => true,
			'aria-describedby'               => true,
			'aria-hidden'                    => true,
			'aria-live'                      => true,
			'aria-expanded'                  => true,
			'aria-controls'                  => true,
			'aria-current'                   => true,
			'aria-disabled'                  => true,
			'aria-required'                  => true,
			'aria-busy'                      => true,
			'hidden'                         => true,
			'tabindex'                       => true,
			'data-wtbf-show-when'            => true,
			'data-wtbf-required'             => true,
			'data-wtbf-ranking'              => true,
			'data-wtbf-ranking-required'     => true,
			'data-wtbf-delete-comment'       => true,
			'data-max'                       => true,
			'data-value'                     => true,
			'data-label-ranked'              => true,
			'data-label-pool'                => true,
			'data-label-empty'               => true,
			'data-label-add'                 => true,
			'data-label-remove'              => true,
			'data-label-up'                  => true,
			'data-label-down'                => true,
			'data-label-full'                => true,
			'data-label-required'            => true,
			'data-slide'                     => true,
			'data-slide-index'               => true,
			'data-sentrygate-form-challenge' => true,
			'data-expires-in'                => true,
			'data-sentrygate-choice-wrap'    => true,
			'data-sentrygate-refresh'        => true,
			'data-wp-interactive'            => true,
			'data-wp-context'                => true,
			'data-wp-init'                   => true,
			'data-wp-on--submit'             => true,
			'data-wp-on--change'             => true,
			'data-wp-on--input'              => true,
			'data-wp-on--click'              => true,
			'data-wp-bind--hidden'           => true,
			'data-wp-bind--disabled'         => true,
			'data-wp-bind--aria-busy'        => true,
			'data-wp-bind--aria-expanded'    => true,
			'data-wp-text'                   => true,
			'data-wp-class--is-success'      => true,
			'data-wp-class--is-error'        => true,
		);
	}
}
