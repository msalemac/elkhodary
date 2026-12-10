# STEP 02b — بناء الواجهة (npm) من الـ cron + كارت الواجهة + تسجيل ActivityPolicy

## ليه
`npm install` وقع في الترمينال (`FATAL ERROR ... JavaScript heap`) بسبب حدود Shell Fork Bomb Protection (~195MB). الـ cron مفيش عليه الحدود دي ← البناء بقى بيتعمل منه (docs/05 #31). الحل شغال على أي استضافة cPanel من غير روت.

## الملفات
| الملف | جديد/تعديل | الوظيفة |
|---|---|---|
| `scripts/build-assets.sh` | جديد (755) | npm ci/install + vite build · لوج + ملف نتيجة |
| `routes/console.php` | تعديل | أمر `assets:build` (طلب) + مهمة `system:build-assets` في الـ scheduler |
| `Modules/System/app/Filament/Widgets/SystemStatusWidget.php` | تعديل | كارت 5: **الواجهة (build)** — في الانتظار / تمام / فشل |
| `app/Providers/AppServiceProvider.php` | تعديل | `Gate::policy(Activity::class, ActivityPolicy::class)` |
| `deploy.sh` | تعديل | بيعمل طلب بناء بدل ما يشغّل npm |
| `docs/03` · `docs/04` · `docs/05` | تعديل | #31 + التوثيق |

## الأوامر
```bash
cd ~/elkhodary-dev
chmod +x scripts/build-assets.sh deploy.sh
for f in routes/console.php app/Providers/AppServiceProvider.php Modules/System/app/Filament/Widgets/SystemStatusWidget.php; do php -l "$f"; done
bash -n scripts/build-assets.sh && bash -n deploy.sh && echo "sh OK"
rm -rf node_modules
php artisan optimize:clear
php artisan schedule:list
php artisan assets:build
# استنى 1–3 دقايق
cat storage/app/build-assets.status; tail -15 storage/logs/build-assets.log; ls public/build
```

## المتوقع
- `schedule:list`: **5 مهام** (منها `system:build-assets`).
- `build-assets.status` يبدأ بـ `ok|` · `public/build` فيه `manifest.json` و`assets`.
- كارت **الواجهة** في لوحة التحكم أخضر.
- `package-lock.json` جديد ← يترفع في Git.

## الرجوع
`git revert <commit>`
