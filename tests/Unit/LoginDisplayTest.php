<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- PHPUnit requires the Test.php suffix.
/**
 * Sign-in button destinations and backward compatibility.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Frontend;

use Anar\Login\Infrastructure\Settings;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/src/Infrastructure/Settings.php';
require_once dirname( __DIR__, 2 ) . '/src/Frontend/Shortcodes.php';
require_once dirname( __DIR__, 2 ) . '/src/Frontend/Popup.php';

function is_user_logged_in() {
	return ! empty( $GLOBALS['anar_display_logged_in'] );
}

function shortcode_atts( $defaults, $args ) {
	return array_merge( $defaults, $args );
}

function wp_login_url() {
	return 'https://example.test/wp-login.php';
}

final class LoginDisplayTest extends TestCase {
	private $options;

	protected function setUp(): void {
		$this->options = $GLOBALS['anar_test_options'] ?? array();
	}

	protected function tearDown(): void {
		$GLOBALS['anar_test_options'] = $this->options;
		unset( $GLOBALS['anar_display_logged_in'] );
	}

	public function test_button_destinations_and_repeat_sanitization() {
		$settings = new Settings();
		$button = new Popup( $settings, new Shortcodes( $settings ) );
		$cases = array(
			'default' => 'https://example.test/wp-login.php',
			'popup'   => '#anar-login',
			'page'    => 'https://example.test/wp-admin/admin-post.php?action=anar_sign_in',
		);
		foreach ( $cases as $mode => $url ) {
			$saved = $settings->sanitize( array( 'login_display' => $mode ) );
			$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = $settings->sanitize( $saved );
			$this->assertStringContainsString( 'href="' . $url . '"', $button->button() );
		}
		$this->assertStringNotContainsString( 'target="_blank"', $button->button() );
		$GLOBALS['anar_display_logged_in'] = true;
		$this->assertStringNotContainsString( 'target="_blank"', $button->button() );
		$this->assertStringContainsString( 'profile.php', $button->button() );
	}

	public function test_existing_popup_selection_remains_active() {
		$settings = new Settings();
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'popup_enabled' => 1 );
		$button = new Popup( $settings, new Shortcodes( $settings ) );
		$this->assertStringContainsString( 'href="#anar-login"', $button->button() );
		$this->assertSame( 0, $settings->get( 'login_page_enabled' ) );
	}
}
