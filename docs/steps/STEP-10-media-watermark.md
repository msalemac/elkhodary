# STEP 10 — الصور والفيديو والعلامة المائية

## الملفات
- **جديد:** migration `media` · settings `media` · `Settings/MediaSettings` · `Support/Watermark` · `Filament/Pages/ManageMedia`
- **تعديل:** `Item.php` (HasMedia + conversions) · `ItemResource` (الصور والفيديو + صورة في الجدول) · `DemoSeeder` (صور GD) · `help/ar.php` (+3)

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan demo:clear --yes
composer require spatie/laravel-medialibrary filament/spatie-laravel-media-library-plugin
php -r 'echo function_exists("imagecreatetruecolor") ? "GD ✓\n" : "GD ✗\n"; echo (function_exists("imagewebp") ? "WebP ✓" : "WebP ✗"), "\n";'
# ← فك الـ zip هنا ثم:
find Modules/Catalog -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
composer dump-autoload
php artisan migrate
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync
php artisan optimize:clear
php artisan demo:seed
```
⚠ لو `WebP ✗`: قولّي قبل `demo:seed` (هنغيّر صيغة النسخ لـ jpg).

## الاختبار
1. **الأصناف**: صورة صغيرة جنب كل جنط وكاوتش تجريبي.
2. افتح صنف ← **الصور والفيديو**: ارفع صورة من الموبايل ← اسحب للترتيب ← حفظ.
3. **الإعدادات ← الصور والعلامة المائية**: فعّل + ارفع PNG ← حفظ ← `php artisan media-library:regenerate` ← بعد دقيقة: `ls storage/app/public/*/conversions | head` (ملفات `-web.webp`).
4. ارفع ملف أكبر من الحد ← رسالة رفض.
