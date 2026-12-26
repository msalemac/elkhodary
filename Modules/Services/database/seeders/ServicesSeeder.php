<?php

namespace Modules\Services\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Services\Models\Service;
use Modules\Services\Support\ServiceLinks;
use Modules\Services\Models\ServiceCategory;

/**
 * S-1: الأقسام الـ 4 والخدمات الـ 18 (01 §8) — بالأسماء والمدة والأيقونات، والباقي من اللوحة.
 * آمن يتشغّل أكتر من مرة (بالرابط): اللي موجود ما بيتلمسش.
 *   php artisan db:seed --class="Modules\Services\Database\Seeders\ServicesSeeder"
 */
class ServicesSeeder extends Seeder
{
    public const DATA = [
        ['الزوايا والعفشة', 'steering-wheel', 'ضبط الزوايا بجهاز Hunter وكل شغل العفشة والفرامل', [
            ['ضبط زوايا Hunter', '~30 دقيقة', 'crosshair', 'ضبط زوايا العجل الأربع بجهاز Hunter وتقرير قبل وبعد.'],
            ['عفشة', 'حسب الحالة', 'wrench', 'كشف وتغيير قطع العفشة: مقصات، بلي، مساعدين، جلب.'],
            ['خرط طنابير', '~45 دقيقة', 'disc', 'خرط الطنابير لإزالة التموّج والرعشة في الفرامل.'],
            ['خرط طنابير وديسكات الفرامل', '~1 ساعة', 'disc', 'خرط الطنابير أو الديسكات — أمامي أو خلفي أو الاتنين.', [
                ['النوع', true, ['طنابير', 'ديسكات']],
                ['المكان', false, ['أمامي', 'خلفي', 'الاتنين']],
            ]],
            ['فتح وقفل الشاسيه', 'حسب الحالة', 'arrows-out-line-horizontal', 'ضبط الشاسيه بعد الحوادث أو الخبطات.'],
            ['استعدال الأكس الخلفي', 'حسب الحالة', 'hammer', 'استعدال الأكس الخلفي لما العربية تشد أو الكاوتش يتاكل من جنب.'],
        ]],
        ['الكاوتش', 'tire', 'ترصيص وتركيب ولحام الكاوتش', [
            ['ترصيص Hunter', '~20 دقيقة', 'gauge', 'ترصيص الكاوتش بجهاز Hunter عشان الرعشة على السرعات العالية.'],
            ['فك وتركيب', '~20 دقيقة', 'wrench', 'فك وتركيب الكاوتش على الجنط من غير ما يتخدش.'],
            ['لحام كاوتش', '~30 دقيقة', 'fire', 'لحام الكاوتش من جوه بدل الرقعة.'],
            ['البلوف', '~10 دقايق', 'circle-notch', 'تغيير بلوف الكاوتش (عادي أو معدن).'],
        ]],
        ['تجديد الجنوط', 'paint-brush', 'استعدال ولحام وتشكيل ودهان الجنوط', [
            ['استعدال جنوط', 'حسب الحالة', 'hammer', 'استعدال الجنط المضروب أو المعووج.'],
            ['لحام أرجون', 'حسب الحالة', 'fire', 'لحام شروخ الجنط الألومنيوم بالأرجون.'],
            ['تشكيل هاند ميد', 'حسب الشغل', 'sparkle', 'تشكيل وتلميع الجنط يدوي.'],
            ['إزالة خرابيش', 'حسب الحالة', 'paint-brush', 'إزالة خرابيش الرصيف من حرف الجنط.'],
            ['دهان فرن', 'يوم أو أكتر', 'drop', 'دهان الجنط في الفرن باللون اللي تختاره.'],
        ]],
        ['الحساسات TPMS', 'broadcast', 'حساسات ضغط الهوا', [
            ['تكويد حساسات', '~30 دقيقة', 'cpu', 'تكويد الحساسات الجديدة على العربية.'],
            ['برمجة حساسات', '~30 دقيقة', 'cpu', 'برمجة الحساسات بعد تغيير الجنوط.'],
            ['صيانة حساسات', 'حسب الحالة', 'wrench', 'كشف وصيانة الحساسات وتغيير البطارية أو البلف.'],
        ]],
    ];

    public function run(): void
    {
        foreach (self::DATA as $ci => [$catName, $catIcon, $catSummary, $services]) {
            // F-82: بيلاقي القسم برابطه القديم (عربي) أو الجديد (إنجليزي)
            $cat = ServiceLinks::find(ServiceCategory::class, $catName, ServiceLinks::CATEGORIES)
                ?? ServiceCategory::create(['slug' => ServiceLinks::english($catName, ServiceLinks::CATEGORIES), 'name' => $catName, 'icon' => $catIcon,
                    'summary' => $catSummary, 'is_visible' => true, 'sort_order' => $ci + 1]);
            foreach ($services as $si => $row) {
                [$name, $duration, $icon, $summary] = $row;
                $s = ServiceLinks::find(Service::class, $name, ServiceLinks::SERVICES)
                    ?? Service::create(['slug' => ServiceLinks::english($name, ServiceLinks::SERVICES), 'service_category_id' => $cat->id, 'name' => $name,
                        'duration' => $duration, 'icon' => $icon, 'summary' => $summary, 'is_visible' => true, 'sort_order' => $si + 1]);
                if ($s->wasRecentlyCreated && ! empty($row[4])) {
                    foreach ($row[4] as $gi => [$gName, $multiple, $opts]) {
                        $g = $s->optionGroups()->create(['name' => $gName, 'multiple' => $multiple, 'sort_order' => $gi]);
                        foreach ($opts as $oi => $o) {
                            $g->options()->create(['name' => $o, 'sort_order' => $oi]);
                        }
                    }
                }
            }
        }
        $this->command?->info('✔ الخدمات: ' . ServiceCategory::count() . ' أقسام · ' . Service::count() . ' خدمة');
    }
}
