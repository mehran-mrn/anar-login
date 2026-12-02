<?php
/**
 * Login error query strings cannot select arbitrary text or markup.
 *
 * @package AnarLogin
 */

use Anar\Login\Auth\GoogleAuth;
use Anar\Login\Frontend\LoginFeedback;
use PHPUnit\Framework\TestCase;

final class LoginFeedbackTest extends TestCase {
	public function test_known_google_errors_retain_their_message_keys() {
		foreach ( array_keys( GoogleAuth::error_messages() ) as $code ) {
			$this->assertSame( $code, LoginFeedback::code( $code ) );
		}
	}

	public function test_unknown_and_malformed_queries_use_the_fixed_generic_error() {
		foreach ( array( '', '<script>alert(1)</script>', array( 'google_expired' ), null, true ) as $value ) {
			$this->assertSame( 'google_failed', LoginFeedback::code( $value ) );
		}
	}
}
