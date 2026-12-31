# Changelog

## 2.5.2 - 2026-12-31

* Fix saving new Bale Safir v3 connections and upgrading from v2. Accept Persian and Arabic bot ID digits.
* Clarify messenger checks, group legacy fields and improve sidebar headings and header support access.

## 2.5.1 - 2026-12-27

* Add optional immediate order SMS for low-traffic stores, manual processing of overdue order notifications and cron setup guidance.

## 2.5.0 - 2026-12-26

* Process new order notifications in a separate priority batch after checkout, with scheduled fallback.
* Add optional Telegram and Bale bot alerts for up to five administrator chats per service.
* Add a detailed printable sales invoice with unit prices, discounts and recorded taxes when applicable.

## 2.4.1 - 2026-12-22

* Accept the nested message ID returned for queued Faraz SMS pattern requests.

## 2.1.0 - 2026-12-19

* Match WooCommerce billing numbers before creating mobile accounts. Require account ownership and mobile verification for self-service linking.
* Scan in batches, export conflicts, sync suggestions and review sign-in numbers in user profiles.
* Customize form fonts, spacing, width, headings and buttons with live previews and a design reset.

## 2.0.10 - 2026-12-17

* Publish the Faraz SMS fix to WordPress.org after correcting test formatting in 2.0.9.

## 2.0.9 - 2026-12-17

* Faraz SMS pattern messages now go directly to IranPayamak using an API key. Earlier versions sent Faraz credentials and pattern data to IPPanel. IPPanel settings are unchanged.

## 2.0.8 - 2026-12-17

* Set up SMS or email registration and a login popup from Quick start.
* Select required and optional profile fields for new OTP accounts.
* Preview six form designs, colors, borders and logos on desktop and mobile before saving.
* Simplify navigation, update the plugin title and add optional feedback before deactivation or removal.

## 2.0.7 - 2026-12-16

- Choose custom recipients for each administrator order notification, with the shared administrator numbers as the default.
- Add an optional administrator notification for cancelled orders.
- Request a fresh storefront page after sign-in so the theme can display the signed-in account menu.

## 2.0.6 - 2026-12-15

- Add `{last_name}` for the customer's billing surname in WooCommerce notification templates. Use `{name} {last_name}` to show both names.
- Format `{total}` in order and cart messages using the WooCommerce store's decimal and thousands separators and number of decimal places.

## 2.0.5 - 2026-12-15

- Protect provider and social login secrets at rest, migrate existing settings and encrypt Bale and Uwaziimobile token caches.
- Keep popup loading interaction-driven and offer a dedicated sign-in page in the same tab that returns visitors to their previous page after sign-in. Avoid opening the mobile keyboard on entry and normalize phone-only fields.
- Add six selectable style previews including Classic, Space-saving and Centered logo.

## 2.0.4 - 2026-12-14

- Restore the full plugin name, Anar SMS Toolkit – SMS Login, Recovery & Marketing for WooCommerce.

## 2.0.3 - 2026-12-14

- Let administrators select any role they can assign, including custom roles, and show a warning before saving a role with custom permissions. Explain unavailable automatic roles and use a standard eligible role when possible.
- Add an optional sign-out destination for Anar, WordPress and WooCommerce in Registration and accounts.
- Rename the plugin to Anar SMS Toolkit, with the Persian name جعبه ابزار پیامکی انار.

## 2.0.2 - 2026-12-09

- Replace the old shield artwork with the international pomegranate, diamond seeds and broadcast arcs in the shared admin header and dashboard overview. Version the header image URL so upgraded installations refresh it.
- Use a compact monochrome SVG outline icon, encoded as a data URI, so WordPress recolors the menu for the selected admin color scheme.
- Replace static directory icons with 128px and 256px GIFs: Anar, SMS, secure login, commerce, loyalty, then Anar in a seamless 12.6-second shape-morphing loop. Remove competing PNG icons so the directory selects the animated assets.
- Retain site/custom form logos and all existing account, gateway and marketing settings.

## 2.0.1 - 2026-12-08

- Replace Textplode's PHP 8 throw expression with a PHP 7.4-compatible explicit null check. Preserve integer/string zero balances and report missing credit as an account-credit error.
- Preserve the compatibility fix in the reproducible gateway importer.
- Add balance regression coverage and make PHP 7.4 package checks mandatory in the publishing workflow.

