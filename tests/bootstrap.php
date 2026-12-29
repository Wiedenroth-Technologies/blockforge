<?php
/**
 * Minimal bootstrap for BlockForge unit tests (no full WordPress install).
 *
 * @package BlockForge
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/class-image-optimizer.php';

/**
 * Mutable WordPress function stubs for focused unit tests.
 */
final class BlockForge_Test_Wp_State {
	/** @var array<string, mixed> */
	public static array $data = array();

	public static function reset(): void {
		self::$data = array(
			'is_ssl'                     => false,
			'home_url'                   => 'https://example.com',
			'upload_dir'                 => array(
				'basedir' => '/var/www/wp-content/uploads',
				'baseurl' => 'https://example.com/wp-content/uploads',
				'error'   => false,
			),
			'attachment_url_map'         => array(),
			'posts'                      => array(),
			'attachment_is_image'        => array(),
			'publicly_viewable'          => array(),
			'attached_files'             => array(),
			'attachment_metadata'        => array(),
			'post_meta'                  => array(),
			'attachment_url_lookups'     => array(),
		);
	}
}

BlockForge_Test_Wp_State::reset();

if ( ! function_exists( 'is_ssl' ) ) {
	/**
	 * @return bool
	 */
	function is_ssl() {
		return (bool) BlockForge_Test_Wp_State::$data['is_ssl'];
	}
}

