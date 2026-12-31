# گزارش ممیزی انحراف production (فقط‌خواندنی)

**تاریخ:** ۲۰۲۶-۱۲-۳۱ — **نوع کار:** فقط‌خواندنی؛ در زمان ممیزی هیچ آپلود، migration، پاک‌سازی کش یا تغییر روی سرور انجام نشد.
**هدف:** مشخص‌کردن فاصلهٔ میان آخرین بستهٔ مستقرشده روی `failyar.ir` و `HEAD` مخزن محلی، پیش از استقرار بستهٔ جاری.

## ۱. اتصال و مسیر نصب
- `cpanel doctor` اتصال به `https://server60.serverha.net:2083` (کاربر `failyar`) را تأیید کرد.
- پوشهٔ برنامه: `/home/failyar/failyar`؛ Document Root دامنه روی `failyar/public` تنظیم شده است.
- فایل `.htaccess` روی سرور موجود و تنظیم‌شده است.

## ۲. آخرین بستهٔ مستقرشده: TASK-022 (۲۰۲۶-۱۲-۲۵)
- مبنای کامیت: `c4c38d4`
- محتوا: ۱۱ فایل + migration `2026_12_24_000011_add_close_reason_to_demands_table`
- migration روی سرور اجرا شد و بکاپ `db-20261225-102356.sql.gz` پیش از آن گرفته و سپس پاک شد.
- آزمون مرورگر زنده در همان روز با Chrome 159 headless انجام شد.

## ۳. پانزده کامیت آخر مخزن (تا `762a609`)
| کامیت | موضوع |
|---|---|
| `762a609` | ثبت کارهای A/B/C در CHANGELOG |
| `bb36f7a` | شمارش درخواست‌های آرشیوی + فیلتر جست‌وجوی فارسی + شواهد ERR-2026-004 |
| `432fc14` | اصلاح `agency:create` (ورود `PhoneNumber` و `agency_id` برای امکانات/برچسب‌های پیش‌فرض) |
| `3c70bd3` | به‌روزرسانی handoff سشن اصلاح UX |
| `5b81be0` | بستن موارد آزاردهندهٔ UX (نشان آرشیو، راهنمای شمارش، پیوند ادغام) |
| `837b690` | نشان آرشیو، راهنمای شمارش آرشیوی، پیوند نمایش پس از ادغام |
| `93dc58a` | handoff + بازسازی graphify (TASK-023) |
| `1dd1d40` | handoff مرکز اعلان (TASK-023) |
| `4210234` | مرکز اعلان (TASK-023): زنگ درون‌برنامه‌ای، جدول، مدل، کنترلر، رابط، روت‌ها، آزمون؛ جداسازی با `agency_id` |
| `61327ce` | بستن مورد `package-lock.json` در BACKLOG |
| `acd6e0e` | امکانات و برچسب‌های پیش‌فرض آژانس تازه + `robots.txt` و `sitemap.xml` |
| `4de3f61` | تصاویر واقعی پنل برای لندینگ + بستن کانال زمانی F2 + حذف partialهای بی‌استفاده |
| `f9cc0de` | محدودکردن تسک‌های Todoist به پروژهٔ `Failyar.ir` |
| `e9487d7` | انتظار ارقام فارسی در پیام موفقیت ادغام مشتری |
| `d510ac4` | پوشش `area_name` در جست‌وجوی متنی `q` |

## ۴. تغییرات `laravel/` از `c4c38d4` تا `HEAD`
| وضعیت | تعداد | نمونه |
|---|---|---|
| Modified | ۲۵ | `app/Http/Controllers/*.php` (۹)، `app/Models/*.php` (۳)، `app/Support/*.php` (۳)، `app/Http/Requests/Settings/UpdateUserRequest.php`، `routes/web.php`، `public/css/app.css`، `public/js/app-shell.js`، `public/robots.txt`، تصاویر `public/images/landing/*.webp` |
| Added | ۵ | `NotificationController`، `Notification`، `NotificationGenerator`، migration `create_notifications_table`، `public/sitemap.xml` |
| Deleted | ۵ | سه فایل موقت `.t022-*`، دو partial بی‌استفادهٔ امکانات و برچسب ملک |

