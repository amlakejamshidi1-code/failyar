#!/usr/bin/env bash
# ============================================================
# نصب اولیهٔ فایلیار روی هاست cPanel (Upweb)
# اجرا از داخل پوشهٔ برنامه:  bash ~/failyar/first-install.sh
# این اسکریپت دیتابیس و کاربرش را با uapi می‌سازد، .env تولید
# می‌کند، وابستگی‌ها را نصب و مایگریشن را اجرا می‌کند.
# رمز دیتابیس چاپ نمی‌شود؛ فقط در .env ذخیره می‌شود.
# ============================================================
set -uo pipefail

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$APP_DIR" || exit 1

say() { printf "\n== %s ==\n" "$*"; }
die() { printf "\nخطا: %s\n" "$*" >&2; exit 1; }

# انتخاب اولین باینری PHP که نسخهٔ 8.4 است (cPanel معمولاً ea-php84 دارد)
PHP_BIN=""
for candidate in php /opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/ea-php84 /usr/bin/ea-php84; do
  if command -v "$candidate" >/dev/null 2>&1; then
    ver="$("$candidate" -r 'echo PHP_VERSION;' 2>/dev/null || true)"
    case "$ver" in
      8.4.*) PHP_BIN="$candidate"; break ;;
    esac
  fi
done
[ -n "$PHP_BIN" ] || die "PHP 8.4 پیدا نشد. از MultiPHP Manager نسخهٔ 8.4 را برای دامنه انتخاب کن، یا مسیر باینری را با PHP_BIN=/path/to/php84 bash first-install.sh بده."
PHP_VER="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
say "PHP $PHP_VER ($PHP_BIN)"

COMPOSER_CMD=""
if command -v composer >/dev/null 2>&1; then
  COMPOSER_CMD="composer"
  # composer روی cPanel ممکن است با PHP پیش‌فرض قدیمی اجرا شود؛ با همان 8.4 صدا بزن
  COMPOSER_CMD="$PHP_BIN $(command -v composer)"
else
  say "Composer نصب نیست؛ نسخهٔ محلی دانلود می‌شود"
  "$PHP_BIN" -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" || die "دانلود Composer ناموفق"
  "$PHP_BIN" composer-setup.php --quiet --install-dir="$APP_DIR" --filename=composer.phar || die "نصب Composer ناموفق"
  rm -f composer-setup.php
  COMPOSER_CMD="$PHP_BIN $APP_DIR/composer.phar"
fi

CP_USER="$(whoami)"
DB_SUFFIX="failyar"
DB_NAME="${CP_USER}_${DB_SUFFIX}"
DB_USER="${CP_USER}_app"
DB_PASS=""

say "کاربر cPanel: $CP_USER"

if [ -f .env ]; then
  say ".env از قبل وجود دارد؛ مقدارها دست‌نخورده می‌مانند"
  DB_NAME="$(grep -E '^DB_DATABASE=' .env | cut -d= -f2-)"
  DB_USER="$(grep -E '^DB_USERNAME=' .env | cut -d= -f2-)"
else
  say "ساخت دیتابیس و کاربر دیتابیس"
  command -v uapi >/dev/null 2>&1 || die "دستور uapi پیدا نشد؛ دیتابیس را از MySQL Databases بساز و .env را دستی پر کن"
  DB_PASS="$("$PHP_BIN" -r 'echo bin2hex(random_bytes(12));')"
  # ساخت دیتابیس؛ اگر از قبل هست (یا پنل اجازهٔ ساخت نداد) ادامه می‌دهیم
  uapi --output=json Mysql create_database name="$DB_SUFFIX" >/dev/null 2>&1 \
    || echo "توجه: ساخت دیتابیس انجام نشد یا از قبل موجود بود؛ ادامه می‌دهیم."
  # اگر کاربر از قبل هست، رمزش روی رمز تازه ست می‌شود تا .env معتبر بماند
  uapi --output=json Mysql create_user name="app" password="$DB_PASS" >/dev/null 2>&1 \
    || uapi --output=json Mysql set_password user="app" password="$DB_PASS" >/dev/null 2>&1 \
    || die "ساخت یا تنظیم رمز کاربر دیتابیس ناموفق — رمز را از MySQL Databases دستی بساز و .env را پر کن"
  uapi --output=json Mysql set_privileges_on_database user="$DB_USER" database="$DB_NAME" privileges="ALL PRIVILEGES" >/dev/null 2>&1 \
    || echo "توجه: دسترسی دیتابیس تنظیم نشد؛ اگر migrate خطا داد، در MySQL Databases نقش ALL PRIVILEGES را بده."

  cat > .env <<ENV
APP_NAME=Failyar
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://failyar.ir

APP_LOCALE=fa
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=fa_IR

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_STACK=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
# تا وقتی AutoSSL فعال نشده false است؛ بعد از https آن را true کن.
SESSION_SECURE_COOKIE=false

CACHE_STORE=file
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log

FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@failyar.ir"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"
ENV
  chmod 600 .env
fi

grep -qE '^APP_KEY=base64:' .env || "$PHP_BIN" artisan key:generate --force || die "ساخت APP_KEY ناموفق"

say "نصب وابستگی‌ها"
COMPOSER_MEMORY_LIMIT=-1 $COMPOSER_CMD install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -15
[ -f vendor/autoload.php ] || die "composer install کامل نشد"

say "ساختار پوشه‌ها و مجوزها"
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

say "اجرای مایگریشن"
"$PHP_BIN" artisan migrate --force || die "migrate ناموفق"

say "کش تولید"
"$PHP_BIN" artisan config:cache || die "config:cache ناموفق"
"$PHP_BIN" artisan route:cache || die "route:cache ناموفق"
"$PHP_BIN" artisan view:cache || die "view:cache ناموفق"
"$PHP_BIN" artisan event:cache >/dev/null 2>&1 || true

say "کران زمان‌بندی"
CRON_LINE="* * * * * cd $APP_DIR && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
if crontab -l 2>/dev/null | grep -F "artisan schedule:run" >/dev/null 2>&1; then
  echo "کران از قبل ثبت شده است."
elif ( crontab -l 2>/dev/null; echo "$CRON_LINE" ) | crontab - 2>/dev/null; then
  echo "کران ثبت شد."
else
  echo "کران خودکار ثبت نشد؛ در cPanel → Cron Jobs این خط را اضافه کن:"
  echo "$CRON_LINE"
fi

say "پایان"
"$PHP_BIN" artisan --version
echo "پوشهٔ برنامه: $APP_DIR"
echo "دیتابیس: $DB_NAME · کاربر: $DB_USER (رمز در .env)"
echo "گام بعدی: Document Root دامنه را روی $APP_DIR/public بگذار و SSL را فعال کن."

rm -f "$APP_DIR/first-install.sh"
