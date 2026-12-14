# Anar SMS Toolkit – SMS Login, Recovery & Marketing for WooCommerce

Optional WooCommerce order notifications, automatic cart recovery, customer campaigns and promotional tools, alongside SMS/email/Google login and SMS password recovery. See [commerce documentation](docs/commerce.md), [provider support messages](docs/support-messages-fa.md), and [review reply draft](docs/reviewer-response.md).

Build the public release with `python tools/package.py --output dist/anar-toolkit.zip`. All 186 sender connectors are included; individual transports load only when selected. Development dependencies and editable translation sources are excluded. Compiled Persian MO/PHP catalogs are included so installation does not require a separate language pack.

See the [latest release and version notes](https://github.com/mehran-mrn/anar-login/releases/latest). Publishing a stable GitHub release tagged with the plugin version runs the checks and deploys it to [WordPress.org](https://wordpress.org/plugins/anar-toolkit/). Pushing a commit runs checks only. See [publishing instructions](docs/publishing.md).

Passwordless WordPress authentication with international SMS, email OTP, messenger verification and social accounts.

![Anar Login](assets/images/anar-logo.png)

Anar SMS Toolkit includes an English LTR source interface and complete Persian (`fa_IR`) RTL runtime catalogs. The installed plugin follows the site or user language without requiring a separate pack. Official or custom WordPress language packs retain priority over bundled translations.

**100% free, forever — all features included.** No Pro edition, subscriptions, license keys or feature paywalls. SMS providers charge separately for their own accounts and message credits.

**۱۰۰٪ رایگان، برای همیشه — با تمام امکانات.** هزینهٔ پنل یا ارسال پیامک را شرکت پیامکی دریافت می‌کند.

Product website: https://mrnwp.ir/anar/
English product page: https://mrnwp.ir/anar/en/

See [the version 2 international update and comparison](docs/international-2.0-fa.md) and [the named gateway catalog](docs/gateway-catalog.md).

## Features

- Passwordless sign-in and registration with a local Iranian or international mobile number or email address
- Google OAuth 2.0 sign-in
- Optional required Anar sign-in before classic or block checkout, with a return to checkout and the existing cart
- 186 local sender connectors, with native Iranian providers, international SMS services and messenger verification
- Extensible SMS provider contract and WordPress hooks
- Hashed OTP storage, atomic verification attempts and request limits, single use, expiration, and scheduled cleanup
- Per-identity and per-IP rate limits, resend cooldowns, and verification attempt limits
- Account-enumeration-resistant OTP responses
- Automatic user creation restricted to Subscriber or Customer with basic read capabilities; roles are revalidated after filters at registration time
- Existing-account lookup through linked phone metadata and configured legacy keys
- On-demand phone conflict checks and a previewed Digits migration, shown only while unmatched source records remain and migration has not been completed; see [user tools](docs/user-tools.md)
- Responsive login, account, and admin interfaces in both LTR and RTL
- Email delivery through `wp_mail`, compatible with SMTP plugins
- Optional data cleanup on uninstall

## Requirements

- WordPress 6.2 or later
- PHP 7.4 or later
- HTTPS in production, especially when Google sign-in is enabled
- An active service template from your SMS provider with a `code` variable

## Installation

1. Place the `anar-toolkit` directory in `wp-content/plugins` and activate the plugin.
2. Open **Anar Login** in WordPress admin and save the general settings.
3. Select an SMS provider and enter its service-template credentials.
4. Add `[anar_login]` to a login page.
5. Add `[anar_account]` to an account page and select that page in General settings.

## SMS providers

Open **Anar → Settings → Test and troubleshoot** to inspect the saved SMS configuration without sending a message or using provider credit. Save connection and code-setting changes first, then send a test to your own phone. The test uses the displayed SMS provider without also sending through Bale. Provider acceptance still needs confirmation on the phone. The expandable support report excludes credentials, recipient numbers, template values and site addresses.

| Provider | API mode | Required settings |
| --- | --- | --- |
| Kavenegar | Verify Lookup | API key, template name |
| Meli Payamak | BaseServiceNumber | Username, password, body ID |
| IPPanel | Edge Pattern API | Access token, sender, pattern code, variable name |
| Panelchi | Pattern API | API token, approved pattern slug, code variable; sender defaults to 10001 |
| MaxSMS | Panelchi-compatible Pattern API | Separate MaxSMS API token, approved pattern slug and code variable; sender defaults to 10001 |
| Faraz SMS | IPPanel-compatible legacy pattern API | Username, password, sender, pattern code, variable name |
| SMS.ir | Verify API v1 | API key, template ID, parameter name |
| Custom gateway | Any HTTP API | Endpoint URL, parameters, optional headers and success text |

### Custom gateway

Use it for any panel without a built-in provider. Placeholders `{to}`, `{code}`, `{message}`, and `{sender}` work in the URL, parameters, and headers.

- **Parameters** — one `name=value` per line, sent as form fields, JSON, or the GET query string; or paste a complete JSON object for nested bodies or numeric values, e.g. `{"mobile":"{to}","templateId":123456,"parameters":[{"name":"CODE","value":"{code}"}]}`.
- **Recipient format** — `09121234567`, `+989121234567`, `989121234567`, or `9121234567`.
- **Success text** — set a fragment that only appears in successful responses (such as `"status":200`), so rejected messages are not reported as delivered. Then use **Send a test SMS** on the same tab.

## WooCommerce

When WooCommerce is active, a **WooCommerce** tab appears in the settings:

- **My Account** — replace the login/register forms with the passwordless form (a "sign in with a password" link remains), show it above them, or leave WooCommerce untouched
- **Checkout** — "Returning customer?" opens the code form and returns the customer to checkout
- **Billing phone** — the verified mobile fills an empty billing phone
- **Customer role** — new users are registered as WooCommerce customers

## Login popup

Enable **Login popup** in General settings, then link to `#anar-login` anywhere — for example a custom menu link — or use:

```text
[anar_login_button label="Sign in / Register"]
```

Enable **Password sign-in in the popup** under General to offer a password link alongside one-time codes. The popup also shows password recovery when **SMS password recovery** is enabled.

Signed-in visitors are sent to their account instead. A small deferred script is cached across pages; the form is fetched on first click and preloaded on hover.

## Registration with MRN Forms

1. In MRN Forms, add your custom fields and a required, always visible phone field. Under **Appearance and behavior**, choose **Anar registration**, select the phone field and publish the form.
2. In **Anar → Settings → General**, enable registration and mobile sign-in, then select the published form under **Anar and MRN Forms**. Configure the sign-in verification SMS service in Anar.
3. The Anar sign-in form now links to **Create your account**. After mobile verification, Anar creates the account and MRN Forms saves the answers in the form inbox.

Choose **SMS verification before submission** in MRN Forms for a form that verifies a mobile number without creating an account. Both modes use the provider and template configured for Anar’s sign-in codes.

## Replacing theme and WordPress logins

**Replace the theme's login** (General, on by default) makes the passwordless form the only login visitors see:

- Every WooCommerce login form — My Account, checkout, and `woocommerce_login_form()` wherever a theme or plugin prints it, including theme overrides
- Theme login links for signed-out visitors (header account icon, mobile toolbar, side panels) open the login popup and return to the page that was asked for
- WoodMart's own header dropdown and side-panel password forms are removed

**Also replace wp-login.php** is off by default. When on, the WordPress login page shows the passwordless form with a "Sign in with a password" link, so staff always keep password access. The password form, recovery and reset screens, messages, navigation and language chooser use the same Anar branding and selected form style. Core WordPress authentication, reset-key validation and special login modes keep their original handlers. Disabling the option restores the standard WordPress page.

Login targets are excluded from WordPress speculative loading, and a successful sign-in sends `Clear-Site-Data: "prefetchCache"`, so a page prefetched while signed out is never shown after signing in.

The form shows the site logo (WoodMart's header logo, the Customizer logo, or the site icon), a custom image, a lock icon, or nothing — never the plugin's logo.

## Two-step verification

In **Security**, require a one-time code after a correct password for administrators, editors and shop managers, or for everyone. The code goes to the account's mobile, or its email when no mobile is linked. Sign-ins with a code or Google skip the second step, and XML-RPC password sign-in is refused for affected accounts. Filter `anar_login_two_factor_required` to decide per user.

## Performance

Anar Login is built to stay out of the way of your page speed:

- Nothing is loaded on pages without `[anar_login]` or `[anar_account]`: no CSS, no JavaScript, no inline data
- On form pages: about 4.5 KB CSS and 3.6 KB JavaScript (gzip), deferred, with no jQuery and no external CDN
- With the popup or theme login replacement on, the browser can reuse the cached loader across pages. The form and its assets load on demand.
- No database queries on ordinary page views; SMS providers are only built when a code is sent

SSL verification remains enabled for every provider. Fix the server CA chain rather than disabling TLS verification.

## Google sign-in

Create an OAuth 2.0 **Web application** in Google Cloud Console, add the callback URL shown in the Google card in Sign-in methods to the authorized redirect URIs, then enter the client ID and secret. The callback has this form:

```text
https://example.com/wp-json/anar-login/v1/google/callback
```

Google can be the only sign-in method, or can accompany SMS, email and Bale. At least one method must remain enabled; Google-only requires complete credentials. Every Anar login surface uses the same selection and Google-only forms omit the code fields and divider.

The Google card and credential fields stay visible in administration. Enter both credentials to enable its activation switch, then save. A blank secret field preserves the saved secret. **Test Google sign-in** opens a new tab using the saved credentials and the same callback shown above, even before visitor Google sign-in is enabled. Complete Google's authorization steps and return to see the result in the card. Tests never create users, link accounts or replace your WordPress session. Results are specific to the current administrator and saved credentials/callback; changing either invalidates the result. Unfinished flows are not reported as successful. A test account's success does not certify every audience or Google Workspace policy.

In Google-only mode, existing SMS-only customers may need a linked Google identity or a verified matching account email to use Google sign-in. Keep the existing WordPress administrator password and recovery access available.

Site and custom logos use a fixed **150 × 48 px** slot on sign-in and recovery forms, with `object-fit: contain` to preserve wide and tall artwork. Image dimensions are reserved before loading, and scoped rules resist theme/WooCommerce overrides. The signed-in account panel retains its compact 110 × 40 px slot.

Failed Google sign-ins open a dedicated, server-rendered Anar form, even when the originating page only has a popup or native WordPress login replacement is disabled. The form displays the fixed error message and offers a fresh attempt, preserving a validated return destination. It also works without JavaScript; with JavaScript, the notice receives focus and its URL flag is removed only after the message is rendered. Ordinary WordPress password sign-in remains available.

The flow uses Authorization Code, validates `state` with a secure cookie and transient, and accepts only verified Google email addresses.

## Shortcodes

```text
[anar_login]
[anar_account]
```

`[anar_account]` automatically shows the login form to signed-out visitors.

## Localization

English is the source language. The bundled `fa_IR` translation is available in both WordPress PHP and MO formats, supporting WordPress 6.2 and later. All interface containers use `is_rtl()` and CSS logical properties so layout direction follows the active WordPress locale.

## Extending SMS providers

Implement `Anar\Login\Messaging\SmsProviderInterface`, then register the provider:

```php
add_filter(
	'anar_login_sms_providers',
	function ( $providers, $settings ) {
		$providers['my-provider'] = new MyProvider( $settings );
		return $providers;
	},
	10,
	2
);
```

See [the custom SMS provider guide](docs/custom-sms-provider.md) and [architecture notes](docs/architecture.md).

## Development

```bash
composer install
composer test
composer phpcs
```

## Author

Designed and developed by [Mehran Marandi](https://mehranmarandi.ir) — [@mehran_mrn](https://github.com/mehran-mrn/).

## License

GPL-2.0-or-later

## Customer marketing suite (0.8.0)

See [the setup and behavior guide](docs/marketing-suite.md) for automatic cart capture, SMS password recovery, discounts, order tracking and the independently switchable campaign modules. New marketing modules start disabled. The guide documents shortcode types, real-data reports, privacy controls, provider templates and practical limits.
