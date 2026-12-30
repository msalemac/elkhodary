<div dir="rtl">

# 🚀 نقل المشروع من dev للدومين الرئيسي (elkhodary.net)

> **الملف ده مكتوب من النقل الفعلي اللي اتعمل يوم 21–22 ديسمبر 2026** — بالأوامر اللي اشتغلت، والمشاكل اللي ظهرت وحلولها.
>
> **النتيجة:** `dev.elkhodary.net` (الفرع `dev` · `~/elkhodary-dev` · قاعدة `elkhodary_dev`) اتنسخ بالكامل — الكود والبيانات والصور والحسابات —
> لـ `elkhodary.net` (الفرع `main` · `~/elkhodary` · قاعدة `elkhodary_main`).
>
> **قواعد طول الطريق:**
> - 🔒 أي باسورد أو APP_KEY بيتكتب في الترمينال أو في ملف على السيرفر بس — ما يتبعتش في شات ولا يتصوّر.
> - ✋ أي أمر يطلّع **✘** أو `Error` أو `SQLSTATE` ← **وقّف** وابعت الناتج زي ما هو.
> - كل الأوامر بـ `~/bin/php` (مش `php`).

**الترتيب:** ① تجهيز dev ← ② نسخ dev لـ main على GitHub ← ③ نسخة الإنتاج ← ④ نقل البيانات ← ⑤ الدومين ← ⑥ التشغيل ← ⑦ قبل الافتتاح ← ⑧ التحديثات بعد كده ← ⑨ أرشفة dev (اختياري) ← ⑩ لو حصلت مشكلة

---

## ① آخر تحديث على dev

1. **كل ملفات الـ zip متطبّقة** بالترتيب (جدول [`SETUP.md §17`](SETUP.md)) — كل ملف بأوامره والـ push بتاعه.
2. **dev نضيف ومتطابق مع GitHub:**
   ```bash
   cd ~/elkhodary-dev
   git status                       # ✓ nothing to commit, working tree clean
   git fetch origin && git status   # ✓ Your branch is up to date with 'origin/dev'
   ```
   > ⚠️ **حصل:** `git status` كان بيقول `modified: storage/framework/scheduler-heartbeat` على طول — ملف الـ cron بيكتب فيه كل دقيقة وكان متسجّل في git بالغلط، فمنع التحويل بين الفروع.
   > **اتصلّح في FIX-72** (الملف بقى متجاهَل). لو ظهر تاني:
   > ```bash
   > git rm --cached storage/framework/scheduler-heartbeat && echo "scheduler-heartbeat" >> storage/framework/.gitignore
   > git add storage/framework/.gitignore && git commit -m "untrack heartbeat" && git push origin dev
   > ```
3. **تحديث كامل:**
   ```bash
   ~/bin/php artisan migrate --force
   ~/bin/php artisan shield:generate --all --panel=admin --option=permissions -n
   ~/bin/php artisan reports:sync
   ~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
   ~/bin/php artisan help:sync
   ~/bin/php artisan help:check                 # ✓ كل ⓘ في الكود ليه شرح
   ~/bin/php artisan optimize:clear
   ```
4. **جرّب على dev.elkhodary.net:** الرئيسية · قسم · صنف · اختار لعربيتك · العروض · تواصل — وفي اللوحة: دخول المدير · إضافة صنف · بيعة · تقرير · حفظ إعداد.

---

## ② نسخ dev لـ main على GitHub

الطريقة دي **ما بتمسحش حاجة** — لو main فيه حاجة مش في dev بترفض وتقف.

> ⚠️ **ما تستخدمش** `git checkout main && git merge dev` — ده أمر قديم، ووقع بسبب ملف الـ heartbeat فوق.

```bash
cd ~/elkhodary-dev
git fetch origin
git branch -r                                     # فيه origin/main ؟
```
**لو `origin/main` موجود:**
```bash
git log --oneline -3 origin/main
git push origin origin/main:refs/heads/main-backup-20261221      # نسخة احتياطية من main القديم
git merge-base --is-ancestor origin/main dev && echo "✓ ينفع يتنسخ" || echo "✘ وقّف"
git push origin dev:main                           # بس لو طلع ✓ — ومن غير --force
```
**لو مش موجود:** `git push origin dev:main`

**التأكد:**
```bash
git fetch origin && git rev-parse origin/dev origin/main     # ✓ الرقمين زي بعض
```

---

## ③ نسخة الإنتاج على السيرفر (أول مرة بس)

