# Review Report — TASK-016: ورود با کد پیامکی و بازیابی رمز با پیامک

> تاریخ: ۲۰۲۶-۱۲-۱۷ · بازبین: crm-reviewer + crm-security-reviewer (نشست بازبینی هماهنگ‌کننده) · دور: ۱
> نتیجهٔ نهایی: **PASS** — پس از یافتهٔ بحرانی F1 و اصلاح آن در همین دور
> مبنا: `07_TASKS/PLAN-TASK-016.md` (۲۲ معیار)، `06_QUALITY/SECURITY.md`، `02_ARCHITECTURE/DECISIONS.md` (تصمیم‌های ۴۹، ۵۰، ۵۱، ۵۳)

---

## ۱. دامنهٔ بازبینی

- **فاز A:** `config/sms.php`، `app/Sms/{SmsSender,LogSender,SmsIrSender,FakeSender,SmsManager,SmsException}.php`، `app/Console/Commands/SmsTest.php`، `tests/Feature/Sms/SmsDriverTest.php`
- **فاز B:** `database/migrations/2026_12_16_000009_create_otp_codes_table.php`، `app/Models/OtpCode.php`، `app/Sms/{OtpService,OtpException}.php`، `app/Http/Controllers/Auth/OtpLoginController.php`، `app/Http/Requests/Auth/Otp{Send,Verify}Request.php`، `tests/Feature/Auth/OtpLoginTest.php`
- **فاز C:** `app/Http/Controllers/Auth/PasswordResetController.php`، `app/Http/Requests/Auth/PasswordResetRequest.php`، `app/Support/UserSessions.php`، `resources/views/layouts/auth.blade.php`، `resources/views/auth/{forgot-password,reset-password}.blade.php`، `public/js/reset.js`، `tests/Feature/Auth/PasswordResetTest.php`
- **مشترک:** `routes/web.php`، `config/auth.php`، `resources/views/auth/login.blade.php`، `public/css/app.css`، `app/Http/Controllers/Account/LogoutOtherDevicesController.php`
- تطابق با معیار‌های `06_QUALITY/ACCEPTANCE_CRITERIA.md` و قواعد `03_DESIGN/RTL_RULES.md`.

---

## ۲. یافته‌ها

| کد | شدت | وضعیت | یافته |
|---|---|---|---|
| F1 | **بحرانی** | اصلاح‌شده و آزمون‌قفل‌شده | نشست تأییدشده به شمارهٔ تأییدشده گره نخورده بود: تغییر شماره پس از تأیید، رمز حساب دیگری را عوض می‌کرد (تصاحب حساب بین آژانس‌ها) |
| F2 | کم | ثبت‌شده، خارج از محدوده | اختلاف زمان پاسخ بین شمارهٔ موجود و ناموجود در مسیر ارسال کد |
| F3 | کم | پذیرفته‌شده | `layouts/auth.blade.php` تازه است و از `layouts.app` جدا‌شده؛ عمدی و مستند |

### F1 — تصاحب حساب با تعویض شماره بعد از تأیید کد (بحرانی)

**سناریوی بازتولید (واقعاً اجرا شد، روی کد پیش از اصلاح):**

۱. مهاجم کد شمارهٔ خودش را می‌گیرد و تأیید می‌کند → `POST /forgot-password/verify` → ۳۰۲ به `/reset-password`، نشست: `password_reset_phone=09120000011`، `password_reset_verified_at=1797496013`.

۲. مهاجم در همان نشست، شمارهٔ قربانی را در فرم «دریافت کد» می‌زند → `POST /forgot-password` → ۳۰۲. نشست: `password_reset_phone=09120000022` ولی `password_reset_verified_at` همان مقدار قبلی می‌ماند.

۳. مهاجم بدون تأیید کد قربانی، رمز تازه می‌گذارد → `POST /reset-password` → ۳۰۲ به `/login`.

**نتیجهٔ اندازه‌گیری‌شده:** `victim password changed? YES — TAKEOVER` · `victim agency=2 attacker agency=1`

