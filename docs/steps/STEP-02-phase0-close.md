# STEP 02 — قفل دور المطوّر + المهام المجدولة + الطابور + النشر + سجل العمليات

## الملفات
| الملف | جديد/تعديل | الوظيفة |
|---|---|---|
| `app/Providers/AppServiceProvider.php` | تعديل | 🔒 دور `developer` ما يتعدّلش ولا يتمسح (Gate + أحداث الموديل) |
| `routes/console.php` | تعديل | نبضة الـ cron · الطابور كل دقيقة · تنضيف السجل والمهام الفاشلة |
| `Modules/System/app/Filament/Widgets/SystemStatusWidget.php` | تعديل | كروت: PHP · البيئة و Debug · الـ cron · الطابور |
| `Modules/System/app/Filament/Resources/ActivityLogs/ActivityLogResource.php` | جديد | صفحة **النظام ← سجل العمليات** (قراءة بس) |
| `Modules/System/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php` | جديد | |
| `deploy.sh` | جديد | النشر/التحديث بأمر واحد |
| `docs/03` · `docs/04` · `docs/05` | تعديل | التوثيق |

## الأوامر
```bash
cd ~/elkhodary-dev
chmod +x deploy.sh
for f in app/Providers/AppServiceProvider.php routes/console.php Modules/System/app/Filament/Widgets/SystemStatusWidget.php Modules/System/app/Filament/Resources/ActivityLogs/*.php Modules/System/app/Filament/Resources/ActivityLogs/Pages/*.php; do php -l "$f"; done
bash -n deploy.sh && echo "deploy.sh OK"
php artisan list | grep -E "activitylog:clean|queue:prune-failed"
composer dump-autoload
php artisan shield:generate --all --panel=admin   # No
php artisan optimize:clear
php artisan schedule:list
```

## سطر الـ cron (cPanel ← Cron Jobs ← Once Per Minute ← Command)
```
cd $HOME/elkhodary-dev && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1
```
