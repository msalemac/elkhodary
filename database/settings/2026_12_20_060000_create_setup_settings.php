<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** W-2: معالج الإعداد — موقع فيه أصناف أو مستخدمين كتير = متظبط قبل كده (المعالج ما يفتحش لوحده) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $used = rescue(fn () => DB::table('items')->exists() || DB::table('users')->count() > 1, false, false);
        $this->migrator->add('setup.completed', $used);
        $this->migrator->add('setup.generated_at', null);
    }
};
