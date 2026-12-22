<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-76: إخفاء طرق الدفع وزرار التقييم من الفوتر (كانوا بيظهروا دايمًا) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.footer_show_payments', true);
        $this->migrator->add('appearance.footer_show_review', true);
    }
};
