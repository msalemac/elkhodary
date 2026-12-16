<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** V-2: تذكيرات الضبط + تغذية "اختار لعربيتك" */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('visits.remind_days', 7);
        $this->migrator->add('visits.remind_template', 'أهلًا {name}، ميعاد ضبط زوايا عربيتك {car} قرّب (آخر زيارة {date}). تحب نحجزلك ميعاد في مركز الخضري؟');
        $this->migrator->add('visits.feed_fitment', true);
    }
};
