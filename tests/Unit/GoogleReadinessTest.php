<?php
/**
 * The Google button is offered only when it can complete a sign-in.
 *
 * @package AnarLogin
 */

use Anar\Login\Infrastructure\Settings;
use PHPUnit\Framework\TestCase;

final class GoogleReadinessTest extends TestCase {
	private $original;

	protected function setUp(): void {
		$this->original = $GLOBALS['anar_test_options'] ?? array();
	}

	protected function tearDown(): void {
		$GLOBALS['anar_test_options'] = $this->original;
	}

	public function test_configuration_needs_both_client_id_and_secret() {
		$this->assertFalse( Settings::google_configured( array() ) );
		$this->assertFalse( Settings::google_configured( array( 'google_client_id' => 'ID', 'google_secret' => '' ) ) );
		$this->assertFalse( Settings::google_configured( array( 'google_client_id' => '  ', 'google_secret' => 'SECRET' ) ) );
		$this->assertTrue( Settings::google_configured( array( 'google_client_id' => 'ID', 'google_secret' => 'SECRET' ) ) );
	}

	public function test_enabled_but_incomplete_google_is_not_offered() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'google_enabled' => 1, 'google_client_id' => 'ID', 'google_secret' => '' );
		$this->assertFalse( ( new Settings() )->google_ready() );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ]['google_secret'] = 'SECRET';
		$this->assertTrue( ( new Settings() )->google_ready() );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ]['google_enabled'] = 0;
		$this->assertFalse( ( new Settings() )->google_ready() );
	}

	public function test_google_can_be_the_only_saved_method_without_reintroducing_sms() {
		$settings = new Settings();
		$saved = $settings->sanitize( array( 'login_methods_present' => 1, 'google_enabled' => 1, 'google_client_id' => 'ID', 'google_secret' => 'SECRET' ) );
		$this->assertSame( array(), $saved['login_methods'] );
		$this->assertSame( 'none', $saved['identity_mode'] );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = $saved;
		$this->assertSame( array(), $settings->get( 'login_methods' ) );
		$this->assertTrue( $settings->google_ready() );
		$saved = $settings->sanitize( array( 'login_methods_present' => 1, 'google_enabled' => 1, 'google_client_id' => 'ID', 'google_secret' => '' ) );
		$this->assertSame( 'SECRET', $saved['google_secret'] );
		$this->assertSame( array(), $saved['login_methods'] );
	}

	public function test_disabling_the_last_method_preserves_the_working_google_settings() {
		$current = array( 'login_methods' => array(), 'google_enabled' => 1, 'google_client_id' => 'ID', 'google_secret' => 'SECRET' );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = $current;
		foreach ( array( array(), array( 'google_enabled' => 1, 'google_client_id' => '' ), array( 'login_methods' => 'email' ) ) as $input ) {
			$saved = ( new Settings() )->sanitize( array_merge( array( 'login_methods_present' => 1 ), $input ) );
			foreach ( $current as $key => $value ) {
				$this->assertSame( $value, $saved[ $key ], $key );
			}
		}
	}

	public function test_incomplete_google_alone_cannot_replace_existing_code_methods() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'login_methods' => array( 'email' ) );
		$saved = ( new Settings() )->sanitize( array( 'login_methods_present' => 1, 'google_enabled' => 1, 'google_client_id' => 'ID' ) );
		$this->assertSame( array( 'email' ), $saved['login_methods'] );
		$this->assertSame( 0, $saved['google_enabled'] );
	}
}
