<?php
/**
 * Store support conversations on the customer site.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;

// One non-autoloaded option per conversation, scoped to this blog and product.
return static function ( $product ) {
	$action = 'mrns_local_' . $product;
	add_action(
		'wp_ajax_' . $action,
		static function () use ( $action, $product ) {
			global $wpdb;
			check_ajax_referer( $action );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( '', '', array( 'response' => 403 ) );
			}
			$data   = json_decode( file_get_contents( 'php://input' ), true );
			$op     = $data['op'] ?? '';
			$prefix = $action . '_';
			$fail   = static function ( $message ) {
				wp_send_json( array( 'message' => $message ), 400 );
			};
			if ( 'list' === $op ) {
				// Fetch current option names only. Individual tickets use the options cache.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$keys   = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s",
						$wpdb->esc_like( $prefix ) . '%'
					)
				);
				$items  = array();
				$counts = array(
					'history' => 0,
					'active'  => 0,
				);
				$state  = $data['state'] ?? 'active';
				$q      = sanitize_text_field( $data['q'] ?? '' );
				foreach ( $keys as $key ) {
					$record = get_option( $key );
					if ( empty( $record['ticket'] ) ) {
						continue;
					}
					$ticket = $record['ticket'];
					$counts['history']++;
					if ( 'closed' !== $ticket['state'] ) {
						$counts['active']++;
					}
					if ( 'active' === $state ? 'closed' === $ticket['state'] :
					( 'history' !== $state && $state !== $ticket['state'] ) ) {
						continue;
					}
					if ( '' !== $q && false === stripos( $ticket['id'] . ' ' . $ticket['subject'] . "\n" . implode( "\n", array_column( $record['messages'], 'body' ) ), $q ) ) {
						continue;
					}
					$items[] = $ticket;
				}
				usort(
					$items,
					static function ( $a, $b ) {
						$order = strcmp( $b['updated'], $a['updated'] );
						return $order ? $order : (int) $b['id'] <=> (int) $a['id'];
					}
				);
				wp_send_json(
					array(
						'items'  => array_slice( $items, absint( $data['offset'] ?? 0 ), 20 ),
						'total'  => count( $items ),
						'counts' => $counts,
					)
				);
			}
			if ( ! in_array( $op, array( 'read', 'reply', 'new', 'news' ), true ) ) {
				$fail( 'درخواست نامعتبر است.' );
			}
			$payload = array(
				'product' => $product,
				'op'      => 'news' === $op ? 'news' : 'local_' . $op,
			);
			if ( 'new' === $op ) {
				$user     = wp_get_current_user();
				$payload += array(
					'name'    => $user->display_name,
					'email'   => $user->user_email,
					'site'    => home_url( '/' ),
					'subject' => sanitize_text_field( $data['subject'] ?? '' ),
				);
			} elseif ( 'news' !== $op ) {
				$id     = absint( $data['id'] ?? 0 );
				$record = get_option( $prefix . $id );
				if ( empty( $record['access'] ) ) {
					$fail( 'تیکت در این سایت پیدا نشد.' );
				}
				$payload += array(
					'id'     => (string) $id,
					'email'  => $record['email'],
					'access' => $record['access'],
				);
			}
			if ( 'new' === $op || 'reply' === $op ) {
				$payload['body'] = sanitize_textarea_field( $data['body'] ?? '' );
			}
			$response = wp_remote_post(
				'https://mrnwp.ir/wp-json/mrns/v1/support',
				array(
					'user-agent'  => 'MRN Support',
					'timeout'     => 20,
					'redirection' => 0,
					'headers'     => array( 'Content-Type' => 'application/json' ),
					'body'        => wp_json_encode( $payload ),
				)
			);
			$result   = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $result ) ) {
				if ( 'read' === $op ) {
					wp_send_json(
						array(
							'ticket'   => $record['ticket'],
							'messages' => $record['messages'],
							'cached'   => true,
						)
					);
				}
				$fail( $result['message'] ?? 'ارتباط با پشتیبانی برقرار نشد.' );
			}
			if ( 'news' === $op ) {
				wp_send_json( array( 'news' => $result['news'] ?? array() ) );
			}
			if ( 'read' === $op ) {
				if ( (int) ( $result['ticket']['id'] ?? 0 ) !== $id || ! is_array( $result['messages'] ?? null ) ) {
					$fail( 'پاسخ نامعتبر است.' );
				}
				$record['ticket']   = $result['ticket'];
				$record['messages'] = $result['messages'];
				update_option( $prefix . $id, $record, false );
				wp_send_json(
					array(
						'ticket'   => $record['ticket'],
						'messages' => $record['messages'],
					)
				);
			}
			if ( 'new' === $op ) {
				$id = absint( $result['id'] ?? 0 );
				if ( ! $id || empty( $result['access'] ) ) {
					$fail( 'پاسخ نامعتبر است.' );
				}
				$record = array(
					'access'   => $result['access'],
					'email'    => $payload['email'],
					'messages' => array(),
					'ticket'   => array(
						'id'      => $id,
						'site'    => $payload['site'],
						'product' => $product,
						'subject' => $payload['subject'],
					),
				);
			}
			$record['ticket']['state']   = 'new' === $op ? 'open' : 'working';
			$record['ticket']['updated'] = $result['updated'];
			$record['messages'][]        = array(
				'team'    => 0,
				'body'    => $payload['body'],
				'created' => $result['updated'],
			);
			if ( ! update_option( $prefix . $id, $record, false ) ) {
				$fail( "تیکت شماره $id ارسال شد اما ذخیره محلی انجام نشد." );
			}
			wp_send_json( array( 'id' => $id ) );
		}
	);
};
