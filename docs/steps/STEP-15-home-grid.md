# STEP 15 — باني شبكة الرئيسية (المرحلة 4)

- **جديد (Content):** migration `home_layouts` / `home_rows` / `home_boxes` (وبيمسح `home_blocks` بتاع 12b) · Models `HomeLayout` / `HomeRow` / `HomeBox` · `Support/HomeGrid` (الأنواع + خاناتها + بياناتها + الافتراضي) · `HomeLayoutResource` (المحتوى ← الرئيسية) · `HomeGridSeeder`.
- **التحكم:** نسخ (واحدة منشورة) ← صفوف بتقسيمة (كامل / نص ونص / تلتين وتلت / تلت وتلتين / تلاتة) ← بوكسات بنوع + أجهزة + جدولة + ترتيب موبايل · معاينة `/?preview=ID` · نشر · نسخة · قالب.
- **الأنواع (شكل النموذج المعتمد):** hero · search · categories · items · services · videos · tip · payments · contact · text · banner — views في `resources/views/site/home/boxes/`.
- **البحث:** كاوتش/جنوط ← صفحة القسم بـ `?f[tire_width]=…` (الصفحة نفسها في STEP 16) · بالعربية ← واتساب (`form[data-wa]` في store.js).
- **اتشال (12b):** HomeBlocks كلها — بتتمسح بأمر `rm` في الخطوة.
- **التجريبي:** بوكس بانر في صف جديد بعد "وصل حديثًا".

## الأوامر
```bash
cd ~/elkhodary-dev
rm -f app/Policies/HomeBlockPolicy.php
rm -rf Modules/Content/app/Filament/Resources/HomeBlocks Modules/Content/app/Support/HomeBlocks.php Modules/Content/app/Models/HomeBlock.php Modules/Content/database/seeders/HomeBlocksSeeder.php Modules/Content/database/migrations/2026_12_11_100000_create_home_blocks_table.php resources/views/site/blocks
php artisan migrate
php artisan db:seed --class="Modules\Content\Database\Seeders\HomeGridSeeder"
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
```
