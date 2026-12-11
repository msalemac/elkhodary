# STEP 08b — البيانات التجريبية

## الملفات
- **جديد:** migration `demo_records` · `Support/Demo.php` · `demo:seed` · `demo:clear` · صفحة `DemoData` + view · `DemoSeeder` في System وContent وCatalog
- **تعديل:** `LogsChanges` (سكوت وقت التجريبي) · `SystemServiceProvider` (الأوامر) · `System/help/ar.php` (شرح الصفحة)

## الأوامر
```bash
cd ~/elkhodary-dev
find Modules/System Modules/Content/database Modules/Catalog/database -name "*.php" ! -name "*.blade.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
php artisan migrate
php artisan optimize:clear
php artisan help:sync
php artisan demo:seed
```

## الاختبار
1. `demo:seed` بيطبع العدد لكل نوع (User 2 · Page 2 · MenuItem 2 · Redirect 2 · Brand 12 · StorageLocation 6 · إعدادات).
2. اللوحة ← **النظام ← بيانات تجريبية**: العدد + زرار المسح.
3. الموقع: الفوتر فيه "الأسئلة الشائعة" و"طرق الدفع" · `/offers-2025` بيحوّل للرئيسية.
4. ضيف ماركة بإيدك ← **مسح البيانات التجريبية** ← ماركتك فضلت، والتجريبي اتشال.
5. قبل STEP 09: امسح التجريبي (`php artisan demo:clear`) — وبعد STEP 09 اعمل `demo:seed` تاني عشان ييجي بالأصناف كمان.
