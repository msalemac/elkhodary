<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.title_format', '{page} | {site}');
        $this->migrator->add('seo.home_title', null);
        $this->migrator->add('seo.default_description', null);
        $this->migrator->add('seo.og_image', null);
        $this->migrator->add('seo.indexing_enabled', true);
        $this->migrator->add('seo.ga4_id', null);
        $this->migrator->add('seo.gtm_id', null);
        $this->migrator->add('seo.facebook_pixel_id', null);
        $this->migrator->add('seo.google_verification', null);
        $this->migrator->add('seo.bing_verification', null);
    }
};
