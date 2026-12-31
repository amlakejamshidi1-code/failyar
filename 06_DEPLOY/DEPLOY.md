# استقرار فایلیار روی هاست آپ‌وب

> دامنهٔ `failyar.ir` · هاست لاراول آپ‌وب (cPanel + LiteSpeed + SSH) · MySQL
> بستهٔ آماده: `06_DEPLOY/out/failyar-<تاریخ>.tar.gz` — با `bash 06_DEPLOY/build-package.sh` دوباره ساخته می‌شود.

## چرا DNS منتظر نمی‌مانیم

انتشار DNS فقط روی «باز شدن دامنه در مرورگر» اثر دارد. SSH با IP کار می‌کند، cPanel با IP یا نام سرویس باز می‌شود، و آپلود فایل هم ربطی به DNS ندارد. پس همهٔ استقرار همین حالا انجام می‌شود؛ دامنه فقط دیرتر سبز می‌شود.

## گام‌های روی پنل (یک‌بار، حدود ۱۰ دقیقه)

| # | کار | کجا |
|---|---|---|
| ۱ | PHP **8.4** (اگر نبود 8.3) برای دامنه | MultiPHP Manager |
| ۲ | افزونه‌ها: `gd`, `exif`, `mbstring`, `pdo_mysql`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `curl`, `zip` | Select PHP Version → Extensions |
| ۳ | دیتابیس + کاربر MySQL با All Privileges | MySQL Databases |
| ۴ | پوشهٔ `/home/USERNAME/failyar` (خالی) | File Manager |
| ۵ | Document Root دامنه → `failyar/public` | Domains |
| ۶ | نیم‌سرورها: `ns61.serverha.net` و `ns62.serverha.net` | پنل ایرنیک دامنه |

نام کامل دیتابیس و کاربر (با پیشوند حساب) یادداشت شود؛ مثل `upwebuser_failyar`.

## مسیر تأییدشده: نصب از ترمینال cPanel (بدون SSH از راه دور)

> در ۱۲ دسامبر ۲۰۲۶ مشخص شد فایروال هاست، IP این سیستم (`5.106.238.210`) را روی همهٔ پورت‌ها (۲۲، ۲۲۲۲، ۲۲۰۰، ۲۰۲۲، ۸۰، ۴۴۳، ۲۰۸۳، ۲۰۸۷) و ICMP می‌بندد؛ پس نه SSH و نه cPanel از این شبکه باز نمی‌شود. سرور سالم است: از نودهای خارجی پورت ۲۰۸۳ در ~۰٫۱ ثانیه پاسخ می‌دهد و نود داخل ایران پورت ۴۴۳ را باز می‌بیند.
>
> **مسدود بودن IP — تیکت `#NXG-125973`** (سرها، ۱۲ دسامبر ۲۰۲۶): درخواست آنبلاک `5.106.238.210` روی `server60.serverha.net` ارسال شد. تا آنبلاک، هیچ تلاش اتصال تازه‌ای انجام نشود تا بن موقت تمدید نشود. پس از آنبلاک: نصب از ترمینال cPanel (بخش پایین) یا SSH.

اسکریپت `first-install.sh` داخل بسته است و این کارها را انجام می‌دهد: بررسی PHP 8.4 (با جست‌وجوی `ea-php84`)، نصب Composer در صورت نبود، ساخت دیتابیس و کاربر MySQL با `uapi`، تولید `.env` با رمز تصادفی، `key:generate`، `composer install`، مجوز پوشه‌ها، `migrate`، کش تولید و ثبت کرون. رمز دیتابیس چاپ نمی‌شود و فقط در `.env` می‌نشیند؛ در پایان خودش را حذف می‌کند.

```bash
# ۱. آپلود فایل بسته در File Manager روی پوشهٔ خانه، سپس در ترمینال cPanel:
mkdir -p ~/failyar && tar -xzf ~/failyar-*.tar.gz -C ~/failyar
cd ~/failyar && bash first-install.sh 2>&1 | tee install.log
```

پس از پایان: Document Root دامنه روی `failyar/public`، سپس `php artisan agency:create` برای ساخت آژانس و مدیر، و AutoSSL بعد از انتشار DNS.

### اگر اسکریپت جایی متوقف شد

- **PHP 8.4 پیدا نشد:** MultiPHP Manager نسخهٔ 8.4 را برای دامنه انتخاب کن، یا `PHP_BIN=/opt/cpanel/ea-php84/root/usr/bin/php bash first-install.sh`.
- **`uapi` نبود:** دیتابیس و کاربر را از MySQL Databases بساز، بعد `.env` را از `06_DEPLOY/env.production.example` پر کن و `bash first-install.sh` را دوباره اجرا کن؛ اسکریپت `.env` موجود را دست نمی‌زند.
- **Composer دانلود نشد:** در ترمینال `composer --version` را چک کن؛ اگر نبود از cPanel → «Setup Composer» یا «Composer» نصبش کن.

## ✅ HTTPS اجباری (TASK-014 — ۲۰۲۶-۱۲-۱۵)

- **چرا:** کوکی نشست با پرچم `Secure` صادر می‌شود؛ کاربری که با `http://` بیاید کوکی‌اش برنمی‌گردد و ورود بی‌دلیل شکست می‌خورد. هیچ ریدایرکتی هم وجود نداشت.
- **دو لایه، چون هر کدام بخشی را پوشش می‌دهد:**
  - `public/.htaccess` — لایهٔ Apache؛ **قبل از** رسیدن به PHP اجرا می‌شود، پس دارایی‌های ساکن (`/css/app.css`، فونت‌ها، `/js/*.js`) هم ریدایرکت می‌شوند. HSTS هم از همین‌جا فرستاده می‌شود.
  - `App\Http\Middleware\ForceHttps` — لایهٔ برنامه، به‌صورت global prepend. برای وقتی که مقصد استقرار عوض شود (ابر مدیریت‌شده به‌جای cPanel) و Apache در دسترس نباشد.
