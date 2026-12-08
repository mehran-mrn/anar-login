<?php
/**
 * Lazy, independent adapter for bundled GPL gateway transports.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Messaging\Providers;

use Anar\Login\Messaging\AbstractProvider;
use Anar\Login\Messaging\HttpClient;
use Anar\Login\Infrastructure\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class LibraryProvider extends AbstractProvider {
	private $id;
	private $metadata;

	public static function metadata( $key ) {
		static $index;
		if ( null === $index ) {
			$index = require dirname( __DIR__, 2 ) . '/Vendor/Wsms/Index.php'; }
		return isset( $index[ $key ] ) ? require dirname( __DIR__, 2 ) . '/Vendor/Wsms/Definitions/' . $key . '.php' : null;
	}

	public static function catalog() {
		static $catalog;
		if ( null === $catalog ) {
			$catalog = require dirname( __DIR__, 2 ) . '/Vendor/Wsms/Catalog.php';
		}
		return $catalog;
	}

	public function __construct( Settings $settings, HttpClient $http, $id, $metadata ) {
		parent::__construct( $settings, $http );
		$this->id = $id;
		$this->metadata = $metadata;
	}

	public function key() {
		return $this->id;
	}

	public function title() {
		return $this->metadata['name'];
	}

	public function fields() {
		$fields = $this->metadata['fields'];
		$fields['recipient_format'] = array( 'label' => __( 'Recipient number format', 'anar-toolkit' ), 'type' => 'select', 'options' => array( 'auto' => __( 'Automatic for this provider', 'anar-toolkit' ), 'e164' => '+countrycode', 'digits' => __( 'Country code without +', 'anar-toolkit' ), 'iran' => __( 'Iranian local format (09…)', 'anar-toolkit' ), 'cyprus' => __( 'Cyprus local format', 'anar-toolkit' ) ) );
		if ( $this->supports_template() ) {
			$fields['template_id'] = __( 'Approved template ID or name', 'anar-toolkit' );
			$fields['code_parameter'] = __( 'Code variable name', 'anar-toolkit' );
		}
		return $fields;
	}

	public function region() {
		return $this->metadata['region'];
	}

	public function category() {
		return false !== stripos( $this->id, 'whatsapp' ) ? 'messengers' : 'sms';
	}

	public function supports_template() {
		return ! empty( $this->metadata['template'] );
	}

	public function text_credentials() {
		return $this->template_credentials();
	}

	public function template_credentials() {
		return $this->metadata['required'];
	}

	public function description() {
		return ! empty( $this->metadata['soap'] ) ? __( 'Requires the PHP SOAP extension.', 'anar-toolkit' ) : __( 'Bundled gateway; loads only when used.', 'anar-toolkit' );
	}

	public function send( $recipient, $code, $message ) {
		return $this->supports_template() ? parent::send( $recipient, $code, $message ) : $this->send_text( $recipient, $message );
	}

	public function send_text( $recipient, $text ) {
		return $this->deliver( $recipient, $text );
	}

	public function send_template( $recipient, $template, $params ) {
		if ( ! $this->supports_template() ) {
			return parent::send_template( $recipient, $template, $params );
		}
		return $this->deliver( $recipient, implode( ' ', array_values( $params ) ) . '|' . $template, $params );
	}

	/** Guard against empty or explicitly rejected responses in older upstream adapters. */
	public static function accepted( $result ) {
		if ( is_wp_error( $result ) || false === $result || null === $result || '' === $result || 0 === $result || '0' === $result ) {
			return false; }
		if ( is_string( $result ) ) {
			$json = json_decode( $result, true );
			if ( JSON_ERROR_NONE === json_last_error() ) {
				return self::accepted( $json ); }
			return '' !== trim( $result );
		}
		if ( is_object( $result ) || is_array( $result ) ) {
			$data = (array) $result;
			if ( ! $data ) {
				return false; }
			foreach ( $data as $key => $value ) {
				if ( in_array( $key, array( 'success', 'isSuccess', 'ok' ), true ) && false === $value ) {
					return false; }
				if ( in_array( $key, array( 'error', 'errors' ), true ) && ! empty( $value ) ) {
					return false; }
				if ( 'status' === $key && is_string( $value ) && in_array( strtolower( $value ), array( 'error', 'failed', 'rejected', 'invalid', 'failure' ), true ) ) {
					return false; }
				if ( is_int( $key ) && ! self::accepted( $value ) ) {
					return false; }
			}
		}
		return true;
	}

	private function deliver( $recipient, $message, $variables = array() ) {
		$config = $this->config();
		$ready = $this->require_config( $config, $this->template_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}
		$format = $config['recipient_format'] ?? 'auto';
		$format = 'auto' === $format || '' === $format ? $this->metadata['phone_format'] : $format;
		if ( 'iran' === $format ) {
			$recipient = \Anar\Login\Support\Identity::local_phone( $recipient ); }
		if ( 'digits' === $format ) {
			$recipient = ltrim( $recipient, '+' ); }
		if ( 'cyprus' === $format && 0 === strpos( $recipient, '+357' ) ) {
			$recipient = substr( $recipient, 4 ); }
		if ( ! empty( $this->metadata['soap'] ) && ! class_exists( 'SoapClient' ) ) {
			return new WP_Error( 'anar_gateway_soap', __( 'Requires the PHP SOAP extension.', 'anar-toolkit' ) );
		}
		try {
			if ( function_exists( 'load_textdomain' ) && 0 === strpos( determine_locale(), 'fa' ) ) {
				load_textdomain( 'anar-gateways', dirname( __DIR__, 2 ) . '/Vendor/Wsms/wp-sms-fa_IR.mo' ); }
			require_once dirname( __DIR__, 2 ) . '/Vendor/Wsms/Gateways/' . $this->metadata['file'];
			$class = 'Anar\\Login\\Vendor\\Wsms\\Gateway\\' . $this->metadata['class'];
			$gateway = new $class();
			foreach ( $this->metadata['fields'] as $key => $definition ) {
				$property = 'api_key' === $key ? 'has_key' : $key;
				$gateway->$property = $config[ $key ] ?? '';
			}
			$gateway->options = array( 'send_unicode' => true, 'mobile_county_code' => '', 'gateway_key' => $config['api_key'] ?? '', 'gateway_endpoint' => $config['endpoint'] ?? '', 'gateway_smsto_callback_url' => '' );
			$gateway->to = array( $recipient );
			$gateway->msg = $message;
			$gateway->messageVariables = $variables; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- External transport contract.
			$result = $gateway->SendSMS();
			if ( ! self::accepted( $result ) ) {
				return $this->gateway_error();
			}
			return true;
		} catch ( \Throwable $error ) {
			// Provider exceptions can contain full URLs, passwords or message bodies.
			return new WP_Error( 'anar_gateway_failed', __( 'The gateway could not complete the request. Check the connection and server requirements.', 'anar-toolkit' ), array( 'delivery_uncertain' => true ) );
		}
	}
}
