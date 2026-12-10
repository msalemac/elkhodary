# STEP 05 — النصوص (t) + قالب الإيميل العربي + ألوان اللوحة

## الملفات
| الملف | جديد/تعديل | الوظيفة |
|---|---|---|
| `database/migrations/2026_12_11_010000_create_texts_table.php` | جديد | جدول `texts` |
| `database/settings/2026_12_11_010100_add_panel_brand_colors.php` | جديد | `appearance.panel_brand_colors` = true |
| `Modules/System/module.json` | تعديل | `files: app/helpers.php` |
| `Modules/System/app/helpers.php` | جديد | `t()` |
| `Modules/System/app/Models/Text.php` · `Support/Texts.php` | جديد | الموديل + الكاش |
| `Modules/System/app/Console/SyncTextsCommand.php` | جديد | `texts:sync` |
| `Modules/System/app/Filament/Resources/Texts/*` | جديد | **الإعدادات ← النصوص** |
| `Modules/System/app/Support/Brand.php` | جديد | بيانات الهوية + CSS ألوان اللوحة |
| `Modules/System/app/Mail/SystemMessage.php` + `resources/views/mail/*` | جديد | قالب الإيميل RTL |
| `Modules/System/app/Providers/SystemServiceProvider.php` | تعديل | views · الأمر · render hook للألوان |
| `ManageMail.php` · `ManageAppearance.php` · `AppearanceSettings.php` · `ActivityLogResource.php` | تعديل | رسالة التجربة بالقالب · خيار ألوان اللوحة · سجل "النصوص" |

## الأوامر
```bash
cd ~/elkhodary-dev
git status --short     # لازم فاضي
find Modules/System database/migrations database/settings -name "*.php" ! -name "*.blade.php" -exec php -l {} \; | grep -v "^No syntax"; echo "lint done"
composer dump-autoload
php artisan migrate
php artisan shield:generate --all --panel=admin     # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan optimize:clear
php artisan texts:sync
```

## الاختبار
1. اللوحة بقت **حمرا** (الأزرار والروابط). المظهر ← اقفل الخيار ← حفظ ← Refresh ← رجعت برتقالي.
2. **الإعدادات ← النصوص**: 5 نصوص (mail.*). عدّل `mail.test.heading` ← حفظ.
3. **البريد ← رسالة تجربة**: القالب الجديد (هيدر كحلي، عربي من اليمين، العنوان المعدّل، الفوتر).
4. النصوص ← "رجوع للافتراضي" ← رسالة تجربة تانية بالعنوان الأصلي.
5. سجل العمليات: نوع **النصوص** (القديم والجديد).