- **کد وضعیت:** `301` برای GET/HEAD و `308` برای بقیه. با `301` روی POST، بیشتر مرورگرها درخواست را به GET تبدیل می‌کنند و بدنهٔ فرم ورود گم می‌شود.
- **استثنا:** `/.well-known/*` هرگز ریدایرکت نمی‌شود، وگرنه چالش تمدید خودکار SSL (AutoSSL/ACME) می‌شکند.
- **کلیدها:** `FORCE_HTTPS` (پیش‌فرض `false` — لوکال و تست روی http کار می‌کنند)، `HSTS_MAX_AGE` (پیش‌فرض `31536000`)، `HSTS_INCLUDE_SUBDOMAINS` (پیش‌فرض `true`).
- **تست:** `tests/Feature/ForceHttpsTest.php` — ۹ تست.
- **استقرار:** ✅ **انجام شد (۲۰۲۶-۱۲-۱۶)** با `06_DEPLOY/server/deploy-https-via-cpanel.ts` از طریق cPanel UAPI، چون SSH روی این هاست بسته است. اسکریپت `idempotent` است، از هر فایل بکاپ می‌گیرد و بلاک `.htaccess` را بین دو نشانهٔ `# BEGIN/END Failyar HTTPS — TASK-014` جایگزین می‌کند.
- **شاهد زنده:** `http://failyar.ir/login` → `301`؛ `POST` → `308`؛ `https://failyar.ir/login` → `200` + HSTS؛ `/up` → `200`؛ `.well-known` بدون ریدایرکت؛ کوکی `secure; httponly; samesite=lax`.

## ✅ تغییر رمز از داخل اپ (گام ۶ — ۲۰۲۶-۱۲-۱۶)

- **مسیر:** `GET/PUT /account/password` — عمداً بیرون از گروه `settings`، چون تنظیمات آژانس فقط برای مدیر باز است ولی هر نقشی باید رمز خودش را عوض کند.
- **فایل‌ها:** `app/Http/Controllers/Account/PasswordController.php`، `app/Http/Requests/Account/UpdatePasswordRequest.php`، `resources/views/account/password/edit.blade.php`، و آیتم «تغییر رمز عبور» در `App\Support\Navigation::accountItems()`.
- **قواعد:** رمز فعلی الزامی (`current_password`)، تکرار رمز (`confirmed`)، `min:8` هم‌سیاست با بقیهٔ برنامه، و رد رمز یکسان با رمز قبلی.
- **نشست:** بعد از تغییر، `session()->regenerate()` اجرا می‌شود؛ کاربر بیرون نمی‌افتد ولی کوکی نشست قبلی بی‌اثر می‌شود.
- **تست:** `tests/Feature/Account/PasswordChangeTest.php` — ۱۱ تست. کل مجموعه امروز: **۳۷۶ تست / ۱۳۲۸ assert**، EXIT=0.
- **✅ استقرار: انجام شد (۲۰۲۶-۱۲-۱۶).** پنج فایل با `deploy-files.ts` منتقل شدند. زنده: `GET /account/password` → `302` به `/login` (قبلاً `404`)، `PUT` → `419`. بعد از ورود واقعی، صفحه رندر شد و رمز ادمین از همین صفحه عوض شد.

## ✅ نشست ۲۴ ساعته و «خروج از همهٔ دستگاه‌ها» (TASK-015 — ۲۰۲۶-۱۲-۱۶)

- **مسیر:** دکمه در `POST /account/logout-other-devices`، داخل صفحهٔ `/account/password`.
- **پیکربندی:** `SESSION_LIFETIME=1440` و `AUTH_REMEMBER=1440` در `.env` سرور (بکاپ: `.env.bak-20261216T0308`). `config/auth.php` کلید `remember` را در گارد `web` می‌گذارد — بدون آن، لاراول کوکی remember را ۴۰۰ روز زنده نگه می‌دارد.
- **فایل‌های منتقل‌شده:** `config/auth.php`، `config/session.php`، `routes/web.php`، `resources/views/auth/login.blade.php`، `resources/views/account/password/edit.blade.php`، `public/js/account.js` (تازه)، `public/css/app.css`، `app/Http/Controllers/Account/LogoutOtherDevicesController.php` (تازه)، `app/Http/Requests/Account/LogoutOtherDevicesRequest.php` (تازه).
- **✅ شاهد زنده (مرورگر واقعی روی `https://failyar.ir`):** کوکی‌های `remember_web_…`، `failyar-session` و `XSRF-TOKEN` هر سه `secure; httponly; samesite=lax` و دقیقاً ۲۴ ساعت عمر دارند. ورود با حساب واقعی محمد جمشیدی → داشبورد. کلیک واقعی روی دکمه → دیالوگ تأیید → `/login` با پیام «همهٔ دستگاه‌ها از حساب شما خارج شدند». `POST` بدون توکن → `419` (یعنی روت هست، ۴۰۴ نیست). `/up` → `200`، HSTS دست‌نخورده.
- **تست:** ۳۹۳ تست / ۱۳۷۸ assert، EXIT=0.

## گام‌های استقرار (با SSH)

```bash
# ۱. آپلود و استخراج
scp -P PORT 06_DEPLOY/out/failyar-*.tar.gz USER@HOST:~/failyar-src.tar.gz
ssh -p PORT USER@HOST
cd ~/failyar && tar -xzf ~/failyar-src.tar.gz && rm ~/failyar-src.tar.gz

# ۲. وابستگی‌ها بدون پکیج‌های توسعه
composer install --no-dev --optimize-autoloader --no-interaction

# ۳. تنظیمات
cp ~/06_DEPLOY/env.production.example .env      # یا ساخت دستی از همان الگو
php artisan key:generate --force                 # APP_KEY

# ۴. دیتابیس
php artisan migrate --force

# ۵. کش تولیدی
php artisan config:cache && php artisan route:cache && php artisan view:cache

# ۶. دسترسی نوشتن
chmod -R u+rwX storage bootstrap/cache
```