یعنی عبور از مرز آژانس هم ممکن بود؛ این یافته هم نقص احراز هویت است و هم نقض مستقیم قاعدهٔ جداسازی آژانس‌ها در `06_QUALITY/SECURITY.md`، که انتشار را متوقف می‌کند.

**علت ریشه‌ای:** `sendCode()` مقدار `password_reset_phone` را در نشست بازنویسی می‌کرد، ولی `hasVerifiedSession()` فقط وجود `password_reset_verified_at` در پنجرهٔ زمانی را می‌سنجید و هیچ‌گاه نمی‌پرسید که این تأیید برای **کدام** شماره صادر‌شده است. نشانهٔ تأیید، به نشست تعلق داشت نه به شماره.

**اصلاح:** دو تغییر مکمل در `PasswordResetController`:

- کلید تازهٔ `password_reset_verified_phone` هنگام تأیید کد نوشته می‌شود و `hasVerifiedSession()` با `hash_equals` می‌سنجد که با `password_reset_phone` یکی باشد؛ نبودِ کلید یعنی «تأیید نشده».
- متد `forgetVerification()` در ابتدای هر `sendCode()` (موفق یا ناموفق) هر دو کلید تأیید را پاک می‌کند، تا درخواست کد تازه، تأیید قبلی را باطل کند.

**اثبات پس از اصلاح (همان سناریو، دوباره اجرا شد):**

```
1) verify own code: status=302 loc=.../reset-password
2) request code for victim: status=302
   GET /reset-password: status=302 loc=.../forgot-password
3) reset submit: status=302 loc=.../forgot-password
   victim password changed? no — BLOCKED
```

**آزمون‌های قفل‌کننده (سه آزمون تازه، مجموع ۲۹ آزمون فاز C):**

- `test_verified_code_for_one_phone_cannot_reset_another_phone` — سناریوی کامل حمله، دو آژانس مختلف؛ رمز قربانی دست‌نخورده می‌ماند.
- `test_requesting_a_new_code_clears_the_previous_verification` — همان شماره، کد تازه: تأیید قبلی باطل می‌شود.
- `test_verification_window_requires_the_phone_it_was_issued_for` — نشست دست‌کاری‌شده بدون `password_reset_verified_phone` درِ رمز تازه را باز نمی‌کند.

**آزمونِ آزمون:** با بازگرداندن کنترلر به نسخهٔ پیش از اصلاح (`git checkout`)، هر سه آزمون **شکست خوردند** (`Expected response status code [201, 301, ...] but received 200` — یعنی صفحهٔ رمز تازه باز می‌شد)؛ با نسخهٔ اصلاح‌شده **هر سه پاس** شدند. پس آزمون‌ها واقعاً همین باگ را می‌گیرند، نه چیز دیگری.

### F2 — اختلاف زمان پاسخ ارسال کد (کم، خارج از محدودهٔ این وظیفه)

با شبیه‌سازی تأخیر شبکهٔ واقعی (۲۰۰ میلی‌ثانیه در `Http::fake`)، زمان پاسخ مسیر `POST /forgot-password` برای شمارهٔ موجود **۲۷۱–۳۰۳ میلی‌ثانیه** و برای شمارهٔ ناموجود **۴–۱۰ میلی‌ثانیه** بود (اختلاف ۲۶۷–۲۹۳ میلی‌ثانیه). علت: برای شمارهٔ ناموجود، ارسال انجام نمی‌شود (`deliver: false`)، پس فراخوانی شبکه هم انجام نمی‌شود.

**ارزیابی:** این کانال نشت، فهرست کاربران را از راه زمان پاسخ افشا می‌کند و با تصمیم ۵۱ (پاسخ یکسان برای شمارهٔ موجود و ناموجود) در تنش است. اما در کد این وظیفه مسیر **تأیید** کد (`verify`) عمداً برای شمارهٔ ناموجود هم کد را می‌سنجد تا این کانال بسته شود؛ فقط مسیر **ارسال** این اختلاف را دارد. بستن کامل آن نیازمند ارسال ساختگی (dummy send) با تأخیر معادل است که هزینهٔ پیامک و طراحی جدا می‌خواهد. به‌عنوان پیگیری جدا ثبت می‌شود، نه شرط پذیرش این وظیفه. با `SMS_OTP_ENABLED=false` روی سرور، این مسیر امروز اصلاً فعال نیست.

