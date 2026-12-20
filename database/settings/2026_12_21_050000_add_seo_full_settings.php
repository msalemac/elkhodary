<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** SEO-1: قوالب العناوين والوصف لكل نوع صفحة · Schema للأصناف · Schema إضافي · سجل 404 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.templates', [
            'item' => ['title' => '{title} — {code}', 'description' => '{summary}'],
            'category' => ['title' => '{name}', 'description' => '{description}'],
            'service' => ['title' => '{name}', 'description' => '{summary}'],
            'page' => ['title' => '{title}', 'description' => ''],
        ]);
        $this->migrator->add('seo.product_schema', true);
        $this->migrator->add('seo.extra_schema', []);
        $this->migrator->add('seo.log_404', true);
    }
};