## 2.0.0 - 2026-12-08

- Refresh Persian and English directory banners with angled green free badges, six actual interface screenshots per language and a searchable provider list in the directory description.
- Keep provider cards at a compact fixed size when filtering to one, two or four results.
- Integrate the optional country prefix into the phone field and display the masked OTP destination in a matching card.
- Add independently bundled gateway transports with a lightweight selected-provider delivery path and an admin-only searchable catalog.
- Add Telegram Gateway, Meta WhatsApp, UltraMsg, Facebook, GitHub, Microsoft and optional Firebase phone sign-in.
- Support international canonical numbers, country selection, regional formatting and server-side verification restrictions.
- Add accessible digit-box OTP input, compact appearance controls and scoped popup CSS. Remove shortcut cards and hide credit before activation.
- Preserve email/Google behavior and add protocol, account-ownership, replay, performance and mobile browser regression checks.

## 1.18.0 - 2026-12-05

- Add optional required Anar sign-in before classic and block checkout. Return customers to checkout after sign-in or registration without changing their cart; preserve existing order-payment and confirmation routes.
- Reject direct guest checkout submissions through classic checkout and the Store API while the option is enabled. Keep the existing checkout reminder and all behavior unchanged by default.

## 1.17.1 - 2026-12-03

- Send failed Google callbacks to a dedicated server-rendered Anar sign-in form, preserving a safe return destination for the next attempt. Errors remain visible with popup-only homepages, native login replacement disabled, and JavaScript disabled.
- Recover older frontend/native-login error URLs through the same form. Keep ordinary WordPress password sign-in available and prevent redirect loops.
- Normalize unknown or malformed error values to a fixed local message and consume the URL flag only after an actual form notice is rendered; focus the notice for keyboard and screen-reader users.
- Preserve the existing OAuth validation and add error-handoff regression coverage.

## 1.17.0 - 2026-12-03

- Allow Google as the only sign-in method. Preserve an explicit empty code-method selection without silently restoring SMS, and retain the previous working selection when the last method is disabled or Google-only credentials are incomplete.
- Update shared page, popup, block/Elementor, WordPress and WooCommerce sign-in forms for Google-only use: remove OTP inputs and dividers, adapt instructions and footer copy, and focus the Google button in popups. Reject direct code requests and verification when code sign-in is disabled.
- Add an administrator Google connection test using the same OAuth callback and PKCE transport as customer sign-in. Test saved credentials before visitor activation, show distinct completion and test results, invalidate results when credentials or callback change, and explain failed or unfinished tests.
- Bind tests to the initiating administrator session and a one-time browser state, atomically claim callbacks, and keep test results free of Google identity, email, tokens and secrets. Tests never create accounts, link identities or replace WordPress sessions.
- Bound site/custom logos to a fixed 150 × 48 px login slot with contain scaling, resistant to theme and WooCommerce image rules. Preserve the compact account-panel logo size and reserve image dimensions before loading.
- Refresh bundled Persian translations and add Google-only, security and browser regression coverage.

## 1.16.0 - 2026-12-02

- Bring SMS, email, Bale and Google into one Sign-in methods list with local connection status and direct setup controls. Keep the Google setup visible in administration and disable activation until both OAuth credentials are entered.
- Replace the step carousel with a saved-state Quick start checklist. Group account registration and redirects, form appearance and placement, and security limits into focused sections.
- Keep old Google, shortcode and WooCommerce section links working, retain stored settings and Google secrets, and save OTP limits with the main settings form.
- Show the visitor Google button only when enabled and configured, and update bundled Persian translations.

## 1.15.4 - 2026-11-27

- Remove the default WordPress form background, border, shadow and overflow clipping inside the opt-in Anar login theme. Keep the Anar card and native form spacing, and remove inherited core spacing from custom Anar forms.

## 1.15.3 - 2026-11-27

- Extend the opt-in WordPress login theme to core password sign-in, recovery/reset forms, notices, navigation and the language chooser. Preserve WordPress form handling and configured Anar branding.
- Display personal-data search results in a dedicated inline panel, with an explicit no-records heading and the searched number. Keep the number in the search field and avoid reliance on generic WordPress notice styling.
- Redirect submitted searches and erasures to private, expiring result pages so feedback survives normal admin navigation and reloads without resubmitting the operation.