## کرون

در cPanel → Cron Jobs، یک ورودی هر دقیقه:

```text
* * * * * cd /home/USERNAME/failyar && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

مسیر واقعی PHP را با `which php` روی هاست بگیرید.

## بعد از استقرار

1. `php artisan agency:create` → ساخت آژانس و مدیر اول
2. SSL: cPanel → SSL/TLS Status → Run AutoSSL برای `failyar.ir` و `www`
3. بررسی `php artisan test` روی MySQL؟ تست کامل روی هاست اجرا نمی‌شود (dev deps نصب نیست)؛ اما باید مسیرهای اصلی با MySQL دستی باز و بررسی شوند: ورود، فهرست املاک، آپلود عکس، فهرست مشتریان.
4. `APP_DEBUG=false` و `APP_ENV=production` حتماً پیش از اولین ورود واقعی.

## ✅ بکاپ خودکار (گام ۳ — ۲۰۲۶-۱۲-۱۶)

بکاپ در خود برنامه است، نه یک خط cron جدا. مزیتش: رمز دیتابیس داخل `.env` می‌ماند و در فهرست پردازه‌ها یا crontab دیده نمی‌شود.

- **دستور:** `php artisan backup:run --keep=7`

- **خروجی:** `storage/backups/db-<stamp>.sql.gz` و `images-<stamp>.tar.gz`

- **دسترسی:** پوشه `0700`، فایل‌ها `0600` — و مهم‌تر، **بیرون از `public_html`**.

- **نگه‌داری:** فقط ۷ نسخهٔ آخر. منطقش در `App\Support\BackupRetention` است تا بدون فایل واقعی هم آزمون شود.

- **زمان‌بندی:** cron روزانه ۰۳:۳۰:

```text
30 3 * * * cd /home/failyar/failyar && /usr/local/bin/php artisan backup:run --keep=7 >> /home/failyar/logs/backup.log 2>&1
```

### دو نکته که یک بار ما را زمین زد

1. **`Process::run()` کد خروج را برمی‌گرداند، نه بولین.** نوشتن `if (! $process->run())` کد موفق (`0`) را شکست می‌خواند. درست: `if ($process->getExitCode() !== 0)`.

2. **`setEnv()` کل محیط را جایگزین می‌کند، نه اینکه به آن اضافه کند.** بدون `PATH`، `mysqldump` پیدا نمی‌شود و شکست بی‌صدا است. یک `PATH` صریح بدهید.

### آزمون بازیابی (هر چند وقت یک بار)

ساخته‌شدن فایل، پشتیبان نیست. یک بار واقعاً بازیابی کنید:

```bash
# ۱. پایگاه دادهٔ موقت بسازید و به کاربر برنامه دسترسی بدهید
# ۲. بازیابی
gzip -dc storage/backups/db-*.sql.gz | mysql -h localhost -u USER TARGET_DB
# ۳. بشمارید
mysql -N -B TARGET_DB -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM migrations;"
```

**شاهد آخرین آزمون (۲۰۲۶-۱۲-۱۶):** `db-20261216-013101.sql.gz` در `failyar_restoretest` بازیابی شد → `exit=0`، ۲۰ جدول، `users=1` با رمز، `agencies=1`، `migrations=16`، ۱۳ ستون در `users`. پایگاه دادهٔ موقت بعد پاک شد.

⚠️ تا اولین عکس واقعی ملک، `storage/app/private/properties` وجود ندارد و پشتیبان تصاویر ساخته نمی‌شود. این طبیعی است و با اولین آپلود خودش درست می‌شود.

## چک‌لیست آمادگی مهاجرت (تصمیم ۶۵)

> تصمیم ۶۵ (۲۰۲۶-۱۲-۳۱) فعلاً روی **هاست اشتراکی cPanel فعلی** می‌ماند و مهاجرت نمی‌کند. مقصد آینده **VPS آروان‌کلاد** است و **لیارا** به‌عنوان جایگزین مدیریت‌شدهٔ آن. این چک‌لیست فقط وقتی اجرا شود که یکی از محرک‌ها محقق شود: **چند آژانس فعال / اولین مشتری پولی**، یا **برخورد دوباره با محدودیت‌های هاست اشتراکی** (WAF/ModSecurity، نسخهٔ PHP، بکاپ، فضا). پیش از مهاجرت، همهٔ موارد زیر را جمع‌آوری/تأیید کن تا مهاجرت سریع و بدون کورس‌به‌کورس شدن باشد. در این لحظه هیچ سرویس جدیدی نمی‌خریم و هیچ تغییری روی سرور فعلی نمی‌دهیم.

| # | موضوع | وضعیت/ارزیابی فعلی روی cPanel | اقدام در مهاجرت به VPS/لیارا |
|---|---|---|---|
| ۱ | نسخهٔ PHP/Laravel | Laravel 13؛ PHP 8.4 روی cPanel (پشتیبان 8.3). هدف نسخهٔ پروژه 8.3/8.4 است. | روی مقصد، PHP 8.3+ با افزونه‌های `gd, exif, mbstring, pdo_mysql, fileinfo, openssl, tokenizer, xml, curl, zip`؛ سازگاری Laravel 13 را تأیید کن. |
| ۲ | MySQL | روی cPanel؛ دیتابیس با پیشوند حساب (مثل `failyar_app`). | در VPS/لیارا، MySQL 8 (یا MariaDB)؛ دیتابیس و کاربر را بساز و نسخهٔ `DB_*` در `.env` مقصد را تنظیم کن. |
| ۳ | بکاپ دیتابیس و فایل‌ها | `php artisan backup:run --keep=7` → `storage/backups/db-*.sql.gz` + `images-*.tar.gz`؛ cron روزانه ۰۳:۳۰. | قبل از مهاجرت، یک بکاپ کامل از دیتابیس فعلی + `storage/app/private/properties` و `storage/backups` بگیر؛ روی مقصد بازیابی کن و با تست `failyar_restoretest` تأیید کن. |
| ۴ | cron / queue | cron هر دقیقه `schedule:run`؛ `QUEUE_CONNECTION=sync` (بدون worker جدا؛ queue فقط جدول `jobs` را نگه می‌دارد). | روی مقصد cron `schedule:run` را ثبت کن؛ چون queue sync است نیازی به worker جدا نیست — ولی اگر بعداً queue واقعی فعال شود، `php artisan queue:work` را cron کنی. |
| ۵ | env keys | الگو: `06_DEPLOY/env.production.example` (APP_*, FORCE_HTTPS/HSTS_*, DB_*, SESSION_*/AUTH_REMEMBER, CACHE_STORE=file, QUEUE_CONNECTION=sync, BROADCAST_CONNECTION=log, MAIL_*, SMS_*/SMSIR_*، `SMS_OTP_ENABLED=false`). | `.env` مقصد را از الگو بساز؛ `APP_KEY` تازه با `key:generate --force`؛ مقادیر `DB_*` و `SMSIR_API_KEY` را از سرور فعلی (محرمانه) بیاور ولی هرگز در مخزن/مستندات ننویس؛ `APP_URL` را روی مقصد تنظیم کن. |
| ۶ | SSL | cPanel AutoSSL برای `failyar.ir` و `www`؛ اجبار HTTPS دو لایه (تصمیم ۴۵). | روی VPS: Let's Encrypt/ACME؛ روی لیارا: SSL مدیریت‌شده. مطمئن شو `/.well-known/` ریدایرکت نمی‌شود و HSTS به‌درستی فرستاده می‌شود. |
| ۷ | DNS | نیم‌سرورهای فعلی `ns61/ns62.serverha.net`؛ A record روی هاست فعلی. | بعد از آماده‌شدن مقصد، recordهای A/CNAME (و نیم‌سرورها) در ایرنیک را به مقصد تازه اشاره کن؛ قبل از DNS، مقصد را با `curl -H 'Host: failyar.ir'` روی IP تازه تست کن تا بدون قطع سرویس جابه‌جا شود. |

**قاعدهٔ ایمنی مهاجرت:** مهاجرت فقط بعد از تأیید کاربر، با بکاپ قبلی دیتابیس و فایل‌های هاست، و چک زندهٔ مقصد (`/`، `/login`، `/up`، `sitemap.xml`، `robots.txt` + لاگ خطا) انجام می‌شود؛ در صورت خرابی، بازگردانی از بکاپ + ثبت در `08_LOGS/ERRORS.md` + تسک Todoist.

## چیزی که هرگز نباید آپلود شود

- `laravel/.env` محلی (تنظیمات محلی، `APP_KEY` محلی)
- `database/database.sqlite` (دادهٔ آزمایشی محلی)
- `vendor/` و `node_modules/` (روی هاست ساخته یا اصلاً لازم نیست)
- فایل‌های `(1)`، `_backup_2026-12-08`، `vendor.incomplete-*`

## وضعیت واقعی نصب (۲۰۲۶-۱۲-۱۳)

- نصب روی `server60.serverha.net` انجام شد؛ برنامه در `/home/failyar/failyar`، مخزن کلون‌شده در `~/failyar-src`.
- دیتابیس: `failyar_failyar` روی MySQL محلی؛ کاربر اپ `failyar_app` (نه `failyar`). رمزها فقط در `~/failyar/.env` روی سرور هستند و در مستندات/حافظه ثبت نمی‌شوند.
- `php artisan migrate --force` کامل اجرا شد (۱۸ جدول، `EXIT=0`)؛ سپس `config:cache`، `route:cache`، `view:cache` (`EXIT=0`).
- Document Root از پنل Domains قابل تغییر نبود؛ به‌جایش `~/public_html` به `~/failyar/failyar/public` سیم‌لینک شد و نسخهٔ قبلی در `~/public_html.orig` است. `.htaccess`/ `.user.ini`/ `php.ini` قبلی (PHP 8.4 alt-php84 و error_log) به `public` اپ منتقل شدند.
- آژانس ساخته شد: «املاک جمشیدی» (id 1)، مدیر «محمد جمشیدی» (user id 1، موبایل `09928384029`). دستور `agency:create` اول با نام‌های لاتین اجرا شد و نام‌های فارسی با phpMyAdmin اصلاح شدند.
- رمز مدیر اول در `/home/failyar/agency-password.txt` روی سرور است (chmod 600)؛ بعد از اولین ورود از داخل اپ عوض شود.
- کرون cPanel هر دقیقه: `cd /home/failyar/failyar && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1`.
- تست سمت سرور: `curl -H 'Host: failyar.ir' http://server60.serverha.net/login` → `HTTP=200`، عنوان «ورود | فایلیار».
- هنوز مانده: ثبت نام‌سرورهای `ns61/ns62.serverha.net` در ایرنیک؛ وایپ‌لیست IP خانه (تیکت `#NXG-125973`)؛ AutoSSL بعد از انتشار DNS.

