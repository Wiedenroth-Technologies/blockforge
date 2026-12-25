<?php
/**
 * Minimal WordPress stubs for BlockForge form regression tests (no DB).
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

/**
 * @var array<string, mixed>
 */
$GLOBALS['wtbf_test_state'] = array(
	'user_id'            => 0,
	'auth_cookie_user'   => 0,
	'nonces'             => array(),
	'sentrygate_calls'   => 0,
	'sentrygate_enabled' => true,
	'posts'              => array(),
	'filters'            => array(),
	'transients'         => array(),
	'wp_mail_result'     => true,
	'stored_entries'     => 0,
	'rate_bumps'         => 0,
	'rate_limit'         => 5,
);

if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		/** @var string */
		private $code;
		/** @var string */
		private $message;
		/** @var mixed */
		private $data;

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

if ( ! class_exists( 'WP_Post', false ) ) {
	class WP_Post {
		/** @var int */
		public $ID = 0;
		/** @var string */
		public $post_content = '';
		/** @var string */
		public $post_status = 'publish';
		/** @var string */
		public $post_password = '';
		/** @var string */
		public $post_type = 'page';
	}
}

if ( ! class_exists( 'WP_REST_Request', false ) ) {
	class WP_REST_Request {
		/** @var array<string, mixed> */
		private $params = array();
		/** @var array<string, mixed> */
		private $json = array();

		/**
		 * @param array<string, mixed> $params Params.
		 * @param array<string, mixed> $json   JSON body.
		 */
		public function __construct( array $params = array(), array $json = array() ) {
			$this->params = $params;
			$this->json   = $json;
		}

		public function get_param( $key ) {
			return $this->params[ $key ] ?? null;
		}

		public function get_json_params() {
			return $this->json;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response', false ) ) {
	class WP_REST_Response {
		/** @var mixed */
		public $data;

		public function __construct( $data = null ) {
			$this->data = $data;
		}
	}
}

if ( ! class_exists( 'SentryGate_Form_Challenge', false ) ) {
	class SentryGate_Form_Challenge {
		public static function is_enabled(): bool {
			return ! empty( $GLOBALS['wtbf_test_state']['sentrygate_enabled'] );
		}

		public static function widget(): string {
			return '<div class="sentrygate-widget" data-sentrygate-form-challenge="1">SG</div>';
		}

		public static function verify( $token, $choice ) {
			$GLOBALS['wtbf_test_state']['sentrygate_calls']++;
			if ( 'ok' === $token && 'ok' === $choice ) {
				return true;
			}
			return new WP_Error( 'sentrygate_fail', 'Challenge failed', array( 'status' => 400 ) );
		}
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in(): bool {
		return (int) $GLOBALS['wtbf_test_state']['user_id'] > 0;
	}
}

if ( ! function_exists( 'wp_set_current_user' ) ) {
	function wp_set_current_user( $id ) {
		$GLOBALS['wtbf_test_state']['user_id'] = (int) $id;
		return (int) $id;
	}
}

if ( ! function_exists( 'wp_validate_auth_cookie' ) ) {
	function wp_validate_auth_cookie( $cookie = '', $scheme = '' ) {
		unset( $cookie, $scheme );
		return (int) $GLOBALS['wtbf_test_state']['auth_cookie_user'];
	}
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action ) {
		$action = (string) $action;
		$token  = 'nonce_' . md5( $action . '|' . (int) $GLOBALS['wtbf_test_state']['user_id'] );
		$GLOBALS['wtbf_test_state']['nonces'][ $token ] = array(
			'action'  => $action,
			'user_id' => (int) $GLOBALS['wtbf_test_state']['user_id'],
		);
		return $token;
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $action ) {
		$entry = $GLOBALS['wtbf_test_state']['nonces'][ (string) $nonce ] ?? null;
		if ( ! is_array( $entry ) ) {
			return false;
		}
		return (string) $entry['action'] === (string) $action
			&& (int) $entry['user_id'] === (int) $GLOBALS['wtbf_test_state']['user_id'];
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) {
		unset( $domain );
		return (string) $text;
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = null ) {
		unset( $domain );
		return ( (int) $number === 1 ) ? (string) $single : (string) $plural;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = null ) {
		return esc_attr( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = null ) {
		return esc_html( __( $text, $domain ) );
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( $text, $domain = null ) {
		echo esc_html__( $text, $domain );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $key ) ?? '' );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( (string) $str );
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return filter_var( (string) $email, FILTER_SANITIZE_EMAIL ) ?: '';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return false !== filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $content, $allowed_html ) {
		unset( $allowed_html );
		return (string) $content;
	}
}

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	function get_block_wrapper_attributes( $attrs = array() ) {
		$class = isset( $attrs['class'] ) ? (string) $attrs['class'] : '';
		$out   = 'class="' . esc_attr( $class ) . '"';
		foreach ( $attrs as $key => $value ) {
			if ( 'class' === $key || ! is_scalar( $value ) ) {
				continue;
			}
			$out .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
		}
		return $out;
	}
}

if ( ! function_exists( 'wp_interactivity_data_wp_context' ) ) {
	function wp_interactivity_data_wp_context( $context ) {
		return 'data-wp-context="' . esc_attr( (string) wp_json_encode( $context ) ) . '"';
	}
}

if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID() {
		return 0;
	}
}

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $post_id ) {
		$post_id = (int) $post_id;
		return $GLOBALS['wtbf_test_state']['posts'][ $post_id ] ?? null;
	}
}

