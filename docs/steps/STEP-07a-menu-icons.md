# STEP 07a — أيقونات القوائم + شكل روابط الفوتر

- `menu_items.icon` (migration بيحط أيقونات للصفحات التلاتة الأساسية لوحده).
- القوائم: خانة **الأيقونة** (اختيار بالشكل والاسم، وبحث) + الأيقونة في الجدول.
- الفوتر: كل رابط كارت بأيقونة (بيحمرّ ويتحرك مع الماوس). قائمة الموبايل: أيقونة جنب كل رابط.

```bash
cd ~/elkhodary-dev
php -l Modules/Content/app/Models/MenuItem.php && php -l Modules/Content/app/Filament/Resources/MenuItems/MenuItemResource.php
php artisan migrate
php artisan optimize:clear
php artisan assets:build
```
