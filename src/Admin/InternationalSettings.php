<?php
/**
 * International phone and abuse controls.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Infrastructure\Settings;
defined( 'ABSPATH' ) || exit;
final class InternationalSettings {
	public static function render( $value ) {
		?>
		<details class="anar-card anar-advanced"><summary><?php esc_html_e( 'International numbers and verification restrictions', 'anar-toolkit' ); ?></summary>
		<label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[international_phone]" value="1" <?php checked( $value['international_phone'] ); ?>> <?php esc_html_e( 'Show country calling code selection', 'anar-toolkit' ); ?></label>
		<p><?php esc_html_e( 'International numbers use +countrycode. Existing Iranian numbers remain valid. No geolocation request or flag images are loaded.', 'anar-toolkit' ); ?></p>
		<?php foreach ( array( 'allowed_phone_prefixes' => __( 'Allowed calling codes; empty allows all (for example +98, +90, +1)', 'anar-toolkit' ), 'blocked_phones' => __( 'Blocked mobile numbers; one per line', 'anar-toolkit' ), 'blocked_email_domains' => __( 'Blocked email domains; one per line', 'anar-toolkit' ) ) as $key => $label ) : ?>
		<label class="anar-field-row anar-field-row--stack"><strong><?php echo esc_html( $label ); ?></strong><textarea dir="ltr" rows="3" name="<?php echo esc_attr( Settings::OPTION_KEY . '[' . $key . ']' ); ?>"><?php echo esc_textarea( $value[ $key ] ); ?></textarea></label>
		<?php endforeach; ?></details>
		<?php
	}
}
