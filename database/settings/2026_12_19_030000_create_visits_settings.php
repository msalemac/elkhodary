<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** V-1: سجل العربية والزيارات — مقفول */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('visits.enabled', false);
        $this->migrator->add('visits.next_months', 3);
        $this->migrator->add('visits.next_km', 5000);
        $this->migrator->add('visits.toe_unit', 'deg');
        $this->migrator->add('visits.show_readings', true);
        $this->migrator->add('visits.report_note', 'شكرًا لزيارتك مركز الخضري. لو حسّيت بأي شد أو رعشة كلّمنا على طول.');
        $this->migrator->add('visits.wa_template', 'أهلًا {name}، ده تقرير زيارة عربيتك {car} في مركز الخضري: {link}');
    }
};
