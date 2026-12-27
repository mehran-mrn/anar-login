<?php
/**
 * Commerce module settings and a bounded, masked queue report.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Commerce;

use Anar\Login\Messaging\ProviderRegistry;

defined( 'ABSPATH' ) || exit;

final class Admin {

	private $settings;
	private $repository;
	private $providers;

	public function __construct( Settings $settings, Repository $repository, ProviderRegistry $providers ) {
		$this->settings   = $settings;
		$this->repository = $repository;
		$this->providers  = $providers;
	}

	public function register() {
		add_action( 'admin_init', array( $this, 'setting' ) );
		add_action( 'admin_post_anar_process_orders', array( $this, 'process_orders' ) );
		add_action( 'admin_post_anar_toolkit_retry', array( $this, 'retry' ) );
		add_action( 'admin_post_anar_toolkit_forget', array( $this, 'forget' ) );
		add_action( 'admin_post_anar_personal_data', array( \Anar\Login\Admin\PersonalData::class, 'submit' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function menu() {
		add_submenu_page( 'anar-login', __( 'Commerce toolkit', 'anar-toolkit' ), __( 'Commerce toolkit', 'anar-toolkit' ), 'manage_options', 'anar-toolkit-commerce', array( $this, 'render' ) );
	}

	public function setting() {
		register_setting( 'anar_toolkit_commerce', Settings::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( $this->settings, 'sanitize' ), 'default' => $this->settings->defaults() ) );
	}

	public function assets( $hook ) {
		if ( false !== strpos( $hook, 'anar-toolkit-' ) ) {
			wp_enqueue_script( 'anar-invoice-preview', ANAR_LOGIN_URL . 'assets/js/invoice-preview.js', array(), ANAR_LOGIN_VERSION, true );
			wp_enqueue_style( 'anar-toolkit-commerce', ANAR_LOGIN_URL . 'assets/css/commerce-suite.css', array(), ANAR_LOGIN_VERSION );
		}
	}

	private function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage these settings.', 'anar-toolkit' ), '', array( 'response' => 403 ) );
		}
	}

	public function process_orders() {
		$this->guard();
		check_admin_referer( 'anar_process_orders' );
		do_action( Worker::ORDERS );
		wp_safe_redirect( admin_url( 'admin.php?page=anar-toolkit-commerce&tab=messages' ) );
		exit;
	}

	public function retry() {
		$this->guard();
		check_admin_referer( 'anar_toolkit_retry' );
		$this->repository->retry( isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0 );
		wp_safe_redirect( admin_url( 'admin.php?page=anar-toolkit-commerce&tab=messages' ) );
		exit;
	}

	public function forget() {
		$this->guard();
		check_admin_referer( 'anar_toolkit_forget' );
		// Old forms must return to the search step instead of bypassing the preview.
		wp_safe_redirect( admin_url( 'admin.php?page=anar-toolkit-commerce&tab=privacy' ) );
		exit;
	}

	private function input( $key, $label, $value, $type = 'text', $help = '' ) {
		$id = 'anar-commerce-' . sanitize_key( str_replace( array( '[', ']' ), '-', $key ) );
		$direction = 'admin_phones' === $key || 0 === strpos( $key, 'event_admin_phones][' ) || false !== strpos( $key, '][params' ) || false !== strpos( $key, '][template' ) ? 'ltr' : 'auto';
		?>
		<div class="anar-commerce-field"><label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><?php \Anar\Login\Admin\Help::button( $help ); ?><br>
		<?php if ( 'textarea' === $type ) : ?>
			<textarea dir="<?php echo esc_attr( $direction ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Settings::OPTION . '[' . $key . ']' ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
			<input dir="<?php echo esc_attr( $direction ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Settings::OPTION . '[' . $key . ']' ); ?>" type="<?php echo esc_attr( $type ); ?>" <?php echo 'password' === $type ? 'autocomplete="new-password"' : ''; ?> value="<?php echo esc_attr( $value ); ?>" class="regular-text" <?php echo 'number' === $type ? 'min="0" step="1"' : ''; ?>>
		<?php endif; ?>
		</div>
		<?php
	}

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$value = $this->settings->all();
		$flags = \Anar\Login\Infrastructure\Features::all();
		$tab = \Anar\Login\Infrastructure\Features::current_tab();
		$labels = Dashboard::labels();
		$module = \Anar\Login\Infrastructure\Features::current_module();
		$title = $module ? ( \Anar\Login\Marketing\Settings::modules()[ $module ] ?? '' ) : ( \Anar\Login\Infrastructure\Features::workspace_tabs()[ $tab ] ?? __( 'Store settings', 'anar-toolkit' ) );
		?>
		<?php \Anar\Login\Admin\Workspace::start( $title ); ?><div class="anar-commerce">
			<?php
			if ( in_array( $tab, array( 'campaigns', 'messages' ), true ) ) {
				\Anar\Login\Admin\StatusPanel::credit(); }
			?>
			<?php if ( 'carts' === $tab ) : ?>
			<nav class="anar-recovery-tabs" aria-label="<?php esc_attr_e( 'Cart recovery', 'anar-toolkit' ); ?>">
				<button type="button" data-recovery-view="records"><?php esc_html_e( 'Cart records', 'anar-toolkit' ); ?></button>
				<button type="button" data-recovery-view="schedule"><?php esc_html_e( 'Reminder schedule and messages', 'anar-toolkit' ); ?></button>
				<button type="button" data-recovery-view="discounts"><?php esc_html_e( 'Recovery discounts', 'anar-toolkit' ); ?></button>
			</nav>
			<?php endif; ?>
			<?php if ( 'messages' === $tab && $flags['orders'] && $this->repository->due_orders() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'anar_process_orders' ); ?>
					<input type="hidden" name="action" value="anar_process_orders">
					<button class="button"><?php esc_html_e( 'Process pending order notifications (up to 10)', 'anar-toolkit' ); ?></button>
				</form>
			<?php endif; ?>
			<?php ( new Dashboard( $this->repository ) )->render(); ?>
			<?php
			if ( 'campaigns' === $tab ) {
				do_action( 'anar_toolkit_campaign_workspace' ); }
			?>
			<?php settings_errors(); ?>
			<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Install and activate WooCommerce to run these modules. Login features work independently.', 'anar-toolkit' ); ?></p></div>
			<?php endif; ?>
			<?php
			if ( in_array( $tab, array( 'settings', 'carts' ), true ) ) :
				?>
				<form method="post" action="options.php" class="anar-settings-form"><input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_partial]" value="1"><section class="anar-suite-panel" id="settings" data-suite-panel="settings" <?php echo in_array( $tab, array( 'settings', 'carts' ), true ) ? '' : 'hidden'; ?>><div class="anar-suite-toolbar"><h2><?php esc_html_e( 'Store settings', 'anar-toolkit' ); ?><?php \Anar\Login\Admin\Help::button( \Anar\Login\Admin\Help::text( $flags['recovery'] ? 'recovery' : 'orders' ) ); ?></h2></div><div class="anar-settings-grid anar-store-settings">
				<?php settings_fields( 'anar_toolkit_commerce' ); ?>
				<?php
				if ( 'settings' === $tab ) :
					?>
					<nav class="anar-store-nav" aria-label="<?php esc_attr_e( 'Store settings', 'anar-toolkit' ); ?>"><a href="#anar-store-connection"><?php esc_html_e( 'Connection and orders', 'anar-toolkit' ); ?></a>
					<?php
					if ( $flags['recovery'] ) :
						?>
	<a href="#anar-store-recovery"><?php esc_html_e( 'Cart recovery', 'anar-toolkit' ); ?></a><a href="#anar-store-discounts"><?php esc_html_e( 'Recovery discounts', 'anar-toolkit' ); ?></a><?php endif; ?></nav>
				<div class="anar-commerce-card" id="anar-store-connection"><h2><?php esc_html_e( 'Order messages and connection', 'anar-toolkit' ); ?><?php \Anar\Login\Admin\Help::button( __( 'Payment messages are triggered by WooCommerce payment completion, not by viewing the thank-you page. Merely creating an order or choosing cash on delivery does not trigger them.', 'anar-toolkit' ) ); ?></h2>
					<?php
					if ( $flags['orders'] ) :
						?>
						<p><input type="hidden" name="anar_toolkit_commerce[instant_sms]" value="0">
						<label><input type="checkbox" name="anar_toolkit_commerce[instant_sms]" value="1" <?php checked( $value['instant_sms'] ); ?>>
						<strong><?php esc_html_e( 'Send order SMS immediately', 'anar-toolkit' ); ?></strong></label></p>
						<p class="description"><?php esc_html_e( 'For low-traffic stores. New order SMS are sent at the end of the current request. Slow providers may delay checkout. Overflow, bot alerts and campaigns still use the scheduler.', 'anar-toolkit' ); ?></p>
						<details class="anar-order-recipients"><summary><?php esc_html_e( 'Set up cron on your hosting account or server', 'anar-toolkit' ); ?></summary>
						<p><?php esc_html_e( 'Choose one method. Set all five schedule fields to * for every minute if allowed. Replace the sample paths with those for your site and PHP version.', 'anar-toolkit' ); ?></p>
						<p dir="ltr">cPanel → Advanced → Cron Jobs → Add New Cron Job<br><code>/usr/local/bin/php -q /home/USER/public_html/wp-cron.php</code></p>
						<p dir="ltr">DirectAdmin → User Level → Advanced Features → Cron Jobs → Create Cron Job<br><code>/usr/local/bin/php -q /home/USER/domains/DOMAIN/public_html/wp-cron.php</code></p>
						<p dir="ltr">Linux · WP-CLI · crontab -e<br><code>* * * * * /usr/bin/flock -n /home/USER/wp-cron.lock /usr/local/bin/wp --path=/home/USER/public_html cron event run --due-now</code></p>
						<p><?php esc_html_e( 'Run as the site user. Check the sending report and WooCommerce scheduled actions before disabling page-triggered cron. See guide-fa.txt for worker setup and troubleshooting.', 'anar-toolkit' ); ?> <a href="<?php echo esc_url( ANAR_LOGIN_URL . 'guide-fa.txt' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Persian setup guide', 'anar-toolkit' ); ?></a></p>
						</details>
						<?php
					endif;
					foreach ( array( 'paid_customer' => $labels['paid_customer'], 'paid_admin' => $labels['paid_admin'], 'recovery' => __( 'Cart and unpaid-order reminders', 'anar-toolkit' ), 'new_admin' => $labels['new_admin'], 'failed_admin' => $labels['failed_admin'], 'cancelled_admin' => $labels['cancelled_admin'], 'shipment_customer' => $labels['shipment_customer'], 'status_processing' => $labels['status_processing'], 'status_completed' => $labels['status_completed'], 'status_on-hold' => $labels['status_on-hold'], 'status_cancelled' => $labels['status_cancelled'], 'status_refunded' => $labels['status_refunded'] ) as $key => $label ) :
						if ( 'recovery' === $key ? ! $flags['recovery'] : ! $flags['orders'] ) {
							continue; }
						?>
						<div class="anar-order-event" data-order-event="<?php echo esc_attr( $key ); ?>">
							<div>
								<label><input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="0"><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value[ $key ] ); ?>> <?php echo esc_html( $label ); ?></label>
							<?php
							if ( in_array( $key, Settings::ADMIN_EVENTS, true ) ) :
								$phones = $value['event_admin_phones'][ $key ] ?? '';
								?>
								<details class="anar-order-recipients">
									<summary><?php echo esc_html( $phones ? __( 'Custom recipients set', 'anar-toolkit' ) : __( 'Custom recipients', 'anar-toolkit' ) ); ?></summary>
									<?php $this->input( 'event_admin_phones][' . $key, __( 'Mobile numbers for this notification', 'anar-toolkit' ), $phones, 'text', __( 'Enter up to five numbers separated by commas or spaces. Leave blank to use the shared administrator numbers.', 'anar-toolkit' ) ); ?>
								</details>
							<?php endif; ?>
							</div>
							<?php
							if ( 'recovery' !== $key ) {
								\Anar\Login\Admin\MessageCenter::summary( $key, 'orders', true );
							}
							?>
						</div>
					<?php endforeach; ?>


					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=anar-login-settings&section=sms' ) ); ?>"><?php esc_html_e( 'Configure provider credentials in SMS settings', 'anar-toolkit' ); ?></a></p>
									<?php $this->input( 'admin_phones', __( 'Administrator mobile numbers (maximum 5, one per line)', 'anar-toolkit' ), $value['admin_phones'], 'textarea' ); ?>
					<?php if ( $flags['orders'] ) : ?>
					<details class="anar-order-recipients"><summary><?php esc_html_e( 'Administrator alerts in Telegram and Bale', 'anar-toolkit' ); ?></summary>
					<p><?php esc_html_e( 'Start the bot first. Enabled administrator events send the store name, event, order number and total to all listed chats. Leave the token blank to keep it. Clear the IDs to disconnect.', 'anar-toolkit' ); ?></p>
						<?php
						foreach ( array( 'telegram' => __( 'Telegram', 'anar-toolkit' ), 'bale' => __( 'Bale', 'anar-toolkit' ) ) as $service => $name ) {
							$this->input( $service . '_token', $name . ' · ' . __( 'Bot token', 'anar-toolkit' ), '', 'password' );
							$this->input( $service . '_ids', $name . ' · ' . __( 'Chat IDs (up to five, comma separated)', 'anar-toolkit' ), implode( ', ', $value['bots'][ $service ]['ids'] ?? array() ) );
						}
						?>
					</details>
					<?php endif; ?>
				</div>
								<?php endif; ?>
				<?php
				if ( $flags['recovery'] ) :
					?>
					<div class="anar-commerce-card" id="anar-store-recovery"><p class="anar-section-intro"><?php esc_html_e( 'Each reminder time is measured from the last cart change, not from the previous reminder. Set a stage to 0 to turn it off.', 'anar-toolkit' ); ?></p><h2><?php esc_html_e( 'Cart recovery and sending limits', 'anar-toolkit' ); ?><?php \Anar\Login\Admin\Help::button( __( 'Stage times are minutes after the last saved cart change. A value of 0 disables that stage. Payment, cancellation, expiry or opting out stops future reminders. Guest carts without a saved number cannot receive SMS.', 'anar-toolkit' ) ); ?></h2>
					<p><label for="anar-recovery-page"><strong><?php esc_html_e( 'Page for entering recovery codes', 'anar-toolkit' ); ?></strong></label><?php \Anar\Login\Admin\Help::button( __( 'Add [anar_recover_cart] to a custom page. SMS includes its URL and a separate recovery code. The URL itself contains no code or account-access token.', 'anar-toolkit' ) ); ?><br>
					<?php
					$dropdown = wp_dropdown_pages( array( 'name' => esc_attr( Settings::OPTION . '[recovery_page_id]' ), 'id' => 'anar-recovery-page', 'selected' => (int) $value['recovery_page_id'], 'show_option_none' => esc_html__( 'Default WooCommerce cart page', 'anar-toolkit' ), 'option_none_value' => 0, 'echo' => 0 ) );
					echo wp_kses( $dropdown, array( 'select' => array( 'name' => true, 'id' => true ), 'option' => array( 'value' => true, 'selected' => true, 'class' => true ) ) );
					?>
					</p>
					<p><label for="anar-capture-mode"><strong><?php esc_html_e( 'How to capture carts', 'anar-toolkit' ); ?></strong></label><?php \Anar\Login\Admin\Help::button( __( 'Automatic mode does not require a separate checkbox. A short notice explains cart storage. Previously stopped numbers remain stopped; every reminder includes an unsubscribe link.', 'anar-toolkit' ) ); ?><br><select id="anar-capture-mode" name="<?php echo esc_attr( Settings::OPTION ); ?>[capture_mode]"><option value="automatic" <?php selected( $value['capture_mode'], 'automatic' ); ?>><?php esc_html_e( 'Automatically from account and checkout', 'anar-toolkit' ); ?></option><option value="explicit" <?php selected( $value['capture_mode'], 'explicit' ); ?>><?php esc_html_e( 'With a separate reminder preference form', 'anar-toolkit' ); ?></option></select></p>

					<?php
					$this->input( 'start_hour', __( 'Recovery sending starts at hour (0-23)', 'anar-toolkit' ), $value['start_hour'], 'number' );
					$this->input( 'end_hour', __( 'Recovery sending stops at hour (1-24)', 'anar-toolkit' ), $value['end_hour'], 'number' );
					$this->input( 'daily_limit', __( 'Maximum reminders per phone in 24 hours (1-10)', 'anar-toolkit' ), $value['daily_limit'], 'number' );
					$this->input( 'link_days', __( 'Recovery eligibility after cart activity, days (1-30)', 'anar-toolkit' ), $value['link_days'], 'number' );
					$this->input( 'code_minutes', __( 'Recovery code validity, minutes (5-1440)', 'anar-toolkit' ), $value['code_minutes'], 'number' );
					$this->input( 'retention', __( 'Local data retention, days (7-90)', 'anar-toolkit' ), $value['retention'], 'number' );
					foreach ( $value['events'] as $key => $event ) {
						if ( ! isset( $event['minutes'] ) ) {
							continue; }
						?>
							<div class="anar-recovery-message" data-recovery-stage="<?php echo esc_attr( $key ); ?>">
							<?php \Anar\Login\Admin\MessageCenter::summary( $key, 'recovery' ); ?>
							<?php $this->input( 'events][' . $key . '][minutes', __( 'Minutes after the last cart change (0 = disabled)', 'anar-toolkit' ), $event['minutes'], 'number' ); ?>
							</div>
							<?php
					}
						\Anar\Login\Admin\MessageCenter::summary( 'recovery_request', 'recovery' );
					?>
					<p><?php \Anar\Login\Admin\Help::button( __( 'Hours use the WordPress site timezone. Action Scheduler is used when available; WP-Cron is the fallback. Execution depends on the site scheduler and may be delayed. Retention cleanup runs daily.', 'anar-toolkit' ) ); ?> <code><?php echo esc_html( wp_timezone_string() ); ?></code></p>
				</div>

				<div class="anar-commerce-card" id="anar-store-discounts"><h2><?php esc_html_e( 'Recovery discounts', 'anar-toolkit' ); ?><?php \Anar\Login\Admin\Help::button( __( 'One coupon per cart, one use, restricted to the recipient billing phone. Include {coupon_code} in the relevant reminder template. A valid coupon is applied after the customer verifies their recovery code.', 'anar-toolkit' ) ); ?></h2>
					<?php
					foreach ( array( 'coupon_enabled' => __( 'Generate recovery discounts', 'anar-toolkit' ), 'coupon_individual' => __( 'Do not combine with other coupons', 'anar-toolkit' ), 'coupon_exclude_sale' => __( 'Exclude sale products', 'anar-toolkit' ) ) as $key => $label ) :
						?>
					<p><label><input type="hidden" name="<?php echo esc_attr( Settings::OPTION . '[' . $key . ']' ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION . '[' . $key . ']' ); ?>" value="1" <?php checked( $value[ $key ] ); ?>> <?php echo esc_html( $label ); ?></label></p><?php endforeach; ?>
				<p><label><?php esc_html_e( 'Discount type', 'anar-toolkit' ); ?> <select name="<?php echo esc_attr( Settings::OPTION ); ?>[coupon_type]"><option value="percent" <?php selected( $value['coupon_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage', 'anar-toolkit' ); ?></option><option value="fixed_cart" <?php selected( $value['coupon_type'], 'fixed_cart' ); ?>><?php esc_html_e( 'Fixed cart amount', 'anar-toolkit' ); ?></option></select></label></p>
					<?php
					$this->input( 'coupon_amount', __( 'Discount amount', 'anar-toolkit' ), $value['coupon_amount'], 'number' );
					$this->input( 'coupon_maximum', __( 'Maximum discount including tax (0 = unlimited)', 'anar-toolkit' ), $value['coupon_maximum'], 'number' );
					$this->input( 'coupon_minimum', __( 'Minimum cart amount', 'anar-toolkit' ), $value['coupon_minimum'], 'number' );
					$this->input( 'coupon_stage', __( 'Offer from reminder stage (1-3)', 'anar-toolkit' ), $value['coupon_stage'], 'number' );
					$this->input( 'coupon_hours', __( 'Discount validity in hours', 'anar-toolkit' ), $value['coupon_hours'], 'number' );
					?>
					</div>
					<?php
				endif; if ( $flags['orders'] && 'settings' === $tab ) :
					?>
					<div class="anar-commerce-card"><h2><?php esc_html_e( 'Order notifications', 'anar-toolkit' ); ?></h2><?php \Anar\Login\Admin\Help::button( __( 'Enter shipment details in the Anar box on the WooCommerce order. Standard WooCommerce Shipment Tracking metadata is also supported. For another shipping plugin, enter its tracking-number meta key.', 'anar-toolkit' ) ); ?><?php $this->input( 'tracking_meta_key', __( 'Additional tracking-number meta key', 'anar-toolkit' ), $value['tracking_meta_key'] ); ?><?php \Anar\Login\Admin\Help::button( __( 'Each status is sent once per order. Changed tracking numbers can create a new notification; superseded pending messages are cancelled before sending.', 'anar-toolkit' ) ); ?></div>
				<?php endif; ?></div></section><div class="anar-suite-savebar"><?php submit_button(); ?></div>
			</form><?php endif; ?>
			<?php
			if ( 'privacy' === $tab ) :
				\Anar\Login\Admin\Help::section( 'privacy' );
				?>
				<section class="anar-suite-panel" data-suite-panel="privacy" id="privacy"><div class="anar-commerce-card"><h2><?php esc_html_e( 'Personal data', 'anar-toolkit' ); ?></h2>
				<?php \Anar\Login\Admin\Help::button( __( 'WordPress export and erasure tools can locate reminders by the optional saved email. For a phone-only request, verify the requester first and remove that number here. This removes local reminder data and queue entries, not WooCommerce orders or records already held by the SMS provider.', 'anar-toolkit' ) ); ?>
				<?php \Anar\Login\Admin\PersonalData::render( new Privacy( $this->repository, $this->settings ) ); ?>
			</div>
			</section><?php endif; ?>
		</div><?php \Anar\Login\Admin\Workspace::end(); ?>
		<?php
	}
}