### F3 — چیدمان تازهٔ صفحه‌های بازیابی (پذیرفته‌شده)

`layouts/auth.blade.php` عمداً از `layouts.app` جدا‌شده چون آن چیدمان سایدبار و منوی کاربر واردشده دارد. چیدمان تازه `lang="fa" dir="rtl"` دارد، فونت ایران یکان را preload می‌کند و `@stack('scripts')` دارد. ثبت در `03_DESIGN/SCREENS.md` ردیف ۱b.

---

## ۳. بررسی امنیتی جداگانه

| موضوع | نتیجه | شاهد |
|---|---|---|
| جدایی `purpose` بین ورود و بازیابی | ✅ | `test_login_code_cannot_be_used_as_a_password_reset_code`، `test_password_reset_code_cannot_be_used_to_log_in` |
| نشست پس از تأیید کد | ✅ | `session()->regenerate()` در `verify()`؛ آزمون چرخش شناسهٔ نشست |
| بستن نشست‌های دیگر بعد از تغییر رمز | ✅ | `UserSessions::forgetFor($user)` + چرخش `remember_token`؛ آزمون: صفر نشست برای کاربر، یک نشست برای کاربر دیگر همان آژانس |
| نشست فعلی بعد از تغییر رمز | ✅ | `invalidate()` + `regenerateToken()` |
| CSRF | ✅ | `@csrf` در هر سه فرم (۲ در فرم درخواست، ۱ در فرم رمز تازه)؛ روت‌ها در گروه `web` |
| محدودسازی نرخ | ✅ | `throttle:60,1` روی ارسال، `throttle:20,1` روی تأیید و ثبت؛ سقف واقعی در `OtpService` روی ردیف‌های دیتابیس |
| XSS | ✅ | هیچ `{!!` در ویو‌های تازه؛ همهٔ خروجی‌ها با `{{ }}` |
| کلید/رمز در کد و لاگ | ✅ | هیچ `env()` بیرون `config/`؛ شماره در لاگ درایور `log` ماسک می‌شود؛ کلید API فقط در هدر |
| کد خام در دیتابیس | ✅ | فقط `code_hash`؛ `code_hash` بیرون از `Fillable` |
| افشای وجود حساب | ✅ | پیام یکسان برای موجود/ناموجود/غیرفعال/آژانس غیرفعال؛ کد برای ناموجود هم سنجیده می‌شود (به‌جز F2 در مسیر ارسال) |
| دسترسی مهمان به صفحه‌های بازیابی | ✅ | همهٔ پنج روت در گروه `guest`؛ کاربر واردشده به `/dashboard` می‌رود |
| کاربر/آژانس غیرفعال | ✅ | `activeUser()` هر دو را می‌سنجد؛ آزمون‌های `test_inactive_user_gets_no_code_and_the_same_message` و `test_user_of_inactive_agency_gets_no_code` |
| خطای ارائه‌دهندهٔ پیامک | ✅ | `SmsException` گرفته و لاگ می‌شود، ولی پاسخ کاربر همان پیام یکسان است |
| `agency_id` از ورودی | ✅ | این مسیر `agency_id` نمی‌گیرد؛ کاربر از شماره و پس از تأیید کد پیدا می‌شود |

---

## ۴. بررسی کیفیت و رابط

| موضوع | نتیجه | شاهد |
|---|---|---|
| فارسی و RTL | ✅ | `lang="fa" dir="rtl"`؛ فیلد شماره و کد با `dir="ltr"` (دادهٔ ذاتاً لاتین، مطابق `03_DESIGN/RTL_RULES.md`) |
| خواص منطقی CSS | ✅ | بلوک تازهٔ CSS هیچ `margin-left/right`، `padding-left/right`، `float` یا `text-align: left/right` ندارد |
| واکنش‌گرایی | ✅ | `Chrome 159` headless CDP در ۱۴۴۰ و ۳۹۰ روی لوکال و روی `failyar.ir`: `scrollWidth == innerWidth`، بدون عنصر بیرون‌زده، فونت `IRANYekan` |
| پیام‌های خطا | ✅ | فارسی و روشن؛ بدون stack trace یا جزئیات داخلی |
| سیاست رمز | ✅ | `min:8` + `max:255` + `confirmed` — همان سیاست `UpdatePasswordRequest` |
| اعداد فارسی در کد | ✅ | `test_persian_digits_are_accepted_for_the_code` |
| تضعیف آزمون | ✅ | `git show f824583 -- laravel/tests/` هیچ ردیف حذف‌شده ندارد؛ هیچ `markTestSkipped` یا `skip` در دو فایل آزمون نیست |
| `dd`/`var_dump`/`print_r` | ✅ | در کد، ویو و JS تازه پیدا نشد |

