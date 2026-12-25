<?php
/**
 * Minimal bootstrap for BlockForge unit tests (no full WordPress install).
 *
 * @package BlockForge
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

if ( ! defined( 'BLOCKFORGE_VERSION' ) ) {
	define( 'BLOCKFORGE_VERSION', '1.16.6' );
}

if ( ! defined( 'BLOCKFORGE_SLUG' ) ) {
	define( 'BLOCKFORGE_SLUG', 'wiedenroth-technologies-blockforge' );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

/**
 * Mutable WordPress function stubs for focused unit tests.
 */
final class BlockForge_Test_Wp_State {
	/** @var array<string, mixed> */
	public static array $data = array();

	public static function reset(): void {
		self::$data = array(
			'is_ssl'                 => false,
			'home_url'               => 'https://example.com',
			'upload_dir'             => array(
				'basedir' => '/var/www/wp-content/uploads',
				'baseurl' => 'https://example.com/wp-content/uploads',
				'error'   => false,
			),
			'attachment_url_map'     => array(),
			'posts'                  => array(),
			'attachment_is_image'    => array(),
			'publicly_viewable'      => array(),
			'attached_files'         => array(),
			'attachment_metadata'    => array(),
			'post_meta'              => array(),
			'attachment_url_lookups' => array(),
			'options'                => array(),
			'content_enabled'        => array(
				'schema' => true,
			),
			'is_admin'               => false,
			'wp_doing_ajax'          => false,
			'wp_doing_cron'          => false,
			'user_logged_in'         => false,
			'is_feed'                => false,
			'is_singular'            => false,
			'current_post_id'        => 0,
			'blogname'               => 'BlockForge Test',
			'theme_mods'             => array(),
			'last_wp_query_args'     => array(),
			'wp_query_posts'         => array(),
			'password_cookie'        => array(),
			'transients'             => array(),
			'stored_entries'         => 0,
			'wp_mail_result'         => true,
			'filters'                => array(),
		);
	}
}

BlockForge_Test_Wp_State::reset();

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

		/** @var string */
		public $post_content = '';

		/** @var string */
		public $post_excerpt = '';

		/** @var string */
		public $post_title = '';

		/** @var int */
		public $post_author = 0;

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
 * Minimal WP_Query stand-in that records constructor args.
 */
if ( ! class_exists( 'WP_Query', false ) ) {
	class WP_Query {
		/** @var array<int, mixed> */
		public $posts = array();

		/** @var int */
		public $post_count = 0;

		/** @var int */
		public $found_posts = 0;

		/** @var int */
		public $max_num_pages = 0;

		/** @var array<string, mixed> */
		public $query_vars = array();

		/**
		 * @param array<string, mixed>|string $args Query args.
		 */
		public function __construct( $args = array() ) {
			if ( is_array( $args ) && array() !== $args ) {
				BlockForge_Test_Wp_State::$data['last_wp_query_args'] = $args;
				$this->query_vars                                    = $args;
				$seed = BlockForge_Test_Wp_State::$data['wp_query_posts'];
				$this->posts      = is_array( $seed ) ? $seed : array();
				$this->post_count = count( $this->posts );
				$this->found_posts = $this->post_count;
			}
		}

		/**
		 * @param string $key   Var.
		 * @param mixed  $value Value.
		 */
		public function set( $key, $value ): void {
			$this->query_vars[ (string) $key ] = $value;
		}
	}
}

/**
 * Minimal WP_Error stand-in.
 */
if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		/** @var string */
		private $code;

		/** @var string */
		private $message;

		/** @var mixed */
		private $data;

		/**
		 * @param string $code    Code.
		 * @param string $message Message.
		 * @param mixed  $data    Data.
		 */
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}

		public function get_error_data() {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'BlockForge_Options', false ) ) {
	/**
	 * Lightweight Options stub for schema / content tests.
	 */
	class BlockForge_Options {
		/**
		 * @param string $key Setting key.
		 */
		public static function content_enabled( string $key ): bool {
			$map = BlockForge_Test_Wp_State::$data['content_enabled'];
			return ! empty( $map[ $key ] );
		}
	}
}