## 1.15.2 - 2026-11-27

- Show user tools in both admin menus only while unmatched Digits source records need review or migration. Hide irrelevant Digits guidance and remove both links when migration finishes.
- Search local personal records before explicit erasure, show category counts and clear success/error results, and reject expired, reused or changed previews while preserving accounts and orders.
- Render support inside the shared Anar workspace and add contextual developer guidance for each extension hook.
- Update the sign-in guide for the current connection, code, message and SMS test workflows, with illustrated step navigation and direct sender-category links.

## 1.15.1 - 2026-11-27

- Hide dedicated settings links for disabled capabilities in the shared admin workspace; keep settings needed by other active capabilities available.
- Synchronize the workspace navigation and WordPress commerce/credit submenus immediately after a feature switch, including state reconciliation after a lost save response.
- Fall back to the feature catalog when a disabled section is requested or remembered, and restore enabled settings and the sign-in setup guide without a manual reload.
- Preserve capability settings and stored data. Add rendered-navigation tests and disposable WordPress checks for each capability.

## 1.15.0 - 2026-11-26

- Add an on-demand account phone audit and a previewed, additive migration of existing Digits users to Anar.
- Detect duplicate, inconsistent, unsupported and unverified source numbers. Preserve accounts, credentials, roles, orders and Digits metadata; recheck changed records before linking.
- Show migration only when unmatched Digits source records exist and no completed migration receipt is present. Batched audit and migration run only on the administrator's user-tools screen, without frontend scans, scheduled jobs or tools assets on other admin pages.
- Show one reminder per eligible administrator, using a one-time cached existence check rather than repeated source queries. Completed migration suppresses the reminder.

## 1.14.1 — 2026-11-24

- Add an administrator support page and visible links to the Anar homepage discussion for questions, problems and suggestions.
- Explain optional private contact details and questions without ratings, with bundled Persian translations.
- Link the installed-plugin description and WordPress.org introduction/FAQ directly to the product and support pages.

## 1.14.0 — 2026-11-20

- Add a dedicated SMS test and troubleshooting workspace with a free local configuration check, revision-bound saved-message test and a credential-free support report.
- Keep independent connection and code-setting saves compatible with test readiness; prevent sending with unsaved or stale configuration. SMS tests target the displayed provider without sending through Bale.
- Refresh shared administration with a light header, pomegranate actions, blue/teal/violet/amber shortcuts and responsive navigation; retain current recovery, delivery and store workflows.

## 1.13.1

- Refresh the admin rose palette: borderless pink active navigation, red enabled switches and consistent selected cards and buttons.

## 1.13.0

- Add delivery-independent, confirmed recovery codes, first-login enrollment and a host-only per-account recovery command.
- Keep recovery available on delivery failure and require prepared recovery for new MFA activation.
- Queue feature changes without locking other controls and consolidate queue cancellation queries.
- Place cart reminder timing, messages and discounts next to cart records; improve internal navigation and modernize provider cards and shared admin surfaces.

## 1.12.0 - 2026-11-19

- Share administration framing and five navigation groups across settings and specialized workspaces.
- Keep existing independent forms and routes; remove generic campaign reports from invoice settings.
- Align store form spacing and contextual help; add a recommendation badge to Meli Payamak.

## 1.11.0 - 2026-11-19

- Save individual feature switches immediately, preserving unrelated capability settings and handling stale state.
- Give provider credentials and OTP generation independent forms and scoped saves with visible success and error feedback. Hidden invalid logo URLs no longer block connection changes.
- Add read-only connection checks, a permanent active-message panel with unsaved-connection warnings, and modal editor buttons.
- Separate code generation from sign-in/recovery messages; refine two-column input spacing, navigation headings and connection links.

## 1.10.0 - 2026-11-19

- Use one active SMS provider for login, store and campaigns. Ignore retired overrides; block mismatched templates until reviewed.
- Move long guidance into accessible contextual help outside clipped and animated panels.
- Refine feature typography, navigation, OTP spacing and custom registration setup.

## 1.9.1 - 2026-11-19

