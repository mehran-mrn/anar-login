<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- PHPUnit requires the Test.php suffix.
/**
 * Checkout sign-in cannot be bypassed by direct classic or Store API submissions.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Integrations;

use Anar\Login\Infrastructure\Settings;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/src/Autoloader.php';
\Anar\Login\Autoloader::register();

const MINUTE_IN_SECONDS = 60;

function WC() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Match WooCommerce's function in an isolated namespace.
	return $GLOBALS['anar_checkout_wc'];
}

function is_user_logged_in() {
	return $GLOBALS['anar_checkout_test']['logged_in'] ?? false;
}
function is_admin() {
	return $GLOBALS['anar_checkout_test']['admin'] ?? false;
}
function wp_doing_ajax() {
	return $GLOBALS['anar_checkout_test']['ajax'] ?? false;
}
function wp_is_json_request() {
	return $GLOBALS['anar_checkout_test']['json'] ?? false;
}
function is_checkout() {
	return $GLOBALS['anar_checkout_test']['checkout'] ?? true;
}
function is_wc_endpoint_url() {
	return $GLOBALS['anar_checkout_test']['endpoint'] ?? false;
}
function nocache_headers() {
	$GLOBALS['anar_checkout_test']['no_cache'] = true;
}
function wp_safe_redirect( $url ) {
	$GLOBALS['anar_checkout_test']['redirect'] = $url;
	throw new \RuntimeException( 'Redirect captured before exit.' );
}
function add_query_arg( $key, $value, $url ) {
	return $url . '?' . rawurlencode( $key ) . '=' . rawurlencode( $value );
}
function wc_get_checkout_url() {
	return 'https://example.test/checkout/';
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['anar_checkout_test']['hooks'][ $hook ] = array( $callback, $priority, $args );
}
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	add_action( $hook, $callback, $priority, $args );
}

final class CheckoutLoginTest extends TestCase {
	private $original;
	private $gate;

	protected function setUp(): void {
		$this->original = $GLOBALS['anar_test_options'] ?? array();
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array();
		$GLOBALS['anar_checkout_test'] = array();
		$GLOBALS['anar_checkout_wc'] = (object) array(
			'session' => new class() {
				public $data = array();
				public function set( $key, $value ) {
					$this->data[ $key ] = $value;
				}
				public function get( $key, $default = null ) {
					return $this->data[ $key ] ?? $default;
				}
				public function __unset( $key ) {
					unset( $this->data[ $key ] );
				}
			},
		);
		$this->gate = new CheckoutLogin( new Settings() );
	}

	protected function tearDown(): void {
		$GLOBALS['anar_test_options'] = $this->original;
		unset( $GLOBALS['anar_checkout_test'] );
		unset( $GLOBALS['anar_checkout_wc'] );
	}

	public function test_opt_in_is_off_by_default_and_preserved_when_woocommerce_is_unavailable() {
		$settings = new Settings();
		$this->assertSame( 0, $settings->get( 'wc_require_login' ) );
		$this->gate->register();
		$this->assertEmpty( $GLOBALS['anar_checkout_test'] );

		$saved = $settings->sanitize( array( 'wc_present' => 1, 'wc_require_login' => '1' ) );
		$this->assertSame( 1, $saved['wc_require_login'] );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = $saved;
		$this->assertSame( 1, $settings->sanitize( array() )['wc_require_login'] );
		$this->assertSame( 0, $settings->sanitize( array( 'wc_present' => 1 ) )['wc_require_login'] );
	}

	public function test_enabled_gate_registers_independently_of_reminders_popups_and_native_replacement() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'wc_require_login' => 1, 'wc_checkout_login' => 0, 'replace_wp_login' => 0, 'popup_enabled' => 0 );
		$this->gate->register();
		foreach ( array( 'template_redirect', 'admin_post_nopriv_anar_checkout_login', 'admin_post_anar_checkout_login', 'woocommerce_after_checkout_validation', 'rest_pre_dispatch' ) as $hook ) {
			$this->assertArrayHasKey( $hook, $GLOBALS['anar_checkout_test']['hooks'] );
		}
	}

	public function test_guest_is_redirected_before_checkout_with_uncacheable_response() {
		try {
			$this->gate->redirect();
			$this->fail( 'Guest reached checkout.' );
		} catch ( \RuntimeException $exception ) {
			$this->assertTrue( $GLOBALS['anar_checkout_test']['no_cache'] );
			$this->assertGreaterThan( time(), WC()->session->get( CheckoutLogin::RETURN_KEY ) );
			$this->assertSame( 'https://example.test/wp-admin/admin-post.php?action=anar_checkout_login', $GLOBALS['anar_checkout_test']['redirect'] );
		}
	}

	public function test_signed_in_customers_endpoints_and_non_page_requests_are_not_redirected() {
		foreach ( array( 'logged_in', 'endpoint', 'admin', 'ajax', 'json', 'checkout' ) as $flag ) {
			$GLOBALS['anar_checkout_test'] = array( $flag => 'checkout' !== $flag );
			$this->gate->redirect();
			$this->assertArrayNotHasKey( 'redirect', $GLOBALS['anar_checkout_test'], $flag );
		}
	}

	public function test_signed_in_visitors_to_the_form_return_to_the_store_checkout() {
		$GLOBALS['anar_checkout_test']['logged_in'] = true;
		try {
			$this->gate->render();
			$this->fail( 'The customer did not return to checkout.' );
		} catch ( \RuntimeException $exception ) {
			$this->assertSame( wc_get_checkout_url(), $GLOBALS['anar_checkout_test']['redirect'] );
		}
	}

	public function test_separate_registration_returns_to_checkout_once_and_retains_the_cart() {
		$session = WC()->session;
		$session->set( 'cart', array( 'synthetic-cart-item' => array( 'quantity' => 2 ) ) );
		$cart = $session->get( 'cart' );
		$session->set( CheckoutLogin::RETURN_KEY, time() + 1800 );
		$url = 'https://example.test/registration-complete/';
		$this->assertSame( $url, $this->gate->return_to_checkout( $url ) );
		$this->assertNotNull( $session->get( CheckoutLogin::RETURN_KEY ) );
		$GLOBALS['anar_checkout_test']['logged_in'] = true;
		$this->assertSame( wc_get_checkout_url(), $this->gate->return_to_checkout( $url ) );
		$this->assertSame( $cart, $session->get( 'cart' ) );
		$this->assertNull( $session->get( CheckoutLogin::RETURN_KEY ) );
		$this->assertSame( $url, $this->gate->return_to_checkout( $url ) );
	}

	public function test_expired_checkout_intent_and_missing_sessions_leave_other_logins_unchanged() {
		$GLOBALS['anar_checkout_test']['logged_in'] = true;
		WC()->session->set( CheckoutLogin::RETURN_KEY, time() - 1 );
		$url = 'https://example.test/my-account/';
		$this->assertSame( $url, $this->gate->return_to_checkout( $url ) );
		$this->assertNull( WC()->session->get( CheckoutLogin::RETURN_KEY ) );
		WC()->session = null;
		$this->assertSame( $url, $this->gate->return_to_checkout( $url ) );
	}

	public function test_classic_checkout_rejects_guest_even_when_createaccount_is_submitted() {
		$errors = new class() {
			public $codes = array();
			public function add( $code, $message ) {
				$this->codes[] = $code;
			}
		};
		$this->gate->validate( array( 'createaccount' => true ), $errors );
		$this->assertSame( array( 'anar_checkout_login_required' ), $errors->codes );
		$errors->codes = array();
		$GLOBALS['anar_checkout_test']['logged_in'] = true;
		$this->gate->validate( array(), $errors );
		$this->assertSame( array(), $errors->codes );
	}

	private function request( $method, $route ) {
		return new class( $method, $route ) {
			private $method;
			private $route;
			public function __construct( $method, $route ) {
				$this->method = $method;
				$this->route = $route;
			}
			public function get_method() {
				return $this->method;
			}
			public function get_route() {
				return $this->route;
			}
		};
	}

	public function test_store_api_cannot_place_guest_orders_with_or_without_a_version_prefix() {
		foreach ( array( '/wc/store/v1/checkout', '/wc/store/v1/checkout/', '/wc/store/checkout' ) as $route ) {
			$error = $this->gate->store_checkout( null, null, $this->request( 'POST', $route ) );
			$this->assertSame( 'anar_checkout_login_required', $error->get_error_code() );
			$this->assertSame( 401, $error->get_error_data()['status'] );
			$this->assertSame( $this->gate->url(), $error->get_error_data()['login_url'] );
		}
	}

	public function test_store_api_preserves_order_payment_other_routes_prior_errors_and_signed_in_requests() {
		foreach ( array( array( 'POST', '/wc/store/v1/checkout/123' ), array( 'POST', '/wc/store/v1/cart/add-item' ), array( 'GET', '/wc/store/v1/checkout' ), array( 'OPTIONS', '/wc/store/v1/checkout' ) ) as $case ) {
			$this->assertNull( $this->gate->store_checkout( null, null, $this->request( $case[0], $case[1] ) ) );
		}
		$request = $this->request( 'POST', '/wc/store/v1/checkout' );
		$prior = new \WP_Error( 'existing_error', 'Existing error' );
		$this->assertSame( $prior, $this->gate->store_checkout( $prior, null, $request ) );
		$GLOBALS['anar_checkout_test']['logged_in'] = true;
		$this->assertNull( $this->gate->store_checkout( null, null, $request ) );
	}
}
