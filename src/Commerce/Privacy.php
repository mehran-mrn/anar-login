<?php
/**
 * WordPress personal-data export, erasure and retention.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Commerce;

defined( 'ABSPATH' ) || exit;

final class Privacy {

	private $repository;
	private $settings;

	public function __construct( Repository $repository, Settings $settings ) {
		$this->repository = $repository;
		$this->settings   = $settings;
	}

	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'admin_init', array( $this, 'policy' ) );
	}

	public function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( __( 'Anar SMS Toolkit', 'anar-toolkit' ), '<p>' . esc_html__( 'When purchase reminders are enabled, automatic capture saves your account/checkout phone and cart without a separate checkbox and shows a notice. An optional explicit preference form is also available. We store your mobile number, optional email, consent text and timestamp, cart products, amount, currency and related order ID locally. We send your number and the configured reminder variables (which may include purchase links and order details) to our selected SMS provider. Each reminder includes a link to stop future cart and unpaid-order reminders. Payment notifications are separate service messages. Phone-bound, single-use recovery codes restore products or open WooCommerce payment; they do not log you in. Recovery code hashes, attempts, expiry and consumption timestamps are stored separately from login challenges. Unsubscribe links stop purchase reminders and optional marketing campaigns; service notices are separate. A keyed suppression identifier is retained after erasure. The store configures a 7–90 day retention period and SMS provider. Add the selected provider, its terms and privacy links, your actual retention period and the purposes of your messages to this policy before enabling the modules.', 'anar-toolkit' ) . '</p>' );
		}
	}

	public function exporters( $exporters ) {
		$exporters['anar-toolkit'] = array( 'exporter_friendly_name' => __( 'Anar purchase reminders', 'anar-toolkit' ), 'callback' => array( $this, 'export' ) );
		return $exporters;
	}

	public function erasers( $erasers ) {
		$erasers['anar-toolkit'] = array( 'eraser_friendly_name' => __( 'Anar purchase reminders', 'anar-toolkit' ), 'callback' => array( $this, 'erase' ) );
		return $erasers;
	}

	public function export( $email, $page = 1 ) {
		global $wpdb;
		$contacts = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id LIMIT 50 OFFSET %d', $this->repository->table( 'contacts' ), sanitize_email( $email ), ( max( 1, (int) $page ) - 1 ) * 50 ) );
		$data = array();
		foreach ( $contacts as $contact ) {
			$fields = array();
			foreach ( array( 'phone' => __( 'Mobile number', 'anar-toolkit' ), 'email' => __( 'Email', 'anar-toolkit' ), 'consent_text' => __( 'Consent text', 'anar-toolkit' ), 'consented_at' => __( 'Consent timestamp (UTC Unix time)', 'anar-toolkit' ), 'captured_at' => __( 'Capture timestamp (UTC Unix time)', 'anar-toolkit' ), 'capture_source' => __( 'Capture source', 'anar-toolkit' ), 'suppressed' => __( 'Reminders stopped', 'anar-toolkit' ) ) as $key => $label ) {
				$fields[] = array( 'name' => $label, 'value' => (string) $contact->$key );
			}
			$data[] = array( 'group_id' => 'anar-toolkit', 'group_label' => __( 'Anar purchase reminders', 'anar-toolkit' ), 'item_id' => 'anar-contact-' . $contact->id, 'data' => $fields );
			$carts = $wpdb->get_results( $wpdb->prepare( 'SELECT id, items, total, currency, status, order_id, recovered_order, clicked_at, created_at, updated_at FROM %i WHERE contact_id = %d ORDER BY id', $this->repository->table( 'carts' ), $contact->id ) );
			foreach ( $carts as $cart ) {
				$fields = array();
				foreach ( get_object_vars( $cart ) as $key => $value ) {
					$fields[] = array( 'name' => $key, 'value' => (string) $value );
				}
				$data[] = array( 'group_id' => 'anar-toolkit', 'group_label' => __( 'Anar purchase reminders', 'anar-toolkit' ), 'item_id' => 'anar-cart-' . $cart->id, 'data' => $fields );
			}
			$messages = $wpdb->get_results( $wpdb->prepare( 'SELECT id, event, object_id, status, error_code, attempts, created_at, updated_at FROM %i WHERE recipient = %s ORDER BY id', $this->repository->table( 'messages' ), $contact->phone ) );
			foreach ( $messages as $message ) {
				$fields = array();
				foreach ( get_object_vars( $message ) as $key => $value ) {
					$fields[] = array( 'name' => $key, 'value' => (string) $value );
				}
				$data[] = array( 'group_id' => 'anar-toolkit', 'group_label' => __( 'Anar purchase reminders', 'anar-toolkit' ), 'item_id' => 'anar-message-' . $message->id, 'data' => $fields );
			}
		}
		$payments = $this->payment_records( $email, $page );
		foreach ( $payments['messages'] as $message ) {
			$fields = array();
			foreach ( get_object_vars( $message ) as $key => $value ) {
				$fields[] = array( 'name' => $key, 'value' => (string) $value );
			}
			$data[] = array( 'group_id' => 'anar-toolkit-payments', 'group_label' => __( 'Anar payment notifications', 'anar-toolkit' ), 'item_id' => 'anar-payment-' . $message->id, 'data' => $fields );
		}
		return array( 'data' => $data, 'done' => count( $contacts ) < 50 && $payments['done'] );
	}

	public function erase( $email, $page = 1 ) {
		global $wpdb;
		$contacts = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id LIMIT 50', $this->repository->table( 'contacts' ), sanitize_email( $email ) ) );
		foreach ( $contacts as $contact ) {
			$this->erase_contact( $contact );
		}
		$payments = $this->payment_records( $email, $page );
		foreach ( $payments['messages'] as $message ) {
			$wpdb->delete( $this->repository->table( 'messages' ), array( 'id' => $message->id ) );
		}
		return array( 'items_removed' => ! empty( $contacts ) || ! empty( $payments['messages'] ), 'items_retained' => false, 'messages' => array(), 'done' => count( $contacts ) < 50 && $payments['done'] );
	}

	/** Match transaction-only recipients via WooCommerce CRUD, including HPOS orders. */
	private function payment_records( $email, $page ) {
		global $wpdb;
		$result = array( 'messages' => array(), 'done' => true );
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return $result;
		}
		$orders = wc_get_orders( array( 'billing_email' => sanitize_email( $email ), 'limit' => 50, 'page' => max( 1, (int) $page ), 'return' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
		foreach ( $orders as $order_id ) {
			$messages = $wpdb->get_results( $wpdb->prepare( "SELECT id, event, object_id, status, error_code, attempts, created_at, updated_at FROM %i WHERE object_id = %d AND event IN ('paid_customer','status_processing','status_completed','status_on-hold','status_cancelled','status_refunded','shipment_customer')", $this->repository->table( 'messages' ), $order_id ) );
			$result['messages'] = array_merge( $result['messages'], $messages );
		}
		$result['done'] = count( $orders ) < 50;
		return $result;
	}

	public function erase_phone( $phone ) {
		do_action( 'anar_toolkit_erase_phone', $phone );
		global $wpdb;
		$contact = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE phone_hash = %s', $this->repository->table( 'contacts' ), Repository::phone_hash( $phone ) ) );
		if ( $contact ) {
			$this->erase_contact( $contact );
		}
		$wpdb->delete( $this->repository->table( 'messages' ), array( 'recipient' => $phone ) );
	}

	/** Read only the local records covered by phone erasure, including inactive modules. */
	public function phone_summary( $phone ) {
		global $wpdb;
		$contact = $this->repository->contact_by_phone( $phone );
		if ( $wpdb->last_error ) {
			return new \WP_Error( 'anar_privacy_read' );
		}
		$marketing = new \Anar\Login\Marketing\Repository();
		$profile = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE phone_hash = %s', $marketing->table( 'profiles' ), Repository::phone_hash( $phone ) ) );
		if ( $wpdb->last_error ) {
			return new \WP_Error( 'anar_privacy_read' );
		}
		$counts = array( 'contact' => 0, 'carts' => 0, 'messages' => 0, 'profile' => $profile ? 1 : 0, 'campaigns' => 0 );
		if ( $contact && ( $contact->phone || $contact->email || $contact->consent_text || $contact->capture_source || $contact->consented_at || $contact->captured_at ) ) {
			$counts['contact'] = 1;
		}
		$queries = array(
			'messages' => $wpdb->prepare( 'SELECT COUNT(*) AS total, MAX(id) AS last_id, MAX(updated_at) AS modified FROM %i WHERE recipient = %s', $this->repository->table( 'messages' ), $phone ),
		);
		if ( $contact ) {
			$queries['carts'] = $wpdb->prepare( 'SELECT COUNT(*) AS total, MAX(id) AS last_id, MAX(updated_at) AS modified FROM %i WHERE contact_id = %d', $this->repository->table( 'carts' ), $contact->id );
		}
		if ( $profile ) {
			foreach ( array( 'stock', 'feedback', 'plays', 'jobs', 'orders', 'purchases', 'game_awards' ) as $table ) {
				$id = 'orders' === $table ? 'order_id' : ( 'game_awards' === $table ? 'play_id' : 'id' );
				$queries[ $table ] = $wpdb->prepare( 'SELECT COUNT(*) AS total, MAX(%i) AS last_id FROM %i WHERE profile_id = %d', $id, $marketing->table( $table ), $profile->id );
			}
			$queries['referrals'] = $wpdb->prepare( 'SELECT COUNT(*) AS total, MAX(id) AS last_id FROM %i WHERE referrer = %d OR referred = %d', $marketing->table( 'referrals' ), $profile->id, $profile->id );
		}
		$state = array( 'contact' => $contact, 'profile' => $profile );
		foreach ( $queries as $key => $query ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Every query is prepared above against fixed tables and columns.
			$row = $wpdb->get_row( $query );
			if ( $wpdb->last_error || ! $row ) {
				return new \WP_Error( 'anar_privacy_read' );
			}
			$state[ $key ] = $row;
			$counts[ in_array( $key, array( 'carts', 'messages' ), true ) ? $key : 'campaigns' ] += (int) $row->total;
		}
		return array( 'counts' => $counts, 'found' => array_sum( $counts ) > 0, 'fingerprint' => hash( 'sha256', wp_json_encode( $state ) ) );
	}

	private function erase_contact( $contact ) {
		global $wpdb;
		$this->repository->suppress( $contact->id );
		( new Coupons( $this->settings, $this->repository ) )->revoke( $contact->id );
		$wpdb->delete( $this->repository->table( 'messages' ), array( 'recipient' => $contact->phone ) );
		$wpdb->delete( $this->repository->table( 'carts' ), array( 'contact_id' => $contact->id ) );
		// Retain only the keyed suppression tombstone so a later checkout cannot restart reminders.
		$wpdb->update( $this->repository->table( 'contacts' ), array( 'phone' => '', 'email' => '', 'consent_text' => '', 'capture_source' => '', 'consented_at' => 0, 'captured_at' => 0, 'suppressed' => 1 ), array( 'id' => $contact->id ) );
	}

	public function cleanup() {
		$this->repository->cleanup( (int) $this->settings->get( 'retention' ) );
	}
}
