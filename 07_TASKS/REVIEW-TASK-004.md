# بازبینی TASK-004 — احراز هویت واقعی، آژانس و جداسازی پایه داده

> تاریخ: ۲۰۲۶-۱۲-۱۰ · بازبین: هماهنگ‌کننده (بازبینی یکپارچهٔ کیفیت و امنیت)
> نتیجهٔ نهایی: **PASS**

## ۱. فایل‌های بازبینی‌شده

| فایل | تغییر |
|---|---|
| `database/migrations/0001_01_01_000000_create_agencies_table.php` | جدید: جدول `agencies` |
| `database/migrations/0001_01_01_000000_create_users_table.php` | بازنویسی: `agency_id`، `phone` یکتا، `email` اختیاری، `role`، `status`، `deleted_at` |
| `app/Models/Agency.php` / `app/Models/User.php` | جدید / به‌روزرسانی با نقش‌ها و helperها |
| `app/Concerns/BelongsToAgency.php` | جدید: global scope + پرکردن خودکار + رد انتساب بین‌آژانسی |
| `app/Support/PhoneNumber.php` | جدید: نرمال‌سازی ارقام فارسی/عربی و پیشوندهای `+98`/`0098` |
| `app/Http/Requests/Auth/LoginRequest.php` | جدید: اعتبارسنجی، نرخ، پیام فارسی |
| `app/Http/Controllers/Auth/LoginController.php` | جدید: ورود/خروج + بازتولید نشست |
| `app/Http/Controllers/DashboardController.php` | جدید: صفحهٔ موقت |
| `app/Http/Middleware/EnsureAccountIsActive.php` | جدید |
| `app/Console/Commands/CreateAgency.php` | جدید: ساخت آژانس + مدیر |
| `routes/web.php`، `bootstrap/app.php` | گروه‌های guest/auth، alias میدل‌ور، مقصدهای ریدایرکت |
| `resources/views/auth/login.blade.php`، `resources/views/dashboard.blade.php` | فعال‌سازی ورود، خطاها، صفحهٔ موقت |
| `public/css/app.css`، `public/js/login.js` | استایل خطا/داشبورد، حالت ارسال |
| `database/factories/{AgencyFactory,UserFactory}.php` | جدید/به‌روزرسانی |
| `tests/Feature/Auth/*`، `tests/Feature/Tenancy/*`، `tests/Feature/LoginPageTest.php`، `tests/Feature/ExampleTest.php` | آزمون‌ها |
| `.env` | `SESSION_DRIVER=database` (تأییدشده) |

## ۲. دستورها و خروجی واقعی

```bash
cd laravel && php artisan migrate:fresh --force
```

```
Dropping all tables ... DONE
0001_01_01_000000_create_agencies_table ... DONE
0001_01_01_000000_create_users_table ... DONE
0001_01_01_000001_create_cache_table ... DONE
0001_01_01_000002_create_jobs_table ... DONE
```

```bash
cd laravel && php artisan test
```

```
{"tool":"phpunit","result":"passed","tests":36,"passed":36,"assertions":131,"duration_ms":689}
```

```bash
php artisan agency:create --agency="آژانس نمونه محلی" --name="مدیر نمونه" --phone="09120000001" --password="***"
```

```
آژانس ساخته شد: آژانس نمونه محلی (شناسه 1)
مدیر آژانس ساخته شد: مدیر نمونه (شناسه 1، موبایل 09120000001)
```

## ۳. بررسی مرورگر (Chromium، DevTools Protocol)

| سناریو | نتیجه |
|---|---|
| `/login` در ۱۴۴۰ | `dir=rtl`، بدون اسکرول افقی (1440/1440)، دکمهٔ ورود فعال با رنگ `rgb(132, 204, 22)` |
| `/login` در ۳۹۰ | بدون اسکرول افقی (390/390)، پنل برند مخفی |
| ورود با ارقام فارسی `۰۹۱۲۰۰۰۰۰۰۱` و رمز اشتباه | پیام «شماره موبایل یا رمز عبور نادرست است.» با `role="alert"`، فیلد با `field--invalid` علامت خورده، مقدار شماره حفظ شد |
| ورود با شماره و رمز صحیح | ریدایرکت به `/dashboard`، نمایش نام کاربر، آژانس، نقش «مدیر آژانس» و شماره |
| `/dashboard` در ۱۴۴۰ و ۳۹۰ | بدون اسکرول افقی |
| بازدید `/login` پس از ورود | ریدایرکت به `/dashboard` |
| خروج | بازگشت به `/login` و سپس `/dashboard` → `/login` |
| خطای کنسول | ۰ |
| درخواست ۴xx/۵xx | ۰ |

