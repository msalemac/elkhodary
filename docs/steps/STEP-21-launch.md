# STEP 21 — النقل للإنتاج والإطلاق 🚀

**في الـ zip:** `app:launch-check` (قائمة الإطلاق — بتفحص بس، ما بتغيّرش حاجة) · `catalog:purge-contacts` (مسح العملاء والاستفسارات التجريبية قبل النقل) · `scripts/backup-db.sh` (نسخة يومية للقاعدة وأسبوعية للملفات من غير PHP).

> 🔒 **قواعد اليوم ده:** كل باسورد بتكتبه انت بإيدك (File Manager أو لما الترمينال يسألك) — ما تبعتهولي · `.env` صلاحياته 600 · `main` بيتغيّر بـ PR انت بتوافق عليه بس · الإنتاج pull بس — مفيش تعديل كود في `~/elkhodary`.
> **نسخة التطوير `dev.elkhodary.net` تفضل بالباسورد (Basic Auth)** — هي اللي هنكمّل عليها بعد الإطلاق.

---

## أ) على التطوير — النهارده
```bash
cd ~/elkhodary-dev
php artisan optimize:clear
php artisan app:launch-check --dev      # المحتوى والأمان الأساسي (من غير شروط الإنتاج)
git add -A && git commit -m "STEP 21: launch check, purge contacts, backup script" && git push
```
صلّح أي ✘ ظهر (الـ ⚠ بتتراجع بس).

**جرّب سكريبت النسخ على التطوير:**
1. File Manager ← في الـ home اعمل ملف `.elkhodary-backup.cnf` واكتب فيه بيانات قاعدة **التطوير** بالشكل اللي في أول السكريبت ← Permissions: **600**.
2. واعمل ملف `.elkhodary-backup.db` فيه اسم قاعدة التطوير (سطر واحد).
```bash
bash ~/elkhodary-dev/scripts/backup-db.sh
ls -lh ~/backups/elkhodary-dev/
```
> لما الإنتاج يجهز، غيّر الملفين دول لبيانات قاعدة **الإنتاج** (السكريبت بيتشغّل من نسخة الإنتاج).

---

## ب) الدمج في main (انت بتوافق)
GitHub ← **Pull requests ← New** ← base: `main` ← compare: `dev` ← راجع ← **Create** ← **Merge**.

---

## ج) الإنتاج — أول مرة (`~/elkhodary`)
التفاصيل في الملف 03: §8 (المفتاح والـ clone) · §9 (.env) · §10 (أوامر التركيب) · §11 · §12 · §13 (الـ cron) · §18.

**1. الكود** (لو لسه ما اتعملش clone — المفتاح قراءة بس):
```bash
cd ~ && git clone -b main git@github-elkhodary-prod:msalemac/elkhodary.git elkhodary
```

**2. `.env`** — من File Manager انسخ `.env.example` لـ `.env` واكتب انت:
`APP_ENV=production` · `APP_DEBUG=false` · `APP_URL=https://elkhodary.net` · `APP_LOCALE=ar` · بيانات قاعدة **الإنتاج** · `SESSION_SECURE_COOKIE=true` · الإيميل · ثم:
```bash
cd ~/elkhodary && chmod 600 .env
```

**3. التركيب:**
```bash
cd ~/elkhodary
php artisan key:generate          # ⚠ مرة واحدة بس في عمر الإنتاج
./deploy.sh                       # composer + migrate + كاش (فرع main)
php artisan storage:link
chmod -R 775 storage bootstrap/cache
php artisan help:sync && php artisan texts:sync
```

**4. البيانات — اختار طريقة واحدة:**

**(1) بداية نضيفة** (الأصناف هتتدخل على الإنتاج):
```bash
cd ~/elkhodary
php artisan db:seed --force
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
php artisan db:seed --class="Modules\Content\Database\Seeders\HomeGridSeeder" --force
php artisan db:seed --class="Modules\Content\Database\Seeders\ContentSeeder" --force
php artisan db:seed --class="Modules\Catalog\Database\Seeders\CategorySeoSeeder" --force
php artisan app:create-developer
```

