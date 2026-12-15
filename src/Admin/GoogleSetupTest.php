<?php
/**
 * Administrator-only Google setup verification, isolated from account sign-in.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Auth\GoogleAuth;
use Anar\Login\Auth\GoogleClient;
use Anar\Login\Auth\UserService;
use Anar\Login\Infrastructure\Features;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class GoogleSetupTest {
	const META = '_anar_google_setup_test';
	const COOKIE = 'anar_google_setup_state';
	const PREFIX = 'anar-test-';

	public static function register() {
		add_action( 'admin_post_anar_google_test', array( self::class, 'start' ) );
		add_action( 'wp_ajax_anar_google_test_status', array( self::class, 'poll' ) );
		// The same registered callback works before visitor Google sign-in is enabled.
		add_action( 'rest_api_init', array( self::class, 'route' ) );
	}

	public static function route() {
		register_rest_route( 'anar-login/v1', '/google/callback', array( 'methods' => 'GET', 'callback' => array( self::class, 'callback' ), 'permission_callback' => '__return_true', 'args' => array( 'state' => array( 'type' => 'string' ), 'code' => array( 'type' => 'string' ), 'error' => array( 'type' => 'string' ) ) ) );
	}

	public static function fingerprint( array $settings ) {
		return hash_hmac( 'sha256', wp_json_encode( array( $settings['google_client_id'], $settings['google_secret'], GoogleClient::callback_url() ) ), wp_salt( 'auth' ) );
	}

	private static function session() {
		return hash_hmac( 'sha256', wp_get_session_token(), wp_salt( 'nonce' ) );
	}

	public static function begin() {
		if ( ! current_user_can( 'manage_options' ) || ! wp_get_session_token() ) {
			return new WP_Error( 'forbidden', __( 'Only a signed-in administrator can test Google sign-in.', 'anar-toolkit' ) );
		}
		$settings = ( new Settings() )->all();
		if ( ! Settings::google_configured( $settings ) ) {
			return new WP_Error( 'configuration', self::messages()['configuration'] );
		}
		$state = self::PREFIX . bin2hex( random_bytes( 32 ) );
		$verifier = GoogleClient::verifier( $state );
		$record = array( 'status' => 'pending', 'at' => time(), 'fingerprint' => self::fingerprint( $settings ), 'attempt' => hash( 'sha256', $state ) );
		set_transient( 'anar_google_setup_' . $record['attempt'], array( 'user' => get_current_user_id(), 'session' => self::session(), 'fingerprint' => $record['fingerprint'] ), 10 * MINUTE_IN_SECONDS );
		update_user_meta( get_current_user_id(), self::META, $record );
		self::cookie( $state, time() + 10 * MINUTE_IN_SECONDS );
		return GoogleClient::authorization_url( $settings, $state, $verifier );
	}

	public static function start() {
		check_admin_referer( 'anar_google_test' );
		$url = self::begin();
		if ( is_wp_error( $url ) ) {
			wp_die( esc_html( $url->get_error_message() ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- URL is constructed exclusively for accounts.google.com.
		exit;
	}

	/** The public callback dispatches test states before the ordinary sign-in flow. */
	public static function callback( WP_REST_Request $request ) {
		$state = (string) $request->get_param( 'state' );
		if ( 0 === strpos( $state, self::PREFIX ) ) {
			self::complete( $state, (string) $request->get_param( 'code' ), (string) $request->get_param( 'error' ) );
			$url = admin_url( 'admin.php?page=anar-login-settings&section=general' ) . '#anar-method-google';
		} else {
			$settings = new Settings();
			if ( ! Features::enabled( 'login' ) || ! $settings->get( 'google_enabled', 0 ) ) {
				return new WP_Error( 'anar_google_disabled', __( 'Google sign-in is not enabled.', 'anar-toolkit' ), array( 'status' => 404 ) );
			}
			$google = new GoogleAuth( $settings, new UserService( $settings ), new RateLimiter( $settings ) );
			$url = \Anar\Login\Frontend\LoginFeedback::handoff( $google->callback( $state, (string) $request->get_param( 'code' ), (string) $request->get_param( 'error' ) ) );
		}
		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', $url );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	/** Validate browser, administrator and session before consuming the one-time test. */
	public static function complete( $state, $code, $error = '' ) {
		$key = 'anar_google_setup_' . hash( 'sha256', $state );
		$saved = get_transient( $key );
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		// REST clears the current user without a REST nonce. Validate the existing
		// logged-in cookie directly, without changing that user's identity or cookies.
		$user = (int) wp_validate_auth_cookie( '', 'logged_in' );
		if ( ! is_array( $saved ) || ! $cookie || ! hash_equals( $state, $cookie ) || ! $user || $user !== (int) $saved['user'] || ! user_can( $user, 'manage_options' ) || ! hash_equals( $saved['session'], self::session() ) ) {
			return 'expired';
		}
		$record = get_user_meta( $user, self::META, true );
		if ( ! is_array( $record ) || 'pending' !== ( $record['status'] ?? '' ) || ! hash_equals( $record['attempt'], hash( 'sha256', $state ) ) ) {
			return 'expired';
		}
		$processing = array_merge( $record, array( 'status' => 'processing' ) );
		// Compare-and-swap prevents concurrent callbacks from exchanging twice.
		if ( ! update_user_meta( $user, self::META, $processing, $record ) ) {
			return 'expired';
		}
		delete_transient( $key );
		// Let the short-lived test cookie expire; clearing it in this response
		// could erase a newer attempt's cookie in another tab.
		$settings = ( new Settings() )->all();
		if ( ! hash_equals( $saved['fingerprint'], self::fingerprint( $settings ) ) ) {
			$status = 'stale';
		} elseif ( $error ) {
			$status = 'access_denied' === $error ? 'cancelled' : 'authorization';
		} else {
			$profile = GoogleClient::profile( $settings, $code, $saved['verifier'] ?? GoogleClient::verifier( $state ) );
			$status = is_wp_error( $profile ) ? $profile->get_error_code() : 'success';
		}
		$result = array_merge( $record, array( 'status' => $status, 'at' => time() ) );
		update_user_meta( $user, self::META, $result, $processing );
		// No Google identity, email, access token or secret is retained in the result.
		return $status;
	}

	public static function status() {
		$settings = ( new Settings() )->all();
		$record = get_user_meta( get_current_user_id(), self::META, true );
		$status = Settings::google_configured( $settings ) ? 'untested' : 'configuration';
		$at = 0;
		if ( is_array( $record ) && isset( $record['fingerprint'], $record['status'], $record['at'] ) ) {
			$status = hash_equals( $record['fingerprint'], self::fingerprint( $settings ) ) ? $record['status'] : 'stale';
			$at = (int) $record['at'];
			if ( in_array( $status, array( 'pending', 'processing' ), true ) && $at + 10 * MINUTE_IN_SECONDS < time() ) {
				$status = 'unknown';
			}
		}
		$messages = self::messages();
		return array( 'status' => $status, 'at' => $at, 'attempt' => is_array( $record ) ? ( $record['attempt'] ?? '' ) : '', 'text' => $messages[ $status ] ?? $messages['unknown'] );
	}

	public static function poll() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		check_ajax_referer( 'anar_google_test', 'nonce' );
		wp_send_json_success( self::status() );
	}

	public static function messages() {
		return array(
			'configuration' => __( 'Save both the Client ID and Client Secret before testing.', 'anar-toolkit' ),
			'untested' => __( 'Settings are complete. A real Google sign-in has not been tested yet.', 'anar-toolkit' ),
			'pending' => __( 'Complete the Google steps in the new tab. If Google shows an error there, check the callback URL and app settings.', 'anar-toolkit' ),
			'processing' => __( 'Checking the response from Google…', 'anar-toolkit' ),
			'success' => __( 'Test successful: Google accepted the saved settings and returned a verified account. Your WordPress account was not changed.', 'anar-toolkit' ),
			'stale' => __( 'The Google settings or callback URL changed. Save and run a new test.', 'anar-toolkit' ),
			'unknown' => __( 'No completed test result was received. Check the Google tab and try again. An unfinished test does not confirm a connection.', 'anar-toolkit' ),
			'cancelled' => __( 'The Google test was cancelled. You can try again.', 'anar-toolkit' ),
			'authorization' => __( 'Google did not authorize this test. Check the app audience, test users and access settings in Google Cloud.', 'anar-toolkit' ),
			'client' => __( 'Google rejected the client credentials. Check the Client ID and Client Secret.', 'anar-toolkit' ),
			'redirect' => __( 'The callback URL does not match the authorized redirect URI in Google Cloud.', 'anar-toolkit' ),
			'grant' => __( 'Google rejected or expired the authorization code. Start a new test; if it repeats, check the saved client and callback settings.', 'anar-toolkit' ),
			'token' => __( 'Google could not complete the code exchange. Check the app settings and run a new test.', 'anar-toolkit' ),
			'network' => __( 'Your server could not complete its connection to Google. Check hosting network access and try again.', 'anar-toolkit' ),
			'profile' => __( 'Google did not return valid account information. Run a new test.', 'anar-toolkit' ),
			'unverified' => __( 'Google did not return a verified email address for this account.', 'anar-toolkit' ),
		);
	}

	public static function render( array $value ) {
		$result = self::status();
		?>
		<div class="anar-google-test" data-google-test data-test-url="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=anar_google_test' ), 'anar_google_test' ) ); ?>" data-status-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'anar_google_test' ) ); ?>" data-attempt="<?php echo esc_attr( $result['attempt'] ); ?>" data-saved-id="<?php echo esc_attr( $value['google_client_id'] ); ?>" data-save-first="<?php esc_attr_e( 'Save your changed Google credentials before testing.', 'anar-toolkit' ); ?>" data-pending="<?php echo esc_attr( self::messages()['pending'] ); ?>" data-unknown="<?php echo esc_attr( self::messages()['unknown'] ); ?>">
			<h4><?php esc_html_e( 'Connection test', 'anar-toolkit' ); ?></h4>
			<p><?php esc_html_e( 'Test the saved settings with your Google account in a new tab, even before enabling Google for visitors. This test does not sign you in, create an account or link accounts.', 'anar-toolkit' ); ?></p>
			<button type="button" class="button" data-google-test-start <?php disabled( ! Settings::google_configured( $value ) ); ?>><?php esc_html_e( 'Test Google sign-in', 'anar-toolkit' ); ?></button>
			<p role="status" aria-live="polite" data-google-test-result data-status="<?php echo esc_attr( $result['status'] ); ?>"><?php echo esc_html( $result['text'] ); ?></p>
		</div>
		<?php
	}

	private static function cookie( $state, $expires ) {
		setcookie( self::COOKIE, $state, array( 'expires' => $expires, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
}
