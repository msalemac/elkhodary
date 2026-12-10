#!/usr/bin/env bash
# =============================================================================
#  نشر / تحديث نسخة من المشروع (الإنتاج أو التطوير)
#  من جذر النسخة:   ./deploy.sh
#  - بيرفض يكمّل لو فيه تعديلات في ملفات Git مش متعملها commit
#  - main: من غير حزم التطوير + كاش كامل · dev: كل الحزم ومن غير كاش
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")"

export TMPDIR="$HOME/tmp"
export COMPOSER_MAX_PARALLEL_HTTP=3          # حدود الترمينال على السيرفر (docs/05 #25)
PHP="$HOME/bin/php"                          # غلاف PHP 8.4 CLI (docs/03 §5.5)
COMPOSER="$PHP $HOME/bin/composer"           # Composer الخاص بالحساب (docs/03 §5.7)
BRANCH="$(git rev-parse --abbrev-ref HEAD)"

echo "▶ $(pwd) — فرع $BRANCH"

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo "✘ فيه تعديلات على ملفات Git مش متعملها commit — النشر وقف:"
    git status --short --untracked-files=no
    exit 1
fi

$PHP artisan down --retry=30 || true
trap '$PHP artisan up || true' EXIT

echo "▶ git pull"
git pull --ff-only

echo "▶ composer"
if [ "$BRANCH" = "main" ]; then
    $COMPOSER install --no-dev --optimize-autoloader --no-interaction
else
    $COMPOSER install --no-interaction
fi

if [ -f package-lock.json ]; then
    echo "▶ الواجهة (npm)"
    npm ci --no-audit --no-fund
    npm run build
fi

echo "▶ الجداول"
$PHP artisan migrate --force

echo "▶ الكاش"
$PHP artisan optimize:clear
if [ "$BRANCH" = "main" ]; then
    $PHP artisan optimize
    $PHP artisan filament:optimize || true
fi

$PHP artisan queue:restart || true

echo "✔ تم — $(git log --oneline -1)"