### روش کار در پنل (چون SSH نداریم)
- ترمینال cPanel خروجی را روی canvas می‌کشد و خوانا نیست؛ دستور را کلیدبه‌کلید تایپ کن و خروجی را به فایل بریز (`cmd > ~/log.txt 2>&1`)، بعد فایل را از File Manager → Edit بخوان.
- ویرایشگر File Manager روی ace است: `window.ace.edit(document.querySelector('.ace_editor')).setValue(...)` و ذخیره با `#sform_submit`؛ ولی در تجربهٔ ما ذخیره‌شدن محتوا قابل اتکا نبود (بعد از بازخوانی خالی بود) — برای ساخت فایل از «+ File» و بعد خواندنش تأیید بگیر.
- SQL را از phpMyAdmin (`route=/database/sql&db=...`) اجرا کن.
- کرون از ترمینال ثبت نشد؛ از صفحهٔ Cron Jobs پنل ثبت شد.

## پیامک — استقرار فاز A (TASK-016)

**چرا این بخش هست:** پورت SSH بسته است و ماژول `Cron` در UAPI این هاست خراب است
(`Can't locate Cpanel/API/Cron.pm`). برای اجرای دستور روی سرور از API قدیمی
`json-api/cpanel` استفاده شد، که کار می‌کند.

