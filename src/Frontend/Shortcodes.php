<?php
/**
 * Frontend login and account shortcodes.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Frontend;

use Anar\Login\Auth\GoogleAuth;
use Anar\Login\Auth\UserService;
use Anar\Login\Infrastructure\Settings;
use Anar\Login\Integrations\MrnForm;
use Anar\Login\Support\Identity;

defined( 'ABSPATH' ) || exit;

final class Shortcodes {
	/** @var Settings */
	private $settings;

	/** @var bool */
	private $localized = false;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register shortcodes and assets.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'anar_login', array( $this, 'login' ) );
		add_shortcode( 'anar_account', array( $this, 'account' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register assets everywhere but enqueue them only where a shortcode is used.
	 *
	 * Pages without the form load no CSS, no JavaScript and no inline data at all.
	 * When the shortcode sits in the post content, the stylesheet goes in the head
	 * to avoid a flash of unstyled content; shortcodes rendered elsewhere (widgets,
	 * page builders) still enqueue on demand from the render callback.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( 'anar-login', ANAR_LOGIN_URL . 'assets/css/frontend.css', array(), ANAR_LOGIN_VERSION );
		wp_register_script(
			'anar-login',
			ANAR_LOGIN_URL . 'assets/js/frontend.js',
			array(),
			ANAR_LOGIN_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$post   = get_queried_object();
		$in_use = is_singular() && $post instanceof \WP_Post && ( has_shortcode( $post->post_content, 'anar_login' ) || has_shortcode( $post->post_content, 'anar_account' ) );

		/**
		 * Filter whether this page needs the login assets in the head.
		 *
		 * Integrations that render the form from templates (e.g. WooCommerce) return true here.
		 *
		 * @param bool $in_use Whether the queried post contains a shortcode.
		 */
		if ( apply_filters( 'anar_login_enqueue_assets', $in_use ) ) {
			$this->assets();
		}
	}

	/**
	 * Login card.
	 *
	 * @param array<string,string>|string $atts Shortcode attributes; redirect sets the post-login destination.
	 * @return string
	 */
	public function login( $atts = array() ) {
		return $this->render_login( $atts );
	}

	/** Render the same form for sign-in and the administrator's inert preview. */
	public function render_login( $atts = array(), $preview = false ) {
		$atts = shortcode_atts(
			array(
				'redirect'      => '',
				'password_link' => '',
				'password_form' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'anar_login'
		);
		if ( ! $preview ) {
			$this->assets();
		}
		$direction = is_rtl() ? 'rtl' : 'ltr';

		if ( ! $preview && is_user_logged_in() ) {
			$panel_id  = absint( $this->settings->get( 'panel_page_id', 0 ) );
			$panel_url = $panel_id ? get_permalink( $panel_id ) : home_url( '/' );

			return sprintf(
				'<div class="anar-auth anar-auth--compact" dir="%1$s">%2$s<div><strong>%3$s</strong><p>%4$s</p></div><a class="anar-btn anar-btn--soft" href="%5$s">%6$s</a></div>',
				esc_attr( $direction ),
				FormView::logo( $this->settings ), // Escaped inside logo().
				esc_html__( 'You are signed in', 'anar-toolkit' ),
				esc_html( wp_get_current_user()->display_name ),
				esc_url( $panel_url ),
				esc_html__( 'Go to my account', 'anar-toolkit' )
			);
		}

		$identity_id = wp_unique_id( 'anar-identity-' );
		$code_id     = wp_unique_id( 'anar-code-' );
		$field       = $this->identity_field();
		$code_login  = (bool) $this->settings->get( 'login_methods' );
			$country_selector = 'email' !== $field['mode'] && $this->settings->get( 'international_phone' );
		if ( ! $code_login ) {
			$field['intro'] = ( $this->settings->google_ready() || \Anar\Login\Auth\FirebaseAuth::ready( $this->settings->all() ) || array_filter(
				$this->settings->get( 'social_accounts' ),
				static function ( $account ) {
					return ! empty( $account['enabled'] );
				}
			) ) ? __( 'Choose an account to continue.', 'anar-toolkit' ) : __( 'Sign-in is temporarily unavailable. Please contact the site administrator.', 'anar-toolkit' );
		}
		$error       = $this->query_error();
		$register    = $preview || ! $this->settings->get( 'mrn_registration_form', 0 ) ? '' : MrnForm::registration_url( $this->settings );

		ob_start();
		?>
		<?php echo FormView::open( $this->settings, 'anar-login-card', $atts['redirect'], $this->settings->get( 'form_title' ) ?: __( 'Welcome', 'anar-toolkit' ), $code_login && $this->settings->get( 'form_intro' ) ? $this->settings->get( 'form_intro' ) : $field['intro'], $code_login ? '' : __( 'Google sign-in', 'anar-toolkit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared frame escapes its values. ?>
				<?php echo Passkeys::button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes attributes and text. ?>
				<?php if ( $code_login ) : ?>
				<form class="anar-form anar-form--identity" novalidate>
					<label for="<?php echo esc_attr( $identity_id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
						<div class="anar-input-wrap<?php echo $country_selector ? ' anar-input-wrap--country' : ''; ?>">
						<?php if ( $country_selector ) : ?>
						<label class="anar-country" dir="ltr"><span class="screen-reader-text"><?php esc_html_e( 'Country calling code', 'anar-toolkit' ); ?></span><select data-phone-country aria-label="<?php esc_attr_e( 'Country calling code', 'anar-toolkit' ); ?>">
							<?php
							$countries = json_decode( file_get_contents( dirname( __DIR__ ) . '/Support/countries.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Small bundled static data.
							foreach ( $countries as $country ) :
								?>
					<option value="<?php echo esc_attr( $country[3] ); ?>" <?php selected( 'IR', $country[0] ); ?>><?php echo esc_html( ( is_rtl() ? $country[2] : $country[1] ) . ' (' . $country[3] . ')' ); ?></option>
							<?php endforeach; ?></select><span data-phone-country-label aria-hidden="true">+98</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></label>
					<?php endif; ?>
						<?php if ( 'email' === $field['mode'] ) : ?>
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm8 7.2L4 6.3V18h16V6.3l-8 4.9Zm0-2.3L19.2 6H4.8L12 8.9Z"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm0 3v13h10V5H7Zm4 14.5h2V21h-2v-1.5Z"/></svg>
						<?php endif; ?>
						<input id="<?php echo esc_attr( $identity_id ); ?>" name="identity" type="<?php echo esc_attr( $field['type'] ); ?>" inputmode="<?php echo esc_attr( $field['inputmode'] ); ?>" autocomplete="<?php echo esc_attr( $field['autocomplete'] ); ?>" dir="ltr" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" autocapitalize="off" spellcheck="false" required>
					</div>
					<input class="anar-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
					<button class="anar-btn anar-btn--primary" type="submit">
						<span><?php echo esc_html( $this->settings->get( 'form_send' ) ?: __( 'Send login code', 'anar-toolkit' ) ); ?></span>
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.3 5.3 1.4 1.4L6.4 11H20v2H6.4l4.3 4.3-1.4 1.4L2.6 12l6.7-6.7Z"/></svg>
					</button>
				</form>

				<a hidden class="anar-btn anar-btn--soft" data-billing-login href="<?php echo esc_url( add_query_arg( 'anar_password', 1, wp_login_url( add_query_arg( 'action', 'anar_security', wp_login_url() ) ) ) ); ?>"><?php esc_html_e( 'Sign in to verify my number', 'anar-toolkit' ); ?></a>
				<form class="anar-form anar-form--code" hidden novalidate>
					<button class="anar-auth__back" type="button">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.7 5.3-1.4 1.4 4.3 4.3H4v2h13.6l-4.3 4.3 1.4 1.4 6.7-6.7-6.7-6.7Z"/></svg>
						<?php esc_html_e( 'Change details', 'anar-toolkit' ); ?>
					</button>
					<div class="anar-code-copy">
						<strong><?php esc_html_e( 'Enter the verification code', 'anar-toolkit' ); ?></strong>
						<span class="anar-code-copy__identity" dir="ltr"></span>
					</div>
					<label for="<?php echo esc_attr( $code_id ); ?>"><?php esc_html_e( 'One-time password', 'anar-toolkit' ); ?></label>
					<?php /* No maxlength: pasted text such as "Code: 12345" is reduced to its digits by the script. */ ?>
					<input id="<?php echo esc_attr( $code_id ); ?>" class="anar-code-input" data-code-style="<?php echo esc_attr( $this->settings->get( 'otp_input_style', 'single' ) ); ?>" name="code" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" dir="ltr" placeholder="<?php echo esc_attr( str_repeat( '•', absint( $this->settings->get( 'otp_length', 5 ) ) ) ); ?>" required>
					<label class="anar-check">
						<input type="checkbox" name="remember" checked>
						<span><?php esc_html_e( 'Keep me signed in on this device', 'anar-toolkit' ); ?></span>
					</label>
					<button class="anar-btn anar-btn--primary" type="submit">
						<span><?php echo esc_html( $this->settings->get( 'form_verify' ) ?: __( 'Verify and sign in', 'anar-toolkit' ) ); ?></span>
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.3 5.3 1.4 1.4L6.4 11H20v2H6.4l4.3 4.3-1.4 1.4L2.6 12l6.7-6.7Z"/></svg>
					</button>
					<button class="anar-resend" type="button" disabled><span><?php esc_html_e( 'Resend code', 'anar-toolkit' ); ?></span> <time class="anar-resend__timer" aria-hidden="true"></time></button>
				</form>

				<?php endif; ?>
				<?php if ( $this->settings->google_ready() ) : ?>
					<?php
					if ( $code_login ) :
						?>
						<div class="anar-divider"><span><?php esc_html_e( 'or', 'anar-toolkit' ); ?></span></div><?php endif; ?>
					<a class="anar-btn anar-btn--google" href="<?php echo esc_url( rest_url( 'anar-login/v1/google/start' ) ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.5-.2-2.2H12v4.3h5.4a4.6 4.6 0 0 1-2 3v2.8h3.3c1.9-1.8 2.9-4.4 2.9-7.9Z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.8c-.9.6-2.1 1-3.4 1-2.6 0-4.9-1.8-5.7-4.2H2.9v2.8A10 10 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.3 13.6A6 6 0 0 1 6 12c0-.6.1-1.1.3-1.6V7.6H2.9A10 10 0 0 0 2 12c0 1.6.4 3 1 4.4l3.3-2.8Z"/><path fill="#EA4335" d="M12 6.2c1.5 0 2.8.5 3.9 1.5l2.9-2.9A9.8 9.8 0 0 0 12 2a10 10 0 0 0-9.1 5.6l3.4 2.8C7.1 8 9.4 6.2 12 6.2Z"/></svg>
						<span><?php esc_html_e( 'Continue with Google', 'anar-toolkit' ); ?></span>
					</a>
				<?php endif; ?>

				<?php echo \Anar\Login\Auth\FirebaseAuth::form( $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in renderer. ?>
				<?php foreach ( \Anar\Login\Auth\SocialAuth::providers() as $key => $label ) : ?>
					<?php if ( \Anar\Login\Auth\SocialAuth::ready( $key, $this->settings->all() ) ) : ?>
					<a class="anar-btn anar-btn--soft" data-social-login href="<?php echo esc_url( rest_url( 'anar-login/v1/social/' . $key . '/start' ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: social provider name. */ __( 'Continue with %s', 'anar-toolkit' ), $label ) ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( $atts['password_link'] || $atts['password_form'] ) : ?>
					<?php echo \Anar\Login\Auth\PasswordRecovery::form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form escapes all dynamic values. ?>
				<?php endif; ?>
				<div class="anar-notice<?php echo $error ? ' is-error' : ''; ?>" role="status" aria-live="polite"<?php echo $error ? '' : ' hidden'; ?>><?php echo esc_html( $error ); ?></div>

				<?php if ( $register ) : ?>
					<a class="anar-btn anar-btn--soft anar-register-link" href="<?php echo esc_url( $register ); ?>"><?php esc_html_e( 'Create your account', 'anar-toolkit' ); ?><span aria-hidden="true">↗</span></a>
				<?php endif; ?>

				<?php if ( $atts['password_link'] ) : ?>
					<p class="anar-password-link"><a href="<?php echo esc_url( add_query_arg( array( 'anar_password' => 1, 'redirect_to' => rawurlencode( $atts['redirect'] ) ), wp_login_url() ) ); ?>"><?php esc_html_e( 'Sign in with a password instead', 'anar-toolkit' ); ?></a></p>
				<?php endif; ?>
		<?php echo FormView::close( $code_login ? '' : __( 'Complete sign-in on your account provider’s own page.', 'anar-toolkit' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared frame escapes its values. ?>
		<?php

		return ob_get_clean();
	}

	public static function security_link() {
		return ! is_multisite() && is_user_logged_in() ? '<p><a class="anar-btn anar-btn--soft" href="' . esc_url( add_query_arg( 'action', 'anar_security', wp_login_url() ) ) . '">' . esc_html__( 'Account security', 'anar-toolkit' ) . '</a></p>' : '';
	}


	/**
	 * Account dashboard.
	 *
	 * @return string
	 */
	public function account() {
		$this->assets();
		$direction = is_rtl() ? 'rtl' : 'ltr';

		if ( ! is_user_logged_in() ) {
			return $this->login();
		}

		$user   = wp_get_current_user();
		$phone  = get_user_meta( $user->ID, '_anar_phone', true );
		$google = get_user_meta( $user->ID, '_anar_google_sub', true );
		$avatar = UserService::avatar( $user, 192 );

		ob_start();
		?>
		<section class="anar-panel" dir="<?php echo esc_attr( $direction ); ?>" style="--anar-accent:<?php echo esc_attr( $this->settings->get( 'brand_color', '#d81b3f' ) ); ?>">
			<aside class="anar-panel__sidebar">
				<a class="anar-panel__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php echo FormView::logo( $this->settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside logo(). ?>
					<span><strong><?php esc_html_e( 'My account', 'anar-toolkit' ); ?></strong><small><?php echo esc_html( get_bloginfo( 'name' ) ); ?></small></span>
				</a>
				<div class="anar-panel__user">
					<img src="<?php echo esc_url( $avatar ); ?>" alt="">
					<strong data-anar-display-name><?php echo esc_html( $user->display_name ); ?></strong>
					<span><?php echo esc_html( $phone ? Identity::local_phone( $phone ) : $user->user_email ); ?></span>
				</div>
				<nav class="anar-panel__nav" aria-label="<?php esc_attr_e( 'Account sections', 'anar-toolkit' ); ?>">
					<button type="button" class="is-active" aria-current="page" data-anar-tab="overview"><span aria-hidden="true">⌂</span><?php esc_html_e( 'Overview', 'anar-toolkit' ); ?></button>
					<button type="button" data-anar-tab="profile"><span aria-hidden="true">♙</span><?php esc_html_e( 'Account details', 'anar-toolkit' ); ?></button>
					<button type="button" data-anar-tab="security"><span aria-hidden="true">♢</span><?php esc_html_e( 'Sign-in & security', 'anar-toolkit' ); ?></button>
				</nav>
				<a class="anar-panel__logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'anar-toolkit' ); ?> <span aria-hidden="true">←</span></a>
			</aside>

			<main class="anar-panel__main">
				<header class="anar-panel__top">
					<div>
						<span><?php esc_html_e( 'Account dashboard', 'anar-toolkit' ); ?></span>
						<h2>
							<?php
							/* translators: %s: current user's display name. */
							printf( esc_html__( 'Hello %s 👋', 'anar-toolkit' ), '<span data-anar-display-name>' . esc_html( $user->display_name ) . '</span>' );
							?>
						</h2>
					</div>
					<span class="anar-status-dot"><?php esc_html_e( 'Active account', 'anar-toolkit' ); ?></span>
				</header>

				<div class="anar-panel__view is-active" data-anar-view="overview">
					<div class="anar-welcome">
						<div>
							<span><?php esc_html_e( 'Your account is ready', 'anar-toolkit' ); ?></span>
							<h3><?php esc_html_e( 'Everything at a glance', 'anar-toolkit' ); ?></h3>
							<p><?php esc_html_e( 'Manage your profile and secure sign-in methods from this dashboard.', 'anar-toolkit' ); ?></p>
							<button class="anar-btn anar-btn--light" type="button" data-anar-goto="profile"><?php esc_html_e( 'Complete account details', 'anar-toolkit' ); ?></button>
						</div>
					</div>
					<div class="anar-stats">
						<article><span class="anar-stat-icon">✓</span><div><small><?php esc_html_e( 'Account status', 'anar-toolkit' ); ?></small><strong><?php esc_html_e( 'Verified', 'anar-toolkit' ); ?></strong></div></article>
						<article><span class="anar-stat-icon">⌁</span><div><small><?php esc_html_e( 'Sign-in methods', 'anar-toolkit' ); ?></small><strong><?php echo esc_html( ( $phone ? 1 : 0 ) + ( $user->user_email ? 1 : 0 ) + ( $google ? 1 : 0 ) ); ?></strong></div></article>
						<article><span class="anar-stat-icon">◷</span><div><small><?php esc_html_e( 'Member since', 'anar-toolkit' ); ?></small><strong><?php echo esc_html( wp_date( 'Y/m/d', strtotime( $user->user_registered ) ) ); ?></strong></div></article>
					</div>
				</div>

				<div class="anar-panel__view" data-anar-view="profile" hidden>
					<div class="anar-section-title"><div><span><?php esc_html_e( 'Profile', 'anar-toolkit' ); ?></span><h3><?php esc_html_e( 'Account information', 'anar-toolkit' ); ?></h3></div></div>
					<form class="anar-profile-form">
						<div class="anar-profile-head">
							<img src="<?php echo esc_url( $avatar ); ?>" alt="">
							<div><strong data-anar-display-name><?php echo esc_html( $user->display_name ); ?></strong><span><?php esc_html_e( 'Your profile picture', 'anar-toolkit' ); ?></span></div>
						</div>
						<div class="anar-fields">
							<label><?php esc_html_e( 'First name', 'anar-toolkit' ); ?><input type="text" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>"></label>
							<label><?php esc_html_e( 'Last name', 'anar-toolkit' ); ?><input type="text" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>"></label>
							<label class="anar-fields__wide"><?php esc_html_e( 'Display name', 'anar-toolkit' ); ?><input type="text" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required></label>
							<label><?php esc_html_e( 'Email', 'anar-toolkit' ); ?><input type="text" value="<?php echo esc_attr( $user->user_email ? $user->user_email : '—' ); ?>" readonly></label>
							<label><?php esc_html_e( 'Mobile', 'anar-toolkit' ); ?><input type="text" value="<?php echo esc_attr( $phone ? Identity::local_phone( $phone ) : '—' ); ?>" readonly dir="ltr"></label>
						</div>
						<div class="anar-profile-actions"><button class="anar-btn anar-btn--primary" type="submit"><span><?php esc_html_e( 'Save changes', 'anar-toolkit' ); ?></span></button><span class="anar-form-status" role="status" aria-live="polite"></span></div>
					</form>
				</div>

				<div class="anar-panel__view" data-anar-view="security" hidden>
					<div class="anar-section-title"><div><span><?php esc_html_e( 'Security', 'anar-toolkit' ); ?></span><h3><?php esc_html_e( 'Account sign-in methods', 'anar-toolkit' ); ?></h3></div></div>
					<div class="anar-security-list">
						<?php echo self::security_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by renderer. ?>
						<?php $this->security_method( __( 'SMS sign-in', 'anar-toolkit' ), $phone ? Identity::local_phone( $phone ) : __( 'Not connected to this account', 'anar-toolkit' ), (bool) $phone, 'SMS' ); ?>
						<?php $this->security_method( __( 'Email sign-in', 'anar-toolkit' ), $user->user_email ? $user->user_email : __( 'Not connected to this account', 'anar-toolkit' ), (bool) $user->user_email, '@' ); ?>
						<?php $this->security_method( __( 'Google account', 'anar-toolkit' ), $google ? __( 'Connected and verified', 'anar-toolkit' ) : __( 'Not connected to this account', 'anar-toolkit' ), (bool) $google, 'G' ); ?>
					</div>
					<div class="anar-security-note"><span>i</span><p><?php esc_html_e( 'One-time passwords are never stored in a recoverable form and are invalidated immediately after their first use.', 'anar-toolkit' ); ?></p></div>
				</div>
			</main>
		</section>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render one security method.
	 *
	 * @param string $title   Title.
	 * @param string $detail  Detail.
	 * @param bool   $enabled Enabled.
	 * @param string $icon    Icon.
	 * @return void
	 */
	private function security_method( $title, $detail, $enabled, $icon ) {
		?>
		<article>
			<span class="anar-method-icon"><?php echo esc_html( $icon ); ?></span>
			<div><strong><?php echo esc_html( $title ); ?></strong><small dir="auto"><?php echo esc_html( $detail ); ?></small></div>
			<span class="anar-method-state <?php echo $enabled ? 'is-enabled' : ''; ?>"><?php echo esc_html( $enabled ? __( 'Active', 'anar-toolkit' ) : __( 'Inactive', 'anar-toolkit' ) ); ?></span>
		</article>
		<?php
	}

	/**
	 * Label, copy and keyboard hints for the identity field in the active sign-in mode.
	 *
	 * @return array<string,string>
	 */
	private function identity_field() {
		$mode = (string) $this->settings->get( 'identity_mode', 'both' );

		if ( 'phone' === $mode ) {
			return array(
				'mode'         => 'phone',
				'label'        => __( 'Mobile number', 'anar-toolkit' ),
				'intro'        => __( 'Enter your mobile number to receive a one-time code.', 'anar-toolkit' ),
				'type'         => 'tel',
				'inputmode'    => 'numeric',
				'autocomplete' => 'tel',
				'placeholder'  => '09121234567',
			);
		}

		if ( 'email' === $mode ) {
			return array(
				'mode'         => 'email',
				'label'        => __( 'Email', 'anar-toolkit' ),
				'intro'        => __( 'Enter your email address and we will send you a one-time password.', 'anar-toolkit' ),
				'type'         => 'email',
				'inputmode'    => 'email',
				'autocomplete' => 'email',
				'placeholder'  => 'name@example.com',
			);
		}

		return array(
			'mode'         => 'both',
			'label'        => __( 'Mobile or email', 'anar-toolkit' ),
			'intro'        => __( 'Enter your mobile number or email address and we will send you a one-time password.', 'anar-toolkit' ),
			'type'         => 'text',
			'inputmode'    => 'text',
			'autocomplete' => 'username',
			'placeholder'  => __( '09121234567 or name@example.com', 'anar-toolkit' ),
		);
	}

	/**
	 * Validation message for an empty identity field.
	 *
	 * @return string
	 */
	private function identity_required_message() {
		$mode = (string) $this->settings->get( 'identity_mode', 'both' );

		if ( 'phone' === $mode ) {
			return __( 'Enter your mobile number.', 'anar-toolkit' );
		}

		return 'email' === $mode
			? __( 'Enter your email address.', 'anar-toolkit' )
			: __( 'Enter your mobile number or email address.', 'anar-toolkit' );
	}

	/**
	 * Message for an error code sent back from the Google callback.
	 *
	 * Only known codes are mapped, so the query string cannot inject text.
	 *
	 * @return string
	 */
	private function query_error() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of a whitelisted message.
		if ( ! isset( $_GET[ GoogleAuth::ERROR_ARG ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- LoginFeedback::code accepts malformed types and returns only a fixed, whitelisted key.
		$code = LoginFeedback::code( wp_unslash( $_GET[ GoogleAuth::ERROR_ARG ] ) );

		$messages = GoogleAuth::error_messages();

		return $messages[ $code ] ?? $messages['google_failed'];
	}

	/**
	 * Enqueue front assets once.
	 *
	 * @return void
	 */
	private function assets() {
		if ( ! wp_script_is( 'anar-login', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'anar-login' );
		wp_enqueue_script( 'anar-login' );

		if ( ! $this->localized ) {
			wp_localize_script( 'anar-login', 'AnarLogin', $this->script_config() );
			$this->localized = true;
		}
	}

	/**
	 * Configuration for the frontend script, shared with the lazily loaded popup.
	 *
	 * @return array<string,mixed>
	 */
	public function script_config() {
		return array(
			'restUrl'   => esc_url_raw( rest_url( 'anar-login/v1/' ) ),
			// Only signed-in requests need a nonce; a cached nonce would otherwise break logins.
			'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'otpLength' => absint( $this->settings->get( 'otp_length', 5 ) ),
			'locale'    => str_replace( '_', '-', determine_locale() ),
			'errorArg'  => GoogleAuth::ERROR_ARG,
			'firebaseScript' => ANAR_LOGIN_URL . 'assets/js/firebase.js?ver=' . ANAR_LOGIN_VERSION,
			'strings'   => array(
				'firebaseFailed' => __( 'Firebase verification failed. Please request a new code.', 'anar-toolkit' ),
				'network'          => __( 'Could not connect. Please try again.', 'anar-toolkit' ),
				'processing'       => __( 'Please wait…', 'anar-toolkit' ),
				'redirecting'      => __( 'Signing you in…', 'anar-toolkit' ),
				'resend'           => __( 'Resend code', 'anar-toolkit' ),
				'identityRequired' => $this->identity_required_message(),
				'codeRequired'     => __( 'Enter the complete verification code.', 'anar-toolkit' ),
			),
		);
	}
}
