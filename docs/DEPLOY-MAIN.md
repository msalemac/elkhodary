<div dir="rtl">

# 🚀 نقل المشروع من dev للدومين الرئيسي (elkhodary.net)

> **إيه اللي هيحصل:** نسخة التطوير `dev.elkhodary.net` (الفرع `dev`) هتتنسخ زي ما هي — الكود والبيانات والصور والحسابات —
> للإنتاج `elkhodary.net` (الفرع `main` · المجلد `~/elkhodary` · قاعدة جديدة). نسخة dev بتفضل زي ما هي للتجربة بعد كده.
>
> **قواعد طول الطريق:**
> - 🔒 أي باسورد أو APP_KEY بيتكتب في الترمينال بس — ما يتبعتش في شات ولا يتحط في ملف.
> - ✋ لو أي أمر طلّع **✘** أو `Error` أو `SQLSTATE` — **وقّف** وابعت الناتج زي ما هو. مفيش خطوة هنا بتمسح حاجة من غير ما تقدر ترجعها.
> - التفاصيل الأطول لكل جزء في [`SETUP.md`](SETUP.md) (الأرقام بين القوسين).

**الترتيب:** ① تجهيز dev ← ② نسخ dev لـ main على GitHub ← ③ نسخة الإنتاج على السيرفر ← ④ نقل البيانات ← ⑤ الدومين ← ⑥ التشغيل والإطلاق ← ⑦ التحديثات بعد كده ← ⑧ لو حصلت مشكلة

---

## ① آخر تحديث على dev (قبل النسخ)

1. **طبّق كل ملفات الـ zip الباقية بالترتيب** (جدول [`SETUP.md §17`](SETUP.md)) وكل ملف بأوامره والـ push بتاعه.
2. **التأكد إن dev نضيف ومتطابق مع GitHub:**
   ```bash
   cd ~/elkhodary-dev
   git status                       # ✓ nothing to commit, working tree clean
   git fetch origin && git status   # ✓ Your branch is up to date with 'origin/dev'
   ```
3. **تحديث كامل لـ dev:**
   ```bash
   ~/bin/php artisan migrate --force
   ~/bin/php artisan shield:generate --all --panel=admin --option=permissions -n
   ~/bin/php artisan reports:sync
   ~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
   ~/bin/php artisan help:sync
   ~/bin/php artisan help:check                 # ✓ كل ⓘ في الكود ليه شرح
   ~/bin/php artisan optimize:clear
   ```
4. **جرّب على dev.elkhodary.net قبل ما تكمّل:** الرئيسية · قسم · صنف · اختار لعربيتك · العروض · تواصل — وفي اللوحة: دخول المدير · إضافة صنف · بيعة · تقرير · الإعدادات بتتحفظ.
5. **امسح أي بيانات تجربة مش عايزها في الإنتاج** (اللوحة ← الأصناف ← "امسح بيانات التدريب" · والبيانات التجريبية من النظام ← البيانات التجريبية) — لأن البيانات هتتنقل زي ما هي.

---

## ② نسخ dev لـ main على GitHub

الطريقة دي **ما بتمسحش حاجة**: لو `main` فيه حاجة مش موجودة في `dev` الأمر بيرفض ويقف.

```bash
cd ~/elkhodary-dev
git fetch origin
git branch -r                                   # فيه origin/main ؟
```

**لو `origin/main` موجود:**
```bash
git log --oneline -3 origin/main                 # شوف main عليه إيه دلوقتي
git push origin origin/main:refs/heads/main-backup-20261221      # نسخة احتياطية من main القديم
git merge-base --is-ancestor origin/main dev && echo "✓ ينفع يتنسخ" || echo "✘ main فيه حاجات مش في dev — وقّف وابعت الناتج"
```
- لو ✓:
  ```bash
  git push origin dev:main                       # من غير --force
  ```
- لو ✘: **ما تكمّلش** — ابعت ناتج الأوامر اللي فوق ونقرر سوا (ده معناه إن main فيه شغل قديم مختلف).

**لو `origin/main` مش موجود أصلًا:**
```bash
git push origin dev:main
```

**التأكد:**
```bash
git fetch origin
git rev-parse origin/dev origin/main             # ✓ الرقمين زي بعض
```

---

## ③ نسخة الإنتاج على السيرفر (أول مرة بس)

1. **قاعدة بيانات جديدة** — cPanel ← **MySQL Database Wizard**: القاعدة `elkhodary_master` + يوزر + **ALL PRIVILEGES**.
   بعدها من **phpMyAdmin** ← القاعدة ← SQL:
   ```sql
   ALTER DATABASE elkhodary_master CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   (SETUP §4 — لازم قبل أي استيراد، وإلا العربي يطلع `????`)
2. **مفتاح GitHub للإنتاج (قراءة بس)** — SETUP §5.1 (`github-elkhodary-prod`)، وبعدين:
   ```bash
   ssh -T git@github-elkhodary-prod            # ✓ Hi msalemac/elkhodary!
   ```
3. **سحب الكود والمكتبات:**
   ```bash
   cd ~
   git clone -b main git@github-elkhodary-prod:msalemac/elkhodary.git elkhodary
   cd ~/elkhodary
   export TMPDIR=$HOME/tmp
   ~/bin/php ~/bin/composer install --no-dev --optimize-autoloader --no-interaction
   ```
4. **انسخ APP_KEY بتاع dev** (عشان الحسابات والباسوردات و2FA ومفاتيح إنستجرام/تيك توك المتشفّرة تشتغل زي ما هي):
   ```bash
   grep ^APP_KEY ~/elkhodary-dev/.env           # 🔒 انسخه — ما تبعتهوش لحد
   ```
5. **ملف `.env` للإنتاج:**
   ```bash
   cd ~/elkhodary
   ~/bin/php artisan site:env
   ```
   هيسألك: العنوان ← `https://elkhodary.net` · القاعدة ← `elkhodary_master` واليوزر والباسورد 🔒 · **APP_KEY ← الصق اللي نسخته**.
   (بيظبط `APP_ENV=production` و`APP_DEBUG=false` لوحده)
   ```bash
   ~/bin/php artisan config:clear
   ```

