<?php
/**
 * Regression tests for Image Optimizer attachment URL resolution.
 *
 * @package BlockForge
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Covers relative ?src= paths that must resolve before attachment_url_to_postid().
 */
final class ImageOptimizerAttachmentUrlTest extends TestCase {

	private BlockForge_Image_Optimizer $optimizer;

	protected function setUp(): void {
		parent::setUp();
		BlockForge_Test_Wp_State::reset();
		$GLOBALS['wpdb'] = new BlockForge_Test_Wpdb();
		$this->optimizer = new BlockForge_Image_Optimizer();
	}

	/**
	 * @param object $object Object.
	 * @param string $method Method.
	 * @param mixed  ...$args Args.
	 * @return mixed
	 */
	private function invoke( object $object, string $method, mixed ...$args ): mixed {
		$ref = new ReflectionMethod( $object, $method );
		$ref->setAccessible( true );
		return $ref->invoke( $object, ...$args );
	}

	public function test_relative_upload_path_resolves_to_attachment_id(): void {
		$relative = '/wp-content/uploads/2024/01/photo.jpg';
		$absolute = 'https://example.com/wp-content/uploads/2024/01/photo.jpg';
		$path     = '/var/www/wp-content/uploads/2024/01/photo.jpg';

		BlockForge_Test_Wp_State::$data['attachment_url_map'][ $absolute ] = 42;
		$this->seed_public_attachment( 42, $path );

		$id = $this->invoke( $this->optimizer, 'attachment_id_from_url', $relative );

		$this->assertSame( 42, $id );
		$this->assertContains(
			$absolute,
			BlockForge_Test_Wp_State::$data['attachment_url_lookups'],
			'Relative src must be expanded to a full uploads URL before lookup.'
		);
		$this->assertTrue(
			(bool) $this->invoke( $this->optimizer, 'is_publicly_servable_image', 42, $path )
		);
	}

	public function test_absolute_upload_url_still_resolves(): void {
		$absolute = 'https://example.com/wp-content/uploads/2024/01/photo.jpg';
		$path     = '/var/www/wp-content/uploads/2024/01/photo.jpg';

		BlockForge_Test_Wp_State::$data['attachment_url_map'][ $absolute ] = 42;
		$this->seed_public_attachment( 42, $path );

		$id = $this->invoke( $this->optimizer, 'attachment_id_from_url', $absolute );

		$this->assertSame( 42, $id );
		$this->assertTrue(
			(bool) $this->invoke( $this->optimizer, 'is_publicly_servable_image', 42, $path )
		);
	}

	public function test_subdirectory_relative_path_does_not_double_home_prefix(): void {
		BlockForge_Test_Wp_State::$data['home_url'] = 'https://example.com/blog';
		BlockForge_Test_Wp_State::$data['upload_dir'] = array(
			'basedir' => '/var/www/blog/wp-content/uploads',
			'baseurl' => 'https://example.com/blog/wp-content/uploads',
			'error'   => false,
		);

		$relative = '/blog/wp-content/uploads/2024/01/photo.jpg';
		$absolute = 'https://example.com/blog/wp-content/uploads/2024/01/photo.jpg';

		BlockForge_Test_Wp_State::$data['attachment_url_map'][ $absolute ] = 7;

		$id = $this->invoke( $this->optimizer, 'attachment_id_from_url', $relative );

		$this->assertSame( 7, $id );
		$this->assertContains( $absolute, BlockForge_Test_Wp_State::$data['attachment_url_lookups'] );
		$this->assertNotContains(
			'https://example.com/blog/blog/wp-content/uploads/2024/01/photo.jpg',
			BlockForge_Test_Wp_State::$data['attachment_url_lookups'],
			'home_url() must not double the subdirectory prefix for to_query_src paths.'
		);
	}

	public function test_generated_size_relative_path_strips_dimensions(): void {
		$relative = '/wp-content/uploads/2024/01/photo-1024x768.jpg';
		$full     = 'https://example.com/wp-content/uploads/2024/01/photo-1024x768.jpg';
		$original = 'https://example.com/wp-content/uploads/2024/01/photo.jpg';

		BlockForge_Test_Wp_State::$data['attachment_url_map'][ $original ] = 99;

		$id = $this->invoke( $this->optimizer, 'attachment_id_from_url', $relative );

		$this->assertSame( 99, $id );
		$this->assertContains( $full, BlockForge_Test_Wp_State::$data['attachment_url_lookups'] );
		$this->assertContains( $original, BlockForge_Test_Wp_State::$data['attachment_url_lookups'] );
	}

	public function test_missing_attachment_id_is_not_publicly_servable(): void {
		$this->assertFalse(
			(bool) $this->invoke(
				$this->optimizer,
				'is_publicly_servable_image',
				0,
				'/var/www/wp-content/uploads/2024/01/missing.jpg'
			)
		);
	}

