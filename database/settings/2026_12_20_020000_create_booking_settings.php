<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** B-1: الحجز أونلاين — مقفول */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('booking.enabled', false);
        $this->migrator->add('booking.default_capacity', 8);
        $this->migrator->add('booking.days_ahead', 14);
        $this->migrator->add('booking.allow_today', false);
        $this->migrator->add('booking.closed_weekdays', [5]);   // الجمعة
        $this->migrator->add('booking.intro', 'اختار الخدمة واليوم اللي يناسبك، وهنكلّمك نأكد معاك الميعاد بالظبط.');
        $this->migrator->add('booking.confirm_template', 'أهلًا {name}، ميعادك في مركز الخضري اتأكد: {when} — {services}. رقم الحجز {number}. لو حصل أي تغيير كلّمنا.');
    }
};
