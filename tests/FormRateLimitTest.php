<?php
/**
 * Form rate limit must increment before mail so outages cannot flood the inbox.
 *
 * Full handle()-path coverage also lives in tests/FormRankingAndAuthTest.php [d].
 *
 * @package BlockForge
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Covers BlockForge_Form rate-limit helpers and bump-before-mail ordering.
 */
final class FormRateLimitTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		BlockForge_Test_Wp_State::reset();
		BlockForge_Test_Wp_State::$data['options']['admin_email'] = 'admin@example.test';
		BlockForge_Test_Wp_State::$data['wp_mail_result']         = true;
		BlockForge_Test_Wp_State::$data['stored_entries']         = 0;
		$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

		require_once __DIR__ . '/form-phpunit-stubs.php';
		if ( ! class_exists( 'BlockForge_Form', false ) ) {
			require_once dirname( __DIR__ ) . '/includes/class-form.php';
		}
	}

	/**
	 * @param string $method Method.
	 * @param mixed  ...$args Args.
	 * @return mixed
	 */
	private function invoke( string $method, mixed ...$args ): mixed {
		$ref = new ReflectionMethod( BlockForge_Form::class, $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	public function test_bump_increments_transient_used_by_is_rate_limited(): void {
		add_filter(
			'blockforge_form_rate_limit',
			static function () {
				return 2;
			}
		);

		$this->assertFalse( (bool) $this->invoke( 'is_rate_limited', 'contact' ) );
		$this->invoke( 'bump_rate_limit', 'contact' );
		$this->invoke( 'bump_rate_limit', 'contact' );
		$this->assertTrue( (bool) $this->invoke( 'is_rate_limited', 'contact' ) );
	}

	public function test_handle_bumps_rate_limit_before_mail_failure(): void {
		add_filter(
			'blockforge_form_rate_limit',
			static function () {
				return 2;
			}
		);
		BlockForge_Test_Wp_State::$data['wp_mail_result'] = false;

		$post                 = new WP_Post();
		$post->ID             = 90;
		$post->post_status    = 'publish';
		$post->post_password  = '';
		$post->post_content   = (string) wp_json_encode(
			array(
				array(
					'blockName'   => 'wt/form',
					'attrs'       => array(
						'formId'         => 'rate-mail',
						'successMessage' => 'Thanks',
						'recipient'      => 'forms@example.test',
						'subject'        => 'Form',
						'mailContent'    => 'notice',
					),
					'innerBlocks' => array(
						array(
							'blockName'   => 'wt/form-field',
							'attrs'       => array(
								'fieldId'  => 'name',
								'type'     => 'text',
								'label'    => 'Name',
								'required' => true,
							),
							'innerBlocks' => array(),
						),
					),
				),
			)
		);
		BlockForge_Test_Wp_State::$data['posts'][90]              = $post;
		BlockForge_Test_Wp_State::$data['publicly_viewable'][90] = true;

		$request = new WP_REST_Request(
			array(
				'formId' => 'rate-mail',
				'postId' => 90,
				'nonce'  => 'ok-nonce',
				't'      => time() - 5,
				'hp'     => '',
				'values' => array( 'name' => 'Flood' ),
			)
		);

		$first = BlockForge_Form::handle( $request );
		$this->assertTrue( is_wp_error( $first ) );
		$this->assertSame( 'wtbf_form_mail', $first->get_error_code() );
		$this->assertSame( 1, (int) BlockForge_Test_Wp_State::$data['stored_entries'] );
		$this->assertFalse( (bool) $this->invoke( 'is_rate_limited', 'rate-mail' ), 'limit is 2; one bump is not enough' );

		$second = BlockForge_Form::handle( $request );
		$this->assertTrue( is_wp_error( $second ) );
		$this->assertSame( 'wtbf_form_mail', $second->get_error_code() );
		$this->assertSame( 2, (int) BlockForge_Test_Wp_State::$data['stored_entries'] );
		$this->assertTrue( (bool) $this->invoke( 'is_rate_limited', 'rate-mail' ) );

		$third = BlockForge_Form::handle( $request );
		$this->assertTrue( is_wp_error( $third ) );
		$this->assertSame( 'wtbf_form_limit', $third->get_error_code() );
		$this->assertSame( 2, (int) BlockForge_Test_Wp_State::$data['stored_entries'] );
	}
}
