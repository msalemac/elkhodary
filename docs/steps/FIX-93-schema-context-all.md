# FIX-93 — كل بلوكات البيانات المنظمة بقت آمنة من أمر @context بتاع Blade

FIX-92 صلّح مسار الصفحة (BreadcrumbList)، بس كان لسه فيه بلوك تاني بيطلع فيه كود PHP خام على السيرفر.
الحل من الجذر: كل `'@context'` في القوالب بقت `'@' . 'context'` (نفس القيمة بالظبط، بس Blade ما بيقدرش يقراها كأمر):
الصفحات · الصنف · بيانات المحل · الخدمة · الأسئلة الشائعة · الأسئلة المرتبطة.

اختبار جديد بيلف على الرئيسية والأقسام والأسئلة والخدمات ويتأكد إن كل JSON-LD سليم و`@context` = https://schema.org.

## الأوامر
```
cd ~/elkhodary
unzip -o ~/FIX-93-files.zip
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
curl -s "https://elkhodary.net/rims?n=$RANDOM" | grep -c 'u003C?php'     # لازم 0
```
