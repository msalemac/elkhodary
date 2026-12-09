<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $hours = [];
        foreach (['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $hours[] = ['day' => $day, 'open' => true, 'from' => '10:00', 'to' => '22:00'];
        }

        $this->migrator->add('contact.phones', []);
        $this->migrator->add('contact.whatsapp_button_enabled', true);
        $this->migrator->add('contact.whatsapp_numbers', []);
        $this->migrator->add('contact.emails', []);
        $this->migrator->add('contact.address', 'الإسماعيلية — شارع الغابة');
        $this->migrator->add('contact.map_url', null);
        $this->migrator->add('contact.map_embed_url', null);
        $this->migrator->add('contact.working_hours', $hours);
        $this->migrator->add('contact.hours_note', null);
    }
};