### ۱. آپلود کد
```bash
CP_USER=failyar CP_PASS='<رمز cPanel>' bun 06_DEPLOY/server/deploy-files.ts \
  laravel/config/sms.php \
  laravel/app/Sms/SmsSender.php laravel/app/Sms/SmsException.php \
  laravel/app/Sms/LogSender.php laravel/app/Sms/FakeSender.php \
  laravel/app/Sms/SmsIrSender.php laravel/app/Sms/SmsManager.php \
  laravel/app/Console/Commands/SmsTest.php \
  laravel/app/Providers/AppServiceProvider.php
```

### ۲. کلیدها در `.env` سرور
`SMS_DRIVER=smsir`، `SMSIR_API_KEY=<کلید>`، `SMSIR_TEMPLATE_ID=123456`،
`SMS_OTP_ENABLED=false`. بکاپ `.env.bak-<stamp>` گرفته می‌شود.

### ۳. اجرای دستور روی سرور (بدون SSH)
خط cron موقت با `json-api/cpanel?cpanel_jsonapi_module=Cron&cpanel_jsonapi_func=add_line`
ساخته می‌شود، خروجی به فایل می‌رود، بعد با `remove_line` و `linekey` پاک می‌شود.
نمونهٔ دستور: `cd /home/failyar/failyar && /usr/local/bin/php artisan sms:test 099... --driver=smsir > /home/failyar/logs/smstest.log 2>&1`

⚠️ خط cron موقت را همیشه پاک کن؛ وگرنه هر دقیقه یک پیامک می‌فرستد.

### شاهد آخرین اجرا (۲۰۲۶-۱۲-۱۶)
- `smstest.log` → «درایور: smsir / گیرنده: 09928384029 / پیامک به smsir تحویل داده شد.»
- `smstest-log.log` → «درایور پیامک «log» در محیط «production» مجاز نیست.»
- crontab بعد از پاک‌کردن موقت: همان سه خط قبلی (`schedule:run`، `backup:run`، `perm.php`).

### ⚠️ حالت سندباکس sms.ir
اعتبار حساب بعد از سه ارسال موفق ثابت ماند (`165.3`). یعنی کلید روی **سندباکس**
است: پاسخ موفق و `messageId` می‌آید ولی پیامک واقعی به گوشی نمی‌رسد و پولی کم
نمی‌شود. برای پیامک واقعی، حساب باید از سندباکس خارج شود یا فاز B با درایور
`log` روی سرور آزموده شود.

> ⚠️ **به‌روزرسانی ۲۰۲۶-۱۲-۱۷:** مسیر `json-api` برای Cron دیگر کار نمی‌کند (بخش بعدی). برای اجرای دستور روی سرور از فایل PHP موقت استفاده کن.

## ✅ استقرار فاز B + لندینگ (TASK-016 — ۲۰۲۶-۱۲-۱۷)

**چرا با هم:** `routes/web.php` در مخزن هم روت‌های OTP را دارد و هم روت `/` را به `LandingController` می‌دهد. آپلود این فایل بدون کنترلر لندینگ، `/` را به خطای ۵۰۰ می‌برد. پس هر دو با هم رفتند (تصمیم محمد).

- **۲۶ فایل با `deploy-files.ts`:** `LandingController`، `OtpLoginController`، دو `Otp*Request`، `OtpCode`، `OtpService`، `OtpException`، migration جدول `otp_codes`، `config/sms.php` (از قبل بود)، `routes/web.php`، `login.blade.php`، `landing.blade.php`، `public/js/login.js`، `public/css/app.css` و چهار تصویر `public/images/landing/*.webp`. ده فایل از قبل یکسان بودند و دست نخوردند.
- **کلیدها:** `SMS_OTP_ENABLED=false` روی سرور ماند (تصمیم محمد). حساب sms.ir هنوز سندباکس است و پیامک واقعی نمی‌فرستد؛ روشن‌کردنش کاربر را پشت صفحهٔ کد بدون پیامک نگه می‌داشت.

### اجرای migration بدون SSH — مسیر تازه

ماژول UAPI برای Cron و **همچنین** API قدیمی `json-api/cpanel` هر دو شکست می‌خورند:
`"-":6: bad minute / Invalid crontab file, can't install.` یعنی cPanel یک خط `-` به crontab اضافه می‌کند و نصب را رد می‌کند (هیچ خطی اضافه نمی‌شود؛ `remove_line` هم «not found» می‌دهد). پس مسیر cron که در فاز A جواب داده بود، امروز بسته است.

مسیری که کار کرد: یک فایل PHP موقت در `public` با توکن تصادفی ۳۲ کاراکتری، که فقط `migrate --force` را اجرا می‌کند، خروجی را چاپ می‌کند و در پایان `unlink(__FILE__)` می‌زند.

```php
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$code = $kernel->call('migrate', ['--force' => true]);
```

⚠️ هر بار که این مسیر را استفاده کردی، بعد از اجرا با یک درخواست دوم `404` بگیر تا مطمئن شوی فایل خودش را پاک کرده است.

