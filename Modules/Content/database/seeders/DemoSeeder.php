<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\HomeBlock;
use Modules\Content\Models\MenuItem;
use Modules\Content\Models\Page;
use Modules\Content\Models\Redirect;
use Modules\System\Support\Demo;

/** بيانات تجريبية: المحتوى (بيتشغّل من demo:seed) */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $faq = Demo::firstOrCreate(Page::class, ['slug' => 'الأسئلة-الشائعة'], [
            'title' => 'الأسئلة الشائعة',
            'is_published' => true,
            'meta_description' => 'إجابات أشهر أسئلة العملاء عن الجنوط والكاوتش وضبط الزوايا في مركز الخضري.',
            'content' => '<h2>هل الأسعار ظاهرة على الموقع؟</h2><p>الأسعار بتتغيّر باستمرار، فابعتلنا على واتساب بكود القطعة ونرد عليك بالسعر والمتاح فورًا.</p>'
                . '<h2>إزاي أعرف الجنط يركب على عربيتي؟</h2><p>المهم 3 حاجات: القطر، والأبعاد (PCD)، والأوفست. ابعت موديل عربيتك وسنتها ونقولك المناسب، أو تعالى المركز ونقيسلك.</p>'
                . '<h2>الجنوط الاستيراد فيها ضمان؟</h2><p>كل طقم بيتفحص قبل البيع، وبيتسلّم بتقرير فحص لو متاح. تفاصيل الضمان في صفحة الضمان والاستبدال.</p>'
                . '<h2>بتعملوا ضبط زوايا وترصيص؟</h2><p>أيوه، بأجهزة Hunter، ومع أي طقم جنوط أو كاوتش جديد.</p>',
        ]);

        $pay = Demo::firstOrCreate(Page::class, ['slug' => 'طرق-الدفع'], [
            'title' => 'طرق الدفع',
            'is_published' => true,
            'content' => '<p>الدفع في المركز كاش أو فيزا، أو تحويل (إنستاباي / محفظة) قبل الحجز.</p><ul><li>الحجز بعربون والباقي عند الاستلام.</li><li>التقسيط متاح على بعض الأصناف.</li></ul>',
        ]);

        $sort = (int) MenuItem::where('menu', 'footer')->max('sort');
        foreach ([[$faq, 'الأسئلة الشائعة', 'question'], [$pay, 'طرق الدفع', 'credit-card']] as [$page, $label, $icon]) {
            if (! MenuItem::where('menu', 'footer')->where('page_id', $page->id)->exists()) {
                Demo::create(MenuItem::class, [
                    'menu' => 'footer', 'label' => $label, 'icon' => $icon, 'type' => 'page',
                    'page_id' => $page->id, 'is_visible' => true, 'sort' => ++$sort,
                ]);
            }
        }

        // بلوك بانر تجريبي في الرئيسية (بعد الأصناف المميزة لو موجودة)
        if (! HomeBlock::where('type', 'banner')->exists()) {
            $after = (int) (HomeBlock::where('type', 'featured')->value('sort') ?? HomeBlock::max('sort'));
            HomeBlock::where('sort', '>', $after)->increment('sort');
            Demo::create(HomeBlock::class, [
                'type' => 'banner', 'title' => 'عرض تجريبي: ضبط زوايا مع أي طقم كاوتش',
                'subtitle' => 'ده بلوك تجريبي — بيتمسح مع "مسح البيانات التجريبية".',
                'background' => 'brand', 'settings' => ['icon' => 'steering-wheel', 'button_label' => 'احجز على واتساب'],
                'is_active' => true, 'sort' => $after + 1,
            ]);
        }

        Demo::firstOrCreate(Redirect::class, ['from_path' => '/offers-2025'], ['to_url' => '/', 'status_code' => 301, 'is_active' => true]);
        Demo::firstOrCreate(Redirect::class, ['from_path' => '/old-faq'], ['to_url' => '/الأسئلة-الشائعة', 'status_code' => 301, 'is_active' => true]);
    }
}
