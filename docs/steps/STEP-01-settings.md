# STEP 01 — الإعدادات: الهوية + السوشيال ميديا + سجل التغييرات بالتفصيل

## الملفات
| الملف | جديد/تعديل |
|---|---|
| `Modules/System/app/Filament/Concerns/LogsSettingsChanges.php` | جديد — كل حفظ في أي صفحة إعدادات بيتسجّل بالتغييرات (قديم ← جديد) |
| `Modules/System/app/Settings/GeneralSettings.php` | جديد (اتنقل من `app/Settings`) — الاسم والوصف واللوجو والأيقونة |
| `Modules/System/app/Settings/SocialSettings.php` | جديد — قائمة السوشيال المفتوحة |
| `Modules/System/app/Filament/Pages/ManageIdentity.php` | جديد — صفحة **الهوية** (بدل الإعدادات العامة) |
| `Modules/System/app/Filament/Pages/ManageSocial.php` | جديد — صفحة **السوشيال ميديا** |
| `Modules/System/app/Filament/Pages/ManageContact.php` | تعديل — بقت بتستخدم `LogsSettingsChanges` |
| `database/settings/2026_12_10_010000_update_general_settings.php` | جديد — بيشيل phone/whatsapp/email من general ويضيف الوصف واللوجو |
| `database/settings/2026_12_10_010100_create_social_settings.php` | جديد |


## بيتمسح (git rm)
- `app/Settings/GeneralSettings.php` و`app/Filament/Pages/ManageGeneral.php` — اتنقلوا للموديول.

## التطبيق
```bash
cd ~/elkhodary-dev
git rm -q app/Settings/GeneralSettings.php app/Filament/Pages/ManageGeneral.php
composer dump-autoload
php artisan migrate
php artisan storage:link
php artisan shield:generate --all --panel=admin   # No
php artisan optimize:clear
```
