<?php
/**
 * A server-rendered destination for failed sign-ins, independent of theme forms.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Frontend;

use Anar\Login\Auth\GoogleAuth;
use Anar\Login\Infrastructure\Settings;

defined( 'ABSPATH' ) || exit;

final class LoginFeedback {
	public static function register() {
		add_action( 'template_redirect', array( self::class, 'redirect' ), 0 );
		add_action( 'login_init', array( self::class, 'redirect' ), 0 );
		add_action( 'admin_post_nopriv_anar_login_feedback', array( self::class, 'render' ) );
		add_action( 'admin_post_anar_login_feedback', array( self::class, 'render' ) );
	}

	/** Only fixed local messages can be selected by the query string. */
	public static function code( $value ) {
		$code = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
		return isset( GoogleAuth::error_messages()[ $code ] ) ? $code : 'google_failed';
	}

	public static function url( $code, $return = '' ) {
		$destination = wp_validate_redirect( remove_query_arg( GoogleAuth::ERROR_ARG, $return ), '' );
		$login = admin_url( 'admin-post.php' );
		$core_login = site_url( 'wp-login.php', 'login' );
		parse_str( (string) wp_parse_url( $destination, PHP_URL_QUERY ), $query );
		$own_form = wp_parse_url( $destination, PHP_URL_PATH ) === wp_parse_url( $login, PHP_URL_PATH ) && in_array( $query['action'] ?? '', array( 'anar_login_feedback', 'anar_sign_in' ), true );
		if ( $own_form || wp_parse_url( $destination, PHP_URL_PATH ) === wp_parse_url( $core_login, PHP_URL_PATH ) ) {
			$destination = isset( $query['redirect_to'] ) && is_string( $query['redirect_to'] ) ? wp_validate_redirect( $query['redirect_to'], '' ) : '';
		}
		$args = array( 'action' => 'anar_login_feedback', GoogleAuth::ERROR_ARG => self::code( $code ) );
		if ( $destination ) {
			$args['redirect_to'] = $destination;
		}
		return add_query_arg( $args, $login );
	}

	/** Route callback errors directly to a form, before a cached homepage can hide them. */
	public static function handoff( $url ) {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		return array_key_exists( GoogleAuth::ERROR_ARG, $query ) ? self::url( $query[ GoogleAuth::ERROR_ARG ], $url ) : $url;
	}

	/** Support older callback URLs and native login URLs carrying an error flag. */
	public static function redirect() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing of a whitelisted error, with no authentication side effects.
		if ( is_user_logged_in() || ! isset( $_GET[ GoogleAuth::ERROR_ARG ] ) ) {
			return;
		}
		$parts = wp_parse_url( home_url( '/' ) );
		$origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		$path = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$target = self::handoff( $origin . '/' . ltrim( $path, '/' ) );
		nocache_headers();
		wp_safe_redirect( $target );
		exit;
	}

	/** Render a read-only public form without using a theme or a filtered login URL. */
	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A return destination for a read-only form, validated again by the login service.
		$redirect = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';
		self::render_page( $redirect );
	}

	/** Shared standalone Anar form for error recovery and required checkout sign-in. */
	public static function render_page( $redirect, $password_link = true ) {
		$form = ( new Shortcodes( new Settings() ) )->login( array( 'redirect' => $redirect, 'password_link' => $password_link ) );
		FormView::prepare_wordpress();
		wp_enqueue_style( 'anar-wp-login', ANAR_LOGIN_URL . 'assets/css/wp-login.css', array( 'anar-login' ), ANAR_LOGIN_VERSION );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php esc_html_e( 'Sign in', 'anar-toolkit' ); ?></title><?php wp_head(); ?></head>
		<body class="login anar-wp-login anar-wp-login-themed"><main id="login"><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the shared form renderer. ?></main><?php wp_footer(); ?></body>
		</html>
		<?php
		exit;
	}
}