	public function test_private_parent_attachment_is_rejected(): void {
		$path = '/var/www/wp-content/uploads/2024/01/secret.jpg';
		$this->seed_public_attachment( 55, $path );

		$attachment = BlockForge_Test_Wp_State::$data['posts'][55];
		$attachment->post_parent = 10;
		BlockForge_Test_Wp_State::$data['posts'][10] = new WP_Post(
			array(
				'ID'            => 10,
				'post_type'     => 'post',
				'post_status'   => 'private',
				'post_password' => '',
			)
		);
		BlockForge_Test_Wp_State::$data['publicly_viewable'][10] = false;

		$this->assertFalse(
			(bool) $this->invoke( $this->optimizer, 'is_publicly_servable_image', 55, $path )
		);
	}

	public function test_unknown_relative_path_returns_zero_and_is_rejected(): void {
		$relative = '/wp-content/uploads/2024/01/unknown.jpg';
		$path     = '/var/www/wp-content/uploads/2024/01/unknown.jpg';

		$id = $this->invoke( $this->optimizer, 'attachment_id_from_url', $relative );

		$this->assertSame( 0, $id );
		$this->assertFalse(
			(bool) $this->invoke( $this->optimizer, 'is_publicly_servable_image', $id, $path )
		);
	}

	public function test_related_edited_and_scaled_files_resolve_with_cached_bulk_lookup(): void {
		$wpdb          = new BlockForge_Test_Wpdb();
		$wpdb->files   = array(
			(object) array(
				'post_id'    => '101',
				'meta_value' => '2026/11/Kanada-e1796391019438.jpg',
				'backups'    => serialize( array( 'full-orig' => array( 'file' => 'Kanada-original.jpg' ) ) ),
			),
			(object) array(
				'post_id'    => '102',
				'meta_value' => '2026/11/Wertungstabelle-scaled.jpg',
				'backups'    => null,
			),
			(object) array(
				'post_id'    => '103',
				'meta_value' => '2026/11/Converted.webp',
				'backups'    => null,
			),
		);
		$wpdb->originals = array(
			(object) array(
				'post_id'  => '103',
				'original' => 's:14:"original_image";s:13:"Different.jpg";}',
			),
		);
		$GLOBALS['wpdb'] = $wpdb;
		try {
			$base = '/wp-content/uploads/2026/11/';
			$this->assertSame( 101, $this->invoke( $this->optimizer, 'attachment_id_from_url', $base . 'Kanada-300x200.jpg' ) );
			$this->assertSame( 101, $this->invoke( $this->optimizer, 'attachment_id_from_url', $base . 'Kanada-original-300x200.jpg' ) );
			$this->assertSame( 102, $this->invoke( $this->optimizer, 'attachment_id_from_url', $base . 'Wertungstabelle-300x200.jpg' ) );
			$this->assertSame( 103, $this->invoke( $this->optimizer, 'attachment_id_from_url', $base . 'Different-300x200.jpg' ) );
			$this->assertSame( 0, $this->invoke( $this->optimizer, 'attachment_id_from_url', $base . 'unknown.jpg' ) );
			$this->assertSame( 2, $wpdb->queries );
		} finally {
			$GLOBALS['wpdb'] = new BlockForge_Test_Wpdb();
		}
	}

	public function test_normalized_names_remove_size_edit_and_scaled_suffixes(): void {
		$this->assertSame( 'canada.jpg', $this->invoke( $this->optimizer, 'normalize_basename', 'Canada-e1796391019438-300x200.jpg' ) );
		$this->assertSame( 'canada.jpg', $this->invoke( $this->optimizer, 'normalize_basename', 'Canada-scaled-e1796391019438.jpg' ) );
		$this->assertSame( 'canada.jpg', $this->invoke( $this->optimizer, 'normalize_basename', 'Canada-scaled.jpg' ) );
		$this->assertSame( 'canada.jpg', $this->invoke( $this->optimizer, 'normalize_basename', 'Canada-e1796391019438-scaled.jpg' ) );
	}

	/**
	 * @param int    $id   Attachment ID.
	 * @param string $path Absolute filesystem path.
	 */
	private function seed_public_attachment( int $id, string $path ): void {
		BlockForge_Test_Wp_State::$data['posts'][ $id ] = new WP_Post(
			array(
				'ID'            => $id,
				'post_type'     => 'attachment',
				'post_status'   => 'inherit',
				'post_parent'   => 0,
				'post_password' => '',
			)
		);
		BlockForge_Test_Wp_State::$data['attachment_is_image'][ $id ] = true;
		BlockForge_Test_Wp_State::$data['attached_files'][ $id ]      = $path;
		BlockForge_Test_Wp_State::$data['attachment_metadata'][ $id ] = array(
			'file' => '2024/01/' . basename( $path ),
		);
	}
}
