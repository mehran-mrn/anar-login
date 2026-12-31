<?php
/**
 * Settings access.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class Settings {
	const REGISTRATION_ROLES = array( 'subscriber', 'customer' );
	const FORM_PRESETS = array( 'card', 'minimal', 'bold', 'classic', 'dense', 'centered' );
	const OPTION_KEY = 'anar_login_settings';

	/**
	 * Memoized defaults, so translations are looked up once per request.
	 *
	 * @var array<string,mixed>|null
	 */
	private $defaults;

	/**
	 * Defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function defaults() {
		if ( null !== $this->defaults ) {
			return $this->defaults;
		}

		$this->defaults = array(
			'allow_registration'  => 1,
			'mrn_registration_form' => 0,
			'identity_mode'       => 'both',
			'login_methods' => array( 'sms', 'email' ),
			'mobile_delivery_order' => 'single',
			'mobile_sms_provider' => '',
			'login_delivery_mode' => 'choice',
			'login_provider' => '',
			'login_email_backup' => 'none',
			'default_role'        => 'subscriber',
			'registration_role_override' => '',
			'login_redirect'      => '',
			'logout_redirect'     => '',
			'role_redirects'      => array(),
			'profile_step'        => 'off',
			'profile_fields'      => array( 'first_name' => 'required', 'last_name' => 'required' ),
			'otp_length'          => 5,
			'otp_ttl'             => 120,
			'resend_delay'        => 60,
			'max_requests_hour'   => 5,
			'max_verify_attempts' => 5,
			'client_ip_header'    => '',
			'bot_challenge'       => 'adaptive',
			'challenge_threshold' => 200,
			'sms_provider'        => 'melipayamak',
			'sms_provider_confirmed' => 0,
			'sms_message'         => __( 'Your {site} login code is: {code}', 'anar-toolkit' ),
			'email_subject'       => __( 'Your login code for {site}', 'anar-toolkit' ),
			'email_message'       => __( "Your login code is: {code}\nThis code is valid for {minutes} minutes.", 'anar-toolkit' ),
			'google_enabled'      => 0,
			'google_client_id'    => '',
			'google_secret'       => '',
			'brand_color'         => '#d81b3f',
			'otp_input_style' => 'single',
			'form_background' => '#ffffff',
			'form_text_color' => '#20151a',
			'form_border_color' => '#eee7e9',
			'form_radius' => 28,
			'form_font' => 'default',
			'form_family' => '',
			'form_size' => '',
			'form_weight' => '',
			'form_width' => '',
			'form_padding' => '',
			'form_title' => '',
			'form_intro' => '',
			'form_send' => '',
			'form_verify' => '',
			'form_border_width' => 1,
			'form_input_radius' => 14,
			'form_custom_css' => '',
			'international_phone' => 0,
			'allowed_phone_prefixes' => '',
			'blocked_phones' => '',
			'blocked_email_domains' => '',
			'social_accounts' => array(),
			'firebase' => array( 'enabled' => 0, 'api_key' => '', 'project_id' => '', 'auth_domain' => '' ),
			'panel_page_id'       => 0,
			'delete_data'         => 0,
			'debug_log'           => 0,
			'popup_enabled'       => 0,
			'login_page_enabled'  => 0,
			'popup_password_link' => 0,
			'replace_theme_login' => 1,
			'replace_wp_login'    => 0,
			'form_logo'           => 'site',
			'form_preset'         => 'card',
			'form_logo_url'       => '',
			'two_factor'          => 'off',
			'passkeys_enabled'    => 0,
			'password_reset_enabled' => 1,
			'wc_account_mode'     => 'replace',
			'wc_checkout_login'   => 1,
			'wc_require_login'    => 0,
			'wc_sync_phone'       => 1,
			'wc_customer_role'    => 1,
		);

		return $this->defaults;
	}

	/**
	 * Normalize a provider field definition.
	 *
	 * @param string|array<string,mixed> $definition Label string or definition array.
	 * @return array{label:string,type:string,options:array<string,string>,placeholder:string,help:string}
	 */
	public static function field_definition( $definition ) {
		$definition = is_array( $definition ) ? $definition : array( 'label' => (string) $definition );
		$type       = isset( $definition['type'] ) ? (string) $definition['type'] : 'text';

		return array(
			'label'       => (string) ( $definition['label'] ?? '' ),
			'type'        => in_array( $type, array( 'text', 'url', 'textarea', 'select' ), true ) ? $type : 'text',
			'options'     => isset( $definition['options'] ) ? (array) $definition['options'] : array(),
			'placeholder' => (string) ( $definition['placeholder'] ?? '' ),
			'help'        => (string) ( $definition['help'] ?? '' ),
		);
	}

	/**
	 * Return all settings.
	 *
	 * @return array<string,mixed>
	 */
	public function all() {
		$value    = Secrets::read( get_option( self::OPTION_KEY, array() ) );
		$defaults = $this->defaults();
		$settings = wp_parse_args( is_array( $value ) ? $value : array(), $defaults );

		// Older installs could inherit Kavenegar without choosing or connecting it.
		$legacy_default = 'kavenegar' === $settings['sms_provider'] && empty( $settings['sms_provider_confirmed'] )
			&& empty( $settings['provider_kavenegar']['api_key'] ) && empty( $settings['provider_kavenegar']['template_id'] );
		if ( empty( $settings['sms_provider'] ) || $legacy_default ) {
			$settings['sms_provider'] = $defaults['sms_provider'];
		}
		// Derive the simpler sender choices without writing on page views. Older
		// priority routes become two enabled mobile senders, with no failover.
		if ( ! isset( $value['login_methods'] ) ) {
			$binding = (array) get_option( 'anar_toolkit_messages_login_otp', array() );
			$primary = $settings['login_provider'] ?: ( $binding['provider'] ?? $settings['sms_provider'] );
			$methods = 'phone' !== $settings['identity_mode'] ? array( 'email' ) : array();
			if ( 'email' !== $settings['identity_mode'] ) {
				$methods = array_merge( $methods, 'single' !== $settings['mobile_delivery_order'] ? array( 'sms', 'bale' ) : array( 'bale' === $primary ? 'bale' : 'sms' ) );
			}
			$settings['login_methods'] = $methods;
			$sms_binding = (array) get_option( 'anar_toolkit_messages_login_sms', array() );
			$settings['login_provider'] = 'single' !== $settings['mobile_delivery_order']
				? ( $settings['mobile_sms_provider'] ?: ( $sms_binding['provider'] ?? '' ) )
				: ( 'bale' === $primary ? '' : ( $settings['login_provider'] ?: ( $binding['provider'] ?? '' ) ) );
		}
		$settings['login_methods'] = self::normalize_methods( $settings['login_methods'] );
		$mobile = (bool) array_intersect( self::mobile_methods(), $settings['login_methods'] );
		$settings['identity_mode'] = ! $settings['login_methods'] ? 'none' : ( in_array( 'email', $settings['login_methods'], true ) ? ( $mobile ? 'both' : 'email' ) : 'phone' );
		// A messenger can never become the shared SMS default.
		if ( in_array( $settings['sms_provider'], self::messengers(), true ) ) {
			$settings['sms_provider'] = $settings['mobile_sms_provider'] ?: $defaults['sms_provider'];
		}
		if ( in_array( $settings['login_provider'], self::messengers(), true ) ) {
			$settings['login_provider'] = '';
		}
		return $settings;
	}

	/**
	 * Whether Google OAuth has the credentials it needs.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return bool
	 */
	public static function google_configured( array $settings ) {
		return '' !== trim( (string) ( $settings['google_client_id'] ?? '' ) ) && '' !== (string) ( $settings['google_secret'] ?? '' );
	}

	/**
	 * Whether the Google button can be offered: enabled and configured.
	 *
	 * @return bool
	 */
	public function google_ready() {
		$settings = $this->all();
		return ! empty( $settings['google_enabled'] ) && self::google_configured( $settings );
	}

	public static function messengers() {
		return array( 'bale', 'telegram', 'whatsapp', 'ultramsg', 'sendappwhatsapp' );
	}

	public static function mobile_methods() {
		return array_merge( array( 'sms' ), self::messengers() );
	}

	public static function normalize_methods( $methods ) {
		$methods = is_array( $methods ) ? array_values( array_intersect( array_merge( array( 'sms', 'email' ), self::messengers() ), $methods ) ) : array();
		return $methods;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key     Setting name.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$settings = $this->all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Return provider-specific settings.
	 *
	 * @param string $provider Provider key.
	 * @return array<string,string>
	 */
	public function provider( $provider ) {
		$settings = $this->all();
		$key      = 'provider_' . sanitize_key( $provider );
		$value    = isset( $settings[ $key ] ) && is_array( $settings[ $key ] ) ? $settings[ $key ] : array();

		return $value;
	}

	/**
	 * Provider field names that are write-only secrets in the admin UI.
	 *
	 * @return string[]
	 */
	public static function is_secret_field( $field ) {
		return (bool) preg_match( '/password|secret|token|key|auth/i', $field );
	}

	public function secret_fields() {
		/**
		 * Filter provider field names that are never displayed again once saved.
		 *
		 * @param string[] $fields Field names.
		 */
		return (array) apply_filters( 'anar_login_secret_provider_fields', array( 'api_key', 'password', 'token', 'secret', 'balance_api_key', 'auth_token', 'api_secret', 'access_token', 'apikey' ) );
	}

	/**
	 * Whether a role can be assigned automatically to self-registered users.
	 *
	 * Only the built-in subscriber/customer roles with basic read access are allowed.
	 * Check the actual capabilities too: a role editor may have elevated either role.
	 *
	 * @param string $role Role slug.
	 * @return bool
	 */
	public static function is_assignable_role( $role ) {
		return array() === self::registration_role_issues( $role );
	}

	/** Report why a role is ineligible for public registration. */
	public static function registration_role_issues( $role ) {
		if ( ! in_array( $role, self::REGISTRATION_ROLES, true ) ) {
			return array( 'unsupported' => true );
		}

		$object = get_role( $role );
		if ( ! $object ) {
			return array( 'missing' => true );
		}

		$issues = array();
		if ( ! $object->has_cap( 'read' ) ) {
			$issues['read'] = true;
		}
		$extra = array_keys( array_diff_key( array_filter( $object->capabilities ), array( 'read' => true, 'level_0' => true ) ) );
		if ( $extra ) {
			$issues['extra'] = $extra;
		}
		return $issues;
	}

	public static function fallback_registration_role() {
		foreach ( self::REGISTRATION_ROLES as $role ) {
			if ( self::is_assignable_role( $role ) ) {
				return $role;
			}
		}
		return '';
	}

	/** A non-default role must have been selected explicitly in the settings. */
	public static function explicit_registration_role( $settings ) {
		$role = $settings['registration_role_override'] ?? '';
		$default = $settings['default_role'] ?? '';
		return is_string( $role ) && '' !== $role && $role === $default && get_role( $role ) ? $role : '';
	}

	/** Accept an absolute site URL or a path beginning at the site host's root. */
	private static function validate_logout_url( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( '' === $value || false !== strpos( $value, '\\' ) || 0 === strpos( $value, '//' ) ) {
			return '';
		}
		if ( '/' !== $value[0] ) {
			$parts = wp_parse_url( $value );
			if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) || 0 !== strcasecmp( $parts['host'], (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				return '';
			}
		}
		return wp_validate_redirect( $value, '' );
	}

	/** Supply the destination only when the administrator has set a valid URL. */
	public function logout_redirect( $destination ) {
		return self::validate_logout_url( $this->get( 'logout_redirect' ) ) ?: $destination;
	}

	/**
	 * Sanitize settings before storage.
	 *
	 * @param mixed                                                    $input     Raw settings.
	 * @param array<string,\Anar\Login\Messaging\SmsProviderInterface> $providers Registered providers, so custom provider fields are kept.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input, $providers = array() ) {
		$input    = is_array( $input ) ? $input : array();
		$current  = $this->all();
		$defaults = $this->defaults();
		$output   = array();

		$checkboxes = array( 'allow_registration', 'google_enabled', 'delete_data', 'debug_log', 'popup_password_link', 'replace_theme_login', 'replace_wp_login', 'password_reset_enabled', 'passkeys_enabled' );
		foreach ( $checkboxes as $key ) {
			$output[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}
		// Keep the legacy flags readable for partial saves and existing integrations.
		$display = $input['login_display'] ?? ( ! empty( $input['login_page_enabled'] ) ? 'page' : ( ! empty( $input['popup_enabled'] ) ? 'popup' : 'default' ) );
		$output['popup_enabled'] = 'popup' === $display ? 1 : 0;
		$output['login_page_enabled'] = 'page' === $display ? 1 : 0;
		$output['mrn_registration_form'] = absint( $input['mrn_registration_form'] ?? $current['mrn_registration_form'] );

		$preset = sanitize_key( $input['form_preset'] ?? $current['form_preset'] );
		$output['form_preset'] = in_array( $preset, self::FORM_PRESETS, true ) ? $preset : 'card';
		$form_logo               = sanitize_key( $input['form_logo'] ?? $defaults['form_logo'] );
		$output['form_logo']     = in_array( $form_logo, array( 'site', 'custom', 'icon', 'none' ), true ) ? $form_logo : 'site';
		$output['form_logo_url'] = esc_url_raw( (string) ( $input['form_logo_url'] ?? '' ) );

		$output['international_phone'] = empty( $input['international_phone'] ) ? 0 : 1;
		$output['otp_input_style'] = 'boxes' === ( $input['otp_input_style'] ?? $current['otp_input_style'] ) ? 'boxes' : 'single';
		foreach ( array( 'form_background', 'form_text_color', 'form_border_color' ) as $key ) {
			$output[ $key ] = sanitize_hex_color( $input[ $key ] ?? $current[ $key ] ) ?: $defaults[ $key ];
		}
		foreach ( array( 'form_radius' => 48, 'form_border_width' => 5, 'form_input_radius' => 32 ) as $key => $max ) {
			$output[ $key ] = max( 0, min( $max, (int) ( $input[ $key ] ?? $current[ $key ] ) ) );
		}
		$output = array_replace( $output, \Anar\Login\Frontend\FormStyle::design( array_replace( $current, $input ) ) );
		$output['form_custom_css'] = \Anar\Login\Frontend\FormStyle::sanitize( $input['form_custom_css'] ?? $current['form_custom_css'] );
		foreach ( array( 'allowed_phone_prefixes', 'blocked_phones', 'blocked_email_domains' ) as $key ) {
			$output[ $key ] = sanitize_textarea_field( substr( (string) ( $input[ $key ] ?? $current[ $key ] ), 0, 10000 ) );
		}

		// The WooCommerce tab only renders while WooCommerce is active; keep its values otherwise.
		$wc_present = ! empty( $input['wc_present'] );
		foreach ( array( 'wc_checkout_login', 'wc_require_login', 'wc_sync_phone', 'wc_customer_role' ) as $key ) {
			$output[ $key ] = $wc_present ? ( empty( $input[ $key ] ) ? 0 : 1 ) : (int) $current[ $key ];
		}
		$wc_account_mode           = $wc_present ? sanitize_key( $input['wc_account_mode'] ?? '' ) : (string) $current['wc_account_mode'];
		$output['wc_account_mode'] = in_array( $wc_account_mode, array( 'replace', 'above', 'off' ), true ) ? $wc_account_mode : 'replace';

		$two_factor           = sanitize_key( $input['two_factor'] ?? $defaults['two_factor'] );
		$output['two_factor'] = in_array( $two_factor, array( 'off', 'privileged', 'all' ), true ) ? $two_factor : 'off';

		$identity_mode                = sanitize_key( $input['identity_mode'] ?? $defaults['identity_mode'] );
		$delivery_order = sanitize_key( $input['mobile_delivery_order'] ?? $current['mobile_delivery_order'] );
		$output['mobile_delivery_order'] = in_array( $delivery_order, array( 'single', 'bale_sms', 'sms_bale', 'parallel' ), true ) ? $delivery_order : 'single';
		$sms_fallback = sanitize_key( $input['mobile_sms_provider'] ?? $current['mobile_sms_provider'] );
		$output['mobile_sms_provider'] = in_array( $sms_fallback, self::messengers(), true ) ? '' : $sms_fallback;
		$output['login_delivery_mode'] = 'simultaneous' === ( $input['login_delivery_mode'] ?? $current['login_delivery_mode'] ) ? 'simultaneous' : 'choice';
		$output['login_email_backup'] = 'mobile' === ( $input['login_email_backup'] ?? $current['login_email_backup'] ) ? 'mobile' : 'none';
		// Resolve the saved-secret placeholder before checking a Google-only selection.
		$output['google_client_id'] = sanitize_text_field( $input['google_client_id'] ?? '' );
		$output['google_secret'] = ! empty( $input['google_secret'] ) ? sanitize_text_field( $input['google_secret'] ) : (string) $current['google_secret'];
		$firebase = isset( $input['firebase'] ) && is_array( $input['firebase'] ) ? $input['firebase'] : array();
		$output['firebase'] = array( 'enabled' => empty( $firebase['enabled'] ) ? 0 : 1, 'api_key' => sanitize_text_field( $firebase['api_key'] ?? '' ), 'project_id' => sanitize_text_field( $firebase['project_id'] ?? '' ), 'auth_domain' => sanitize_text_field( $firebase['auth_domain'] ?? '' ) );
		$output['social_accounts'] = array();
		foreach ( \Anar\Login\Auth\SocialAuth::providers() as $key => $label ) {
			$raw = isset( $input['social_accounts'][ $key ] ) && is_array( $input['social_accounts'][ $key ] ) ? $input['social_accounts'][ $key ] : array();
			$old = $current['social_accounts'][ $key ] ?? array();
			$output['social_accounts'][ $key ] = array( 'enabled' => empty( $raw['enabled'] ) ? 0 : 1, 'client_id' => sanitize_text_field( $raw['client_id'] ?? '' ), 'secret' => ! empty( $raw['secret'] ) ? sanitize_text_field( $raw['secret'] ) : ( $old['secret'] ?? '' ), 'version' => sanitize_text_field( $raw['version'] ?? '' ) );
		}
		$social_ready = \Anar\Login\Auth\FirebaseAuth::ready( $output );
		foreach ( \Anar\Login\Auth\SocialAuth::providers() as $key => $label ) {
			$social_ready = $social_ready || \Anar\Login\Auth\SocialAuth::ready( $key, $output );
		}
		$methods = $current['login_methods'];
		if ( isset( $input['login_methods_present'] ) || array_key_exists( 'login_methods', $input ) ) {
			$raw_methods = $input['login_methods'] ?? array();
			$chosen = self::normalize_methods( $raw_methods );
			if ( is_array( $raw_methods ) && ( $chosen || $social_ready || ( $output['google_enabled'] && self::google_configured( $output ) ) ) ) {
				$methods = $chosen;
			} else {
				foreach ( array( 'google_enabled', 'google_client_id', 'google_secret', 'social_accounts', 'firebase' ) as $key ) {
					$output[ $key ] = $current[ $key ];
				}
				if ( function_exists( 'add_settings_error' ) ) {
					add_settings_error( self::OPTION_KEY, 'anar_login_method_required', __( 'Choose at least one sign-in method. Google alone needs a Client ID and secret. Your previous sign-in methods were kept.', 'anar-toolkit' ) );
				}
			}
		} elseif ( isset( $input['identity_mode'] ) ) {
			$methods = 'email' === $identity_mode ? array( 'email' ) : ( 'phone' === $identity_mode ? array( 'sms' ) : array( 'sms', 'email' ) );
		}
		$output['login_methods'] = $methods;
		$output['identity_mode'] = ! $methods ? 'none' : ( in_array( 'email', $methods, true ) ? ( array_intersect( $methods, self::mobile_methods() ) ? 'both' : 'email' ) : 'phone' );
		$selection = $input['registration_role_selection'] ?? self::explicit_registration_role( $input );
		$role = '' !== $selection ? $selection : ( $input['default_role'] ?? $current['default_role'] );
		$explicit_role = self::explicit_registration_role( $current );
		$output['registration_role_override'] = '';
		if ( self::is_assignable_role( $role ) ) {
			$output['default_role'] = $role;
		} elseif ( $explicit_role && $explicit_role === $role ) {
			$output['default_role'] = $explicit_role;
			$output['registration_role_override'] = $explicit_role;
		} elseif ( is_string( $selection ) && '' !== $selection && function_exists( 'get_editable_roles' ) && current_user_can( 'promote_users' ) && isset( get_editable_roles()[ $role ] ) && get_role( $role ) ) {
			$output['default_role'] = $role;
			$output['registration_role_override'] = $role;
		} else {
			$output['default_role'] = $explicit_role ?: ( self::fallback_registration_role() ?: 'subscriber' );
			$output['registration_role_override'] = $explicit_role;
		}
		if ( $output['registration_role_override'] && $output['allow_registration'] && empty( $current['allow_registration'] ) && ! current_user_can( 'promote_users' ) ) {
			$output['allow_registration'] = 0;
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( self::OPTION_KEY, 'anar_registration_role_permission', __( 'A user who can assign roles must enable registration with the selected role.', 'anar-toolkit' ) );
			}
		}
		$output['login_redirect']      = isset( $input['login_redirect'] ) ? esc_url_raw( $input['login_redirect'] ) : '';
		$logout_url                    = $input['logout_redirect'] ?? $current['logout_redirect'];
		$output['logout_redirect']     = self::validate_logout_url( $logout_url );
		if ( '' === $output['logout_redirect'] && ( ! is_string( $logout_url ) || '' !== trim( $logout_url ) ) ) {
			$output['logout_redirect'] = self::validate_logout_url( $current['logout_redirect'] );
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( self::OPTION_KEY, 'anar_logout_redirect', __( 'Enter a sign-out destination on this site, or leave it empty. The previous destination was kept.', 'anar-toolkit' ) );
			}
		}
		$profile_step                  = sanitize_key( $input['profile_step'] ?? $current['profile_step'] );
		$output['profile_step']        = in_array( $profile_step, array( 'off', 'optional', 'required', 'custom' ), true ) ? $profile_step : 'off';
		$output['profile_fields'] = \Anar\Login\RegistrationFields::clean( $input['profile_fields'] ?? $current['profile_fields'] );
		if ( 'custom' === $output['profile_step'] && ! $output['profile_fields'] ) {
			$output['profile_step'] = 'off';
		}
		$output['role_redirects']      = array_key_exists( 'role_redirects', $input ) ? self::role_redirects( $input['role_redirects'] ) : (array) $current['role_redirects'];
		$output['otp_length']          = max( 4, min( 8, absint( $input['otp_length'] ?? $defaults['otp_length'] ) ) );
		$output['otp_ttl']             = max( 60, min( 600, absint( $input['otp_ttl'] ?? $defaults['otp_ttl'] ) ) );
		$output['resend_delay']        = max( 30, min( 300, absint( $input['resend_delay'] ?? $defaults['resend_delay'] ) ) );
		$output['max_requests_hour']   = max( 2, min( 30, absint( $input['max_requests_hour'] ?? $defaults['max_requests_hour'] ) ) );
		$output['max_verify_attempts'] = max( 3, min( 10, absint( $input['max_verify_attempts'] ?? $defaults['max_verify_attempts'] ) ) );
		$output['client_ip_header']    = RateLimiter::proxy_header( (string) ( $input['client_ip_header'] ?? $current['client_ip_header'] ) );
		$bot_challenge                 = sanitize_key( $input['bot_challenge'] ?? $current['bot_challenge'] );
		$output['bot_challenge']       = in_array( $bot_challenge, array( 'off', 'adaptive', 'always' ), true ) ? $bot_challenge : 'adaptive';
		$output['challenge_threshold'] = max( 20, min( 100000, absint( $input['challenge_threshold'] ?? $current['challenge_threshold'] ) ) );
		$output['login_provider'] = sanitize_key( $input['login_provider'] ?? $current['login_provider'] );
		$output['sms_provider']        = sanitize_key( $input['sms_provider'] ?? $current['sms_provider'] );
		$output['sms_provider_confirmed'] = isset( $input['sms_provider'] ) ? (int) ( '' !== $output['sms_provider'] ) : (int) $current['sms_provider_confirmed'];
		if ( in_array( $output['sms_provider'], self::messengers(), true ) ) {
			$output['sms_provider'] = $current['sms_provider'];
		}
		if ( in_array( $output['login_provider'], self::messengers(), true ) ) {
			$output['login_provider'] = '';
		}
		$output['sms_message']         = sanitize_textarea_field( $input['sms_message'] ?? $current['sms_message'] );
		$output['email_subject']       = sanitize_text_field( $input['email_subject'] ?? $defaults['email_subject'] );
		$output['email_message']       = sanitize_textarea_field( $input['email_message'] ?? $defaults['email_message'] );
		$brand_color                   = sanitize_hex_color( $input['brand_color'] ?? '' );
		$output['brand_color']         = $brand_color ? $brand_color : $defaults['brand_color'];
		$output['panel_page_id']       = absint( $input['panel_page_id'] ?? 0 );

		$provider_fields = array();
		foreach ( $providers as $provider_key => $provider ) {
			$provider_fields[ sanitize_key( $provider_key ) ] = (array) $provider->fields();
		}
		if ( empty( $provider_fields ) ) {
			$builtin_fields  = array_fill_keys( array( 'api_key', 'username', 'password', 'from', 'template_id', 'code_parameter', 'balance_api_key' ), '' );
			$provider_fields = array_fill_keys( array( 'kavenegar', 'melipayamak', 'ippanel', 'panelchi', 'maxsms', 'farazsms', 'smsir' ), $builtin_fields );
		}

		$secret_fields = $this->secret_fields();

		foreach ( $provider_fields as $provider => $fields ) {
			$key       = 'provider_' . $provider;
			$raw       = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
			$old       = isset( $current[ $key ] ) && is_array( $current[ $key ] ) ? $current[ $key ] : array();
			$sanitized = array();

			foreach ( $fields as $field => $definition ) {
				$field = sanitize_key( $field );
				if ( 'bale' === $provider && 'bot_id' === $field && isset( $raw[ $field ] ) && is_scalar( $raw[ $field ] ) ) {
					$raw[ $field ] = \Anar\Login\Support\Identity::latin_digits( trim( (string) $raw[ $field ] ) );
				}
				if ( 'bale' === $provider && in_array( $field, array( 'api_key', 'bot_id' ), true ) && ! array_key_exists( $field, $old ) && empty( $raw[ $field ] ) ) {
					// Keep legacy account fingerprints stable when the optional v3 fields are unused.
					continue;
				}
				if ( in_array( $field, array( 'template_id', 'code_parameter' ), true ) && ! array_key_exists( $field, $raw ) ) {
					$sanitized[ $field ] = (string) ( $old[ $field ] ?? '' );
					continue;
				}
				if ( ( self::is_secret_field( $field ) || in_array( $field, $secret_fields, true ) ) && empty( $raw[ $field ] ) ) {
					$sanitized[ $field ] = (string) ( $old[ $field ] ?? '' );
				} else {
					$sanitized[ $field ] = $this->sanitize_field( $raw[ $field ] ?? '', self::field_definition( $definition ) );
				}
			}

			$output[ $key ] = $sanitized;
		}

		return $output;
	}

	/**
	 * Sanitize one provider field by its type.
	 *
	 * URLs keep {placeholder} braces, which esc_url_raw() would strip.
	 *
	 * @param mixed               $value      Raw value.
	 * @param array<string,mixed> $definition Normalized definition.
	 * @return string
	 */
	/**
	 * Parse "role = URL" lines into a map of existing roles to destinations.
	 *
	 * @param string|array<string,string> $raw Textarea value or stored map.
	 * @return array<string,string>
	 */
	public static function role_redirects( $raw ) {
		if ( is_array( $raw ) ) {
			$lines = array();
			foreach ( $raw as $role => $url ) {
				$lines[] = $role . '=' . $url;
			}
			$raw = implode( "\n", $lines );
		}
		$map = array();
		foreach ( preg_split( '/\r?\n/', (string) $raw ) as $line ) {
			$parts = preg_split( '/\s*[=|]\s*/', trim( $line ), 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$role = sanitize_key( $parts[0] );
			$url  = esc_url_raw( $parts[1] );
			if ( $role && $url && function_exists( 'wp_roles' ) && wp_roles()->is_role( $role ) ) {
				$map[ $role ] = $url;
			}
		}

		return $map;
	}

	private function sanitize_field( $value, $definition ) {
		// options.php has already unslashed the input; doing it again would break JSON escapes.
		$value = is_scalar( $value ) ? (string) $value : '';

		switch ( $definition['type'] ) {
			case 'select':
				$options = array_map( 'strval', array_keys( $definition['options'] ) );

				return in_array( $value, $options, true ) ? $value : (string) reset( $options );
			case 'textarea':
				return trim( str_replace( "\r", '', wp_strip_all_tags( $value ) ) );
			case 'url':
				$value = trim( wp_strip_all_tags( $value ) );

				return preg_match( '#^https?://#i', $value ) ? preg_replace( '/\s+/', '', $value ) : '';
			default:
				return sanitize_text_field( $value );
		}
	}
}
