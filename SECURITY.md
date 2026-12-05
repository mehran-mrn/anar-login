# Security Policy

## Supported versions

تا انتشار نسخهٔ پایدار، فقط آخرین commit شاخهٔ اصلی پشتیبانی امنیتی می‌شود.

## Reporting a vulnerability

آسیب‌پذیری را در issue عمومی همراه با secret، API key، شماره واقعی یا کد OTP منتشر نکنید. از بخش **Security advisories** مخزن GitHub و گزینهٔ **Report a vulnerability** استفاده کنید.

در گزارش این موارد را بنویسید:

- نسخهٔ WordPress، PHP و Anar Login
- گام‌های بازتولید حداقلی
- اثر امنیتی
- request/response پاک‌سازی‌شده از دادهٔ شخصی و secret

## Operational guidance

The optional checkout sign-in gate treats anonymous classic and Store API order submissions as untrusted even if the page redirect is bypassed. It rejects them before checkout creates an account or places an order. Its standalone form uses the store's canonical checkout URL, not a query-supplied return address, and sends no-cache headers. Existing order-payment and confirmation endpoints retain WooCommerce's own access checks. Disabling the login module or this opt-in restores the store's normal guest-checkout policy.

A checkout-started WooCommerce session retains a one-time return intent for at most 30 minutes, so a separate registration form can still return the customer to checkout. The intent contains only an expiry, is consumed after successful authentication and never provides authentication or order access itself.

- سایت production را با HTTPS اجرا کنید.
- `WP_DEBUG_DISPLAY` را در production خاموش کنید.
- برای سایت پرترافیک persistent object cache فعال کنید.
- نقش کاربر تازه را روی کمترین سطح دسترسی نگه دارید.
- API key پیامک و Google Client Secret را دوره‌ای تعویض کنید.
- headerهای proxy را فقط از proxy شناخته‌شده بپذیرید.
