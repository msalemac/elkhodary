# FIX-86 — صور الأصناف مش ظاهرة في الموقع (بتظهر في اللوحة بس)

**السبب:** خانة "الصور" و"الفيديو" في الصنف ما كانش محدد ليها مكان تخزين، فكانت بتاخد الافتراضي بتاع اللوحة
(`FILESYSTEM_DISK=local` ← `storage/app/private`) — مكان مقفول على الزوار ← الموقع بيدّي 404، واللوحة شايفاها.
كل الرفع التاني (الأقسام، الماركات، اللوجو، الخدمات…) كان محدد `public` من الأول.

**التصليح:**
- الخانتين + مجموعتين الصور والفيديو في الصنف ← `public` دايمًا.
- أمر **`media:to-public`**: بينقل الصور اللي اترفعت غلط للمكان العام ويصلّح سجلها (من غير `--yes` بيعرض بس).

**الأوامر:**
```bash
cd ~/elkhodary
unzip -o FIX-86-files.zip
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
~/bin/php artisan media:to-public           # عرض — هتشوف الصور اللي محتاجة نقل
~/bin/php artisan media:to-public --yes     # نقل
~/bin/php artisan media-library:regenerate --only-missing --force
```
