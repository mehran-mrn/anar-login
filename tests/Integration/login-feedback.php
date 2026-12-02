<?php
/**
 * Read-only error handoff and server-rendered notices in disposable WordPress.
 *
 * @package AnarLogin
 */

use Anar\Login\Admin\GoogleSetupTest;
use Anar\Login\Auth\GoogleAuth;
use Anar\Login\Auth\UserService;
use Anar\Login\Frontend\LoginFeedback;
use Anar\Login\Frontend\Shortcodes;
use Anar\Login\Infrastructure\Features;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\Settings;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'Use a disposable local installation.' );
}
$original = get_option( Settings::OPTION_KEY );
$original_features = get_option( Features::OPTION );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve the CLI request fixture for restoration.
$original_get = $_GET;
$original_cookies = $_COOKIE;
$original_user = get_current_user_id();
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Preserve the original value without using it for a request or output.
$original_ip = $_SERVER['REMOTE_ADDR'] ?? null;
$checks = 0;
$states = array();
$users_before = count_users()['total_users'];
$assert = static function ( $ok, $label ) use ( &$checks ) {
	if ( ! $ok ) {
		throw new RuntimeException( esc_html( $label ) );
	}
	++$checks;
};
try {
	wp_set_current_user( 0 );
	$_SERVER['REMOTE_ADDR'] = '192.0.2.118';
	$settings = ( new Settings() )->defaults();
	$settings['login_methods'] = array();
	$settings['google_enabled'] = 1;
	$settings['google_client_id'] = 'FEEDBACK-QA';
	$settings['google_secret'] = 'FEEDBACK-QA';
	$settings['replace_wp_login'] = 0;
	$settings['form_logo'] = 'none';
	update_option( Settings::OPTION_KEY, $settings );
	update_option( Features::OPTION, array( '_snapshot' => 1, 'enabled' => array( 'login' => true ) ) );
	$access = new Settings();
	$shortcodes = new Shortcodes( $access );
	LoginFeedback::register();
	$assert( false !== has_action( 'admin_post_nopriv_anar_login_feedback' ), 'Dedicated form is registered without replacing native password login' );
	$origin = add_query_arg( 'popup_only', '1', home_url( '/' ) );
	foreach ( array_keys( GoogleAuth::error_messages() ) as $code ) {
		$url = LoginFeedback::handoff( add_query_arg( GoogleAuth::ERROR_ARG, $code, $origin ) );
		parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$assert( 'anar_login_feedback' === $query['action'] && $query[ GoogleAuth::ERROR_ARG ] === $code, 'Known error is routed to its own form: ' . $code );
		$assert( $origin === $query['redirect_to'], 'Retry destination is preserved: ' . $code );
		$_GET = $query;
		$html = $shortcodes->render_login( array(), true );
		$assert( false !== strpos( $html, esc_html( GoogleAuth::error_messages()[ $code ] ) ), 'Error message is in server-rendered HTML: ' . $code );
	}
	foreach ( array( array( 'injected' ), '<script>alert(1)</script>' ) as $malformed ) {
		$_GET = array( GoogleAuth::ERROR_ARG => $malformed );
		$html = $shortcodes->render_login( array(), true );
		$assert( false !== strpos( $html, esc_html( GoogleAuth::error_messages()['google_failed'] ) ) && false === strpos( $html, '<script>alert(1)</script>' ), 'Malformed values show only the fixed generic message' );
	}
	$external = LoginFeedback::url( 'google_expired', 'https://outside.invalid/' );
	parse_str( wp_parse_url( $external, PHP_URL_QUERY ), $query );
	$assert( empty( $query['redirect_to'] ), 'Untrusted external retry destinations are discarded' );
	$assert( LoginFeedback::handoff( $origin ) === $origin, 'Successful destinations are unchanged' );
	$theme_login = static function () {
		return home_url( '/theme-login/' );
	};
	add_filter( 'login_url', $theme_login );
	$themed = LoginFeedback::url( 'google_expired', $origin );
	parse_str( wp_parse_url( $themed, PHP_URL_QUERY ), $query );
	$assert( wp_parse_url( $themed, PHP_URL_PATH ) === wp_parse_url( admin_url( 'admin-post.php' ), PHP_URL_PATH ) && $origin === $query['redirect_to'], 'Theme login URL filters cannot hide the error form or change the retry destination' );
	remove_filter( 'login_url', $theme_login );
	$request = new WP_REST_Request( 'GET', '/anar-login/v1/google/callback' );
	$request->set_param( 'state', 'missing-feedback-state' );
	$request->set_param( 'code', 'unused' );
	$response = GoogleSetupTest::callback( $request );
	parse_str( wp_parse_url( $response->get_headers()['Location'], PHP_URL_QUERY ), $query );
	$assert( 'anar_login_feedback' === $query['action'] && 'google_expired' === $query[ GoogleAuth::ERROR_ARG ], 'Expired callbacks bypass pages without a form' );
	$assert( false !== strpos( $response->get_headers()['Cache-Control'], 'no-store' ), 'Callback failures cannot be cached' );
	$oauth = new GoogleAuth( $access, new UserService( $access ), new RateLimiter( $access ) );
	$start = $oauth->start( '', $origin );
	$assert( ! is_wp_error( $start ), 'A fresh OAuth request can start' );
	parse_str( wp_parse_url( $start, PHP_URL_QUERY ), $flow );
	$states[] = $flow['state'];
	$_COOKIE[ GoogleAuth::COOKIE ] = $flow['state'];
	$request->set_param( 'state', $flow['state'] );
	$request->set_param( 'error', 'access_denied' );
	$response = GoogleSetupTest::callback( $request );
	parse_str( wp_parse_url( $response->get_headers()['Location'], PHP_URL_QUERY ), $query );
	$assert( 'google_cancelled' === $query[ GoogleAuth::ERROR_ARG ] && $origin === $query['redirect_to'], 'Cancelled popup flows show a form and retain their originating page' );
	$assert( count_users()['total_users'] === $users_before && 0 === get_current_user_id(), 'Error handoff never authenticates or creates an account' );
	WP_CLI::success( $checks . ' error handoff and server-rendered notice checks passed.' );
} finally {
	foreach ( $states as $state ) {
		delete_transient( 'anar_google_state_' . hash( 'sha256', $state ) );
	}
	update_option( Settings::OPTION_KEY, $original );
	update_option( Features::OPTION, $original_features );
	$_GET = $original_get;
	$_COOKIE = $original_cookies;
	if ( null === $original_ip ) {
		unset( $_SERVER['REMOTE_ADDR'] );
	} else {
		$_SERVER['REMOTE_ADDR'] = $original_ip;
	}
	wp_set_current_user( $original_user );
}
