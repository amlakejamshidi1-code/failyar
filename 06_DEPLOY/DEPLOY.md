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

## بکاپ

بکاپ هفتگی هاست کافی نیست. یک کرون شبانه برای دیتابیس:

```bash
mysqldump -u DBUSER -p'PASS' DBNAME | gzip > ~/backups/failyar-$(date +%F).sql.gz
```

پوشهٔ `storage/app/private` (عکس‌ها) هم جدا باید در بکاپ باشد، وگرنه بکاپ دیتابیس بدون عکس‌ها بی‌فایده است.

## چیزی که هرگز نباید آپلود شود

- `laravel/.env` محلی (تنظیمات محلی، `APP_KEY` محلی)
- `database/database.sqlite` (دادهٔ آزمایشی محلی)
- `vendor/` و `node_modules/` (روی هاست ساخته یا اصلاً لازم نیست)
- فایل‌های `(1)`، `_backup_2026-12-08`، `vendor.incomplete-*`
