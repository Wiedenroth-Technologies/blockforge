<?php
/**
 * Extra stubs for BlockForge_Form PHPUnit coverage (loaded after tests/bootstrap.php).
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! class_exists( 'WP_REST_Request', false ) ) {
	/**
	 * Minimal REST request stand-in.
	 */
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

		/**
		 * @param string $key Key.
		 * @return mixed
		 */
		public function get_param( $key ) {
			return $this->params[ $key ] ?? null;
		}

		/**
		 * @return array<string, mixed>
		 */
		public function get_json_params() {
			return $this->json;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response', false ) ) {
	/**
	 * Minimal REST response stand-in.
	 */
	class WP_REST_Response {
		/** @var mixed */
		public $data;

		/**
		 * @param mixed $data Data.
		 */
		public function __construct( $data = null ) {
			$this->data = $data;
		}
	}
}

if ( ! class_exists( 'BlockForge_Form_Submissions', false ) ) {
	/**
	 * Inbox store stand-in for rate-limit tests.
	 */
	class BlockForge_Form_Submissions {
		/**
		 * @param array<string, mixed> $attrs   Attrs.
		 * @param array<int, mixed>    $fields  Fields.
		 * @param array<string, mixed> $clean   Clean values.
		 * @param int                  $post_id Post ID.
		 * @param bool                 $mailed  Mailed flag.
		 * @param array<int, mixed>    $groups  Groups.
		 */
		public static function store( $attrs, $fields, $clean, $post_id, $mailed = false, $groups = array() ): int {
			unset( $attrs, $fields, $clean, $post_id, $mailed, $groups );
			BlockForge_Test_Wp_State::$data['stored_entries'] = (int) ( BlockForge_Test_Wp_State::$data['stored_entries'] ?? 0 ) + 1;
			return (int) BlockForge_Test_Wp_State::$data['stored_entries'];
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
			return 'https://example.com/wp-admin/admin.php?page=forms';
		}
	}
}

if ( ! class_exists( 'BlockForge_Kses', false ) ) {
	/**
	 * KSES stand-in.
	 */
	class BlockForge_Kses {
		/**
		 * @return array<string, mixed>
		 */
		public static function form_allowed_html(): array {
			return array();
		}

		/**
		 * @return array<string, mixed>
		 */
		public static function challenge_allowed_html(): array {
			return array();
		}
	}
}

if ( ! function_exists( 'rest_ensure_response' ) ) {
	/**
	 * @param mixed $data Data.
	 * @return WP_REST_Response
	 */
	function rest_ensure_response( $data ) {
		return new WP_REST_Response( $data );
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	/**
	 * @param mixed $thing Thing.
	 * @return bool
	 */
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	/**
	 * @return bool
	 */
	function is_user_logged_in() {
		return false;
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	/**
	 * @param string $nonce  Nonce.
	 * @param string $action Action.
	 * @return bool
	 */
	function wp_verify_nonce( $nonce, $action ) {
		unset( $action );
		return 'ok-nonce' === (string) $nonce;
	}
}

if ( ! function_exists( 'wp_create_nonce' ) ) {
	/**
	 * @param string $action Action.
	 * @return string
	 */
	function wp_create_nonce( $action ) {
		unset( $action );
		return 'ok-nonce';
	}
}

if ( ! function_exists( 'wp_validate_auth_cookie' ) ) {
	/**
	 * @return int
	 */
	function wp_validate_auth_cookie( $cookie = '', $scheme = '' ) {
		unset( $cookie, $scheme );
		return 0;
	}
}

if ( ! function_exists( 'wp_set_current_user' ) ) {
	/**
	 * @param int $id User ID.
	 * @return int
	 */
	function wp_set_current_user( $id ) {
		return (int) $id;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param string $str String.
	 * @return string
	 */
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * @param string $str String.
	 * @return string
	 */
	function sanitize_textarea_field( $str ) {
		return trim( (string) $str );
	}
}

if ( ! function_exists( 'rest_url' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function rest_url( $path = '' ) {
		return 'https://example.com/wp-json/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	/**
	 * @return int
	 */
	function get_the_ID() {
		return 0;
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function admin_url( $path = '' ) {
		return 'https://example.com/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'wp_http_validate_url' ) ) {
	/**
	 * @param string $url URL.
	 * @return bool
	 */
	function wp_http_validate_url( $url ) {
		return false !== filter_var( (string) $url, FILTER_VALIDATE_URL );
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	/**
	 * @return bool
	 */
	function register_rest_route() {
		return true;
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	/**
	 * @return bool
	 */
	function wp_mail() {
		return ! empty( BlockForge_Test_Wp_State::$data['wp_mail_result'] );
	}
}

if ( ! function_exists( 'wp_specialchars_decode' ) ) {
	/**
	 * @param string $text Text.
	 * @return string
	 */
	function wp_specialchars_decode( $text, $quote_style = ENT_QUOTES ) {
		return htmlspecialchars_decode( (string) $text, $quote_style );
	}
}

if ( ! function_exists( 'wp_interactivity_data_wp_context' ) ) {
	/**
	 * @param mixed $context Context.
	 * @return string
	 */
	function wp_interactivity_data_wp_context( $context ) {
		return 'data-wp-context="' . esc_attr( (string) wp_json_encode( $context ) ) . '"';
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	/**
	 * @param string               $content      Content.
	 * @param array<string, mixed> $allowed_html Allowed.
	 * @return string
	 */
	function wp_kses( $content, $allowed_html ) {
		unset( $allowed_html );
		return (string) $content;
	}
}
