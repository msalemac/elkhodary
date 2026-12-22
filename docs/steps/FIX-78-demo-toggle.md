# FIX-78 — مفتاح تشغيل/إيقاف البيانات التجريبية + مسح كل مجموعة لوحدها

**قبل:** على الموقع الأساسي إضافة التجريبي مقفولة خالص (إلا من الترمينال بـ `--force`)، والمسح للكل بس.

**دلوقتي** (النظام ← البيانات التجريبية — الصفحة للمطوّر بس):
- زرار **"تشغيل الإضافة / إيقاف الإضافة"** (بيظهر على الموقع الأساسي بس — على التطوير الإضافة مفتوحة دايمًا). مقفول افتراضيًا.
- جنب كل مجموعة: **"أضف"** و **"امسح"** — المسح بيشيل تجريبي المجموعة دي بس، وأرصدة المخزون بتتحسب من جديد.
- الترمينال: `demo:seed --only=X` (محتاج المفتاح شغال على الأساسي، أو `--force`) · `demo:clear --only=X --yes`.

**الترتيب في المسح:** لو مجموعة معتمدة على تانية امسح المعتمدة الأول (مثلًا `sales` قبل `purchases` قبل `suppliers`)، وإلا السجل بيفضل ويتقالك "فضل X".
المسح الكامل ("مسح البيانات التجريبية") زي ما هو.

**ملفات:** `Demo.php` (عمود group + `allowed()` + `clear($only)`) · `DemoData.php` + الفيو · `DemoSeedCommand` / `DemoClearCommand` · `SecuritySettings::$demo_enabled`
· migration `2026_12_22_020000_add_group_to_demo_records` · settings `2026_12_22_020000_add_demo_enabled` · شرح `page.demo_data` · دليل المطوّر (md + PDF) · اختبار `DemoGroupToggleTest`.

**الأوامر:**
```bash
cd ~/elkhodary
unzip -o FIX-78-files.zip
~/bin/php artisan migrate --force
~/bin/php artisan help:sync
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
```
