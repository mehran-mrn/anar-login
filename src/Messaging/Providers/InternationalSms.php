<?php
/**
 * International SMS transports. Each adapter validates its own acceptance response.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Messaging\Providers;

use Anar\Login\Messaging\AbstractProvider;
use Anar\Login\Messaging\HttpClient;
use Anar\Login\Infrastructure\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class InternationalSms extends AbstractProvider {
	private $id;

	public static function catalog() {
		return array(
			'twilio' => array( 'Twilio', 'global', array( 'account_sid', 'token', 'from' ) ),
			'vonage' => array( 'Vonage (Nexmo)', 'global', array( 'api_key', 'secret', 'from' ) ),
			'messagebird' => array( 'MessageBird', 'global', array( 'api_key', 'from' ) ),
			'plivo' => array( 'Plivo', 'global', array( 'auth_id', 'token', 'from' ) ),
			'clicksend' => array( 'ClickSend', 'global', array( 'username', 'api_key', 'from' ) ),
			'clickatell' => array( 'Clickatell', 'global', array( 'api_key' ) ),
			'telnyx' => array( 'Telnyx', 'global', array( 'api_key', 'from' ) ),
			'brevo' => array( 'Brevo', 'europe', array( 'api_key', 'from' ) ),
			'gatewayapi' => array( 'GatewayAPI', 'europe', array( 'token', 'from' ) ),
			'bulksms' => array( 'BulkSMS', 'global', array( 'username', 'password', 'from' ) ),
			'aws_sns' => array( 'Amazon SNS', 'global', array( 'access_key', 'secret', 'region', 'from' ) ),
			'aliyun' => array( 'Alibaba Cloud SMS', 'asia', array( 'access_key', 'secret', 'from' ) ),
			'msg91' => array( 'MSG91', 'asia', array( 'api_key' ) ),
			'twofactor' => array( '2Factor', 'asia', array( 'api_key' ) ),
			'textlocal' => array( 'Textlocal', 'asia', array( 'api_key', 'from' ) ),
			'trustsignal' => array( 'TrustSignal', 'asia', array( 'api_key', 'from', 'route', 'dlt_template' ) ),
			'taqnyat' => array( 'Taqnyat', 'middle-east', array( 'token', 'from' ) ),
			'kwtsms' => array( 'kwtSMS', 'middle-east', array( 'username', 'password', 'from' ) ),
			'netgsm' => array( 'Netgsm', 'europe', array( 'username', 'password', 'from' ) ),
		);
	}

	public function __construct( Settings $settings, HttpClient $http, $id ) {
		parent::__construct( $settings, $http );
		$this->id = $id;
	}

	public function key() {
		return $this->id;
	}

	public function title() {
		return self::catalog()[ $this->id ][0];
	}

	public function region() {
		return self::catalog()[ $this->id ][1];
	}

	public function fields() {
		$labels = array(
			'account_sid' => 'Account SID',
			'token' => __( 'Access token', 'anar-toolkit' ),
			'api_key' => __( 'API key', 'anar-toolkit' ),
			'secret' => __( 'API secret', 'anar-toolkit' ),
			'from' => __( 'Sender ID or number', 'anar-toolkit' ),
			'username' => __( 'Username', 'anar-toolkit' ),
			'password' => __( 'Password', 'anar-toolkit' ),
			'auth_id' => 'Auth ID',
			'access_key' => 'Access Key ID',
			'region' => __( 'Region (for example eu-west-1)', 'anar-toolkit' ),
			'route' => __( 'Route', 'anar-toolkit' ),
			'dlt_template' => 'DLT Template ID',
		);
		$fields = array_intersect_key( $labels, array_flip( self::catalog()[ $this->id ][2] ) );
		if ( $this->supports_template() ) {
			$fields['template_id'] = __( 'Approved template ID or name', 'anar-toolkit' );
			$fields['code_parameter'] = __( 'Code variable name', 'anar-toolkit' );
		}
		return $fields;
	}

	public function supports_template() {
		return in_array( $this->id, array( 'msg91', 'twofactor' ), true );
	}

	public function code_only() {
		return 'twofactor' === $this->id;
	}

	public function template_credentials() {
		return self::catalog()[ $this->id ][2];
	}

	public function text_credentials() {
		return $this->supports_template() ? null : $this->template_credentials();
	}

	public function description() {
		return $this->supports_template() ? __( 'Service template delivery', 'anar-toolkit' ) : __( 'Plain-text SMS delivery', 'anar-toolkit' );
	}

	public function send( $recipient, $code, $message ) {
		return $this->supports_template() ? parent::send( $recipient, $code, $message ) : $this->send_text( $recipient, $message );
	}

	public function send_template( $recipient, $template, $params ) {
		$config = $this->config();
		$ready = $this->require_config( $config, $this->template_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		if ( 'msg91' === $this->id ) {
			return $this->dispatch( 'https://api.msg91.com/api/v5/flow/', array( 'template_id' => $template, 'short_url' => '0', 'recipients' => array( array_merge( $params, array( 'mobiles' => ltrim( $recipient, '+' ) ) ) ) ), array( 'authkey' => $config['api_key'] ) );
		}
		if ( 'twofactor' === $this->id ) {
			$code = (string) reset( $params );
			if ( ! preg_match( '/^[0-9]{4,8}$/D', $code ) || 1 !== count( $params ) ) {
				return new WP_Error( 'anar_gateway_code', __( 'This provider accepts a verification code only.', 'anar-toolkit' ) );
			}
			$url = 'https://2factor.in/API/V1/' . rawurlencode( $config['api_key'] ) . '/SMS/' . rawurlencode( ltrim( $recipient, '+' ) ) . '/' . rawurlencode( $code ) . '/' . rawurlencode( $template );
			return $this->dispatch( $url, array(), array(), false );
		}
		return parent::send_template( $recipient, $template, $params );
	}

	public function send_text( $recipient, $text ) {
		if ( null === $this->text_credentials() ) {
			return parent::send_text( $recipient, $text );
		}
		$c = $this->config();
		$ready = $this->require_config( $c, $this->text_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		$to = ltrim( $recipient, '+' );
		$basic = static function ( $user, $password ) {
			return array( 'Authorization' => 'Basic ' . base64_encode( $user . ':' . $password ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication and API signatures require base64.
		};
		switch ( $this->id ) {
			case 'twilio':
				return $this->dispatch( 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $c['account_sid'] ) . '/Messages.json', array( 'To' => $recipient, 'From' => $c['from'], 'Body' => $text ), $basic( $c['account_sid'], $c['token'] ), false );
			case 'vonage':
				return $this->dispatch( 'https://rest.nexmo.com/sms/json', array( 'to' => $to, 'from' => $c['from'], 'text' => $text, 'type' => 'unicode' ), $basic( $c['api_key'], $c['secret'] ), false );
			case 'messagebird':
				return $this->dispatch( 'https://rest.messagebird.com/messages', array( 'recipients' => $to, 'originator' => $c['from'], 'body' => $text ), array( 'Authorization' => 'AccessKey ' . $c['api_key'] ), false );
			case 'plivo':
				return $this->dispatch( 'https://api.plivo.com/v1/Account/' . rawurlencode( $c['auth_id'] ) . '/Message/', array( 'src' => $c['from'], 'dst' => $to, 'text' => $text ), $basic( $c['auth_id'], $c['token'] ) );
			case 'clicksend':
				return $this->dispatch( 'https://rest.clicksend.com/v3/sms/send', array( 'messages' => array( array( 'to' => $recipient, 'from' => $c['from'], 'body' => $text, 'source' => 'wordpress' ) ) ), $basic( $c['username'], $c['api_key'] ) );
			case 'clickatell':
				return $this->dispatch( 'https://platform.clickatell.com/messages', array( 'content' => $text, 'to' => array( $to ) ), array( 'Authorization' => $c['api_key'] ) );
			case 'telnyx':
				return $this->dispatch( 'https://api.telnyx.com/v2/messages', array( 'from' => $c['from'], 'to' => $recipient, 'text' => $text ), array( 'Authorization' => 'Bearer ' . $c['api_key'] ) );
			case 'brevo':
				return $this->dispatch( 'https://api.brevo.com/v3/transactionalSMS/sms', array( 'sender' => $c['from'], 'recipient' => $to, 'content' => $text, 'type' => 'transactional', 'unicodeEnabled' => true ), array( 'api-key' => $c['api_key'] ) );
			case 'gatewayapi':
				return $this->dispatch( 'https://gatewayapi.com/rest/mtsms', array( 'sender' => $c['from'], 'message' => $text, 'recipients' => array( array( 'msisdn' => $to ) ) ), $basic( $c['token'], '' ) );
			case 'bulksms':
				return $this->dispatch( 'https://api.bulksms.com/v1/messages', array( 'to' => $recipient, 'from' => $c['from'], 'body' => $text, 'encoding' => 'UNICODE' ), $basic( $c['username'], $c['password'] ) );
			case 'taqnyat':
				return $this->dispatch( 'https://api.taqnyat.sa/v1/messages', array( 'recipients' => array( $to ), 'sender' => $c['from'], 'body' => $text ), array( 'Authorization' => 'Bearer ' . $c['token'] ) );
			case 'kwtsms':
				return $this->dispatch( 'https://www.kwtsms.com/API/send/', array( 'username' => $c['username'], 'password' => $c['password'], 'sender' => $c['from'], 'mobile' => $to, 'message' => $text, 'lang' => '3', 'test' => '0' ) );
			case 'netgsm':
				if ( ! preg_match( '/^90[0-9]{10}$/D', $to ) ) {
					return new WP_Error( 'anar_gateway_country', __( 'Netgsm requires a Turkish phone number (+90).', 'anar-toolkit' ) );
				}
				return $this->dispatch( 'https://api.netgsm.com.tr/sms/rest/v2/send', array( 'msgheader' => $c['from'], 'messages' => array( array( 'msg' => $text, 'no' => substr( $to, 2 ) ) ), 'encoding' => 'TR', 'iysfilter' => '0' ), $basic( $c['username'], $c['password'] ) );
			case 'textlocal':
				return $this->dispatch( 'https://api.textlocal.in/send/', array( 'apikey' => $c['api_key'], 'numbers' => $to, 'sender' => $c['from'], 'message' => $text, 'unicode' => 'true' ), array(), false );
			case 'trustsignal':
				return $this->dispatch( 'https://api.trustsignal.io/v1/sms?api_key=' . rawurlencode( $c['api_key'] ), array( 'sender_id' => $c['from'], 'to' => array( $to ), 'route' => $c['route'], 'message' => $text, 'template_id' => $c['dlt_template'] ) );
			case 'aliyun':
				$params = array( 'AccessKeyId' => $c['access_key'], 'Action' => 'SendMessageToGlobe', 'Format' => 'JSON', 'From' => $c['from'], 'Message' => $text, 'RegionId' => 'ap-southeast-1', 'SignatureMethod' => 'HMAC-SHA1', 'SignatureNonce' => wp_generate_uuid4(), 'SignatureVersion' => '1.0', 'Timestamp' => gmdate( 'Y-m-d\TH:i:s\Z' ), 'To' => $to, 'Version' => '2018-05-01' );
				ksort( $params );
				$canonical = http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
				$params['Signature'] = base64_encode( hash_hmac( 'sha1', 'POST&%2F&' . rawurlencode( $canonical ), $c['secret'] . '&', true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication and API signatures require base64.
				return $this->dispatch( 'https://dysmsapi.ap-southeast-1.aliyuncs.com/', $params, array(), false );
			case 'aws_sns':
				return $this->amazon( $recipient, $text, $c );
		}
		return new WP_Error( 'anar_provider_missing', __( 'The selected SMS provider is unavailable.', 'anar-toolkit' ) );
	}

	private function amazon( $recipient, $text, $c ) {
		if ( ! preg_match( '/^[a-z]{2}(?:-gov)?-[a-z]+-[0-9]$/D', $c['region'] ) ) {
			return new WP_Error( 'anar_gateway_region', __( 'Enter a valid AWS region.', 'anar-toolkit' ) );
		}
		$host = 'sns.' . $c['region'] . '.amazonaws.com';
		$body = http_build_query( array( 'Action' => 'Publish', 'Version' => '2010-03-31', 'PhoneNumber' => $recipient, 'Message' => $text, 'MessageAttributes.entry.1.Name' => 'AWS.SNS.SMS.SenderID', 'MessageAttributes.entry.1.Value.DataType' => 'String', 'MessageAttributes.entry.1.Value.StringValue' => $c['from'], 'MessageAttributes.entry.2.Name' => 'AWS.SNS.SMS.SMSType', 'MessageAttributes.entry.2.Value.DataType' => 'String', 'MessageAttributes.entry.2.Value.StringValue' => 'Transactional' ), '', '&', PHP_QUERY_RFC3986 );
		$date = gmdate( 'Ymd\THis\Z' );
		$day = substr( $date, 0, 8 );
		$canonical = "POST\n/\n\ncontent-type:application/x-www-form-urlencoded\nhost:" . $host . "\nx-amz-date:" . $date . "\n\ncontent-type;host;x-amz-date\n" . hash( 'sha256', $body );
		$scope = $day . '/' . $c['region'] . '/sns/aws4_request';
		$key = hash_hmac( 'sha256', $day, 'AWS4' . $c['secret'], true );
		foreach ( array( $c['region'], 'sns', 'aws4_request' ) as $part ) {
			$key = hash_hmac( 'sha256', $part, $key, true );
		}
		$signature = hash_hmac( 'sha256', "AWS4-HMAC-SHA256\n" . $date . "\n" . $scope . "\n" . hash( 'sha256', $canonical ), $key );
		$response = $this->http->request( 'POST', 'https://' . $host . '/', array( 'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded', 'X-Amz-Date' => $date, 'Authorization' => 'AWS4-HMAC-SHA256 Credential=' . $c['access_key'] . '/' . $scope . ', SignedHeaders=content-type;host;x-amz-date, Signature=' . $signature ), 'body' => $body ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return preg_match( '/<MessageId>[a-zA-Z0-9-]+<\/MessageId>/', $response['body'] ) ? true : $this->gateway_error();
	}

	private function dispatch( $url, $body, $headers = array(), $json = true ) {
		$headers['Accept'] = 'application/json';
		$headers['Content-Type'] = $json ? 'application/json' : 'application/x-www-form-urlencoded';
		$result = $this->http->request( 'POST', $url, array( 'headers' => $headers, 'body' => $json ? wp_json_encode( $body ) : $body ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$j = $result['json'];
		$ok = false;
		switch ( $this->id ) {
			case 'twilio':
				$ok = ! empty( $j['sid'] ) && in_array( $j['status'] ?? '', array( 'accepted', 'queued', 'sending', 'sent', 'delivered' ), true );
				break;
			case 'vonage':
				$ok = '0' === (string) ( $j['messages'][0]['status'] ?? '' ) && ! empty( $j['messages'][0]['message-id'] );
				break;
			case 'messagebird':
				$ok = ! empty( $j['id'] ) && empty( $j['errors'] );
				break;
			case 'plivo':
				$ok = ! empty( $j['message_uuid'][0] ) && empty( $j['error'] );
				break;
			case 'clicksend':
				$ok = 'SUCCESS' === ( $j['data']['messages'][0]['status'] ?? '' ) && ! empty( $j['data']['messages'][0]['message_id'] );
				break;
			case 'clickatell':
				$ok = ! empty( $j['messages'][0]['apiMessageId'] ) && empty( $j['messages'][0]['error'] );
				break;
			case 'telnyx':
				$ok = ! empty( $j['data']['id'] ) && empty( $j['errors'] );
				break;
			case 'brevo':
				$ok = ! empty( $j['messageId'] );
				break;
			case 'gatewayapi':
				$ok = ! empty( $j['ids'][0] );
				break;
			case 'bulksms':
				$ok = ! empty( $j[0]['id'] ) && in_array( $j[0]['status']['type'] ?? '', array( 'ACCEPTED', 'SENT', 'DELIVERED' ), true );
				break;
			case 'taqnyat':
				$ok = 201 === (int) ( $j['statusCode'] ?? 0 ) && ! empty( $j['messageId'] );
				break;
			case 'kwtsms':
				$ok = 'OK' === ( $j['result'] ?? '' ) && ! empty( $j['msg-id'] );
				break;
			case 'netgsm':
				$ok = '00' === (string) ( $j['code'] ?? '' ) && ! empty( $j['jobid'] );
				break;
			case 'textlocal':
				$ok = 'success' === ( $j['status'] ?? '' ) && ! empty( $j['messages'][0]['id'] );
				break;
			case 'trustsignal':
				$ok = 'success' === strtolower( (string) ( $j['status'] ?? '' ) ) && ! empty( $j['request_id'] );
				break;
			case 'aliyun':
				$ok = 'OK' === ( $j['ResponseCode'] ?? '' ) && ! empty( $j['MessageId'] );
				break;
			case 'msg91':
				$ok = 'success' === ( $j['type'] ?? '' ) && ! empty( $j['message'] );
				break;
			case 'twofactor':
				$ok = 'Success' === ( $j['Status'] ?? '' ) && ! empty( $j['Details'] );
				break;
		}
		// Never echo responses containing credentials, recipient numbers or OTPs.
		return $ok ? true : $this->gateway_error();
	}
}
