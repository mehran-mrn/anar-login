<?php
/**
 * Review WooCommerce matches without granting sign-in rights.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Support\BillingPhones;
use Anar\Login\Support\PhoneDirectory;

defined( 'ABSPATH' ) || exit;

final class BillingTools {
	public static function register() {
		add_action( 'wp_ajax_anar_billing_scan', array( self::class, 'request' ) );
		add_action( 'show_user_profile', array( self::class, 'profile' ) );
		add_action( 'edit_user_profile', array( self::class, 'profile' ) );
		add_action( 'user_profile_update_errors', array( self::class, 'save' ), 99, 3 );
	}

	private static function allowed( $id ) {
		return current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $id ) && ( ! is_multisite() || is_super_admin() );
	}

	private static function snapshot( $id ) {
		return hash( 'sha256', wp_json_encode( array( get_user_meta( $id, 'billing_phone', true ), get_user_meta( $id, PhoneDirectory::META_KEY, true ) ) ) );
	}

	public static function profile( $user ) {
		if ( ! self::allowed( $user->ID ) ) {
			return;
		}
		$linked = get_user_meta( $user->ID, PhoneDirectory::META_KEY, true );
		$billing = get_user_meta( $user->ID, 'billing_phone', true );
		$source = get_user_meta( $user->ID, '_anar_link_source', true );
		$sources = array(
			'admin' => __( 'Verified by administrator', 'anar-toolkit' ),
			'admin-billing' => __( 'Billing number verified by administrator', 'anar-toolkit' ),
			'otp' => __( 'Verified at sign-in', 'anar-toolkit' ),
			'account_change' => __( 'Verified in account security', 'anar-toolkit' ),
			'digits_phone' => 'Digits',
			'digits-migration' => 'Digits',
			'mrn_forms' => 'MRN Forms',
			'game_verification' => __( 'Verified in a game', 'anar-toolkit' ),
		);
		wp_nonce_field( 'anar-profile-' . $user->ID . '-' . self::snapshot( $user->ID ), 'anar_phone_nonce', false );
		?>
		<h2 id="anar-phone"><?php esc_html_e( 'Anar sign-in details', 'anar-toolkit' ); ?></h2>
		<p><?php esc_html_e( 'Sign-in number', 'anar-toolkit' ); ?> <bdi><?php echo esc_html( $linked ?: '—' ); ?></bdi>
		<?php echo esc_html( $linked ? ( $sources[ $source ] ?? __( 'Previously linked', 'anar-toolkit' ) ) : __( 'Not linked', 'anar-toolkit' ) ); ?></p>
		<p><?php esc_html_e( 'Billing number', 'anar-toolkit' ); ?> <bdi><?php echo esc_html( $billing ); ?></bdi></p>
		<?php if ( get_current_user_id() === (int) $user->ID ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'action', 'anar_security', wp_login_url() ) ); ?>"><?php esc_html_e( 'Account security', 'anar-toolkit' ); ?></a>
		<?php elseif ( ! user_can( $user, 'manage_options' ) ) : ?>
			<p><label><?php esc_html_e( 'New mobile number', 'anar-toolkit' ); ?> <input type="tel" dir="ltr" autocomplete="off" name="anar_manual_phone"></label></p>
			<?php if ( $billing ) : ?>
				<p><label><input type="checkbox" name="anar_use_billing" value="1"> <?php esc_html_e( 'Use the saved billing number', 'anar-toolkit' ); ?></label></p>
			<?php endif; ?>
			<p><label><input type="checkbox" name="anar_owner_checked" value="1"> <?php esc_html_e( 'I verified the account owner and control of this number independently. Replace the sign-in number and end existing sessions.', 'anar-toolkit' ); ?></label></p>
		<?php endif; ?>
		<?php
	}

	public static function save( $errors, $update, $user ) {
		if ( ! $update || $errors->has_errors() || empty( $_POST['anar_phone_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['anar_phone_nonce'] ) ), 'anar-profile-' . $user->ID . '-' . self::snapshot( $user->ID ) ) ) {
			if ( ! empty( $_POST['anar_manual_phone'] ) || ! empty( $_POST['anar_use_billing'] ) ) {
				$errors->add( 'anar_review', __( 'Reload the profile and review the current numbers before saving.', 'anar-toolkit' ) );
			}
			return;
		}
		$id = (int) $user->ID;
		if ( ! self::allowed( $id ) || get_current_user_id() === $id || user_can( $id, 'manage_options' ) || ( empty( $_POST['anar_manual_phone'] ) && empty( $_POST['anar_use_billing'] ) ) ) {
			return;
		}
		$billing = ! empty( $_POST['anar_use_billing'] );
		$raw = $billing ? get_user_meta( $id, 'billing_phone', true ) : sanitize_text_field( wp_unslash( $_POST['anar_manual_phone'] ) );
		$phone = BillingPhones::normalize( $raw );
		if ( empty( $_POST['anar_owner_checked'] ) || ! $phone || ( $billing && ! empty( $_POST['anar_manual_phone'] ) ) || array() !== BillingPhones::matches( $phone, $id ) ) {
			$errors->add( 'anar_review', __( 'Choose one valid, unique number and confirm ownership before linking.', 'anar-toolkit' ) );
			return;
		}
		$result = PhoneDirectory::claim( $id, $phone, $billing ? 'admin-billing' : 'admin' );
		if ( is_wp_error( $result ) ) {
			$errors->add( 'anar_review', $result->get_error_message() );
		} else {
			\WP_Session_Tokens::get_instance( $id )->destroy_all();
		}
	}

	public static function render() {
		if ( ! class_exists( 'WooCommerce' ) || is_multisite() || ! current_user_can( 'edit_users' ) ) {
			return;
		}
		$labels = array(
			'ready' => __( 'Ready for verification', 'anar-toolkit' ),
			'linked' => __( 'Already linked to Anar', 'anar-toolkit' ),
			'other' => __( 'Existing Digits record', 'anar-toolkit' ),
			'missing' => __( 'No billing number', 'anar-toolkit' ),
			'invalid' => __( 'Invalid billing number', 'anar-toolkit' ),
			'review' => __( 'Shared or conflicting number', 'anar-toolkit' ),
			'pending' => __( 'Awaiting owner verification', 'anar-toolkit' ),
		);
		?>
		<section class="anar-card" data-billing-tools="<?php echo esc_attr( wp_json_encode( $labels ) ); ?>">
			<h2><?php esc_html_e( 'WooCommerce mobile matching', 'anar-toolkit' ); ?></h2>
			<p><?php esc_html_e( 'Scan first. Sync suggests matching numbers in account security for verification. It never grants access or overwrites linked numbers. Pause and resume in this tab.', 'anar-toolkit' ); ?></p>
			<button type="button" class="button button-primary" data-scan><?php esc_html_e( 'Scan billing numbers', 'anar-toolkit' ); ?></button>
			<button type="button" class="button" data-pause disabled><?php esc_html_e( 'Pause', 'anar-toolkit' ); ?></button>
			<button type="button" class="button" data-resume disabled><?php esc_html_e( 'Resume', 'anar-toolkit' ); ?></button>
			<button type="button" class="button" data-sync disabled><?php esc_html_e( 'Sync eligible suggestions', 'anar-toolkit' ); ?></button>
			<button type="button" class="button" data-export disabled><?php esc_html_e( 'Export review CSV', 'anar-toolkit' ); ?></button>
			<p role="status"></p><ul></ul>
		</section>
		<?php
	}

	public static function request() {
		global $wpdb;
		check_ajax_referer( 'anar-user-tools', 'nonce' );
		if ( ! class_exists( 'WooCommerce' ) || is_multisite() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_users' ) || ! current_user_can( 'list_users' ) ) {
			wp_send_json_error( null, 403 );
		}
		$apply = isset( $_POST['batch'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['batch'] ) ), true ) : null;
		$cursor = isset( $_POST['cursor'] ) ? absint( $_POST['cursor'] ) : 0;
		$ids = is_array( $apply ) ? array_map( 'absint', array_slice( array_keys( $apply ), 0, 100 ) ) : $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE ID > %d ORDER BY ID LIMIT 100', $wpdb->users, $cursor ) );
		if ( $wpdb->last_error ) {
			wp_send_json_error();
		}
		update_meta_cache( 'user', $ids );
		$rows = array();
		foreach ( $ids as $id ) {
			if ( ! self::allowed( $id ) ) {
				continue;
			}
			$raw = get_user_meta( $id, 'billing_phone', true );
			$phone = BillingPhones::normalize( $raw );
			$key = BillingPhones::fingerprint( $phone );
			$canonical = get_user_meta( $id, PhoneDirectory::META_KEY, true );
			$legacy = get_user_meta( $id, 'digits_phone', true ) ?: get_user_meta( $id, 'digits_phone_no', true );
			$owner = BillingPhones::normalize( $canonical ?: $legacy );
			$status = $phone ? 'ready' : ( $raw ? 'invalid' : 'missing' );
			if ( $canonical || $legacy ) {
				$status = $canonical ? 'linked' : 'other';
				if ( $raw && ( ! $phone || $phone !== $owner ) ) {
					$status = 'review';
				}
			}
			if ( count( get_user_meta( $id, 'billing_phone', false ) ) > 1 ) {
				$status = 'review';
			}
			if ( is_array( $apply ) && 'ready' === $status ) {
				if ( ! hash_equals( $key, (string) ( $apply[ $id ] ?? '' ) ) ) {
					$status = 'review';
				} else {
					update_user_meta( $id, BillingPhones::PENDING, $key );
					$status = hash_equals( $key, (string) get_user_meta( $id, BillingPhones::PENDING, true ) ) ? 'pending' : 'review';
				}
			}
			$rows[] = array( 'id' => (int) $id, 'key' => $key, 'owner' => BillingPhones::fingerprint( $owner ), 'status' => $status );
		}
		wp_send_json_success( array( 'rows' => $rows, 'cursor' => (int) end( $ids ), 'done' => count( $ids ) < 100 ) );
	}
}
