<?php
/**
 * International identity, transport and capability regression tests. No real messages.
 *
 * @package AnarLogin
 */

use PHPUnit\Framework\TestCase;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\Messaging\HttpClient;
use Anar\Login\Messaging\ProviderRegistry;
use Anar\Login\Messaging\Providers\InternationalSms;
use Anar\Login\Messaging\Providers\Messenger;
use Anar\Login\Messaging\Providers\LibraryProvider;
use Anar\Login\Support\Identity;
use Anar\Login\Support\PhoneDirectory;
use Anar\Login\Auth\IdentityPolicy;
use Anar\Login\Auth\SocialAuth;
use Anar\Login\Frontend\FormStyle;

require_once dirname( __DIR__, 2 ) . '/src/Autoloader.php';
\Anar\Login\Autoloader::register();

final class InternationalTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['anar_test_options'] = array();
		$GLOBALS['anar_test_http_requests'] = array();
	}
	protected function tearDown(): void {
		unset( $GLOBALS['anar_test_options'], $GLOBALS['anar_test_http_requests'], $GLOBALS['anar_test_http_response'] );
	}

	public function phones() {
		return array( array( '+1 (415) 555-2671', '+14155552671' ), array( '0044 7700 900123', '+447700900123' ), array( '+۹۰۵۳۲۱۲۳۴۵۶۷', '+905321234567' ) );
	}
	/** @dataProvider phones */
	public function test_international_phone_canonicalization_never_adds_an_iranian_prefix( $input, $expected ) {
		$this->assertSame( $expected, Identity::normalize( $input )['identity'] );
		$this->assertSame( $expected, Identity::local_phone( $expected ) );
		$this->assertSame( array( $expected, '00' . substr( $expected, 1 ) ), PhoneDirectory::spellings( $expected ) );
	}

	public function test_malformed_numbers_cannot_normalize_into_someone_elses_phone() {
		foreach ( array( '+1+4155552671', 'abc+14155552671', '+0123456789', '+1234567890123456', '+989123' ) as $phone ) {
			$this->assertInstanceOf( WP_Error::class, Identity::normalize( $phone ) );
		}
	}

	public function test_country_and_blocklists_apply_on_the_server() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'allowed_phone_prefixes' => '+98,+90', 'blocked_phones' => '+905321234567', 'blocked_email_domains' => 'example.com' );
		$settings = new Settings();
		$this->assertTrue( IdentityPolicy::check( Identity::normalize( '09121234567' ), $settings ) );
		foreach ( array( '+14155552671', '+905321234567', 'user@sub.example.com', 'user@example.com' ) as $value ) {
			$this->assertInstanceOf( WP_Error::class, IdentityPolicy::check( Identity::normalize( $value ), $settings ) );
		}
		$this->assertTrue( IdentityPolicy::check( Identity::normalize( 'user@myexample.com' ), $settings ) );
	}

	public function test_catalog_does_not_load_or_construct_any_bundled_transport() {
		$before = get_included_files();
		$registry = new ProviderRegistry( new Settings() );
		$this->assertGreaterThanOrEqual( 180, count( $registry->all() ) );
		$this->assertCount( 159, LibraryProvider::catalog() );
		foreach ( array_diff( get_included_files(), $before ) as $file ) {
			$this->assertStringNotContainsString( '/Wsms/Gateways/', str_replace( '\\', '/', $file ) );
		}
		$this->assertSame( array(), $GLOBALS['anar_test_http_requests'] );
		foreach ( array( 'smsapi', 'ghasedak', 'africastalking', 'msegat', 'unifonic', 'telegram', 'whatsapp', 'webruno', 'drpayamak', 'aws_sns', 'twilio' ) as $key ) {
			$this->assertArrayHasKey( $key, $registry->all() );
		}
	}

	public function test_text_gateways_never_require_a_template_or_report_unknown_responses_as_success() {
		foreach ( InternationalSms::catalog() as $key => $definition ) {
			$config = array_fill_keys( $definition[2], 'TEST-ONLY' );
			$config['region'] = 'eu-west-1';
			$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'provider_' . $key => $config );
			$provider = new InternationalSms( new Settings(), new HttpClient(), $key );
			$this->respond( array() );
			$this->assertInstanceOf( WP_Error::class, $provider->send( '+905321234567', '012345', 'Code 012345' ), $key );
			if ( ! $provider->supports_template() ) {
				$this->assertArrayNotHasKey( 'template_id', $provider->fields() );
				$this->assertNotNull( $provider->text_credentials() );
			}
		}
	}

	public function accepted_sms() {
		return array(
			array( 'twilio', array( 'sid' => 'SM123', 'status' => 'queued' ), 'api.twilio.com' ),
			array( 'vonage', array( 'messages' => array( array( 'status' => '0', 'message-id' => 'id123' ) ) ), 'rest.nexmo.com' ),
			array( 'plivo', array( 'message_uuid' => array( 'id123' ) ), 'api.plivo.com' ),
			array( 'messagebird', array( 'id' => 'id123' ), 'rest.messagebird.com' ),
			array( 'clicksend', array( 'data' => array( 'messages' => array( array( 'status' => 'SUCCESS', 'message_id' => 'id123' ) ) ) ), 'rest.clicksend.com' ),
			array( 'telnyx', array( 'data' => array( 'id' => 'id123' ) ), 'api.telnyx.com' ),
			array( 'brevo', array( 'messageId' => 123 ), 'api.brevo.com' ),
			array( 'taqnyat', array( 'statusCode' => 201, 'messageId' => 123 ), 'api.taqnyat.sa' ),
		);
	}
	/** @dataProvider accepted_sms */
	public function test_sms_acceptance_and_e164_payloads( $key, $response, $host ) {
		$config = array_fill_keys( InternationalSms::catalog()[ $key ][2], 'TEST-ONLY' );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'provider_' . $key => $config );
		$this->respond( $response );
		$provider = new InternationalSms( new Settings(), new HttpClient(), $key );
		$this->assertTrue( $provider->send( '+14155552671', '012345', 'Code 012345' ) );
		$request = $GLOBALS['anar_test_http_requests'][0];
		$this->assertSame( $host, wp_parse_url( $request['url'], PHP_URL_HOST ) );
		$this->assertSame( 'POST', $request['args']['method'] );
		$this->assertSame( 0, $request['args']['redirection'] );
		$this->assertStringContainsString( '14155552671', wp_json_encode( $request['args']['body'] ) );
	}

	public function test_telegram_gateway_sends_local_code_with_its_actual_lifetime() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'otp_ttl' => 180, 'provider_telegram' => array( 'token' => 'TEST-ONLY' ) );
		$this->respond( array( 'ok' => true, 'result' => array( 'request_id' => 'id123' ) ) );
		$provider = new Messenger( new Settings(), new HttpClient(), 'telegram' );
		$this->assertTrue( $provider->send( '+14155552671', '012345', 'ignored' ) );
		$request = $GLOBALS['anar_test_http_requests'][0];
		$this->assertSame( 'https://gatewayapi.telegram.org/sendVerificationMessage', $request['url'] );
		$this->assertSame( array( 'phone_number' => '+14155552671', 'code' => '012345', 'ttl' => 180 ), json_decode( $request['args']['body'], true ) );
		$this->assertFalse( $provider->supports_template() );
	}

	public function test_whatsapp_authentication_template_includes_matching_body_and_button_code() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'provider_whatsapp' => array( 'token' => 'TEST-ONLY', 'phone_number_id' => '12345', 'api_version' => 'v23.0', 'auth_template' => 'login_code', 'language' => 'en_US' ) );
		$this->respond( array( 'messages' => array( array( 'id' => 'wamid123' ) ) ) );
		$provider = new Messenger( new Settings(), new HttpClient(), 'whatsapp' );
		$this->assertTrue( $provider->send( '+14155552671', '012345', 'ignored' ) );
		$body = json_decode( $GLOBALS['anar_test_http_requests'][0]['args']['body'], true );
		$this->assertSame( 'login_code', $body['template']['name'] );
		$this->assertSame( '012345', $body['template']['components'][0]['parameters'][0]['text'] );
		$this->assertSame( '012345', $body['template']['components'][1]['parameters'][0]['text'] );
		$this->assertNull( $provider->text_credentials() );
	}

	public function test_custom_css_cannot_inject_markup_or_fetch_external_resources() {
		foreach ( array( '</style><script>alert(1)</script>', '@import "https://bad.test";', '& { background:url(https://bad.test); }', '& { color:e\\78pression(alert(1)); }', 'body {display:none}' ) as $css ) {
			$this->assertSame( '', FormStyle::sanitize( $css ) );
		}
		$this->assertSame( '& {border-radius: 12px;}\n& .anar-btn {font-weight: 700;}', str_replace( "\n", '\n', FormStyle::sanitize( '& { border-radius: 12px; } & .anar-btn { font-weight: 700; }' ) ) );
	}

	public function test_legacy_empty_or_explicitly_rejected_responses_are_never_accepted() {
		foreach ( array( new stdClass(), array(), '{}', '[]', '0', array( 'success' => false ), array( 'error' => 'rejected' ), array( array( 'status' => 'FAILED' ) ) ) as $result ) {
			$this->assertFalse( LibraryProvider::accepted( $result ) );
		}
		$this->assertTrue( LibraryProvider::accepted( array( 'message_id' => 'QA-123' ) ) );
	}

	public function test_bundled_smsapi_and_ghasedak_transports_work_without_wsms() {
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = array( 'provider_smsapi' => array( 'api_key' => 'QA-TOKEN', 'from' => 'Anar' ), 'provider_ghasedak' => array( 'api_key' => 'QA-TOKEN', 'api_type' => 'ghasedak.me', 'from' => '3000' ) );
		$registry = new ProviderRegistry( new Settings() );
		$this->respond( array( 'count' => 1, 'list' => array( array( 'id' => 'QA-123', 'status' => 'QUEUE' ) ) ) );
		$this->assertTrue( $registry->get( 'smsapi' )->send_text( '+48123456789', 'Code 12345' ) );
		$this->assertStringContainsString( 'api.smsapi.pl/sms.do', $GLOBALS['anar_test_http_requests'][0]['url'] );
		$this->respond( array( 'isSuccess' => true, 'data' => array( 'messageId' => 123 ) ) );
		$this->assertTrue( $registry->get( 'ghasedak' )->send_template( '+989121234567', 'login', array( 'code' => '012345' ) ) );
		$request = end( $GLOBALS['anar_test_http_requests'] );
		$body = json_decode( $request['args']['body'], true );
		$this->assertSame( 'login', $body['templateName'] );
		$this->assertSame( '012345', $body['inputs'][0]['value'] );
		$this->respond( array() );
		$this->assertInstanceOf( WP_Error::class, $registry->get( 'smsapi' )->send_text( '+48123456789', 'Code 12345' ) );
	}

	public function test_social_only_settings_require_complete_credentials_and_preserve_saved_secrets() {
		$settings = new Settings();
		$input = $settings->defaults();
		$input['login_methods'] = array();
		$input['social_accounts'] = array( 'github' => array( 'enabled' => 1, 'client_id' => 'ID', 'secret' => 'TEST-ONLY' ) );
		$saved = $settings->sanitize( $input );
		$this->assertSame( array(), $saved['login_methods'] );
		$this->assertTrue( SocialAuth::ready( 'github', $saved ) );
		$GLOBALS['anar_test_options'][ Settings::OPTION_KEY ] = $saved;
		$input['social_accounts']['github']['secret'] = '';
		$this->assertSame( 'TEST-ONLY', $settings->sanitize( $input )['social_accounts']['github']['secret'] );
		$input['social_accounts']['github']['client_id'] = '';
		$this->assertTrue( SocialAuth::ready( 'github', $settings->sanitize( $input ) ), 'Invalidating the last configured method preserves the previous working setup.' );
	}

	public function test_textplode_credit_preserves_zero_and_rejects_missing_balance() {
		require_once dirname( __DIR__, 2 ) . '/src/Vendor/Wsms/Gateways/class-wpsms-gateway-_textplode.php';
		$gateway = new \Anar\Login\Vendor\Wsms\Gateway\_textplode();
		$gateway->api_key = 'QA-TOKEN';
		foreach ( array( 0, '0', 12.5 ) as $balance ) {
			$this->respond( array( 'data' => array( array( 'credits' => $balance ) ) ) );
			$this->assertSame( $balance, $gateway->GetCredit() );
		}
		foreach ( array( array(), array( 'data' => array() ), array( 'data' => array( array() ) ), array( 'data' => array( array( 'credits' => null ) ) ) ) as $response ) {
			$this->respond( $response );
			$this->assertInstanceOf( WP_Error::class, $gateway->GetCredit() );
		}
		$request = end( $GLOBALS['anar_test_http_requests'] );
		$this->assertSame( 'https://api.textplode.com/v3/account/get/credits', $request['url'] );
		$this->assertSame( 'POST', $request['args']['method'] );
	}

	private function respond( $body ) {
		$GLOBALS['anar_test_http_response'] = array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $body ) );
	}
}
