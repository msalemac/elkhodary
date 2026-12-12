# STEP 21b-1 — مطابقة الملف 01 (الموقع)

- **إعدادات جديدة** `StoreSettings` (group `store`) + شاشة **المظهر ← الموقع والتطبيق** (`ManageStore`).
- **ملحوظة الشرح** تحت الهيدر + "فهمت" (01 §13، §22).
- **شريط الموبايل** تحت (01 §25.1) — رجع بعد ما اتشال في STEP 14: من قائمة جديدة "شريط الموبايل" (لحد 5) أو الافتراضي (الرئيسية · المعرض · واتساب · اتصل · المزيد) · زرار واتساب العايم بيستخبى على الموبايل.
- **⭐ قيّمنا على جوجل** في الفوتر (لينك 01 §1 افتراضي).
- **الطقم المباع** (01 §13): يفضل برابطه + "اتباع" + "عايز زيه؟" + "بلّغني بطقم زيه" (بخصائص الفلتر بتاعته) — أو 404 من الإعدادات.
- **"اطلب مكالمة" + الميعاد** (01 §15): عمود `inquiries.preferred_time` · بيظهر في الاستفسارات والجرس.
- **JS التطبيق** (التسجيل ورسالة التسطيب) جاهز — بيشتغل لما STEP 21b-2 يضيف الـ manifest.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
```