require_once dirname( __DIR__ ) . '/includes/class-image-optimizer.php';
require_once dirname( __DIR__ ) . '/includes/class-comments.php';
require_once dirname( __DIR__ ) . '/includes/class-content-schema.php';
require_once dirname( __DIR__ ) . '/includes/class-latest-posts.php';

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
		if ( null === $post || 0 === (int) $post ) {
			$current = (int) BlockForge_Test_Wp_State::$data['current_post_id'];
			return BlockForge_Test_Wp_State::$data['posts'][ $current ] ?? null;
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

if ( ! function_exists( 'post_password_required' ) ) {
	/**
	 * @param int|WP_Post|null $post Post.
	 * @return bool
	 */
	function post_password_required( $post = null ) {
		$object = get_post( $post );
		if ( ! $object instanceof WP_Post ) {
			return false;
		}
		if ( '' === (string) $object->post_password ) {
			return false;
		}
		$cookie = BlockForge_Test_Wp_State::$data['password_cookie'][ (int) $object->ID ] ?? '';
		return (string) $cookie !== (string) $object->post_password;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	/**
	 * @return bool
	 */
	function is_admin() {
		return ! empty( BlockForge_Test_Wp_State::$data['is_admin'] );
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	/**
	 * @return bool
	 */
	function is_user_logged_in() {
		return ! empty( BlockForge_Test_Wp_State::$data['user_logged_in'] );
	}
}

if ( ! function_exists( 'wp_doing_cron' ) ) {
	/**
	 * @return bool
	 */
	function wp_doing_cron() {
		return ! empty( BlockForge_Test_Wp_State::$data['wp_doing_cron'] );
	}
}

if ( ! function_exists( 'wp_doing_ajax' ) ) {
	/**
	 * @return bool
	 */
	function wp_doing_ajax() {
		return ! empty( BlockForge_Test_Wp_State::$data['wp_doing_ajax'] );
	}
}

if ( ! function_exists( 'is_feed' ) ) {
	/**
	 * @return bool
	 */
	function is_feed() {
		return ! empty( BlockForge_Test_Wp_State::$data['is_feed'] );
	}
}

if ( ! function_exists( 'is_singular' ) ) {
	/**
	 * @return bool
	 */
	function is_singular() {
		return ! empty( BlockForge_Test_Wp_State::$data['is_singular'] );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	/**
	 * @param string $show Field.
	 * @return string
	 */
	function get_bloginfo( $show = '' ) {
		if ( 'name' === $show ) {
			return (string) BlockForge_Test_Wp_State::$data['blogname'];
		}
		return '';
	}
}

if ( ! function_exists( 'get_theme_mod' ) ) {
	/**
	 * @param string $name    Name.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_theme_mod( $name, $default = false ) {
		$map = BlockForge_Test_Wp_State::$data['theme_mods'];
		return $map[ (string) $name ] ?? $default;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * @param mixed $data Data.
	 * @return string|false
	 */
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}

if ( ! function_exists( 'parse_blocks' ) ) {
	/**
	 * @param string $content Content.
	 * @return array<int, mixed>
	 */
	function parse_blocks( $content ) {
		$decoded = json_decode( (string) $content, true );
		return is_array( $decoded ) ? $decoded : array();
	}
}

if ( ! function_exists( 'render_block' ) ) {
	/**
	 * @param array<string, mixed> $block Block.
	 * @return string
	 */
	function render_block( $block ) {
		if ( ! is_array( $block ) ) {
			return '';
		}
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		if ( isset( $attrs['answer'] ) ) {
			return (string) $attrs['answer'];
		}
		if ( isset( $block['innerHTML'] ) ) {
			return (string) $block['innerHTML'];
		}
		return '';
	}
}

if ( ! function_exists( 'get_permalink' ) ) {
	/**
	 * @param int|WP_Post $post Post.
	 * @return string
	 */
	function get_permalink( $post = 0 ) {
		$id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;
		return 'https://example.com/?p=' . $id;
	}
}

if ( ! function_exists( 'get_the_title' ) ) {
	/**
	 * @param int|WP_Post $post Post.
	 * @return string
	 */
	function get_the_title( $post = 0 ) {
		$object = get_post( $post );
		return $object instanceof WP_Post ? (string) $object->post_title : '';
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	/**
	 * @param string $email Email.
	 * @return string
	 */
	function sanitize_email( $email ) {
		return filter_var( (string) $email, FILTER_SANITIZE_EMAIL ) ?: '';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	/**
	 * @param string $email Email.
	 * @return bool
	 */
	function is_email( $email ) {
		return false !== filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * @param string $key Key.
	 * @return string
	 */
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $key ) ?? '' );
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	/**
	 * @param string $title Title.
	 * @return string
	 */
	function sanitize_title( $title ) {
		return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $title ) ?? '' );
	}
}

if ( ! function_exists( '__' ) ) {
	/**
	 * @param string $text   Text.
	 * @param string $domain Domain.
	 * @return string
	 */
	function __( $text, $domain = null ) {
		unset( $domain );
		return (string) $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	/**
	 * @param string $text   Text.
	 * @param string $domain Domain.
	 * @return string
	 */
	function esc_html__( $text, $domain = null ) {
		return htmlspecialchars( __( $text, $domain ), ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	/**
	 * @param array<string, mixed>|object $args     Args.
	 * @param array<string, mixed>        $defaults Defaults.
	 * @return array<string, mixed>
	 */
	function wp_parse_args( $args, $defaults = array() ) {
		if ( is_object( $args ) ) {
			$args = get_object_vars( $args );
		}
		if ( ! is_array( $args ) ) {
			$args = array();
		}
		return array_merge( $defaults, $args );
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_option( $key, $default = false ) {
		$map = BlockForge_Test_Wp_State::$data['options'];
		if ( array_key_exists( (string) $key, $map ) ) {
			return $map[ (string) $key ];
		}
		return $default;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	/**
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function add_option( $key, $value = '' ) {
		$map = &BlockForge_Test_Wp_State::$data['options'];
		if ( array_key_exists( (string) $key, $map ) ) {
			return false;
		}
		$map[ (string) $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function update_option( $key, $value ) {
		BlockForge_Test_Wp_State::$data['options'][ (string) $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	/**
	 * @param string $key Key.
	 * @return bool
	 */
	function delete_option( $key ) {
		unset( BlockForge_Test_Wp_State::$data['options'][ (string) $key ] );
		return true;
	}
}

if ( ! function_exists( 'post_type_exists' ) ) {
	/**
	 * @param string $post_type Type.
	 * @return bool
	 */
	function post_type_exists( $post_type ) {
		return in_array( (string) $post_type, array( 'post', 'page' ), true );
	}
}

if ( ! function_exists( 'is_post_type_viewable' ) ) {
	/**
	 * @param string $post_type Type.
	 * @return bool
	 */
	function is_post_type_viewable( $post_type ) {
		return post_type_exists( $post_type );
	}
}

if ( ! function_exists( 'taxonomy_exists' ) ) {
	/**
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	function taxonomy_exists( $taxonomy ) {
		unset( $taxonomy );
		return false;
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	/**
	 * @param int|WP_Post $post Post.
	 * @return string|false
	 */
	function get_post_type( $post = null ) {
		$object = get_post( $post );
		return $object instanceof WP_Post ? (string) $object->post_type : false;
	}
}

if ( ! function_exists( 'wp_trim_words' ) ) {
	/**
	 * @param string $text      Text.
	 * @param int    $num_words Words.
	 * @param string $more      More.
	 * @return string
	 */
	function wp_trim_words( $text, $num_words = 55, $more = null ) {
		if ( null === $more ) {
			$more = '&hellip;';
		}
		$words = preg_split( '/\s+/', trim( (string) $text ), (int) $num_words + 1 );
		if ( ! is_array( $words ) ) {
			return '';
		}
		if ( count( $words ) > (int) $num_words ) {
			array_pop( $words );
			return implode( ' ', $words ) . $more;
		}
		return implode( ' ', $words );
	}
}

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	/**
	 * @param array<string, mixed> $attrs Attrs.
	 * @return string
	 */
	function get_block_wrapper_attributes( $attrs = array() ) {
		$class = isset( $attrs['class'] ) ? (string) $attrs['class'] : '';
		return 'class="' . esc_attr( $class ) . '"';
	}
}

if ( ! function_exists( 'wp_reset_postdata' ) ) {
	/**
	 * No-op.
	 */
	function wp_reset_postdata(): void {
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * @param mixed $value Value.
	 * @return int
	 */
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	/**
	 * @param mixed $value Value.
	 * @return mixed
	 */
	function wp_unslash( $value ) {
		return $value;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * @param string $hook  Hook.
	 * @param mixed  $value Value.
	 * @return mixed
	 */
	function apply_filters( $hook, $value ) {
		$args = func_get_args();
		array_shift( $args );
		array_shift( $args );
		$callbacks = BlockForge_Test_Wp_State::$data['filters'][ (string) $hook ] ?? array();
		foreach ( $callbacks as $cb ) {
			$value = call_user_func_array( $cb, array_merge( array( $value ), $args ) );
		}
		return $value;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * @param string   $hook          Hook.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted args.
	 */
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		unset( $priority, $accepted_args );
		BlockForge_Test_Wp_State::$data['filters'][ (string) $hook ][] = $callback;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * @param string   $hook          Hook.
	 * @param callable $callback      Callback.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted args.
	 */
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		add_filter( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	/**
	 * @param string $key Key.
	 * @return mixed
	 */
	function get_transient( $key ) {
		return BlockForge_Test_Wp_State::$data['transients'][ (string) $key ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/**
	 * @param string $key        Key.
	 * @param mixed  $value      Value.
	 * @param int    $expiration Expiration.
	 * @return bool
	 */
	function set_transient( $key, $value, $expiration = 0 ) {
		unset( $expiration );
		BlockForge_Test_Wp_State::$data['transients'][ (string) $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'get_the_author_meta' ) ) {
	/**
	 * @param string $field   Field.
	 * @param int    $user_id User ID.
	 * @return string
	 */
	function get_the_author_meta( $field, $user_id = 0 ) {
		unset( $field, $user_id );
		return 'Author';
	}
}

if ( ! function_exists( 'get_the_post_thumbnail' ) ) {
	/**
	 * @return string
	 */
	function get_the_post_thumbnail() {
		return '';
	}
}

if ( ! function_exists( 'get_the_date' ) ) {
	/**
	 * @param string               $format Format.
	 * @param int|WP_Post|null     $post   Post.
	 * @return string
	 */
	function get_the_date( $format = '', $post = null ) {
		unset( $format, $post );
		return '1. January 2026';
	}
}

if ( ! function_exists( 'get_the_terms' ) ) {
	/**
	 * @return false
	 */
	function get_the_terms() {
		return false;
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	/**
	 * @return int
	 */
	function get_the_ID() {
		return (int) BlockForge_Test_Wp_State::$data['current_post_id'];
	}
}

if ( ! function_exists( 'get_post_type_archive_link' ) ) {
	/**
	 * @param string $post_type Post type.
	 * @return string|false
	 */
	function get_post_type_archive_link( $post_type ) {
		return home_url( '/' . sanitize_key( (string) $post_type ) . '/' );
	}
}

if ( ! function_exists( 'get_category_link' ) ) {
	/**
	 * @return string
	 */
	function get_category_link() {
		return home_url( '/category/' );
	}
}

if ( ! function_exists( 'get_term_by' ) ) {
	/**
	 * @return false
	 */
	function get_term_by() {
		return false;
	}
}

if ( ! function_exists( 'get_term_link' ) ) {
	/**
	 * @return string|WP_Error
	 */
	function get_term_link() {
		return home_url( '/term/' );
	}
}
