<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\HomeBlock;
use Modules\Content\Support\HomeBlocks;

/**
 * البلوكات الافتراضية للرئيسية — بتتعمل **بس لو الجدول فاضي** (عمرها ما بتلمس بلوكات اتعدّلت).
 * php artisan db:seed --class="Modules\Content\Database\Seeders\HomeBlocksSeeder"
 */
class HomeBlocksSeeder extends Seeder
{
    public function run(): void
    {
        if (HomeBlock::query()->exists()) {
            $this->command?->info('الرئيسية فيها بلوكات بالفعل — مفيش تغيير.');

            return;
        }

        foreach (HomeBlocks::defaults() as $i => $row) {
            HomeBlock::create($row + ['sort' => $i + 1, 'is_active' => true]);
        }

        $this->command?->info('اتعملت ' . count(HomeBlocks::defaults()) . ' بلوكات افتراضية.');
    }
}
