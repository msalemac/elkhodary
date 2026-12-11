# STEP 12b — الرئيسية = بلوكات 🧱 + الشكل الجديد للموقع

## الملفات
- **جديد (Content):** migration `home_blocks` · `Models/HomeBlock` · `Support/HomeBlocks` (الأنواع + خاناتها + بياناتها + الافتراضي) · `Filament/Resources/HomeBlocks` (القائمة بالسحب + نسخة + البلوكات الافتراضية + شوف الرئيسية) · `HomeBlocksSeeder`
- **جديد (الموقع):** `site/blocks/` (hero · services · categories · featured · brands · features · location · videos · banner · text · _heading) · `site/home-classic` (الرئيسية القديمة كـ احتياطي)
- **تعديل:** `site/home` (بيرسم البلوكات) · `layouts/site` (حجم الخط والحواف والظلال) · `Site.php` (`whatsapp()` + الشكل) · `resources/js/app.js` (البحث بالمقاس) · `Content/DemoSeeder` (بانر تجريبي) · شروحات Content

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan db:seed --class="Modules\Content\Database\Seeders\HomeBlocksSeeder"
php artisan shield:generate --all --panel=admin      # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync
php artisan texts:sync
php artisan optimize:clear
php artisan assets:build                              # ⏳ الـ cron بيبني الـ CSS/JS خلال دقيقة-اتنين (#31)
git add -A && git commit -m "STEP 12b: home page blocks + new site design" && git push
```
> الشكل الجديد **محتاج البناء يخلص** (كلاسات Tailwind جديدة + JS البحث). قبلها الصفحة هتبان ناقصة الشكل — طبيعي.

## الاختبار
1. **المحتوى ← الرئيسية:** 8 بلوكات بالترتيب · اسحب "الماركات" فوق "أصناف مميزة" ← افتح الموقع.
2. اقفل "ظاهر" لبلوك ← اختفى من الموقع · "نسخة" ← بلوك جديد مقفول.
3. عدّل **الواجهة**: العنوان والسطر الملوّن · تابات البحث.
4. **الموقع (موبايل وكمبيوتر):** الواجهة الغامقة + البحث ← اختار 205/55/R16 ← "اسأل على المتاح" ← واتساب بالرسالة.
5. الخدمات راكبة على الواجهة · الأقسام بأيقونات · الأصناف بصورها وشارة الحالة وزرار واتساب بالكود · الماركات · ليه إحنا · الموقع والمواعيد.
6. **الإعدادات ← المظهر ← الموقع:** حجم الخط "كبير" والحواف "دائرية" والظلال "بارزة" ← الموقع اتغيّر.
7. **البيانات التجريبية ← توليد** ← بانر تجريبي بعد الأصناف · **مسح** ← البانر اتمسح.
8. اقفل كل البلوكات ← الرئيسية القديمة رجعت (احتياطي) ← افتحهم تاني.
