<?php
/**
 * Google OAuth 2.0 authorization-code flow with PKCE.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Auth;

use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class GoogleAuth {
	const COOKIE = 'anar_google_state';

	/**
	 * Query argument that carries a failed sign-in back to the login page.
	 */
	const ERROR_ARG = 'anar_login_error';

	/** @var Settings */
	private $settings;

	/** @var UserService */
	private $users;

	/** @var RateLimiter */
	private $limiter;

	/**
	 * Constructor.
	 *
	 * @param Settings    $settings Settings.
	 * @param UserService $users    Users.
	 * @param RateLimiter $limiter  Limiter.
	 */
	public function __construct( Settings $settings, UserService $users, RateLimiter $limiter ) {
		$this->settings = $settings;
		$this->users    = $users;
		$this->limiter  = $limiter;
	}

	/**
	 * Messages for the error codes the callback can send back to the login page.
	 *
	 * @return array<string,string>
	 */
	public static function error_messages() {
		return array(
			'social_failed' => __( 'Could not complete social sign-in. Please try again or choose another sign-in method.', 'anar-toolkit' ),
			'google_cancelled'   => __( 'Google sign-in was cancelled.', 'anar-toolkit' ),
			'google_expired'     => __( 'The Google sign-in request is invalid or has expired.', 'anar-toolkit' ),
			'google_unverified'  => __( 'The Google account email is not verified.', 'anar-toolkit' ),
			'google_failed'      => __( 'Could not complete Google sign-in. Please try again.', 'anar-toolkit' ),
			'registration_off'   => __( 'Registration for new users is disabled.', 'anar-toolkit' ),
			'account_blocked'    => __( 'This account cannot sign in.', 'anar-toolkit' ),
		);
	}

	/**
	 * Build authorization URL and store CSRF state.
	 *
	 * @param string $redirect Requested post-login redirect.
	 * @param string $return   Page to return to when sign-in fails.
	 * @return string|WP_Error
	 */
	public function start( $redirect = '', $return = '' ) {
		if ( ! $this->settings->get( 'google_enabled', 0 ) ) {
			return new WP_Error( 'anar_google_disabled', __( 'Google sign-in is not enabled.', 'anar-toolkit' ), array( 'status' => 404 ) );
		}

		$guard = $this->limiter->guard_google();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}

		$client_id = (string) $this->settings->get( 'google_client_id', '' );
		$secret    = (string) $this->settings->get( 'google_secret', '' );
		if ( ! $client_id || ! $secret ) {
			return new WP_Error( 'anar_google_config', __( 'The Google sign-in settings are incomplete.', 'anar-toolkit' ), array( 'status' => 503 ) );
		}

		$state    = bin2hex( random_bytes( 32 ) );
		$verifier = GoogleClient::verifier( $state );

		// The state is bound to an HttpOnly cookie rather than the IP address, which
		// changes too often on mobile networks to be a reliable binding.
		set_transient(
			'anar_google_state_' . hash( 'sha256', $state ),
			array(
				'redirect' => $redirect ? wp_validate_redirect( (string) $redirect, '' ) : '',
				'return'   => wp_validate_redirect( remove_query_arg( self::ERROR_ARG, (string) $return ), $this->fallback_return() ),
			),
			10 * MINUTE_IN_SECONDS
		);
		$this->set_state_cookie( $state, time() + ( 10 * MINUTE_IN_SECONDS ) );

		return GoogleClient::authorization_url( $this->settings->all(), $state, $verifier );
	}

	/**
	 * Complete OAuth callback.
	 *
	 * Always resolves to a URL: the post-login destination on success, or the
	 * originating page with an error code that the login form displays.
	 *
	 * @param string $state State.
	 * @param string $code  Authorization code.
	 * @param string $error Error reported by Google, if any.
	 * @return string Safe final redirect.
	 */
	public function callback( $state, $code, $error = '' ) {
		$state  = sanitize_text_field( $state );
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$key    = 'anar_google_state_' . hash( 'sha256', $state );
		$saved  = $state ? get_transient( $key ) : false;

		delete_transient( $key );
		$this->set_state_cookie( '', time() - HOUR_IN_SECONDS );

		if ( ! $state || ! $cookie || ! hash_equals( $cookie, $state ) || ! is_array( $saved ) ) {
			// The sign-in is rejected, but when the stored request is still there its return page
			// (validated in start()) is safe to use, so the visitor lands back where they began.
			return $this->error_url( 'google_expired', is_array( $saved ) && ! empty( $saved['return'] ) ? (string) $saved['return'] : '' );
		}

		$return = (string) $saved['return'];
		if ( $error ) {
			return $this->error_url( 'google_cancelled', $return );
		}

		$data = GoogleClient::profile( $this->settings->all(), sanitize_text_field( $code ), $saved['verifier'] ?? GoogleClient::verifier( $state ) );
		if ( is_wp_error( $data ) ) {
			return $this->error_url( 'unverified' === $data->get_error_code() ? 'google_unverified' : 'google_failed', $return );
		}

		$user = $this->users->login_google( $data, true );
		if ( is_wp_error( $user ) ) {
			if ( 'anar_factor_required' === $user->get_error_code() ) {
				$data = $user->get_error_data();
				return add_query_arg( 'redirect_to', rawurlencode( wp_validate_redirect( $saved['redirect'], '' ) ), $data['redirect'] );
			}
			$codes = array(
				'anar_registration_disabled' => 'registration_off',
				'anar_account_blocked'       => 'account_blocked',
			);

			return $this->error_url( $codes[ $user->get_error_code() ] ?? 'google_failed', $return );
		}

		return $this->users->redirect_url( $user, (string) $saved['redirect'] );
	}

	/**
	 * Callback URL to add in Google Cloud Console.
	 *
	 * @return string
	 */
	public function callback_url() {
		return GoogleClient::callback_url();
	}

	/**
	 * Login page URL carrying an error code.
	 *
	 * @param string $error  Key from error_messages().
	 * @param string $return Originating page.
	 * @return string
	 */
	private function error_url( $error, $return = '' ) {
		$return = $return ? $return : $this->fallback_return();

		return add_query_arg( self::ERROR_ARG, $error, wp_validate_redirect( $return, home_url( '/' ) ) );
	}

	/**
	 * Where to send users when the originating page is unknown.
	 *
	 * @return string
	 */
	private function fallback_return() {
		$panel_id = absint( $this->settings->get( 'panel_page_id', 0 ) );
		$panel    = $panel_id ? get_permalink( $panel_id ) : '';

		return $panel ? $panel : home_url( '/' );
	}

	/**
	 * Set state cookie.
	 *
	 * @param string $value   Value.
	 * @param int    $expires Expiration.
	 * @return void
	 */
	private function set_state_cookie( $value, $expires ) {
		setcookie(
			self::COOKIE,
			$value,
			array(
				'expires'  => $expires,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
}
