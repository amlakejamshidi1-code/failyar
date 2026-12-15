#!/usr/bin/env bash
# ============================================================
# نصب اولیهٔ فایلیار روی هاست cPanel (Upweb / serverha)
# اجرا از داخل پوشهٔ برنامه:  cd ~/failyar && bash first-install.sh
# دیتابیس و کاربرش را با uapi می‌سازد، .env تولید می‌کند،
# وابستگی‌ها را نصب و مایگریشن را اجرا می‌کند.
# رمز دیتابیس چاپ نمی‌شود؛ فقط در .env ذخیره می‌شود.
# قابل اجرای دوباره: .env سالم دست‌نخورده می‌ماند.
# ============================================================
set -uo pipefail

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$APP_DIR" || exit 1

say() { printf "\n== %s ==\n" "$*"; }
die() { printf "\nخطا: %s\n" "$*" >&2; exit 1; }

# ---------- PHP 8.4 ----------
PHP_BIN=""
for candidate in php /opt/cpanel/ea-php84/root/usr/bin/php /opt/alt/php84/usr/bin/php /usr/local/bin/ea-php84 /usr/bin/ea-php84; do
  if command -v "$candidate" >/dev/null 2>&1; then
    ver="$("$candidate" -r 'echo PHP_VERSION;' 2>/dev/null || true)"
    case "$ver" in
      8.4.*) PHP_BIN="$candidate"; break ;;
    esac
  fi
done
[ -n "$PHP_BIN" ] || die "PHP 8.4 پیدا نشد. از MultiPHP Manager نسخهٔ 8.4 را انتخاب کن یا PHP_BIN=/path/to/php84 bash first-install.sh بده."
PHP_VER="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
say "PHP $PHP_VER ($PHP_BIN)"

# ---------- Composer ----------
if command -v composer >/dev/null 2>&1; then
  COMPOSER_CMD="$PHP_BIN $(command -v composer)"
elif [ -f "$APP_DIR/composer.phar" ]; then
  COMPOSER_CMD="$PHP_BIN $APP_DIR/composer.phar"
else
  say "Composer نصب نیست؛ نسخهٔ محلی دانلود می‌شود"
  "$PHP_BIN" -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" || die "دانلود Composer ناموفق"
  "$PHP_BIN" composer-setup.php --quiet --install-dir="$APP_DIR" --filename=composer.phar || die "نصب Composer ناموفق"
  rm -f composer-setup.php
  COMPOSER_CMD="$PHP_BIN $APP_DIR/composer.phar"
fi

# ---------- وضعیت .env ----------
ENV_OK=0
if [ -f .env ] && grep -qE '^APP_KEY=base64:' .env; then ENV_OK=1; fi

DB_NAME=""
DB_USER=""
DB_PASS=""

if [ "$ENV_OK" = "1" ]; then
  say ".env سالم است؛ مقدارها دست‌نخورده می‌مانند"
  DB_NAME="$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '\r')"
  DB_USER="$(grep -E '^DB_USERNAME=' .env | cut -d= -f2- | tr -d '\r')"
  DB_PASS="$(grep -E '^DB_PASSWORD=' .env | cut -d= -f2- | tr -d '\r')"
else
  CP_USER="$(whoami)"
  DB_NAME="$CP_USER""_failyar"
  DB_USER="$CP_USER""_app"
  DB_PASS="$("$PHP_BIN" -r 'echo bin2hex(random_bytes(12));')"

  say "کاربر cPanel: $CP_USER"
  say "ساخت دیتابیس و کاربر دیتابیس"

  command -v uapi >/dev/null 2>&1 || die "دستور uapi پیدا نشد؛ دیتابیس را از MySQL Databases بساز و .env را دستی پر کن."

  uapi --output=json Mysql create_database name="failyar" >/dev/null 2>&1 \
    || echo "توجه: ساخت دیتابیس انجام نشد یا از قبل موجود بود؛ ادامه می‌دهیم."
  uapi --output=json Mysql create_user name="app" password="$DB_PASS" >/dev/null 2>&1 \
    || uapi --output=json Mysql set_password user="app" password="$DB_PASS" >/dev/null 2>&1 \
    || die "ساخت یا تنظیم رمز کاربر دیتابیس ناموفق — رمز را از MySQL Databases دستی بساز و .env را پر کن."
  uapi --output=json Mysql set_privileges_on_database user="$DB_USER" database="$DB_NAME" privileges="ALL PRIVILEGES" >/dev/null 2>&1 \
    || echo "توجه: دسترسی دیتابیس تنظیم نشد؛ اگر migrate خطا داد، در MySQL Databases نقش ALL PRIVILEGES را بده."

  if [ -f .env ]; then mv .env ".env.broken-$(date +%Y%m%d%H%M%S)"; fi

  cat > .env <<'ENVFILE'
APP_NAME=Failyar
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://failyar.ir
FORCE_HTTPS=true
HSTS_MAX_AGE=31536000
HSTS_INCLUDE_SUBDOMAINS=true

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
DB_DATABASE=__DB_NAME__
DB_USERNAME=__DB_USER__
DB_PASSWORD=__DB_PASS__

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

CACHE_STORE=file
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log

FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@failyar.ir"
MAIL_FROM_NAME="Failyar"

VITE_APP_NAME="Failyar"
ENVFILE

  sed -i "s|__DB_NAME__|$DB_NAME|g; s|__DB_USER__|$DB_USER|g; s|__DB_PASS__|$DB_PASS|g" .env
  if grep -q '__DB_' .env; then die "پر کردن .env ناموفق بود"; fi
  chmod 600 .env
fi

# ---------- وابستگی‌ها ----------
if [ ! -f vendor/autoload.php ]; then
  say "نصب وابستگی‌ها (چند دقیقه)"
  COMPOSER_MEMORY_LIMIT=-1 $COMPOSER_CMD install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -15
fi
[ -f vendor/autoload.php ] || die "composer install کامل نشد؛ خروجی بالا را بفرست."

# ---------- APP_KEY ----------
say "کلید برنامه"
grep -qE '^APP_KEY=base64:' .env || "$PHP_BIN" artisan key:generate --force || die "ساخت APP_KEY ناموفق"

# ---------- پوشه‌ها ----------
say "ساختار پوشه‌ها و مجوزها"
mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# ---------- مایگریشن ----------
say "اجرای مایگریشن"
"$PHP_BIN" artisan migrate --force || die "migrate ناموفق؛ خروجی را بفرست."

# ---------- کش ----------
say "کش تولید"
"$PHP_BIN" artisan config:cache || die "config:cache ناموفق"
"$PHP_BIN" artisan route:cache || die "route:cache ناموفق"
"$PHP_BIN" artisan view:cache || die "view:cache ناموفق"
"$PHP_BIN" artisan event:cache >/dev/null 2>&1 || true

# ---------- کرون ----------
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
echo "گام بعدی: Document Root دامنه را روی $APP_DIR/public بگذار، SSL را فعال کن و php artisan agency:create را بزن."

rm -f "$APP_DIR/first-install.sh"
