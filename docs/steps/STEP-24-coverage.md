# STEP 24 — تقرير تغطية عربيات مصر + الفحص الأسبوعي (01 §9.8 #5 و#6، 02 §28)

- **جدول** `fitment_watch` + `FitmentWatchSeeder` (حوالي 57 موديل مشهور في مصر بسنينه — نقطة بداية).
- **الشاشة:** اختار لعربيتك ← **تغطية عربيات مصر**: ✅ كامل / 🟡 ناقص (مقاس كاوتش · سن صواميل · PCD/سنتر) / ❌ مش موجود · "العربيات" بيفتح السطور المطابقة وكل سطر بيودّي للتعديل · القائمة بتتعدّل · رقم "موديل ناقص" في لوحة البداية.
- **الفحص الأسبوعي:** `fitment:check-update` كل أحد 4:00 من `schedule:run` (السطر الموجود) ← لو فيه إصدار جديد: شارة 🔄 على "بيانات العربيات" + جرس. التحديث نفسه يدوي بالملخص.
- **ملحوظة:** الكود اللي بيعرض ⓘ للعميل اتراجع — بيستخبى فعلًا لو مفيش شرح.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan db:seed --class="Modules\Catalog\Database\Seeders\FitmentWatchSeeder"
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
php artisan fitment:check-update
php artisan schedule:list
```
