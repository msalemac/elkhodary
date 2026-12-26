# F-82 — صفحات أقسام الخدمات + روابط إنجليزي ثابتة

- **صفحة لكل قسم خدمات:** `/services/c/{رابط}` (مثلًا `/services/c/tires`) — فيها خدمات القسم بس + "كل خدماتنا". اسم القسم في `/services` بقى لينك ليها. في خريطة الموقع.
- **الروابط بقت إنجليزي:** الأمر `services:english-links` بيحوّل الـ 18 خدمة والـ 4 أقسام (`/services/عفشة` ← `/services/suspension` …).
  من غير `--yes` بيعرض الجدول بس. **كل رابط قديم بيتحوّل 301 للجديد** (المحتوى ← التحويلات) — اللينكات اللي اتشاركت ما بتبوظش.
- **ثابتة:** الرابط بيتعمل مرة واحدة من الاسم. لو المدير غيّره من خانة "الرابط" ← القديم بيتحوّل للجديد لوحده. الحفظ العادي ما بيلمسوش.
- **اللوحة:** عمود **"اللينك"** في الخدمات وأقسام الخدمات (اضغط يتنسخ كامل) + "افتح" في الأقسام.
- الـ seeders بيلاقوا الخدمات برابطها القديم أو الجديد (مفيش تكرار). روابط أقسام الأسئلة (#) زي ما هي.

**الأوامر:**
```bash
cd ~/elkhodary
unzip -o F-82-files.zip
~/bin/php artisan help:sync
~/bin/php artisan texts:sync
~/bin/php artisan services:english-links          # عرض بس — راجع الجدول
~/bin/php artisan services:english-links --yes    # تنفيذ
~/bin/php artisan optimize:clear && ~/bin/php artisan optimize && ~/bin/php artisan filament:optimize
```
