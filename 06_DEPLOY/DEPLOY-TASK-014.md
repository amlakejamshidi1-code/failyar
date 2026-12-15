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
## مسیر C — یک خط، بدون آپلود (سریع‌ترین)

در **Terminal** پنل، بعد از `cd ~/failyar`، این خط را کامل بچسبان و Enter بزن.
آغازین دستور خودش پوشه را پیدا می‌کند، پس همین یک خط کافی است:

```sh
cd ~/failyar && php -r "eval(gzdecode(base64_decode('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')));"
```

چه می‌کند: چهار کلید به `.env` (با بکاپ)، میدل‌ور `ForceHttps` را می‌نویسد،
کلیدهای `config/app.php` را اضافه می‌کند، میدل‌ور را در `bootstrap/app.php` ثبت می‌کند،
بلاک ریدایرکت و HSTS را به `public/.htaccess` اضافه می‌کند و کش را بازمی‌سازد.
بار دوم هم بی‌خطر است (idempotent).

---

## مسیر D — cPanel UAPI، بدون ترمینال و بدون آپلود ✅ (مسیر استفاده‌شده)

این همان مسیری است که TASK-014 با آن مستقر شد. SSH روی این هاست بسته است
(پورت‌های ۲۲، ۲۲۲۲، ۲۲۰۰، ۲۰۲۲، ۶۵۰۰۲ همه بسته) و ترمینال cPanel هم قابل
اسکریپت‌نویسی نیست، اما UAPI همان کارها را انجام می‌دهد: فایل می‌خواند،
می‌نویسد و پاک می‌کند.

```bash
CP_USER=failyar CP_PASS='<رمز cPanel>' bun 06_DEPLOY/server/deploy-https-via-cpanel.ts
```

- ورود: `POST /login/?login_only=1` و گرفتن `security_token` + کوکی `cpsession`.
- نوشتن: `Fileman/save_file_content` (پارامترها در بدنهٔ POST، نه query).
- خواندن: `Fileman/get_file_content?dir=...&file=...&include_hidden=1` — بدون
  `include_hidden=1` فایل‌های نقطه‌دار مثل `.env` و `.htaccess` خوانده نمی‌شوند.
- حذف: `Fileman/delete_file?path=...` (تابع‌های `unlink_files`/`delete_files` روی
  این نسخه وجود ندارند).
- بکاپ‌ها: `.env.bak-<stamp>`، `app.php.bak-<stamp>`، `.htaccess.bak-<stamp>`.
- بلاک `.htaccess` بین `# BEGIN Failyar HTTPS — TASK-014` و `# END ...` نوشته
  می‌شود تا اجرای دوباره آن را جایگزین کند نه تکرار.
- `CP_DRY=1` فقط گزارش می‌دهد.

### نکتهٔ شبکه
هنگام کار با VPN، دامنه‌های `.ir` معمولاً از تونل بیرون می‌مانند
(`geoip:ir`/`geosite:ir` مستقیم می‌روند، نه از تونل). اگر اتصال تایم‌اوت داد، مستقیم با
IP یا `--resolve` امتحان کن. تلاش پشت‌سرهم باعث بلاک موقت (fail2ban) می‌شود؛
یک‌بار امتحان کن، نه حلقه.
