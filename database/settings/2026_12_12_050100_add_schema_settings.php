<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 20: بيانات المحل لجوجل (Schema LocalBusiness) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.schema_enabled', true);
        $this->migrator->add('seo.business_type', 'TireShop');
        $this->migrator->add('seo.geo_lat', null);
        $this->migrator->add('seo.geo_lng', null);
        $this->migrator->add('seo.noindex_filtered', true);
    }
};
