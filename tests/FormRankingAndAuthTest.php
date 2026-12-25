<?php
/**
 * Regression tests for ranking fields, cookie-user restore, and SentryGate skip.
 *
 * Runs without a WordPress database via lightweight stubs.
 *
 * Usage: php tests/FormRankingAndAuthTest.php
 *    or: composer test
 *
 * @package BlockForge
 */

declare(strict_types=1);

require_once __DIR__ . '/wp-stubs.php';
require_once dirname( __DIR__ ) . '/includes/class-form.php';

/**
 * Tiny assertion helpers (no PHPUnit dependency).
 */
final class WtbfTestAssert {
	/** @var int */
	public static $passed = 0;
	/** @var int */
	public static $failed = 0;
	/** @var list<string> */
	public static $errors = array();

	public static function assertTrue( bool $cond, string $message ): void {
		if ( $cond ) {
			++self::$passed;
			echo "  OK  {$message}\n";
			return;
		}
		++self::$failed;
		self::$errors[] = $message;
		echo " FAIL {$message}\n";
	}

	public static function assertSame( $expected, $actual, string $message ): void {
		self::assertTrue( $expected === $actual, $message . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' );
	}

	public static function assertContains( string $needle, string $haystack, string $message ): void {
		self::assertTrue( str_contains( $haystack, $needle ), $message );
	}

	public static function assertNotContains( string $needle, string $haystack, string $message ): void {
		self::assertTrue( ! str_contains( $haystack, $needle ), $message );
	}
}

/**
 * @template T
 * @param class-string $class Class name.
 * @param string       $method Method name.
 * @param list<mixed>  $args   Args.
 * @return mixed
 */
function wtbf_call_private( string $class, string $method, array $args = array() ) {
	$ref = new ReflectionMethod( $class, $method );
	$ref->setAccessible( true );
	return $ref->invokeArgs( null, $args );
}

function wtbf_reset_state(): void {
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
}

function wtbf_seed_form_post( int $post_id, string $form_id, array $fields ): void {
	$inner = array();
	foreach ( $fields as $field ) {
		$inner[] = array(
			'blockName'   => 'wt/form-field',
			'attrs'       => $field,
			'innerBlocks' => array(),
		);
	}

	$post               = new WP_Post();
	$post->ID           = $post_id;
	$post->post_status  = 'publish';
	$post->post_content = wp_json_encode(
		array(
			array(
				'blockName'   => 'wt/form',
				'attrs'       => array(
					'formId'         => $form_id,
					'successMessage' => 'Thanks',
					'recipient'      => 'forms@example.test',
					'subject'        => 'Form',
				),
				'innerBlocks' => $inner,
			),
		)
	);
	$GLOBALS['wtbf_test_state']['posts'][ $post_id ] = $post;
}

echo "BlockForge FormRankingAndAuthTest\n";
echo str_repeat( '-', 48 ) . "\n";

// ---------------------------------------------------------------------------
// a) Ranking render + submit formatting
// ---------------------------------------------------------------------------
echo "\n[a] Ranking field render + validate\n";
wtbf_reset_state();

$html = BlockForge_Form::render_field(
	array(
		'fieldId'   => 'prefs',
		'type'      => 'ranking',
		'label'     => 'Preferences',
		'options'   => "alpha|Alpha\nbeta|Beta\ngamma|Gamma",
		'maxRanked' => 2,
		'required'  => true,
	)
);

WtbfTestAssert::assertContains( 'class="wtbf-ranking"', $html, 'renders .wtbf-ranking widget host' );
WtbfTestAssert::assertContains( 'data-wtbf-ranking=""', $html, 'marks ranking host for JS init' );
WtbfTestAssert::assertContains( 'data-max="2"', $html, 'passes maxRanked to data-max' );
WtbfTestAssert::assertContains( 'data-value="alpha"', $html, 'includes option alpha' );
WtbfTestAssert::assertContains( 'data-value="beta"', $html, 'includes option beta' );
WtbfTestAssert::assertContains( 'wtbf-ranking__fallback', $html, 'includes fallback option list' );
WtbfTestAssert::assertContains( 'type="hidden"', $html, 'uses hidden ranking value input' );
WtbfTestAssert::assertNotContains( 'type="text"', $html, 'does not fall back to text input' );
WtbfTestAssert::assertNotContains( 'wtbf-form-field__control', $html, 'does not render generic text control' );

$formatted = wtbf_call_private(
	BlockForge_Form::class,
	'ranking_value',
	array( '["beta","alpha"]', "alpha|Alpha\nbeta|Beta\ngamma|Gamma", 2 )
);
WtbfTestAssert::assertSame( '1. Beta, 2. Alpha', $formatted, 'formats ranked submit as 1. …, 2. …' );

$too_many = wtbf_call_private(
	BlockForge_Form::class,
	'ranking_value',
	array( '["alpha","beta","gamma"]', "alpha|Alpha\nbeta|Beta\ngamma|Gamma", 2 )
);
WtbfTestAssert::assertTrue( is_wp_error( $too_many ), 'rejects rankings above maxRanked' );

$validated = wtbf_call_private(
	BlockForge_Form::class,
	'validate',
	array(
		array(
			array(
				'fieldId'   => 'prefs',
				'type'      => 'ranking',
				'label'     => 'Preferences',
				'options'   => "alpha|Alpha\nbeta|Beta",
				'maxRanked' => 2,
				'required'  => true,
			),
		),
		array(
			'prefs' => '["alpha","beta"]',
		),
		array(),
	)
);
WtbfTestAssert::assertTrue( is_array( $validated ), 'validate() accepts ranking JSON payload' );
WtbfTestAssert::assertSame( '1. Alpha, 2. Beta', $validated['prefs'] ?? null, 'validate() stores numbered ranking string' );

$field_type = wtbf_call_private( BlockForge_Form::class, 'field_type', array( array( 'type' => 'ranking' ) ) );
WtbfTestAssert::assertSame( 'ranking', $field_type, 'field_type allows ranking' );

// ---------------------------------------------------------------------------
// b) restore_cookie_user + nonce verification
// ---------------------------------------------------------------------------
echo "\n[b] restore_cookie_user restores nonce identity\n";
wtbf_reset_state();

wp_set_current_user( 42 );
$nonce = wp_create_nonce( wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( 10, 'contact' ) ) );
WtbfTestAssert::assertTrue( is_string( $nonce ) && '' !== $nonce, 'nonce created for logged-in user 42' );

