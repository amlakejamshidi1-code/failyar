#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# استقرار بستهٔ HTTPS روی هاست cPanel — یک‌بار اجرا
#
# چه می‌کند:
#   ۱. سه خط FORCE_HTTPS را به .env روی سرور اضافه می‌کند (اگر نبود).
#   ۲. فایل‌های تغییرکرده را از بستهٔ استیج روی اپ کپی می‌کند.
#   ۳. کش لاراول را بازمی‌سازد.
#
# اجرا (در ترمینال cPanel):
#   cd ~/failyar && bash ~/deploy-https.sh 2>&1 | tee ~/deploy-https.log
# ─────────────────────────────────────────────────────────────────────────────
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/failyar}"
STAGE_DIR="${STAGE_DIR:-$HOME/failyar-stage}"

say() { printf '\n▸ %s\n' "$*"; }
die() { printf '\n✗ %s\n' "$*" >&2; exit 1; }

[ -d "$APP_DIR" ] || die "پوشهٔ برنامه پیدا نشد: $APP_DIR"
[ -f "$APP_DIR/.env" ] || die ".env پیدا نشد در $APP_DIR"

PHP_BIN="$(command -v php || true)"
[ -n "$PHP_BIN" ] || die "php پیدا نشد"

say "۱/۳ — تنظیم FORCE_HTTPS در .env"
cp "$APP_DIR/.env" "$APP_DIR/.env.bak-$(date +%Y%m%d%H%M%S)"

if grep -q '^FORCE_HTTPS=' "$APP_DIR/.env"; then
  echo "  از قبل موجود است؛ دست نمی‌زنیم."
else
  {
    echo ''
    echo '# ریدایرکت HTTP به HTTPS و HSTS'
    echo 'FORCE_HTTPS=true'
    echo 'HSTS_MAX_AGE=31536000'
    echo 'HSTS_INCLUDE_SUBDOMAINS=true'
  } >> "$APP_DIR/.env"
  echo "  اضافه شد."
fi

say "۲/۳ — کپی فایل‌های تغییرکرده"
if [ -d "$STAGE_DIR" ]; then
  for rel in \
    public/.htaccess \
    bootstrap/app.php \
    config/app.php \
    app/Http/Middleware/ForceHttps.php
  do
    if [ -f "$STAGE_DIR/$rel" ]; then
      mkdir -p "$APP_DIR/$(dirname "$rel")"
      cp "$STAGE_DIR/$rel" "$APP_DIR/$rel"
      echo "  ✓ $rel"
    else
      echo "  ! در بسته نبود: $rel"
    fi
  done
else
  echo "  بستهٔ استیج نبود ($STAGE_DIR)؛ فقط .env تنظیم شد."
  echo "  فایل‌ها را دستی کپی کن یا بسته را آپلود کن."
fi

say "۳/۳ — بازسازی کش"
cd "$APP_DIR"
"$PHP_BIN" artisan config:clear  >/dev/null
"$PHP_BIN" artisan config:cache  >/dev/null
"$PHP_BIN" artisan route:cache   >/dev/null
"$PHP_BIN" artisan view:cache    >/dev/null
echo "  کش‌ها بازسازی شدند."

say "پایان — حالا از مرورگر تست کن"
cat <<'CHECK'
  curl -I http://failyar.ir/login     → باید 301 به https بدهد
  curl -I https://failyar.ir/login    → باید 200 و هدر Strict-Transport-Security داشته باشد
CHECK