if ( ! function_exists( 'is_post_publicly_viewable' ) ) {
	function is_post_publicly_viewable( $post ) {
		return $post instanceof WP_Post && 'publish' === $post->post_status;
	}
}

if ( ! function_exists( 'post_password_required' ) ) {
	function post_password_required( $post = null ) {
		$object = $post instanceof WP_Post ? $post : null;
		if ( ! $object instanceof WP_Post && null !== $post ) {
			$object = get_post( $post );
		}
		if ( ! $object instanceof WP_Post ) {
			return false;
		}
		return '' !== (string) $object->post_password;
	}
}

if ( ! function_exists( 'parse_blocks' ) ) {
	function parse_blocks( $content ) {
		$decoded = json_decode( (string) $content, true );
		return is_array( $decoded ) ? $decoded : array();
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		if ( 'blockforge_form_rate_limit' === (string) $hook ) {
			$limit = (int) ( $GLOBALS['wtbf_test_state']['rate_limit'] ?? 5 );
			return $limit > 0 ? $limit : $value;
		}
		$args = func_get_args();
		array_shift( $args );
		array_shift( $args );
		$callbacks = $GLOBALS['wtbf_test_state']['filters'][ $hook ] ?? array();
		foreach ( $callbacks as $cb ) {
			$value = call_user_func_array( $cb, array_merge( array( $value ), $args ) );
		}
		return $value;
	}
}

if ( ! function_exists( 'rest_ensure_response' ) ) {
	function rest_ensure_response( $data ) {
		return new WP_REST_Response( $data );
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return $GLOBALS['wtbf_test_state']['transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value, $expiration = 0 ) {
		unset( $expiration );
		$prev = $GLOBALS['wtbf_test_state']['transients'][ $key ] ?? 0;
		if ( is_string( $key ) && str_starts_with( $key, 'wtbf_form_' ) && (int) $value > (int) $prev ) {
			$GLOBALS['wtbf_test_state']['rate_bumps'] = (int) ( $GLOBALS['wtbf_test_state']['rate_bumps'] ?? 0 ) + 1;
		}
		$GLOBALS['wtbf_test_state']['transients'][ $key ] = $value;
		return true;
	}
}

if ( ! class_exists( 'BlockForge_Form_Submissions', false ) ) {
	class BlockForge_Form_Submissions {
		/**
		 * @param array<string, mixed> $attrs Attrs.
		 * @param array<int, mixed>    $fields Fields.
		 * @param array<string, mixed> $clean Clean.
		 * @param int                  $post_id Post ID.
		 * @param bool                 $mailed Mailed.
		 * @param array<int, mixed>    $groups Groups.
		 */
		public static function store( $attrs, $fields, $clean, $post_id, $mailed = false, $groups = array() ): int {
			unset( $attrs, $fields, $clean, $post_id, $mailed, $groups );
			$GLOBALS['wtbf_test_state']['stored_entries'] = (int) ( $GLOBALS['wtbf_test_state']['stored_entries'] ?? 0 ) + 1;
			return (int) $GLOBALS['wtbf_test_state']['stored_entries'];
		}

		/**
		 * @param int $entry_id Entry ID.
		 */
		public static function mark_mailed( $entry_id ): void {
			unset( $entry_id );
		}

		/**
		 * @param array<string, mixed> $args Args.
		 */
		public static function admin_url( $args = array() ): string {
			unset( $args );
			return 'https://example.test/wp-admin/admin.php?page=forms';
		}

		/**
		 * @param array<int, array<string, mixed>> $rows Name rows.
		 */
		public static function extract_sender_name( $rows ): string {
			unset( $rows );
			return '';
		}
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		if ( 'admin_email' === $key ) {
			return 'admin@example.test';
		}
		return $default;
	}
}

if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $post_id ) {
		return 'https://example.test/?p=' . (int) $post_id;
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'wp_http_validate_url' ) ) {
	function wp_http_validate_url( $url ) {
		return false !== filter_var( (string) $url, FILTER_VALIDATE_URL );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	function register_rest_route( $namespace, $route, $args = array() ) {
		unset( $namespace, $route, $args );
		return true;
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( $to, $subject, $message, $headers = array() ) {
		unset( $to, $subject, $message, $headers );
		return ! empty( $GLOBALS['wtbf_test_state']['wp_mail_result'] );
	}
}

if ( ! function_exists( 'wp_specialchars_decode' ) ) {
	function wp_specialchars_decode( $text, $quote_style = ENT_QUOTES ) {
		return htmlspecialchars_decode( (string) $text, $quote_style );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '' ) {
		if ( 'name' === $show ) {
			return 'BlockForge Test';
		}
		return '';
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test/' . ltrim( (string) $path, '/' );
	}
}

if ( ! defined( 'BLOCKFORGE_SLUG' ) ) {
	define( 'BLOCKFORGE_SLUG', 'blockforge' );
}

if ( ! class_exists( 'BlockForge_Kses', false ) ) {
	class BlockForge_Kses {
		public static function form_allowed_html(): array {
			return array();
		}

		public static function challenge_allowed_html(): array {
			return array();
		}
	}
}