### ③-1 قاعدة بيانات جديدة
cPanel ← **MySQL Database Wizard**: القاعدة `elkhodary_main` + يوزر `elkhodary_main` + **ALL PRIVILEGES**.
بعدها **phpMyAdmin** ← `elkhodary_main` ← **SQL**:
```sql
ALTER DATABASE elkhodary_main CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
لازم تكون **فاضية** (No tables) — الاستيراد بيرفض قاعدة فيها بيانات.

### ③-2 سحب الكود
```bash
ls -d ~/elkhodary 2>/dev/null && echo "✘ موجود — وقّف" || echo "✓ مفيش فولدر"
ssh -T git@github-elkhodary 2>&1 | head -1          # ✓ Hi msalemac/elkhodary!
cd ~
git clone -b main git@github-elkhodary:msalemac/elkhodary.git elkhodary
cd ~/elkhodary
mkdir -p $HOME/tmp && export TMPDIR=$HOME/tmp
~/bin/php ~/bin/composer install --no-dev --optimize-autoloader --no-interaction
```
> اتسحب بنفس مفتاح dev (`github-elkhodary`). مفتاح قراية بس خاص بالإنتاج اختياري بعدين — SETUP §5.1.

### ③-3 ملف `.env`
```bash
grep ^APP_KEY ~/elkhodary-dev/.env               # 🔒 انسخ اللي بعد = (أوله base64:) — ما تبعتهوش لحد
cd ~/elkhodary && ~/bin/php artisan site:env
```
| السؤال | الإجابة |
|---|---|
| عنوان الموقع | `https://elkhodary.net` |
| سيرفر القاعدة · البورت | Enter · Enter |
| اسم القاعدة · اليوزر | `elkhodary_main` · `elkhodary_main` |
| الباسورد 🔒 | باسورد القاعدة (مش بيظهر وانت بتكتب) |
| APP_KEY 🔒 | اللي نسخته — **نفس مفتاح dev** عشان الباسوردات و2FA والمفاتيح المتشفّرة تشتغل |

بيظبط `APP_ENV=production` و`APP_DEBUG=false` لوحده. وبعدين:
```bash
~/bin/php artisan config:clear
chmod 600 .env
```

---

## ④ نقل البيانات والصور

```bash
cd ~/elkhodary-dev && ~/bin/php artisan site:export
mkdir -p ~/elkhodary/storage/app/exports
cp ~/elkhodary-dev/storage/app/exports/elkhodary-export-*.tar.gz ~/elkhodary/storage/app/exports/
cd ~/elkhodary && ls storage/app/exports/
~/bin/php artisan site:import storage/app/exports/elkhodary-export-XXXX.tar.gz
```
> ⚠️ **حصل:** لما سأل **"أكمّل؟ (yes/no) [yes]"** وكتبت `yes` قال "اتلغى" — الترمينال بعت حرف مخفي مع الكلمة.
> **الحل:** اضغط **Enter بس** (الافتراضي yes) — أو ضيف `--no-interaction` للأمر.

**النتيجة المتوقعة (اللي حصلت):** ✔ الفحص · ✔ الملف سليم (99 جدول · 17,095 صف · 81 ملف) · ③ ✔ 358 أمر · ④ ✔ 81 ملف ·
⑤ ✔ 11 خانة اتغيّر فيها الدومين + لينك الصور + migrate · ⑥ ✔ كل الجداول بنفس العدد أو أكتر.

---

## ⑤ الدومين

`elkhodary.net` هو **الدومين الأساسي** للحساب ← فولدره ثابت على `public_html` ومينفعش يتغيّر من cPanel (الدومينات الفرعية بس اللي بيتغيّر فولدرها).
الحل: `public_html` يبقى **لينك** لفولدر الإنتاج:
```bash
cd ~
mv public_html public_html_old                    # صفحة "قريبًا" القديمة (اتمسحت بعد الإطلاق)
ln -s /home/elkhodary/elkhodary/public public_html
ls -la | grep public_html                         # ✓ public_html -> /home/elkhodary/elkhodary/public
```
> ⚠️ `public_html` دلوقتي **لينك** — أي حاجة تمسحها جواه من File Manager بتتمسح من المشروع الحقيقي (`~/elkhodary/public`).

بعدها:
- **SSL:** cPanel ← SSL/TLS Status ← ✓ أخضر للدومين و`www` (لو لأ: Run AutoSSL).
- **إجبار https:** cPanel ← **Domains** ← مفتاح **Force HTTPS Redirect** قدام `elkhodary.net` ← On.

---

## ⑥ التشغيل

