# Current Task: وظیفه جاری

## شناسه
TASK-016

## عنوان
ورود با کد پیامکی و بازیابی رمز با پیامک — **فاز A، B و C تمام شد**

## وضعیت
**فاز A و B — انجام و مستقر روی `failyar.ir` (۲۰۲۶-۱۲-۱۷). فاز C — در کد و آزمون تمام شد، روی سرور مستقر نشده.**
> ۴۶۹ تست / ۱۷۶۰ assert، EXIT=0. روی سرور واقعی: `sms:test` با درایور `smsir` موفق شد و درایور `log` در محیط production رد شد — هر دو همان چیزی که معیار پذیرش می‌خواست.

## هدف
کاربر آژانس بتواند بدون رمز، با کد یکبارمصرف پیامکی وارد شود؛ و اگر رمز را فراموش کرد، با همان پیامک رمز تازه بگذارد. لینک مردهٔ «رمز عبور را فراموش کرده‌اید؟» در صفحهٔ ورود زنده شود.

## منابع
- `07_TASKS/PLAN-TASK-016.md` — پلن سه‌فازی و ۲۲ معیار پذیرش
- `02_ARCHITECTURE/DECISIONS.md` — تصمیم ۵۰ (زیرساخت پیامک)، تصمیم ۴۹ (نشست ۲۴ ساعته)
- `06_DEPLOY/env.production.example` — کلیدهای پیامک

## فاز A — چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/config/sms.php` | درایور، کلید، قالب، سقف‌ها، کلید خاموش/روشن ورود با کد |
| `laravel/app/Sms/SmsSender.php` | اینترفیس؛ بقیهٔ کد فقط این را می‌شناسد |
| `laravel/app/Sms/LogSender.php` | کد به لاگ، شماره ماسک‌شده؛ در تولید ممنوع |
| `laravel/app/Sms/SmsIrSender.php` | درخواست واقعی به `/v1/send/verify` با هدر `x-api-key` |
| `laravel/app/Sms/FakeSender.php` | ثبت در حافظه برای آزمون |
| `laravel/app/Sms/SmsManager.php` | ساخت درایور از کانفیگ + گارد تولید |
| `laravel/app/Sms/SmsException.php` | خطای روشن، بدون کلید در متن |
| `laravel/app/Console/Commands/SmsTest.php` | `php artisan sms:test 0912...` |
| `laravel/tests/Feature/Sms/SmsDriverTest.php` | ۲۰ آزمون |

## فاز B — چه ساخته شد
| فایل | نقش |
|---|---|
| `laravel/database/migrations/2026_12_16_000009_create_otp_codes_table.php` | جدول `otp_codes` با `purpose`، کد هش‌شده، `attempts`، `expires_at`، `consumed_at`، `ip` |
| `laravel/app/Models/OtpCode.php` | مدل؛ `code_hash` بیرون از Fillable |
| `laravel/app/Sms/OtpService.php` | ساخت، ارسال، باطل‌کردن کد قبلی، سقف‌ها، تأیید |
| `laravel/app/Sms/OtpException.php` | پیام‌های فارسی سقف و خاموشی، بدون دادهٔ حساس |
| `laravel/app/Http/Controllers/Auth/OtpLoginController.php` | ارسال با پاسخ یکسان، تأیید و ورود |
| `laravel/app/Http/Requests/Auth/Otp{Send,Verify}Request.php` | نرمال‌سازی شماره و ارقام فارسی کد |
| `laravel/routes/web.php` | `POST /login/otp`، `POST /login/otp/verify` |
| `laravel/resources/views/auth/login.blade.php` | پنل دو مرحله‌ای جای دکمهٔ `disabled` |
| `laravel/public/js/login.js` | باز کردن پنل، همگام‌کردن شماره، فقط رقم در فیلد کد |
| `laravel/tests/Feature/Auth/OtpLoginTest.php` | ۲۰ آزمون |

