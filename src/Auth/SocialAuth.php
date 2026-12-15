<?php
/**
 * Server-side OAuth authorization-code login with cookie-bound, single-use state.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Auth;

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Messaging\HttpClient;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class SocialAuth {
	private $settings;
	private $users;
	private $limiter;

	public function __construct( Settings $settings, UserService $users, RateLimiter $limiter ) {
		$this->settings = $settings;
		$this->users = $users;
		$this->limiter = $limiter;
	}

	public static function providers() {
		return array( 'facebook' => 'Facebook', 'github' => 'GitHub', 'microsoft' => 'Microsoft' );
	}

	public static function ready( $key, $settings ) {
		$c = $settings['social_accounts'][ $key ] ?? array();
		return isset( self::providers()[ $key ] ) && ! empty( $c['enabled'] ) && ! empty( $c['client_id'] ) && ! empty( $c['secret'] ) && ( 'facebook' !== $key || preg_match( '/^v[0-9]+\.[0-9]+$/D', $c['version'] ?? '' ) );
	}

	public static function callback_url( $key ) {
		return rest_url( 'anar-login/v1/social/' . $key . '/callback' );
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		foreach ( self::providers() as $key => $label ) {
			foreach ( array( 'start', 'callback' ) as $action ) {
				register_rest_route(
					'anar-login/v1',
					'/social/' . $key . '/' . $action,
					array(
						'methods' => 'GET',
						'permission_callback' => '__return_true',
						'args' => array_fill_keys( array( 'redirect', 'return', 'state', 'code', 'error' ), array( 'type' => 'string', 'default' => '' ) ),
						'callback' => function ( $request ) use ( $key, $action ) {
							nocache_headers();
							$url = 'start' === $action ? $this->start( $key, (string) $request['redirect'], (string) $request['return'] ) : $this->callback( $key, (string) $request['state'], (string) $request['code'], (string) $request['error'] );
							if ( is_wp_error( $url ) ) {
								return $url;
							}
							// Provider authorization origins are fixed in endpoints(), never user supplied.
							wp_redirect( \Anar\Login\Frontend\LoginFeedback::handoff( $url ), 302, 'Anar' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Allowlisted OAuth origin.
							exit;
						},
					)
				);
			}
		}
	}

	private function endpoints( $key ) {
		$c = $this->settings->get( 'social_accounts' )[ $key ] ?? array();
		$version = preg_match( '/^v[0-9]+\.[0-9]+$/D', $c['version'] ?? '' ) ? $c['version'] : 'v23.0';
		$providers = array(
			'facebook' => array( 'authorize' => 'https://www.facebook.com/' . $version . '/dialog/oauth', 'token' => 'https://graph.facebook.com/' . $version . '/oauth/access_token', 'profile' => 'https://graph.facebook.com/' . $version . '/me', 'scope' => 'public_profile' ),
			'github' => array( 'authorize' => 'https://github.com/login/oauth/authorize', 'token' => 'https://github.com/login/oauth/access_token', 'profile' => 'https://api.github.com/user', 'scope' => 'read:user' ),
			'microsoft' => array( 'authorize' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize', 'token' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token', 'profile' => 'https://graph.microsoft.com/v1.0/me', 'scope' => 'User.Read' ),
		);
		return $providers[ $key ];
	}

	public function start( $key, $redirect = '', $return = '' ) {
		if ( ! self::ready( $key, $this->settings->all() ) || ! is_ssl() ) {
			return new WP_Error( 'anar_social_disabled', __( 'This sign-in service is unavailable. Check its settings and use HTTPS.', 'anar-toolkit' ), array( 'status' => 503 ) );
		}
		$guard = $this->limiter->guard_google();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$state = bin2hex( random_bytes( 32 ) );
		$verifier = GoogleClient::verifier( $state );
		set_transient( 'anar_social_' . hash( 'sha256', $state ), array( 'provider' => $key, 'redirect' => wp_validate_redirect( $redirect, '' ), 'return' => wp_validate_redirect( remove_query_arg( GoogleAuth::ERROR_ARG, $return ), home_url( '/' ) ) ), 600 );
		$this->cookie( $key, $state, time() + 600 );
		$c = $this->settings->get( 'social_accounts' )[ $key ];
		$endpoints = $this->endpoints( $key );
		$params = array( 'client_id' => $c['client_id'], 'redirect_uri' => self::callback_url( $key ), 'response_type' => 'code', 'scope' => $endpoints['scope'], 'state' => $state );
		if ( 'facebook' !== $key ) {
			$params['code_challenge'] = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- OAuth PKCE base64url encoding.
			$params['code_challenge_method'] = 'S256';
		}
		return $endpoints['authorize'] . '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	}

	public function callback( $key, $state, $code, $error = '' ) {
		$cookie_name = 'anar_social_' . $key;
		$cookie = isset( $_COOKIE[ $cookie_name ] ) && is_string( $_COOKIE[ $cookie_name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ) : '';
		$saved = preg_match( '/^[a-f0-9]{64}$/D', $state ) ? get_transient( 'anar_social_' . hash( 'sha256', $state ) ) : false;
		$this->cookie( $key, '', time() - 3600 );
		$return = home_url( '/' );
		if ( ! $cookie || ! hash_equals( $state, $cookie ) || ! is_array( $saved ) || $key !== $saved['provider'] || ! $this->limiter->once( 'social_state', $state, 600 ) ) {
			return $this->failure( $return );
		}
		delete_transient( 'anar_social_' . hash( 'sha256', $state ) );
		$return = $saved['return'];
		if ( $error || ! $code || ! self::ready( $key, $this->settings->all() ) ) {
			return $this->failure( $return );
		}
		$profile = $this->profile( $key, $code, $saved['verifier'] ?? GoogleClient::verifier( $state ) );
		if ( is_wp_error( $profile ) ) {
			return $this->failure( $return );
		}
		$user = $this->users->login_social( $key, $profile );
		if ( is_wp_error( $user ) ) {
			if ( 'anar_factor_required' === $user->get_error_code() ) {
				return add_query_arg( 'redirect_to', rawurlencode( $saved['redirect'] ), $user->get_error_data()['redirect'] );
			}
			return $this->failure( $return );
		}
		return $this->users->redirect_url( $user, $saved['redirect'] );
	}

	public function profile( $key, $code, $verifier ) {
		$c = $this->settings->get( 'social_accounts' )[ $key ];
		$endpoints = $this->endpoints( $key );
		$body = array( 'client_id' => $c['client_id'], 'client_secret' => $c['secret'], 'code' => $code, 'redirect_uri' => self::callback_url( $key ), 'grant_type' => 'authorization_code' );
		if ( 'facebook' !== $key ) {
			$body['code_verifier'] = $verifier;
		}
		$http = new HttpClient();
		$token = $http->request( 'POST', $endpoints['token'], array( 'headers' => array( 'Accept' => 'application/json' ), 'body' => $body ) );
		if ( is_wp_error( $token ) || ! is_string( $token['json']['access_token'] ?? null ) || ! $token['json']['access_token'] ) {
			return new WP_Error( 'anar_social_token' );
		}
		$access = $token['json']['access_token'];
		$url = $endpoints['profile'];
		if ( 'facebook' === $key ) {
			$url = add_query_arg( array( 'fields' => 'id,name', 'appsecret_proof' => hash_hmac( 'sha256', $access, $c['secret'] ) ), $url );
		}
		$response = $http->request( 'GET', $url, array( 'headers' => array( 'Authorization' => 'Bearer ' . $access, 'Accept' => 'application/json' ) ) );
		if ( is_wp_error( $response ) || ! is_array( $response['json'] ) || empty( $response['json']['id'] ) || ! is_scalar( $response['json']['id'] ) ) {
			return new WP_Error( 'anar_social_profile' );
		}
		$data = $response['json'];
		// Provider IDs identify accounts. A returned email never links an existing account.
		return array( 'sub' => (string) $data['id'], 'name' => (string) ( $data['name'] ?? $data['displayName'] ?? $data['login'] ?? '' ) );
	}

	private function failure( $return ) {
		return add_query_arg( GoogleAuth::ERROR_ARG, 'social_failed', wp_validate_redirect( $return, home_url( '/' ) ) );
	}

	private function cookie( $key, $value, $expires ) {
		setcookie( 'anar_social_' . $key, $value, array( 'expires' => $expires, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
}
