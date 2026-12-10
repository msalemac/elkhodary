#!/usr/bin/env bash
# =============================================================================
#  بناء الواجهة (npm install + vite build)
#
#  ⚠ ما يتشغّلش من الترمينال على السيرفر ده: Shell Fork Bomb Protection بيحدّد
#    الذاكرة بـ ~195MB، وnpm بيقع (docs/05 #25 و#31).
#    بيتشغّل من الـ scheduler (cron، ومفيش عليه الحدود دي) لما يلاقي ملف الطلب:
#
#      php artisan assets:build            ← بيعمل الطلب، والبناء بيبدأ خلال دقيقة
#      tail -f storage/logs/build-assets.log
#
#  النتيجة: storage/app/build-assets.status  (ok|fail|التاريخ|كود الخروج)
#  وبتظهر في لوحة التحكم ← حالة النظام ← كارت "الواجهة".
# =============================================================================
set -uo pipefail
cd "$(dirname "$0")/.."

REQ="storage/app/build-assets.request"
LOG="storage/logs/build-assets.log"
STATUS="storage/app/build-assets.status"

rm -f "$REQ"                      # الطلب بيتمسح الأول: لو البناء فشل ما يتكررش كل دقيقة
export TMPDIR="$HOME/tmp"
mkdir -p "$TMPDIR" storage/logs

# أحدث Node موجود (cPanel بيحط الإصدارات في /opt/cpanel/ea-nodejsNN)
NODE_DIR=""
for d in /opt/cpanel/ea-nodejs24/bin /opt/cpanel/ea-nodejs22/bin /opt/cpanel/ea-nodejs20/bin /usr/local/bin /usr/bin; do
    if [ -x "$d/node" ] && [ -x "$d/npm" ]; then NODE_DIR="$d"; break; fi
done

(
    echo "=== $(date '+%Y-%m-%d %H:%M:%S') — بناء الواجهة ==="
    if [ -z "$NODE_DIR" ]; then
        echo "✘ Node/npm مش موجود على السيرفر"
        exit 127
    fi
    export PATH="$NODE_DIR:$PATH"
    export NODE_OPTIONS="--max-old-space-size=1024"
    echo "node $(node -v) · npm $(npm -v) · $NODE_DIR"

    if [ -f package-lock.json ]; then
        echo "▶ npm ci"
        npm ci --no-audit --no-fund
    else
        echo "▶ npm install (أول مرة — هيعمل package-lock.json ولازم يترفع في Git)"
        rm -rf node_modules          # بقايا أي تثبيت وقع في النص
        npm install --no-audit --no-fund
    fi || exit 2

    echo "▶ npm run build"
    npm run build || exit 3

    echo "✔ تم — $(ls public/build 2>/dev/null | tr '\n' ' ')"
) > "$LOG" 2>&1
rc=$?

if [ $rc -eq 0 ]; then state=ok; else state=fail; fi
echo "$state|$(date -Iseconds)|$rc" > "$STATUS"
exit $rc
