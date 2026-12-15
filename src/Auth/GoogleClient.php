<?php
/**
 * Shared Google OAuth transport. Never creates accounts or WordPress sessions.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Auth;

use Anar\Login\Infrastructure\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class GoogleClient {
	public static function callback_url() {
		return rest_url( 'anar-login/v1/google/callback' );
	}

	/** Derive PKCE from the random state so the verifier never enters a transient. */
	public static function verifier( $state = '' ) {
		if ( '' === $state ) {
			return self::base64url( random_bytes( 48 ) );
		}
		return self::base64url( hash_hmac( 'sha384', 'anar-pkce-v1|' . $state, wp_salt( 'secure_auth' ), true ) );
	}

	public static function authorization_url( array $settings, $state, $verifier ) {
		return add_query_arg(
			array(
				'client_id'             => rawurlencode( $settings['google_client_id'] ),
				'redirect_uri'          => rawurlencode( self::callback_url() ),
				'response_type'         => 'code',
				'scope'                 => rawurlencode( 'openid email profile' ),
				'state'                 => $state,
				'code_challenge'        => self::base64url( hash( 'sha256', $verifier, true ) ),
				'code_challenge_method' => 'S256',
				'prompt'                => 'select_account',
			),
			'https://accounts.google.com/o/oauth2/v2/auth'
		);
	}

	/** Exchange a single-use code and validate the verified Google identity. */
	public static function profile( array $settings, $code, $verifier ) {
		if ( ! Settings::google_configured( $settings ) || '' === $code ) {
			return new WP_Error( 'configuration' );
		}
		$token = wp_safe_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'timeout' => 15,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $settings['google_client_id'],
					'client_secret' => $settings['google_secret'],
					'redirect_uri'  => self::callback_url(),
					'grant_type'    => 'authorization_code',
					'code_verifier' => $verifier,
				),
			)
		);
		if ( is_wp_error( $token ) ) {
			return new WP_Error( 'network' );
		}
		$body = json_decode( wp_remote_retrieve_body( $token ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $token ) || ! is_array( $body ) || empty( $body['access_token'] ) || ! is_string( $body['access_token'] ) ) {
			$known = array( 'invalid_client' => 'client', 'redirect_uri_mismatch' => 'redirect', 'invalid_grant' => 'grant' );
			$reason = is_array( $body ) && is_string( $body['error'] ?? null ) ? ( $known[ $body['error'] ] ?? 'token' ) : 'token';
			return new WP_Error( $reason );
		}
		$profile = wp_safe_remote_get(
			'https://openidconnect.googleapis.com/v1/userinfo',
			array( 'timeout' => 15, 'headers' => array( 'Authorization' => 'Bearer ' . $body['access_token'] ) )
		);
		if ( is_wp_error( $profile ) ) {
			return new WP_Error( 'network' );
		}
		if ( 200 !== wp_remote_retrieve_response_code( $profile ) ) {
			return new WP_Error( 'profile' );
		}
		$data = json_decode( wp_remote_retrieve_body( $profile ), true );
		if ( ! is_array( $data ) || true !== ( $data['email_verified'] ?? false ) ) {
			return new WP_Error( 'unverified' );
		}
		if ( empty( $data['sub'] ) || ! is_string( $data['sub'] ) || ! is_string( $data['email'] ?? null ) || ! is_email( $data['email'] ) ) {
			return new WP_Error( 'profile' );
		}
		return $data;
	}

	private static function base64url( $bytes ) {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE encoding.
	}
}
