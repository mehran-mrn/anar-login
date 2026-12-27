<?php
/**
 * Reminder schedule boundaries and safe message rendering.
 *
 * @package AnarLogin
 */

use Anar\Login\Commerce\Settings;
use Anar\Login\Commerce\Templates;
use PHPUnit\Framework\TestCase;

final class CommerceTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['anar_test_options']  = array();
		$GLOBALS['anar_test_timezone'] = 'Asia/Tehran';
	}

	public function test_admin_chats_are_deduplicated_and_can_be_disconnected() {
		$settings = new Settings();
		$token = '1234:example_token_for_tests';
		$GLOBALS['anar_test_options'][ Settings::OPTION ] = $settings->sanitize( array( 'telegram_token' => $token, 'telegram_ids' => '۱۲۳، 123 -456', 'bale_token' => $token, 'bale_ids' => '123' ) );
		$this->assertSame( array( 'bot:telegram:123', 'bot:telegram:-456', 'bot:bale:123' ), $settings->admin_targets( 'paid_admin' ) );
		$this->assertSame( array(), $settings->admin_recipients( 'paid_admin' ) );
		$value = $settings->sanitize( array( 'telegram_ids' => '', 'bale_ids' => '789', 'bale_token' => '' ) );
		$this->assertArrayNotHasKey( 'telegram', $value['bots'] );
		$this->assertSame( $token, $value['bots']['bale']['token'] );
	}

	public function test_bot_delivery_requires_explicit_acceptance() {
		$GLOBALS['anar_test_http_response'] = array( 'response' => array( 'code' => 200 ), 'body' => '{"ok":true}' );
		$this->assertSame( 'accepted', \Anar\Login\Commerce\AdminBots::send( 'telegram', 'test', '123', 'order' ) );
		$request = end( $GLOBALS['anar_test_http_requests'] );
		$this->assertSame( 'https://api.telegram.org/bottest/sendMessage', $request['url'] );
		$this->assertSame( 0, $request['args']['redirection'] );
		$GLOBALS['anar_test_http_response']['body'] = '{"ok":false}';
		$this->assertSame( 'failed', \Anar\Login\Commerce\AdminBots::send( 'bale', 'test', '123', 'order' ) );
		$GLOBALS['anar_test_http_response']['body'] = '';
		$this->assertSame( 'uncertain', \Anar\Login\Commerce\AdminBots::send( 'bale', 'test', '123', 'order' ) );
		unset( $GLOBALS['anar_test_http_response'], $GLOBALS['anar_test_http_requests'] );
	}

	public function test_instant_order_sms_are_opt_in_and_survive_partial_saves() {
		$settings = new Settings();
		$this->assertSame( 0, $settings->get( 'instant_sms' ) );
		$GLOBALS['anar_test_options'][ Settings::OPTION ] = $settings->sanitize( array( 'instant_sms' => '1' ) );
		$this->assertSame( 1, $settings->sanitize( array( '_partial' => 1, 'recovery' => 1 ) )['instant_sms'] );
		$this->assertSame( 0, $settings->sanitize( array( '_partial' => 1, 'instant_sms' => '0' ) )['instant_sms'] );
	}

	public function test_new_modules_are_opt_in() {
		$settings = new Settings();
		$this->assertFalse( (bool) $settings->enabled() );
		$this->assertSame( 30, $settings->get( 'events' )['recovery_1']['minutes'] );
	}

	public function test_sparse_settings_preserve_event_defaults() {
		$GLOBALS['anar_test_options'][ Settings::OPTION ] = array( 'events' => array( 'paid_customer' => array( 'template' => 'approved' ) ) );
		$events = ( new Settings() )->get( 'events' );
		$this->assertSame( 'approved', $events['paid_customer']['template'] );
		$this->assertArrayHasKey( 'message', $events['paid_customer'] );
		$this->assertArrayHasKey( 'recovery_3', $events );
	}

	public function test_phone_recipients_are_normalized_deduplicated_and_limited() {
		$input = array( 'admin_phones' => "۰۹۱۲۱۲۳۴۵۶۷\n+989121234567\nbad\nmail@example.test\n09121111111\n09122222222\n09123333333\n09124444444\n09125555555" );
		$value = ( new Settings() )->sanitize( $input );
		$this->assertSame( 5, count( explode( "\n", $value['admin_phones'] ) ) );
		$this->assertStringStartsWith( '+989121234567', $value['admin_phones'] );
		$this->assertStringNotContainsString( 'example', $value['admin_phones'] );
	}

	public function test_order_recipient_overrides_replace_shared_numbers_only_for_their_event() {
		$settings = new Settings();
		$GLOBALS['anar_test_options'][ Settings::OPTION ] = array( 'admin_phones' => "+989121111111\n+989122222222" );
		$this->assertSame( array( '+989121111111', '+989122222222' ), $settings->admin_recipients( 'paid_admin' ) );
		$this->assertSame( 0, $settings->get( 'cancelled_admin' ) );

		$input = array(
			'_partial'           => 1,
			'cancelled_admin'    => 1,
			'event_admin_phones' => array(
				'cancelled_admin'  => '۰۹۱۲۳۳۳۳۳۳۳، +989123333333, 09124444444',
				'status_cancelled' => '09125555555',
			),
		);
		$GLOBALS['anar_test_options'][ Settings::OPTION ] = $settings->sanitize( $input );
		$this->assertTrue( \Anar\Login\Infrastructure\Features::enabled( 'orders' ) );
		$this->assertSame( array( 'cancelled_admin' => '+989123333333 +989124444444' ), $settings->get( 'event_admin_phones' ) );
		$this->assertSame( array( '+989123333333', '+989124444444' ), $settings->admin_recipients( 'cancelled_admin' ) );
		$this->assertSame( array( '+989121111111', '+989122222222' ), $settings->admin_recipients( 'paid_admin' ) );

		$GLOBALS['anar_test_options'][ Settings::OPTION ] = $settings->sanitize( array( '_partial' => 1, 'event_admin_phones' => array( 'cancelled_admin' => ' ' ) ) );
		$this->assertSame( array( '+989121111111', '+989122222222' ), $settings->admin_recipients( 'cancelled_admin' ) );
	}

	public function test_schedule_is_ordered_bounded_and_can_disable_a_stage() {
		$value = ( new Settings() )->sanitize( array( 'events' => array( 'recovery_1' => array( 'minutes' => '۶۰' ), 'recovery_2' => array( 'minutes' => 30 ), 'recovery_3' => array( 'minutes' => 0 ) ), 'daily_limit' => 100, 'retention' => 7, 'link_days' => 30, 'start_hour' => 23, 'end_hour' => 9 ) );
		$this->assertSame( 60, $value['events']['recovery_1']['minutes'] );
		$this->assertSame( 61, $value['events']['recovery_2']['minutes'] );
		$this->assertSame( 0, $value['events']['recovery_3']['minutes'] );
		$this->assertSame( 10, $value['daily_limit'] );
		$this->assertSame( 7, $value['link_days'] );
		$this->assertSame( 24, $value['end_hour'] );
	}

	public function test_quiet_hours_use_the_site_timezone() {
		$settings = new Settings();
		$at = static function ( $time ) {
			return ( new DateTimeImmutable( $time, wp_timezone() ) )->getTimestamp();
		};
		$this->assertSame( $at( '2026-10-29 09:00' ), $settings->allowed_time( $at( '2026-10-29 08:59' ) ) );
		$this->assertSame( $at( '2026-10-29 20:59' ), $settings->allowed_time( $at( '2026-10-29 20:59' ) ) );
		$this->assertSame( $at( '2026-10-30 09:00' ), $settings->allowed_time( $at( '2026-10-29 21:00' ) ) );
	}

	public function test_quiet_hours_account_for_daylight_saving() {
		$GLOBALS['anar_test_timezone'] = 'Europe/Berlin';
		$at = ( new DateTimeImmutable( '2026-10-24 22:00', wp_timezone() ) )->getTimestamp();
		$expected = ( new DateTimeImmutable( '2026-10-25 09:00', wp_timezone() ) )->getTimestamp();
		$this->assertSame( $expected, ( new Settings() )->allowed_time( $at ) );
	}

	public function test_mapping_preserves_case_urls_and_equals_signs() {
		$params = Templates::parameters( "ORDER={order_id}\nlink={recovery_url}\ninvalid key=ignored\nno-equals", array( 'order_id' => '<b>12</b>', 'recovery_url' => 'https://example.test/?a=1&b=2' ) );
		$this->assertSame( array( 'ORDER' => '12', 'link' => 'https://example.test/?a=1&b=2' ), $params );
	}

	public function test_unicode_segment_boundaries_include_emoji_surrogates() {
		$this->assertSame( 1, Templates::segments( str_repeat( 'آ', 70 ) ) );
		$this->assertSame( 2, Templates::segments( str_repeat( 'آ', 71 ) ) );
		$this->assertSame( 2, Templates::segments( str_repeat( 'آ', 134 ) ) );
		$this->assertSame( 3, Templates::segments( str_repeat( 'آ', 135 ) ) );
		$this->assertSame( 2, Templates::segments( str_repeat( '😀', 36 ) ) );
	}
}
