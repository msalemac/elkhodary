# STEP 21b-2 — التطبيق (PWA) — الملف 01 §25.4 "مع الإطلاق"

- `PwaController` (System): `/manifest.webmanifest` · `/sw.js` (من الجذر) · `/offline` · `/pwa/icon-192.png` و`icon-512.png` (بتتعمل من أيقونة التطبيق أو الـ favicon بـ GD، وبتتخزن في `storage/app/public/pwa`).
- `site/offline` — صفحة "مفيش نت" لوحدها (رقم التليفون + جرّب تاني).
- الـ service worker: الصفحات من النت الأول ← لو فاصل: آخر نسخة أو "مفيش نت" · ما بيلمسش اللوحة ولا livewire ولا الفورمات.
- الإعدادات والـ JS من STEP 21b-1 (المظهر ← الموقع والتطبيق).

## الأوامر
```bash
cd ~/elkhodary-dev
php artisan optimize:clear
```

## الاختبار
- Chrome على الكمبيوتر ← F12 ← Application ← **Manifest**: الاسم والأيقونات من غير أخطاء · **Service workers**: `sw.js` شغال.
- ⚠ على `dev.` فيه باسورد Basic Auth، فممكن Chrome ما يعرضش التسطيب هناك — الاختبار الحقيقي على الإنتاج.
- أندرويد: افتح الموقع مرتين ← رسالة "سطّب" · آيفون: المشاركة ⬆️ ← إضافة للشاشة الرئيسية.
- اقفل النت ← افتح صفحة جديدة ← "مفيش نت".