---

## ۵. معیار‌های پذیرش

| # | معیار | نتیجه |
|---|---|---|
| ۱ | `log` → کد در لاگ، بدون شبکه | ✅ |
| ۲ | `smsir` با کلید سندباکس موفق | ✅ روی سرور واقعی: `sms:test 09928384029 --driver=smsir` → تحویل؛ HTTP 200 |
| ۳ | `fake` → کد در حافظه | ✅ |
| ۴ | درایور نامعتبر → خطای روشن | ✅ |
| ۵ | `sms:test` بدون شماره → خطای راهنما | ✅ |
| ۶ | هیچ کلید یا رمزی چاپ نمی‌شود | ✅ |
| ۷ | پاسخ یکسان برای شمارهٔ موجود و ناموجود | ✅ |
| ۸ | کد درست → ورود به `/dashboard` | ✅ آزمون + جریان زنده |
| ۹ | کد غلط کد را باطل نمی‌کند تا سقف ۵ تلاش | ✅ |
| ۱۰ | کد منقضی رد می‌شود | ✅ |
| ۱۱ | کد مصرف‌شده دوباره کار نمی‌کند | ✅ |
| ۱۲ | شمارهٔ چهارم در ۱۵ دقیقه رد | ✅ |
| ۱۳ | IP با ۱۱ درخواست رد | ✅ |
| ۱۴ | سقف روزانهٔ ۲۰۰ | ✅ |
| ۱۵ | کاربر غیرفعال کد نمی‌گیرد، پیام یکسان | ✅ |
| ۱۶ | کد خام در دیتابیس نیست | ✅ |
| ۱۷ | لینک «رمز عبور را فراموش کرده‌اید؟» → `/forgot-password` | ✅ آزمون + شاهد زنده روی `failyar.ir` |
| ۱۸ | کد درست → رمز تازه → ورود با رمز تازه | ✅ جریان زندهٔ لوکال با `SMS_DRIVER=log` |
| ۱۹ | نشست بدون تأیید کد به صفحهٔ رمز تازه نمی‌رسد | ✅ پس از اصلاح F1؛ سه آزمون تازه |
| ۲۰ | نشست بازیابی بعد از ۱۰ دقیقه منقضی می‌شود | ✅ دقیقهٔ ۱۱ رد، دقیقهٔ ۹ پذیرفته |
| ۲۱ | سیاست `min:8` و `confirmed` | ✅ |
| ۲۲ | کل مجموعه سبز می‌ماند | ✅ ۴۷۲ تست / ۱۷۸۱ assert، EXIT=0 |

---

## ۶. شواهد اجرا (خروجی واقعی)

```
$ php artisan test
{"tool":"phpunit","result":"passed","tests":472,"passed":472,"assertions":1781,"duration_ms":11758}

$ php artisan test --filter=PasswordResetTest
{"tool":"phpunit","result":"passed","tests":29,"passed":29,"assertions":152,"duration_ms":954}

$ php artisan test --filter=OtpLoginTest
{"tool":"phpunit","result":"passed","tests":22,"passed":22,"assertions":175,"duration_ms":804}

$ ./vendor/bin/pint --test app/Http/Controllers/Auth/PasswordResetController.php tests/Feature/Auth/PasswordResetTest.php
{"tool":"pint","result":"passed"}

$ php artisan route:list --path=forgot
GET|HEAD  forgot-password         password.request  › Auth\PasswordResetController@showRequestForm
POST      forgot-password         password.send     › Auth\PasswordResetController@sendCode
POST      forgot-password/verify  password.verify   › Auth\PasswordResetController@verify

$ php artisan route:list --path=reset-password
GET|HEAD  reset-password          password.reset    › Auth\PasswordResetController@showResetForm
POST      reset-password          password.update   › Auth\PasswordResetController::reset
```

