# T-2 — الموقع على سيرفر جديد: `site:env` ثم `site:import`

## الترتيب على السيرفر الجديد
```bash
# 0) (قبل أي حاجة) server-check.php على الدومين الجديد — T-3
# 1) الكود
cd ~ && git clone -b dev git@github-elkhodary-prod:msalemac/elkhodary.git elkhodary && cd elkhodary
#    (مفتاح GitHub من اللوحة ← الصيانة ← مفتاح GitHub — docs/03 §20)
#    (نفس الـ commit اللي اتصدّر منه أو أحدث — الرقم مكتوب في ناتج site:export)
~/bin/php ~/bin/composer install --no-dev --optimize-autoloader
# 2) .env — الدومين وبيانات القاعدة (الباسورد مستخبي)
~/bin/php artisan site:env
~/bin/php artisan config:clear
# 3) ارفع ملف التصدير (File Manager) في storage/app/exports/ وبعدين:
~/bin/php artisan site:import storage/app/exports/elkhodary-export-….tar.gz
# 4) ملفات الواجهة (CSS/JS) — بعد سطر الـ cron (docs/05 #31)
~/bin/php artisan assets:build
```

## `site:env`
- بيسأل: عنوان الموقع · سيرفر القاعدة · البورت · اسم القاعدة · اليوزر · **الباسورد (مستخبي)**.
- وبعدين **`APP_KEY` القديم** (مستخبي): في النقل انسخه من `.env` بتاع السيرفر القديم — لازم نفس المفتاح (docs/05 §6.1). Enter فاضي = يسيب الحالي، أو مفتاح جديد لو موقع جديد خالص.
- بيجرّب الاتصال **قبل** ما يكتب — لو فشل ولا حاجة بتتكتب.
- بيكتب `.env` بصلاحية 600: `APP_URL` · `APP_ENV=production` · `APP_DEBUG=false` · `DB_*` · `APP_KEY`. باقي القيم ما بتتلمسش، والقديم بيتحفظ `.env.bak-…`.
- بيتأكد إن الباسورد هيتقري صح من `.env` (حتى لو فيه رموز زي `$` و`'` و`#`).

## `site:import <الملف>`
1. **فحص:** PHP 8.4+ · الإضافات · صلاحيات الكتابة · المساحة · الاتصال بالقاعدة.
2. **الملف:** بيفكّه ويتأكد من **بصمة كل ملف** — لو حاجة باظت في النقل بيقف.
3. **أمان:** لو القاعدة فيها جداول **بيرفض**. مع `--force`: بياخد نسخة منها الأول (`storage/app/exports/pre-import-….tar.gz`) وبعدين يكتب فوقها.
4. القاعدة ← الملفات (`storage/app/public` و`private`) ← **تبديل الدومين القديم بالجديد** في كل الخانات النصية (الإعدادات · القوايم · الصفحات · الرئيسية…) ← `storage:link` ← `migrate` ← `help:sync` ← مسح الكاش.
5. **مراجعة:** عدد صفوف كل جدول لازم يبقى زي الأصل.
6. بيطبع اللي فاضل يدوي: سطر الـ cron · ModSecurity · النسخ الاحتياطي · `chmod 600 .env` · SSL وCloudflare · `app:launch-check` · مسح ملف التصدير.

**الحسابات:** بتتنقل زي ما هي بباسورداتها. محتاج تغيّر باسورد؟ `site:admin` (W-3).
**اختبار:** `tests/Feature/SiteTransferTest.php` (تصدير ← تغيير ← استيراد = رجع زي ما كان + الدومين + الملف الضارب) — واتجرّب كمان نقل كامل لنسخة تانية بدومين مختلف (97 جدول، 3626 ملف، checksum الجداول متطابق، الصفحات والصور شغالة).
