# STEP 18 — البحث + العملاء (المرحلة 4)

- **Catalog:** migration `customers` / `inquiries` / `notify_requests` · Models `Customer` / `Inquiry` / `NotifyRequest` · `Support/SearchRouter` · `Support/Phone` · `Support/NotifyMatcher` (صنف اتنشر ← يطابق طلبات بلّغني) · `Support/StaffAlerts` (الجرس) · `Http/Controllers/StoreController` · `routes/web.php`: `GET /search` · `POST /inquiry` · `POST /notify-me` (throttle 5/دقيقة · CSRF · فخ بوتات).
- **اللوحة:** مجموعة **العملاء** (أزرق، بعد المعرض): الاستفسارات (تابات جديد/اتكلّمنا/مقفول · واتساب بيعلّم "اتكلّمنا" باسمك) · بلّغني لما ييجي (وصل مطابق/مستني/اتبلّغ/انتهى · "بلّغه" بواتساب فيه رابط الصنف) · العملاء · أرقام في لوحة البداية · شروحات.
- **الموقع:** `site/catalog/search` · `site/partials/callback-form` (جوه نافذة استفسر) · فورم بلّغني في صفحة القسم بقى شغال · `store.css`: الفورمات ورسايل النجاح/الخطأ.
- **التجريبي:** 3 عملاء (أرقام وهمية) + استفسارين + طلب بلّغني (كاوتش 205/55R16).
- **الملفات 03 / 04 (→ 2.3) / 05** اتحدّثوا لـ STEP 14–18.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
```
