<?php

namespace Modules\Services\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\Page;

/**
 * صفحة "من نحن" بالبلوكات (S-3) — بيملا البلوكات بس لو فاضية (آمن أكتر من مرة)
 * الأماكن اللي فيها "(اكتب هنا …)" تتعدّل من الصفحات الثابتة ← من نحن ← البلوكات
 *   php artisan db:seed --class="Modules\Services\Database\Seeders\AboutSeeder"
 */
class AboutSeeder extends Seeder
{
    public function run(): void
    {
        $page = Page::query()->where('slug', 'من-نحن')->first();
        if (! $page) {
            $this->command?->warn('صفحة من-نحن مش موجودة — شغّل ContentSeeder الأول');

            return;
        }
        if (filled($page->blocks)) {
            $this->command?->info('• من نحن فيها بلوكات بالفعل — ما اتغيّرش حاجة');

            return;
        }
        $page->blocks = [
            ['type' => 'stats', 'data' => ['title' => null, 'items' => [
                ['source' => 'years', 'value' => null, 'suffix' => '+', 'label' => 'سنة خبرة (اكتب سنة البداية)'],
                ['source' => 'services', 'value' => null, 'suffix' => '', 'label' => 'خدمة في مكان واحد'],
                ['source' => 'items', 'value' => null, 'suffix' => '+', 'label' => 'صنف معروض دلوقتي'],
            ]]],
            ['type' => 'bullets', 'data' => ['title' => 'ليه تتعامل معانا؟', 'style' => 'check', 'items' => "أجهزة Hunter الأمريكية لضبط الزوايا\nكل طقم استيراد بتقرير فحص وصور حقيقية وكود\nتقرير قبل وبعد مع كل ضبط زوايا\n(اكتب هنا: الضمان اللي بتقدّموه)"]],
            ['type' => 'team', 'data' => ['title' => 'فريقنا', 'limit' => null]],
            ['type' => 'payments', 'data' => ['title' => null]],
            ['type' => 'map', 'data' => ['title' => 'زورنا في الإسماعيلية', 'hours' => true, 'map' => true]],
            ['type' => 'cta', 'data' => ['title' => 'عندك سؤال؟', 'text' => 'ابعتلنا نوع العربية والمقاس وهنرد عليك.', 'button' => null, 'url' => null]],
        ];
        $page->save();
        $this->command?->info('✔ من نحن: 6 بلوكات (أرقام · ليه إحنا · الفريق · الدفع · الخريطة · تواصل) — عدّل "(اكتب هنا)"');
    }
}
