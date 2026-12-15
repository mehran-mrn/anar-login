<?php
/**
 * Authenticated storage for reversible provider and OAuth credentials.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Infrastructure;

use Anar\Login\Auth\CredentialService;

defined( 'ABSPATH' ) || exit;

final class Secrets {
	const PREFIX = 'anar:v1:';

	public static function seal( $value, $path ) {
		$cipher = new CredentialService( ':settings:' . $path );
		return self::PREFIX . $cipher->encrypt( $value );
	}

	public static function open( $value, $path ) {
		if ( ! is_string( $value ) || 0 !== strpos( $value, self::PREFIX ) ) {
			return false;
		}
		$cipher = new CredentialService( ':settings:' . $path );
		return $cipher->decrypt( substr( $value, strlen( self::PREFIX ) ) );
	}

	private static function fields( $values ) {
		yield array( 'google_secret' );
		foreach ( (array) ( $values['social_accounts'] ?? array() ) as $id => $account ) {
			if ( is_array( $account ) ) {
				yield array( 'social_accounts', $id, 'secret' );
			}
		}
		$extra = ( new Settings() )->secret_fields();
		foreach ( $values as $key => $provider ) {
			if ( 0 !== strpos( $key, 'provider_' ) || ! is_array( $provider ) ) {
				continue;
			}
			foreach ( $provider as $field => $value ) {
				if ( Settings::is_secret_field( $field ) || in_array( $field, $extra, true ) ) {
					yield array( $key, $field );
				}
			}
		}
	}

	/** Migrate without overwriting concurrent changes or running form sanitizers. */
	public static function migrate() {
		$stored = get_option( Settings::OPTION_KEY );
		if ( ! is_array( $stored ) || ! CredentialService::available() ) {
			return;
		}
		$next = self::protect( $stored, $stored );
		if ( $stored !== $next ) {
			AtomicOptions::replace( Settings::OPTION_KEY, $stored, $next );
		}
	}

	public static function needs_attention() {
		if ( ! CredentialService::available() ) {
			return true;
		}
		$stored = (array) get_option( Settings::OPTION_KEY );
		foreach ( self::fields( $stored ) as $parts ) {
			$value = $stored;
			foreach ( $parts as $part ) {
				$value = $value[ $part ] ?? '';
			}
			if ( '' !== $value && false === self::open( $value, implode( '/', $parts ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function read( $values ) {
		// Settings::get() can read the same option many times during one render.
		static $raw = null, $plain = array();
		if ( ! is_array( $values ) ) {
			return array();
		}
		if ( $values === $raw ) {
			return $plain;
		}
		$raw = $values;
		$plain = self::transform( $values );
		return $plain;
	}

	public static function protect( $values, $old ) {
		if ( ! is_array( $values ) ) {
			return $values;
		}
		try {
			return self::transform( $values, (array) $old );
		} catch ( \Exception $error ) {
			// Reject the entire save instead of falling back to cleartext.
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( Settings::OPTION_KEY, 'anar_crypto', __( 'Credentials could not be encrypted. Check OpenSSL support. Settings were not saved.', 'anar-toolkit' ) );
			}
			return $old;
		}
	}

	private static function transform( $values, $old = null ) {
		foreach ( self::fields( $values ) as $parts ) {
			$path = implode( '/', $parts );
			$field = array_pop( $parts );
			$group = &$values;
			$previous = $old;
			foreach ( $parts as $part ) {
				$group = &$group[ $part ];
				$previous = $previous[ $part ] ?? array();
			}
			$value = $group[ $field ] ?? '';
			$stored = $previous[ $field ] ?? '';
			if ( null === $old ) {
				if ( is_string( $value ) && 0 === strpos( $value, self::PREFIX ) ) {
					$group[ $field ] = (string) self::open( $value, $path );
				}
			} elseif ( is_string( $stored ) && 0 === strpos( $stored, self::PREFIX )
				&& ( $value === $stored || '' === $value || self::open( $stored, $path ) === $value ) ) {
				// Keep unreadable envelopes recoverable after a salt change.
				$group[ $field ] = $stored;
			} elseif ( is_string( $value ) && '' !== $value && false === self::open( $value, $path ) ) {
				// Raw option restores can already contain a valid envelope.
				$group[ $field ] = self::seal( $value, $path );
			}
			unset( $group );
		}
		return $values;
	}
}
