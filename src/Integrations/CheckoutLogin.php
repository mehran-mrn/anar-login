<?php
/**
 * Optional sign-in gate shared by classic and block checkout.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Integrations;

use Anar\Login\Frontend\LoginFeedback;
use Anar\Login\Infrastructure\Settings;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class CheckoutLogin {
	const RETURN_KEY = 'anar_checkout_return_until';

	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register() {
		if ( ! $this->settings->get( 'wc_require_login', 0 ) ) {
			return;
		}

		add_action( 'template_redirect', array( $this, 'redirect' ), 20 );
		add_action( 'admin_post_nopriv_anar_checkout_login', array( $this, 'render' ) );
		add_action( 'admin_post_anar_checkout_login', array( $this, 'render' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_filter( 'rest_pre_dispatch', array( $this, 'store_checkout' ), 10, 3 );
		add_filter( 'login_redirect', array( $this, 'return_to_checkout' ), 100, 3 );
		add_filter( 'anar_login_redirect_url', array( $this, 'return_to_checkout' ), 100 );
	}

	/** A dedicated form works even when native login replacement and popups are off. */
	public function url() {
		return add_query_arg( 'action', 'anar_checkout_login', admin_url( 'admin-post.php' ) );
	}

	public function redirect() {
		if ( is_admin() || wp_doing_ajax() || wp_is_json_request() || is_user_logged_in() || ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}

		nocache_headers();
		$this->remember_return();
		wp_safe_redirect( $this->url() );
		exit;
	}

	public function render() {
		// Always use the store's checkout URL, never a visitor-supplied return address.
		$checkout = wc_get_checkout_url();
		if ( is_user_logged_in() ) {
			nocache_headers();
			wp_safe_redirect( $checkout );
			exit;
		}

		$this->remember_return();
		LoginFeedback::render_page( $checkout );
	}

	/** Keep the checkout destination through a separate registration form, without URL tokens. */
	private function remember_return() {
		if ( WC()->session ) {
			WC()->session->set( self::RETURN_KEY, time() + 30 * MINUTE_IN_SECONDS );
		}
	}

	/** Consume a short-lived return intent only after successful authentication. */
	public function return_to_checkout( $url, $requested = '', $user = null ) {
		$session = WC()->session;
		if ( ! $session || ( ! is_user_logged_in() && ! $user instanceof WP_User ) ) {
			return $url;
		}

		$until = (int) $session->get( self::RETURN_KEY, 0 );
		if ( $until ) {
			$session->__unset( self::RETURN_KEY );
		}

		return $until > time() ? wc_get_checkout_url() : $url;
	}

	/** Reject direct classic checkout submissions before accounts or orders are created. */
	public function validate( $data, $errors ) {
		if ( ! is_user_logged_in() ) {
			$errors->add( 'anar_checkout_login_required', __( 'Please sign in before checking out.', 'anar-toolkit' ) );
		}
	}

	/** Reject direct Store API checkout submissions while preserving order-payment routes. */
	public function store_checkout( $result, $server, $request ) {
		if ( null !== $result || is_user_logged_in() || 'POST' !== $request->get_method() || ! preg_match( '#^/wc/store(?:/v[0-9]+)?/checkout/?$#', $request->get_route() ) ) {
			return $result;
		}

		return new WP_Error(
			'anar_checkout_login_required',
			__( 'Please sign in before checking out.', 'anar-toolkit' ),
			array( 'status' => 401, 'login_url' => $this->url() )
		);
	}
}
