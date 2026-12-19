<?php
/**
 * Compatibility and safety boundaries for sign-in customization and billing.
 *
 * @package AnarLogin
 */

use Anar\Login\Admin\LoginSetup;
use Anar\Login\Frontend\FormStyle;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\Support\BillingPhones;
use PHPUnit\Framework\TestCase;

final class BillingDesignTest extends TestCase {
	public function test_billing_spellings_agree_with_the_lookup_pattern() {
		$phone = '+989121234567';
		$pattern = '/' . BillingPhones::pattern( $phone ) . '/u';
		foreach ( array( '۰۹۱۲ ۱۲۳ ۴۵۶۷', '٠٩١٢١٢٣٤٥٦٧', '0098 (912) 123-4567', '989121234567', '9121234567', $phone ) as $raw ) {
			$this->assertSame( $phone, BillingPhones::normalize( $raw ) );
			$this->assertMatchesRegularExpression( $pattern, $raw );
		}
		foreach ( array( '091212345678', 'test@example.org', '', '09121234568', '009891212345670' ) as $raw ) {
			$this->assertDoesNotMatchRegularExpression( $pattern, $raw );
		}
		$this->assertSame( '', BillingPhones::normalize( array() ) );
		$this->assertSame( '', BillingPhones::normalize( 'test@example.org' ) );
		$this->assertMatchesRegularExpression( '/' . BillingPhones::pattern( '+447700900111' ) . '/u', '0044 7700 900111' );
		$this->assertNotSame( BillingPhones::fingerprint( $phone ), BillingPhones::fingerprint( '+989121234568' ) );
	}

	public function test_legacy_defaults_and_preview_boundaries() {
		$defaults = ( new Settings() )->defaults();
		$this->assertSame( 'default', $defaults['form_font'] );
		$this->assertSame( '', $defaults['form_width'] );
		$this->assertSame( '', $defaults['form_title'] );
		$draft = array(
			'form_family' => 'font";}body{display:none',
			'form_font' => 'custom',
			'form_padding' => '0',
			'form_width' => '9999',
			'form_size' => '-5',
			'form_weight' => 'x',
			'form_title' => '<b>Welcome</b>',
			'allow_registration' => '1',
		);
		$safe = LoginSetup::design( $draft );
		$this->assertSame( FormStyle::design( $draft ), $safe );
		$this->assertSame( '', $safe['form_family'] );
		$this->assertSame( 760, $safe['form_width'] );
		$this->assertSame( 12, $safe['form_size'] );
		$this->assertSame( 0, $safe['form_padding'] );
		$this->assertSame( '', $safe['form_weight'] );
		$this->assertSame( 'Welcome', $safe['form_title'] );
		$this->assertArrayNotHasKey( 'allow_registration', $safe );
	}
}