// Simulate REST request without X-WP-Nonce: WordPress drops current user to 0.
wp_set_current_user( 0 );
WtbfTestAssert::assertSame( 0, (int) $GLOBALS['wtbf_test_state']['user_id'], 'REST left current_user at 0' );
WtbfTestAssert::assertTrue(
	false === wp_verify_nonce( $nonce, wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( 10, 'contact' ) ) ),
	'nonce fails while current_user is 0'
);

$GLOBALS['wtbf_test_state']['auth_cookie_user'] = 42;
wtbf_call_private( BlockForge_Form::class, 'restore_cookie_user', array() );
WtbfTestAssert::assertSame( 42, (int) $GLOBALS['wtbf_test_state']['user_id'], 'restore_cookie_user restores user from LOGGED_IN_COOKIE' );
WtbfTestAssert::assertTrue(
	false !== wp_verify_nonce( $nonce, wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( 10, 'contact' ) ) ),
	'nonce verifies after cookie user restore'
);

// Also exercise handle() path: cookie restore before verify_nonce.
wtbf_reset_state();
wp_set_current_user( 7 );
$form_id = 'contact';
$post_id = 55;
wtbf_seed_form_post(
	$post_id,
	$form_id,
	array(
		array(
			'fieldId'  => 'name',
			'type'     => 'text',
			'label'    => 'Name',
			'required' => true,
		),
	)
);
$nonce = wp_create_nonce( wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( $post_id, $form_id ) ) );
wp_set_current_user( 0 );
$GLOBALS['wtbf_test_state']['auth_cookie_user'] = 7;
$GLOBALS['wtbf_test_state']['sentrygate_enabled'] = false;

