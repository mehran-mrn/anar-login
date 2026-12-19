<?php
/**
 * An optional guide to the existing controls, with an inert shared-form preview.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Frontend\Shortcodes;
use Anar\Login\Infrastructure\Settings;

defined( 'ABSPATH' ) || exit;

final class LoginSetup {
	public static function design( $draft ) {
		$draft = array_filter( $draft, 'is_string' );
		$result = array();
		foreach ( array( 'brand_color', 'form_background', 'form_text_color', 'form_border_color' ) as $key ) {
			if ( isset( $draft[ $key ] ) && sanitize_hex_color( $draft[ $key ] ) ) {
				$result[ $key ] = $draft[ $key ];
			}
		}
		foreach ( array( 'form_radius', 'form_input_radius', 'form_border_width' ) as $key ) {
			if ( isset( $draft[ $key ] ) ) {
				$result[ $key ] = max( 0, min( 'form_border_width' === $key ? 5 : 48, (int) $draft[ $key ] ) );
			}
		}
		if ( in_array( $draft['form_preset'] ?? '', Settings::FORM_PRESETS, true ) ) {
			$result['form_preset'] = $draft['form_preset'];
		}
		if ( in_array( $draft['form_logo'] ?? '', array( 'site', 'icon', 'none', 'custom' ), true ) ) {
			$result['form_logo'] = $draft['form_logo'];
			if ( 'custom' === $draft['form_logo'] && isset( $draft['form_logo_url'] ) ) {
				$result['form_logo_url'] = esc_url_raw( $draft['form_logo_url'], array( 'https', 'http' ) );
			}
		}
		return array_merge( $result, \Anar\Login\Frontend\FormStyle::design( $draft ) );
	}

	/**
	 * Saved-state checklist: each step says whether it is done and links to the one place that finishes it.
	 *
	 * @param array<string,mixed> $value Settings.
	 * @return array<int,array<string,mixed>>
	 */
	public static function steps( array $value ) {
		$methods = $value['login_methods'];
		$status = SignInMethods::status( $value );
		$labels = SignInMethods::labels();
		$providers = \Anar\Login\Messaging\ProviderRegistry::shared()->all();
		foreach ( Settings::messengers() as $key ) {
			if ( isset( $providers[ $key ] ) ) {
				$labels[ $key ] = $providers[ $key ]->title();
				$status[ $key ] = array( 'ready' => \Anar\Login\Messaging\ProviderStatus::ready( $providers[ $key ] ), 'status' => __( 'Needs configuration', 'anar-toolkit' ) );
			}
		}
		foreach ( \Anar\Login\Auth\SocialAuth::providers() as $key => $label ) {
			if ( ! empty( $value['social_accounts'][ $key ]['enabled'] ) ) {
				$methods[] = $key;
				$labels[ $key ] = $label;
				$status[ $key ] = array( 'ready' => \Anar\Login\Auth\SocialAuth::ready( $key, $value ), 'status' => __( 'Needs configuration', 'anar-toolkit' ) );
			}
		}
		if ( ! empty( $value['firebase']['enabled'] ) ) {
			$methods[] = 'firebase';
			$labels['firebase'] = 'Firebase';
			$status['firebase'] = array( 'ready' => \Anar\Login\Auth\FirebaseAuth::ready( $value ), 'status' => __( 'Needs configuration', 'anar-toolkit' ) );
		}

		$enabled = array_intersect_key( $labels, array_flip( $methods ) );
		if ( ! empty( $value['google_enabled'] ) ) {
			$enabled['google'] = $labels['google'];
		}
		$missing = array();
		foreach ( array_keys( $enabled ) as $key ) {
			if ( ! $status[ $key ]['ready'] ) {
				$missing[ $key ] = $status[ $key ]['status'];
			}
		}
		$first_missing = (string) key( $missing );
		$connect_action = array( 'general', __( 'Open sign-in methods', 'anar-toolkit' ), '' );
		if ( in_array( $first_missing, Settings::mobile_methods(), true ) ) {
			$connect_action = array( 'sms', __( 'Open service providers', 'anar-toolkit' ), 'sms' === $first_missing ? 'sms' : 'messengers' );
		}
		$message_errors = in_array( 'sms', $methods, true ) ? \Anar\Login\Messaging\MessageSettings::errors( 'login_otp', \Anar\Login\Messaging\MessageSettings::get( 'login_otp' ) ) : array();
		$places = array();
		if ( ! empty( $value['replace_theme_login'] ) ) {
			$places[] = __( 'Theme login', 'anar-toolkit' );
		}
		if ( ! empty( $value['replace_wp_login'] ) ) {
			$places[] = 'wp-login.php';
		}
		if ( ! empty( $value['login_page_enabled'] ) ) {
			$places[] = __( 'Dedicated sign-in page', 'anar-toolkit' );
		} elseif ( ! empty( $value['popup_enabled'] ) ) {
			$places[] = __( 'Login popup', 'anar-toolkit' );
		}
		if ( \Anar\Login\Integrations\WooCommerce::active() && 'off' !== $value['wc_account_mode'] ) {
			$places[] = __( 'WooCommerce My Account', 'anar-toolkit' );
		}
		$list = function_exists( 'wp_sprintf_l' ) ? wp_sprintf_l( '%l', array_values( $enabled ) ) : implode( ', ', $enabled );
		return array(
			array(
				'done'   => true,
				'title'  => __( 'Choose sign-in methods', 'anar-toolkit' ),
				/* translators: %s: List of enabled sign-in methods. */
				'detail' => sprintf( __( 'Enabled: %s', 'anar-toolkit' ), $list ),
				'action' => array( 'general', __( 'Change methods', 'anar-toolkit' ), '' ),
			),
			array(
				'done'   => ! $missing,
				'title'  => __( 'Connect each method', 'anar-toolkit' ),
				'detail' => $missing ? implode( ' · ', $missing ) : __( 'Every enabled method has the connection it needs.', 'anar-toolkit' ),
				'action' => $connect_action,
			),
			array(
				'done'   => ! $message_errors,
				'title'  => __( 'Prepare the sign-in message', 'anar-toolkit' ),
				'detail' => in_array( 'sms', $methods, true ) ? ( $message_errors ? implode( ' ', array_unique( $message_errors ) ) : __( 'The sign-in SMS is configured.', 'anar-toolkit' ) ) : __( 'No SMS message is needed for the enabled methods.', 'anar-toolkit' ),
				'action' => in_array( 'sms', $methods, true ) ? array( 'message', __( 'Edit the sign-in SMS', 'anar-toolkit' ), '' ) : null,
			),
			array(
				'done'   => null,
				'title'  => __( 'Test a real sign-in', 'anar-toolkit' ),
				'detail' => ! $methods && ! empty( $value['google_enabled'] ) ? __( 'Use Test Google sign-in in the Google card, then check the customer form in a private window.', 'anar-toolkit' ) : __( 'Send a test to your own phone, then sign in from a private window with each enabled method. A provider acceptance does not confirm receipt on the phone.', 'anar-toolkit' ),
				'action' => ! $methods && ! empty( $value['google_enabled'] ) ? array( 'general', __( 'Open sign-in methods', 'anar-toolkit' ), '' ) : array( 'test', __( 'Open test center', 'anar-toolkit' ), '' ),
			),
			array(
				'done'   => (bool) $places,
				'title'  => __( 'Show the form on your site', 'anar-toolkit' ),
				/* translators: %s: List of places that show the sign-in form. */
				'detail' => $places ? sprintf( __( 'Shown in: %s', 'anar-toolkit' ), implode( ' · ', $places ) ) : __( 'The form is not placed anywhere yet. Replace the theme login, enable the popup or add a shortcode to a page.', 'anar-toolkit' ),
				'action' => array( 'display', __( 'Open form and display', 'anar-toolkit' ), '' ),
			),
		);
	}

	public static function render( array $value ) {
		$steps = self::steps( $value );
		$required = array_filter(
			$steps,
			static function ( $step ) {
				return null !== $step['done'];
			}
		);
		$done = count( array_filter( array_column( $required, 'done' ) ) );
		?>
		<div data-login-setup>
			<div class="anar-start">
				<h2><?php esc_html_e( 'Set up login and registration', 'anar-toolkit' ); ?></h2>
				<?php if ( empty( $value['mrn_registration_form'] ) ) : ?>
					<p><?php esc_html_e( 'Start a draft with registration and a login popup. Existing sign-in methods stay enabled. Review and save to publish.', 'anar-toolkit' ); ?></p>
					<div class="anar-quick-actions">
						<button class="button button-primary" type="button" data-quick="sms" data-setup-target="general"><?php esc_html_e( 'Add SMS registration', 'anar-toolkit' ); ?></button>
						<button class="button" type="button" data-quick="email" data-setup-target="general"><?php esc_html_e( 'Add email registration', 'anar-toolkit' ); ?></button>
					</div>
				<?php endif; ?>
				<div class="anar-path">
					<?php
					foreach ( array(
						array( 'general', __( 'Sign-in methods', 'anar-toolkit' ), 'sms', __( 'Connect SMS', 'anar-toolkit' ) ),
						array( 'accounts', __( 'Registration fields', 'anar-toolkit' ), 'display', __( 'Design and placement', 'anar-toolkit' ) ),
						array( 'test', __( 'Test delivery', 'anar-toolkit' ), 'preview', __( 'Preview saved form', 'anar-toolkit' ) ),
					) as $index => $item ) :
						?>
						<div><b><?php echo (int) $index + 1; ?></b>
							<button type="button" data-setup-target="<?php echo esc_attr( $item[0] ); ?>"><?php echo esc_html( $item[1] ); ?></button>
							<button type="button" <?php echo 'preview' === $item[2] ? 'data-login-preview' : 'data-setup-target="' . esc_attr( $item[2] ) . '"'; ?>><?php echo esc_html( $item[3] ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<header class="anar-section-head"><span class="dashicons dashicons-flag" aria-hidden="true"></span><div><h2><?php esc_html_e( 'Quick start', 'anar-toolkit' ); ?></h2><p><?php esc_html_e( 'Your saved sign-in setup at a glance. Each step opens the place that completes it.', 'anar-toolkit' ); ?></p></div></header>
			<div class="anar-setup-progress" role="status">
				<?php /* translators: 1: Completed steps, 2: Total steps. */ ?>
				<strong><?php echo esc_html( sprintf( __( '%1$d of %2$d steps complete', 'anar-toolkit' ), $done, count( $required ) ) ); ?></strong>
				<progress max="<?php echo esc_attr( (string) count( $required ) ); ?>" value="<?php echo esc_attr( (string) $done ); ?>"></progress>
			</div>
			<ol class="anar-checklist">
				<?php foreach ( $steps as $index => $step ) : ?>
					<?php $state = null === $step['done'] ? 'is-info' : ( $step['done'] ? 'is-done' : 'is-todo' ); ?>
					<li class="anar-checklist__item <?php echo esc_attr( $state ); ?>">
						<span class="anar-checklist__mark" aria-hidden="true"><?php echo esc_html( null === $step['done'] ? (string) ( $index + 1 ) : ( $step['done'] ? '✓' : '!' ) ); ?></span>
						<div class="anar-checklist__text">
							<strong><?php echo esc_html( $step['title'] ); ?></strong>
							<span class="screen-reader-text"><?php echo esc_html( null === $step['done'] ? __( 'Recommended', 'anar-toolkit' ) : ( $step['done'] ? __( 'Complete', 'anar-toolkit' ) : __( 'Needs attention', 'anar-toolkit' ) ) ); ?></span>
							<small><?php echo esc_html( $step['detail'] ); ?></small>
						</div>
						<?php if ( $step['action'] ) : ?>
							<?php if ( 'message' === $step['action'][0] ) : ?>
								<a class="button" data-message-open href="<?php echo esc_url( MessageCenter::url( 'login_otp', 'login' ) ); ?>"><?php echo esc_html( $step['action'][1] ); ?></a>
							<?php else : ?>
								<button type="button" class="button <?php echo false === $step['done'] ? 'button-primary' : ''; ?>" data-setup-target="<?php echo esc_attr( $step['action'][0] ); ?>" <?php echo $step['action'][2] ? 'data-setup-category="' . esc_attr( $step['action'][2] ) . '"' : ''; ?>><?php echo esc_html( $step['action'][1] ); ?></button>
							<?php endif; ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="anar-setup-actions"><button type="button" class="button" data-login-preview><?php esc_html_e( 'Preview saved form', 'anar-toolkit' ); ?></button></div>
		</div>
		<?php
	}

	public static function dialog() {
		if ( ! \Anar\Login\Infrastructure\Features::enabled( 'login' ) ) {
			return;
		}
		?>
		<dialog class="anar-login-preview" data-login-preview-dialog aria-labelledby="anar-login-preview-title">
			<header><h2 id="anar-login-preview-title"><?php esc_html_e( 'Preview saved form', 'anar-toolkit' ); ?></h2><button type="button" class="button" data-login-preview-close><?php esc_html_e( 'Close', 'anar-toolkit' ); ?></button></header>
			<p><?php esc_html_e( 'The preview shows the saved form without sending codes or signing anyone in.', 'anar-toolkit' ); ?></p>
			<iframe title="<?php esc_attr_e( 'Sign-in form preview', 'anar-toolkit' ); ?>" sandbox data-src="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=anar_login_preview' ), 'anar_login_preview' ) ); ?>"></iframe>
		</dialog>
		<?php
	}

	/** Authenticated, read-only preview; no frontend scripts or working form actions. */
	public static function preview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage these settings.', 'anar-toolkit' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'anar_login_preview' );
		nocache_headers();
		header( "Content-Security-Policy: script-src 'none'; form-action 'none'; base-uri 'none'; frame-ancestors 'self'" );
		header( 'Referrer-Policy: no-referrer' );
		// Apply only visual controls to this isolated preview request.
		$draft = isset( $_GET['design'] ) && is_array( $_GET['design'] ) ? map_deep( wp_unslash( $_GET['design'] ), 'sanitize_text_field' ) : array();
		$overrides = self::design( $draft );
		if ( $overrides ) {
			$merge = static function ( $value ) use ( $overrides ) {
				return array_replace( (array) $value, $overrides );
			};
			add_filter( 'option_' . Settings::OPTION_KEY, $merge );
			add_filter( 'default_option_' . Settings::OPTION_KEY, $merge );
		}
		$settings = new Settings();
		$html = ( new Shortcodes( $settings ) )->render_login( array( 'password_link' => $settings->get( 'popup_password_link', 0 ) ), true );
		wp_enqueue_style( 'anar-login-preview', ANAR_LOGIN_URL . 'assets/css/frontend.css', array(), ANAR_LOGIN_VERSION );
		wp_add_inline_style( 'anar-login-preview', 'body{margin:0;padding:12px;background:#f8f6f7}main{pointer-events:none}' );
		?>
		<!doctype html><html class="anar-login-preview-document" lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php esc_html_e( 'Sign-in form preview', 'anar-toolkit' ); ?></title><?php wp_print_styles( array( 'anar-login-preview', 'anar-password-reset' ) ); ?></head><body><main inert><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes every value. ?></main></body></html>
		<?php
		exit;
	}
}
