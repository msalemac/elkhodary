# STEP 23 — بيانات العربيات + استيراد ANKUSI (المرحلة 5 — 01 §9.8، 02 §28)

- **الجداول:** `car_makes` (الاسم + العربي + مشهورة في مصر) · `cars` (موديل × سنين × فئة: PCD · السنتر · الجنط الأصلي · الأوفست · الأقطار المسموحة · الكاوتش الأصلي · سن وشكل الصواميل · TPMS · المصدر · 🔒).
- **الاستيراد:** `Support/Fitment/Ankusi` — تنزيل CSV (من غير exec/proc_open) · ملخص قبل التنفيذ · نسخة JSON من الجدول قبل أي تحديث (آخر 5 في `storage/app/fitment/backups`) · المقفول 🔒 عمره ما بيتلمس · مفيش مسح.
- **الأوامر:** `fitment:import-ankusi` (`--dry-run` · `--file=` · `--fresh` · `--yes`) · `fitment:restore` (`--list`).
- **اللوحة:** مجموعة جديدة **اختار لعربيتك**: بيانات العربيات (فلاتر: الماركة · المصدر · مقفول · مشهورة في مصر · ناقص كاوتش · ناقص سن صواميل · ناقص PCD/سنتر · له فئات · زرار 🔄 بالملخص) · الماركات (الاسم العربي · مشهورة · ظاهرة). أي حفظ يدوي ← 🔒.
- **الإعدادات ← اختار لعربيتك:** مصدر البيانات · سطر المصدر (CC BY 4.0) · آخر تحديث.
- **جاي:** STEP 24 تقرير تغطية عربيات مصر + فحص أسبوعي للتحديث بإشعار · STEP 25 المحرك وصفحة `/fitment` وبوكس الرئيسية · STEP 26 "هيركب على عربيتي؟" + مستشار المقاسات.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
php artisan fitment:import-ankusi --dry-run
php artisan fitment:import-ankusi
```
لو السيرفر ما قدرش ينزّل الملف: نزّله من https://ankusiwheels.com/wheel-fitment-dataset/ وارفعه في `~/ankusi.csv` ثم `php artisan fitment:import-ankusi --file=$HOME/ankusi.csv`
