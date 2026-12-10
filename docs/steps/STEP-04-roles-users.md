# STEP 04 — الأدوار والمستخدمين + حماية آخر مطوّر

## الملفات
| الملف | جديد/تعديل | الوظيفة |
|---|---|---|
| `database/migrations/2026_12_11_000000_add_status_to_users_table.php` | جديد | `is_active` + `last_login_at` |
| `app/Models/User.php` | تعديل (كامل) | `canAccessPanel` = مفعّل + عنده دور · `isDeveloper()` · حماية آخر مطوّر (deleting/updating) |
| `Modules/System/app/Support/Roles.php` | جديد | أسماء الأدوار وتسمياتها العربي |
| `Modules/System/database/seeders/RolesSeeder.php` | جديد | مدير + إدخال بيانات — بيضيف الناقص بس |
| `Modules/System/app/Filament/Resources/Users/*` | جديد | **النظام ← المستخدمين** |
| `Modules/System/app/Filament/Concerns/LogsUserChanges.php` | جديد | تسجيل الإضافة والتعديل والأدوار |
| `Modules/System/app/Providers/SystemServiceProvider.php` | تعديل | آخر دخول · تسجيل الحذف |
| `Modules/System/app/Filament/Widgets/SystemStatusWidget.php` | تعديل | `HasWidgetShield` (إدخال البيانات ما يشوفهوش) |
| `Modules/System/app/Filament/Resources/ActivityLogs/ActivityLogResource.php` | تعديل | أنواع السجل: المستخدمين · البريد |
| `routes/console.php` | تعديل | `app:create-developer` |
| `database/settings/2026_12_11_000100_brand_colors.php` | جديد | أحمر `#C8102E` + كحلي `#1B2A4A` (لو لسه الافتراضي) |
| `docs/03` §3.1ز · `docs/04` · `docs/05` | تعديل | |

## الأوامر
```bash
cd ~/elkhodary-dev
git status --short          # لازم فاضي (STEP 03 متعملها commit)
for f in app/Models/User.php routes/console.php database/migrations/2026_12_11_000000_add_status_to_users_table.php database/settings/2026_12_11_000100_brand_colors.php Modules/System/app/Support/Roles.php Modules/System/database/seeders/RolesSeeder.php Modules/System/app/Filament/Concerns/LogsUserChanges.php Modules/System/app/Providers/SystemServiceProvider.php Modules/System/app/Filament/Widgets/SystemStatusWidget.php Modules/System/app/Filament/Resources/ActivityLogs/ActivityLogResource.php Modules/System/app/Filament/Resources/Users/*.php Modules/System/app/Filament/Resources/Users/Pages/*.php; do php -l "$f"; done
composer dump-autoload
php artisan migrate
php artisan shield:generate --all --panel=admin          # No
php artisan db:seed --class="Modules\System\Database\Seeders\RolesSeeder"
php artisan optimize:clear
php artisan permission:show 2>/dev/null | head -5 || true
```

## الاختبار
1. **النظام ← المستخدمين**: حسابك ظاهر (مطوّر · مفعّل · آخر دخول).
2. افتح حسابك: خانة "مفعّل" مقفولة · شيل دور المطوّر ← **يرفض** (آخر مطوّر) · مفيش زرار حذف.
3. اعمل مستخدم **مدير** تجريبي (إيميل تاني) ← اخرج وادخل بيه (من متصفح خاص):
   يشوف الإعدادات والمستخدمين والسجل · **ما يشوفش** الأدوار ولا حسابك ولا دور المطوّر في القايمة.
4. اعمل مستخدم **إدخال بيانات** ← يدخل على لوحة فاضية (من غير حالة النظام).
5. **وقّف** المدير التجريبي وهو داخل ← أول ما يعمل refresh يطلع 403، وما يقدرش يدخل تاني.
6. **سجل العمليات**: إضافة/تعديل/أدوار/باسورد "اتغيّرت"/حذف.
7. **المظهر**: الألوان بقت أحمر وكحلي (لو ما كنتش غيّرتها).

## الرجوع
`git revert <commit>` + `php artisan migrate:rollback --step=1` (أعمدة users). الأدوار: من اللوحة.
