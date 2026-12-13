<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** L-2: الشركات والأساطيل — مقفول */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fleet.enabled', false);
        $this->migrator->add('fleet.title', 'خدمة الشركات والأساطيل');
        $this->migrator->add('fleet.intro', 'عندك أسطول عربيات؟ أسعار تعاقد، وسجل لكل عربية، وتقرير شهري بالشغل اللي اتعمل.');
        $this->migrator->add('fleet.points', ['أسعار تعاقد ثابتة', 'أولوية في المواعيد', 'سجل لكل عربية', 'تقرير شهري', 'دفع شهري أو آجل']);
    }
};
