<?php
/**
 * Registration and preview tests.
 *
 * @package AnarLogin
 */

use Anar\Login\Admin\LoginSetup;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\RegistrationFields;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/src/Autoloader.php';
\Anar\Login\Autoloader::register();

final class StudioTest extends TestCase {
	public function test_only_known_fields_and_modes_survive() {
		$draft = array( 'role' => 'required', 'company' => array(), 'last_name' => 'off', 'city' => 'optional', 'first_name' => 'required' );
		$this->assertSame( array( 'first_name' => 'required', 'city' => 'optional' ), RegistrationFields::clean( $draft ) );
	}

	public function test_required_optional_and_hidden_values() {
		$request = new class() {
			public $data = array();
			public function get_param( $key ) {
				return $this->data[ $key ] ?? null;
			}
		};
		$fields = array( 'city' => 'required', 'company' => 'optional' );
		$this->assertTrue( is_wp_error( RegistrationFields::validate( $fields, $request ) ) );
		$request->data = array( 'city' => 'تهران', 'first_name' => 'Hidden' );
		$this->assertSame( array( 'city' => 'تهران' ), RegistrationFields::validate( $fields, $request ) );
		$request->data['company'] = str_repeat( 'a', 61 );
		$this->assertTrue( is_wp_error( RegistrationFields::validate( $fields, $request ) ) );
	}

	public function test_preview_accepts_all_presets_and_only_design_values() {
		foreach ( Settings::FORM_PRESETS as $preset ) {
			$this->assertSame( array( 'form_preset' => $preset ), LoginSetup::design( array( 'form_preset' => $preset, 'allow_registration' => '1' ) ) );
		}
		$this->assertSame( array( 'brand_color' => '#225588', 'form_radius' => 48, 'form_border_width' => 0 ), LoginSetup::design( array( 'brand_color' => '#225588', 'form_radius' => '100', 'form_border_width' => '-1', 'form_logo' => array(), 'form_preset' => 'unknown', 'form_background' => 'invalid' ) ) );
	}
}
