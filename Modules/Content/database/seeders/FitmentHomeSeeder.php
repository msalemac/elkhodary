<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\HomeBox;

/**
 * 🛞 بوكس البحث القديم في الرئيسية ← "اختار لعربيتك" (STEP 25 — 01 §11/§12: البحث القديم اتلغى).
 * بيغيّر النوع بس في كل النسخ (المنشورة والقوالب) — الصف والمكان والأجهزة زي ما هم. آمن تشغّله أكتر من مرة.
 *   php artisan db:seed --class="Modules\Content\Database\Seeders\FitmentHomeSeeder"
 */
class FitmentHomeSeeder extends Seeder
{
    public function run(): void
    {
        $n = HomeBox::query()->where('type', 'search')->update(['type' => 'fitment', 'settings' => json_encode(['title' => 'اختار لعربيتك'], JSON_UNESCAPED_UNICODE)]);
        $this->command?->info("✔ {$n} بوكس بحث اتحوّل لـ \"اختار لعربيتك\"");
    }
}
