<?php
/**
 * Comments feature must opt-in and not override Discussion settings when off.
 *
 * @package BlockForge
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Covers BlockForge_Comments defaults and pre_option_* pass-through.
 */
final class CommentsDefaultsTest extends TestCase {

	private BlockForge_Comments $comments;

	protected function setUp(): void {
		parent::setUp();
		BlockForge_Test_Wp_State::reset();
		$this->comments = new BlockForge_Comments();
	}

	public function test_defaults_are_disabled_for_fresh_installs(): void {
		$defaults = BlockForge_Comments::defaults();
		$this->assertFalse( $defaults['enabled'] );
	}

	public function test_fresh_install_is_disabled_and_preserves_moderation_pre_option(): void {
		// No wtbf_comments option yet — settings merge with defaults (enabled=false).
		$this->assertArrayNotHasKey( BlockForge_Comments::OPTION, BlockForge_Test_Wp_State::$data['options'] );
		$this->assertFalse( BlockForge_Comments::is_enabled() );

		$this->assertFalse( $this->comments->filter_comment_moderation() );
		$this->assertFalse( $this->comments->filter_comment_registration() );
		$this->assertFalse( $this->comments->filter_default_comment_status() );
		$this->assertFalse( $this->comments->filter_thread_comments() );
		$this->assertFalse( $this->comments->filter_thread_comments_depth() );
		$this->assertFalse( $this->comments->filter_close_for_old() );
		$this->assertFalse( $this->comments->filter_close_days() );
	}

	public function test_seed_defaults_inherits_wordpress_comment_moderation(): void {
		BlockForge_Test_Wp_State::$data['options']['comment_moderation'] = '1';

		BlockForge_Comments::seed_defaults();

		$stored = BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ];
		$this->assertIsArray( $stored );
		$this->assertFalse( $stored['enabled'] );
		$this->assertTrue( $stored['moderation'] );

		// Second seed must not overwrite an existing option (sites with saved settings).
		BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ]['enabled'] = true;
		BlockForge_Comments::seed_defaults();
		$this->assertTrue(
			BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ]['enabled']
		);
	}

	public function test_enabled_settings_drive_pre_option_filters(): void {
		BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ] = array(
			'enabled'               => true,
			'logged_in_only'        => true,
			'guest_visibility'      => 'comments_and_notice',
			'post_types'            => array( 'post' ),
			'threading'             => true,
			'moderation'            => true,
			'close_after_days'      => 14,
			'author_delete_minutes' => 30,
		);

		$this->assertTrue( BlockForge_Comments::is_enabled() );
		$this->assertSame( 1, $this->comments->filter_comment_moderation() );
		$this->assertSame( 1, $this->comments->filter_comment_registration() );
		$this->assertSame( 'open', $this->comments->filter_default_comment_status() );
		$this->assertSame( 1, $this->comments->filter_thread_comments() );
		$this->assertSame( 5, $this->comments->filter_thread_comments_depth() );
		$this->assertSame( 1, $this->comments->filter_close_for_old() );
		$this->assertSame( 14, $this->comments->filter_close_days() );
	}

	public function test_existing_enabled_option_remains_enabled(): void {
		// Backward compatibility: sites that already saved enabled=true stay on.
		BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ] = array(
			'enabled'          => true,
			'logged_in_only'   => true,
			'guest_visibility' => 'comments_and_notice',
			'post_types'       => array( 'post' ),
			'threading'        => true,
			'moderation'       => false,
			'close_after_days' => 0,
			'author_delete_minutes' => 30,
		);

		$this->assertTrue( BlockForge_Comments::is_enabled() );
		$this->assertSame( 0, $this->comments->filter_comment_moderation() );
	}

	public function test_pings_open_passes_through_when_disabled(): void {
		$this->assertFalse( BlockForge_Comments::is_enabled() );
		$this->assertTrue( $this->comments->filter_pings_open( true, 1 ) );
		$this->assertFalse( $this->comments->filter_pings_open( false, 1 ) );
	}

	public function test_disabled_module_is_noop_for_core_comment_hooks(): void {
		$this->assertFalse( BlockForge_Comments::is_enabled() );

		$this->assertTrue( $this->comments->filter_comments_open( true, 1 ) );
		$this->assertFalse( $this->comments->filter_comments_open( false, 1 ) );

		$this->assertTrue( BlockForge_Comments::viewer_sees_comments() );

		$comments = array( 'keep-me' );
		$this->assertSame( $comments, $this->comments->filter_the_comments( $comments, null ) );

		$rest_args = array( 'post' => 12 );
		$this->assertSame( $rest_args, $this->comments->filter_rest_comment_query( $rest_args ) );

		$this->assertTrue( $this->comments->rest_allow_anonymous( true ) );
		$this->assertFalse( $this->comments->rest_allow_anonymous( false ) );

		$payload = array(
			'comment_post_ID' => 99,
			'comment_content' => 'Native WordPress comment',
		);
		$this->assertSame( $payload, $this->comments->preprocess_comment( $payload ) );

		$form_defaults = array( 'title_reply' => 'Leave a Reply' );
		$this->assertSame( $form_defaults, $this->comments->comment_form_defaults( $form_defaults ) );

		$this->assertSame( '<div>core</div>', $this->comments->filter_comments_block( '<div>core</div>', array() ) );
		$this->assertSame( '<form></form>', $this->comments->wrap_comments_form( '<form></form>', array() ) );
		$this->assertSame( '<a>reply</a>', $this->comments->append_delete_link( '<a>reply</a>', array() ) );
	}

	public function test_enabled_module_still_closes_out_of_scope_and_blocks_guests(): void {
		BlockForge_Test_Wp_State::$data['options'][ BlockForge_Comments::OPTION ] = array(
			'enabled'               => true,
			'logged_in_only'        => true,
			'guest_visibility'      => 'members',
			'post_types'            => array( 'post' ),
			'threading'             => true,
			'moderation'            => false,
			'close_after_days'      => 0,
			'author_delete_minutes' => 30,
		);

		$post = new WP_Post(
			array(
				'ID'          => 5,
				'post_type'   => 'post',
				'post_status' => 'publish',
			)
		);
		BlockForge_Test_Wp_State::$data['posts'][5] = $post;

		$this->assertTrue( $this->comments->filter_comments_open( true, 5 ) );
		$this->assertFalse( BlockForge_Comments::viewer_sees_comments() );
		$this->assertFalse( $this->comments->rest_allow_anonymous( true ) );

		$rest = $this->comments->filter_rest_comment_query( array( 'post' => 5 ) );
		$this->assertSame( array( 0 ), $rest['comment__in'] );
	}
}