## شاهد پذیرش فاز B
| معیار | شاهد |
|---|---|
| ۷. پاسخ یکسان برای شمارهٔ موجود و ناموجود | ✅ هر دو ۳۰۲ + «اگر این شماره در سامانه باشد...»؛ برای ناموجود `FakeSender` صفر ارسال |
| ۸. کد درست → ورود به `/dashboard` | ✅ آزمون + جریان زنده: verify ۳۰۲ → `/dashboard` ۲۰۰ |
| ۹. کد غلط کد را باطل نمی‌کند تا سقف ۵ تلاش | ✅ بعد از یک تلاش غلط، کد درست هنوز وارد می‌کند |
| ۱۰. کد منقضی رد می‌شود | ✅ `travel(3)->minutes()` → خطای کد |
| ۱۱. کد مصرف‌شده دوباره کار نمی‌کند | ✅ بعد از ورود و خروج، همان کد رد می‌شود |
| ۱۲. شمارهٔ چهارم در ۱۵ دقیقه رد | ✅ سه ارسال موفق، چهارمی خطای سقف، ارسال واقعی سه‌تا |
| ۱۳. IP با ۱۱ درخواست رد | ✅ ده شمارهٔ مختلف از یک IP، یازدهمی خطای سقف |
| ۱۴. سقف روزانه | ✅ با `daily_total=2` ردیف سوم ساخته نمی‌شود |
| ۱۵. کاربر غیرفعال کد نمی‌گیرد، پیام یکسان | ✅ صفر ارسال، همان پیام |
| ۱۶. کد خام در دیتابیس نیست | ✅ `code_hash` نه برابر کد است و نه شامل آن؛ `Hash::check` درست |

## یافته‌های فاز B
- **فرم تودرتو:** پنل OTP اول داخل فرم رمز قرار گرفت که در HTML نامعتبر است و مرورگر فرم را می‌شکند. پنل و دکمهٔ «ورود با رمز یکبار مصرف» بیرون از فرم رمز منتقل شدند.
- **پارامتر جست‌وجوی artisan serve:** `SMS_OTP_ENABLED=true php artisan serve` بدون `--no-reload` متغیر را به پردازهٔ PHP نمی‌رساند (ServeCommand فقط متغیرهای allowlist را رد می‌کند). برای آزمون دستی باید `--no-reload` اضافه شود.
- **مهاجرت لوکال:** جدول `otp_codes` روی دیتابیس لوکال اجرا شد (`php artisan migrate`). روی سرور هنوز نه.

## شاهد پذیرش فاز A
| معیار | شاهد |
|---|---|
| ۱. `log` → کد در لاگ، بدون شبکه | ✅ لوکال: `{"mobile":"0912***4567","code":"246810"}` در `storage/logs/laravel.log`؛ `Http::assertNothingSent` در آزمون |
| ۲. `smsir` با کلید سندباکس موفق | ✅ **روی سرور واقعی**: `sms:test 09928384029 --driver=smsir` → «پیامک به smsir تحویل داده شد»؛ پاسخ HTTP 200 از `api.sms.ir` |
| ۳. `fake` → کد در حافظه | ✅ `lastCodeFor()` همان کد را برمی‌گرداند؛ نمونه singleton است تا آزمون همان چیزی را ببیند که سرویس نوشت |
| ۴. درایور نامعتبر → خطای روشن | ✅ «درایور پیامک «telegram» شناخته نمی‌شود. مقدار مجاز: log، smsir، fake.» |
| ۵. `sms:test` بدون شماره → خطای راهنما | ✅ «شمارهٔ گیرنده را بدهید: php artisan sms:test 09120000000» |
| ۶. هیچ کلید یا رمزی چاپ نمی‌شود | ✅ آزمون: کلید در متن استثنا نیست؛ کد روی درایور `smsir` چاپ نمی‌شود؛ شماره در لاگ ماسک است |

## ⚠️ یافتهٔ مهم دربارهٔ حساب sms.ir
اعتبار حساب بعد از سه ارسال موفق **ثابت مانده** (`165.3` قبل و بعد). یعنی این کلید روی حالت **سندباکس** است: پاسخ موفق و `messageId` برمی‌گردد، ولی پیامک واقعی به گوشی نمی‌رسد و پولی کم نمی‌شود. این با آنچه در پلن نوشته شده هم‌خوان است و برای فاز A کافی است — زیرساخت و مسیر درخواست اثبات شد. برای دیدن پیامک واقعی روی گوشی، یا باید حساب از سندباکس خارج شود یا فاز B با درایور `log` روی سرور آزموده شود.

## فاز C — چه ساخته شد (۲۰۲۶-۱۲-۱۷)
| فایل | نقش |
|---|---|
| `laravel/app/Http/Controllers/Auth/PasswordResetController.php` | سه گام: درخواست کد، تأیید کد و نشست ۱۰ دقیقه‌ای، ثبت رمز تازه |
| `laravel/app/Http/Requests/Auth/PasswordResetRequest.php` | سیاست رمز تازه: `min:8` + `confirmed` |
| `laravel/app/Support/UserSessions.php` | پاک‌کردن نشست‌های باز کاربر؛ مشترک بین خروج از همهٔ دستگاه‌ها و بازیابی رمز |
| `laravel/resources/views/layouts/auth.blade.php` | چیدمان تک‌ستونه برای صفحه‌های بازیابی |
| `laravel/resources/views/auth/{forgot-password,reset-password}.blade.php` | فرم شماره + فیلد کد؛ فرم رمز تازه با نمایش رمز |
| `laravel/public/js/reset.js` | دکمه‌های ارسال، فقط رقم در فیلد کد، همگام‌کردن شماره، نمایش رمز |
| `laravel/routes/web.php` | `GET/POST /forgot-password`، `POST /forgot-password/verify`، `GET/POST /reset-password` |
| `laravel/config/auth.php` | `password_reset_verified_minutes` (پیش‌فرض ۱۰) |
| `laravel/tests/Feature/Auth/PasswordResetTest.php` | ۲۶ آزمون |