## ۴. نگاشت معیارهای پذیرش

| # | معیار | روش تأیید | وضعیت |
|---|---|---|---|
| ۱ | جدول `agencies` و ستون‌های مورد انتظار با `phone` یکتا | migration + `migrate:fresh` موفق + آزمون‌ها | PASS |
| ۲ | ورود/خروج واقعی، بازتولید نشست در ورود، باطل‌سازی در خروج | آزمون + مرورگر | PASS |
| ۳ | رد کاربر و آژانس غیرفعال | ۲ آزمون + میدل‌ور نشست | PASS |
| ۴ | محدودسازی نرخ ورود | آزمون تلاش ششم | PASS |
| ۵ | مسیرهای برنامه برای مهمان بسته | آزمون + مرورگر | PASS |
| ۶ | `agency_id` فقط از نشست، نه ورودی | آزمون تزریق `agency_id` در بدنهٔ ورود | PASS |
| ۷ | جداسازی کوئری‌ها و آزمون بین‌آژانسی | ۵ آزمون روی جدول موقت | PASS |
| ۸ | پاس‌شدن همهٔ آزمون‌ها | ۳۶ تست / ۱۳۱ assert | PASS |
| ۹ | حفظ ظاهر Lime Frost، RTL، بدون داده نمونه | اسکرین‌شات + آزمون‌های TASK-003 | PASS |
| ۱۰ | PASS بازبین | همین سند | PASS |

## ۵. بازبینی امنیت

- **تزریق `agency_id`:** از `$fillable` مدل `User` حذف شده و آزمون حمله (ارسال `agency_id` آژانس دیگر در فرم ورود) نشان می‌دهد نشست همچنان آژانس کاربر را برمی‌دارد.
- **افشای وجود کاربر:** شمارهٔ ناموجود و رمز اشتباه پیام یکسان می‌گیرند.
- **حملهٔ نرخ:** ۵ تلاش در دقیقه به ازای شماره + IP؛ پس از آن حتی رمز صحیح رد می‌شود.
- **نشست:** `session()->regenerate()` در ورود، `invalidate()` + `regenerateToken()` در خروج؛ درایور `database`.
- **CSRF:** همهٔ فرم‌ها `@csrf` دارند؛ خروج فقط با POST.
- **جداسازی داده:** global scope برای کاربر بدون آژانس `whereRaw('1 = 0')` می‌گذارد تا هیچ رکوردی لو نرود؛ انتساب رکورد به آژانس دیگر `LogicException` می‌دهد.
- **رمز:** هش با cast `hashed`; هیچ رمزی در کد، سند یا لاگ نیست. رمز حساب آزمایشی فقط در گفتگو ذکر شد و در پایگاه داده هش است.
- **بدون وابستگی جدید:** Breeze/Jetstream/Sanctum نصب نشد.

## ۶. محدودیت‌ها و انحرافات

1. **حساب آزمایشی محلی:** برای تأیید سرتاسری، آژانس «آژانس نمونه محلی» و کاربر «مدیر نمونه» با شمارهٔ `09120000001` ساخته شد. حذف آن نیازمند تأیید کاربر است.
2. **بازیابی رمز و OTP:** پیاده نشده‌اند؛ لینک «فراموشی رمز» بدون مسیر است و دکمهٔ OTP غیرفعال مانده. در تصمیم ۱۲ و بخش «موارد باز» ثبت شد.
3. **`password_reset_tokens`:** کلید اصلی به `phone` تغییر کرد تا با شناسهٔ ورود هم‌خوان باشد؛ این جدول فعلاً استفاده نمی‌شود.
4. **مجوز مشاور به مشاور (تصمیم ۱۰):** فقط نقش‌ها و helperها ساخته شد؛ جدول مجوز همراه با ماژول ملک طراحی می‌شود.
5. **صفحهٔ داشبورد موقت:** عمداً بدون نوار کناری و فهرست‌هاست؛ در وظیفهٔ پوستهٔ برنامه جایگزین می‌شود.
6. **`laravel/AGENTS.md`:** همچنان نصب `laravel/boost` را پیشنهاد می‌کند؛ بدون تأیید کاربر نصب نشد.
