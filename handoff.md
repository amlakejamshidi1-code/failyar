# Handoff — مرکز اعلان درون‌برنامه‌ای (TASK-023)

**تاریخ:** ۲۰۲۶-۱۲-۳۰
**پروژه:** فایلیار (`/home/mohamad-jamshidi/Jcode Projects/failyar`) — Laravel 13، PHP 8.2+
**Commit:** `4210234` — pushed to `origin/main` ✅

---

## ✅ کارهایی که انجام داده‌ام (تکمیل‌شده)

### 1. Migration — جدول `notifications`
- **فایل:** `laravel/database/migrations/2026_12_30_000000_create_notifications_table.php`
- ستون‌ها: `id`، `agency_id` (FK → agencies، cascadeOnDelete) + ایندکس، `user_id` (FK → users، cascadeOnDelete)، `title`، `body`، `type` VARCHAR(40) default('system')، `link` nullable، `read_at` nullable (null = ناخوانده)، `timestamps`.
- ایندکس‌ها: `(user_id, read_at)` و `(agency_id, created_at)`.
- فقط `CREATE TABLE`؛ هیچ جدول موجودی دست‌نخورده است.

### 2. مدل Notification
- **فایل:** `laravel/app/Models/Notification.php`
- `BelongsToAgency` trait (GlobalScope به `agency_id` کاربر) + `HasFactory` + `#[Fillable(['user_id','title','body','type','link'])]`.
- اسکوپ‌ها: `scopeUnread` (`read_at IS NULL`)، `scopeForUser($userId)`؛ متدهای `isRead()`، `markAsRead()`؛ ثابت‌های `TYPE_MATCH` و `TYPE_SYSTEM`؛ `typeLabel()`.
- `read_at` تنها منبع حقیقت وضعیت خوانده‌شدن است (همان‌الگوی `otp_codes.consumed_at`)، بدون ستون `is_read`.

### 3. Factory
- **فایل:** `laravel/database/factories/NotificationFactory.php`
- `forUser(User)` برای مقید به آژانس/کاربر، `read()`، `system()`.

### 4. Controller
- **فایل:** `laravel/app/Http/Controllers/NotificationController.php`
- `index` (فهرست صفحه‌بندی‌شده ۲۰)، `latest` (JSON: `unread_count` + تا ۸ اعلان اخیر)، `read` (PATCH تک‌علاقه، با JSON یا redirect)، `readAll` (POST همه).
- **قفل جداسازی:** `findForUser()` هر کوئری را به `user_id` کاربر جاری مقید می‌کند و `findOrFail()` ۴۰۴ می‌دهد (نه ۴۰۳) تا وجود داده افشا نشود. نمونه/همکار/آژانس دیگر را هم قابل مشاهده نیست.

### 5. Routes
- **فایل:** `laravel/routes/web.php`
- گروه `prefix('notifications')->name('notifications.')` میانهٔ `auth` + `account.active`:
  - `GET /notifications` → `index`
  - `GET /notifications/latest` → `latest`
  - `POST /notifications/read-all` → `readAll`
  - `PATCH /notifications/{notification}/read` (whereNumber) → `read`

### 6. Rابط سرصفحه (زنگ)
- **فایل:** `laravel/resources/views/partials/app-topbar.blade.php`
- دکمهٔ زنگ قبلی (`disabled`) به `div.notification-bell` با `data-*` (URLهای fetch) تبدیل شد؛ نشان ناخوانده (بالای ۹۹ «99+») و پنل کشویی با `hidden`/AJAX.
- **فایل:** `laravel/public/js/app-shell.js` — بلوک زنگ: باز/بستن با کلیک/سکوت، Escape، fetch `/latest`، خواندن تک‌علاقه (PATCH با CSRF) و «خواندن همه» (POST). خطاها باعث نریمال شوند، لغزشی و بی‌صدا؛ شمارش سرور در HTML باقی می‌ماند.

### 7. صفحهٔ کامل اعلان‌ها
- **فایل:** `laravel/resources/views/notifications/index.blade.php`
- رابط فارسی/RTL، `<x-jalali-date>`، حالت خالی، صفحه‌بندی دستی (`onFirstPage`/`hasMorePages`)، دکمهٔ «خواندن همه» در صورت وجود ناخوانده، فرم `read-all` و `read` (PATCH + CSRF).

### 8. ناوبری
- **فایل:** `laravel/app/Support/Navigation.php` — آیتم `notifications` ('اعلان‌ها', icon bell, `notifications.index`, active `notifications.*`) در `mainItems`.
- **فایل:** `laravel/tests/Unit/NavigationTest.php` — به‌روزرسانی انتظارات برای آیتم جدید.

