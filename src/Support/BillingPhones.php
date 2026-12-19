<?php
/**
 * Billing data may block duplicate registration but never authorizes a session.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Support;

defined( 'ABSPATH' ) || exit;

final class BillingPhones {
	const PENDING = '_anar_pending_billing';

	public static function normalize( $raw ) {
		if ( ! is_string( $raw ) || '' === $raw || false !== strpos( $raw, '@' ) ) {
			return '';
		}
		$value = Identity::normalize( $raw );
		return is_wp_error( $value ) ? '' : $value['identity'];
	}

	/** Match all supported digit sets and separators without loading the entire store into PHP. */
	public static function pattern( $phone ) {
		$iran = 0 === strpos( $phone, '+98' );
		$digits = substr( $phone, $iran ? 3 : 1 );
		if ( ! preg_match( '/^[0-9]{7,15}$/D', $digits ) ) {
			return '^$';
		}
		$gap = '[[:space:]().-]*';
		$zero = '(0|۰|٠)' . $gap;
		$prefix = '([+]' . $gap . '|' . $zero . $zero . ')';
		if ( $iran ) {
			$prefix = '(' . $zero . '|' . $prefix . '?(9|۹|٩)' . $gap . '(8|۸|٨)' . $gap . ')?';
		}
		$pattern = '^' . $gap . $prefix;
		$sets = array( '(0|۰|٠)', '(1|۱|١)', '(2|۲|٢)', '(3|۳|٣)', '(4|۴|٤)', '(5|۵|٥)', '(6|۶|٦)', '(7|۷|٧)', '(8|۸|٨)', '(9|۹|٩)' );
		foreach ( str_split( $digits ) as $digit ) {
			$pattern .= $sets[ $digit ] . $gap;
		}
		return $pattern . '$';
	}

	public static function matches( $phone, $exclude = 0 ) {
		global $wpdb;
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM %i WHERE meta_key = 'billing_phone' AND user_id <> %d AND meta_value REGEXP %s LIMIT 2",
				$wpdb->usermeta,
				$exclude,
				self::pattern( $phone )
			)
		);
		return $wpdb->last_error ? null : array_map( 'intval', $ids );
	}

	public static function guard( $phone ) {
		$ids = self::matches( $phone );
		if ( array() === $ids ) {
			return true;
		}
		if ( null === $ids || count( $ids ) > 1 || is_multisite() ) {
			return new \WP_Error( 'anar_phone_review', __( 'This number needs review. Contact the store before registering.', 'anar-toolkit' ), array( 'status' => 409 ) );
		}
		return new \WP_Error( 'anar_billing_match', __( 'Sign in to your existing account with your password, then verify the mobile number in account security. Contact the store if you need help.', 'anar-toolkit' ), array( 'status' => 409 ) );
	}

	public static function fingerprint( $phone ) {
		return $phone ? hash_hmac( 'sha256', $phone, wp_salt( 'auth' ) ) : '';
	}

	public static function suggestion( $id ) {
		$phone = self::normalize( get_user_meta( $id, 'billing_phone', true ) );
		if ( ! $phone || ! hash_equals( self::fingerprint( $phone ), (string) get_user_meta( $id, self::PENDING, true ) ) ) {
			return '';
		}
		return array() === self::matches( $phone, $id ) && PhoneDirectory::available( $phone, $id ) ? $phone : '';
	}
}
