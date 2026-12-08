<?php
/**
 * Disposable WordPress integration tests. Every external HTTP request is mocked.
 *
 * @package AnarLogin
 */

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\OtpRepository;
use Anar\Login\Auth\UserService;
use Anar\Login\Auth\SocialAuth;
use Anar\Login\Auth\FirebaseAuth;
use Anar\Login\Auth\OtpService;
use Anar\Login\Messaging\ProviderRegistry;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'Disposable local WordPress only.' );
}
// phpcs:disable WordPress.PHP.YodaConditions.NotYoda, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Test assertions compare dynamic values; token fixture encoding.
global $wpdb;
$checks = array();
$assert = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) ); }
	$checks[] = $message;
};
$original = get_option( Settings::OPTION_KEY );
$users_created = array();
$requests = array();
$lookup_phone = '+447700900123';
add_filter(
	'pre_http_request',
	static function ( $preempt, $args, $url ) use ( &$requests, &$lookup_phone ) {
		$requests[] = array( 'url' => $url, 'args' => $args );
		if ( false !== strpos( $url, 'gatewayapi.telegram.org/' ) ) {
			$body = array( 'ok' => true, 'result' => array( 'request_id' => 'qa-request' ) );
		} elseif ( false !== strpos( $url, 'identitytoolkit.googleapis.com/' ) ) {
			$body = array( 'users' => array( array( 'localId' => 'qa-firebase-id', 'phoneNumber' => $lookup_phone ) ) );
		} elseif ( false !== strpos( $url, '/token' ) || false !== strpos( $url, '/access_token' ) ) {
			$body = array( 'access_token' => 'QA-ONLY-NOT-A-REAL-TOKEN' );
		} else {
			$body = array( 'id' => 'qa-social-subject', 'name' => 'QA Social User', 'email' => get_userdata( 1 )->user_email );
		}
		return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $body ), 'headers' => array() );
	},
	10,
	3
);
$_SERVER['HTTPS'] = 'on';

