# STEP 04a — تصحيح اسم الحارس في الأدوار (#34)

## السبب
دور اتعمل من **الأدوار** واتكتب في **اسم الحارس** اسم عربي بدل `web` ← الحذف بيقع:
`Class name must be a valid object or a string`.

## الملفات
| الملف | التعديل |
|---|---|
| `app/Providers/AppServiceProvider.php` | `Role::saving`: أي `guard_name` مش موجود في `config/auth.php` ← `web` |
| `docs/03` · `docs/05` (#34) | |

## مسح الدور البايظ (مرة واحدة)
```bash
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$bad = Illuminate\Support\Facades\DB::table("roles")->whereNotIn("guard_name", array_keys(config("auth.guards")));
echo "هيتمسح: ", $bad->pluck("name")->implode(", ") ?: "مفيش", PHP_EOL;
$ids = $bad->pluck("id");
Illuminate\Support\Facades\DB::table("model_has_roles")->whereIn("role_id",$ids)->delete();
Illuminate\Support\Facades\DB::table("role_has_permissions")->whereIn("role_id",$ids)->delete();
Illuminate\Support\Facades\DB::table("roles")->whereIn("id",$ids)->delete();
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); echo "تم", PHP_EOL;'
```
