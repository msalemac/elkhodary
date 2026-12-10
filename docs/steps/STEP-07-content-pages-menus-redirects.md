# STEP 07 — موديول المحتوى: الصفحات · القوائم · التحويلات

## الملفات
- **جديد:** `Modules/Content/**` (module.json · composer.json · Provider · 3 موديلات · Menus · Controllers (fallback + sitemap) · routes · 3 migrations · ContentSeeder · 3 Resources)
- **جديد:** `Modules/System/app/Models/Concerns/LogsChanges.php` · `resources/views/site/page.blade.php` · `resources/views/errors/404.blade.php`
- **تعديل:** `nav-links` · `footer` · `app.css` (`.page-content`) · `routes/web.php` (Sitemap في robots) · `SystemServiceProvider` (errors.*) · `ActivityLogResource`

## الأوامر
```bash
cd ~/elkhodary-dev
git status --short
find Modules/Content Modules/System/app/Models -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
composer dump-autoload
php artisan module:enable Content
php artisan module:list
php artisan migrate
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan db:seed --class="Modules\Content\Database\Seeders\ContentSeeder"
php artisan optimize:clear
php artisan texts:sync
php artisan assets:build
```

## الاختبار
1. **المحتوى ← الصفحات**: 3 مسودات ← افتح "من نحن"، اكتب محتوى + صورة ← **منشورة** ← حفظ ← "عرض في الموقع".
2. الفوتر: "روابط مهمة" فيها الصفحة المنشورة بس.
3. **القوائم ← الهيدر**: ضيف (الرئيسية · من نحن · رابط `#contact`) ← الهيدر اتغيّر · اسحب للترتيب.
4. **التحويلات**: `/old` ← `/من-نحن` ← افتح `dev.elkhodary.net/old` ← بيحوّل + العدّاد زاد.
5. `dev.elkhodary.net/مش-موجود` ← صفحة 404 بشكل الموقع · `/sitemap.xml`.
