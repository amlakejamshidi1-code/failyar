# Harness Environment Setup — راهنمای آماده‌سازی محیط (بدون کدنویسی)

## ۱. محیط فعلی (تأیید شده)

| ابزار | نسخه/مکان | وضعیت |
|------|-----------|-------|
| PHP CLI | 8.3.36 (ZTS) | ✅ موجود در PATH |
| Composer | `/c/laragon/bin/composer/composer.phar` | ✅ موجود |
| MySQL/MariaDB | 8.4.3-winx64 (Laragon) | ✅ موجود در `/c/laragon/bin/mysql/mysql-8.4.3-winx64` |
| Node.js | v26.13.1 | ✅ موجود |
| npm | 12.2.2 | ✅ موجود |
| Git | 2.56.1.windows.1 | ✅ موجود |
| Laragon | `C:\laragon` | ✅ نصب شده |
| PHP Extensions | bcmath, ctype, curl, fileinfo, gd, intl, json, mbstring, mysqli, openssl, pdo_mysql, tokenizer, xml, zip | ✅ همه فعال |

## ۲. پیش‌نیازهای پروژه (طبق CONSTRAINTS.md)

- PHP 8.3 ✅
- Laravel 13 (نیاز به نصب از Composer)
- MySQL ✅
- محیط توسعه: Windows + Laragon (بدون Docker) ✅
- RTL پیش‌فرض، فونت ایران یکان ✅

## ۳. ساختار دایرکتوری پیشنهادی برای Laravel

پروژه Laravel باید در زیر مسیر ساخته شود:

```
C:\Users\khode\workspace\Harness\
├── app/                    (Laravel app)
├── bootstrap/
├── config/
├── database/
│   └── migrations/
├── public/
│   ├── index.php
│   ├── fonts/              ← فایل‌های IranYekan اینجا
│   │   ├── IRANYekanX-Regular.woff2
│   │   └── IRANYekanX-Bold.woff2
│   └── css/
├── resources/
│   ├── views/
│   └── css/
├── routes/
│   └── web.php
├── storage/
├── tests/
├── vendor/                 ← تولید شده توسط Composer
├── .env                    ← کپی از .env.example
├── .env.example            ← قالب محیط
├── composer.json           ← وابستگی‌ها
├── artisan                 ← نقطه ورود CLI
└── phpunit.xml
```

## ۴. فایل‌های تنظیم لازم (برای ساخت دستی)

### ۴.۱ `.env.example` (قالب محیط)
```ini
APP_NAME="Harness CRM"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=harness_crm
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MEMCACHED_HOST=127.0.0.1

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Laragon Mailpit
MAILPIT_HOST=127.0.0.1
MAILPIT_PORT=1025
```

### ۴.۲ `composer.json` skeleton (وابستگی‌های اصلی)
```json
{
    "name": "harness/crm",
    "type": "project",
    "description": "Real Estate CRM - Harness",
    "keywords": ["laravel", "crm", "real-estate"],
    "license": "MIT",
    "require": {
        "php": "^8.3",
        "laravel/framework": "^13.0",
        "laravel/sanctum": "^4.0",
        "laravel/tinker": "^2.10"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/pint": "^1.13",
        "laravel/sail": "^1.41",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.0",
        "pestphp/pest": "^3.0",
        "pestphp/pest-plugin-laravel": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-create-project-cmd": [
            "@php artisan key:generate --ansi"
        ]
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

## ۵. فونت ایران یکان (IranYekan)

طبق `DESIGN_SYSTEM.md` باید فایل‌های فونت در `public/fonts/` قرار گیرند:
- `IRANYekanX-Regular.woff2` (weight: 400)
- `IRANYekanX-Bold.woff2` (weight: 700)

**مجوز:** فونت ایران یکان برای استفاده وب مجاز است (IranYekanX WebFont). فایل‌ها باید از منبع رسمی تهیه شوند.

**CSS (@font-face)** در `resources/css/app.css` یا inline در layout:
```css
@font-face {
  font-family: "IRANYekan";
  src: url("/fonts/IRANYekanX-Regular.woff2") format("woff2");
  font-weight: 400;
  font-display: swap;
}
@font-face {
  font-family: "IRANYekan";
  src: url("/fonts/IRANYekanX-Bold.woff2") format("woff2");
  font-weight: 700;
  font-display: swap;
}
body { font-family: "IRANYekan", Tahoma, sans-serif; }
```

## ۶. تنظیمات Laragon

### ۶.۱ پیکربندی Virtual Host
در Laragon: `Menu > Apache > sites-enabled > auto.harness.test.conf` (یا از طریق UI)
```
<VirtualHost *:80>
    DocumentRoot "C:/Users/khode/workspace/Harness/laravel/public"
    ServerName harness.test
    <Directory "C:/Users/khode/workspace/Harness/laravel/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