### 9. CSS
- **فایل:** `laravel/public/css/app.css` (append) — `notification-bell`, `notification-panel` (`[hidden]` ملاحظهٔ CSS)، `notification-entry`، `notification-list`/`notification-item`، `.notification-item__*`، و موبایل (`position: fixed` برای پنل). رنگ‌ها با متغیرهای Lime Frost (`--color-primary-soft`, `--color-primary-dark`, ...).

### 10. تولید اعلان (تطبیق)
- **فایل:** `laravel/app/Support/NotificationGenerator.php` — `propertyMatched(Property)` که با `PropertyMatching::candidatesQuery` + `DemandMatching::classify` تقاضاهای `MATCH` را می‌یابد و برای مسئول تقاضا (وگرنه مدیر آژانس) یک اعلان `TYPE_MATCH` می‌سازد (سقف `MAX_PER_PROPERTY = 25`).
- **فایل:** `laravel/app/Http/Controllers/PropertyController.php` — بعد از commit در `store()` فراخوانی `NotificationGenerator::propertyMatched($property)`؛ خطای اعلان را در بیرون از تراکنش جبران می‌کند تا ثبت ملک برنگردد.

### 11. آزمون‌ها
- **فایل:** `laravel/tests/Feature/NotificationCenterTest.php` — **۱۸ آزمون / ۶۴ assert**:
  - ریدایرکت مهمان (index/latest/read/read-all)
  - فهرست فقط اعلان‌های خود؛ حالت خالی
  - JSON latest: `unread_count` فقط ناخواندهٔ خود + کلیدهای تصادفی، بدون نشت آژانس دیگر
  - خواندن تکی (JSON و form-redirect) و تغییر `read_at`؛ اعلان همکار/آژانس دیگر → ۴۰۴ و بدون تغییر
  - `readAll` فقط اعلان‌های خود؛ `read_at` اعلان‌های قبلاً خوانده دست‌نخورده؛ idempotent
  - نشان سرصفحه در داشبورد (`>2<` / `hidden`)
  - GlobalScope مدل: تعداد ۰ برای آژانس دیگر
  - **تولید:** `PropertyController::store` اعلان برای تقاضای سازگار می‌سازد (در آژانس) و برای آژانس دیگر ۰ و هیچ اعلانی برای آژانس بی‌گانه.
- **کل مجموعه:** **۶۴۸ تست / ۲۵۰۱ assert، EXIT=0.**

### 12. مستندسازی
- **فایل:** `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۶۳ (TASK-023): داده/مدل/کنترلر/رابط/تولید + دلایل + گزینه‌های ردشده + پیامد + تأیید.
- **فایل:** `08_LOGS/DECISIONS_LOG.md` — ورودی 63.
- **فایل:** `07_TASKS/BACKLOG.md` — ردیف TASK-023 به Done؛ ردیف قدیمی (Backlog) به backlog باقی‌مانده (کانال پیامکی/ایمیلی).
- **این فایل:** `handoff.md` در ریشه پروژه.

---

## 🔗 وضعیت انتشار (git)
- `origin` = `https://github.com/amlakejamshidi1-code/failyar.git`، شاخهٔ `main`.
- `4210234` (HEAD) با `origin/main` برابر است؛ **`git push` اجرا شد و succeeded (Everything up-to-date).**
- ترتیب commit‌ها: `4210234` ← `61327ce` ← `acd6e0e`.

> نکته: در اولین دور این تسک گفته بودیم «no push»، اما دستور محرمانهٔ کاربر («push کن») انجام شد. هیچ branch/commit پاک نشده و هیچ نسخهٔ محافظه‌کارانه ای اصلاح نشد.

---

## ⏳ کارهای باقی‌مانده (نیازمند تصمیم/تأیید)