## ۵. وضعیت migrationها روی سرور (در زمان ممیزی)
| migration | وضعیت |
|---|---|
| `2026_12_24_000011_add_close_reason_to_demands_table` | اجرا شده (۸۴٫۶۲ms)؛ ستون‌های `close_reason` (VARCHAR 30) و `close_note` (TEXT) روی `demands` موجود است |
| `2026_12_30_000000_create_notifications_table` | در زمان ممیزی اجرا نشده بود و در بستهٔ استقرار بعدی باید اجرا شود |
| `customers.merged_into_id` | از پیش موجود |

## ۶. وضعیت کش‌های تولیدی
- `bootstrap/cache/routes-v7.php` و `bootstrap/cache/config.php` روی سرور وجود نداشتند؛ یعنی کش مسیر و تنظیمات فعال نبود.
- `bootstrap/cache/packages.php` در گام نهم استقرار قبل پاک شده بود.
- نتیجه: پیش از فعال‌سازی کش تولیدی، بازسازی کش‌ها لازم است.

## ۷. روت‌های مشاهده‌شده روی سرور
- `/` → `LandingController`
- گروه `auth` با middleware درست
- درخواست‌ها: `/`، `/create`، `/{demand}/edit`، `/{demand}`، `/{demand}/close`، `/{demand}/reopen`، `/{demand}/close-reason`، `/{demand}/restore`، `/{demand}/matching`، `/{demand}/matching/{property}/connect`، `/{demand}/matching/{property}/disconnect`
- مشتریان: `/`، `/create`، `/{customer}/merge`، `/{customer}/restore`
- املاک: `/`، `/create`، `/{property}/matching`، `/{property}/archive`، `/{property}/restore`
- ورود با رمز یک‌بارمصرف: `/login/otp`، `/login/otp/verify`، `/forgot-password`، `/forgot-password/verify`، `/reset-password`
- حساب: `/account/password`، `/account/logout-other-devices`
- اعلان‌ها روی سرور موجود نبود (روت‌های `/notifications` و مسیرهای `latest` و `read` و `read-all` در بستهٔ بعدی مستقر شدند)

## ۸. فهرست فایل‌هایی که هرگز نباید آپلود شوند
- `laravel/.env` — تنظیمات محلی و `APP_KEY`
- `laravel/storage/` — لاگ، بکاپ و تصاویر آپلودی
- `laravel/vendor/` و `laravel/node_modules/` — وابستگی‌ها
- `laravel/tests/` — آزمون‌ها
- پوشه‌ها و فایل‌های تنظیمات ابزارهای عامل: `.claude`، `.agents`، `.grok`، `.pi`، `.mcp.json`، `boost.json`، `opencode.json`
- `laravel/composer.json`، `laravel/composer.lock`، `laravel/package-lock.json`
- `07_TASKS/`، `08_LOGS/` — مستندات داخلی
- فایل‌های موقت `.t022-*.php` و هر فایل بکاپ

## ۹. جمع‌بندی وضعیت در زمان ممیزی
- اتصال cPanel: برقرار
- فایل‌های هسته روی سرور: بستهٔ TASK-022 (استقرار یازدهم)
- migrationهای معوق: فقط `create_notifications_table`
- کش‌های تولیدی: غیرفعال
- تغییرات در انتظار استقرار: ۲۵ فایل Modified، ۵ فایل Added، ۵ فایل Deleted
- آزمون‌ها روی سرور اجرا نمی‌شوند (وابستگی‌های توسعه نصب نیست)؛ مجموعهٔ آزمون محلی در همان زمان سبز بود.

> **پیگیری:** این ممیزی پایهٔ «تسک ۱ — همگام‌سازی سایت با ریپو و استقرار بستهٔ جاری» شد. استقرار در همان سشن انجام و با چک زنده تأیید شد (جزئیات در `08_LOGS/CHANGELOG.md` و بخش «وضعیت استقرار» در `handoff.md`).

--- پایان گزارش ---
