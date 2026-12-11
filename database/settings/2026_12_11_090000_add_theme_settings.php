<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/* STEP 12a — شكل اللوحة والموقع (الخط وحجمه، الحواف، الظلال، الأيقونات، ألوان المجموعات) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $add = fn (string $name, mixed $value) => $this->migrator->add("appearance.{$name}", $value);

        $add('panel_font', 'cairo');
        $add('panel_font_size', 'md');
        $add('panel_radius', 'medium');
        $add('panel_shadow', 'soft');
        $add('panel_icon_style', 'tile');
        $add('panel_icon_weight', 'duotone');
        $add('panel_sidebar_collapsible', true);
        $add('panel_group_colors', []);
        $add('site_font_size', 'md');
        $add('site_radius', 'medium');
        $add('site_shadow', 'soft');
    }
};
