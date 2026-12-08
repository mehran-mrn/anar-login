<?php
/**
 * Messenger sign-in methods use the existing OTP identity and limits.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Infrastructure\Settings;
use Anar\Login\Messaging\ProviderRegistry;
use Anar\Login\Messaging\ProviderStatus;
defined( 'ABSPATH' ) || exit;
final class MessengerSettings {
	public static function render( $value ) {
		$providers = ProviderRegistry::shared()->all();
		foreach ( array( 'telegram', 'whatsapp', 'ultramsg', 'sendappwhatsapp' ) as $key ) {
			$provider = $providers[ $key ];
			$on = in_array( $key, $value['login_methods'], true );
			?>
			<div class="anar-method" data-method="<?php echo esc_attr( $key ); ?>"><label class="anar-method__head">
				<input data-code-method type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[login_methods][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $on ); ?> aria-controls="anar-method-body-<?php echo esc_attr( $key ); ?>">
				<span class="anar-method__icon dashicons dashicons-format-chat" aria-hidden="true"></span><span class="anar-method__text"><strong><?php echo esc_html( $provider->title() ); ?></strong><small><?php echo esc_html( $provider->description() ); ?></small></span><span class="anar-method__status"><?php echo esc_html( ProviderStatus::ready( $provider ) ? __( 'Configuration complete', 'anar-toolkit' ) : __( 'Needs configuration', 'anar-toolkit' ) ); ?></span>
			</label><div class="anar-method__body" id="anar-method-body-<?php echo esc_attr( $key ); ?>" <?php echo $on ? '' : 'hidden'; ?>>
				<p><?php esc_html_e( 'The entered mobile number receives the same one-time code through each enabled mobile service.', 'anar-toolkit' ); ?></p>
				<button type="button" class="button" data-setup-target="sms" data-setup-category="messengers" data-setup-provider="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Configure connection', 'anar-toolkit' ); ?></button>
			</div></div>
			<?php
		}
	}
}