- Fill untranslated Persian strings from the bundled catalog when an installed language pack lacks newer messages. Preserve existing language-pack translations and English locale switching.
- Move saved-form preview next to core status and developer credits to the bottom of settings.
- Show cached SMS credit in a compact row with visible low/stale/error states and accessible check times.
- Use Anar's primary color for settings navigation, with white text and a distinct selected tab.

## 1.9.0 - 2026-11-19

- Replace delivery priorities, backups and linked-contact broadcasts with three simple SMS, Email and Bale choices. SMS and Bale share one mobile challenge; email uses the entered address.
- Group connection configuration into SMS providers, email and messengers while keeping the original SMS cards and account forms.
- Add an independent shared SMS default for new features, with explicit sign-in, store, campaign and message choices preserved.
- Order every SMS provider picker by saved connection completeness and mark incomplete or unavailable choices with a warning.
- Show each account's saved uses, inactive assignments and unselected purposes below its credentials.
- Limit Bale v2/v3 connections to OTP; preserve existing account credentials and dedicated SMS templates during migration.
- Invalidate legacy autoloaded message caches after atomic saves. Update bundled Persian translations and the setup guide.

## 1.6.2 - 2026-11-18

- Add slim, rounded scrollbars scoped to Anar administration dialogs, Meli Payamak signup, frontend sign-in popups and the isolated saved-form preview.
- Preserve wheel, touch and keyboard scrolling for long dialog content, with standard scrollbar styling for Firefox and system colors in forced-color mode.
- Keep page and other-plugin scrollbars unchanged.


## 1.6.1 - 2026-11-18

- Keep the combined WordPress directory description below 2,500 words, including custom service and privacy sections.
- Add a release check that accounts for custom sections appended by the WordPress readme parser.


## 1.6.0 - 2026-11-18

- Integrate capability switches into Settings and organize store controls.
- Inherit the sign-in provider for store messages unless an independent provider or per-message binding is saved.
- Enforce tax-aware recovery coupon ceilings in both cart and order calculations; preserve issuance expiry.
- Add Bale Safir OTP with temporary token caching.
- Add three Elementor widgets using existing Anar shortcodes.
- Add two invoice templates, display controls and protected sample/order previews.
- Preserve all fixes and directory assets from 1.5.9.

## 1.5.9 — 2026-11-11

- Redesign the Features screen with a distinct color and icon for each of its 19 capabilities and a responsive layout.
- Add complete Persian and English summaries and accessible switches that show each capability’s state.

## 1.5.8 — 2026-11-11

- Preselect Meli Payamak on fresh and unconfigured installations and highlight the selected SMS provider.
- Open the message editor with a visible notice when the SMS provider selection is unsaved.
- Use a compact editor with segmented delivery choices, an accessible variable list and a prominent confirmation before discarding edits.

## 1.5.7 — 2026-11-11

- Open the SMS editor with the saved provider selected and preserve existing message-specific providers.
- Show only the delivery methods and fields supported by the selected provider.
- List all available variables for each message and mark required values.

## 1.5.6 — 2026-11-10

- Refresh the WordPress.org banners and search icon, and use a transparent Anar mark in the WordPress admin.

## 1.5.5 — 2026-11-10

- Add an administrator dashboard widget with feature status and recorded SMS outcomes for today and the last seven days.
- Show saved SMS balances in compact rows with low-credit warnings on the dashboard and relevant Anar screens.

## 1.5.4 — 2026-11-10

- Add the Persian name, a bilingual summary, and a Persian feature overview to the WordPress.org listing.

## 1.5.3 — 2026-11-09

- Add a labeled registration link for SMS.ir in its SMS provider settings.

## 1.5.2 — 2026-11-09

- Add a labeled registration link for IPPanel in its SMS provider settings.

## 1.5.1 — 2026-11-09

- Open the sign-in popup immediately and show loading inside it using the configured brand color.
- Apply the sign-in field style to phone and email inputs, with room for the icon in either text direction.
- Offer password recovery in the popup when password sign-in and SMS password recovery are enabled.

## 1.5.0 — 2026-11-09

- Use a published MRN Forms registration form to collect custom fields, verify the mobile number and create the WordPress account.
- Let MRN Forms verify mobile numbers through Anar’s configured SMS service before accepting a submission.
- Show immediate loading feedback when the sign-in popup is requested, and start downloading its assets alongside the form.

