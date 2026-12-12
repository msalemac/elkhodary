# STEP 19 — صفحات المحتوى للإطلاق (من المرحلة 6 — الحد الأدنى)

- **الموقع:** `/contact` (الأرقام والواتساب والعنوان والمواعيد والخريطة والسوشيال + فورم رسالة ← الاستفسارات بمصدر "صفحة التواصل") · `/payments` (من بوكس "طرق الدفع" في الرئيسية المنشورة — مكان واحد للكتابة) · الصفحات الثابتة بشكل النموذج (`site/page`).
- **الرئيسية:** نوع بوكس جديد **تابعنا** (السوشيال) · `HomeGrid::paymentGroups()`.
- **الصفحات (مسودات):** من نحن · الضمان والاستبدال · سياسة الخصوصية · **الشروط والأحكام** · **الشحن والتوصيل** — بكلام أولي فيه "(اكتب هنا…)" تراجعه وتنشره · روابط الفوتر + "تواصل معنا" في الهيدر والفوتر + "طرق الدفع" في الفوتر.
- **روابط محجوزة:** `contact` · `payments` · `inquiry` · `notify-me`.
- **التجريبي:** رسالة من صفحة التواصل.

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan db:seed --class="Modules\Content\Database\Seeders\ContentSeeder"
php artisan help:sync && php artisan texts:sync && php artisan optimize:clear
php artisan demo:clear --yes && php artisan demo:seed
```
