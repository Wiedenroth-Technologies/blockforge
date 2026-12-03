<?php
/**
 * Site-wide mail transport: WordPress default or SMTP.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Mail
 */
class BlockForge_Mail {

	public const OPTION = 'wtbf_mail';

	/**
	 * Temporary encryption for one send attempt (auto fallback).
	 *
	 * @var string|null
	 */
	private static ?string $force_encryption = null;

	/**
	 * Register transport hooks.
	 */
	public function register(): void {
		add_action( 'phpmailer_init', array( $this, 'configure' ) );
		add_filter( 'wp_mail_from', array( $this, 'from_email' ) );
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		add_action( 'admin_post_blockforge_save_mail', array( $this, 'save' ) );
	}

	/**
	 * @return array{transport:string,host:string,port:int,encryption:string,username:string,password:string,from_name:string,from_email:string}
	 */
	public static function settings(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		// Option slug uses lowercase transport id matching the settings form value.
		$transport = (string) ( $stored['transport'] ?? 'wordpress' ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
		if ( ! in_array( $transport, array( 'wordpress', 'smtp' ), true ) ) { // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
			$transport = 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
		}

		$encryption = (string) ( $stored['encryption'] ?? 'auto' );
		if ( ! in_array( $encryption, array( 'auto', 'tls', 'ssl', 'none' ), true ) ) {
			$encryption = 'auto';
		}

		return array(
			'transport'  => $transport,
			'host'       => (string) ( $stored['host'] ?? '' ),
			'port'       => max( 1, (int) ( $stored['port'] ?? 587 ) ),
			'encryption' => $encryption,
			'username'   => (string) ( $stored['username'] ?? '' ),
			'password'   => (string) ( $stored['password'] ?? '' ),
			'from_name'  => (string) ( $stored['from_name'] ?? '' ),
			'from_email' => (string) ( $stored['from_email'] ?? '' ),
		);
	}

	/**
	 * Apply SMTP when that transport is selected.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer.
	 */
	public function configure( $phpmailer ): void {
		$settings = self::settings();
		if ( 'smtp' !== $settings['transport'] || '' === $settings['host'] ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host = $settings['host'];
		$phpmailer->Port = $settings['port'];

		$encryption = self::$force_encryption ?? self::resolve_encryption( $settings );
		if ( 'none' === $encryption ) {
			$phpmailer->SMTPSecure  = '';
			$phpmailer->SMTPAutoTLS = false;
		} else {
			$phpmailer->SMTPSecure  = $encryption;
			$phpmailer->SMTPAutoTLS = true;
		}

		if ( '' !== $settings['username'] ) {
			$phpmailer->SMTPAuth = true;
			$phpmailer->Username = $settings['username'];
			$phpmailer->Password = $settings['password'];
		}
	}

	/**
	 * Map settings to a concrete encryption for one attempt.
	 *
	 * @param array{encryption:string,port:int} $settings Settings.
	 */
	private static function resolve_encryption( array $settings ): string {
		$mode = (string) ( $settings['encryption'] ?? 'auto' );
		if ( 'auto' !== $mode ) {
			return $mode;
		}

		$port = (int) ( $settings['port'] ?? 587 );
		if ( 465 === $port ) {
			return 'ssl';
		}
		if ( 587 === $port ) {
			return 'tls';
		}

		return 'ssl';
	}

	/**
	 * Optional site-wide from address. A message header still wins.
	 *
	 * @param string $email Current from.
	 */
	public function from_email( string $email ): string {
		$from = self::settings()['from_email'];
		return is_email( $from ) ? $from : $email;
	}

	/**
	 * Optional site-wide from name.
	 *
	 * @param string $name Current name.
	 */
	public function from_name( string $name ): string {
		$from = trim( self::settings()['from_name'] );
		return '' !== $from ? $from : $name;
	}

	/**
	 * Persist posted mail fields.
	 *
	 * @param array<string, mixed> $posted Raw posted blockforge_mail fields.
	 */
	private function persist( array $posted ): void {
		$current = self::settings();

		$transport = isset( $posted['transport'] ) ? sanitize_key( (string) $posted['transport'] ) : 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
		if ( ! in_array( $transport, array( 'wordpress', 'smtp' ), true ) ) { // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
			$transport = 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText
		}

		$encryption = isset( $posted['encryption'] ) ? sanitize_key( (string) $posted['encryption'] ) : 'auto';
		if ( ! in_array( $encryption, array( 'auto', 'tls', 'ssl', 'none' ), true ) ) {
			$encryption = 'auto';
		}

		$password = isset( $posted['password'] ) ? (string) $posted['password'] : '';
		if ( '' === $password ) {
			$password = $current['password'];
		}

		update_option(
			self::OPTION,
			array(
				'transport'  => $transport,
				'host'       => isset( $posted['host'] ) ? sanitize_text_field( (string) $posted['host'] ) : '',
				'port'       => isset( $posted['port'] ) ? max( 1, absint( $posted['port'] ) ) : 587,
				'encryption' => $encryption,
				'username'   => isset( $posted['username'] ) ? sanitize_text_field( (string) $posted['username'] ) : '',
				'password'   => $password,
				'from_name'  => isset( $posted['from_name'] ) ? sanitize_text_field( (string) $posted['from_name'] ) : '',
				'from_email' => isset( $posted['from_email'] ) ? sanitize_email( (string) $posted['from_email'] ) : '',
			),
			false
		);
	}

	/**
	 * Save mail settings, optionally send a test with the saved values.
	 */
	public function save(): void {
		if ( ! BlockForge_Admin::can_save() ) {
			wp_die( esc_html__( 'You do not have permission.', 'wiedenroth-technologies-blockforge' ) );
		}

		check_admin_referer( 'blockforge_save_mail' );

		$posted = array();
		if ( isset( $_POST['blockforge_mail'] ) && is_array( $_POST['blockforge_mail'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per-field below.
			$posted_raw = wp_unslash( $_POST['blockforge_mail'] );
			if ( is_array( $posted_raw ) ) {
				foreach ( $posted_raw as $blockforge_mail_key => $blockforge_mail_value ) {
					$key = sanitize_key( (string) $blockforge_mail_key );
					if ( '' === $key ) {
						continue;
					}
					$posted[ $key ] = is_scalar( $blockforge_mail_value ) ? sanitize_text_field( (string) $blockforge_mail_value ) : '';
				}
			}
		}
		$this->persist( $posted );

		$do_test = isset( $_POST['blockforge_mail_action'] ) && 'test' === sanitize_key( (string) wp_unslash( $_POST['blockforge_mail_action'] ) );
		if ( $do_test ) {
			$ok = self::dispatch_test();
			wp_safe_redirect( add_query_arg( 'blockforge_mail', $ok ? 'tested' : 'failed', self::url() ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'blockforge_mail', 'saved', self::url() ) );
		exit;
	}

	/**
	 * Send a test message. With auto encryption, try SSL then TLS.
	 */
	private static function dispatch_test(): bool {
		$to = (string) get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return false;
		}

		$subject = __( 'Test email from BlockForge', 'wiedenroth-technologies-blockforge' );
		$body    = __( 'If this email arrives, the website is using the delivery method configured here.', 'wiedenroth-technologies-blockforge' );

		$settings = self::settings();
		if ( 'smtp' !== $settings['transport'] || 'auto' !== $settings['encryption'] ) {
			return (bool) wp_mail( $to, $subject, $body );
		}

		self::$force_encryption = 'ssl';
		$ok                     = (bool) wp_mail( $to, $subject, $body );
		if ( $ok ) {
			self::$force_encryption = null;
			return true;
		}

		self::$force_encryption = 'tls';
		$ok                     = (bool) wp_mail( $to, $subject, $body );
		self::$force_encryption = null;

		return $ok;
	}

	/**
	 * Settings tab URL.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . BLOCKFORGE_SLUG . '&tab=mail' );
	}
}