**(2) نقل التطوير** (لو دخّلت الأصناف الحقيقية على dev):
```bash
# على التطوير: شيل التجريبي والتجارب
cd ~/elkhodary-dev
php artisan demo:clear --yes
php artisan catalog:purge-contacts
mysqldump --default-character-set=utf8mb4 --single-transaction -u elkhodary_dev -p elkhodary_dev > ~/backups/to-prod-$(date +%F).sql
# على الإنتاج: استيراد + الصور
mysql --default-character-set=utf8mb4 -u elkhodary_Master -p elkhodary_master < ~/backups/to-prod-$(date +%F).sql
rsync -a ~/elkhodary-dev/storage/app/ ~/elkhodary/storage/app/
cd ~/elkhodary && php artisan migrate --force && php artisan optimize:clear && php artisan optimize
rm ~/backups/to-prod-$(date +%F).sql       # فيه بيانات العملاء والمستخدمين — ما يفضلش متساب
```
> الباسورد بيتطلب منك في الترمينال وما بيظهرش — اكتبه انت. المستخدمين بيتنقلوا بنفس باسوردات التطوير — غيّرها بعد الفتح.

**5. الـ cron** (cPanel ← Cron Jobs) — نفس أسطر التطوير (الملف 03 §13) لكن بمسار `elkhodary`، وزوّد:
```
15 3 * * *  bash /home/USER/elkhodary/scripts/backup-db.sh >> /home/USER/backups/backup.log 2>&1
```
(`USER` = اسم حساب cPanel.) وغيّر `.elkhodary-backup.cnf` و`.elkhodary-backup.db` لبيانات **الإنتاج**، وجرّب مرة يدوي:
```bash
bash ~/elkhodary/scripts/backup-db.sh && ls -lh ~/backups/elkhodary/
```

**6. الإعدادات من لوحة الإنتاج:** التواصل (الأرقام، الواتساب، العنوان، المواعيد، الخريطة) · المظهر (`#e31e24` / `#0d0e10` واللوجو) · السيو (العناوين + بيانات المحل والإحداثيات) · راجع الصفحات وانشرها · ⚠ **الأرشفة تفضل مقفولة لحد الخطوة 8**.

**7. قائمة الإطلاق:**
```bash
cd ~/elkhodary && php artisan app:launch-check
```
صلّح كل ✘. ✘ "الأرشفة مقفولة" عادي لحد الخطوة 8.

---

## د) يوم الفتح
**8. وجّه الدومين** (صفحة "قريبًا" بتتشال):
```bash
cd ~
cp -a public_html ~/backups/coming-soon/public_html-$(date +%F)
mv public_html public_html_old
ln -s /home/USER/elkhodary/public public_html
ls -la | grep public_html          # لازم: public_html -> /home/USER/elkhodary/public
```
- **HTTPS ومن غير www:** القاعدة في الملف 03 §12 (بشرط الدومين) — بتتعمل في `public/.htaccess` على **التطوير** ← commit ← PR ← `./deploy.sh` على الإنتاج.
- افتح `https://elkhodary.net` من الموبايل والكمبيوتر: الرئيسية · قسم · صنف · البحث · "اطلب نكلمك" (لازم يوصلك جرس في لوحة الإنتاج) · /contact · /payments.
- اللوحة: افتح **الأرشفة** (السيو والتتبع) ← بعدها:
```bash
cd ~/elkhodary && php artisan optimize:clear && php artisan optimize && php artisan app:launch-check
```

**9. بعد الفتح بيوم:** Google Search Console + sitemap (الخطوات في `docs/steps/STEP-20-seo-basics.md`) · `tail -n 80 storage/logs/laravel-$(date +%F).log` · `cat ~/backups/backup.log`.

**الرجوع لصفحة "قريبًا" لو حصلت مشكلة كبيرة:**
```bash
cd ~ && rm public_html && mv public_html_old public_html
```

---

## بعد الإطلاق (على `dev` زي ما احنا)
STEP 22 وبعده: "جنوط ركّبناها" · المرحلة 3 (المشتريات والمخزون) · المرحلة 5 (اختار لعربيتك) · باقي 6 و7. كل تحديث: dev ← PR ← `./deploy.sh`.
