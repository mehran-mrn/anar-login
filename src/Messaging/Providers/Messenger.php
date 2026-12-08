<?php
/**
 * Phone verification through Telegram Gateway and WhatsApp transports.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Messaging\Providers;

use Anar\Login\Messaging\AbstractProvider;
use Anar\Login\Messaging\HttpClient;
use Anar\Login\Infrastructure\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Messenger extends AbstractProvider {
	private $id;

	public function __construct( Settings $settings, HttpClient $http, $id ) {
		parent::__construct( $settings, $http );
		$this->id = $id;
	}

	public function key() {
		return $this->id;
	}

	public function title() {
		return array( 'telegram' => 'Telegram Gateway', 'whatsapp' => 'WhatsApp Cloud API (Meta)', 'ultramsg' => 'WhatsApp (UltraMsg)' )[ $this->id ];
	}

	public function category() {
		return 'messengers';
	}

	public function supports_template() {
		return 'whatsapp' === $this->id;
	}

	public function code_only() {
		return 'telegram' === $this->id;
	}

	public function template_credentials() {
		return array_keys( $this->fields() );
	}

	public function fields() {
		if ( 'telegram' === $this->id ) {
			return array( 'token' => __( 'Telegram Gateway access token', 'anar-toolkit' ) );
		}
		if ( 'ultramsg' === $this->id ) {
			return array( 'instance_id' => 'Instance ID', 'token' => __( 'Access token', 'anar-toolkit' ) );
		}
		return array(
			'token' => __( 'Permanent WhatsApp access token', 'anar-toolkit' ),
			'phone_number_id' => 'Phone Number ID',
			'api_version' => array( 'label' => 'Graph API version', 'placeholder' => 'v23.0', 'help' => __( 'Use a currently supported Graph API version from your Meta app dashboard.', 'anar-toolkit' ) ),
			'auth_template' => __( 'Approved authentication template name', 'anar-toolkit' ),
			'language' => array( 'label' => __( 'Template language', 'anar-toolkit' ), 'placeholder' => 'en_US' ),
		);
	}

	public function description() {
		return 'whatsapp' === $this->id ? __( 'Requires an approved WhatsApp authentication template.', 'anar-toolkit' ) : __( 'Phone verification without an SMS pattern.', 'anar-toolkit' );
	}

	public function text_credentials() {
		return 'ultramsg' === $this->id ? array( 'instance_id', 'token' ) : null;
	}

	public function send( $recipient, $code, $message ) {
		$c = $this->config();
		$ready = $this->require_config( $c, $this->template_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		if ( ! preg_match( '/^[0-9]{4,8}$/D', $code ) ) {
			return new WP_Error( 'anar_gateway_code', __( 'This provider accepts a verification code only.', 'anar-toolkit' ) );
		}
		if ( 'ultramsg' === $this->id ) {
			return $this->send_text( $recipient, $message );
		}
		if ( 'telegram' === $this->id ) {
			return $this->post( 'https://gatewayapi.telegram.org/sendVerificationMessage', array( 'phone_number' => $recipient, 'code' => $code, 'ttl' => max( 30, min( 3600, (int) $this->settings->get( 'otp_ttl', 120 ) ) ) ), $c['token'] );
		}
		if ( ! preg_match( '/^v[0-9]+\.[0-9]+$/D', $c['api_version'] ) || ! preg_match( '/^[0-9]+$/D', $c['phone_number_id'] ) ) {
			return new WP_Error( 'anar_whatsapp_config', __( 'Check the WhatsApp phone number ID and Graph API version.', 'anar-toolkit' ) );
		}
		$parameter = array( array( 'type' => 'text', 'text' => (string) $code ) );
		return $this->post( 'https://graph.facebook.com/' . $c['api_version'] . '/' . $c['phone_number_id'] . '/messages', array( 'messaging_product' => 'whatsapp', 'to' => ltrim( $recipient, '+' ), 'type' => 'template', 'template' => array( 'name' => $c['auth_template'], 'language' => array( 'code' => $c['language'] ), 'components' => array( array( 'type' => 'body', 'parameters' => $parameter ), array( 'type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $parameter ) ) ) ), $c['token'] );
	}

	public function send_text( $recipient, $text ) {
		if ( 'ultramsg' !== $this->id ) {
			return parent::send_text( $recipient, $text );
		}
		$c = $this->config();
		$ready = $this->require_config( $c, $this->text_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		if ( ! preg_match( '/^instance[0-9]+$/D', $c['instance_id'] ) ) {
			return new WP_Error( 'anar_ultramsg_config', __( 'Enter the UltraMsg instance ID, such as instance12345.', 'anar-toolkit' ) );
		}
		return $this->post( 'https://api.ultramsg.com/' . $c['instance_id'] . '/messages/chat', array( 'token' => $c['token'], 'to' => $recipient, 'body' => $text ), '' );
	}

	private function post( $url, $body, $token ) {
		$headers = array( 'Content-Type' => 'application/json' );
		if ( $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		$result = $this->http->request( 'POST', $url, array( 'headers' => $headers, 'body' => wp_json_encode( $body ) ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$j = $result['json'];
		$accepted = 'telegram' === $this->id ? ( true === ( $j['ok'] ?? false ) && ! empty( $j['result']['request_id'] ) ) : ( 'ultramsg' === $this->id ? ( in_array( $j['sent'] ?? false, array( true, 'true' ), true ) && ! empty( $j['id'] ) ) : ! empty( $j['messages'][0]['id'] ) );
		return $accepted ? true : $this->gateway_error();
	}
}
