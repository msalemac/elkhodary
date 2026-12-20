# FIX-68 — التحكم في بوكس الأقسام في الرئيسية

## الجديد (الرئيسية ← تعديل النسخة ← بوكس "الأقسام")
- **الأقسام اللي تظهر (بالترتيب):**
  - تختار أي أقسام، حتى لو فرعية، والترتيب هنا هو ترتيب الظهور.
  - لو سبتها فاضية، بيظهر الأقسام الرئيسية زي الأول.
- **حجم الأيقونة:** صغير (22) · متوسط (30، الافتراضي) · كبير (40) · كبير جدًا (52).
- **مربعات إضافية (روابط):**
  - كل مربع ليه أيقونة وعنوان وسطر ورابط، لحاجة مش قسم أصناف، زي "تجديد الجنوط" ← `/services`.
  - المربعات دي بتظهر بعد الأقسام.
- **المربعات بتملا الصف:** 3 مربعات = 3 أعمدة، و4 = 4، بدل ما يفضل فراغ على الشمال. وعلى الموبايل 2 جنب بعض زي الأول.
- **شرح ⓘ جديد:** `home.categories` جنب "الأقسام اللي تظهر".
- **`site:apply-look`:** بقى بيضيف مربع "تجديد الجنوط" زي نسخة العرض.

أيقونة كل قسم نفسه (زي الدايرة اللي جنب "جنوط") بتتغير من **الأقسام ← تعديل القسم ← الأيقونة**.

## الملفات
`Modules/Content/app/Support/HomeGrid.php` · `resources/views/site/home/boxes/categories.blade.php` · `public/css/store.css` · `Modules/Content/help/ar.php` · `Modules/System/app/Console/ApplyLookCommand.php` · `tests/Feature/HomeCategoriesBoxTest.php`

## الأوامر
```bash
cd ~/elkhodary-dev
unzip -o FIX-68-files.zip && rm FIX-68-files.zip
~/bin/php artisan help:sync && ~/bin/php artisan optimize:clear
~/bin/php artisan help:check
git add -A && git commit -m "FIX-68: categories box — pick/order categories, icon size, extra link cards" && git push origin dev
```
اعمل Ctrl+F5 في المتصفح عشان `store.css` الجديد يتحمّل.

## الاختبار
1. **الرئيسية ← تعديل ← بوكس الأقسام:**
   - اختار "جنوط" وبعدها "كاوتش"، وحجم الأيقونة "كبير".
   - ضيف مربع "تجديد الجنوط" ← `/services` ← حفظ.
2. **معاينة:** الترتيب جنوط ← كاوتش ← تجديد الجنوط، والأيقونات أكبر، والمربعات مالية الصف.
3. **الموبايل:** مربعين جنب بعض.
4. `phpunit` على `elkhodary_test` ← 8 tests passed.