سپس `laragon reload` و اضافه کردن `127.0.0.1 harness.test` به `C:\Windows\System32\drivers\etc\hosts`

### ۶.۲ دیتابیس MySQL
```sql
CREATE DATABASE harness_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'harness'@'localhost' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON harness_crm.* TO 'harness'@'localhost';
FLUSH PRIVILEGES;
```
اطلاعات را در `.env` پر کنید.

### ۶.۳ Mailpit (تست ایمیل)
Laragon شامل Mailpit است. پورت 1025. در `.env`:
```
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

## ۷. مراحل اجرا (دستورالعمل گام‌به‌گام برای ایجنت کدنویس)

### مرحله ۱: نصب Laravel
```bash
cd /c/Users/khode/workspace/Harness/laravel
/c/laragon/bin/composer/composer.phar create-project laravel/laravel:^13.0 . --prefer-dist
```

### مرحله ۲: تنظیم .env
```bash
cp .env.example .env
# ویرایش .env با مقادیر دیتابیس
php artisan key:generate
```

### مرحله ۳: Migration و Seeder
```bash
php artisan migrate
# php artisan db:seed  (در صورت وجود seeder)
```

### مرحله ۴: نصب وابستگی‌های Frontend (اختیاری)
```bash
npm install
npm run build
```

### مرحله ۵: اجرای سرور
```bash
php artisan serve --host=0.0.0.0 --port=8000
# یا از طریق Laragon: harness.test
```

## ۸. چک‌لیست تأیید برای ایجنت کدنویس

قبل از شروع کدنویسی، ایجنت باید این موارد را بررسی کند:

- [ ] PHP 8.3+ موجود است (`php -v`)
- [ ] Composer موجود است (`composer --version`)
- [ ] MySQL در حال اجرا است (پورت 3306)
- [ ] دیتابیس `harness_crm` ساخته شده
- [ ] `.env` پر شده و `APP_KEY` ست شده
- [ ] `php artisan migrate` بدون خطا اجرا شده
- [ ] فونت‌های IranYekan در `public/fonts/` وجود دارند
- [ ] `npm run build` (یا dev) کار می‌کند
- [ ] سرور در `http://localhost:8000` یا `http://harness.test` بالا می‌آید
- [ ] RTL در `<html dir="rtl" lang="fa">` تنظیم شده
- [ ] CSS توکن‌های `DESIGN_SYSTEM.md` اعمال شده

## ۹. تصمیم‌های باز (نیاز تأیید کاربر)

| مورد | وضعیت | توضیح |
|------|--------|-------|
| مقادیر رنگ `DESIGN_SYSTEM.md` | ❌ باز | نیاز تأیید سلیقه کاربر |
| نمایش ارقام در جدول‌ها (فارسی/لاتین) | ❌ باز | در `RTL_RULES.md` و `DESIGN_SYSTEM.md` |
| تعداد کارت در ردیف دسکتاپ | ❌ باز | در `COMPONENTS.md` |
| متن پیام «قیمت توافقی» | ❌ باز | در `COMPONENTS.md` |

## ۱۰. مسیرهای مهم مرجع

- اسناد طراحی: `03_DESIGN/DESIGN_SYSTEM.md`, `03_DESIGN/RTL_RULES.md`, `03_DESIGN/COMPONENTS.md`
- مرجع UI: `03_DESIGN/references/CRM-UI-Handoff.html`
- قوانین پروژه: `00_PROJECT/CONSTRAINTS.md`, `AGENTS.md`
- وظایف جاری: `07_TASKS/CURRENT_TASK.md`

---

**نکته مهم:** این سند فقط برای **آماده‌سازی محیط** است. هیچ کد پروژه‌ای در آن نیست. ایجنت کدنویس باید از اینجا شروع کند.