## 1.4.2 — 2026-11-09

- Display Meli Payamak plans as selectable cards with the current plan price and rate per SMS when the API currency is confirmed.
- Filter digits from signup name fields and reject invalid names before forwarding registration requests.

## 1.4.1 — 2026-11-09

- Use the current Anar number for sign-in and password recovery. Treat Digits and other legacy phone metadata as migration fallbacks only, and migrate it only after verification.
- Update the directory description and Persian setup guides. Link to the latest release so the docs do not display stale version numbers.

## 1.4.0 — 2026-11-09

- Send OTP, commerce and marketing SMS through one transport per provider (`send_template` / `send_text`); remove the duplicated endpoint switch from the notification sender.
- Issue and verify every one-time code (login, second step, password reset, number linking, stock alerts) through one `CodeChallenge` service.
- Share one hourly code allowance per mobile number across all purposes and check the network address first, so one address cannot exhaust a victim's allowance.
- Add an invisible, self-hosted proof-of-work bot check for public code requests, adaptive by default; its solver loads only when the server asks for it.
- Read the visitor address from a chosen CDN header (ArvanCloud, Cloudflare, load balancers) and group IPv6 visitors by /64.
- Resolve phones to accounts in one query through `PhoneDirectory`; read `digits_phone` openly for sites migrating from Digits.
- Let signed-in customers change their mobile number with proof of the current contact and the new number, and sign out other devices.
- Add optional per-role sign-in destinations and an optional name step right after sign-up.
- Add block editor blocks for the sign-in form, sign-in button and SMS password reset, rendered by the existing shortcodes.
- Load the popup loader as a deferred, browser-cached file instead of reading and inlining it on every page.
- Record traffic insights through a REST beacon without a cached nonce or transients.
- Register game-budget coupon filters only while the games module is on or capped game coupons exist.

## 1.3.0 — 2026-11-09

- Add a shared, browser-bound authenticator verification flow and separate account-security challenges from login codes.
- Add encrypted authenticator enrollment and single-use recovery codes for optional account protection.
- Add optional passkey enrollment, sign-in, naming and revocation with a bundled, isolated WebAuthn verifier; require HTTPS and PHP 8 for this module.
- Share one branded frame and three visual presets across sign-in and account-security steps.
- Require fresh identity proof for security changes and recovery-code regeneration; reject passkey replay and invalid origins, signatures or device counters.
- Add an optional four-step setup guide within Settings, reusing existing controls and the shared message dialog.
- Preview the saved sign-in form in an administrator-only, nonce-protected inert dialog without sending codes or creating sessions.
- Generate authenticator setup QR codes locally, retaining the manual setup key when QR rendering is unavailable.
- Keep account-security engines and assets unloaded on unrelated public requests; add regression checks for the load budget.


## 1.2.4 — 2026-11-08

* Remove the redundant commerce template tab and resolve older template URLs to automation settings.
* Place each order message next to its switch and each recovery message next to its existing timing field.
* Expose game-phone and stock-request verification messages in their own modules, using the same shared dialog.
* Label delivery history as Sending report and retain the complete catalog under Settings.
* Document the proposed login roadmap separately from implemented features.

## 1.2.3 — 2026-11-08

* Move message configuration and shared marketing rules into the existing Settings layout; remove the separate visible message menu and redirect legacy URLs.
* Reuse one on-demand message dialog from all module summaries, with independent asynchronous saving, inline validation, saved-message reload and separate gift variants.
* Preserve parent drafts, filters, scroll and keyboard focus; handle unsaved changes inside the dialog, including browser Back and variant changes.
* Share control styles across settings, commerce and the feature catalog; use a full-screen mobile editor and responsive message rows.
* Support contextual info help in dynamically loaded editors and verify capability, nonces, stale revisions and mocked exact-message tests.

## 1.2.2 — 2026-11-08

* Persist a protected coupon type so disabling or removing Anar cannot turn a monetary gift into an uncapped WooCommerce percentage.
* Migrate earlier capped coupons without changing their face value, reservation or ordinary display type.
* Verify no-plugin calculations and idempotent storage migration.

## 1.2.1 — 2026-11-08

