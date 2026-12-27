<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * FIX-92: صندوق "اختار لعربيتك" اتشال من فوق صفحات الأقسام (كان بياخد شاشة قبل العنوان على الموبايل)
 * ومكانه سطر صغير. الزرار العائم زي ما هو. ينفع ترجّعه من: اللوحة ← اختار لعربيتك ← يظهر في.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('fitment.widget_places', function ($places) {
            $places = array_values(array_diff((array) $places, ['categories']));
            if (! in_array('categories_line', $places, true)) {
                $places[] = 'categories_line';
            }

            return $places;
        });
    }
};