---

## ④ نقل البيانات (القاعدة + الصور)

```bash
cd ~/elkhodary-dev
~/bin/php artisan site:export
# ✓ storage/app/exports/elkhodary-export-التاريخ.tar.gz

mkdir -p ~/elkhodary/storage/app/exports
cp ~/elkhodary-dev/storage/app/exports/elkhodary-export-*.tar.gz ~/elkhodary/storage/app/exports/

cd ~/elkhodary
ls storage/app/exports/                          # اسم الملف بالظبط
~/bin/php artisan site:import storage/app/exports/elkhodary-export-XXXX.tar.gz
```
`site:import` بيعمل: فحص السيرفر ← التأكد من بصمة كل ملف ← القاعدة ← الصور ← **تبديل `dev.elkhodary.net` بـ `elkhodary.net` في كل الإعدادات والقوايم والصفحات** ← `storage:link` و`migrate` والشروحات ← مقارنة عدد صفوف كل جدول ← بيطبعلك اللي فاضل.

---

## ⑤ الدومين

`elkhodary.net` هو الدومين الأساسي للحساب ← بيشاور على `public_html` (اللي فيه صفحة "قريبًا" دلوقتي):
```bash
cd ~
mv public_html public_html_old                  # صفحة "قريبًا" بتتحفظ هنا (للرجوع)
ln -s /home/elkhodary/elkhodary/public public_html
ls -la | grep public_html                       # ✓ public_html -> /home/elkhodary/elkhodary/public
```
بعدها:
- **SSL:** cPanel ← SSL/TLS Status ← Run AutoSSL ← ✓ للدومين و`www` (SETUP §8.2).
- **إجبار https ومن غير www:** السطور في SETUP §8.3 جوه `~/elkhodary/public/.htaccess` (للدومين الأساسي بس).
- **Cloudflare (لو شغّال):** SETUP §8.4.

---

## ⑥ التشغيل والإطلاق

1. **الـ cron** — cPanel ← Cron Jobs ← Add New (كل دقيقة `* * * * *`) — **سطر جديد للإنتاج** وسيب بتاع dev:
   ```bash
   cd $HOME/elkhodary && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
2. **الواجهة والكاش:**
   ```bash
   cd ~/elkhodary
   ~/bin/php artisan assets:build
   tail -f storage/logs/build-assets.log          # ✓ في الآخر ok (Ctrl+C للخروج)
   ~/bin/php artisan optimize
   ~/bin/php artisan filament:optimize
   ```
3. **الفحص:**
   ```bash
   ~/bin/php artisan app:launch-check
   ```
   وفي اللوحة: النظام ← الصيانة ← كله ✅ (الـ cron · الطابور · لينك الصور · **OPcache** · البيئة).
4. **جرّب `https://elkhodary.net`:** نفس قايمة ①-4 + الدخول بحسابك (نفس الباسورد و2FA).
5. **افتح الأرشفة لجوجل:** اللوحة ← السيو والتتبع ← الأرشفة (dev بيفضل مقفول دايمًا).
6. **امسح ملف التصدير من المكانين** (فيه البيانات كلها):
   ```bash
   rm ~/elkhodary-dev/storage/app/exports/elkhodary-export-*.tar.gz ~/elkhodary/storage/app/exports/elkhodary-export-*.tar.gz
   ```

---

## ⑦ التحديثات بعد الإطلاق

1. أي تعديل جديد بيتطبّق على **dev الأول** (zip ← أوامره ← تجربة ← `push origin dev`).
2. لما يبقى تمام، انقله لـ main:
   ```bash
   cd ~/elkhodary-dev && git fetch origin
   git merge-base --is-ancestor origin/main dev && git push origin dev:main || echo "✘ وقّف وابعت الناتج"
   ```
3. على الإنتاج:
   ```bash
   cd ~/elkhodary && ./deploy.sh
   ```
   `deploy.sh` بيعمل: pull ← composer ← migrate ← الكاش — **وأي أوامر زيادة مكتوبة في ملف الخطوة** (زي `shield:generate` · `RolesSeeder` · `reports:sync` · `help:sync`) **لازم تتشغّل على الإنتاج كمان** بعد deploy.sh.
4. **ما تعدّلش ملفات على الإنتاج بإيدك** — deploy.sh هيرفض يكمّل لو لقى تعديل.

---

## ⑧ لو حصلت مشكلة

| الموقف | الرجوع |
|---|---|
| الموقع الجديد فيه مشكلة بعد ⑤ | `cd ~ && rm public_html && mv public_html_old public_html` ← صفحة "قريبًا" ترجع فورًا |
| main اتنسخ غلط | الفرع `main-backup-20261221` على GitHub فيه main القديم |
| `site:import` رفض (القاعدة مش فاضية) | ده مقصود. `--force` لو متأكد (بياخد نسخة الأول) |
| "حدث خطأ أثناء تحميل الصفحة" في اللوحة | ModSecurity — SETUP §10.1 |
| العربي `????` | القاعدة مش utf8mb4 — ③-1 قبل الاستيراد |
| المدير مش شايف تقرير | `reports:sync` ثم `RolesSeeder` |
| أي حاجة تانية | ابعت ناتج الأمر زي ما هو ونقرر سوا |

</div>
