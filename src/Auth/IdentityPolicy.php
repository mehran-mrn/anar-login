<?php
/**
 * Optional server-side country, phone and email restrictions.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Auth;

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Support\Identity;
use WP_Error;
defined( 'ABSPATH' ) || exit;
final class IdentityPolicy {
	public static function check( $identity, Settings $settings ) {
		$blocked = false;
		if ( 'email' === $identity['channel'] ) {
			$domain = strtolower( substr( strrchr( $identity['identity'], '@' ), 1 ) );
			foreach ( preg_split( '/[\s,;]+/', strtolower( $settings->get( 'blocked_email_domains', '' ) ), -1, PREG_SPLIT_NO_EMPTY ) as $entry ) {
				$entry = ltrim( $entry, '@' );
				$blocked = $blocked || $domain === $entry || substr( $domain, -strlen( '.' . $entry ) ) === '.' . $entry;
			}
		} else {
			$prefixes = preg_split( '/[\s,;]+/', Identity::latin_digits( $settings->get( 'allowed_phone_prefixes', '' ) ), -1, PREG_SPLIT_NO_EMPTY );
			$allowed = ! $prefixes;
			foreach ( $prefixes as $prefix ) {
				$allowed = $allowed || ( preg_match( '/^\+[1-9][0-9]{0,5}$/D', $prefix ) && 0 === strpos( $identity['identity'], $prefix ) );
			}
			$blocked = ! $allowed;
			foreach ( preg_split( '/[\r\n,;]+/', $settings->get( 'blocked_phones', '' ), -1, PREG_SPLIT_NO_EMPTY ) as $number ) {
				$normalized = Identity::normalize( $number );
				$blocked = $blocked || ( ! is_wp_error( $normalized ) && $identity['identity'] === $normalized['identity'] );
			}
		}
		return $blocked ? new WP_Error( 'anar_identity_restricted', __( 'Verification is unavailable for these details. Please contact the site administrator.', 'anar-toolkit' ), array( 'status' => 403 ) ) : true;
	}
}
