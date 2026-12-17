<?php
/**
 * Modern RTL settings page.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

use Anar\Login\Infrastructure\RateLimiter;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\Integrations\WooCommerce;
use Anar\Login\Messaging\ProviderRegistry;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {
	/** @var Settings */
	private $settings;

	/** @var ProviderRegistry */
	private $providers;

	/**
	 * Constructor.
	 *
	 * @param Settings         $settings  Settings.
	 * @param ProviderRegistry $providers Providers.
	 */
	public function __construct( Settings $settings, ProviderRegistry $providers ) {
		$this->settings  = $settings;
		$this->providers = $providers;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		( new Support() )->register();
		( new UserTools() )->register();
		ScopedSettings::register();
		ProviderConnections::register();
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_anar_login_preview', array( LoginSetup::class, 'preview' ) );
	}

	/**
	 * Add top-level menu.
	 *
	 * @return void
	 */
	public static function landing() {
		( new self( new Settings(), ProviderRegistry::shared() ) )->render();
	}

	public function menu() {
		// Filled outline paths let WordPress recolor the SVG for every admin color scheme.
		$menu_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 26"><path fill="black" d="M7 6 5 2 9 3 12 0.8 15 3 19 2 17 6 12 8ZM8 8C4 10 2 13 2 16c0 5 4 8 10 8s10-3 10-8c0-3-2-6-6-8l-1.5 1.2C18 10.8 20 13 20 16c0 4-3.2 6-8 6s-8-2-8-6c0-3 2-5.2 5.5-6.8ZM6 15c.5-3 2-4 4-4.5l.5 1.5c-1.5.5-2.5 1.5-3 3.5Zm12 0c-.5-3-2-4-4-4.5l-.5 1.5c1.5.5 2.5 1.5 3 3.5ZM12 14l2 2-2 2-2-2Z"/></svg>';
		add_menu_page(
			__( 'Anar – OTP Login, Registration & WooCommerce SMS', 'anar-toolkit' ),
			__( 'Anar', 'anar-toolkit' ),
			'manage_options',
			'anar-login',
			array( self::class, 'landing' ),
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress requires a base64 data URI to recolor menu SVGs.
			'data:image/svg+xml;base64,' . base64_encode( $menu_icon ),
			58
		);
	}

	/**
	 * Register one sanitized option.
	 *
	 * @return void
	 */
	public function setting() {
		register_setting(
			'anar_login',
			Settings::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->settings->defaults(),
			)
		);
	}

	/**
	 * Sanitize with the registered providers, so custom provider fields are stored too.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ) {
		$current = $this->settings->all();
		$input = is_array( $input ) ? $input : array();
		foreach ( array_keys( $current ) as $key ) {
			if ( ( isset( ScopedSettings::otp_fields()[ $key ] ) || 0 === strpos( $key, 'provider_' ) || 'form_logo_url' === $key ) && ! array_key_exists( $key, $input ) ) {
				$input[ $key ] = $current[ $key ];
			}
		}
		$clean = $this->settings->sanitize( $input, $this->providers->all() );
		$previous = $current['two_factor'];
		if ( 'off' !== $clean['two_factor'] && $previous !== $clean['two_factor'] && ! \Anar\Login\Auth\RecoveryCodes::prepared( get_current_user_id() ) ) {
			$clean['two_factor'] = $previous;
			add_settings_error( Settings::OPTION_KEY, 'anar_recovery_required', __( 'Before enabling two-step verification, open account security and confirm your saved recovery codes.', 'anar-toolkit' ) );
		}
		if ( ! empty( $clean['google_enabled'] ) && ! Settings::google_configured( $clean ) ) {
			add_settings_error( Settings::OPTION_KEY, 'anar_google_incomplete', __( 'Google sign-in is on, but the button stays hidden until both the Client ID and the Client Secret are saved.', 'anar-toolkit' ), 'warning' );
		}
		return $clean;
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Current page.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( false === strpos( $hook, 'anar-login' ) ) {
			return;
		}

		if ( \Anar\Login\Infrastructure\Features::enabled( 'login' ) ) {
			wp_enqueue_media(); }
		wp_enqueue_style( 'anar-login-admin', ANAR_LOGIN_URL . 'assets/css/admin.css', array(), ANAR_LOGIN_VERSION );
		wp_enqueue_style( 'anar-meli-signup', ANAR_LOGIN_URL . 'assets/css/meli-signup.css', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION );
		wp_enqueue_style( 'anar-studio', ANAR_LOGIN_URL . 'assets/css/studio.css', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION );
		wp_enqueue_script( 'anar-login-admin', ANAR_LOGIN_URL . 'assets/js/admin.js', array(), ANAR_LOGIN_VERSION, true );
		wp_enqueue_script( 'anar-studio', ANAR_LOGIN_URL . 'assets/js/studio.js', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION, true );
		wp_enqueue_script( 'anar-delivery-check', ANAR_LOGIN_URL . 'assets/js/delivery-check.js', array( 'anar-login-admin', 'anar-settings-save' ), ANAR_LOGIN_VERSION, true );
		wp_enqueue_script( 'anar-google-test', ANAR_LOGIN_URL . 'assets/js/google-test.js', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION, true );
		wp_enqueue_script( 'anar-settings-save', ANAR_LOGIN_URL . 'assets/js/settings-save.js', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION, true );
		wp_enqueue_script( 'anar-meli-signup', ANAR_LOGIN_URL . 'assets/js/meli-signup.js', array( 'anar-login-admin' ), ANAR_LOGIN_VERSION, true );
		wp_localize_script(
			'anar-login-admin',
			'AnarLoginAdmin',
			array(
				'connectionCompleteDraft' => __( 'Connection complete — save to apply', 'anar-toolkit' ),
				'connectionIncomplete' => __( 'Connection incomplete', 'anar-toolkit' ),
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				/* translators: %d: Number of service providers matching the filters. */
				'providerCount' => __( '%d providers match', 'anar-toolkit' ),
				'loadingProvider' => __( 'Loading provider settings…', 'anar-toolkit' ),
				'saving' => __( 'Saving…', 'anar-toolkit' ),
				'checking' => __( 'Checking connection…', 'anar-toolkit' ),
				'invalid' => __( 'Check the highlighted field before saving.', 'anar-toolkit' ),
				'copied'  => __( 'Copied ✓', 'anar-toolkit' ),
				'failed'  => __( 'Copy failed', 'anar-toolkit' ),
				'restUrl' => esc_url_raw( rest_url( 'anar-login/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'sending' => __( 'Sending…', 'anar-toolkit' ),
				'network' => __( 'Could not connect. Please try again.', 'anar-toolkit' ),
				'checkingSaved' => __( 'Checking saved settings…', 'anar-toolkit' ),
				'checked' => __( 'Saved settings checked. No message was sent.', 'anar-toolkit' ),
				'accepted' => __( 'Test accepted by the provider. Check the recipient phone.', 'anar-toolkit' ),
				'uncertain' => __( 'The test result could not be confirmed. Check the provider log before sending again.', 'anar-toolkit' ),
				'meli'    => array(
					'loading' => __( 'Checking available registration plans…', 'anar-toolkit' ),
					'posting' => __( 'Creating your invoice…', 'anar-toolkit' ),
					'failed' => __( 'Registration could not be confirmed. Check with Meli Payamak before submitting again.', 'anar-toolkit' ),
					'irr' => __( 'rial', 'anar-toolkit' ),
					'irt' => __( 'toman', 'anar-toolkit' ),
					/* translators: %s: Formatted rate with currency. */
					'smsRate' => __( '%s per SMS', 'anar-toolkit' ),
				),
			)
		);
	}

	/**
	 * Render settings application.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Retry an interrupted migration when the administrator returns to settings.
		\Anar\Login\Infrastructure\Secrets::migrate();
		$value     = $this->settings->all();
		$delivery  = DeliveryCheck::report();
		$providers = $this->providers->all();
		if ( isset( $providers['melipayamak'] ) ) {
			$providers = array( 'melipayamak' => $providers['melipayamak'] ) + $providers;
		}
		$direction = is_rtl() ? 'rtl' : 'ltr';
		?>
		<div class="wrap anar-admin" dir="<?php echo esc_attr( $direction ); ?>">
			<?php Workspace::header( __( 'Settings', 'anar-toolkit' ), true ); ?>
			<?php // WordPress moves admin notices after this marker; without it they land inside the flex header next to the h1. ?>
			<hr class="wp-header-end">
			<details class="anar-help-fold"><summary><?php esc_html_e( 'Support and suggestions', 'anar-toolkit' ); ?></summary><?php Support::notice(); ?></details>

			<?php settings_errors(); ?>
			<?php if ( \Anar\Login\Infrastructure\Secrets::needs_attention() ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Credential protection needs attention. Check OpenSSL AES-256-GCM and WordPress authentication salts. If salts changed, restore them or re-enter the affected credentials.', 'anar-toolkit' ); ?></p></div>
			<?php endif; ?>
			<?php MessageCenter::notice(); ?>
			<?php StatusPanel::credit(); ?>

			<div class="anar-admin__layout">
				<aside class="anar-admin__nav"><?php $this->navigation(); ?></aside>
<div class="anar-admin__content">
				<div data-guide hidden class="anar-guide">
					<button type="button" class="button" data-setup-target="setup"><?php esc_html_e( 'Quick start', 'anar-toolkit' ); ?></button>
					<span><?php esc_html_e( 'Save changes before moving on.', 'anar-toolkit' ); ?></span>
					<button type="button" class="button" data-next></button>
				</div>
<form class="anar-connection-form" method="post" action="options.php">
					<?php settings_fields( 'anar_login' ); ?>
					<?php if ( \Anar\Login\Infrastructure\Features::enabled( 'login' ) ) : ?>
						<section class="anar-tab" data-panel="setup" hidden><?php LoginSetup::render( $value ); ?></section>
					<?php endif; ?>

					<section class="anar-tab is-active" data-panel="general">
						<?php $this->section_header( __( 'Sign-in methods', 'anar-toolkit' ), __( 'Choose how customers sign in and finish each method’s setup in its own card.', 'anar-toolkit' ), '⚙' ); ?>
						<?php SignInMethods::render( $value ); ?>
						<section class="anar-card" data-verification-messages data-saved-provider="<?php echo esc_attr( $value['sms_provider'] ); ?>" aria-labelledby="anar-login-messages-title">
							<h3 id="anar-login-messages-title"><?php esc_html_e( 'Sign-in and recovery messages', 'anar-toolkit' ); ?></h3>
							<?php
							foreach ( array( 'login_otp', 'two_factor', 'password_reset', 'game_phone', 'stock_verification' ) as $message_id ) {
								MessageCenter::summary( $message_id, 'login' ); }
							?>
							<div class="anar-card anar-tip">
								<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
								<div>
									<span class="anar-field-title"><strong><?php esc_html_e( 'Automatic code filling on Android', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Chrome on Android can fill the code with one tap when the last line of your provider template is exactly:', 'anar-toolkit' ) ); ?></span>
									<code dir="ltr">@<?php echo esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?> #<var>code</var></code>
									<?php Help::button( __( 'Put your template’s code variable after the # sign. iPhones suggest the code above the keyboard without any change.', 'anar-toolkit' ) ); ?>
								</div>
							</div>
						</section>
					</section>

					<section class="anar-tab" data-panel="accounts" hidden>
						<?php $this->section_header( __( 'Registration and accounts', 'anar-toolkit' ), __( 'Set up new accounts and choose where users go after signing in or out.', 'anar-toolkit' ), '👤' ); ?>
						<div class="anar-card">
							<h3><?php esc_html_e( 'New accounts', 'anar-toolkit' ); ?></h3>
							<?php $this->toggle( 'allow_registration', __( 'Allow new account registration', 'anar-toolkit' ), __( 'Let new users create an account after verification.', 'anar-toolkit' ), $value ); ?>
							<div data-depends-on="anar-allow_registration">
								<div class="anar-field-row">
									<label for="anar-profile-step"><span class="anar-field-title"><strong><?php esc_html_e( 'Registration fields', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Only new accounts see this step after code verification. MRN Forms uses its own fields.', 'anar-toolkit' ) ); ?></span></label>
									<select id="anar-profile-step" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[profile_step]">
										<option value="off" <?php selected( $value['profile_step'], 'off' ); ?>><?php esc_html_e( 'Do not ask', 'anar-toolkit' ); ?></option>
										<option value="optional" <?php selected( $value['profile_step'], 'optional' ); ?>><?php esc_html_e( 'Ask, with a skip option', 'anar-toolkit' ); ?></option>
										<option value="required" <?php selected( $value['profile_step'], 'required' ); ?>><?php esc_html_e( 'Ask, without skipping', 'anar-toolkit' ); ?></option>
										<option value="custom" <?php selected( $value['profile_step'], 'custom' ); ?>><?php esc_html_e( 'Choose fields', 'anar-toolkit' ); ?></option>
									</select>
								</div>
								<?php \Anar\Login\RegistrationFields::editor( $value ); ?>
								<?php $this->registration_roles( $value ); ?>
								<?php if ( WooCommerce::active() ) : ?>
									<?php $this->toggle( 'wc_customer_role', __( 'Register as customers', 'anar-toolkit' ), __( 'Prefer the WooCommerce Customer role when it is safe for public registration.', 'anar-toolkit' ), $value ); ?>
								<?php endif; ?>
								<?php $this->mrn_forms( $value ); ?>
							</div>
						</div>
						<div class="anar-card">
							<h3><?php esc_html_e( 'After sign-in', 'anar-toolkit' ); ?></h3>
							<div class="anar-field-row">
								<label for="anar-panel-page"><span class="anar-field-title"><strong><?php esc_html_e( 'Account page', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'The page that contains the [anar_account] shortcode.', 'anar-toolkit' ) ); ?></span></label>
								<?php
								$pages_dropdown = wp_dropdown_pages(
									array(
										'name'              => 'anar_login_settings[panel_page_id]',
										'id'                => 'anar-panel-page',
										'selected'          => absint( $value['panel_page_id'] ),
										'show_option_none'  => esc_html__( 'Not selected', 'anar-toolkit' ),
										'option_none_value' => 0,
										'echo'              => 0,
									)
								);
								echo wp_kses(
									$pages_dropdown,
									array(
										'select' => array(
											'name' => true,
											'id'   => true,
										),
										'option' => array(
											'value'    => true,
											'selected' => true,
											'class'    => true,
										),
									)
								);
								?>
							</div>
							<div class="anar-field-row">
								<label for="anar-redirect"><span class="anar-field-title"><strong><?php esc_html_e( 'Redirect URL after sign-in', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Leave empty to use the account page or home page.', 'anar-toolkit' ) ); ?></span></label>
								<input id="anar-redirect" type="url" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[login_redirect]" value="<?php echo esc_attr( $value['login_redirect'] ); ?>" dir="ltr" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>">
							</div>
							<details class="anar-advanced" <?php echo $value['role_redirects'] ? 'open' : ''; ?>>
								<summary><?php esc_html_e( 'Different destination for each role', 'anar-toolkit' ); ?></summary>
								<div class="anar-field-row anar-field-row--stack">
									<?php
									$anar_role_lines = array();
									foreach ( (array) $value['role_redirects'] as $anar_role => $anar_url ) {
										$anar_role_lines[] = $anar_role . ' = ' . $anar_url;
									}
									?>
									<label for="anar-role-redirects"><span class="anar-field-title"><strong><?php esc_html_e( 'Redirect by role', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Optional. One per line as role = URL, for example shop_manager = /wp-admin/. A requested return page, such as checkout, still comes first.', 'anar-toolkit' ) ); ?></span></label>
									<textarea id="anar-role-redirects" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[role_redirects]" rows="3" dir="ltr" placeholder="shop_manager = <?php echo esc_attr( admin_url() ); ?>"><?php echo esc_textarea( implode( "\n", $anar_role_lines ) ); ?></textarea>
								</div>
							</details>
						</div>
						<div class="anar-card">
							<h3><?php esc_html_e( 'After sign-out', 'anar-toolkit' ); ?></h3>
							<div class="anar-field-row">
								<label for="anar-logout-redirect">
									<strong><?php esc_html_e( 'Sign-out destination', 'anar-toolkit' ); ?></strong>
									<small id="anar-logout-redirect-help"><?php esc_html_e( 'Enter a path or URL on this site. Leave it empty to use the usual destination for each sign-out link.', 'anar-toolkit' ); ?></small>
								</label>
								<input id="anar-logout-redirect" type="text" inputmode="url" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[logout_redirect]" value="<?php echo esc_attr( $value['logout_redirect'] ); ?>" dir="ltr" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" aria-describedby="anar-logout-redirect-help">
							</div>
						</div>
					</section>

					<section class="anar-tab" data-panel="display" hidden>
						<?php $this->section_header( __( 'Form and display', 'anar-toolkit' ), __( 'How the sign-in form looks and every place it appears on your site.', 'anar-toolkit' ), '◧' ); ?>
						<div class="anar-card">
							<div class="anar-card__title-row">
								<h3><?php esc_html_e( 'Appearance', 'anar-toolkit' ); ?></h3>
								<?php if ( \Anar\Login\Infrastructure\Features::enabled( 'login' ) ) : ?>
									<button type="button" class="button" data-login-preview><?php esc_html_e( 'Preview saved form', 'anar-toolkit' ); ?></button>
								<?php endif; ?>
							</div>
							<div class="anar-live">
								<header><strong><?php esc_html_e( 'Live preview', 'anar-toolkit' ); ?></strong>
									<button class="button" type="button" data-device aria-pressed="false"><?php esc_html_e( 'Mobile', 'anar-toolkit' ); ?></button>
								</header>
								<iframe sandbox title="<?php esc_attr_e( 'Live preview', 'anar-toolkit' ); ?>" data-live-form></iframe>
							</div>
							<?php Appearance::render( $value ); ?>
							<div class="anar-field-row">
								<label for="anar-color"><span class="anar-field-title"><strong><?php esc_html_e( 'Brand color', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'The primary color of the sign-in form and account dashboard.', 'anar-toolkit' ) ); ?></span></label>
								<div class="anar-color"><input id="anar-color" type="color" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[brand_color]" value="<?php echo esc_attr( $value['brand_color'] ); ?>"><code><?php echo esc_html( $value['brand_color'] ); ?></code></div>
							</div>
							<fieldset class="anar-presets" style="--preset-color:<?php echo esc_attr( sanitize_hex_color( $value['brand_color'] ) ); ?>">
								<legend><strong><?php esc_html_e( 'Sign-in form style', 'anar-toolkit' ); ?></strong></legend>
								<div class="anar-presets__grid">
									<?php
									$labels = array(
										'card'     => __( 'Card', 'anar-toolkit' ),
										'minimal'  => __( 'Simple', 'anar-toolkit' ),
										'bold'     => __( 'Accent', 'anar-toolkit' ),
										'classic'  => __( 'Classic', 'anar-toolkit' ),
										'dense'    => __( 'Space-saving', 'anar-toolkit' ),
										'centered' => __( 'Centered logo', 'anar-toolkit' ),
									);
									foreach ( $labels as $preset => $label ) :
										?>
										<label class="anar-preset anar-preset--<?php echo esc_attr( $preset ); ?>">
											<input type="radio" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[form_preset]" value="<?php echo esc_attr( $preset ); ?>" <?php checked( $value['form_preset'], $preset ); ?>>
											<span class="anar-preset__frame">
												<span class="anar-preset__mock" aria-hidden="true"><i></i><b></b><em></em></span>
												<span><?php echo esc_html( $label ); ?></span>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
							</fieldset>
							<div class="anar-field-row">
								<label for="anar-form-logo"><span class="anar-field-title"><strong><?php esc_html_e( 'Form logo', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Shown at the top of the sign-in form. The site logo falls back to the site icon, then to a lock icon.', 'anar-toolkit' ) ); ?></span></label>
								<div class="anar-logo-picker">
									<select id="anar-form-logo" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[form_logo]">
										<option value="site" <?php selected( $value['form_logo'], 'site' ); ?>><?php esc_html_e( 'Site logo', 'anar-toolkit' ); ?></option>
										<option value="custom" <?php selected( $value['form_logo'], 'custom' ); ?>><?php esc_html_e( 'Custom image', 'anar-toolkit' ); ?></option>
										<option value="icon" <?php selected( $value['form_logo'], 'icon' ); ?>><?php esc_html_e( 'Sign-in icon only', 'anar-toolkit' ); ?></option>
										<option value="none" <?php selected( $value['form_logo'], 'none' ); ?>><?php esc_html_e( 'No logo', 'anar-toolkit' ); ?></option>
									</select>
									<span class="anar-logo-picker__custom" <?php echo 'custom' === $value['form_logo'] ? '' : 'hidden'; ?>>
										<input type="url" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[form_logo_url]" value="<?php echo esc_attr( $value['form_logo_url'] ); ?>" dir="ltr" placeholder="https://">
										<button type="button" class="button" data-anar-media><?php esc_html_e( 'Choose image', 'anar-toolkit' ); ?></button>
									</span>
								</div>
							</div>
						</div>
						<div class="anar-card">
							<h3><?php esc_html_e( 'Where the form appears', 'anar-toolkit' ); ?></h3>
							<?php $this->toggle( 'replace_theme_login', __( 'Replace the theme’s login', 'anar-toolkit' ), __( 'For signed-out visitors, every WooCommerce login form and the theme’s login links (header account, side panels, WoodMart dropdowns) use the passwordless form.', 'anar-toolkit' ), $value ); ?>
							<?php $this->toggle( 'replace_wp_login', __( 'Also replace wp-login.php', 'anar-toolkit' ), __( 'Off by default. When enabled, Anar styles the WordPress login, password sign-in and recovery screens. Password sign-in remains available if code delivery fails.', 'anar-toolkit' ), $value ); ?>
							<fieldset class="anar-login-display">
								<legend><strong><?php esc_html_e( 'Sign-in button behavior', 'anar-toolkit' ); ?></strong></legend>
								<?php
								$display = ! empty( $value['login_page_enabled'] ) ? 'page' : ( ! empty( $value['popup_enabled'] ) ? 'popup' : 'default' );
								$choices = array(
									'default' => __( 'Default account link', 'anar-toolkit' ),
									'popup'   => __( 'Login popup', 'anar-toolkit' ),
									'page'    => __( 'Dedicated sign-in page', 'anar-toolkit' ),
								);
								foreach ( $choices as $mode => $label ) :
									?>
									<label><input type="radio" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[login_display]" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $display, $mode ); ?>> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'The dedicated page opens in the same tab and returns visitors to their previous page after sign-in. No WordPress page is required.', 'anar-toolkit' ); ?></p>
							</fieldset>
							<?php $this->toggle( 'popup_password_link', __( 'Password sign-in in the popup or dedicated page', 'anar-toolkit' ), __( 'Show a link to sign in with a password. Password recovery also appears here when SMS password recovery is enabled.', 'anar-toolkit' ), $value ); ?>
						</div>
						<?php if ( WooCommerce::active() ) : ?>
							<div class="anar-card">
								<h3><?php esc_html_e( 'WooCommerce', 'anar-toolkit' ); ?><?php Help::button( __( 'Passwordless sign-in on My Account and checkout.', 'anar-toolkit' ) ); ?></h3>
								<input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[wc_present]" value="1">
								<div class="anar-field-row">
									<label for="anar-wc-account"><span class="anar-field-title"><strong><?php esc_html_e( 'My Account sign-in', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'One form signs customers in and registers new ones. A “sign in with a password” link stays available.', 'anar-toolkit' ) ); ?></span></label>
									<select id="anar-wc-account" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[wc_account_mode]">
										<option value="replace" <?php selected( $value['wc_account_mode'], 'replace' ); ?>><?php esc_html_e( 'Replace the WooCommerce forms', 'anar-toolkit' ); ?></option>
										<option value="above" <?php selected( $value['wc_account_mode'], 'above' ); ?>><?php esc_html_e( 'Show above the WooCommerce forms', 'anar-toolkit' ); ?></option>
										<option value="off" <?php selected( $value['wc_account_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'anar-toolkit' ); ?></option>
									</select>
								</div>
								<?php $this->toggle( 'wc_checkout_login', __( 'Sign-in at checkout', 'anar-toolkit' ), __( 'Replace “Returning customer? Click here to login” with the code form; customers return straight to checkout. Follows the WooCommerce login reminder setting.', 'anar-toolkit' ), $value ); ?>
								<?php $this->toggle( 'wc_require_login', __( 'Require sign-in before checkout', 'anar-toolkit' ), __( 'Guests must sign in or register with Anar before opening checkout, then return to checkout with their cart. Works with classic and block checkout, independently of the login reminder. Existing order payment and confirmation links stay available.', 'anar-toolkit' ), $value ); ?>
								<?php $this->toggle( 'wc_sync_phone', __( 'Fill the billing phone', 'anar-toolkit' ), __( 'Copy the verified mobile number into an empty billing phone, so checkout is pre-filled.', 'anar-toolkit' ), $value ); ?>
							</div>
						<?php endif; ?>
						<div class="anar-card">
							<h3><?php esc_html_e( 'Add to pages', 'anar-toolkit' ); ?><?php Help::button( __( 'Lightweight shortcodes compatible with the Classic and Block editors.', 'anar-toolkit' ) ); ?></h3>
							<div class="anar-shortcodes">
								<article>
									<span class="dashicons dashicons-unlock"></span>
									<div><strong><?php esc_html_e( 'Login form', 'anar-toolkit' ); ?><?php Help::button( __( 'For a login page or theme modal.', 'anar-toolkit' ) ); ?></strong><code dir="ltr">[anar_login]</code></div>
									<button type="button" class="button" data-copy="[anar_login]"><?php esc_html_e( 'Copy', 'anar-toolkit' ); ?></button>
								</article>
								<article>
									<span class="dashicons dashicons-dashboard"></span>
									<div><strong><?php esc_html_e( 'Account dashboard', 'anar-toolkit' ); ?><?php Help::button( __( 'Shows the login form to signed-out visitors.', 'anar-toolkit' ) ); ?></strong><code dir="ltr">[anar_account]</code></div>
									<button type="button" class="button" data-copy="[anar_account]"><?php esc_html_e( 'Copy', 'anar-toolkit' ); ?></button>
								</article>
								<article>
									<span class="dashicons dashicons-external"></span>
									<div><strong><?php esc_html_e( 'Anar sign-in button', 'anar-toolkit' ); ?><?php Help::button( __( 'Uses the selected sign-in mode. Signed-in users go to their account. For menus, add a custom link to #anar-login.', 'anar-toolkit' ) ); ?></strong><code dir="ltr">[anar_login_button]</code></div>
									<button type="button" class="button" data-copy="[anar_login_button]"><?php esc_html_e( 'Copy', 'anar-toolkit' ); ?></button>
								</article>
							</div>
							<details class="anar-advanced anar-hooks">
								<summary><?php esc_html_e( 'Key extension points', 'anar-toolkit' ); ?></summary>
								<p class="description"><?php esc_html_e( 'These are WordPress hooks for developers, not shortcodes or settings. Use add_filter() to change a value and return the result, or add_action() to run custom code when an event occurs. Put this code in a custom plugin or child theme; do not edit Anar files.', 'anar-toolkit' ); ?></p>
								<?php
								foreach ( array(
									'anar_login_sms_providers' => __( 'Filter: customize the provider registry. Arguments: the providers array and the Settings object. Return the updated providers array.', 'anar-toolkit' ),
									'anar_login_allow_otp_request' => __( 'Filter: allow or reject a code request before sending. Arguments: the current decision and normalized identity. Return true to allow, false to reject, or WP_Error to explain the rejection.', 'anar-toolkit' ),
									'anar_login_otp_message' => __( 'Filter: change the sign-in SMS text. Arguments: message text, verification code and lifetime. Return the final message; do not log or expose the code.', 'anar-toolkit' ),
									'anar_login_redirect_url' => __( 'Filter: change the destination after sign-in. Arguments: destination URL and user ID. Return the desired URL; Anar then validates the redirect.', 'anar-toolkit' ),
									'anar_login_user_registered' => __( 'Action: runs after Anar creates an account. Arguments: user ID, sign-in channel and identity or Google profile data. Use it for a custom registration follow-up.', 'anar-toolkit' ),
									'anar_login_authenticated' => __( 'Action: runs after Anar signs a user in. Arguments: the WP_User object and remember-me flag. Use it for a custom post-login action; it does not change the redirect URL.', 'anar-toolkit' ),
								) as $hook => $description ) :
									?>
									<span class="anar-hook"><code><?php echo esc_html( $hook ); ?></code><?php Help::button( $description ); ?></span>
								<?php endforeach; ?>
							</details>
						</div>
					</section>

					<section class="anar-tab" data-panel="sms" hidden>
						<ol class="anar-connect-flow">
							<li><span aria-hidden="true">1</span><?php esc_html_e( 'Connect and save your provider', 'anar-toolkit' ); ?></li>
							<li><span aria-hidden="true">2</span><a data-message-open href="<?php echo esc_url( MessageCenter::url( 'login_otp', 'sms' ) ); ?>"><?php esc_html_e( 'Edit the sign-in message', 'anar-toolkit' ); ?></a></li>
							<li><span aria-hidden="true">3</span><button type="button" data-setup-target="test"><?php esc_html_e( 'Open test center', 'anar-toolkit' ); ?></button></li>
						</ol>
						<?php ProviderConnections::render( $value, $providers ); ?>
					</section>

					<section class="anar-tab" data-panel="security" hidden>
						<div class="anar-recovery-callout"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><div><h2><?php esc_html_e( 'Keep access when SMS is unavailable', 'anar-toolkit' ); ?></h2><p><?php esc_html_e( 'Set up an offline authenticator and save recovery codes before requiring two-step verification. Recovery codes also work with SMS verification.', 'anar-toolkit' ); ?></p><a class="button" href="<?php echo esc_url( add_query_arg( 'action', 'anar_security', wp_login_url() ) ); ?>"><?php esc_html_e( 'Set up my recovery access', 'anar-toolkit' ); ?></a></div></div>
						<?php $this->section_header( __( 'Security and rate limits', 'anar-toolkit' ), __( 'Configure code lifetime and request limits for your site.', 'anar-toolkit' ), '⌾' ); ?>
						<section class="anar-card anar-otp-settings" aria-labelledby="anar-otp-title">
							<h3 id="anar-otp-title"><?php esc_html_e( 'One-time code generation', 'anar-toolkit' ); ?><?php Help::button( __( 'Applies to every code Anar sends: sign-in, password recovery and two-step verification.', 'anar-toolkit' ) ); ?></h3>
							<div class="anar-otp-grid"><?php $this->number_field( 'otp_length', __( 'Code length', 'anar-toolkit' ), $value, 4, 8, __( 'digits', 'anar-toolkit' ) ); ?><?php $this->number_field( 'otp_ttl', __( 'Code lifetime', 'anar-toolkit' ), $value, 60, 600, __( 'seconds', 'anar-toolkit' ) ); ?><?php $this->number_field( 'resend_delay', __( 'Resend interval', 'anar-toolkit' ), $value, 30, 300, __( 'seconds', 'anar-toolkit' ) ); ?><?php $this->number_field( 'max_requests_hour', __( 'Hourly send limit', 'anar-toolkit' ), $value, 2, 30, __( 'requests', 'anar-toolkit' ) ); ?><?php $this->number_field( 'max_verify_attempts', __( 'Attempts per code', 'anar-toolkit' ), $value, 3, 10, __( 'attempts', 'anar-toolkit' ) ); ?></div>
						</section>
						<div class="anar-card">
							<h3><?php esc_html_e( 'Account protection', 'anar-toolkit' ); ?></h3>
							<?php if ( ! is_multisite() ) : ?>
								<?php $this->toggle( 'passkeys_enabled', __( 'Passkey sign-in', 'anar-toolkit' ), __( 'Let customers register a passkey from account security. Passkeys require HTTPS and PHP 8.0 or later; the current sign-in methods remain available.', 'anar-toolkit' ), $value ); ?>
							<?php endif; ?>
							<?php $this->toggle( 'password_reset_enabled', __( 'SMS password recovery', 'anar-toolkit' ), __( 'Allow linked mobile numbers to reset an existing account password using a separate single-use SMS code.', 'anar-toolkit' ), $value ); ?>
							<div class="anar-field-row">
								<label for="anar-two-factor"><span class="anar-field-title"><strong><?php esc_html_e( 'Two-step verification', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'After a correct password, a code is sent to the account’s mobile, or its email when no mobile is linked. Code and Google sign-ins skip this step, as they already prove ownership.', 'anar-toolkit' ) ); ?></span></label>
								<select id="anar-two-factor" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[two_factor]">
									<option value="off" <?php selected( $value['two_factor'], 'off' ); ?>><?php esc_html_e( 'Off', 'anar-toolkit' ); ?></option>
									<option value="privileged" <?php selected( $value['two_factor'], 'privileged' ); ?>><?php esc_html_e( 'Administrators, editors and shop managers', 'anar-toolkit' ); ?></option>
									<option value="all" <?php selected( $value['two_factor'], 'all' ); ?>><?php esc_html_e( 'All users', 'anar-toolkit' ); ?></option>
								</select>
							</div>
						</div>
						<div class="anar-card">
							<h3><?php esc_html_e( 'Abuse and SMS flood protection', 'anar-toolkit' ); ?></h3>
							<div class="anar-field-row">
								<label for="anar-bot-challenge"><span class="anar-field-title"><strong><?php esc_html_e( 'Invisible bot check', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Before a code is sent, the browser solves a short puzzle in the background, with no image or click. Adaptive mode asks only when one address requests repeatedly or the whole site sees an unusual volume, so SMS floods stop costing you money.', 'anar-toolkit' ) ); ?></span></label>
								<select id="anar-bot-challenge" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[bot_challenge]">
									<option value="adaptive" <?php selected( $value['bot_challenge'], 'adaptive' ); ?>><?php esc_html_e( 'Adaptive (recommended)', 'anar-toolkit' ); ?></option>
									<option value="always" <?php selected( $value['bot_challenge'], 'always' ); ?>><?php esc_html_e( 'Every code request', 'anar-toolkit' ); ?></option>
									<option value="off" <?php selected( $value['bot_challenge'], 'off' ); ?>><?php esc_html_e( 'Off', 'anar-toolkit' ); ?></option>
								</select>
							</div>
							<div class="anar-fields-grid anar-fields-grid--security">
								<?php $this->number_field( 'challenge_threshold', __( 'Site-wide alert level', 'anar-toolkit' ), $value, 20, 100000, __( 'SMS codes per hour', 'anar-toolkit' ) ); ?>
							</div>
							<div class="anar-field-row">
								<?php $detected = RateLimiter::detected_proxy_headers(); ?>
								<label for="anar-client-ip"><strong><?php esc_html_e( 'Visitor address behind a CDN', 'anar-toolkit' ); ?></strong><small>
									<?php esc_html_e( 'With ArvanCloud, Cloudflare or another proxy, every visitor arrives from the proxy address and would share one limit. Choose the header your CDN fills with the real visitor address. Only choose a header when all traffic passes through that proxy.', 'anar-toolkit' ); ?>
									<?php if ( $detected && ! $value['client_ip_header'] ) : ?>
										<br><b><?php /* translators: %s: HTTP header names. */ echo esc_html( sprintf( __( 'Detected on this request: %s', 'anar-toolkit' ), implode( ', ', $detected ) ) ); ?></b>
									<?php endif; ?>
								</small></label>
								<select id="anar-client-ip" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[client_ip_header]">
									<?php foreach ( RateLimiter::proxy_headers() as $header => $label ) : ?>
										<option value="<?php echo esc_attr( $header ); ?>" <?php selected( $value['client_ip_header'], $header ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="anar-card">
							<h3><?php esc_html_e( 'Maintenance', 'anar-toolkit' ); ?></h3>
							<?php $this->toggle( 'debug_log', __( 'Technical error log', 'anar-toolkit' ), __( 'Log only error codes and channel names; OTPs and confidential data are never logged.', 'anar-toolkit' ), $value ); ?>
							<button type="button" class="button" data-exit-survey><?php esc_html_e( 'Share feedback before uninstalling', 'anar-toolkit' ); ?></button>
							<?php $this->toggle( 'delete_data', __( 'Clean up when uninstalling', 'anar-toolkit' ), __( 'A full uninstall removes the code table and plugin metadata. Deactivation keeps the data.', 'anar-toolkit' ), $value ); ?>
						</div>
						<div class="anar-security-summary">
							<article><span>✓</span><div><span class="anar-field-title"><strong><?php esc_html_e( 'Hashed code storage', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Raw OTPs are never stored in the database.', 'anar-toolkit' ) ); ?></span></div></article>
							<article><span>✓</span><div><span class="anar-field-title"><strong><?php esc_html_e( 'Single use', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'A code is invalidated atomically after its first successful verification.', 'anar-toolkit' ) ); ?></span></div></article>
							<article><span>✓</span><div><span class="anar-field-title"><strong><?php esc_html_e( 'Enumeration protection', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Request responses do not reveal whether an account exists.', 'anar-toolkit' ) ); ?></span></div></article>
						</div>
					</section>

					<footer class="anar-admin__save">
						<div><span class="dashicons dashicons-saved"></span><p><span class="anar-field-title"><strong><?php esc_html_e( 'Your settings are stored securely', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'Confidential values are not displayed again in the admin interface.', 'anar-toolkit' ) ); ?></span></p></div>
						<?php submit_button( __( 'Save settings', 'anar-toolkit' ), 'primary', 'submit', false ); ?><span role="status" data-settings-validation hidden></span>
					</footer>
				</form><?php ScopedSettings::forms(); ?>
				<section class="anar-tab" data-panel="test" hidden><?php DeliveryCheck::render( $delivery ); ?></section>
				<section class="anar-tab" data-panel="features" hidden><?php FeaturesPage::render( true ); ?></section>
				<section class="anar-tab" data-panel="messages" hidden>
					<?php $this->section_header( __( 'Messages and templates', 'anar-toolkit' ), __( 'Find a message and edit it here. The same editor is available in each feature.', 'anar-toolkit' ), '✉' ); ?>
					<?php ( new MessageCenter() )->catalog(); ?>
				</section>
				<section class="anar-tab" data-panel="sending" hidden>
					<?php $this->section_header( __( 'Campaign sending rules', 'anar-toolkit' ), __( 'Set shared limits and customer filters for marketing campaigns. Verification codes and order notifications keep their own rules.', 'anar-toolkit' ), '⚙' ); ?>
					<?php ( new MessageCenter() )->shared(); ?>
				</section>
				</div>
			<?php LoginSetup::dialog(); ?>
			<?php ExitSurvey::render( true ); ?>
				<?php
				if ( isset( $providers['melipayamak'] ) ) {
					MeliOffer::dialog(); }
				?>
			</div>
			<footer class="anar-admin__credits"><a class="anar-admin__author" href="https://mehranmarandi.ir/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Designed by Mehran Marandi', 'anar-toolkit' ); ?></a><span aria-hidden="true"> · </span><a class="anar-admin__author" href="https://mrnwp.ir/anar/" target="_blank" rel="noopener noreferrer">MRNWP</a></footer>
		</div>
		<?php
	}

	/**
	 * Order connection tabs by the enabled capabilities.
	 *
	 * @return void
	 */
	private function navigation() {
		Workspace::navigation( true ); }

	private function mrn_forms( array $value ) {
		$connected = class_exists( \MRN\Form\Anar_Integration::class );
		$forms     = \Anar\Login\Integrations\MrnForm::registration_forms();
		$selected  = absint( $value['mrn_registration_form'] );
		$available = in_array( $selected, array_column( $forms, 'id' ), true );
		?>
		<details id="anar-mrn-forms" class="anar-mrn-card"><summary><?php esc_html_e( 'Want a custom registration form?', 'anar-toolkit' ); ?></summary>
			<div class="anar-mrn-card__heading">
				<div><h3><?php esc_html_e( 'Add your own registration fields', 'anar-toolkit' ); ?></h3></div>
				<strong><?php echo esc_html( $connected ? __( 'MRN Forms available', 'anar-toolkit' ) : __( 'Compatible MRN Forms required', 'anar-toolkit' ) ); ?></strong>
			</div>
			<p><?php esc_html_e( 'For extra registration fields, build and publish a form in MRN Forms and enable Anar registration. Select it below; Anar verifies the mobile number and creates the account. Keep the default form if you do not need extra fields.', 'anar-toolkit' ); ?></p>
			<label for="anar-mrn-registration"><strong><?php esc_html_e( 'Registration form', 'anar-toolkit' ); ?></strong></label>
			<select id="anar-mrn-registration" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[mrn_registration_form]" aria-describedby="anar-mrn-help">
				<option value="0"><?php esc_html_e( 'Default Anar registration', 'anar-toolkit' ); ?></option>
				<?php if ( $selected && ! $available ) : ?>
					<option value="<?php echo esc_attr( (string) $selected ); ?>" selected><?php esc_html_e( 'Selected form is unavailable', 'anar-toolkit' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $forms as $form ) : ?>
					<option value="<?php echo esc_attr( (string) $form['id'] ); ?>" <?php selected( $selected, $form['id'] ); ?>><?php echo esc_html( $form['title'] . ' (#' . $form['id'] . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
			<p id="anar-mrn-help"><?php esc_html_e( 'Publish a form in MRN Forms with “Anar registration” enabled. Allow registration and mobile sign-in here, then configure the SMS verification service.', 'anar-toolkit' ); ?></p>
			<?php if ( $connected ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=mrn-form-builder' ) ); ?>"><?php esc_html_e( 'Open the MRN Forms builder', 'anar-toolkit' ); ?> <span aria-hidden="true">↗</span></a>
			<?php endif; ?>
		</details>
		<?php
	}

	private function section_header( $title, $description, $icon ) {
		?>
		<header class="anar-section-head"><span aria-hidden="true"><?php echo esc_html( $icon ); ?></span><div><h2><?php echo esc_html( $title ); ?></h2><p><?php echo esc_html( $description ); ?></p></div></header>
		<?php
	}

	/** Show editable roles and explain when automatic registration needs attention. */
	private function registration_roles( $value ) {
		$editable = get_editable_roles();
		$available = array();
		$diagnostics = array();
		$can_assign_roles = current_user_can( 'promote_users' );
		$labels = array(
			'subscriber' => __( 'Subscriber', 'anar-toolkit' ),
			'customer'   => __( 'Customer', 'anar-toolkit' ),
		);
		$explicit = Settings::explicit_registration_role( $value );
		$effective = $explicit ?: ( Settings::is_assignable_role( $value['default_role'] ) ? $value['default_role'] : Settings::fallback_registration_role() );
		foreach ( $editable as $role => $details ) {
			$warn = ! Settings::is_assignable_role( $role );
			if ( $warn && ( ! $can_assign_roles || ! get_role( $role ) ) ) {
				continue;
			}
			$available[ $role ] = array( 'name' => translate_user_role( $details['name'] ), 'warn' => $warn );
		}
		if ( ! $explicit ) {
			foreach ( array_keys( $labels ) as $role ) {
				$issues = Settings::registration_role_issues( $role );
				if ( isset( $issues['missing'] ) && 'customer' === $role && ! WooCommerce::active() && 'customer' !== $value['default_role'] ) {
					continue;
				}
				if ( $issues || ! isset( $editable[ $role ] ) ) {
					$diagnostics[ $role ] = $issues;
				}
			}
		}
		?>
		<div class="anar-field-row">
			<label for="anar-role"><span class="anar-field-title"><strong><?php esc_html_e( 'New user role', 'anar-toolkit' ); ?></strong><?php Help::button( __( 'New accounts receive the permissions of this role. Anar uses a standard Subscriber or Customer role as the automatic fallback.', 'anar-toolkit' ) ); ?></span></label>
			<select id="anar-role" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[registration_role_selection]" <?php disabled( ! $available ); ?> <?php echo $diagnostics ? 'aria-describedby="anar-role-status"' : ''; ?>>
				<?php if ( $effective && ! isset( $available[ $effective ] ) ) : ?>
					<option value="" selected disabled>
						<?php
						/* translators: %s: name of the current role. */
						echo esc_html( sprintf( __( 'Current role: %s', 'anar-toolkit' ), translate_user_role( wp_roles()->get_names()[ $effective ] ?? $effective ) ) );
						?>
					</option>
				<?php elseif ( ! $available ) : ?>
					<option value=""><?php esc_html_e( 'No role can be selected', 'anar-toolkit' ); ?></option>
				<?php elseif ( ! isset( $available[ $effective ] ) ) : ?>
					<option value="" selected disabled><?php esc_html_e( 'Choose a role', 'anar-toolkit' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $available as $role => $option ) : ?>
					<option value="<?php echo esc_attr( $role ); ?>" <?php selected( $effective, $role ); ?> <?php echo $option['warn'] ? 'data-role-warning' : ''; ?>><?php echo esc_html( $option['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div aria-live="polite">
			<div id="anar-role-warning" class="anar-role-status" <?php echo ! $explicit ? 'hidden' : ''; ?>>
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'This role applies to everyone who registers', 'anar-toolkit' ); ?></strong>
					<p><?php esc_html_e( 'Every new account receives all of this role’s permissions. If the role can manage the site, anyone who registers can manage it.', 'anar-toolkit' ); ?></p>
					<?php if ( WooCommerce::active() ) : ?>
						<p><?php esc_html_e( 'This choice takes priority over the automatic WooCommerce Customer role.', 'anar-toolkit' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php if ( $diagnostics ) : ?>
			<div id="anar-role-status" class="anar-role-status">
				<span class="dashicons <?php echo $effective ? 'dashicons-info-outline' : 'dashicons-warning'; ?>" aria-hidden="true"></span>
				<div>
					<strong><?php echo $effective ? esc_html__( 'Automatic role availability', 'anar-toolkit' ) : esc_html__( 'New account registration is paused', 'anar-toolkit' ); ?></strong>
					<ul>
						<?php foreach ( $diagnostics as $role => $issues ) : ?>
							<li>
								<strong><?php echo esc_html( $labels[ $role ] ); ?></strong><span> — </span>
								<?php if ( isset( $issues['missing'] ) ) : ?>
									<?php esc_html_e( 'This role is missing. Restore the standard role on this site.', 'anar-toolkit' ); ?>
								<?php elseif ( ! $issues ) : ?>
									<?php esc_html_e( 'This role is safe but hidden from this settings list by the site’s role controls.', 'anar-toolkit' ); ?>
								<?php else : ?>
									<?php if ( isset( $issues['read'] ) ) : ?>
										<?php esc_html_e( 'The required Read permission is missing.', 'anar-toolkit' ); ?>
									<?php endif; ?>
									<?php if ( isset( $issues['extra'] ) ) : ?>
										<?php esc_html_e( 'Extra permissions are enabled.', 'anar-toolkit' ); ?> <code dir="ltr"><?php echo esc_html( implode( ', ', $issues['extra'] ) ); ?></code>
									<?php endif; ?>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( ! $effective && $available ) : ?>
						<p><?php esc_html_e( 'Choose a role above and save settings to resume registration.', 'anar-toolkit' ); ?></p>
					<?php elseif ( ! $effective ) : ?>
						<p><?php esc_html_e( 'Ask a site administrator to make a registration role available.', 'anar-toolkit' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Toggle row.
	 *
	 * @param string              $key         Key.
	 * @param string              $title       Title.
	 * @param string              $description Description.
	 * @param array<string,mixed> $value       Values.
	 * @return void
	 */
	private function toggle( $key, $title, $description, $value ) {
		?>
		<div class="anar-field-row">
			<label for="anar-<?php echo esc_attr( $key ); ?>"><span class="anar-field-title"><strong><?php echo esc_html( $title ); ?></strong><?php Help::button( $description ); ?></span></label>
			<label class="anar-switch"><input id="anar-<?php echo esc_attr( $key ); ?>" type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $value[ $key ] ) ); ?>><span></span></label>
		</div>
		<?php
	}

	/**
	 * Number field.
	 *
	 * @param string              $key    Key.
	 * @param string              $label  Label.
	 * @param array<string,mixed> $value  Values.
	 * @param int                 $min    Min.
	 * @param int                 $max    Max.
	 * @param string              $suffix Suffix.
	 * @return void
	 */
	private function number_field( $key, $label, $value, $min, $max, $suffix, $form = '' ) {
		?>
		<label><span><?php echo esc_html( $label ); ?></span><div class="anar-number"><input
		<?php
		if ( $form ) {
			?>
			form="<?php echo esc_attr( $form ); ?>"<?php } ?> type="number" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value[ $key ] ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>"><i><?php echo esc_html( $suffix ); ?></i></div></label>
		<?php
	}
}
