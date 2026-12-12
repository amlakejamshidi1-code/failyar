#!/usr/bin/env bash
# ساخت بستهٔ استقرار فایلیار — بدون وابستگی، بدون دادهٔ محلی، بدون فایل‌های زائد.
# اجرا: bash 06_DEPLOY/build-package.sh
# خروجی: 06_DEPLOY/out/failyar-<تاریخ>.tar.gz
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SRC="$ROOT/laravel"
STAMP="$(date +%Y%m%d-%H%M)"
OUT="$ROOT/06_DEPLOY/out"
STAGE="$OUT/stage"

rm -rf "$STAGE"
mkdir -p "$STAGE"

# --- کپی تمیز ---
rsync -a --prune-empty-dirs \
  --exclude '.env' \
  --exclude '.env.*' \
  --exclude 'vendor/' \
  --exclude 'vendor.incomplete-*' \
  --exclude 'node_modules/' \
  --exclude 'database/*.sqlite' \
  --exclude 'database/*.sqlite-*' \
  --exclude 'storage/logs/*' \
  --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/sessions/*' \
  --exclude 'storage/framework/views/*' \
  --exclude 'storage/serve.log' \
  --exclude 'storage/serve.pid' \
  --exclude 'tests/' \
  --exclude 'phpunit.xml' \
  --exclude '.phpunit.result.cache' \
  --exclude '* (1)*' \
  --exclude '*(1).*' \
  --include 'storage/app/private/' \
  --exclude 'storage/app/private/*' \
  "$SRC/" "$STAGE/"

# نگه‌داشتن ساختار پوشه‌های لازم
mkdir -p "$STAGE/storage/app/private" \
         "$STAGE/storage/framework/cache/data" \
         "$STAGE/storage/framework/sessions" \
         "$STAGE/storage/framework/views" \
         "$STAGE/storage/logs" \
         "$STAGE/bootstrap/cache"
find "$STAGE/storage" "$STAGE/bootstrap/cache" -type d -exec touch {}/.gitkeep \;

# --- بررسی زائدها ---
JUNK=$(find "$STAGE" \( -name '*(1)*' -o -name '.env' -o -name '*.sqlite' \) -print)
if [ -n "$JUNK" ]; then
  echo "خطا: فایل زائد در بسته ماند:" >&2
  echo "$JUNK" >&2
  exit 1
fi

# اسکریپت نصب سرور در ریشهٔ بسته می‌رود و بعد از نصب خودش را حذف می‌کند
cp "$ROOT/06_DEPLOY/server/first-install.sh" "$STAGE/first-install.sh"
chmod +x "$STAGE/first-install.sh"

PKG="$OUT/failyar-$STAMP.tar.gz"
tar -czf "$PKG" -C "$STAGE" .
echo "بسته ساخته شد: $PKG"
echo "حجم: $(du -h "$PKG" | cut -f1)"
echo "تعداد فایل: $(find "$STAGE" -type f | wc -l)"
