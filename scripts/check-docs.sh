#!/usr/bin/env bash
# =============================================================================
#  ✅ التأكد إن الوثائق وملفات المشروع كلها على GitHub (فرع main) ومطابقة للنسخة اللي على السيرفر
#  التشغيل:  cd ~/elkhodary && bash scripts/check-docs.sh
#  ما بيغيّرش أي حاجة — قراية بس (git fetch + مقارنة).
# =============================================================================
set -u
cd "$(dirname "$0")/.." || exit 1
BRANCH="${1:-main}"
OK=0; BAD=0
ok()  { echo "  ✔ $*"; OK=$((OK+1)); }
bad() { echo "  ✘ $*"; BAD=$((BAD+1)); }

DOCS=(
  "README.md|شرح المشروع بالكامل"
  "docs/SETUP.md|طريقة التركيب من الصفر"
  "docs/DEPLOY-MAIN.md|طريقة النقل للدومين الرئيسي"
  "docs/guides/CUSTOMER.md|دليل العميل (استخدام الموقع)"
  "docs/guides/STAFF.md|دليل الموظف"
  "docs/guides/MANAGER.md|دليل المدير"
  "docs/guides/DEVELOPER.md|دليل المطوّر (طريقة العمل)"
  "docs/elkhodary-guide-manager.pdf|الدليل المصوّر للمدير (PDF)"
  "docs/elkhodary-guide-developer.pdf|الدليل المصوّر للمطوّر (PDF)"
)

echo "⏳ بجيب آخر نسخة من GitHub…"
if ! git fetch origin --quiet; then echo "✘ مش قادر أوصل لـ GitHub (git fetch)"; exit 1; fi
REMOTE="origin/$BRANCH"
git rev-parse --verify --quiet "$REMOTE" >/dev/null || { echo "✘ الفرع $REMOTE مش موجود على GitHub"; exit 1; }

echo; echo "① الوثائق وملفات PDF (هنا ← وعلى GitHub $REMOTE)"
for row in "${DOCS[@]}"; do
  f="${row%%|*}"; label="${row#*|}"
  if [ ! -s "$f" ]; then bad "$label — $f مش موجود هنا"; continue; fi
  size=$(du -h "$f" | cut -f1)
  if ! git cat-file -e "$REMOTE:$f" 2>/dev/null; then bad "$label — $f موجود هنا ($size) بس مش على GitHub"; continue; fi
  if git diff --quiet "$REMOTE" -- "$f"; then ok "$label — $f ($size)"; else bad "$label — $f مختلف عن اللي على GitHub"; fi
done
here=$(ls docs/steps/*.md 2>/dev/null | wc -l)
there=$(git ls-tree --name-only "$REMOTE" docs/steps/ 2>/dev/null | grep -c '\.md$')
[ "$here" -gt 0 ] && [ "$here" -eq "$there" ] && ok "سجل الخطوات docs/steps — $here ملف" || bad "سجل الخطوات: هنا $here · على GitHub $there"

echo; echo "② ملفات المشروع كلها"
cur=$(git rev-parse --abbrev-ref HEAD)
[ "$cur" = "$BRANCH" ] && ok "الفرع الحالي $cur" || echo "  ⚠ الفرع الحالي $cur (المقارنة مع $REMOTE)"
dirty=$(git status --porcelain | wc -l)
[ "$dirty" -eq 0 ] && ok "مفيش تعديلات مش متسجّلة" || { bad "$dirty ملف متعدّل أو جديد ومش متسجّل:"; git status --porcelain | head -10 | sed 's/^/      /'; }
if git diff --quiet "$REMOTE"; then ok "كل ملفات المشروع هنا = $REMOTE ($(git rev-parse --short "$REMOTE"))"
else bad "فيه فرق بين هنا و$REMOTE:"; git diff --stat "$REMOTE" | tail -5 | sed 's/^/      /'; fi
ahead=$(git rev-list --count "$REMOTE"..HEAD); behind=$(git rev-list --count HEAD.."$REMOTE")
[ "$ahead" -eq 0 ] && [ "$behind" -eq 0 ] && ok "متطابق مع GitHub (مفيش commits ناقصة أو زيادة)" || bad "قدّام GitHub بـ $ahead · ورا GitHub بـ $behind commit"
if git rev-parse --verify --quiet origin/dev >/dev/null; then
  if [ "$(git rev-parse origin/dev)" = "$(git rev-parse "$REMOTE")" ]; then ok "dev = main على GitHub"
  elif git merge-base --is-ancestor origin/dev "$REMOTE"; then ok "main فيه كل اللي في dev (وزيادة)"
  else echo "  ⚠ dev فيه $(git rev-list --count "$REMOTE"..origin/dev) commit مش في main (لسه ما اتنقلوش)"; fi
fi
echo "  ℹ عدد الملفات على GitHub: $(git ls-tree -r --name-only "$REMOTE" | wc -l)"

echo; echo "③ الأمان (حاجات ما ينفعش تبقى على GitHub)"
leak=$(git ls-tree -r --name-only "$REMOTE" | grep -E '(^|/)\.env$|\.env\.(prod|production|backup)|\.cnf$|elkhodary-export-.*\.tar\.gz|\.sql(\.gz)?$' || true)
[ -z "$leak" ] && ok "مفيش .env ولا باسوردات ولا ملفات تصدير/قواعد" || { bad "ملفات حساسة على GitHub:"; echo "$leak" | sed 's/^/      /'; }

echo; if [ "$BAD" -eq 0 ]; then echo "✅ كله تمام — $OK فحص"; else echo "✘ $BAD مشكلة · ✔ $OK سليم"; fi
[ "$BAD" -eq 0 ]