try {
	$value = ( new Settings() )->defaults();
	$value['login_methods'] = array( 'telegram' );
	$value['bot_challenge'] = 'off';
	$value['max_requests_hour'] = 30;
	$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'anar_login_limits' ); // Disposable database created for this test only.
	$value['provider_telegram'] = array( 'token' => 'QA-ONLY' );
	$value['social_accounts'] = array( 'github' => array( 'enabled' => 1, 'client_id' => 'QA-ID', 'secret' => 'QA-SECRET' ) );
	$value['firebase'] = array( 'enabled' => 1, 'api_key' => 'QA-ONLY', 'project_id' => 'anar-qa', 'auth_domain' => 'anar-qa.firebaseapp.com' );
	update_option( Settings::OPTION_KEY, $value, false );
	$settings = new Settings();
	$users = new UserService( $settings );
	$limiter = new RateLimiter( $settings );
	$social = new SocialAuth( $settings, $users, $limiter );
	$registry = new ProviderRegistry( $settings );
	$selected_start = hrtime( true );
	$selected_memory = memory_get_usage();
	$selected = $registry->get( 'smsapi' );
	$selected_metrics = array( 'selected_ms' => ( hrtime( true ) - $selected_start ) / 1000000, 'selected_bytes' => memory_get_usage() - $selected_memory );
	$before_files = get_included_files();
	$start = hrtime( true );
	$before_memory = memory_get_usage();
	$providers = $registry->all();
	$metrics = array( 'providers' => count( $providers ), 'registry_ms' => ( hrtime( true ) - $start ) / 1000000, 'registry_bytes' => memory_get_usage() - $before_memory ) + $selected_metrics;
	$loaded_transports = array_filter(
		array_diff( get_included_files(), $before_files ),
		static function ( $path ) {
			return false !== strpos( str_replace( '\\', '/', $path ), '/Wsms/Gateways/' );
		}
	);
	$assert( ! $loaded_transports, 'Listing the full catalog loads zero bundled transport implementations.' );
	$assert( ! $requests, 'Catalog and provider status make zero external requests.' );

	$url = $social->start( 'github', home_url( '/account/' ), home_url( '/sign-in/' ) );
	$assert( is_string( $url ), 'OAuth authorization begins with configured credentials.' );
	parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$assert( isset( $query['code_challenge'] ) && 'S256' === $query['code_challenge_method'], 'GitHub authorization uses PKCE.' );
	$_COOKIE['anar_social_github'] = $query['state'];
	$destination = $social->callback( 'github', $query['state'], 'QA-CODE' );
	$created_id = get_current_user_id();
	$users_created[] = $created_id;
	$assert( $created_id > 1, 'Provider email matching the administrator cannot take over that account.' );
	$assert( array( 'subscriber' ) === get_userdata( $created_id )->roles, 'Social registration receives only the allowed subscriber role.' );
	$assert( 'qa-social-subject' === get_user_meta( $created_id, '_anar_social_github', true ), 'Social identity is linked by provider-specific subject.' );
	wp_set_current_user( 0 );
	$social->callback( 'github', $query['state'], 'QA-CODE' );
	$assert( 0 === get_current_user_id(), 'OAuth state cannot be replayed after successful login.' );
	$count = count( $requests );
	$social->callback( 'github', str_repeat( 'a', 64 ), 'INJECTED' );
	$assert( $count === count( $requests ), 'Forged state is rejected before exchanging a token.' );

	$otp = new OtpService( $settings, new OtpRepository(), $limiter, $registry, $users );
	$phone = '+14155552671';
	$sent = $otp->request( $phone );
	$assert( ! is_wp_error( $sent ), 'International phone OTP can be delivered through Telegram Gateway.' );
	$last = end( $requests );
	$payload = json_decode( $last['args']['body'], true );
	$assert( $phone === $payload['phone_number'] && strlen( $payload['code'] ) === $value['otp_length'], 'Telegram receives the canonical phone and the locally generated code.' );
	$login = $otp->verify( $phone, $payload['code'] );
	$assert( ! is_wp_error( $login ), 'The delivered international code creates a WordPress session.' );
	$users_created[] = get_current_user_id();
	$assert( $phone === get_user_meta( get_current_user_id(), '_anar_phone', true ), 'International phone ownership is stored in the shared phone directory.' );
	$assert( is_wp_error( $otp->verify( $phone, $payload['code'] ) ), 'International OTPs remain single-use.' );
	wp_set_current_user( 0 );

	$firebase = new FirebaseAuth( $settings, $users, $limiter );
	$request = new WP_REST_Request( 'POST' );
	$request['phone'] = $lookup_phone;
	$request->set_header( 'Origin', 'https://untrusted.example' );
	$assert( is_wp_error( $firebase->begin( $request ) ), 'Cross-origin Firebase login requests are rejected.' );
	$request->set_header( 'Origin', '' );
	$begun = $firebase->begin( $request );
	$assert( ! is_wp_error( $begun ), 'Firebase begins a cookie-bound phone verification challenge.' );
	$_COOKIE['anar_firebase'] = $begun['state'];
	$claims = array( 'aud' => 'wrong-project', 'iss' => 'https://securetoken.google.com/anar-qa', 'sub' => 'qa-firebase-id', 'auth_time' => time(), 'exp' => time() + 3600, 'firebase' => array( 'sign_in_provider' => 'phone' ) );
	$token = static function ( $data ) {
		return 'header.' . rtrim( strtr( base64_encode( wp_json_encode( $data ) ), '+/', '-_' ), '=' ) . '.qa-signature';
	};
	$request['state'] = $begun['state'];
	$request['token'] = $token( $claims );
	$count = count( $requests );
	$assert( is_wp_error( $firebase->verify( $request ) ) && $count === count( $requests ), 'A Firebase token for another project is rejected before any account lookup.' );
	$limiter->release( $lookup_phone, 'firebase' );
	$begun = $firebase->begin( $request );
	$assert( ! is_wp_error( $begun ), 'A new Firebase challenge can be requested after releasing the test cooldown.' );
	$_COOKIE['anar_firebase'] = $begun['state'];
	$claims['aud'] = 'anar-qa';
	$request['state'] = $begun['state'];
	$request['token'] = $token( $claims );
	$login = $firebase->verify( $request );
	$assert( ! is_wp_error( $login ), 'A fresh phone token verified by Google can authenticate the matching phone.' );
	$users_created[] = get_current_user_id();
	$assert( $lookup_phone === get_user_meta( get_current_user_id(), '_anar_phone', true ), 'Firebase cannot authenticate a phone chosen by an untrusted browser field.' );
	wp_set_current_user( 0 );
	$assert( is_wp_error( $firebase->verify( $request ) ), 'A consumed Firebase challenge cannot be replayed.' );
	$assert( 0 === get_current_user_id(), 'Rejected verification leaves no authenticated user.' );
} finally {
	update_option( Settings::OPTION_KEY, $original, false );
	wp_set_current_user( 0 );
	foreach ( array_unique( $users_created ) as $user_id ) {
		if ( $user_id > 1 ) {
			wp_delete_user( $user_id ); }
	}
}
echo wp_json_encode( array( 'checks' => $checks, 'metrics' => $metrics ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";
