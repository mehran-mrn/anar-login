<?php
/**
 * Collapsed OAuth settings.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Auth\SocialAuth;
use Anar\Login\Infrastructure\Settings;
defined( 'ABSPATH' ) || exit;
final class SocialSettings {
	public static function render( $value ) {
		?>
		<div class="anar-card"><h3><?php esc_html_e( 'More social sign-in services', 'anar-toolkit' ); ?></h3>
		<?php
		foreach ( SocialAuth::providers() as $key => $label ) :
			$c = $value['social_accounts'][ $key ] ?? array();
			?>
		<details class="anar-advanced"><summary><?php echo esc_html( $label ); ?><?php echo SocialAuth::ready( $key, $value ) ? ' ✓' : ''; ?></summary>
			<label><input data-social-enabled type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY . '[social_accounts][' . $key . '][enabled]' ); ?>" value="1" <?php checked( ! empty( $c['enabled'] ) ); ?>> <?php esc_html_e( 'Enable sign-in', 'anar-toolkit' ); ?></label>
			<p><?php esc_html_e( 'Create a web OAuth application with this provider and register this exact callback URL:', 'anar-toolkit' ); ?></p><code dir="ltr"><?php echo esc_html( SocialAuth::callback_url( $key ) ); ?></code>
			<div class="anar-fields-grid">
			<?php foreach ( array( 'client_id' => 'Client ID / App ID', 'secret' => 'Client Secret / App Secret' ) as $field => $title ) : ?>
			<label><span><?php echo esc_html( $title ); ?></span><input type="<?php echo 'secret' === $field ? 'password' : 'text'; ?>" name="<?php echo esc_attr( Settings::OPTION_KEY . '[social_accounts][' . $key . '][' . $field . ']' ); ?>" value="<?php echo 'secret' === $field ? '' : esc_attr( $c[ $field ] ?? '' ); ?>" dir="ltr" autocomplete="off" placeholder="<?php echo 'secret' === $field && ! empty( $c['secret'] ) ? esc_attr__( 'Saved — enter a new value to change it', 'anar-toolkit' ) : ''; ?>"></label>
			<?php endforeach; ?>
			<?php
			if ( 'facebook' === $key ) :
				?>
				<label><span>Graph API version</span><input type="text" name="<?php echo esc_attr( Settings::OPTION_KEY . '[social_accounts][' . $key . '][version]' ); ?>" value="<?php echo esc_attr( $c['version'] ?? '' ); ?>" placeholder="v23.0" pattern="v[0-9]+\.[0-9]+" dir="ltr"></label><?php endif; ?>
			</div>
		</details>
		<?php endforeach; ?>
		<details class="anar-advanced"><summary>Firebase Phone Authentication</summary>
			<p><?php esc_html_e( 'Enable Phone Authentication in your Firebase project, add this site to authorized domains, and configure its billing and SMS region policy. Google reCAPTCHA and SDKs load only when the visitor chooses Firebase.', 'anar-toolkit' ); ?></p>
			<label><input data-social-enabled type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[firebase][enabled]" value="1" <?php checked( ! empty( $value['firebase']['enabled'] ) ); ?>> <?php esc_html_e( 'Enable sign-in', 'anar-toolkit' ); ?></label>
			<div class="anar-fields-grid"><?php foreach ( array( 'api_key' => 'Web API key (public)', 'project_id' => 'Project ID', 'auth_domain' => 'Auth domain' ) as $key => $label ) : ?>
			<label><span><?php echo esc_html( $label ); ?></span><input type="text" dir="ltr" name="<?php echo esc_attr( Settings::OPTION_KEY . '[firebase][' . $key . ']' ); ?>" value="<?php echo esc_attr( $value['firebase'][ $key ] ); ?>"></label>
			<?php endforeach; ?></div>
		</details></div>
		<?php
	}
}
