# STEP 07b — مكتبة أيقونات عصرية + تصميم أجمل

## الملفات
- **جديد:** `Modules/System/app/Support/Icons.php` · `Modules/System/app/Filament/Forms/IconPicker.php` · `resources/views/components/site-icon.blade.php` · `database/settings/2026_12_11_030100_add_icon_style.php` · `Modules/Content/database/migrations/2026_12_11_030200_menu_icons_to_phosphor.php`
- **تعديل:** `Site.php` (السوشيال بـ Phosphor) · `AppearanceSettings` + `ManageAppearance` (شكل الأيقونات) · `MenuItem` + `MenuItemResource` (IconPicker) · `ContentSeeder` · `layouts/site` · `home` · `header` · `nav-links` · `footer` · `social-icons` · `mobile-bar` · `whatsapp-float` · `video-card`

## الأوامر
```bash
cd ~/elkhodary-dev
composer require codeat3/blade-phosphor-icons
ls vendor/codeat3/blade-phosphor-icons/resources/svg | grep -c duotone      # لازم رقم كبير (1000+)
# ← فك الـ zip هنا ثم:
find Modules/System/app/Support Modules/System/app/Filament/Forms Modules/Content -name "*.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
php artisan migrate
php artisan optimize:clear
php artisan assets:build        # ⚠ لازم — من غيره الشكل بيبوظ (الكلاسات الجديدة مش متبنية)
cat storage/app/build-assets.status
```
