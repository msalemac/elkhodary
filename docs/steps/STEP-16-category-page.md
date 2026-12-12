# STEP 16 — صفحة القسم (المرحلة 4)

- **Content:** `Support/SiteRoutes` (حلّالين روابط + روابط sitemap من الموديولات) · `SiteFallbackController`: تحويل ← SiteRoutes ← صفحة ← 404 · `SitemapController` بياخد روابط الموديولات.
- **Catalog:** `Support/CatalogRoutes` (/{قسم}/{فرعي}… ← القسم · /{جذر}/{صنف} ← الصنف لما `ItemPage` يبقى موجود في STEP 17) · `Support/CategoryListing` · `Support/Egypt` (المحافظات) · تسجيلهم في `CatalogServiceProvider`.
- **الموقع:** `site/catalog/category` (مسار · تابات فرعية · فلاتر من خصائص القسم "تظهر في الفلتر" بالقيم الموجودة بس · الحالة · بتقرير فحص · ترتيب الأحدث/المقاس/الأقدم · صفحات 24) · `site/catalog/notify` ("بلّغني" ← `store.notify` في STEP 18، ولحد كده واتساب).
- **store.js:** الفلاتر بتتطبق لوحدها عند التغيير · فورم AJAX بيلاقي `.ok/.err` جنبه.
- **الرابط:** `?f[tire_width]=205&f[tire_ratio]=55&f[tire_diameter]=16&c=import&checked=1&sort=size` — نفس اللي بوكس البحث في الرئيسية بيبعته.
- 🔒 مفيش تكلفة / تاجر / كود تاجر في أي حاجة من دول.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan texts:sync && php artisan optimize:clear
```
