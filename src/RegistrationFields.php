<?php
/**
 * Registration field configuration and validation.
 *
 * @package AnarLogin
 */

namespace Anar\Login;

use Anar\Login\Infrastructure\Settings;

defined( 'ABSPATH' ) || exit;

final class RegistrationFields {
	public static function labels() {
		return array(
			'first_name' => __( 'First name', 'anar-toolkit' ),
			'last_name'  => __( 'Last name', 'anar-toolkit' ),
			'city'       => __( 'City', 'anar-toolkit' ),
			'company'    => __( 'Company', 'anar-toolkit' ),
		);
	}

	public static function clean( $fields ) {
		$result = array();
		foreach ( array_keys( self::labels() ) as $key ) {
			if ( in_array( $fields[ $key ] ?? '', array( 'optional', 'required' ), true ) ) {
				$result[ $key ] = $fields[ $key ];
			}
		}
		return $result;
	}

	public static function validate( $fields, $request ) {
		$values = array();
		foreach ( self::clean( $fields ) as $key => $mode ) {
			$raw = $request->get_param( $key );
			$value = is_string( $raw ) ? trim( sanitize_text_field( $raw ) ) : '';
			if ( ( 'required' === $mode && '' === $value ) || mb_strlen( $value ) > 60 ) {
				/* translators: %s: Registration field label. */
				return new \WP_Error( 'anar_profile_name', sprintf( __( 'Check this field (maximum 60 characters): %s', 'anar-toolkit' ), self::labels()[ $key ] ), array( 'status' => 400 ) );
			}
			if ( '' !== $value ) {
				$values[ $key ] = $value;
			}
		}
		return $values;
	}

	public static function editor( $value ) {
		?>
		<div data-registration-editor class="anar-studio" hidden>
			<div>
				<h3><?php esc_html_e( 'Registration fields', 'anar-toolkit' ); ?></h3>
				<?php foreach ( self::labels() as $key => $label ) : ?>
					<label class="anar-choice"><span><?php echo esc_html( $label ); ?></span>
						<select name="<?php echo esc_attr( Settings::OPTION_KEY . '[profile_fields][' . $key . ']' ); ?>">
							<?php foreach ( array( 'off' => __( 'Hidden', 'anar-toolkit' ), 'optional' => __( 'Optional', 'anar-toolkit' ), 'required' => __( 'Required', 'anar-toolkit' ) ) as $mode => $title ) : ?>
								<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $value['profile_fields'][ $key ] ?? 'off', $mode ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="anar-sample"><strong><?php esc_html_e( 'Complete your profile', 'anar-toolkit' ); ?></strong><div data-field-sample></div></div>
		</div>
		<?php
	}
}
