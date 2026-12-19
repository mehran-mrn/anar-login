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
		<details class="anar-advanced"><summary><?php esc_html_e( 'Typography, spacing and text', 'anar-toolkit' ); ?></summary>
		<div class="anar-fields-grid">
			<label><span><?php esc_html_e( 'Form font', 'anar-toolkit' ); ?></span>
			<select name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[form_font]">
			<?php foreach ( array( 'default' => __( 'Anar default', 'anar-toolkit' ), 'theme' => __( 'Inherit theme font', 'anar-toolkit' ), 'custom' => __( 'Custom font', 'anar-toolkit' ) ) as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value['form_font'], $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
			</select></label>
			<?php
			$fields = array(
				'form_family' => __( 'Font name already loaded on the site', 'anar-toolkit' ),
				'form_size' => __( 'Text size (px)', 'anar-toolkit' ),
				'form_weight' => __( 'Font weight (100–900)', 'anar-toolkit' ),
				'form_width' => __( 'Form width (px)', 'anar-toolkit' ),
				'form_padding' => __( 'Inner spacing (px)', 'anar-toolkit' ),
				'form_title' => __( 'Welcome title', 'anar-toolkit' ),
				'form_intro' => __( 'Sign-in instructions', 'anar-toolkit' ),
				'form_send' => __( 'Send button text', 'anar-toolkit' ),
				'form_verify' => __( 'Verify button text', 'anar-toolkit' ),
			);
			foreach ( $fields as $key => $label ) :
				$range = \Anar\Login\Frontend\FormStyle::RANGES[ $key ] ?? null;
				?>
				<label><span><?php echo esc_html( $label ); ?></span><input name="<?php echo esc_attr( Settings::OPTION_KEY . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value[ $key ] ); ?>"
				<?php if ( $range ) : ?>
					type="number" min="<?php echo (int) $range[0]; ?>" max="<?php echo (int) $range[1]; ?>"
				<?php else : ?>
					type="text" maxlength="<?php echo 'form_intro' === $key ? 240 : 70; ?>"
				<?php endif; ?>></label>
			<?php endforeach; ?>
		</div>
		<p><?php esc_html_e( 'Leave blank for defaults. Theme fonts may only appear on the site.', 'anar-toolkit' ); ?></p>
		</details>
		<button type="button" class="button" data-restore-design="<?php echo esc_attr( wp_json_encode( array_intersect_key( ( new Settings() )->defaults(), array_flip( array_merge( array_keys( $fields ), array( 'form_font', 'form_logo', 'form_logo_url', 'form_preset', 'brand_color', 'form_radius', 'form_input_radius', 'form_border_width', 'form_text_color', 'form_border_color', 'form_background', 'form_custom_css', 'otp_input_style' ) ) ) ) ) ); ?>"><?php esc_html_e( 'Restore design defaults', 'anar-toolkit' ); ?></button>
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
