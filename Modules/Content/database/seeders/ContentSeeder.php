<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\MenuItem;
use Modules\Content\Models\Page;

/**
 * صفحات أساسية (مسودات — بتتنشر بعد ما المحتوى يتكتب) + روابطها في الفوتر.
 * آمن تشغّله أكتر من مرة: مش بيكرر ولا بيغيّر أي حاجة اتعدّلت.
 *   php artisan db:seed --class="Modules\Content\Database\Seeders\ContentSeeder"
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'من-نحن' => ['من نحن', 'heroicon-o-information-circle', '<p>اكتب هنا نبذة عن المركز: بدأ امتى، بيقدّم إيه، وليه العملاء بيثقوا فيه.</p>'],
            'الضمان-والاستبدال' => ['الضمان والاستبدال', 'heroicon-o-shield-check', '<p>اكتب هنا سياسة الضمان والاستبدال: المدة، الشروط، وإزاي العميل يطلبه.</p>'],
            'سياسة-الخصوصية' => ['سياسة الخصوصية', 'heroicon-o-lock-closed', '<p>اكتب هنا إزاي بنتعامل مع بيانات العملاء (الاسم، التليفون) ومش بنشاركها مع حد.</p>'],
        ];

        $sort = (int) MenuItem::where('menu', 'footer')->max('sort');
        foreach ($pages as $slug => [$title, $icon, $content]) {
            $page = Page::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'content' => $content,
                'is_published' => false,          // مسودة لحد ما المحتوى الحقيقي يتكتب
            ]);

            MenuItem::firstOrCreate(
                ['menu' => 'footer', 'type' => 'page', 'page_id' => $page->id],
                ['label' => $title, 'icon' => $icon, 'is_visible' => true, 'sort' => ++$sort],
            );
        }

        $this->command?->info('✔ 3 صفحات (مسودة) + روابطها في الفوتر — بتظهر أول ما الصفحة تتنشر');
    }
}
