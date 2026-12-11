# STEP 11 — Wizard إضافة الصنف (6 خطوات) + الكتابة الذكية

## الملفات
- **جديد:** `Catalog/app/Support/SmartInput.php` · `Catalog/resources/views/wizard/review.blade.php` · `lang/ar/validation.php`
- **تعديل:** `ItemResource.php` (أجزاء مشتركة + السطر الذكي) · `Pages/CreateItem.php` (Wizard) · `CatalogServiceProvider.php` (views) · `Catalog/help/ar.php`
- (`SavesItemExtras.php` زي ما هو — متضاف للاكتمال)

## الأوامر
```bash
cd ~/elkhodary-dev
find Modules/Catalog lang -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
php artisan help:sync
php artisan optimize:clear
```

## الاختبار
1. **الأصناف ← إضافة صنف**: 6 خطوات فوق بأيقونات.
2. خطوة 1: "كاوتش ← جديد" + "جديد" + Michelin.
3. خطوة 2: في السطر الذكي اكتب `205/55R16 91V` واطلع من الخانة ← العرض والنسبة والقطر والحمل والسرعة اتملوا.
4. "التالي" ← خطوة 4: الاسم جاهز "كاوتش Michelin 205/55 R16 …".
5. خطوة 6: الملخص كامل ← "مسودة" ← حفظ ← بيفتح التعديل.
6. جرّب جنط: `17x7.5 5x114.3 ET45 CB73.1` ← القطر والعرض و PCD والأوفست والسنتر.
7. سيب خانة إجبارية فاضية ← رسالة عربي تحتها ("القطر مطلوب.").