* Centralize SMS configuration in Messages and templates while retaining module timing, audiences and rewards.
* Support per-purpose authentication templates, explicit text/template delivery, ordered variable mapping, sample previews and exact-message tests.
* Add separate gift/no-gift bindings and shared campaign settings.
* Retain legacy configuration without destructive migration; isolate message writes and invalidate reviewed bindings after account changes.
* Redesign all ten games with themed SVG/CSS surfaces, a multi-segment rotating wheel, real scratch coverage, opening boxes, flipping cards, sequential reels and a server-driven memory board.
* Add shared/per-game/combined quotas, named weighted prize tiers, shared or dedicated inventory, winner/percentage-point caps and campaign dates.
* Preserve earlier issuance totals; serialize reservations and recover interrupted requests without spending another attempt or issuing another coupon.

* Upgrade the monetary schema for earlier 1.2.0 test packages independently of the plugin version.
* Add monetary prize budgets, gross coupon ceilings, payment settlement and safe expiry reconciliation for classic and block checkout.
* Show the feature catalog once in the admin menu; retain alternate bookmarked routes without another visible entry.

## 1.1.1 — 2026-11-08

* Add in-page SMS phone verification for existing signed-in accounts without creating or switching accounts.
* Bind verification codes to the current account and session, enforce expiry and limits, and preserve existing phone ownership.
* Separate shared reward settings from per-game text and quiz-only question fields.
* Add editable gift names and result messages, label wheel outcomes and align the pointer with the issued reward.
* Show contextual info on hover, keyboard focus or touch, with Escape dismissal.

## 1.1.0 — 2026-11-08

* Add optional account credit monitoring with native provider units, cached status and administrator-only balance pages.
* Add per-account periodic checks, optional low-credit warnings and numeric thresholds; inactive features stay in the secondary catalog.
* Keep provider credentials outside cached records, preserve successful values on connection failures and reject stale or changed-unit warnings.
* Stop all scheduled checks when the feature or plugin is disabled.

## 1.0.0 — 2026-11-07

* Remove the separate signup consent checkbox and lengthy explanation; keep clear form submission and service/privacy links.
* Present MPSMVDR as a copyable account top-up discount code, separately from registration invoices.

## 0.8.4 — 2026-11-07

* Add the Meli Payamak Anar-user discount badge, copyable MPSMVDR code and disclosed referral signup.
* Add an opt-in registration dialog backed by the private MRNWP service; an unavailable service falls back to the referral website.
* Preserve the selected SMS provider and isolate registration from delivery credentials and checkout.

## 0.8.3 — 2026-11-07

* Publish the dedicated Persian and English Anar product pages at mrnwp.ir/anar/.
* Link the product website from the plugin header, administration credits and public listing.

## 0.8.2 — 2026-11-07

* Add MaxSMS to login, password recovery, store and campaign provider selections.
* Reuse the Panelchi-compatible pattern transport with separate MaxSMS credentials and templates.
* Add Persian guidance and regressions for OTP, multi-variable commerce delivery, rejected responses and credential isolation.

## 0.8.1 — 2026-11-06

* Bundle and register complete Persian runtime catalogs so WordPress.org installs follow the site/user language without a separate download.
* Preserve official/custom language pack priority and English LTR operation.
* Rewrite the public listing, setup and FAQ for Persian-speaking store owners and the expanded feature set.
* Verify fresh-install localization, locale switching and both PHP/MO catalog formats.

## 0.8.0 — 2026-11-06

* Add SMS password reset, automatic cart capture without a separate checkbox, single-use recovery gifts and HPOS order/shipment events.
* Add lifecycle, purchase prediction, smart offers, segmented scheduled bulk SMS, stock subscriptions, honest surveys, next-purchase and birthday gifts, printable invoices, promotional games and customer referrals.
* Add real-data recovery and campaign dashboards, masked message reports, optional first-party traffic insights and expanded privacy/retention controls.
* Keep new campaign modules disabled until configured; add regression checks and Persian translations.
* Load runtime services only for enabled capabilities, query only the selected admin report, and keep inactive capabilities in a lower-priority catalog with concise contextual guides.


## 0.7.0 — 2026-11-06

* Enable the direct IPPanel adapter in the public package for login and commerce messages.
* Add Panelchi approved-pattern delivery for OTP and multi-variable WooCommerce messages.
* Validate queued request status and identifiers; preserve separate login and recovery templates.
* Add automatic WordPress.org publishing for stable GitHub releases.

