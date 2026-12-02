# معماری و مدل امنیتی

## مرزهای اصلی

`Plugin` فقط composition root است. کنترلرهای REST ورودی HTTP را تحویل سرویس‌های کاربردی می‌دهند و هیچ provider مستقیماً کاربر یا دیتابیس را تغییر نمی‌دهد.

- `OtpService`: ساخت، ارسال و تأیید challenge
- `OtpRepository`: تنها مالک جدول OTP
- `RateLimiter`: محدودیت fixed-window با transient/object cache
- `ProviderRegistry`: انتخاب Strategy پیامکی
- `UserService`: تنها سرویس ساخت کاربر و ایجاد session وردپرس
- `GoogleAuth`: state، token exchange و دریافت userinfo

## چرخهٔ OTP

1. هویت نرمال و اعتبارسنجی می‌شود.
2. محدودیت cooldown و سقف ساعتی برای هویت و IP بررسی می‌شود.
3. با `random_int` کد تولید و به‌صورت HMAC وابسته به هویت (`wp_salt( 'secure_auth' )`) ذخیره می‌شود.
4. provider کد را ارسال می‌کند. در شکست ارسال، challenge فوراً consume و cooldown آزاد می‌شود.
5. هنگام تأیید، زمان انقضا بررسی و یک تلاش با `UPDATE ... WHERE attempts < max` به‌صورت اتمیک رزرو می‌شود؛ درخواست‌های موازی نمی‌توانند از سقف تلاش عبور کنند.
6. hash با `hash_equals` مقایسه می‌شود (کدهای نسخهٔ 0.2 با `wp_check_password`).
7. update شرطی دیتابیس challenge را اتمیک consume می‌کند.
8. کاربر موجود وارد یا در صورت مجازبودن ساخته می‌شود.

جدول هیچ شماره یا ایمیلی نگه نمی‌دارد؛ فقط HMAC هویت ذخیره می‌شود.

## Rate limit

دو کلید مستقل استفاده می‌شوند:

- identity: سقف قابل‌تنظیم و cooldown ارسال
- IP: چهار برابر سقف هویت برای کاهش حملهٔ توزیع‌نشده

در سایت‌های پشت CDN یا reverse proxy، فقط پس از تعریف فهرست proxyهای قابل‌اعتماد، `anar_login_client_ip` را برای استخراج header مناسب فیلتر کنید. پذیرش مستقیم `X-Forwarded-For` بدون trust boundary ناامن است.

Transient برای نصب تک‌سرور مناسب است. سایت‌های پرترافیک باید persistent object cache داشته باشند یا `RateLimiter` را در نسخهٔ بعدی با storage اتمیک خارجی جایگزین کنند.

## Google OAuth

- Authorization Code flow همراه با PKCE (S256)
- state تصادفی ۲۵۶ بیتی
- تطبیق state با HttpOnly/SameSite=Lax cookie و transient کوتاه‌عمر (بدون اتصال به IP، که در شبکهٔ موبایل مدام تغییر می‌کند)
- redirect نهایی فقط پس از `wp_validate_redirect`؛ خطاها با `anar_login_error` به صفحهٔ ورود برمی‌گردند و فقط کدهای شناخته‌شده نمایش داده می‌شوند
- استفاده از endpoint استاندارد OpenID Connect userinfo
- پذیرش فقط `email_verified`

## Trust و خروجی

- تمام ورودی‌ها در boundary مربوط sanitize/validate می‌شوند.
- خروجی HTML با توابع escaping وردپرس تولید می‌شود.
- درخواست provider از WordPress HTTP API و TLS verification پیش‌فرض استفاده می‌کند.
- جزئیات پاسخ provider فقط در `WP_Error::data` قرار دارد و endpoint عمومی متن عمومی را برمی‌گرداند؛ در محیط production نمایش debug وردپرس باید خاموش باشد.

## محدودیت‌های نسخهٔ 0.1

- اتصال/تغییر شماره یا ایمیل از داخل پنل هنوز workflow جداگانه ندارد.
- rate limit مبتنی بر transient است.
- providerها باید با حساب واقعی و الگوی همان مشتری smoke test شوند؛ پاسخ سرویس‌ها ممکن است با نسخه یا قرارداد حساب فرق کند.
- multisite و headless cross-origin هنوز سناریوی رسمی نیستند.

## منابع API providerها

- IPPanel Edge Pattern API: <https://ippanelcom.github.io/Edge-Document/fa/docs/send/pattern/>
- Kavenegar REST Verify Lookup: <https://www.postman.com/kavenegarrestapi/kavenegar-s-public-workspace/documentation/v5ppwag/kavenegar-rest-api>


## Google setup test and Google-only sign-in (1.17.0)

- Code-method settings may explicitly be empty when Google is enabled and configured; `identity_mode=none` rejects public OTP request and verify calls. Code challenges used by independent security features retain their purpose-bound behavior.
- `GoogleClient` owns the shared authorization URL, PKCE challenge, token exchange and verified-userinfo validation. It has no account or session side effects. `GoogleAuth` remains responsible for visitor login through `UserService`.
- `GoogleSetupTest` registers the common callback even before visitor Google is enabled. Test states use a distinct prefix/cookie and ten-minute transient, bound to the initiating administrator ID, logged-in session HMAC and a settings fingerprint including the callback URI.
- REST callbacks validate the logged-in cookie directly, since WordPress REST clears current-user authentication without a REST nonce. They never set the WordPress user or auth cookies. Atomic metadata compare-and-swap claims each attempt before exchanging a code; older, replayed, wrong-browser and wrong-session attempts cannot complete a newer test.
- Only administrator actions protected by WordPress nonces start tests or read results. The stored per-administrator result contains status/time, an attempt hash and a keyed credential fingerprint. Google email, subject, profile, access tokens and credentials are not copied into test results. Failed provider descriptions are mapped to fixed local messages rather than reflected or logged.
- Browser-local drafts cannot be tested until saved. A changed credential/callback makes prior results stale. Pending/processing attempts expire as unknown, since invalid client/redirect settings can leave the error on Google's page without returning to WordPress.


## Login error presentation (1.17.1)

`LoginFeedback` wraps failed visitor OAuth callback destinations into a public, read-only `admin-post.php?action=anar_login_feedback` form. This bypasses cached front pages and theme `login_url` filters, without changing OAuth state validation or authenticating the visitor. Historical frontend and native-login error URLs route to the same form. Only whitelisted local message keys are rendered; malformed values use the generic error. Retry destinations use WordPress redirect validation and exclude the consumed error flag. The form uses the shared Anar renderer and branding, sends no-cache headers and does not require JavaScript, popup placement, or native login replacement. The browser focuses a rendered notice and only then removes the error query, including malformed array-shaped keys.
