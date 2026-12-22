<?php
/**
 * Faraz SMS provider (IranPayamak pattern API).
 *
 * @package AnarLogin
 */

namespace Anar\Login\Messaging\Providers;

use Anar\Login\Messaging\AbstractProvider;

defined( 'ABSPATH' ) || exit;

final class FarazSms extends AbstractProvider {
	/** @inheritDoc */
	public function key() {
		return 'farazsms';
	}

	/** @inheritDoc */
	public function title() {
		return __( 'Faraz SMS', 'anar-toolkit' );
	}

	/** @inheritDoc */
	public function fields() {
		return array(
			'api_key'         => array( 'label' => __( 'API key', 'anar-toolkit' ), 'help' => __( 'Enter the Faraz API key for sending patterns. Legacy usernames and passwords are no longer used.', 'anar-toolkit' ) ),
			'balance_api_key' => __( 'Balance API key (optional)', 'anar-toolkit' ),
			'from'           => __( 'Sender number', 'anar-toolkit' ),
			'template_id'    => __( 'Pattern code', 'anar-toolkit' ),
			'code_parameter' => __( 'Code variable name in the pattern', 'anar-toolkit' ),
		);
	}

	/** @inheritDoc */
	public function template_credentials() {
		return array( 'api_key', 'from' );
	}

	/** @inheritDoc */
	public function send_template( $recipient, $template, $params ) {
		$config = $this->config();
		$ready  = $this->require_config( $config, $this->template_credentials() );
		if ( is_wp_error( $ready ) ) {
			return $ready;
		}

		$result = $this->http->request(
			'POST',
			'https://api.iranpayamak.com/ws/v1/sms/pattern',
			array(
				'headers' => array(
					'Api-Key'      => trim( $config['api_key'] ),
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'code'          => (string) $template,
						'attributes'    => (object) $params,
						'recipient'     => $this->local_phone( $recipient ),
						'line_number'   => (string) $config['from'],
						'number_format' => 'english',
					),
					JSON_UNESCAPED_UNICODE
				),
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$json = $result['json'];
		$data = $json['data'] ?? null;
		// IranPayamak can return either a message ID or a queued message object.
		$id = is_array( $data ) ? ( $data['id'] ?? null ) : $data;
		if ( 'success' === ( $json['status'] ?? null ) && is_numeric( $id ) && $id > 0 ) {
			return true;
		}

		return $this->gateway_error( $result['body'] );
	}
}
