# استقرار TASK-014 روی سرور — راهنمای پرینت‌شده

**بسته:** `06_DEPLOY/out/failyar-https-20261215.tar.gz` (۴٫۸ کیلوبایت، ۵ فایل)
**دسترسی:** `https://failyar.ir:2083` ← با این آدرس، نه `server60.serverha.net`
**زمان:** حدود ۳ دقیقه

---

## چه می‌کند

سه خط به `.env` اضافه می‌کند، چهار فایل تغییرکرده را کپی می‌کند و کش را بازمی‌سازد. اپ را زمین نیست، حذف نمی‌کند و پایگاه داده را دست نمی‌زند.

---

## مسیر A — ترمینال cPanel (پیشنهادی)

۱. وارد `https://failyar.ir:2083` شو.

۲. **File Manager** → برو به پوشهٔ خانه (خانه، نه `public_html`) → **Upload** فایل:
   `06_DEPLOY/out/failyar-https-20261215.tar.gz`
   (مسیر لوکال: `/home/mohamad-jamshidi/Opencode Projects/CRM Harness/06_DEPLOY/out/`)

۳. **Terminal** (از همان پنل) و این دو دستور:

```sh
tar -xzf ~/failyar-https-20261215.tar.gz -C ~
cd ~/failyar && bash ~/deploy-https.sh 2>&1 | tee ~/deploy-https.log
```

> اگر ترمینال خروجی خوانا ندهد، فقط `bash ~/deploy-https.sh > ~/deploy-https.log 2>&1` را بزن و بعد فایل را از File Manager → Edit باز کن.

---

## مسیر B — فقط File Manager (اگر ترمینال کار نکرد)

۱. همین بسته را آپلود و استخراج کن (`extract` روی فایل tar.gz در File Manager).

۲. این چهار فایل را از `~/failyar-stage/` داخل `~/failyar/` کپی کن (جایگزین کن):

| از | به |
|---|---|
| `failyar-stage/public/.htaccess` | `failyar/public/.htaccess` |
| `failyar-stage/bootstrap/app.php` | `failyar/bootstrap/app.php` |
| `failyar-stage/config/app.php` | `failyar/config/app.php` |
| `failyar-stage/app/Http/Middleware/ForceHttps.php` | `failyar/app/Http/Middleware/ForceHttps.php` |

۳. `failyar/.env` را با Edit باز کن و این سه خط را تهش اضافه کن:

```
FORCE_HTTPS=true
HSTS_MAX_AGE=31536000
HSTS_INCLUDE_SUBDOMAINS=true
```

۴. کش را هر‌طور که شد یک بار بباز (`php artisan config:cache`). اگر ترمینال در دسترس
نیست، فقط `.htaccess` کافی است: ریدایرکت در سطح Apache قبل از PHP انجام می‌شود،
و میدل‌ور بدون `config:cache` هم `.env` را لحظهٔ اجرا می‌خواند.

---

## تأیید (بعد از استقرار)

```sh
curl -I http://failyar.ir/login
```
باید بدهد: `HTTP/1.1 301 Moved Permanently` و `Location: https://failyar.ir/login`

```sh
curl -I https://failyar.ir/login
```
باید بدهد: `HTTP/2 200` و هدر `Strict-Transport-Security: max-age=31536000; includeSubDomains`

و مهم‌تر از هر دو:

```sh
curl -I https://failyar.ir/login | grep -i strict
```

---

## اگر اشکالی شد — برگشت

بکاپ‌ها کنار `.env` گرفته شده‌اند: `~/.env.bak-<تاریخ>` (`.env.bak` دست‌نخورده).
برای برگشت کامل:

۱. `.env` را از `.bak` برگردان یا خط `FORCE_HTTPS=true` را false کن.

۲. `public/.htaccess` را برگردان — بلاک ریدایرکت HTTP بین خط ۱ تا ۲۱ است؛
   حذف همان بلاک کافی است.

اپ ادامهٔ کار می‌کند؛ ریدایرکت و HSTS فقط بهتره شوند. هیچ چیزی نشکند.