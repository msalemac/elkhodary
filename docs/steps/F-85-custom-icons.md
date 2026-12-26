# F-85 — ⭐ أيقوناتي (رفع أيقونات خاصة)

**المكان:** المظهر ← **أيقوناتي** ← "ارفع أيقونة": الاسم (للبحث) · الكود (إنجليزي — فاضي = من الاسم) · الملف (SVG / PNG / WebP لحد 300 كيلو).

**الاستخدام:** في **أي** خانة "الأيقونة" (الأقسام · الخدمات · أقسام الخدمات · القوايم · كروت الرئيسية الإضافية · الأسئلة …) الأيقونات المرفوعة بتظهر **في الأول** وعليها "⭐ أيقوناتي"، والبحث باسمها شغال.
بتتخزّن `custom:{الكود}` · تبديل الملف ← كل الأماكن بتتغيّر لوحدها.

**الأمان:** الـ SVG بيتنضّف وهو بيتحفظ (بيشيل script · foreignObject · on…= · javascript: · روابط برّه) — ولو مش SVG سليم بيترفض.
في الموقع الأيقونة بتتعرض كصورة جوه `<svg>` (نفس مقاسات أي أيقونة، ومفيش كود بيشتغل).

**الأوامر:**
```bash
cd ~/elkhodary
unzip -o F-85-files.zip
~/bin/php artisan migrate --force
~/bin/php artisan shield:generate --all --panel=admin --option=permissions -n
~/bin/php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder" --force
~/bin/php artisan help:sync
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
```
