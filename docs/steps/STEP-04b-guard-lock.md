# STEP 04b — قفل خانة الحارس + موديل صلاحيات آمن (#34)

## الملفات
| الملف | التعديل |
|---|---|
| `app/Models/Permission.php` | جديد: بيصحّح `guard_name` لـ `web` في `firstOrCreate` وفي أي حفظ |
| `app/Providers/AppServiceProvider.php` | `register`: موديل الصلاحيات = `App\Models\Permission` · `boot`: خانة `guard_name` مقفولة على `web` |
| `docs/03` · `docs/05` (#34، #35) | |

## التنضيف (مرة واحدة)
```bash
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$DB = Illuminate\Support\Facades\DB::class; $guards = array_keys(config("auth.guards"));
$p = $DB::table("permissions")->whereNotIn("guard_name", $guards)->pluck("id");
$DB::table("role_has_permissions")->whereIn("permission_id",$p)->delete();
$DB::table("model_has_permissions")->whereIn("permission_id",$p)->delete();
$DB::table("permissions")->whereIn("id",$p)->delete();
$r = $DB::table("roles")->whereNotIn("guard_name", $guards)->pluck("id");
$DB::table("model_has_roles")->whereIn("role_id",$r)->delete();
$DB::table("role_has_permissions")->whereIn("role_id",$r)->delete();
$DB::table("roles")->whereIn("id",$r)->delete();
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
echo "صلاحيات اتمسحت: ", count($p), " · أدوار اتمسحت: ", count($r), PHP_EOL;
echo "الأدوار دلوقتي: ", $DB::table("roles")->get(["name","guard_name"])->map(fn($x)=>"$x->name($x->guard_name)")->implode(" · "), PHP_EOL;'
```
