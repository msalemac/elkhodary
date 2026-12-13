<?php

namespace Modules\Services\Support;

use Modules\Services\Models\Service;
use Modules\Services\Models\ServiceCategory;
use Modules\System\Support\Demo;

/**
 * 🧪 البيانات التجريبية للخدمات والمحتوى — مجموعة لكل خطوة:
 *   services (S-2: بلوكات لخدمة من كل قسم — بس لو بلوكاتها فاضية، وبترجع فاضية مع demo:clear)
 *   team     (S-3: 4 أعضاء "تجريبي —")
 *   gallery  (S-5: 6 شغلانات "تجريبي —" بصور ملوّنة بتتعمل وقتها (storage/app/public/jobs/demo) مربوطة بخدمات وأصناف تجريبية)
 *   faq      (S-4: 6 أسئلة منشورة "تجريبي —" مربوطة بخدمات وبقسم الكاوتش/الجنوط عشان تجرّب "أسئلة مرتبطة")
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

    public static function team(?\Illuminate\Console\Command $cmd = null): void
    {
        $rows = [['تجريبي — أ. محمود', 'مدير المركز', 22], ['تجريبي — م. أحمد', 'فني ضبط زوايا (Hunter)', 12],
            ['تجريبي — كريم', 'فني ترصيص وكاوتش', 8], ['تجريبي — سامح', 'تجديد جنوط ولحام أرجون', 10]];
        foreach ($rows as $k => [$name, $role, $years]) {
            Demo::firstOrCreate(\Modules\Services\Models\TeamMember::class, ['name' => $name], [], [
                'role' => $role, 'years' => $years, 'is_visible' => true, 'sort_order' => $k + 1,
                'bio' => 'نبذة تجريبية — اكتب هنا سطرين عن الخبرة والتخصص.',
            ]);
        }
        $cmd?->line('   4 أعضاء فريق (تجريبي)');
    }

    public static function faq(?\Illuminate\Console\Command $cmd = null): void
    {
        $cat = Demo::firstOrCreate(\Modules\Services\Models\FaqCategory::class, ['slug' => 'تجريبي-اسئلة'], ['name' => 'تجريبي — أسئلة', 'icon' => 'question', 'sort_order' => 99]);
        $catalog = 'Modules\\Catalog\\Models\\Category';
        $links = Service::query()->visible()->orderBy('sort_order')->limit(4)->pluck('id')->map(fn ($id) => ['service_id' => $id])->all();
        foreach (['tires', 'rims'] as $key) {
            if (class_exists($catalog) && ($id = $catalog::query()->where('key', $key)->value('id'))) {
                $links[] = ['category_id' => $id];
            }
        }
        foreach ($links as $k => $link) {
            Demo::firstOrCreate(\Modules\Services\Models\Faq::class, ['question' => 'تجريبي — سؤال مرتبط رقم ' . ($k + 1) . '؟'], [], $link + [
                'faq_category_id' => $cat->id, 'answer' => '<p>إجابة تجريبية — بتظهر تحت "أسئلة مرتبطة" في صفحة الخدمة أو القسم.</p>',
                'is_published' => true, 'sort_order' => $k + 1,
            ]);
        }
        $cmd?->line('   ' . count($links) . ' أسئلة منشورة (تجريبي)');
    }

    public static function gallery(?\Illuminate\Console\Command $cmd = null): void
    {
        $items = \Illuminate\Support\Facades\DB::table('demo_records')->where('kind', 'model')
            ->where('record_type', 'Modules\\Catalog\\Models\\Item')->pluck('record_id')->values();
        $services = Service::query()->visible()->orderBy('sort_order')->pluck('id')->values();
        // H-2: عربيات من "اختار لعربيتك" (لو البيانات متحمّلة) عشان الشغل يظهر في نتيجتها
        $carIds = rescue(fn () => \Illuminate\Support\Facades\DB::table('cars')->inRandomOrder()->limit(6)->pluck('id')->values()->all(), [], false);
        $cars = ['هيونداي توسان 2020', 'تويوتا كورولا 2018', 'كيا سبورتاج 2022', 'نيسان صني 2019', 'شيفروليه أوبترا 2021', 'MG ZS 2023'];
        $colors = [[220, 38, 38], [24, 24, 27], [14, 165, 233], [234, 88, 12], [22, 163, 74], [124, 58, 237]];
        foreach ($cars as $k => $car) {
            $imgs = [];
            for ($n = 0; $n < 3; $n++) {
                if ($path = self::placeholder("jobs/demo/job-{$k}-{$n}.jpg", $colors[($k + $n) % 6])) {
                    $imgs[] = $path;
                }
            }
            Demo::firstOrCreate(\Modules\Services\Models\InstalledJob::class, ['title' => 'تجريبي — شغلانة ' . ($k + 1)], [], [
                'car_label' => $car, 'summary' => 'وصف تجريبي — اكتب هنا اللي اتعمل للعربية.', 'images' => $imgs,
                'service_id' => $services[$k % max(1, $services->count())] ?? null, 'item_id' => $items[$k] ?? null,
                'done_at' => now()->subDays($k * 9)->toDateString(), 'is_visible' => true, 'is_featured' => $k < 4,
                'consent' => true, 'consent_note' => 'تجريبي', 'car_id' => $carIds[$k] ?? null,
            ]);
        }
        $cmd?->line('   6 شغلانات (تجريبي)' . (function_exists('imagecreatetruecolor') ? ' بصور' : ' — GD مش موجود: من غير صور'));
    }

    /** صورة ملوّنة 1200×800 (تدرّج + دواير) — مكانها على قرص public */
    private static function placeholder(string $path, array $rgb): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        if ($disk->exists($path)) {
            return $path;
        }
        $w = 1200;
        $h = 800;
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $f = 1 - $y / $h * 0.55;
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, (int) ($rgb[0] * $f), (int) ($rgb[1] * $f), (int) ($rgb[2] * $f)));
        }
        $white = imagecolorallocatealpha($im, 255, 255, 255, 90);
        imagefilledellipse($im, 600, 420, 520, 520, $white);
        imagefilledellipse($im, 600, 420, 300, 300, imagecolorallocatealpha($im, 0, 0, 0, 70));
        imagefilledellipse($im, 600, 420, 90, 90, $white);
        ob_start();
        imagejpeg($im, null, 78);
        $disk->put($path, (string) ob_get_clean());
        imagedestroy($im);

        return $path;
    }
}
