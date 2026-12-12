<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 25: اختار لعربيتك — القيم الافتراضية من الملف 01 §9 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.finder_enabled', true);
        $this->migrator->add('fitment.tabs', ['car', 'tire', 'rim']);
        $this->migrator->add('fitment.allow_adapters', true);
        $this->migrator->add('fitment.allow_spacers', true);
        $this->migrator->add('fitment.offset_margin', 5);
        $this->migrator->add('fitment.inspect_spacer_mm', 20);
        $this->migrator->add('fitment.inspect_upsize', 2);
        $this->migrator->add('fitment.index_model_pages', true);
    }
};
