# STEP 12 — المراجعة · وضع التدريب 🎓 · الإضافة السريعة 📱

## الملفات
- **جديد (System):** `Support/Training.php` · `Models/Concerns/HasTrainingFlag.php` · `Http/Controllers/TrainingController.php` · `routes/web.php` · views `training/toggle` + `training/banner`
- **جديد (Catalog):** `Filament/Pages/QuickAddItem.php` + `resources/views/pages/quick-add.blade.php`
- **تعديل:** `SystemServiceProvider` (routes + زرار + شريط) · `RolesSeeder` (`item.publish`) · `Item.php` (المراجعة + التدريب + الحماية) · `ItemVariant.php` (التدريب) · `ItemResource` (أزرار المراجعة، الحالات حسب الصلاحية، ملاحظة الرجوع، بادج، عمود التدريب) · `CreateItem` · `EditItem` · `ListItems` (تابات + إضافة سريعة + مسح التدريب) · `ItemAttributes` (الإجباري بس) · ملفات الشروحات

## الأوامر
```bash
cd ~/elkhodary-dev
find Modules/System Modules/Catalog -name "*.php" ! -name "*.blade.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync
php artisan optimize:clear
php artisan route:list --path=_system
```

## الاختبار
1. **مستخدم إدخال بيانات** (فعّل `demo.entry@example.com` من المستخدمين وغيّر الباسورد، أو اعمل واحد): إضافة صنف ← آخر خطوة: "مسودة" أو "ابعته للمراجعة" بس.
2. **إنت (مطوّر)**: "الأصناف" عليها رقم ← تاب "مستنية مراجعة" ← "رجّعه للتعديل" بملاحظة.
3. **الموظف**: تاب "راجعة ليا" ← الملاحظة بالأحمر فوق ← عدّل ← "ابعته للمراجعة" ← **إنت**: "موافقة ونشر".
4. **🎓 تدريب** (الزرار فوق) ← شريط برتقالي ← ضيف صنف ← عليه "🎓 تدريب" ← اقفل الوضع ← الصنف اختفى ← شغّله تاني ← "امسح أصنافي التدريبية".
5. **📱 الكتالوج ← إضافة سريعة** من الموبايل: كاوتش جديد ← `195/65R15` ← صورة ← كود ← "احفظ وضيف غيره" ← القسم والحالة فضلوا.
