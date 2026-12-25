<?php
/**
 * Latest Posts must exclude password-protected posts and never leak excerpts.
 *
 * @package BlockForge
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Covers BlockForge_Latest_Posts query args and excerpt password gate.
 */
final class LatestPostsPasswordTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		BlockForge_Test_Wp_State::reset();
	}

	/**
	 * @param string $method Method.
	 * @param mixed  ...$args Args.
	 * @return mixed
	 */
	private function invoke( string $method, mixed ...$args ): mixed {
		$ref = new ReflectionMethod( BlockForge_Latest_Posts::class, $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	public function test_query_sets_has_password_false(): void {
		$this->invoke(
			'query',
			array(
				'postType' => 'post',
				'perPage'  => 4,
				'showAll'  => false,
			),
			null
		);

		$args = BlockForge_Test_Wp_State::$data['last_wp_query_args'];
		$this->assertIsArray( $args );
		$this->assertArrayHasKey( 'has_password', $args );
		$this->assertFalse( $args['has_password'] );
		$this->assertSame( 'publish', $args['post_status'] );
	}

	public function test_excerpt_returns_empty_for_password_protected_post(): void {
		$post = new WP_Post(
			array(
				'ID'            => 31,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_password' => 'lock',
				'post_excerpt'  => 'SECRET_EXCERPT_TOKEN from protected post',
				'post_content'  => 'SECRET_CONTENT_TOKEN body of protected post',
			)
		);

		$excerpt = $this->invoke( 'excerpt', $post, 18 );

		$this->assertSame( '', $excerpt );
		$this->assertStringNotContainsString( 'SECRET_EXCERPT_TOKEN', $excerpt );
		$this->assertStringNotContainsString( 'SECRET_CONTENT_TOKEN', $excerpt );
	}

	public function test_excerpt_returns_public_excerpt(): void {
		$post = new WP_Post(
			array(
				'ID'            => 32,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_password' => '',
				'post_excerpt'  => 'Public teaser about the article',
				'post_content'  => 'Full public body',
			)
		);

		$excerpt = $this->invoke( 'excerpt', $post, 18 );

		$this->assertStringContainsString( 'Public teaser', $excerpt );
	}

	public function test_render_filters_password_protected_posts_from_listing(): void {
		$secret = new WP_Post(
			array(
				'ID'            => 41,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Secret listing',
				'post_password' => 'lock',
				'post_excerpt'  => 'SECRET_LISTING_EXCERPT',
				'post_content'  => 'SECRET_LISTING_BODY',
				'post_author'   => 1,
			)
		);
		$public = new WP_Post(
			array(
				'ID'            => 42,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Public listing',
				'post_password' => '',
				'post_excerpt'  => 'Visible teaser',
				'post_content'  => 'Visible body',
				'post_author'   => 1,
			)
		);

		BlockForge_Test_Wp_State::$data['wp_query_posts'] = array( $secret, $public );
		BlockForge_Test_Wp_State::$data['posts'][41]      = $secret;
		BlockForge_Test_Wp_State::$data['posts'][42]      = $public;

		$html = BlockForge_Latest_Posts::render(
			array(
				'postType'    => 'post',
				'perPage'     => 10,
				'showAll'     => true,
				'design'      => 'articles',
				'showExcerpt' => true,
				'showHeader'  => true,
				'heading'     => 'News',
			)
		);

		$this->assertStringContainsString( 'Public listing', $html );
		$this->assertStringContainsString( 'Visible teaser', $html );
		$this->assertStringNotContainsString( 'Secret listing', $html );
		$this->assertStringNotContainsString( 'SECRET_LISTING_EXCERPT', $html );
		$this->assertStringNotContainsString( 'SECRET_LISTING_BODY', $html );
	}
}
