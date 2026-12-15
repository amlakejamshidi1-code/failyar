# TASK-014 — اجبار HTTPS و هدر HSTS

## وضعیت
**Done** — کد کامل و روی `failyar.ir` مستقر و زنده تأیید شد (۲۰۲۶-۱۲-۱۶).

## هدف
هر درخواست `http://` به `https://` برود و پاسخ‌های امن هدر HSTS داشته باشند، بدون شکستن تمدید خودکار SSL و بدون تغییر رفتار محیط لوکال و تست.

## چرا
کوکی نشست پرچم `Secure` دارد. کاربری که با `http://failyar.ir` وارد شود، مرورگر کوکی را برنمی‌گرداند و ورود بی‌صدا شکست می‌خورد. در ۲۰۲۶-۱۲-۱۵ هیچ ریدایرکتی وجود نداشت.

## پیاده‌سازی
| لایه | فایل | چه چیزی را پوشش می‌دهد |
|---|---|---|
| Apache | `laravel/public/.htaccess` | همه چیز، از جمله CSS/فونت/JS که به PHP نمی‌رسند |
| برنامه | `app/Http/Middleware/ForceHttps.php` | وقتی Apache در دسترس نباشد (مقصد ابری) |

- `301` برای GET/HEAD، `308` برای بقیه: با ۳۰۱ روی POST بدنهٔ فرم ورود گم می‌شود.
- `/.well-known/*` ریدایرکت نمی‌شود تا AutoSSL/ACME نشکند.
- `FORCE_HTTPS` پیش‌فرض `false` است؛ لوکال و تست روی http کار می‌کنند.

## معیار پذیرش
| # | معیار | وضعیت |
|---|---|---|
| ۱ | GET روی http → 301 به https با حفظ مسیر و query | ✅ تست |
| ۲ | POST روی http → 308 | ✅ تست |
| ۳ | پاسخ HTTPS هدر HSTS دارد | ✅ تست |
| ۴ | `max-age` و `includeSubDomains` قابل تنظیم‌اند | ✅ تست |
| ۵ | `/.well-known/` ریدایرکت نمی‌شود | ✅ تست |
| ۶ | با `FORCE_HTTPS=false` هیچ ریدایرکتی نیست | ✅ تست |
| ۷ | `/up` سالم می‌ماند | ✅ تست |
| ۸ | الگوی `.env` تولید کلید را دارد | ✅ تست |
| ۹ | روی `failyar.ir` واقعاً فعال است | ✅ زنده (۲۰۲۶-۱۲-۱۶) |

## شواهد
- `php artisan test --filter=ForceHttpsTest` → **۹ تست / ۱۹ assert** پاس.
- `php artisan test` → **۳۴۹ تست / ۱۲۶۱ assert**، EXIT=0.
- `deploy-https.sh` در سندباکس دو بار اجرا شد: بار اول `.env` را کامل کرد، بار دوم تشخیص داد و دست نزد.
- استقرار واقعی با `06_DEPLOY/server/deploy-https-via-cpanel.ts` از طریق cPanel UAPI (بدون SSH)؛ فایل‌های مستقرشده بایت‌به‌بایت با مخزن مقایسه شدند.
- پاسخ زندهٔ سرور:
  - `http://failyar.ir/login` → `301` با `Location: https://failyar.ir/login`
  - `POST http://failyar.ir/login` → `308`
  - `http://failyar.ir/` → `301` به `https://failyar.ir/`
  - `https://failyar.ir/login` → `200` + `strict-transport-security: max-age=31536000; includeSubDomains`
  - `https://failyar.ir/up` → `200`
  - `http://failyar.ir/.well-known/acme-challenge/x` → `404` بدون ریدایرکت (تمدید SSL سالم می‌ماند)
  - کوکی نشست: `secure; httponly; samesite=lax`
  - `www.failyar.ir` هم ۳۰۱ + HSTS + گواهی معتبر (`*.failyar.ir`)

## استقرار (انجام‌شده)
SSH روی این هاست بسته است، پس استقرار از راه cPanel UAPI انجام شد:

```bash
CP_USER=failyar CP_PASS=... bun 06_DEPLOY/server/deploy-https-via-cpanel.ts
```

اسکریپت idempotent است (اجرای دوم فقط ۰ تغییر می‌دهد)، از هر فایل بکاپ می‌گیرد، و بلاک `.htaccess` را بین دو نشانهٔ `# BEGIN/END Failyar HTTPS — TASK-014` می‌نویسد تا در اجرای بعدی جایگزین شود نه تکرار. کش `bootstrap/cache/config.php` پاک شد تا کلیدهای تازه خوانده شوند.

## گام بعد
پاک‌کردن `~/agency-password.txt` و تغییر رمز مدیر — گام ۲ از `07_TASKS/NEXT-ACTIONS.md`.
