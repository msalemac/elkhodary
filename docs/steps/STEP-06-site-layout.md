# STEP 06 — هيكل الموقع العام + الرئيسية المبدئية

## الملفات
| الملف | جديد/تعديل |
|---|---|
| `Modules/System/app/Support/Site.php` | جديد — بيانات الموقع من الإعدادات |
| `Modules/System/app/Providers/SystemServiceProvider.php` | تعديل — View composer (`$site`) |
| `resources/views/layouts/site.blade.php` | جديد |
| `resources/views/site/home.blade.php` + `site/partials/*` (13) | جديد |
| `resources/css/app.css` · `resources/js/app.js` | **استبدال كامل** |
| `routes/web.php` | **استبدال كامل** — الرئيسية + robots.txt |
| `docs/03` §3.1ط · `docs/04` · `docs/05` | |

## الأوامر
```bash
cd ~/elkhodary-dev
git status --short                                   # فاضي
composer require codeat3/blade-simple-icons          # أيقونات السوشيال
git rm public/robots.txt                             # الديناميكي بدله
# ← فك الـ zip هنا (File Manager) ثم:
php -l routes/web.php && php -l Modules/System/app/Support/Site.php && php -l Modules/System/app/Providers/SystemServiceProvider.php
php artisan optimize:clear
php artisan texts:sync
php artisan assets:build        # استنى 1–3 دقايق ← cat storage/app/build-assets.status
```

## الاختبار
- `https://dev.elkhodary.net/` — كمبيوتر + موبايل · فاتح وغامق · الشريط السفلي · واتساب العائم.
- `https://dev.elkhodary.net/robots.txt` ← `Disallow: /` · View Source ← `noindex`.
- غيّر من اللوحة (لون، خط، شريط علوي، فوتر، نص من النصوص) ← Refresh ← بيتغيّر من غير build.