* Restrict public OTP and Google registration to Subscriber or Customer roles with basic read capabilities, including after role filters. Unsafe saved settings fall back to a checked Subscriber role; registration stops if that fallback is unsafe or missing.
* Run the WordPress account and authentication filters before issuing a passwordless session, honor denials, and reject a substituted user identity.
* Require a verified Google email at the account service boundary as well as the OAuth callback.

## 0.6.0 — 2026-10-29

* Rename the product to Anar Toolkit and use the anar-toolkit text domain/release folder.
* Add optional payment confirmations and three-stage consent-based cart/unpaid-order recovery.
* Add multi-variable commerce templates for the existing SMS adapters, independent from OTP templates.
* Add a local atomic queue, per-phone caps, sending hours, single-use recovery codes, opt-out confirmation and masked reports.
* Add privacy exports, erasure, retention and explicit commerce service disclosures.
* Exclude bundled translation catalogs from the WordPress.org ZIP; development catalogs and a separate Persian language pack remain available.

## 0.5.0 — 2026-10-23

### Replacing every login

- New **Replace the theme's login** setting (on by default): all WooCommerce login forms — including `woocommerce_login_form()` and theme overrides of it — show the passwordless form, and theme login links for signed-out visitors open the login popup
- WoodMart: the header dropdown and side-panel password forms are removed; the account icon, mobile toolbar and side-panel opener open the popup
- New **Also replace wp-login.php** setting (off by default) with a "Sign in with a password" link that always keeps the original form reachable
- Popup and shared forms include a "Sign in with a password instead" link; after sign-in the visitor lands on the page the link pointed to

### Fixes

- The first page after signing in could show the signed-out version: WordPress speculative loading prefetched it on pointer-down. Login targets are now excluded from prefetching for visitors, and the sign-in response sends `Clear-Site-Data: "prefetchCache", "prerenderCache"`
- The plugin's own logo is no longer shown on the frontend

### Branding

- New **Form logo** setting: site logo (WoodMart header logo, Customizer logo, or site icon), custom image with media picker, lock icon, or none; wide logos keep their proportions, and an image logo replaces the site-name text
- The inline loader is about 1.7 KB gzip, up from 1.1 KB, as it now recognises theme login links

## 0.4.1 — 2026-10-23

- **Test SMS uses the form as it is now:** the selected provider and entered credentials are tested before saving, nothing is stored, and blank secret fields fall back to the saved values. Previously the saved provider was tested, so choosing Meli Payamak without saving reported a Kavenegar error
- **Meli Payamak sender number:** besides the shared service line with a template (BaseServiceNumber, recommended), plain-text sending from a dedicated number (SendSMS) is now supported

## 0.4.0 — 2026-10-23

### WooCommerce

- My Account: the passwordless form replaces WooCommerce's login and register forms (or sits above them), with a "Sign in with a password instead" fallback
- Checkout: "Returning customer?" opens the code form and returns the customer straight to checkout; follows WooCommerce's login reminder setting
- The verified mobile fills an empty billing phone; new users get the `customer` role; My Account is the default destination after sign-in
- `woocommerce_login_redirect` is applied, and the form's assets load in `<head>` on these pages
- Everything is loaded only when WooCommerce is active

### Login popup

- Opens from any `#anar-login` link (for example a menu item), elements with `anar-login-trigger`, or the new `[anar_login_button]` shortcode
- Pages carry only an inline loader of about 1.1 KB gzip; the form, CSS and JS are fetched on first click and preloaded on hover or focus
- Native `<dialog>` with focus handling, Esc and backdrop close; after sign-in the visitor stays on the same page
- `[anar_login redirect="..."]` attribute for any form

### Two-step verification

- Optional second step for password sign-ins (wp-login.php, WooCommerce, anything using `wp_signon`) for privileged users or everyone
- The code goes to the linked mobile, or the account email when no mobile is linked; the password session is revoked until the code is verified
- Code and Google sign-ins skip it, as they already prove ownership; XML-RPC password sign-in is refused for affected accounts
- Hooks: `anar_login_two_factor_required`, `anar_login_two_factor_passed`, `anar_login_verified_session`

### Other

