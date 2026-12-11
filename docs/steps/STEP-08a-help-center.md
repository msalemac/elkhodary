# STEP 08a — مركز الشروحات ⓘ

## الملفات
- **جديد:** migration `help_entries` + `help_versions` · `HelpEntry` · `HelpVersion` · `Support/Help.php` · `SyncHelpCommand` (`help:sync`) · `HelpEntryResource` (+ النسخ السابقة) · views `help/modal` + `help/page-button` · `resources/views/components/help.blade.php` · ملفات المحتوى `Modules/{System,Content,Catalog}/help/ar.php`
- **تعديل:** `SystemServiceProvider` (الـ macro + زرار الصفحة + الأمر) · `resources/js/app.js` (ⓘ في الموقع) · ⓘ على خانات: الأقسام · الحالات · الخصائص · خصائص القسم · المستخدمين · المظهر · الصفحات · `ActivityLogResource`

## الأوامر
```bash
cd ~/elkhodary-dev
find Modules/System Modules/Catalog Modules/Content -name "*.php" ! -name "*.blade.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
php artisan migrate
php artisan help:sync
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan optimize:clear
php artisan assets:build
```

## الاختبار
1. **الكتالوج ← الأقسام**: فوق جنب "إضافة قسم" زرار **شرح الصفحة** ← بيفتح الشرح.
2. افتح **جنوط** ← "تحت قسم" و"الرابط" جنبهم ⓘ ← عدّي بالماوس (سطر) ← اضغط (مودال بالأمثلة).
3. تاب الخصائص ← تعديل ← "إجبارية" و"بتعمل نسخ" جنبهم ⓘ.
4. **الإعدادات ← الشروحات**: 48 شرح · عدّل واحد ← ارجع للصفحة وشوف التعديل · "النسخ السابقة" ← رجوع.
5. **الخصائص** ← PCD: ⓘ جنب النوع.
