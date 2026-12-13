<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** L-1: بيع طقمك القديم — مقفول */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('trade_in.enabled', false);
        $this->migrator->add('trade_in.intro', 'عندك طقم جنوط أو كاوتش مش محتاجه؟ ابعتلنا صوره ومقاسه، وهنرد عليك بعرض سعر.');
        $this->migrator->add('trade_in.max_photos', 6);
    }
};
