# Plan — TASK-015: نشست بلندمدت و «خروج از همهٔ دستگاه‌ها»

> تاریخ: ۲۰۲۶-۱۲-۱۶ · هماهنگ‌کننده: crm-lead · وضعیت: تأییدشده توسط محمد (۲۰۲۶-۱۲-۱۶)
> مبنا: تصمیم ۱۲ (روش نشست)، تصمیم ۳ (روش نشست)، `06_QUALITY/TEST_PLAN.md`
> این وظیفه پیش‌نیاز TASK-016 (ورود با کد پیامکی) است: بدون نشست بلندمدت، هر ورود OTP یک پیامک اضافه می‌خرد.

## هدف
کاربری که یک بار وارد شد، در طول روزهای کاری از داشبورد بیرون نیفتد و مجبور نشود دوباره رمز یا کد بزند؛ و در عین حال بتواند با یک دکمه همهٔ دستگاه‌های واردشده را بیرون کند.

## وضعیت فعلی (شاهد، همین امروز)
- `SESSION_LIFETIME=120` (۲ ساعت) در `.env` و `06_DEPLOY/env.production.example`.
- چک‌باکس «مرا به خاطر بسپار» در `resources/views/auth/login.blade.php:106` هست، `remember_token` در جدول `users` هست، `LoginTest::test_remember_me_creates_a_recaller_cookie` پاس می‌شود — ولی تیک پیش‌فرض ندارد.
- هیچ مسیری برای باطل‌کردن کوکی «مرا به خاطر بسپار» وجود ندارد؛ `logout` فقط نشست فعلی را می‌بندد.

## تصمیم‌های اجرایی
1. **مدت نشست ۲۴ ساعت.** `SESSION_LIFETIME=1440` در `.env`، `06_DEPLOY/env.production.example` و پیش‌فرض `config/session.php`. دلیل: محمد صریحاً ۲۴ ساعت خواست.
2. **مدت کوکی remember هم ۲۴ ساعت.** لاراول پیش‌فرض ۵۷۶۰۰۰ دقیقه (۴۰۰ روز) می‌گذارد که برای کامپیوتر مشترک آژانس خطرناک است. `config/auth.php` کلید `'remember' => (int) env('AUTH_REMEMBER', 1440)` می‌گیرد (لاراول آن را در `AuthManager:147` می‌خواند و `setRememberDuration` می‌کند).
3. **«مرا به خاطر بسپار» پیش‌فرض تیک‌خورده.** `@checked(old('remember', true))` — ولی `prepareForValidation` با `boolean()` مقدار را تبدیل می‌کند و وقتی کاربر تیک را بردارد `false` می‌شود. **تله:** `$request->boolean('remember')` برای کلید غایب `false` می‌دهد؛ پس تیک پیش‌فرض در ویو باید مقدار `1` را بفرستد و برداشتن تیک کلید را حذف می‌کند. آزمون این حالت را قفل می‌کند.
4. **دکمهٔ «خروج از همهٔ دستگاه‌ها»** روی `/account/password`: `POST /account/logout-other-devices` با تأیید رمز فعلی (همان الگوی `UpdatePasswordRequest`). پیاده‌سازی: `Auth::guard('web')->logoutOtherDevices($password)` سپس `logoutCurrentDevice()` + `session()->invalidate()`، بازگشت به `/login` با پیام موفقیت. دلیل تأیید رمز: بدون آن، هر کسی که پشت کامپیوتر باز نشسته بتواند همهٔ دستگاه‌های کاربر را بیرون بیندازد.
5. **بدون migration، بدون جدول تازه.** `remember_token` و `sessions` از قبل هستند.
6. **خروج عادی هم کوکی را پاک کند.** `LoginController::destroy` بعد از `logout()` مقدار `remember_token` کاربر را صفر می‌کند تا کوکی دزدیده‌شده بی‌اثر شود. (لاراول خودش در `logout()` توکن را می‌چرخاند، ولی صریح‌سازی رفتار را قابل آزمون می‌کند.)

## فایل‌های تحت تأثیر
- `laravel/config/session.php` — پیش‌فرض ۱۴۴۰
- `laravel/config/auth.php` — کلید `remember`
- `laravel/.env` و `06_DEPLOY/env.production.example` — `SESSION_LIFETIME=1440`، `AUTH_REMEMBER=1440`
- `laravel/resources/views/auth/login.blade.php` — تیک پیش‌فرض
- `laravel/app/Http/Controllers/Auth/LoginController.php` — پاک‌کردن توکن در خروج
- `laravel/app/Http/Controllers/Account/LogoutOtherDevicesController.php` — تازه
- `laravel/app/Http/Requests/Account/LogoutOtherDevicesRequest.php` — تازه
- `laravel/routes/web.php` — روت تازه
- `laravel/resources/views/account/password/edit.blade.php` — پنل تازه + دیالوگ تأیید
- `laravel/tests/Feature/Auth/SessionLifetimeTest.php` — تازه
- `laravel/tests/Feature/Account/LogoutOtherDevicesTest.php` — تازه

## خارج از محدوده
- فهرست دستگاه‌های واردشده (نیازمند جدول تازه؛ فعلاً لازم نیست).
- ورود با کد پیامکی (TASK-016).
- تغییر مدت نشست برای نقش‌های مختلف.

## معیارهای پذیرش
1. `config('session.lifetime') === 1440` و `config('auth.remember') === 1440`.
2. صفحهٔ ورود با تیک پیش‌فرض «مرا به خاطر بسپار» رندر شود.
3. ورود با تیک → کوکی recaller ست شود؛ ورود بدون تیک → ست نشود.
4. «خروج از همهٔ دستگاه‌ها» با رمز درست → `remember_token` عوض شود، نشست فعلی باطل شود، ریدایرکت به `/login`.
5. همان دکمه با رمز غلط → خطا، `remember_token` دست‌نخورده.
6. مهمان به `/account/logout-other-devices` → ریدایرکت به `/login`.
7. خروج عادی `remember_token` را صفر کند.
8. کل مجموعهٔ تست سبز بماند.
