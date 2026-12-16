<?php
/**
 * Request fresh theme markup on the first frontend navigation after sign-in.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Frontend;

defined( 'ABSPATH' ) || exit;

final class PostLoginPage {
	private const QUERY_ARG = 'anar_signed_in';

	public static function url( $url ) {
		$target = wp_parse_url( $url );
		$home = wp_parse_url( home_url( '/' ) );
		if ( ! $target || empty( $home['host'] ) ) {
			return $url;
		}
		$scheme = $target['scheme'] ?? $home['scheme'];
		$default_port = 'https' === $scheme ? 443 : 80;
		$home_port = $home['port'] ?? $default_port;
		$port = isset( $target['host'] ) ? ( $target['port'] ?? $default_port ) : $home_port;
		if ( $scheme !== $home['scheme'] || 0 !== strcasecmp( $target['host'] ?? $home['host'], $home['host'] ) || $port !== $home_port ) {
			return $url;
		}
		$path = $target['path'] ?? '/';
		$admin = untrailingslashit( (string) wp_parse_url( admin_url(), PHP_URL_PATH ) );
		$login = wp_parse_url( site_url( 'wp-login.php' ), PHP_URL_PATH );
		if ( $path === $admin || 0 === strpos( $path, $admin . '/' ) || $path === $login ) {
			return $url;
		}

		// Avoid reusing a successfully prefetched or browser-cached guest document.
		return add_query_arg( self::QUERY_ARG, wp_generate_uuid4(), $url );
	}

	public static function prepare() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only cache hint, independent of session authentication.
		$marker = isset( $_GET[ self::QUERY_ARG ] ) && is_string( $_GET[ self::QUERY_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : '';
		if ( ! wp_is_uuid( $marker, 4 ) ) {
			return;
		}

		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'Anar post-login navigation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache integration.
		add_action( 'wp_head', array( self::class, 'clean_address' ) );
	}

	public static function clean_address() {
		wp_print_inline_script_tag(
			'(() => { const url = new URL(window.location.href); url.searchParams.delete(' . wp_json_encode( self::QUERY_ARG ) . '); window.history.replaceState(window.history.state, "", url); })();'
		);
	}
}
