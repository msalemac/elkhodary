#!/usr/bin/env bash
# =============================================================================
#  💾 نسخة احتياطية يومية (STEP 21) — من غير PHP (exec/proc_open مقفولين على السيرفر، docs/05)
#  القاعدة: كل يوم · الصور والملفات (storage/app): يوم الجمعة · الاحتفاظ: 14 يوم.
#
#  التشغيل:   bash ~/elkhodary/scripts/backup-db.sh            (من أي مكان)
#  الـ cron:   15 3 * * *  bash /home/USER/elkhodary/scripts/backup-db.sh >> /home/USER/backups/backup.log 2>&1
#
#  🔒 بيانات الدخول للقاعدة في ملف لوحده انت اللي بتكتبه (ما بتتكتبش هنا ولا في Git):
#     ~/.elkhodary-backup.cnf   (صلاحيات 600)
#       [client]
#       user=اسم_مستخدم_القاعدة
#       password=الباسورد
#       default-character-set=utf8mb4
#  واسم القاعدة في ~/.elkhodary-backup.db (سطر واحد) — أو أول باراميتر للسكريبت.
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
NAME="$(basename "$APP_DIR")"                      # elkhodary أو elkhodary-dev
CNF="${BACKUP_CNF:-$HOME/.elkhodary-backup.cnf}"
DB="${1:-$(cat "$HOME/.elkhodary-backup.db" 2>/dev/null || true)}"
OUT="${BACKUP_DIR:-$HOME/backups/$NAME}"
KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
STAMP="$(date +%F_%H%M)"

[ -f "$CNF" ] || { echo "✘ $(date -Is) ملف الدخول مش موجود: $CNF"; exit 1; }
[ -n "$DB" ]  || { echo "✘ $(date -Is) اسم القاعدة مش معروف (~/.elkhodary-backup.db)"; exit 1; }
if [ "$(stat -c %a "$CNF")" != "600" ]; then chmod 600 "$CNF"; fi

mkdir -p "$OUT"
chmod 700 "$OUT"
umask 077

# القاعدة — --single-transaction: من غير ما الموقع يقف
mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --no-tablespaces "$DB" \
    | gzip -9 > "$OUT/db-$STAMP.sql.gz.part"
mv "$OUT/db-$STAMP.sql.gz.part" "$OUT/db-$STAMP.sql.gz"
echo "✔ $(date -Is) القاعدة ← $OUT/db-$STAMP.sql.gz ($(du -h "$OUT/db-$STAMP.sql.gz" | cut -f1))"

# الملفات يوم الجمعة (5) — أو لو مفيش ولا نسخة ملفات
if [ "$(date +%u)" = "5" ] || ! ls "$OUT"/files-*.tar.gz >/dev/null 2>&1; then
    tar -czf "$OUT/files-$STAMP.tar.gz.part" -C "$APP_DIR/storage" app \
        --exclude='app/backup-temp' --exclude='app/livewire-tmp' --exclude='app/build-assets.request'
    mv "$OUT/files-$STAMP.tar.gz.part" "$OUT/files-$STAMP.tar.gz"
    echo "✔ $(date -Is) الملفات ← $OUT/files-$STAMP.tar.gz ($(du -h "$OUT/files-$STAMP.tar.gz" | cut -f1))"
fi

# الاحتفاظ
find "$OUT" -maxdepth 1 -type f \( -name 'db-*.sql.gz' -o -name 'files-*.tar.gz' \) -mtime +"$KEEP_DAYS" -delete
find "$OUT" -maxdepth 1 -type f -name '*.part' -mmin +120 -delete