## شاهد پذیرش فاز C
| معیار | شاهد |
|---|---|
| ۱۷. لینک «رمز عبور را فراموش کرده‌اید؟» → `/forgot-password` | ✅ `href` واقعی روی `/login`؛ آزمون `href="#"` را رد می‌کند |
| ۱۸. کد درست → رمز تازه → ورود با رمز تازه | ✅ جریان زنده با `SMS_DRIVER=log`: verify ۳۰۲ → `/reset-password`، ثبت ۳۰۲ → `/login`، ورود با رمز تازه → ۳۰۲ به `/dashboard` و داشبورد ۲۰۰؛ ورود با رمز قدیم رد شد |
| ۱۹. نشست بدون تأیید کد به صفحهٔ رمز تازه نمی‌رسد | ✅ `GET /reset-password` → ۳۰۲ به `/forgot-password`؛ `POST /reset-password` → ۳۰۲ و رمز دست‌نخورده |
| ۲۰. نشست بازیابی بعد از ۱۰ دقیقه منقضی می‌شود | ✅ `travel(11)->minutes()` → ریدایرکت و رمز عوض نمی‌شود؛ در دقیقهٔ ۹ هنوز کار می‌کند |
| ۲۱. سیاست `min:8` و `confirmed` | ✅ رمز کوتاه و تکرار نامطابق با خطای `password` رد می‌شوند |
| ۲۲. کل مجموعه سبز | ✅ `php artisan test` → ۴۶۹ تست / ۱۷۶۰ assert، EXIT=0 |

## استقرار فاز B (۲۰۲۶-۱۲-۱۷)
بیست‌وشش فایل با `deploy-files.ts` آپلود شد + جدول `otp_codes` روی سرور با `migrate --force` ساخته شد (`EXIT=0`، `DONE`). با آن، صفحهٔ عمومی `/` هم رفت (چون `routes/web.php` هر دو را دارد). `SMS_OTP_ENABLED=false` ماند: حساب sms.ir سندباکس است و پیامک واقعی نمی‌فرستد، پس پنل ورود با کد باز می‌شود ولی ارسال کد پیام «فعلاً فعال نیست» می‌دهد. شاهد زنده و مسیر تازهٔ اجرای migration (چون cron دیگر کار نمی‌کند) در `06_DEPLOY/DEPLOY.md` بخش «استقرار فاز B + لندینگ».

## گام بعدی
استقرار فاز C روی سرور با همان مسیر `deploy-files.ts` (هفت فایل تازه + `routes/web.php`، `config/auth.php`، `login.blade.php`، `app.css`، `LogoutOtherDevicesController.php`). `SMS_OTP_ENABLED` همچنان خاموش می‌ماند تا حساب sms.ir از سندباکس بیرون بیاید. بعد از استقرار: بررسی `GET /forgot-password` روی `failyar.ir` و زنده‌بودن لینک صفحهٔ ورود.

## فاز C — یافته‌ها
- **`@push` بدون `@stack`:** چیدمان تازه اول `@stack('scripts')` نداشت؛ پیش از آزمون‌ها اضافه شد تا `reset.js` بارگذاری شود.
- **`layouts/auth` تازه:** صفحه‌های بازیابی از `layouts.app` استفاده نمی‌کنند چون آن چیدمان سایدبار و منوی کاربر واردشده دارد.

---

# وظیفهٔ قبلی

## شناسه
TASK-015

## عنوان
نشست ۲۴ ساعته و «خروج از همهٔ دستگاه‌ها»

## وضعیت
**Done — مستقر و زنده روی https://failyar.ir**
> ۳۹۳ تست / ۱۳۷۸ assert، EXIT=0. روی سرور واقعی: هر سه کوکی secure+httponly با عمر دقیقاً ۲۴ ساعت؛ کلیک واقعی روی «خروج از همهٔ دستگاه‌ها» → دیالوگ → `/login` با پیام موفقیت.

## هدف
کاربری که یک بار وارد شد، در طول شیفت کاری از پنل بیرون نیفتد؛ و در عین حال بتواند با یک دکمه همهٔ دستگاه‌های واردشده را بیرون بیندازد.
