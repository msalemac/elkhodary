<?php

namespace Modules\Services\Support;

use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;
use Modules\System\Support\Demo;

/**
 * 🧪 البيانات التجريبية للخدمات والمحتوى — مجموعة لكل خطوة:
 *   services (S-2: بلوكات لخدمة من كل قسم — بس لو بلوكاتها فاضية، وبترجع فاضية مع demo:clear)
 */
final class ServicesDemo
{
    public static function blocks(?\Illuminate\Console\Command $cmd = null): void
    {
        $n = 0;
        foreach (ServiceCategory::query()->orderBy('sort_order')->get() as $cat) {
            $s = Service::query()->where('service_category_id', $cat->id)->orderBy('sort_order')->first();
            if (! $s || filled($s->blocks)) {
                continue;
            }
            Demo::attr($s, 'blocks', [
                ['type' => 'heading', 'data' => ['text' => 'إمتى تحتاج ' . $s->name . '؟', 'level' => 'h2']],
                ['type' => 'bullets', 'data' => ['style' => 'check', 'items' => "العربية بتشد يمين أو شمال\nالدريكسيون مش مستقيم والعربية ماشية دغري\nالكاوتش بيتاكل من جنب\nبعد تغيير العفشة أو الكاوتش"]],
                ['type' => 'bullets', 'data' => ['title' => 'خطوات الزيارة', 'style' => 'steps', 'items' => "بنكشف على العربية والكاوتش\nبنركّب الحساسات ونقرا الزوايا قبل\nبنظبط وبنقرا بعد\nبنسلّمك تقرير قبل وبعد"]],
                ['type' => 'faq', 'data' => ['title' => 'أسئلة', 'items' => [
                    ['q' => 'الخدمة بتاخد قد إيه؟', 'a' => 'حوالي ' . ($s->duration ?: 'نص ساعة') . ' حسب حالة العربية.'],
                    ['q' => 'محتاج أحجز قبلها؟', 'a' => 'مش لازم، بس الحجز على واتساب بيوفّر عليك الانتظار.'],
                ]]],
                ['type' => 'cta', 'data' => ['title' => 'عايز تحجز؟', 'text' => 'ابعتلنا نوع العربية وهنقولك المعاد.', 'button' => 'احجز على واتساب']],
            ]);
            $n++;
        }
        $cmd?->line("   بلوكات لـ {$n} خدمات (تجريبي)");
    }
}