1. **cron الإنتاج** — cPanel ← Cron Jobs ← التوقيت `* * * * *`:
   ```bash
   cd $HOME/elkhodary && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
2. **الواجهة والكاش** (استنى دقيقتين بعد الـ cron):
   ```bash
   cd ~/elkhodary
   ~/bin/php artisan assets:build
   tail -3 storage/logs/build-assets.log          # ✓ ok
   ~/bin/php artisan optimize                      # ✓ كل السطور DONE (لو views وقع: FIX-71)
   ~/bin/php artisan filament:optimize
   ```
3. **الإيميل:** إعدادات SMTP في `.env` بس (اللوحة بتغيّر اسم المرسل والرد عليه). لو dev كان `MAIL_MAILER=smtp`:
   ```bash
   sed -i '/^MAIL_/d' ~/elkhodary/.env && grep '^MAIL_' ~/elkhodary-dev/.env >> ~/elkhodary/.env
   ```
4. **الكوكيز الآمنة:**
   ```bash
   grep -q '^SESSION_SECURE_COOKIE' ~/elkhodary/.env || echo 'SESSION_SECURE_COOKIE=true' >> ~/elkhodary/.env
   ~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
   ```
5. **النسخ الاحتياطي اليومي:**
   - ملف الدخول **في الـ home** (`/home/elkhodary/`) — **مش جوه** `~/elkhodary`:
     ```bash
     nano ~/.elkhodary-main-backup.cnf
     ```
     ```
     [client]
     user=elkhodary_main
     password=باسورد_القاعدة
     default-character-set=utf8mb4
     ```
     ```bash
     chmod 600 ~/.elkhodary-main-backup.cnf
     BACKUP_CNF=$HOME/.elkhodary-main-backup.cnf bash ~/elkhodary/scripts/backup-db.sh elkhodary_main
     ```
     ✓ سطرين: **✔ القاعدة ←** و **✔ الملفات ←** (في `~/backups/elkhodary/`).
     > ⚠️ **حصل:** "ملف الدخول مش موجود" ← الملف اتعمل من File Manager جوه فولدر المشروع. الحل: `mv ~/elkhodary/.elkhodary-main-backup.cnf ~/`
     > ⚠️ **وحصل:** نسخ الصور وقع بـ `tar: ... --exclude has no effect` ← **اتصلّح في FIX-74**.
   - **cron النسخ** — التوقيت `15 3 * * *`:
     ```bash
     BACKUP_CNF=$HOME/.elkhodary-main-backup.cnf bash $HOME/elkhodary/scripts/backup-db.sh elkhodary_main >> $HOME/backups/backup.log 2>&1
     ```

---

## ⑦ قبل الافتتاح

1. **البيانات التجريبية:** اللوحة ← النظام ← البيانات التجريبية (شوف إيه اللي متعلّم تجريبي) ثم:
   ```bash
   cd ~/elkhodary && ~/bin/php artisan demo:clear --yes
   ```
   > ⚠️ **حصل:** وقع بـ `sale_lines_variant_id_foreign` — بيع تجربة على صنف تجريبي منع مسحه. **اتصلّح في FIX-73** (بيشيل سطور البيع/الشراء التجريبية الأول، والحقيقي ما بيتلمسش).
2. **الفحص:**
   ```bash
   ~/bin/php artisan app:launch-check
   ```
   المطلوب: **مفيش ✘**. التنبيهات ⚠ اللي بتفضل طبيعية لحد ما تكمّل المحتوى: عدد الأصناف · لينك الخريطة (الإعدادات ← التواصل) · كود تحقق جوجل (السيو — بعد الافتتاح).
3. **الأرشفة:** لو الأصناف الحقيقية لسه ما اتضافتش، **اقفلها مؤقتًا** (اللوحة ← السيو والتتبع) وافتحها بعد ما تضيف 10 أصناف على الأقل.
4. **امسح ملفات التصدير** (فيها كل البيانات):
   ```bash
   rm -f ~/elkhodary-dev/storage/app/exports/elkhodary-export-*.tar.gz ~/elkhodary/storage/app/exports/elkhodary-export-*.tar.gz
   ```
5. **اتأكد إن الوثائق والكود على GitHub:** `cd ~/elkhodary && bash scripts/check-docs.sh`

---

## ⑧ التحديثات بعد الإطلاق

**لو dev موجود (المفضّل):**
```bash
cd ~/elkhodary-dev && unzip -o X-files.zip
# أوامر الخطوة من docs/steps/X.md
git add -A && git commit -m "X" && git push origin dev
git fetch origin && git merge-base --is-ancestor origin/main dev && git push origin dev:main || echo "✘ وقّف"
cd ~/elkhodary && ./deploy.sh
# + أي أوامر زيادة في ملف الخطوة (help:sync · shield · RolesSeeder · reports:sync) — deploy.sh بيعمل migrate والكاش بس
```

**لو dev اتأرشف (⑨):**
```bash
BACKUP_CNF=$HOME/.elkhodary-main-backup.cnf bash ~/elkhodary/scripts/backup-db.sh elkhodary_main    # نسخة الأول دايمًا
cd ~/elkhodary && unzip -o X-files.zip
# أوامر الخطوة
git add -A && git commit -m "X" && git push origin main
```
> ما تعدّلش ملفات على الإنتاج بإيدك — `deploy.sh` بيرفض يكمّل لو لقى تعديل مش متسجّل.

**بعد أي zip (من غير deploy.sh) — بالترتيب:**
1. `unzip -o X-files.zip && rm X-files.zip`
2. `~/bin/php artisan migrate --force` — **دايمًا** لو الـ zip فيه `database/settings` أو `migrations` (ملف ناقص = حفظ الإعدادات بيترفض، FIX-133).
3. `grep -c "X" <ملف من الـ zip>` — اتأكد إن التعديل وصل.
4. `~/bin/php artisan optimize:clear && ~/bin/php artisan optimize`
5. شاشة جديدة في اللوحة؟ الصيانة ← **تحديث الصلاحيات**.
6. `git add <الملفات> && git commit -m "X" && git push`

**المراقبة والنسخ (FIX-123/124):** نسخة يومية 3:15 على السيرفر + رفع Google Drive 04:00 (النظام ← النسخ الاحتياطي) · UptimeRobot على رابط المراقبة كل 5 دقايق · أي مشكلة: افتح رابط المراقبة ← البند اللي جنبه ❌.

---

## ⑨ أرشفة dev ومسحه (اختياري)

dev كان مكان التجربة. لو مسحته، التحديثات هتتطبّق على الإنتاج مباشرة — فخد نسخة كاملة الأول، وتقدر ترجّعه في دقايق (SETUP §15).
```bash
# 1) نسخة كاملة
cd ~/elkhodary-dev && ~/bin/php artisan site:export
mkdir -p ~/backups/dev-archive
mv storage/app/exports/elkhodary-export-*.tar.gz ~/backups/dev-archive/
cp .env ~/backups/dev-archive/dev.env
tar -czf ~/backups/dev-archive/elkhodary-dev-code-$(date +%Y%m%d).tar.gz --exclude=vendor --exclude=node_modules -C ~ elkhodary-dev
chmod 600 ~/backups/dev-archive/*
ls -lh ~/backups/dev-archive/                    # ✓ 3 ملفات
```
2) cPanel ← **Cron Jobs**: امسح سطر `cd $HOME/elkhodary-dev` بس.
3) cPanel ← **Domains**: امسح `dev.elkhodary.net`.
4) امسح الفولدر:
```bash
rm -rf ~/elkhodary-dev && ls ~ | grep elkhodary      # ✓ elkhodary بس
```
5) القواعد: `elkhodary_dev` سيبها أسبوع ثم امسحها (نسختها جوه ملف التصدير) · `elkhodary_master` مش مستخدمة.

---

## ⑩ لو حصلت مشكلة

| الموقف | الحل |
|---|---|
| الموقع فيه مشكلة وعايز تقفله مؤقتًا | `cd ~/elkhodary && ~/bin/php artisan down` · ترجّعه: `~/bin/php artisan up` |
| main اتنسخ غلط | الفرع `main-backup-20261221` على GitHub فيه main القديم |
| `site:import` قال "اتلغى" | اضغط Enter بس بدل yes · أو `--no-interaction` |
| `site:import` رفض (القاعدة فيها بيانات) | مقصود. `--force` لو متأكد (بياخد نسخة الأول) |
| `optimize` وقع عند views | FIX-71 |
| `demo:clear` وقع بـ foreign key | FIX-73 |
| النسخ الاحتياطي: "ملف الدخول مش موجود" | الملف لازم يبقى في `/home/elkhodary/` نفسه |
| النسخ الاحتياطي: tar --exclude | FIX-74 |
| "حدث خطأ أثناء تحميل الصفحة" في اللوحة | ModSecurity — SETUP §10.1 |
| العربي `????` | القاعدة مش utf8mb4 — ③-1 قبل الاستيراد |
| المدير مش شايف تقرير | `reports:sync` ثم `RolesSeeder` |
| أي حاجة تانية | ابعت ناتج الأمر زي ما هو |

</div>
