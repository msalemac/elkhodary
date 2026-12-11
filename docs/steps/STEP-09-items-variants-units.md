# STEP 09 — الأصناف · النسخ · الوحدات · قيم الخصائص · التجار 🔒

## الملفات
- **جديد (Catalog):** migration (7 جداول) · 6 موديلات (Supplier · Item · ItemVariant · VariantAttributeValue · ItemAttributeValue · ItemUnit) · `Support/ItemCode` · `Support/ItemAttributes` · `Support/VariantGenerator` · `Items/ItemResource` + 3 صفحات + `SavesItemExtras` + `VariantsRelationManager` · `Suppliers/SupplierResource`
- **تعديل:** `Catalog/help/ar.php` (+12 شرح) · `Catalog/.../DemoSeeder` (أصناف) · `System/.../RolesSeeder` (صلاحيات الخانات) · `System/Support/Demo.php` (مسح نهائي)

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan demo:clear --yes          # لو فيه تجريبي من 08b (هيرجع بالأصناف تحت)
find Modules/Catalog Modules/System/app/Support Modules/System/database -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
composer dump-autoload
php artisan migrate
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync
php artisan optimize:clear
php artisan demo:seed
```

## الاختبار
1. **الكتالوج ← الأصناف**: 10 أصناف تجريبية · تابات (كاوتش · جنوط · إكسسوارات) · دوّر بـ `DEMO-T301` (كود تاجر).
2. **إضافة صنف** ← القسم "جنوط ← أستوكات" ← الحالة ← الخانات (القطر و PCD بـ *) ← تحت الحالة "الكود هيبقى: ST-…" ← ✨ جنب الاسم.
3. التاجر "الحاج سعيد" + كود `DEMO-R101` ← حفظ ← **رسالة: متسجّل قبل كده على ST-…**.
4. افتح "فلانشة طرد" ← تاب **النسخ**: 3 نسخ (15 · 20 · 25) ← "توليد النسخ" ← ضيف 30 ← نسخة جديدة بس.
5. "صامولة جنط" ← الوحدات: قطعة (أساسية) · طقم 20 · علبة 100.
6. **التجار 🔒**: 3 · ادخل بمستخدم "إدخال بيانات" ← يشوف خانات التاجر في الصنف، بس ما يشوفش شاشة التجار.
