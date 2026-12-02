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
}
