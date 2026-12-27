# FIX-92 — البيانات المنظمة · الكانونيكال · /index.php · مقاسات الصور · سطر "اختار لعربيتك"

## اللي اتعمل
- **البيانات المنظمة (BreadcrumbList)** كانت مكسورة في الأقسام والأصناف ونتيجة "اختار لعربيتك": Blade بيعتبر `@context` أمر بتاعه، فكان بيطلّع كود PHP خام جوه الـ JSON. المصفوفة بقت بتتحسب في بلوك PHP. اختبار بيتأكد إن الـ JSON سليم.
- **الكانونيكال و og:url** بقوا دايمًا من `APP_URL` (`https://elkhodary.net`) — http · www · `/index.php` · `/RIMS` كلهم بيقولوا لجوجل نفس العنوان (`Canonical::url()`).
- **`/index.php`** ← 301 للعنوان من غيرها (`public/.htaccess`).
- **مقاسات الصور:** `@imgsize($url)` بيحط width/height الحقيقيين (بيتقروا من الملف مرة ويتحفظوا في الكاش) — كروت الأصناف · الأقسام · اللوجو · الإعلانات · الخدمات · الفريق · الشغلانات · الفيديو · صفحة الصنف · العروض.
- **صندوق "اختار لعربيتك"** اتشال من فوق صفحات الأقسام (كان بياخد شاشة قبل العنوان على الموبايل) ومكانه **سطر صغير** تحت الأقسام الفرعية. الزرار العائم زي ما هو.
  من اللوحة: اختار لعربيتك ← يظهر في ← «سطر صغير في صفحات الأقسام» / «فوق صفحات الأقسام».
- زرار «فهمت» ارتفاعه 40.
- بيانات التواصل: تحت «اسم الرقم» مكتوب إنه بيظهر للعميل (مش اسم الموظف) + شرح الصفحة.

## الأوامر
```
cd ~/elkhodary
~/bin/php artisan migrate --force
~/bin/php artisan help:sync
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
curl -s https://elkhodary.net/rims | grep -o 'rel="canonical" href="[^"]*"'
curl -s https://elkhodary.net/rims | grep -c 'u003C?php'        # لازم 0
curl -sI https://elkhodary.net/index.php | grep -iE "^HTTP|location"
```

## اختبار
`tests/Feature/Fix92Test.php`
