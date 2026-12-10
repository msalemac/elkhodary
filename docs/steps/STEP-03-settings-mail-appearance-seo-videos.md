# STEP 03 — الإعدادات: البريد (+ رسالة تجربة) · المظهر · السيو والتتبع · الفيديوهات

## الملفات
| الملف | جديد/تعديل | الوظيفة |
|---|---|---|
| `Modules/System/app/Settings/MailSettings.php` | جديد | اسم المرسل · الرد · مستلمين الإشعارات (`recipients()`) |
| `Modules/System/app/Settings/AppearanceSettings.php` | جديد | الألوان · الخط · فاتح/غامق · الشريط العلوي · الفوتر |
| `Modules/System/app/Settings/SeoSettings.php` | جديد | شكل العنوان (`title()`) · الوصف · صورة المشاركة · الأرشفة · GA4/GTM/Pixel/التحقق |
| `Modules/System/app/Settings/VideoSettings.php` | جديد | القسم + قائمة فيديوهات (روابط أو MP4 ≤ 10MB) · `youtubeId()` |
| `Modules/System/app/Filament/Pages/ManageMail.php` · `ManageAppearance.php` · `ManageSeo.php` · `ManageVideos.php` | جديد | صفحات الإعدادات 4–7 (Shield + سجل التغييرات) |
| `Modules/System/app/Providers/SystemServiceProvider.php` | جديد | اسم المرسل والـ reply-to من اللوحة لحظة الإرسال |
| `Modules/System/module.json` | تعديل | تسجيل `SystemServiceProvider` |
| `database/settings/2026_12_10_0200..0203_*.php` | جديد | القيم الافتراضية للمجموعات الأربعة |
| `docs/03` §7 · `docs/04` · `docs/05` #32 | تعديل | |

## قبل الأوامر (مرة واحدة)
1. **cPanel ← Email Accounts:** `noreply@elkhodary.net` موجود.
2. **Connect Devices** ← Secure SSL/TLS ← خد **Outgoing Server**.
3. **`.env`** (File Manager) — 03 §7.1 خطوة 5، الباسورد بين `'`.
4. **MultiPHP INI Editor ← Basic ← `dev.elkhodary.net`**: `upload_max_filesize` ≥ **16M** و`post_max_size` ≥ **20M** (عشان MP4 10MB).

## الأوامر
```bash
cd ~/elkhodary-dev
chmod 600 .env
for f in Modules/System/app/Settings/{Mail,Appearance,Seo,Video}Settings.php Modules/System/app/Filament/Pages/Manage{Mail,Appearance,Seo,Videos}.php Modules/System/app/Providers/SystemServiceProvider.php database/settings/2026_12_10_02*.php; do php -l "$f"; done
composer dump-autoload
php artisan migrate
php artisan shield:generate --all --panel=admin   # No
php artisan optimize:clear
php artisan config:show mail.default; php artisan config:show mail.mailers.smtp.host
```

## الاختبار
- القائمة ← **الإعدادات**: 7 صفحات بالترتيب (الهوية · التواصل · السوشيال · البريد · المظهر · السيو والتتبع · الفيديوهات).
- **البريد**: احفظ اسم مرسل ← **إرسال رسالة تجربة** لإيميلك ← توصل Inbox واسم المرسل صح.
- **mail-tester.com**: ابعت لعنوانهم ← النتيجة ≥ 9/10.
- **المظهر / السيو / الفيديوهات**: احفظ قيم ← سجل العمليات فيه القديم والجديد. جرّب رابط يوتيوب غلط (لازم يرفضه) وملف MP4.

## الرجوع
`git revert <commit>` + `php artisan migrate:rollback` مش هيمسح الإعدادات — امسحها يدوي لو لزم (`settings` where group in mail/appearance/seo/videos).

## تعديل 03a (بطلب صاحب المشروع)
- صفحة البريد: **اتشال** قسم "اتصال السيرفر" — بيانات السيرفر والعنوان وطريقة الإرسال **ما بتظهرش لأي حد**.
- فشل الإرسال: رسالة عامة في اللوحة، والتفاصيل في `storage/logs/laravel.log` بس.
- سجل العمليات: رسالة التجربة بتتسجّل بالمستلم بس.
