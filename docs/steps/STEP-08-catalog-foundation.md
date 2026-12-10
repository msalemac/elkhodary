# STEP 08 — موديول الكتالوج: الأقسام · الحالات · الماركات · الخصائص · أماكن التخزين

## الملفات
- **جديد:** `Modules/Catalog/**` — module.json · composer.json · Provider · migration (8 جداول) · 6 موديلات · `CatalogSeeder` · 5 Resources + تابين (الخصائص · الحالات) في تعديل القسم
- **تعديل:** `Site.php` + `Brand.php` (#36) · `RolesSeeder` (إدخال البيانات = Item / ItemVariant / Media) · `ActivityLogResource` (نوع الكتالوج) · `Page.php` (روابط محجوزة)

## الأوامر
```bash
cd ~/elkhodary-dev
git status --short
find Modules/Catalog Modules/System/app/Support Modules/Content/app/Models -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
composer dump-autoload
php artisan module:enable Catalog
php artisan module:list
php artisan migrate
php artisan db:seed --class="Modules\Catalog\Database\Seeders\CatalogSeeder"
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan optimize:clear
```

## الاختبار
1. **الكتالوج ← الأقسام**: كاوتش (جديد · استيراد) · جنوط (4) · إكسسوارات ← فلانشات (تغيير أبعاد · طرد) · رينجات · طبب · صواميل. 🔒 على الرئيسية ومفيش زرار حذف.
2. افتح **جنوط** ← تاب **الخصائص**: القطر و PCD إجباريين · تاب **الحالات**: NR · IR · ST · SR.
3. افتح **فلانشات ← طرد** ← الخصائص: "بيورث كمان: السُمك (من فلانشات)".
4. **الخصائص** ← PCD ← الاختيارات (15) · اسحب للترتيب · ضيف `5x105`.
5. اعمل قسم جديد تحت **إكسسوارات** ← حطه أيقونة ← احذفه.
6. **سجل العمليات** ← نوع **الكتالوج**.
