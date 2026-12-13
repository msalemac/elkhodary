<?php

namespace Modules\Reports\Console;

use Illuminate\Console\Command;
use Modules\Reports\Support\Reports;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * 🔑 reports:sync (R-1): صلاحية لكل تقرير View:Report{Key} — شغّله بعد أي تقرير جديد، وبعده RolesSeeder (بيديها للمدير)
 * التقارير اللي فيها تكلفة (🔒) محتاجة كمان صلاحية "كارت الصنف".
 */
class ReportsSyncCommand extends Command
{
    protected $signature = 'reports:sync';

    protected $description = 'صلاحية لكل تقرير (View:Report…)';

    public function handle(): int
    {
        $guard = config('auth.defaults.guard', 'web');
        $new = 0;
        foreach (Reports::all() as $key => $class) {
            $p = Permission::firstOrCreate(['name' => Reports::permission($key), 'guard_name' => $guard]);
            $new += (int) $p->wasRecentlyCreated;
            $this->line(($p->wasRecentlyCreated ? '  + ' : '  ✓ ') . $p->name . ' — ' . $class::label() . ($class::sensitive() ? ' 🔒' : ''));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info("✔ {$new} صلاحية جديدة من " . count(Reports::all()) . ' تقرير — شغّل RolesSeeder عشان المدير ياخدها');

        return self::SUCCESS;
    }
}
