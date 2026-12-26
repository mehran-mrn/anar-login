<?php
/**
 * Optional order alerts for administrator chats.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Commerce;

defined( 'ABSPATH' ) || exit;

final class AdminBots {
	const HOSTS = array(
		'telegram' => 'https://api.telegram.org/bot',
		'bale'     => 'https://tapi.bale.ai/bot',
	);

	public static function deliver( $repository, $job, $order, $config ) {
		global $wpdb;
		list( , $service, $id ) = array_pad( explode( ':', $job->recipient, 3 ), 3, '' );
		$bot = $config['bots'][ $service ] ?? array();
		if ( ! isset( self::HOSTS[ $service ] ) || empty( $bot['token'] ) || ! in_array( $id, $bot['ids'], true ) || ! in_array( $job->event, Settings::ADMIN_EVENTS, true ) ) {
			$repository->finish( $job->id, 'cancelled', 'bot_disabled' );
			return;
		}
		$wpdb->update( $repository->table( 'messages' ), array( 'provider' => $service . '_bot' ), array( 'id' => $job->id ) );
		$text = get_bloginfo( 'name' ) . "\n" . Dashboard::labels()[ $job->event ] . ' #' . $order->get_order_number() . "\n" . $order->get_total() . ' ' . $order->get_currency();
		$status = self::send( $service, $bot['token'], $id, $text );
		$repository->finish( $job->id, $status, 'accepted' === $status ? '' : 'bot_' . $status );
	}

	public static function send( $service, $token, $id, $text ) {
		$response = wp_safe_remote_request(
			self::HOSTS[ $service ] . $token . '/sendMessage',
			array(
				'method' => 'POST',
				'timeout' => 5,
				'redirection' => 0,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body' => wp_json_encode( array( 'chat_id' => $id, 'text' => $text ) ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return 'uncertain';
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && true === ( $body['ok'] ?? null ) ) {
			return 'accepted';
		}
		return ( $code >= 400 && $code < 500 ) || false === ( $body['ok'] ?? null ) ? 'failed' : 'uncertain';
	}
}