1. **کانال پیامکی/ایمیلی (SMS/email/push)** — خارج از دامنهٔ این تسک (هزینه). TASK جدا؛ جدول `notifications` فقط درون‌برنامه‌ای است. رابط `SmsSender` و `config/sms.php` برای ورود/بازیابی رمز وجود دارد اما اعلان‌های این مرکز پیامک نمی‌رسانند.
2. **Policy جداگانه `App\Policies\NotificationPolicy` — آگاهانه ساخته نشد.** دلیل: `BelongsToAgency` (GlobalScope) + `findForUser()` (`user_id` مقید + `findOrFail` → ۴۰۴) قفل را در لایهٔ کوئری/کنترلر تأمین می‌کند؛ Policy اضافه نمی‌افزاید (چون در Provider هم resolve نمی‌شود). اگر می‌خواهید برای انسجام با Policyهای ماژول دیگر (`DemandPolicy` و…) یک Policy اضافه کنید، نیاز به تأیید داریم — رفتار مسلح‌ها تغییر نمی‌کند.
3. **مigration تولید/استقرار** — migration در آزمون با SQLite (`:memory:`) اجرا می‌شود؛ برای محیط تولید باید `php artisan migrate` روی دیتابیس `failyar` اجرا شود (این repo در سندپوش `.env` MySQL/پایگاه `harness_crm`/ساختارهای استقرار مستقل دارد؛ آزمونها SQLite).
4. **جداسازی `pint`/lint** — `pint` روی فایل‌های PHP تغییرکرده پاس است؛ اگر لازم باشد `vendor/bin/pint --test` روی کل repo (پیش از commit) بزنید. (چک واقعی: روی ۶ فایل PHP پاس شد.)
5. **پوشش مرورگر واقعی** — این تسک با تست سرور (۱۸ تست) + مجموعه کامل پوشش داده؛ بررسی CDP مرورگر برای زنگ/فنتول با فایل `app-shell.js` **انجام نشد**. اگر لازم باشد، یک مرورگر واقعی ۱۴۴۰/۳۹۰ برای کلیک زنگ، پنل، خواندن/خواندن همه و صفحهٔ `/notifications` لازم است.
6. **رابط `readAll` در پنل** — دکمهٔ «خواندن همه» با POST/JSON کار می‌کند؛ اطمینان از CSRF در همهٔ حالت‌ها (meta csrf-token موجود) در مرورگر واقعی تأیید نشد.
7. **پوشش نمونه‌های `read_at` تنوع زمانی** — `travel(2)->minutes()` در تست idempotent استفاده می‌شود؛ هر تغییر `now()` باید همین را بازبینی کند.
8. **جدا کردن `toPersianDigits`/کد بازنشانی** — توابع غیرفعال حذف شده‌اند؛ `public/js/app-shell.js` پس از پاک‌سازی بدون `console.log` است (نیازمند بررسی در مرورگر واقعی).
9. **Todoist — انجام شد (۲۰۲۶-۱۲-۳۰، 09:22Z):** سه تسک با `complete-tasks` تیک خوردند و با `find-completed-tasks` تأیید شدند (`checked: true`):
   - `6jGM3HhCcRpM4X5x` — ۱. مرکز اعلان درون‌برنامه‌ای
   - `6jGM3Pj2cq3c8PHx` — ۴. نهایی‌کردن سطح دسترسی مدیر/مشاور
   - `6jGM3cr4RFHx3FHQ` — ۶. `package-lock.json` (تصمیم: commit در `acd6e0e`)
   نکتهٔ ابزار: نام درست ابزارها با خط تیره است (`find-tasks`, `complete-tasks`, `find-completed-tasks`)؛ خطای قبلی `INVALID_SEARCH_QUERY` از نام‌گذاری با زیرخط بود.

---

## 🧪 دستورهای تأیید
```bash
cd laravel
php artisan test --filter=NotificationCenterTest   # 18 passed
php artisan test                                    # 648 passed / 2501
./vendor/bin/pint --test app/Models/Notification.php app/Http/Controllers/NotificationController.php app/Support/NotificationGenerator.php database/factories/NotificationFactory.php database/migrations/2026_12_30_000000_create_notifications_table.php tests/Feature/NotificationCenterTest.php
```

> آخرین اجرا: ۲۰۲۶-۱۲-۳۰ 09:16Z — `648 passed (2501 assertions)`، exit 0؛ `NotificationCenterTest` ۱۸/۱۸ پاس. گراف دانش هم با `graphify update .` تازه شد و `graphify def Notification` حالا مدل را پیدا می‌کند.

## 📦 فایل‌های تغییر/جدید (خلاصه)
**جدید:** `app/Models/Notification.php`، `app/Http/Controllers/NotificationController.php`، `app/Support/NotificationGenerator.php`، `database/factories/NotificationFactory.php`، `database/migrations/2026_12_30_000000_create_notifications_table.php`، `resources/views/notifications/index.blade.php`، `tests/Feature/NotificationCenterTest.php`.
**تغییر:** `routes/web.php`، `resources/views/partials/app-topbar.blade.php`، `public/js/app-shell.js`، `public/css/app.css`، `app/Support/Navigation.php`، `app/Http/Controllers/PropertyController.php`، `tests/Unit/NavigationTest.php`، `02_ARCHITECTURE/DECISIONS.md`، `07_TASKS/BACKLOG.md`، `08_LOGS/DECISIONS_LOG.md`، `handoff.md`.
**بدون تغییر (مستقل):** هیچ پکیج/سرویس خارجی اضافه نشد؛ هیچ جدول/قاعدهٔ مالی دست‌نخورده؛ `agency_id` فقط از نشست خوانده می‌شود (هرگز از فرم/URL/هدر).