**پیش از اصلاح F1:** ۴۶۹ تست / ۱۷۶۰ assert. **پس از اصلاح:** ۴۷۲ تست / ۱۷۸۱ assert (سه آزمون تازه، ۲۱ assert تازه).

---

## ۷. استقرار و شاهد زنده

اصلاح F1 همان روز روی `failyar.ir` رفت (فایل تنها، بدون migration؛ `packages.php` پاک شد).

| بررسی | نتیجه |
|---|---|
| sha256 فایل روی سرور با فایل محلی | ✅ یکسان (`797873c0…dc75f7`) |
| `password_reset_verified_phone` در فایل روی سرور | ✅ موجود |
| `GET /`، `/login`، `/up` | ✅ ۲۰۰ |
| `GET /forgot-password` | ✅ ۲۰۰ |
| `GET /reset-password` بدون نشست | ✅ ۳۰۲ به `/forgot-password` |
| `GET /js/reset.js` | ✅ ۲۰۰ |
| `POST /forgot-password` با `SMS_OTP_ENABLED=false` | ✅ ۳۰۲ با «ورود با کد پیامکی فعلاً فعال نیست» و صفر پیامک |

⚠️ چون حساب sms.ir هنوز سندباکس است، جریان کامل «کد → رمز تازه» روی سرور آزموده نشد. همان جریان روی لوکال با `SMS_DRIVER=log` اثباتشده است. پیش از روشن‌کردن `SMS_OTP_ENABLED`، این آزمون روی سرور لازم است.

---

## ۸. جداسازی ایجنت‌ها

| نقش | خروجی | تغییر کد |
|---|---|---|
| DEVELOPER | فاز‌های A، B و C + اصلاح F1 | ✅ (مالک کد) |
| QA_ENGINEER | آزمون‌های واقعی، کاوش‌های موقت (حذف‌شده)، تطبیق ۲۲ معیار | ❌ |
| SECURITY_REVIEWER | F1، F2، جدول امنیتی | ❌ |
| هماهنگ‌کننده | این گزارش، `STATE.yaml`، `CHANGELOG`، `BACKLOG` | ❌ (کد دست نخورد) |

کاوش‌های موقت بازبینی (`QaProbeTmpTest`، `QaTimingProbeTmpTest`، `QaReproTmpTest`، `QaHijackProbeTmpTest`، `QaHijackVerifyFixTmpTest`) همه پس از اجرا حذف شدند؛ `git status` فقط دو فایل اصلاح F1 را نشان می‌دهد.

---

## ۹. موارد باز (خارج از این وظیفه)

۱. خروج حساب sms.ir از سندباکس و تأیید قالب اختصاصی، سپس روشن‌کردن `SMS_OTP_ENABLED` و آزمون جریان کامل روی سرور با شمارهٔ واقعی.
۲. F2: بستن کانال زمان پاسخ در مسیر ارسال کد (ارسال ساختگی با تأخیر معادل) — پیگیری جدا.
F2 (نشت زمانی مسیر ارسال کد) نیازمند طراحی ارسال ساختگی است و در بک‌لاگ پیگیری می‌شود.

---

## ۱۰. حکم

**PASS** — ۲۲ معیار پذیرش با شاهد واقعی تأیید شد. یک نقص بحرانی (F1: تصاحب حساب با تعویض شماره بعد از تأیید) در همین دور پیدا، اصلاح، روی سرور مستقر و با سه آزمون قفل شد؛ آزمونِ آزمون ثابت کرد این آزمون‌ها روی کد پیش از اصلاح شکست می‌خورند. یک نشت زمانی کم‌شدت (F2) برای پیگیری جدا ثبت شد. انتشار کد امن است؛ اما روشن‌کردن `SMS_OTP_ENABLED` تا آزمون جریان کامل روی سرور به تعویق می‌ماند.
