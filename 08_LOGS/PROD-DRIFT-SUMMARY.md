# خلاصهٔ ممیزی انحراف production (فقط‌خواندنی)

**تاریخ ممیزی:** ۲۰۲۶-۱۲-۳۱ (بازبینی و پاک‌سازی متن در همان روز)
**دامنه:** مقایسهٔ آخرین بستهٔ مستقرشده روی `failyar.ir` با HEAD مخزن محلی
**نوع کار:** فقط‌خواندنی — در زمان ممیزی هیچ آپلود، migration، پاک‌سازی کش یا تغییر روی سرور انجام نشد

## ۱. اتصال cPanel
- `cpanel doctor` اتصال به `https://server60.serverha.net:2083` (کاربر `failyar`) را تأیید کرد.
- حساب روی هاست فعال است و فایل‌های برنامه در `/home/failyar/failyar` قرار دارند.

## ۲. آخرین بستهٔ مستقرشده: TASK-022 (۲۰۲۶-۱۲-۲۵)
- مبنای کامیت: `c4c38d4`
- ۱۱ فایل + migration `2026_12_24_000011_add_close_reason_to_demands_table`
- migration روی سرور اجرا شد و بکاپ `db-20261225-102356.sql.gz` پیش از آن گرفته شد.
- آزمون مرورگر زنده در همان روز انجام شد.

## ۳. تغییرات از `c4c38d4` تا HEAD (`762a609`)
| وضعیت | تعداد | نمونه |
|---|---|---|
| Modified | ۲۵ | `app/Http/Controllers/*.php`، `app/Models/*.php`، `app/Support/*.php`، `routes/web.php`، `public/css/app.css` |
| Added | ۵ | `NotificationController`، `Notification`، `NotificationGenerator`، migration جدول `notifications`، `public/sitemap.xml` |
| Deleted | ۴ | فایل‌های موقت `.t022-*` و دو partial بی‌استفادهٔ امکانات/برچسب ملک |

## ۴. وضعیت migrationها روی سرور (در زمان ممیزی)
| migration | وضعیت |
|---|---|
| `2026_12_24_000011_add_close_reason_to_demands_table` | اجرا شده (۸۴٫۶۲ms) |
| `2026_12_30_000000_create_notifications_table` | اجرا نشده بود؛ در بستهٔ بعدی باید اجرا شود |

## ۵. کش‌ها
- `bootstrap/cache/routes-v7.php` و `bootstrap/cache/config.php` روی سرور وجود نداشتند.
- `bootstrap/cache/packages.php` در بستهٔ گام ۹ پاک شده بود.
- نتیجه: پیش از فعال‌سازی کش تولیدی، بازسازی کش‌ها لازم است.

## ۶. فایل‌هایی که هرگز نباید آپلود شوند
- `laravel/.env`
- `laravel/storage/`، `laravel/vendor/`، `laravel/node_modules/`
- `laravel/tests/`
- پوشه‌ها و فایل‌های تنظیمات ابزارهای عامل (`.claude`، `.agents`، `.grok`، `.pi`)
- `laravel/package-lock.json`، `laravel/composer.json`، `laravel/composer.lock`
- فایل‌های موقت و بکاپ

## ۷. وضعیت نهایی این ممیزی
- اتصال cPanel: برقرار
- فایل‌های هسته روی سرور: بستهٔ TASK-022
- کش‌های تولیدی: غیرفعال
- تغییرات در انتظار استقرار: ۲۵ فایل Modified، ۵ فایل Added، ۴ فایل Deleted
- آزمون‌ها روی سرور اجرا نمی‌شوند (وابستگی‌های توسعه نصب نیست)؛ مجموعهٔ آزمون محلی سبز بود.

> **پیگیری:** این ممیزی پایهٔ «تسک ۱ — همگام‌سازی سایت با ریپو و استقرار بستهٔ جاری» شد و در همان سشن استقرار انجام و با چک زنده تأیید شد (گزارش در `08_LOGS/CHANGELOG.md` و بخش «وضعیت استقرار» در `handoff.md`).