- Settings are autoloaded, so ordinary page views still run no Anar Login queries with every feature enabled
- New hooks: `anar_login_enqueue_assets`, `anar_login_default_redirect`

## 0.3.1 — 2026-10-23

### Added

- **Custom gateway** for any SMS panel with a web API: endpoint URL, GET/POST, form or JSON body, a raw JSON template for nested APIs, headers, four recipient formats, and a success-text check. TLS verification stays on and only 2xx responses count as delivered
- Provider fields can now be text, URL, textarea, or select, with placeholders and help text; plain label strings keep working

### Performance

- Assets are registered globally but enqueued only where `[anar_login]` or `[anar_account]` is used; in post content the stylesheet now prints in `<head>`, removing the flash of unstyled content
- The frontend script loads with the `defer` strategy
- SMS providers are built lazily on first use instead of on every request
- The schema version option is autoloaded, removing one database query from every page
- Settings defaults are memoized per request

### Fixes

- Admin notices from WordPress and other plugins were squeezed into the settings header; they now stack above the settings card
- The "Core is active" badge no longer wraps into several lines in Persian
- Themes can now register providers from `functions.php`, which loads after `plugins_loaded`

## 0.3.0 — 2026-10-23

### Security

- Verification attempts are now reserved with one conditional `UPDATE`, so parallel requests can no longer exceed the per-code attempt limit
- OTPs are stored as a keyed HMAC bound to the recipient and compared with `hash_equals` (codes from 0.2.0 still verify during the upgrade)
- Roles that can manage the site, users, plugins, or unfiltered HTML can no longer be chosen as the registration role
- Google sign-in uses PKCE; the state stays bound to an HttpOnly cookie but no longer to the IP address, which failed on mobile networks
- New phone accounts get a random username instead of the phone number, so numbers no longer leak through usernames or author URLs (`anar_login_new_user_login` restores custom schemes)
- New `anar_login_can_authenticate` filter and multisite spam check before a session is created

### Fixes

- Persian and Arabic digits typed into the code field were stripped, making the code look incomplete
- Meli Payamak error responses were reported as successful deliveries
- Settings of providers added with `anar_login_sms_providers` were dropped on save
- Bare 10-digit numbers such as `989xxxxxxxx` were truncated during normalization
- A failed SMS or email delivery no longer locks the user out for the whole resend cooldown
- Sign-in requests no longer send a REST nonce, so a stale nonce from a cached page cannot block a login
- Translations and upgrades now load on `init`, avoiding the WordPress 6.7 early-translation notice

### Experience

- The code is submitted automatically once complete, and pasted text such as "Code: 12345" is reduced to its digits
- Android Chrome can fill the code from the SMS (WebOTP); iOS one-time-code suggestions keep working
- New sign-in mode setting: mobile or email, mobile only (numeric keypad), or email only
- `redirect_to` is honored and core's `login_redirect` filter is applied, for both OTP and Google sign-in
- Google sign-in failures return to the login form with a readable message instead of a JSON error page
- Loading spinners, step transitions, an error shake, a localized resend countdown, focus rings, and LTR-mirrored arrows
- Brand colors derive their dark and soft tones automatically; fields use 16px text so iOS does not zoom
- Larger, more readable text in the login form, account panel, and admin
- Admin: test SMS tool showing the provider's exact response, and a guide for Android code filling

## 0.2.0 — 2026-08-01

- Added English as the source language and bundled a complete Persian (`fa_IR`) translation
- Added automatic LTR/RTL direction across the login, account, and admin interfaces
- Reworked directional styling with CSS logical properties
- Localized JavaScript validation and copy-feedback messages
- Updated plugin metadata and admin credits for Mehran Marandi

## 0.1.0 — 2026-07-31

- معماری مستقل و namespaced برای ورود بدون رمز
- OTP موبایل و ایمیل با hash، expiry، مصرف اتمیک و محدودسازی
- providerهای کاوه‌نگار، ملی پیامک، IPPanel، فراز SMS و SMS.ir
- Google OAuth 2.0 Authorization Code flow
- REST API ورود و به‌روزرسانی پروفایل
- فرم ورود و پنل کاربری RTL و واکنش‌گرا
- پنل تنظیمات حرفه‌ای، مستندات توسعه و CI
