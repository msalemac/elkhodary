# F-87 — فلتر بأكتر من مقاس + أصناف تجريبية لوحدها

## اللي اتعمل
- فلاتر القسم (غير نعم/لا) بقت شرايح: العميل يعلّم أكتر من قيمة ← النتيجة "أو" (13 أو 14).
- اللينك بيشتغل بالشكلين: `?f[rim_diameter][]=13&f[rim_diameter][]=14` أو `?f[rim_diameter]=13,14` (مناسب للينكات المباشرة).
- الملخص فوق النتايج: "القطر 13 بوصة أو 14 بوصة" · "بلّغني" بيحفظ القيم كلها.
- إصلاح: درج الفلاتر على الموبايل كان بياخد لون أخضر (من كلاس `.open` بتاع "مفتوح الآن").
- مجموعة بيانات تجريبية جديدة `items`: 7 جنوط (13 → 17) · 5 كاوتش · 3 إكسسوارات — تتضاف وتتمسح لوحدها.

## الأوامر
```
cd ~/elkhodary
~/bin/php artisan help:sync
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
# اختياري للتجربة على الأساسي: شغّل "تشغيل الإضافة" من صفحة المطوّر الأول
~/bin/php artisan demo:seed --only=items --force
# بعد التجربة
~/bin/php artisan demo:clear --only=items --yes
```

## اختبار
`tests/Feature/MultiFilterTest.php`
