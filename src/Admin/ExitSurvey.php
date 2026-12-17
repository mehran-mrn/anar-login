<?php
/**
 * Optional feedback before deactivation.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

defined( 'ABSPATH' ) || exit;

final class ExitSurvey {
	public static function register() {
		add_action(
			'admin_footer',
			static function () {
				self::render();
			}
		);
	}

	public static function render( $settings = false ) {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		wp_enqueue_script( 'anar-exit-survey', ANAR_LOGIN_URL . 'assets/js/exit-survey.js', array(), ANAR_LOGIN_VERSION, true );
		?>
		<dialog id="anar-exit-survey" aria-labelledby="anar-exit-title" data-plugin="<?php echo esc_attr( plugin_basename( ANAR_LOGIN_FILE ) ); ?>" style="max-width:min(410px,80vw);border:0;border-radius:18px;padding:24px;color:#302737;box-shadow:0 12px 80px #23152440">
			<h2 id="anar-exit-title"><?php esc_html_e( 'Why are you deactivating or removing Anar?', 'anar-toolkit' ); ?></h2>
			<p><?php esc_html_e( 'Optional. Nothing is sent automatically. Paste your feedback on the public support page to share it. Avoid private information.', 'anar-toolkit' ); ?></p>
			<select style="width:100%" aria-labelledby="anar-exit-title">
				<?php
				foreach ( array(
					__( 'Setup was difficult', 'anar-toolkit' ),
					__( 'Codes did not arrive', 'anar-toolkit' ),
					__( 'The design did not fit my site', 'anar-toolkit' ),
					__( 'Theme or plugin conflict', 'anar-toolkit' ),
					__( 'Missing feature', 'anar-toolkit' ),
					__( 'I chose another plugin', 'anar-toolkit' ),
					__( 'Just testing', 'anar-toolkit' ),
					__( 'Other', 'anar-toolkit' ),
				) as $reason ) :
					?>
					<option><?php echo esc_html( $reason ); ?></option>
				<?php endforeach; ?>
			</select>
			<p><label><?php esc_html_e( 'Additional comments', 'anar-toolkit' ); ?><textarea style="width:100%" rows="3" maxlength="800"></textarea></label></p>
			<textarea hidden readonly style="width:100%" aria-label="<?php esc_attr_e( 'Copy feedback', 'anar-toolkit' ); ?>"></textarea>
			<a href="<?php echo esc_url( Support::URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary"><?php esc_html_e( 'Copy and open support page', 'anar-toolkit' ); ?></a>
			<p><button type="button" class="button" data-close><?php esc_html_e( 'Close', 'anar-toolkit' ); ?></button>
			<?php if ( ! $settings ) : ?>
				<a class="button" data-continue><?php esc_html_e( 'Continue deactivation', 'anar-toolkit' ); ?></a>
			<?php endif; ?></p>
		</dialog>
		<?php
	}
}