$request = new WP_REST_Request(
	array(
		'formId' => $form_id,
		'postId' => $post_id,
		'nonce'  => $nonce,
		't'      => time() - 5,
		'hp'     => '',
		'values' => array( 'name' => 'Ada' ),
	),
	array( 'values' => array( 'name' => 'Ada' ) )
);

// Avoid mail send failures: force notice content and stub store path.
$response = BlockForge_Form::handle( $request );
WtbfTestAssert::assertTrue(
	! is_wp_error( $response ) || 'wtbf_form_nonce' !== $response->get_error_code(),
	'handle() does not fail nonce after restore_cookie_user'
);

// ---------------------------------------------------------------------------
// c) SentryGate skipped for logged-in users
// ---------------------------------------------------------------------------
echo "\n[c] SentryGate skipped for logged-in users\n";
wtbf_reset_state();
$GLOBALS['wtbf_test_state']['sentrygate_enabled'] = true;

wp_set_current_user( 0 );
$guest_html = BlockForge_Form::render_form(
	array(
		'formId'         => 'sg',
		'submitLabel'    => 'Send',
		'successMessage' => 'OK',
		'errorMessage'   => 'ERR',
	),
	'<p>fields</p>'
);
WtbfTestAssert::assertContains( 'sentrygate-widget', $guest_html, 'guest render includes SentryGate widget' );

wp_set_current_user( 9 );
$auth_html = BlockForge_Form::render_form(
	array(
		'formId'         => 'sg',
		'submitLabel'    => 'Send',
		'successMessage' => 'OK',
		'errorMessage'   => 'ERR',
	),
	'<p>fields</p>'
);
WtbfTestAssert::assertNotContains( 'sentrygate-widget', $auth_html, 'logged-in render skips SentryGate widget' );

// Submit path: guest must hit verify(); logged-in must not.
wtbf_reset_state();
$GLOBALS['wtbf_test_state']['sentrygate_enabled'] = true;
$form_id = 'sgform';
$post_id = 77;
wtbf_seed_form_post(
	$post_id,
	$form_id,
	array(
		array(
			'fieldId'  => 'name',
			'type'     => 'text',
			'label'    => 'Name',
			'required' => true,
		),
	)
);

wp_set_current_user( 0 );
$guest_nonce = wp_create_nonce( wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( $post_id, $form_id ) ) );
$guest_req   = new WP_REST_Request(
	array(
		'formId'           => $form_id,
		'postId'           => $post_id,
		'nonce'            => $guest_nonce,
		't'                => time() - 5,
		'hp'               => '',
		'sentrygateToken'  => '',
		'sentrygateChoice' => '',
		'values'           => array( 'name' => 'Guest' ),
	)
);
$guest_res = BlockForge_Form::handle( $guest_req );
WtbfTestAssert::assertTrue( is_wp_error( $guest_res ), 'guest submit fails without SentryGate answer' );
WtbfTestAssert::assertSame( 1, (int) $GLOBALS['wtbf_test_state']['sentrygate_calls'], 'guest submit calls SentryGate::verify' );