if ( ! function_exists( 'home_url' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function home_url( $path = '' ) {
		$home = untrailingslashit( (string) BlockForge_Test_Wp_State::$data['home_url'] );
		$path = (string) $path;
		if ( '' === $path ) {
			return $home;
		}
		return $home . '/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'wp_get_upload_dir' ) ) {
	/**
	 * @return array<string, mixed>
	 */
	function wp_get_upload_dir() {
		return BlockForge_Test_Wp_State::$data['upload_dir'];
	}
}

if ( ! function_exists( 'attachment_url_to_postid' ) ) {
	/**
	 * @param string $url URL.
	 * @return int
	 */
	function attachment_url_to_postid( $url ) {
		BlockForge_Test_Wp_State::$data['attachment_url_lookups'][] = (string) $url;
		$map = BlockForge_Test_Wp_State::$data['attachment_url_map'];
		return isset( $map[ $url ] ) ? (int) $map[ $url ] : 0;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * @param string $url       URL.
	 * @param int    $component Component.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return wp_parse_url_native( $url, $component );
	}
}

/**
 * @param string $url       URL.
 * @param int    $component Component.
 * @return mixed
 */
function wp_parse_url_native( $url, $component = -1 ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- test bootstrap.
	return parse_url( $url, $component );
}

if ( ! function_exists( 'untrailingslashit' ) ) {
	/**
	 * @param string $value Value.
	 * @return string
	 */
	function untrailingslashit( $value ) {
		return rtrim( (string) $value, '/\\' );
	}
}

if ( ! function_exists( 'trailingslashit' ) ) {
	/**
	 * @param string $value Value.
	 * @return string
	 */
	function trailingslashit( $value ) {
		return untrailingslashit( $value ) . '/';
	}
}

if ( ! function_exists( 'wp_normalize_path' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function wp_normalize_path( $path ) {
		$path = str_replace( '\\', '/', (string) $path );
		$path = preg_replace( '#/+#', '/', $path );
		return is_string( $path ) ? $path : '';
	}
}

if ( ! function_exists( 'wp_basename' ) ) {
	/**
	 * @param string $path   Path.
	 * @param string $suffix Suffix.
	 * @return string
	 */
	function wp_basename( $path, $suffix = '' ) {
		return basename( str_replace( '\\', '/', (string) $path ), $suffix );
	}
}

if ( ! function_exists( 'get_post' ) ) {
	/**
	 * @param int|WP_Post|null $post Post.
	 * @return WP_Post|null
	 */
	function get_post( $post = null ) {
		if ( $post instanceof WP_Post ) {
			return $post;
		}
		$id = (int) $post;
		return BlockForge_Test_Wp_State::$data['posts'][ $id ] ?? null;
	}
}

if ( ! function_exists( 'wp_attachment_is_image' ) ) {
	/**
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	function wp_attachment_is_image( $attachment_id ) {
		$map = BlockForge_Test_Wp_State::$data['attachment_is_image'];
		return ! empty( $map[ (int) $attachment_id ] );
	}
}

if ( ! function_exists( 'is_post_publicly_viewable' ) ) {
	/**
	 * @param int|WP_Post $post Post.
	 * @return bool
	 */
	function is_post_publicly_viewable( $post ) {
		$id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;
		$map = BlockForge_Test_Wp_State::$data['publicly_viewable'];
		return ! empty( $map[ $id ] );
	}
}

if ( ! function_exists( 'get_attached_file' ) ) {
	/**
	 * @param int $attachment_id Attachment ID.
	 * @return string|false
	 */
	function get_attached_file( $attachment_id ) {
		$map = BlockForge_Test_Wp_State::$data['attached_files'];
		return $map[ (int) $attachment_id ] ?? false;
	}
}

if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
	/**
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, mixed>|false
	 */
	function wp_get_attachment_metadata( $attachment_id ) {
		$map = BlockForge_Test_Wp_State::$data['attachment_metadata'];
		return $map[ (int) $attachment_id ] ?? false;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	/**
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param bool   $single  Single.
	 * @return mixed
	 */
	function get_post_meta( $post_id, $key = '', $single = false ) {
		$map = BlockForge_Test_Wp_State::$data['post_meta'];
		$value = $map[ (int) $post_id ][ (string) $key ] ?? '';
		return $single ? $value : array( $value );
	}
}

/**
 * Minimal WP_Post stand-in (compatible with tests/wp-stubs.php).
 */
if ( ! class_exists( 'WP_Post', false ) ) {
	class WP_Post {
		/** @var int */
		public $ID = 0;

		/** @var string */
		public $post_type = '';

		/** @var string */
		public $post_status = '';

		/** @var int */
		public $post_parent = 0;

		/** @var string */
		public $post_password = '';

		/**
		 * @param object|array<string, mixed>|null $post Post data.
		 */
		public function __construct( $post = null ) {
			if ( null === $post ) {
				return;
			}
			foreach ( (array) $post as $key => $value ) {
				$this->$key = $value;
			}
		}
	}
}

/**
 * Minimal database stub returning prepared rows for related-file lookups.
 */
final class BlockForge_Test_Wpdb {
	/** @var string */
	public $postmeta = 'wp_postmeta';

	/** @var array<int, object> */
	public array $files = array();

	/** @var array<int, object> */
	public array $originals = array();

	/** @var int */
	public int $queries = 0;

	/**
	 * @param string $value Value.
	 * @return string
	 */
	public function esc_like( $value ) {
		return addcslashes( (string) $value, '_%\\' );
	}

	/**
	 * @param string $query Query.
	 * @param mixed  ...$args Arguments.
	 * @return string
	 */
	public function prepare( $query, ...$args ) {
		return $query;
	}

	/**
	 * @param string $query Query.
	 * @return array<int, object>
	 */
	public function get_results( $query ) {
		++$this->queries;
		return str_contains( (string) $query, 'AS original' ) ? $this->originals : $this->files;
	}
}

$GLOBALS['wpdb'] = new BlockForge_Test_Wpdb();

if ( ! function_exists( 'maybe_unserialize' ) ) {
	/**
	 * @param mixed $value Value.
	 * @return mixed
	 */
	function maybe_unserialize( $value ) {
		if ( is_string( $value ) && str_starts_with( $value, 'a:' ) ) {
			return unserialize( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize,WordPress.PHP.NoSilencedErrors.Discouraged -- Test data.
		}
		return $value;
	}
}
