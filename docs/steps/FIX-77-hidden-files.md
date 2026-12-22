# FIX-77 — منع الملفات المخفية والحساسة (موقع + GitHub)

**اللي حصل:** ملف النسخ الاحتياطي `.elkhodary-main-backup.cnf` (فيه باسورد القاعدة) اتعمل بالغلط جوه `public` (لأن `public_html` لينك لـ `~/elkhodary/public`)،
واترفع على GitHub مع `git add -A`، وكان ممكن يتحمّل من المتصفح. اكتشفه `scripts/check-docs.sh`.

**التصليح:**
- `public/.htaccess`: أي ملف أوله نقطة أو امتداده `cnf · sql · sql.gz · env · bak · backup · log · ini · sh` ← 403 (ممنوع). شهادات SSL (`.well-known`) شغالة عادي.
- `.gitignore`: `*.cnf · *.sql · *.sql.gz` وأي ملف مخفي في `public/` (ما عدا `.htaccess`) ما بيترفعش أبدًا.

**بعد ما يحصل تسريب:** غيّر باسورد القاعدة — النسخة القديمة لسه في تاريخ GitHub، وتغيير الباسورد بيخليها ملهاش قيمة.
