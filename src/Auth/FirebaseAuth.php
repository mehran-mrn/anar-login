<?php
/**
 * Optional Firebase phone sign-in. Google verifies the token; the browser never chooses a user ID.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Auth;

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Messaging\HttpClient;
use Anar\Login\Support\Identity;
use WP_Error;
defined( 'ABSPATH' ) || exit;
final class FirebaseAuth {
	private $settings;
	private $users;
	private $limiter;
	public function __construct( Settings $settings, UserService $users, RateLimiter $limiter ) {
		$this->settings = $settings;
		$this->users = $users;
		$this->limiter = $limiter;
	}

	public static function ready( $settings ) {
		$c = $settings['firebase'] ?? array();
		return ! empty( $c['enabled'] ) && ! empty( $c['api_key'] ) && preg_match( '/^[a-z0-9-]+$/D', $c['project_id'] ?? '' ) && preg_match( '/^[a-z0-9.-]+$/Di', $c['auth_domain'] ?? '' );
	}

	public function register() {
		if ( ! self::ready( $this->settings->all() ) ) {
			return; }
		add_action(
			'rest_api_init',
			function () {
				foreach ( array( 'begin', 'verify' ) as $action ) {
					register_rest_route( 'anar-login/v1', '/firebase/' . $action, array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( $this, $action ), 'args' => array_fill_keys( 'begin' === $action ? array( 'phone' ) : array( 'state', 'token', 'redirect_to' ), array( 'type' => 'string', 'default' => '' ) ) ) );
				}
			}
		);
	}

	public function begin( $request ) {
		if ( ! $this->same_origin( $request ) ) {
			return $this->error(); }
		$identity = Identity::normalize( (string) $request['phone'] );
		if ( is_wp_error( $identity ) || 'sms' !== $identity['channel'] || ! is_ssl() ) {
			return $this->error(); }
		$policy = IdentityPolicy::check( $identity, $this->settings );
		if ( is_wp_error( $policy ) ) {
			return $policy; }
		$bot = ( new BotChallenge( $this->settings, $this->limiter ) )->guard( $request['proof'] );
		if ( is_wp_error( $bot ) ) {
			return $bot; }
		$guard = $this->limiter->guard_request( $identity['identity'], 'firebase' );
		if ( is_wp_error( $guard ) ) {
			return $guard; }
		$state = bin2hex( random_bytes( 32 ) );
		set_transient( 'anar_firebase_' . hash( 'sha256', $state ), array( 'phone' => $identity['identity'], 'started' => time() ), 600 );
		setcookie( 'anar_firebase', $state, array( 'expires' => time() + 600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict' ) );
		return array( 'state' => $state, 'phone' => $identity['identity'] );
	}

	public function verify( $request ) {
		if ( ! $this->same_origin( $request ) ) {
			return $this->error(); }
		$state = (string) $request['state'];
		$cookie = isset( $_COOKIE['anar_firebase'] ) && is_string( $_COOKIE['anar_firebase'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['anar_firebase'] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9]{64}$/D', $state ) || ! $cookie || ! hash_equals( $state, $cookie ) ) {
			return $this->error(); }
		$saved = get_transient( 'anar_firebase_' . hash( 'sha256', $state ) );
		if ( ! is_array( $saved ) || ! $this->limiter->once( 'firebase_state', $state, 600 ) ) {
			return $this->error(); }
		delete_transient( 'anar_firebase_' . hash( 'sha256', $state ) );
		$token = (string) $request['token'];
		if ( strlen( $token ) > 10000 ) {
			return $this->error(); }
		$parts = explode( '.', $token );
		$claims = 3 === count( $parts ) ? json_decode( base64_decode( strtr( $parts[1], '-_', '+/' ), true ), true ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- JWT transport decoding; Google verifies the token before login.
		$c = $this->settings->get( 'firebase' );
		if ( ! is_array( $claims ) || ( $claims['aud'] ?? '' ) !== $c['project_id'] || ( $claims['iss'] ?? '' ) !== 'https://securetoken.google.com/' . $c['project_id'] || ( $claims['firebase']['sign_in_provider'] ?? '' ) !== 'phone' || (int) ( $claims['exp'] ?? 0 ) <= time() || (int) ( $claims['auth_time'] ?? 0 ) < $saved['started'] - 60 ) {
			return $this->error(); }
		// Decoding claims is not verification. Google verifies signature, expiry and account state here.
		$result = ( new HttpClient() )->request( 'POST', 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode( $c['api_key'] ), array( 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( array( 'idToken' => $token ) ) ) );
		if ( is_wp_error( $result ) ) {
			return $this->error(); }
		$account = $result['json']['users'][0] ?? array();
		if ( ! empty( $account['disabled'] ) || empty( $account['localId'] ) || ( $claims['sub'] ?? '' ) !== $account['localId'] || ( $account['phoneNumber'] ?? '' ) !== $saved['phone'] || ! $this->limiter->once( 'firebase_token', hash( 'sha256', $token ), 3600 ) ) {
			return $this->error(); }
		$identity = array( 'identity' => $saved['phone'], 'channel' => 'sms' );
		$policy = IdentityPolicy::check( $identity, $this->settings );
		if ( is_wp_error( $policy ) ) {
			return $policy; }
		$user = $this->users->login_or_create( $identity, true );
		if ( is_wp_error( $user ) ) {
			if ( 'anar_factor_required' === $user->get_error_code() ) {
				return array( 'redirect' => $user->get_error_data()['redirect'] ); }
			return $user;
		}
		return array( 'redirect' => $this->users->redirect_url( $user, (string) $request['redirect_to'] ) );
	}

	private function same_origin( $request ) {
		$origin = (string) $request->get_header( 'origin' );
		if ( '' === $origin ) {
			return true; }
		$site = wp_parse_url( home_url( '/' ) );
		$incoming = wp_parse_url( $origin );
		return is_array( $incoming ) && ( $site['scheme'] ?? '' ) === ( $incoming['scheme'] ?? '' ) && ( $site['host'] ?? '' ) === ( $incoming['host'] ?? '' ) && (int) ( $site['port'] ?? 0 ) === (int) ( $incoming['port'] ?? 0 );
	}

	private function error() {
		return new WP_Error( 'anar_firebase_invalid', __( 'Firebase verification failed. Please request a new code.', 'anar-toolkit' ), array( 'status' => 400 ) );
	}

	public static function form( Settings $settings ) {
		if ( ! self::ready( $settings->all() ) ) {
			return ''; }
		$c = $settings->get( 'firebase' );
		$config = array( 'apiKey' => $c['api_key'], 'authDomain' => $c['auth_domain'], 'projectId' => $c['project_id'] );
		ob_start(); ?>
		<details class="anar-firebase" data-firebase="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"><summary class="anar-btn anar-btn--soft"><?php esc_html_e( 'Continue with Firebase phone', 'anar-toolkit' ); ?></summary>
			<form class="anar-form" data-firebase-form><label><?php esc_html_e( 'Mobile number with country code', 'anar-toolkit' ); ?><input name="phone" type="tel" dir="ltr" autocomplete="tel" placeholder="+14155552671" required></label><div data-firebase-recaptcha></div><label data-firebase-code hidden><?php esc_html_e( 'Verification code', 'anar-toolkit' ); ?><input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr"></label><button class="anar-btn anar-btn--primary" type="submit"><span><?php esc_html_e( 'Continue', 'anar-toolkit' ); ?></span></button><p role="status" aria-live="polite" data-firebase-status></p></form>
		</details>
		<?php
		return ob_get_clean();
	}
}
