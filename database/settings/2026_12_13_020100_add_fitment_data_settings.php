<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 23: بيانات العربيات */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.data_source', 'ankusi');
        $this->migrator->add('fitment.show_credit', true);
        $this->migrator->add('fitment.last_import_at', null);
        $this->migrator->add('fitment.last_import_version', null);
        $this->migrator->add('fitment.last_import_summary', null);
    }
};
