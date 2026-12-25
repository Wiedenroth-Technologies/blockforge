<?php
/**
 * Schema must not leak FAQ/Person data from password-protected posts.
 *
 * @package BlockForge
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Covers BlockForge_Content_Schema::print_graph() password gate.
 */
final class ContentSchemaPasswordTest extends TestCase {

	private BlockForge_Content_Schema $schema;

	protected function setUp(): void {
		parent::setUp();
		BlockForge_Test_Wp_State::reset();
		BlockForge_Test_Wp_State::$data['content_enabled']['schema'] = true;
		BlockForge_Test_Wp_State::$data['is_singular']               = true;
		$this->schema = new BlockForge_Content_Schema();
	}

	/**
	 * Accordion FAQ markup stored as JSON blocks for parse_blocks() stub.
	 */
	private function faq_blocks_json( string $question, string $answer ): string {
		return (string) wp_json_encode(
			array(
				array(
					'blockName'   => 'wt/accordion-item',
					'attrs'       => array(
						'title'  => $question,
						'answer' => $answer,
					),
					'innerBlocks' => array(
						array(
							'blockName' => 'core/paragraph',
							'attrs'     => array( 'answer' => $answer ),
							'innerHTML' => $answer,
						),
					),
				),
			)
		);
	}

	public function test_password_protected_post_does_not_emit_faq_or_person_schema(): void {
		$post = new WP_Post(
			array(
				'ID'            => 21,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Secret FAQ',
				'post_password' => 's3cret',
				'post_content'  => $this->faq_blocks_json( 'Hidden question?', 'SECRET_ANSWER_TOKEN' ),
			)
		);
		BlockForge_Test_Wp_State::$data['posts'][21]        = $post;
		BlockForge_Test_Wp_State::$data['current_post_id'] = 21;
		BlockForge_Test_Wp_State::$data['publicly_viewable'][21] = true;

		ob_start();
		$this->schema->print_graph();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'application/ld+json', $html );
		$this->assertStringContainsString( 'Organization', $html );
		$this->assertStringNotContainsString( 'FAQPage', $html );
		$this->assertStringNotContainsString( 'SECRET_ANSWER_TOKEN', $html );
		$this->assertStringNotContainsString( 'Hidden question?', $html );
		$this->assertStringNotContainsString( '"@type":"Person"', $html );
	}

	public function test_public_post_emits_faq_schema(): void {
		$post = new WP_Post(
			array(
				'ID'            => 22,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Public FAQ',
				'post_password' => '',
				'post_content'  => $this->faq_blocks_json( 'Public question?', 'PUBLIC_ANSWER_TOKEN' ),
			)
		);
		BlockForge_Test_Wp_State::$data['posts'][22]        = $post;
		BlockForge_Test_Wp_State::$data['current_post_id'] = 22;
		BlockForge_Test_Wp_State::$data['publicly_viewable'][22] = true;

		ob_start();
		$this->schema->print_graph();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'FAQPage', $html );
		$this->assertStringContainsString( 'Public question?', $html );
		$this->assertStringContainsString( 'PUBLIC_ANSWER_TOKEN', $html );
	}
}