### شاهد زنده (۲۰۲۶-۱۲-۱۷)
- `migrate --force` روی سرور → `EXIT=0`، `2026_12_16_000009_create_otp_codes_table ... DONE` (۱۳۷ms).
- `has_table=yes`، ستون‌ها `id,phone,code_hash,purpose,attempts,expires_at,consumed_at,ip,created_at`، `rows=0`، `enabled=false`، `driver=smsir`، `migrate:status` همه `Ran` (آخرین: `otp_codes`، batch 2).
- `GET /` → **۲۰۰** با عنوان «فایلیار | CRM املاک برای آژانس‌های ایرانی» (قبلاً ۳۰۲ به داشبورد)؛ `GET /images/landing/dashboard.webp` → ۲۰۰، ۴۵٬۶۰۴ بایت.
- `GET /login` → ۲۰۰؛ `POST /login/otp` با توکن CSRF و `SMS_OTP_ENABLED=false` → ۳۰۲ به `/login` با پیام «ورود با کد پیامکی فعلاً فعال نیست» (یعنی روت هست، گارد کار می‌کند، هیچ پیامکی نمی‌رود).
- مرورگر واقعی (Chrome 159 headless، CDP) در ۱۴۴۰ و ۳۹۰: لندینگ و ورود هر دو `scrollWidth == innerWidth` و هیچ عنصر بیرون‌زده؛ فونت `IRANYekan`؛ چهار تصویر لندینگ بارگذاری شد؛ در ۳۹۰ با کلیک روی «ورود با رمز یکبار مصرف» پنل باز می‌شود و فوکوس روی فیلد شماره می‌رود. تصاویر در `/tmp/opencode/shots-deploy/`.
- تست لوکال پیش از آپلود: **۴۴۳ تست / ۱۶۲۹ assert، EXIT=0**.

## ✅ استقرار فاز C (انجام‌شده — ۲۰۲۶-۱۲-۱۷)

فاز C در کد و آزمون تمام شد (۴۶۹ تست، EXIT=0) و روی سرور رفت. migration تازه ندارد؛ فقط فایل.

**فهرست آپلود با `deploy-files.ts`** (مسیرها نسبت به `laravel/`):

| فایل | وضعیت |
|---|---|
| `app/Http/Controllers/Auth/PasswordResetController.php` | تازه |
| `app/Http/Requests/Auth/PasswordResetRequest.php` | تازه |
| `app/Support/UserSessions.php` | تازه |
| `resources/views/layouts/auth.blade.php` | تازه |
| `resources/views/auth/forgot-password.blade.php` | تازه |
| `resources/views/auth/reset-password.blade.php` | تازه |
| `public/js/reset.js` | تازه |
| `routes/web.php` | تغییرکرده |
| `config/auth.php` | تغییرکرده |
| `resources/views/auth/login.blade.php` | تغییرکرده (لینک بازیابی) |
| `public/css/app.css` | تغییرکرده (`.auth-shell--single`) |
| `app/Http/Controllers/Account/LogoutOtherDevicesController.php` | تغییرکرده (استفاده از `UserSessions`) |

**کش:** `bootstrap/cache/routes-v7.php` و `config.php` روی سرور نبودند؛ `packages.php` پاک شد. `config:clear` لازم نشد چون کش کانفیگ وجود نداشت.

### شاهد زندهٔ استقرار (۲۰۲۶-۱۲-۱۷)
- `GET /forgot-password` → **۲۰۰** با عنوان «بازیابی رمز عبور | فایلیار»؛ `GET /login` → ۲۰۰ و لینک «رمز عبور را فراموش کرده‌اید؟» → `https://failyar.ir/forgot-password`؛ `js/reset.js` → ۲۰۰ / ۲٬۷۱۱ بایت.
- `GET /reset-password` بدون نشست تأییدشده → ۳۰۲ به `/forgot-password`؛ `GET /` و `/up` → ۲۰۰؛ `/dashboard` → ۳۰۲ به `/login`.
- `POST /forgot-password` با توکن CSRF و `SMS_OTP_ENABLED=false` → ۳۰۲ برگشت با پیام «ورود با کد پیامکی فعلاً فعال نیست؛ با رمز عبور وارد شوید.» و فیلد کد ساخته نشد (یعنی گارد کار می‌کند و هیچ پیامکی نمی‌رود).
- مرورگر واقعی (Chrome 159 headless، CDP) در ۱۴۴۰ و ۳۹۰ روی `failyar.ir`: صفحهٔ درخواست در هر دو عرض `scrollWidth == innerWidth` و بدون عنصر بیرون‌زده؛ فونت `IRANYekan`؛ `reset.js` بارگذاری شد؛ صفحهٔ ورود هم بدون سرریز و لینک بازیابی سرجایش. تصاویر در `/tmp/opencode/shots-phase-c-live/`.

⚠️ `SMS_OTP_ENABLED` باید خاموش بماند تا حساب sms.ir از سندباکس بیرون بیاید؛ وگرنه کاربر پشت صفحهٔ کد بدون پیامک می‌ماند. جریان کامل «کد → رمز تازه» روی سرور آزموده نشد چون با کلید خاموش پیامکی نمی‌رود؛ همان جریان لوکال با `SMS_DRIVER=log` اثبات شد.

## ✅ رفع F1 بازبینی روی سرور (۲۰۲۶-۱۲-۱۷)

بازبینی TASK-016 یک نقص تصاحب حساب در بازیابی رمز پیدا کرد (نشست تأییدشده به شمارهٔ تأییدشده گره نخورده بود). اصلاح فقط یک فایل بود و همان روز رفت:

| فایل | وضعیت |
|---|---|
| `app/Http/Controllers/Auth/PasswordResetController.php` | جایگزین شد |

**شاهد:** `sha256` فایل روی سرور و لوکال یکسان (`797873c0…dc75f7`)؛ `password_reset_verified_phone` و `forgetVerification` در فایل سرور موجود؛ `bootstrap/cache/packages.php` پاک شد. زنده: `/`، `/login`، `/forgot-password`، `/up` → ۲۰۰؛ `/reset-password` بدون نشست → ۳۰۲ به `/forgot-password`؛ `POST /forgot-password` با کلید خاموش → ۳۰۲ با پیام «فعلاً فعال نیست». تست لوکال پس از اصلاح: ۴۷۲ تست / ۱۷۸۱ assert، EXIT=0.

