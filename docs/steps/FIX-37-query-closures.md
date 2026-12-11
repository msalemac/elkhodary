# FIX #37 — صفحات التجار والأصناف (500)

`Call to a member function withCount() on null` · `variants() on null`
السبب: Filament بيبعت للـ closures بالاسم — الـ query لازم اسمه `$query`. الإصلاح في 6 ملفات (التجار · الأصناف · النسخ · تابات الأصناف · النصوص · الشروحات).

```bash
cd ~/elkhodary-dev
php artisan optimize:clear
git add -A && git commit -m "FIX #37: Filament closure params (\$query)" && git push
```
