<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Category;

/**
 * سيو مبدئي للأقسام الرئيسية (STEP 20) — بيكتب في الخانات الفاضية بس، ومش بيلمس أي حاجة اتكتبت.
 *   php artisan db:seed --class="Modules\Catalog\Database\Seeders\CategorySeoSeeder"
 */
class CategorySeoSeeder extends Seeder
{
    public function run(): void
    {
        $n = 0;
        foreach (Category::query()->whereNull('parent_id')->get() as $c) {
            $changed = false;
            if (blank($c->meta_title)) {
                $c->meta_title = mb_substr($c->name . ' بالإسماعيلية — جديد واستيراد', 0, 70);
                $changed = true;
            }
            if (blank($c->meta_description)) {
                $c->meta_description = mb_substr($c->name . ' جديد واستيراد في مركز الخضري بالإسماعيلية: صور حقيقية وكود لكل صنف وتقرير فحص للاستيراد، وشحن لكل المحافظات. اسأل على واتساب.', 0, 300);
                $changed = true;
            }
            if ($changed) {
                $c->saveQuietly();
                $n++;
            }
        }
        $this->command?->info("✔ سيو مبدئي لـ {$n} قسم رئيسي (الفاضي بس) — راجعه من المعرض ← الأقسام ← السيو");
    }
}