⚠️ چون `SMS_OTP_ENABLED=false` است، مسیر حمله روی سرور امروز اصلاً اجرا نمی‌شود؛ اصلاح پیش از روشن‌شدن کلید آنجا نشسته است.

## ✅ استقرار گام ۹ — TASK-017 تا TASK-021 (انجام‌شده — ۲۰۲۶-۱۲-۲۲)

پنج وظیفه در یک بستهٔ استقرار با `06_DEPLOY/server/deploy-files.ts` از طریق cPanel UAPI (SSH بسته است) به `failyar.ir` رفت، سپس ۵ migration بدون SSH اجرا شد:

| وظیفه | موضوع | migration |
|---|---|---|
| TASK-017 | بازگردانی مشتری و تقاضا | ندارد |
| TASK-018 | ادغام کامل مشتری | ۱ (`merged_into_id`) |
| TASK-019 | تطبیق معکوس و امتیازدهی | ندارد |
| TASK-020 | آیتم‌های UX گام ۹ | ندارد |
| TASK-021 | امکانات و برچسب مشتری/تقاضا | ۴ (`CREATE TABLE`) |

**فایل‌های آپلود شده:** ۵۹ فایل (`laravel/app/...` ۱۳ ، `laravel/resources/views/...` ۲۴ ، `laravel/public/...` ۷ ، migrations ۵ ، `laravel/routes/web.php`، `laravel/public/css/app.css`). ابزار و پیکربندی توسعه (`laravel/.claude`، `.agents`، `.grok`، `.pi`، `composer.json/lock`، `.mcp.json`، `boost.json`، `AGENTS.md`) روی سرور **نرفته‌اند**. قبل از آپلود、`laravel/database/database.sqlite` بکاپ گرفته شد و تست‌های محلی (۵۹۳/۵۹۳، ۲۲۳۹ assert) سبز بودند.

**بکاپ + migration روی سرور:** فایل PHP موقت توکنی در `public` (حذف‌خود با `unlink(__FILE__)`) که `backup:run --keep=7` و `migrate --force` را اجرا می‌کرد:
- بکاپ: `db-20261222-083911.sql.gz`، ۷ نسخه نگه‌داری، EXIT=0
- migrations: ۵ موردbatch 3، همه DONE، EXIT=0
- `migrate:status` همه Ran؛ `view:clear` EXIT=0
- درخواست دوم ۴۰۴ → فایل موقت پاک شده

**شاهد زنده (۲۰۲۶-۱۲-۲۲):** `/` ۲۰۰؛ `/login` ۲۰۰؛ `/up` ۲۰۰؛ `/dashboard` ۳۰۲ به `/login`؛ `/forgot-password` ۲۰۰؛ مسیرهای جدید (`/customers/1/merge`، `/properties/1/matching`، `/demands/1/matching`، `/settings/amenities`...) ۳۰۲ به `/login` (رت.exists). دارایی‌های تازه (`js/settings-sort.js`، `js/customers.js`، `js/amenities-tags.js`، `css/app.css`) هر کدام ۲۰۰. کش‌های مسیر/پیکربندی روی سرور وجود نداشته‌اند؛ `packages.php` پاک شد.


## ✅ استقرار TASK-022 (انجام‌شده — ۲۰۲۶-۱۲-۲۵)

یک وظیفه با `06_DEPLOY/server/deploy-files.ts` از طریق cPanel UAPI روی `failyar.ir` رفت و migration تازه با فایل PHP موقت توکنی در `public` اجرا شد (SSH بسته است).

**فایل‌های آپلود شده (۱۱ فایل):** `database/migrations/2026_12_24_000011_add_close_reason_to_demands_table.php` (تازه)، `app/Models/Demand.php`، `app/Support/DemandOptions.php`، `app/Http/Requests/CloseDemandRequest.php` (تازه)، `app/Http/Controllers/DemandController.php`، `routes/web.php`، `resources/views/demands/index.blade.php`، `resources/views/demands/partials/_close_form.blade.php` (تازه)، `resources/views/demands/partials/_card.blade.php`، `resources/views/demands/matching.blade.php`، `public/css/app.css`. تست‌ها روی سرور نرفتند. `bootstrap/cache/packages.php` پاک شد؛ `routes-v7.php` و `config.php` روی سرور نبودند.

**بکاپ + migration روی سرور (فایل PHP موقت، خودحذف با `unlink(__FILE__)`):**
- بکاپ: `db-20261225-102356.sql.gz`، ۷ نسخه نگه‌داری، EXIT=0
- migration: `2026_12_24_000011_add_close_reason_to_demands_table ... 84.62ms DONE`، EXIT=0
- ستون‌ها: `close_reason=yes`، `close_note=yes`
- درخواست دوم به فایل موقت → ۴۰۴ (خودش را پاک کرده بود)

**شاهد زنده (۲۰۲۶-۱۲-۲۵، Chrome 159 headless + CDP):** ورود مدیر واقعی؛ ساخت مشتری «مشتری آزمون ۰۲۲» و تقاضایش از فرم‌های واقعی سایت؛ بستن تقاضا با دلیل `sold` + توضیح → فلش «تقاضا بسته شد.» و کارت بسته «دلیل بستن: ملک پیدا شد و معامله انجام شد» + توضیح + «تغییر دلیل بستن»؛ صفحهٔ تطبیق: «این تقاضا بسته شده است — دلیل: سایر. اتصال تازه نمی‌پذیرد.» + فرم تغییر دلیل؛ خطای «برای گزینهٔ سایر، توضیح دلیل را بنویسید.» با بازماندن `<details>` و بی‌اثرماندن دلیل ذخیره‌شده؛ ذخیرهٔ «سایر» + توضیح → «دلیل بستن تقاضا به‌روزرسانی شد.»؛ reopen → «تقاضا باز شد.» و حذف بلوک دلیل. سرریز افقی: `1440/1440` و `390/390` (تنها عنصر بیرون‌زدهٔ ۳۹۰ منوی کشویی بستهٔ طراحی‌شده است). `consoleErrors: []` در همهٔ صفحات. اسکرین‌شات‌ها: `/tmp/crm-022-live/live-01..12`.

