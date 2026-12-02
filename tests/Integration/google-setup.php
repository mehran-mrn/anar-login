<?php
/**
 * Google-only and setup-test security regressions in disposable WordPress.
 *
 * @package AnarLogin
 */

use Anar\Login\Admin\GoogleSetupTest;
use Anar\Login\Auth\GoogleClient;
use Anar\Login\Auth\OtpService;
use Anar\Login\Auth\UserService;
use Anar\Login\Infrastructure\OtpRepository;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\Messaging\ProviderRegistry;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'Use a disposable local installation.' );
}
$original = get_option( Settings::OPTION_KEY );
$original_user = get_current_user_id();
$original_meta = get_user_meta( 1, GoogleSetupTest::META, true );
$original_cookies = $_COOKIE;
$checks = 0;
$requests = array();
$states = array();
$auth_cookies = 0;
$users_before = count_users()['total_users'];
$token = WP_Session_Tokens::get_instance( 1 )->create( time() + HOUR_IN_SECONDS );
$http_mode = 'success';
$mock = static function ( $pre, $args, $url ) use ( &$requests, &$http_mode ) {
	if ( false === strpos( $url, 'googleapis.com/' ) ) {
		return $pre;
	}
	$requests[] = array( 'url' => $url, 'args' => $args );
	if ( 'network' === $http_mode ) {
		return new WP_Error( 'http_request_failed', 'Mock network failure' );
	}
	$is_token = false !== strpos( $url, '/token' );
	$body = $is_token ? array( 'access_token' => 'MOCK-TOKEN' ) : array( 'sub' => 'MOCK-GOOGLE-SUB', 'email' => 'setup-test@example.test', 'email_verified' => 'unverified' !== $http_mode );
	$status = 200;
	if ( 'client' === $http_mode && $is_token ) {
		$body = array( 'error' => 'invalid_client', 'error_description' => 'Must not appear in UI: MOCK-SECRET' );
		$status = 401;
	}
	return array( 'body' => wp_json_encode( $body ), 'response' => array( 'code' => $status ), 'headers' => array(), 'cookies' => array() );
};
$cookie_counter = static function () use ( &$auth_cookies ) {
	++$auth_cookies;
};
$assert = static function ( $ok, $label ) use ( &$checks ) {
	if ( ! $ok ) {
		throw new RuntimeException( esc_html( $label ) );
	}
	++$checks;
};
$begin = static function () use ( &$states, $assert ) {
	$url = GoogleSetupTest::begin();
	$assert( ! is_wp_error( $url ), 'Administrator can test before enabling visitor Google sign-in' );
	parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$states[] = $query['state'];
	$_COOKIE[ GoogleSetupTest::COOKIE ] = $query['state'];
	$assert( urldecode( $query['redirect_uri'] ) === GoogleClient::callback_url(), 'Test shares the real login callback' );
	$assert( 'S256' === $query['code_challenge_method'], 'Test uses PKCE' );
	return $query['state'];
};
try {
	wp_set_current_user( 1 );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $token );
	add_filter( 'pre_http_request', $mock, PHP_INT_MAX, 3 );
	add_action( 'set_auth_cookie', $cookie_counter );
	$settings = ( new Settings() )->defaults();
	$settings['login_methods'] = array();
	$settings['google_enabled'] = 1;
	$settings['google_client_id'] = 'MOCK-ID';
	$settings['google_secret'] = 'MOCK-SECRET';
	update_option( Settings::OPTION_KEY, $settings );
	$access = new Settings();
	$otp = new OtpService( $access, new OtpRepository(), new RateLimiter( $access ), new ProviderRegistry( $access ), new UserService( $access ) );
	foreach ( array( '09123456789', 'setup-test@example.test' ) as $identity ) {
		$result = $otp->request( $identity );
		$assert( is_wp_error( $result ) && 'anar_code_login_disabled' === $result->get_error_code(), 'Google-only rejects direct code requests' );
		$result = $otp->verify( $identity, '12345', false, '' );
		$assert( is_wp_error( $result ) && 'anar_code_login_disabled' === $result->get_error_code(), 'Google-only rejects direct code verification' );
	}
	$settings['google_enabled'] = 0;
	update_option( Settings::OPTION_KEY, $settings );
	$state = $begin();
	$assert( 'pending' === GoogleSetupTest::status()['status'], 'Starting is pending, never successful' );
	$_COOKIE[ GoogleSetupTest::COOKIE ] = 'wrong-browser';
	$assert( 'expired' === GoogleSetupTest::complete( $state, 'CODE' ) && ! $requests, 'Wrong browser cannot exchange a code' );
	$_COOKIE[ GoogleSetupTest::COOKIE ] = $state;
	$assert( 'success' === GoogleSetupTest::complete( $state, 'CODE' ), 'Valid OAuth exchange succeeds' );
	$assert( 2 === count( $requests ), 'Success calls token and userinfo once each' );
	$record = get_user_meta( 1, GoogleSetupTest::META, true );
	$assert( 'success' === GoogleSetupTest::status()['status'], 'Successful test is persisted for these settings' );
	$assert( false === strpos( wp_json_encode( $record ), 'MOCK-' ), 'Result contains no secret, token, identity or email' );
	$assert( 'expired' === GoogleSetupTest::complete( $state, 'CODE' ) && 2 === count( $requests ), 'Consumed state cannot be replayed' );
	$settings['google_client_id'] = 'CHANGED-ID';
	update_option( Settings::OPTION_KEY, $settings );
	$assert( 'stale' === GoogleSetupTest::status()['status'], 'Credential change invalidates success' );
	$state = $begin();
	$settings['google_secret'] = 'CHANGED-SECRET';
	update_option( Settings::OPTION_KEY, $settings );
	$assert( 'stale' === GoogleSetupTest::complete( $state, 'CODE' ) && 2 === count( $requests ), 'Changing settings during a test blocks exchange' );
	foreach ( array( 'client', 'network', 'unverified' ) as $test_mode ) {
		$http_mode = $test_mode;
		$state = $begin();
		$assert( GoogleSetupTest::complete( $state, 'CODE' ) === $test_mode, 'Diagnostic failure: ' . $test_mode );
	}
	$http_mode = 'success';
	$state = $begin();
	$count = count( $requests );
	$assert( 'cancelled' === GoogleSetupTest::complete( $state, '', 'access_denied' ) && count( $requests ) === $count, 'Cancellation makes no server request' );
	$state = $begin();
	$record = get_user_meta( 1, GoogleSetupTest::META, true );
	$record['at'] = time() - 11 * MINUTE_IN_SECONDS;
	update_user_meta( 1, GoogleSetupTest::META, $record );
	$assert( 'unknown' === GoogleSetupTest::status()['status'], 'Unfinished test expires without claiming success' );
	$state = $begin();
	wp_set_current_user( 0 );
	$assert( 'success' === GoogleSetupTest::complete( $state, 'CODE' ), 'REST callback verifies the administrator cookie even when REST cleared the current user' );
	$assert( 0 === get_current_user_id(), 'Test callback does not change the REST request identity' );
	wp_set_current_user( 1 );
	$state = $begin();
	$other_token = WP_Session_Tokens::get_instance( 1 )->create( time() + HOUR_IN_SECONDS );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $other_token );
	$assert( 'expired' === GoogleSetupTest::complete( $state, 'CODE' ), 'A different administrator session cannot complete the test' );
	WP_Session_Tokens::get_instance( 1 )->destroy( $other_token );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $token );
	wp_set_current_user( 0 );
	$assert( is_wp_error( GoogleSetupTest::begin() ), 'Guests cannot start the admin test' );
	wp_set_current_user( 1 );
	$assert( 0 === $auth_cookies && count_users()['total_users'] === $users_before, 'Tests never create accounts or replace auth cookies' );
	$assert( 1 === get_current_user_id() && ! get_users( array( 'meta_key' => '_anar_google_sub', 'meta_value' => 'MOCK-GOOGLE-SUB' ) ), 'Tests never change administrator identity or link Google accounts' );
	WP_CLI::success( $checks . ' Google setup and Google-only checks passed.' );
} finally {
	remove_filter( 'pre_http_request', $mock, PHP_INT_MAX );
	remove_action( 'set_auth_cookie', $cookie_counter );
	foreach ( $states as $state ) {
		delete_transient( 'anar_google_setup_' . hash( 'sha256', $state ) );
	}
	WP_Session_Tokens::get_instance( 1 )->destroy( $token );
	update_option( Settings::OPTION_KEY, $original );
	if ( '' === $original_meta ) {
		delete_user_meta( 1, GoogleSetupTest::META );
	} else {
		update_user_meta( 1, GoogleSetupTest::META, $original_meta );
	}
	$_COOKIE = $original_cookies;
	wp_set_current_user( $original_user );
}