wtbf_reset_state();
$GLOBALS['wtbf_test_state']['sentrygate_enabled'] = true;
wtbf_seed_form_post(
	$post_id,
	$form_id,
	array(
		array(
			'fieldId'  => 'name',
			'type'     => 'text',
			'label'    => 'Name',
			'required' => true,
		),
	)
);
wp_set_current_user( 11 );
$auth_nonce = wp_create_nonce( wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( $post_id, $form_id ) ) );
$auth_req   = new WP_REST_Request(
	array(
		'formId'           => $form_id,
		'postId'           => $post_id,
		'nonce'            => $auth_nonce,
		't'                => time() - 5,
		'hp'               => '',
		'sentrygateToken'  => '',
		'sentrygateChoice' => '',
		'values'           => array( 'name' => 'Member' ),
	)
);
$auth_res = BlockForge_Form::handle( $auth_req );
WtbfTestAssert::assertSame( 0, (int) $GLOBALS['wtbf_test_state']['sentrygate_calls'], 'logged-in submit skips SentryGate::verify' );
WtbfTestAssert::assertTrue(
	! is_wp_error( $auth_res ) || 'sentrygate_fail' !== $auth_res->get_error_code(),
	'logged-in submit is not blocked by SentryGate'
);

// ---------------------------------------------------------------------------
// d) Rate limit bumps before mail — mail failures still count
// ---------------------------------------------------------------------------
echo "\n[d] Rate limit increments before mail (mail failure still counts)\n";
wtbf_reset_state();
$GLOBALS['wtbf_test_state']['sentrygate_enabled'] = false;
$GLOBALS['wtbf_test_state']['wp_mail_result']     = false;
$GLOBALS['wtbf_test_state']['rate_limit']         = 2;

$form_id = 'rate-mail';
$post_id = 90;
wtbf_seed_form_post(
	$post_id,
	$form_id,
	array(
		array(
			'fieldId'  => 'name',
			'type'     => 'text',
			'label'    => 'Name',
			'required' => true,
		),
	)
);

wp_set_current_user( 0 );
$nonce = wp_create_nonce( wtbf_call_private( BlockForge_Form::class, 'nonce_action', array( $post_id, $form_id ) ) );

$make_request = static function () use ( $form_id, $post_id, $nonce ): WP_REST_Request {
	return new WP_REST_Request(
		array(
			'formId' => $form_id,
			'postId' => $post_id,
			'nonce'  => $nonce,
			't'      => time() - 5,
			'hp'     => '',
			'values' => array( 'name' => 'Flood' ),
		)
	);
};

$first = BlockForge_Form::handle( $make_request() );
WtbfTestAssert::assertTrue( is_wp_error( $first ), 'first submit fails because mail fails' );
WtbfTestAssert::assertSame( 'wtbf_form_mail', $first->get_error_code(), 'first error is wtbf_form_mail' );
WtbfTestAssert::assertSame( 1, (int) $GLOBALS['wtbf_test_state']['stored_entries'], 'entry stored despite mail failure' );
WtbfTestAssert::assertTrue( (int) $GLOBALS['wtbf_test_state']['rate_bumps'] >= 1, 'rate limit bumped after accepted submit' );

$second = BlockForge_Form::handle( $make_request() );
WtbfTestAssert::assertTrue( is_wp_error( $second ), 'second submit also fails mail' );
WtbfTestAssert::assertSame( 'wtbf_form_mail', $second->get_error_code(), 'second error is still mail' );
WtbfTestAssert::assertSame( 2, (int) $GLOBALS['wtbf_test_state']['stored_entries'], 'second entry stored' );

$third = BlockForge_Form::handle( $make_request() );
WtbfTestAssert::assertTrue( is_wp_error( $third ), 'third submit is rejected' );
WtbfTestAssert::assertSame( 'wtbf_form_limit', $third->get_error_code(), 'third attempt is rate-limited' );
WtbfTestAssert::assertSame( 2, (int) $GLOBALS['wtbf_test_state']['stored_entries'], 'no extra inbox row after limit' );

echo "\n" . str_repeat( '-', 48 ) . "\n";
echo 'Passed: ' . WtbfTestAssert::$passed . '  Failed: ' . WtbfTestAssert::$failed . "\n";

if ( WtbfTestAssert::$failed > 0 ) {
	fwrite( STDERR, "\nFailures:\n- " . implode( "\n- ", WtbfTestAssert::$errors ) . "\n" );
	exit( 1 );
}

echo "All FormRankingAndAuth tests passed.\n";
exit( 0 );