> ⚠️ **نکتهٔ اجرا:** `bootstrap/app.php` رضایت‌مند به `vendor/autoload.php` نیست؛ فایل موقت باید خودش `require __DIR__.'/../vendor/autoload.php'` را صدا بزند وگرنه `Class "Illuminate\Foundation\Application" not found` می‌دهد.

> نکته: پیش از این استقرار پایگاه زنده ۰ مشتری/۰ تقاضا داشت؛ رکورد آزمایشی «مشتری آزمون ۰۲۲» + تقاضای ۱ **به تصمیم محمد (۲۰۲۶-۱۲-۲۵) فعلاً نگه داشته می‌شود».

## ✅ تأیید زندهٔ صفحهٔ عمومی (۲۰۲۶-۱۲-۳۰ — تسک 6jGM3X5WMVGgqCVQ)

**انگیزه:** یادداشت‌های قدیمی (`07_TASKS/NEXT-ACTIONS.md` ضمیمهٔ صفحهٔ عمومی و `08_LOGS/CHANGELOG.md` ۲۰۲۶-۱۲-۱۷) می‌گفتند «استقرار انجام نشد»؛ این یادداشت‌ها با شاهد زنده اصلاح شدند.

**دستورها و خروجی واقعی (از این محیط، ۲۰۲۶-۱۲-۳۰ ~۰۰:۲۳ UTC):**

- `curl -sS -o /dev/null -w "%{http_code} %{url_effective}" -L https://failyar.ir` → `200 https://failyar.ir/`
- `curl -sS -D - https://failyar.ir/ -o ...` → `HTTP/2 200`، `server: Apache`، `strict-transport-security: max-age=31536000; includeSubDomains`، کوکی‌ها `secure; httponly; samesite=lax`، `content-type: text/html; charset=utf-8`، حجم HTML `۲۸٬۶۵۸` بایت.
- `<html lang="fa" dir="rtl">` ✅؛ `<title>فایلیار | CRM املاک برای آژانس‌های ایرانی</title>` ✅؛ H1 `.lp-hero__title` ✅.
- تصاویر ارجاع‌شده در HTML زنده: `images/landing/dashboard.webp` (۲۰۰، 45,604 بایت)، `properties.webp` (۲۰۰، 42,406)، `customers.webp` (۲۰۰، 18,664)، `matching.webp` (۲۰۰، 28,644) — همه `image/webp`.
- `https://failyar.ir/css/app.css?v=1798193621` → ۲۰۰ (113,553 بایت، text/css) — نسخه‌دار ✅.
- پیوندهای `/login` در HTML زنده (ناوبری و فراخوان‌ها) و `curl https://failyar.ir/login` → ۲۰۰ (15,299 بایت) ✅.
- محتوای هشت بخش لندینگ در HTML زنده هست: `lp-hero`، `#screens`، `#day`، `#compare`، `#price`، `#data`، `#faq`، `lp-final`، `lp-footer`؛ صفحهٔ خطا نیست.
- `php artisan test --filter=LandingPageTest` (از `laravel/`) → **8 passed (26 assertions)**، EXIT=0.

**بازبینی مستقل (همان روز، ۰۰:۴۲–۰۰:۴۴ UTC، اجرای دوبارهٔ دستورها):**

```
curl -sS -o verif_index.html -L https://failyar.ir/ -w "HTTP_CODE:%{http_code} SIZE:%{size_download}"
  → HTTP_CODE:200 SIZE:28658
grep -o '<html[^>]*>' → <html lang="fa" dir="rtl">
grep -o '<title>[^<]*</title>' → <title>فایلیار | CRM املاک برای آژانس‌های ایرانی</title>
grep -o 'images/landing/[a-zA-Z0-9._-]*' | sort -u
  → customers.webp, dashboard.webp, matching.webp, properties.webp
grep -o 'css/app\.css?v=[0-9]*' → css/app.css?v=1798193621
grep -o 'href="[^"]*login[^"]*"' → href="https://failyar.ir/login"
```

کدهای وضعیت (همه با `curl -sS -o /dev/null -L -w "%{http_code} %{content_type} %{size_download}"`):

| نشانی | کد | نوع | بایت |
|---|---|---|---|
| `https://failyar.ir/` | 200 | text/html; charset=utf-8 | 28658 |
| `https://failyar.ir/login` | 200 | text/html; charset=utf-8 | 15299 |
| `https://failyar.ir/css/app.css?v=1798193621` | 200 | text/css | 113553 |
| `https://failyar.ir/images/landing/dashboard.webp` | 200 | image/webp | 45604 |
| `https://failyar.ir/images/landing/properties.webp` | 200 | image/webp | 42406 |
| `https://failyar.ir/images/landing/customers.webp` | 200 | image/webp | 18664 |
| `https://failyar.ir/images/landing/matching.webp` | 200 | image/webp | 28644 |
| `https://failyar.ir/up` | 200 | text/html; charset=utf-8 | 1829 |

هشت بخش لندینگ در HTML زنده شمرده شد (`lp-hero` ×۵، `#screens`، `#day`، `#compare`، `#price`، `#data`، `#faq` هر یک ×۱، `lp-final` ×۴، `lp-footer` ×۵). جست‌وجوی نشانه‌های صفحهٔ خطا (`Whoops`، `Server Error`، `traceback`، `exception`) در HTML هیچ نتیجه‌ای نداشت.

**نتیجه:** صفحهٔ عمومی `/` واقعاً مستقر است و از `https://failyar.ir/` با ۲۰۰، فارسی و RTL سرو می‌شود؛ تصاویر و CSS نسخه‌دار و پیوند ورود همه ۲۰۰ هستند.
