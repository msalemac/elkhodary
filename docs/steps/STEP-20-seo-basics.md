# STEP 20 — السيو الأساسي للإطلاق

- **الأقسام:** migration `meta_title` / `meta_description` / `seo_text` + قسم "السيو (جوجل)" في شاشة القسم · `CategorySeoSeeder` (مبدئي للأقسام الرئيسية — الفاضي بس).
- **بيانات المحل لجوجل:** `site/partials/schema` (JSON-LD من الهوية والتواصل والسوشيال + المواعيد بصيغة 24 ساعة + الإحداثيات) · إعدادات `seo.schema_enabled` / `business_type` / `geo_lat` / `geo_lng` / `noindex_filtered` في السيو والتتبع.
- **المسار لجوجل:** `site/partials/breadcrumb-schema` في صفحة القسم والصنف.
- **الأرشفة:** نسخ القسم بالفلاتر أو الترتيب ← noindex (القسم نفسه بيتأرشف) · `robots.txt`: `Disallow: /search` · صورة القسم = صورة المشاركة.
- **الأمان:** وصف الصنف ونص السيو بيتنضّفوا قبل العرض (`Storefront::safeHtml`).
- **404** بشكل النموذج: بحث + الأقسام + واتساب.

## Google Search Console (بعد الإطلاق بيوم)
1. search.google.com/search-console ← Add property ← **URL prefix**: `https://elkhodary.net`.
2. اختار **HTML tag** ← انسخ قيمة `content` بس ← اللوحة: السيو والتتبع ← "تحقق Google Search Console" ← حفظ ← Verify.
3. Sitemaps ← اكتب `sitemap.xml` ← Submit.
4. اختبر بيانات المحل: search.google.com/test/rich-results.
> على نسخة التطوير الموقع noindex دايمًا — التحقق والـ sitemap على الإنتاج بس.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan db:seed --class="Modules\Catalog\Database\Seeders\CategorySeoSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
```
