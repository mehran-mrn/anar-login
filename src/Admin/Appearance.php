<?php
/**
 * Compact appearance controls.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Infrastructure\Settings;

defined( 'ABSPATH' ) || exit;

final class Appearance {
	public static function render( $value ) {
		?>
		<div class="anar-field-row"><label for="anar-otp-input-style"><strong><?php esc_html_e( 'Verification code input', 'anar-toolkit' ); ?></strong></label><select id="anar-otp-input-style" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[otp_input_style]">
			<option value="single" <?php selected( $value['otp_input_style'], 'single' ); ?>><?php esc_html_e( 'One input', 'anar-toolkit' ); ?></option>
			<option value="boxes" <?php selected( $value['otp_input_style'], 'boxes' ); ?>><?php esc_html_e( 'One box per digit', 'anar-toolkit' ); ?></option>
		</select></div>
		<details class="anar-advanced"><summary><?php esc_html_e( 'Colors, borders and custom CSS', 'anar-toolkit' ); ?></summary><div class="anar-fields-grid">
			<?php foreach ( array( 'form_background' => __( 'Form background', 'anar-toolkit' ), 'form_text_color' => __( 'Text color', 'anar-toolkit' ), 'form_border_color' => __( 'Border color', 'anar-toolkit' ), 'form_radius' => __( 'Form radius (px)', 'anar-toolkit' ), 'form_border_width' => __( 'Border width (px)', 'anar-toolkit' ), 'form_input_radius' => __( 'Input radius (px)', 'anar-toolkit' ) ) as $key => $label ) : ?>
				<label><span><?php echo esc_html( $label ); ?></span><input type="<?php echo false !== strpos( $key, 'color' ) || 'form_background' === $key ? 'color' : 'number'; ?>" name="<?php echo esc_attr( Settings::OPTION_KEY . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value[ $key ] ); ?>" min="0" max="<?php echo 'form_border_width' === $key ? '5' : '48'; ?>"></label>
			<?php endforeach; ?>
			<label class="anar-fields-grid__wide"><span><?php esc_html_e( 'Custom CSS for the login popup', 'anar-toolkit' ); ?></span><textarea rows="5" dir="ltr" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[form_custom_css]" placeholder="&amp; { box-shadow: none; }&#10;&amp; .anar-btn { font-weight: 700; }"><?php echo esc_textarea( $value['form_custom_css'] ); ?></textarea><small><?php esc_html_e( 'Start every selector with &. Rules apply only inside the login popup. Flat CSS rules only; imports and external resources are not allowed.', 'anar-toolkit' ); ?></small></label>
		</div></details>
		<?php
	}
}
