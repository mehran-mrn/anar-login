<?php
/**
 * Every sign-in method in one place: SMS, email, Bale and Google, each with its
 * status and the settings it needs. Shared credentials stay in Service providers.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Messaging\ProviderRegistry;
use Anar\Login\Messaging\ProviderStatus;

defined( 'ABSPATH' ) || exit;

final class SignInMethods {
	/**
	 * Local readiness of each method, without contacting any service.
	 *
	 * @param array<string,mixed> $value Settings.
	 * @return array<string,array{ready:bool,status:string}>
	 */
	public static function status( array $value ) {
		$providers = ProviderRegistry::shared()->all();
		$sms = $providers[ $value['sms_provider'] ] ?? null;
		$bale = $providers['bale'] ?? null;
		$sms_ready = $sms && ProviderStatus::ready( $sms );
		$bale_ready = $bale && ProviderStatus::ready( $bale );
		$google_ready = Settings::google_configured( $value );
		/* translators: %s: SMS provider name. */
		$sms_label = $sms_ready ? sprintf( __( 'Connected: %s', 'anar-toolkit' ), $sms->title() ) : __( 'Needs an SMS provider connection', 'anar-toolkit' );
		return array(
			'sms'    => array( 'ready' => (bool) $sms_ready, 'status' => $sms_label ),
			'email'  => array( 'ready' => true, 'status' => __( 'Uses the site email service', 'anar-toolkit' ) ),
			'bale'   => array( 'ready' => (bool) $bale_ready, 'status' => $bale_ready ? __( 'Bale connected', 'anar-toolkit' ) : __( 'Needs the Bale connection', 'anar-toolkit' ) ),
			'google' => array( 'ready' => $google_ready, 'status' => $google_ready ? __( 'Client ID and secret saved', 'anar-toolkit' ) : __( 'Needs a Client ID and secret', 'anar-toolkit' ) ),
		);
	}

	/** Method labels, in display order. */
	public static function labels() {
		return array(
			'sms'    => __( 'SMS', 'anar-toolkit' ),
			'email'  => __( 'Email', 'anar-toolkit' ),
			'bale'   => __( 'Bale', 'anar-toolkit' ),
			'google' => __( 'Google', 'anar-toolkit' ),
		);
	}

	public static function render( array $value ) {
		$methods = $value['login_methods'];
		$status = self::status( $value );
		$details = array(
			'sms'    => array( 'smartphone', __( 'A one-time code is sent to the mobile number.', 'anar-toolkit' ) ),
			'email'  => array( 'email-alt', __( 'A one-time code is sent to the email address.', 'anar-toolkit' ) ),
			'bale'   => array( 'format-chat', __( 'The same mobile code is delivered in the Bale messenger.', 'anar-toolkit' ) ),
			'google' => array( 'google', __( 'Sign in with a Google account, alone or alongside other methods.', 'anar-toolkit' ) ),
		);
		// Without the sign-in capability these values are kept, not offered.
		$offered = \Anar\Login\Infrastructure\Features::enabled( 'login' );
		?>
		<div class="anar-card anar-methods" data-login-methods <?php echo $offered ? '' : 'hidden'; ?>>
			<h3><?php esc_html_e( 'How customers sign in', 'anar-toolkit' ); ?><?php Help::button( __( 'SMS and Bale send the same code to the entered mobile number. Email sends a code only to the email address entered by the customer. Google adds a separate button and needs no code.', 'anar-toolkit' ) ); ?></h3>
			<p class="anar-methods__intro"><?php esc_html_e( 'To stop SMS sign-in, enable another method and turn off SMS here. To keep your current login form, disable the sign-in module under Features. Other modules remain available.', 'anar-toolkit' ); ?></p>
			<input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[login_methods_present]" value="1">
			<fieldset class="anar-method-list">
				<legend class="screen-reader-text"><?php esc_html_e( 'Sign-in methods', 'anar-toolkit' ); ?></legend>
				<?php
				foreach ( self::labels() as $key => $label ) :
					$on = 'google' === $key ? ! empty( $value['google_enabled'] ) && $status[ $key ]['ready'] : in_array( $key, $methods, true );
					$name = 'google' === $key ? Settings::OPTION_KEY . '[google_enabled]' : Settings::OPTION_KEY . '[login_methods][]';
					$input_value = 'google' === $key ? '1' : $key;
					$state = $status[ $key ];
					?>
					<div class="anar-method <?php echo $on ? 'is-on' : ''; ?>" id="anar-method-<?php echo esc_attr( $key ); ?>" data-method="<?php echo esc_attr( $key ); ?>">
						<label class="anar-method__head">
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $input_value ); ?>" <?php checked( $on ); ?> <?php disabled( 'google' === $key && ! $state['ready'] ); ?> <?php echo 'google' === $key ? '' : 'data-code-method'; ?> aria-controls="anar-method-body-<?php echo esc_attr( $key ); ?>" <?php echo 'google' === $key ? 'aria-describedby="anar-google-setup-hint"' : ''; ?>>
							<span class="anar-method__icon dashicons dashicons-<?php echo esc_attr( $details[ $key ][0] ); ?>" aria-hidden="true"></span>
							<span class="anar-method__text"><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $details[ $key ][1] ); ?></small></span>
							<span class="anar-method__status <?php echo $state['ready'] ? 'is-ready' : 'needs-setup'; ?>" data-method-status><?php echo esc_html( ( $state['ready'] ? '✓ ' : '⚠ ' ) . $state['status'] ); ?></span>
						</label>
						<div class="anar-method__body" id="anar-method-body-<?php echo esc_attr( $key ); ?>" <?php echo $on || 'google' === $key ? '' : 'hidden'; ?>>
							<?php
							$body = 'body_' . $key;
							self::$body( $value, $state );
							?>
						</div>
					</div>
				<?php endforeach; ?>
				<?php MessengerSettings::render( $value ); ?>
			</fieldset>
			<?php SocialSettings::render( $value ); ?>
			<?php InternationalSettings::render( $value ); ?>
			<p class="anar-message-warning" data-login-methods-required hidden role="status"><?php esc_html_e( 'Choose at least one sign-in method: SMS, Email, Bale or configured Google.', 'anar-toolkit' ); ?></p>
		</div>
		<?php
	}

	private static function body_sms( array $value, array $state ) {
		?>
		<p><?php esc_html_e( 'All SMS features share the provider chosen in Service providers.', 'anar-toolkit' ); ?></p>
		<div class="anar-method__actions">
			<button type="button" class="button" data-setup-target="sms" data-setup-category="sms"><?php echo esc_html( $state['ready'] ? __( 'Change SMS provider', 'anar-toolkit' ) : __( 'Connect an SMS provider', 'anar-toolkit' ) ); ?></button>
			<a class="button" data-message-open href="<?php echo esc_url( MessageCenter::url( 'login_otp', 'login' ) ); ?>"><?php esc_html_e( 'Edit the sign-in SMS', 'anar-toolkit' ); ?></a>
		</div>
		<?php
	}

	private static function body_email( array $value, array $state ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared body signature.
		?>
		<p><?php esc_html_e( 'Email is sent with the standard wp_mail function and is compatible with SMTP plugins.', 'anar-toolkit' ); ?></p>
		<div class="anar-field-row anar-field-row--stack">
			<label for="anar-email-subject"><strong><?php esc_html_e( 'Email subject', 'anar-toolkit' ); ?></strong></label>
			<input id="anar-email-subject" type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[email_subject]" value="<?php echo esc_attr( $value['email_subject'] ); ?>">
		</div>
		<div class="anar-field-row anar-field-row--stack">
			<label for="anar-email-message"><strong><?php esc_html_e( 'Email message', 'anar-toolkit' ); ?></strong></label>
			<textarea id="anar-email-message" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[email_message]" rows="4"><?php echo esc_textarea( $value['email_message'] ); ?></textarea>
			<div class="anar-placeholders"><code>{code}</code><code>{site}</code><code>{minutes}</code></div>
		</div>
		<?php
	}

	private static function body_bale( array $value, array $state ) {
		?>
		<p><?php esc_html_e( 'Bale sends verification codes only. No message template is needed.', 'anar-toolkit' ); ?></p>
		<div class="anar-method__actions">
			<button type="button" class="button" data-setup-target="sms" data-setup-category="messengers"><?php echo esc_html( $state['ready'] ? __( 'Bale connection settings', 'anar-toolkit' ) : __( 'Connect Bale', 'anar-toolkit' ) ); ?></button>
		</div>
		<?php
	}

	private static function body_google( array $value, array $state ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Shared body signature.
		$callback = rest_url( 'anar-login/v1/google/callback' );
		?>
		<ol class="anar-method__steps">
			<li><?php esc_html_e( 'In Google Cloud Console, create an OAuth client of type “Web application”.', 'anar-toolkit' ); ?> <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Google Cloud Console', 'anar-toolkit' ); ?><span aria-hidden="true"> ↗</span></a></li>
			<li><?php esc_html_e( 'Add this address as an authorized redirect URI:', 'anar-toolkit' ); ?>
				<span class="anar-callback"><code dir="ltr"><?php echo esc_html( $callback ); ?></code><button type="button" class="button" data-copy="<?php echo esc_attr( $callback ); ?>"><?php esc_html_e( 'Copy', 'anar-toolkit' ); ?></button></span>
			</li>
			<li><?php esc_html_e( 'Paste the Client ID and Client Secret here, then save.', 'anar-toolkit' ); ?></li>
		</ol>
		<div class="anar-fields-grid">
			<label><span>Client ID</span><input id="anar-google-id" type="text" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[google_client_id]" value="<?php echo esc_attr( $value['google_client_id'] ); ?>" dir="ltr" autocomplete="off" placeholder="…apps.googleusercontent.com"></label>
			<label><span>Client Secret</span><input id="anar-google-secret" type="password" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[google_secret]" value="" dir="ltr" autocomplete="new-password" data-saved-value="<?php echo empty( $value['google_secret'] ) ? '0' : '1'; ?>" placeholder="<?php echo empty( $value['google_secret'] ) ? '' : esc_attr__( 'Saved — enter a new value to change it', 'anar-toolkit' ); ?>"></label>
		</div>
		<p id="anar-google-setup-hint" class="anar-message-warning" data-google-incomplete <?php echo $state['ready'] ? 'hidden' : ''; ?> role="status"><?php esc_html_e( 'Enter both the Client ID and the Client Secret to enable the Google sign-in switch, then save your settings.', 'anar-toolkit' ); ?></p>
		<?php GoogleSetupTest::render( $value ); ?>
		<?php
	}
}
