# STEP 22 — أدوات المقاسات التلاتة (المرحلة 5 — 01 §10، 02 §5)

- **الموقع:** `/fitment/read-your-tire` (🔎 اقرا كاوتشك: الكود متقسّم أجزاء، الضغط على أي جزء يشرحه — الاستخدام، العرض، النسبة، الهيكل، القطر، الحمل بالكيلو، السرعة، تاريخ الإنتاج من DOT) · `/fitment/calculator` (🧮 القطر والجنب والمحيط واللفّات/كم + البدائل بفرق القطر وتقييمه والعداد والارتفاع + "متاح عندنا" / "بلّغني") · `/fitment/compare` (⚖️ رسمة الفردتين بالحجم النسبي + جدول + واتساب).
- فوق كل أداة 3 خطوات ثابتة · "إزاي أستخدم الأداة؟" · "مش فاهم النتيجة؟ ابعتهالنا" (واتساب بالنتيجة) · ⓘ جنب كل خانة وعمود.
- **الحساب** في المتصفح (`public/js/fitment.js`) بنفس معادلات `TireMath` (§9.4) — مثال الملف 01: 265/70 R17 (802.8) ← 265/40 R23 (796.2) = −0.8٪ ✓.
- **الإعدادات:** الإعدادات ← اختار لعربيتك (`ManageFitment` · `FitmentSettings` group `fitment`): تشغيل · "متاح عندنا" · ممتاز ≤ 1.5٪ · مقبول ≤ 3٪ · مدى العرض.
- **البحث:** المقاس في 🔍 ← الحاسبة والمقاس مكتوب (لحد "اختار لعربيتك" في STEP 25) · بوكس البحث في الرئيسية: "مش عارف مقاسك؟ اقرا كاوتشك ←".
- **القوائم:** `FitmentMenuSeeder` (الهيدر "المقاسات" + الفوتر).

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan migrate
php artisan shield:generate --all --panel=admin
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan db:seed --class="Modules\Catalog\Database\Seeders\FitmentMenuSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
```
