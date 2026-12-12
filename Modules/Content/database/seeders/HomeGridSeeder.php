<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Support\HomeGrid;

/**
 * الرئيسية الافتراضية (نفس النموذج المعتمد) + قالب منها — بيشتغل لو مفيش ولا نسخة بس.
 *   php artisan db:seed --class="Modules\Content\Database\Seeders\HomeGridSeeder"
 */
class HomeGridSeeder extends Seeder
{
    public function run(): void
    {
        $layout = HomeGrid::seedDefault();
        $this->command?->info($layout ? '✔ الرئيسية الافتراضية اتعملت واتنشرت + قالب منها' : '• فيه نسخ موجودة — ما اتغيّرش حاجة');
    }
}
