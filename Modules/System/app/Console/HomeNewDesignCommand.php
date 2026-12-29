<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Content\Models\HomeLayout;

/**
 * FIX-97: نسخة رئيسية جديدة بترتيب التصميم الجديد — من النسخة المنشورة (نفس الكلام والصور والإعدادات).
 * مش بتتنشر ولا بتلمس أي نسخة موجودة: بتظهر في المحتوى ← الرئيسية، تعاينها وتنشرها بنفسك.
 * الترتيب: الواجهة · الأقسام (+ الخدمات وشغلنا كمربعات) · اختار لعربيتك · وصل حديثًا · الخدمات · ليه الخضري · الباقي زي ما هو · التواصل.
 * بيشيل: بوكس الأقسام المتكرر، وبوكس البحث القديم.
 */
class HomeNewDesignCommand extends Command
{
    protected $signature = 'home:new-design {--name=التصميم الجديد — الخضري : اسم النسخة}';

    protected $description = 'نسخة رئيسية جديدة (مش منشورة) بترتيب التصميم الجديد من النسخة المنشورة';

    /** ترتيب الصفوف حسب نوع أول بوكس فيها — اللي مش هنا بييجي بعدهم بترتيبه الأصلي، والتواصل في الآخر */
    public const FIRST = ['hero', 'categories', 'fitment', 'items', 'services', 'why'];

    public const EXTRA = [
        ['icon' => 'wrench', 'title' => 'الخدمات', 'text' => 'زوايا · ترصيص · تجديد جنوط', 'url' => '/services'],
        ['icon' => 'images', 'title' => 'شغلنا', 'text' => 'صور وفيديوهات من المركز', 'url' => '/our-work'],
    ];

    public function handle(): int
    {
        $src = HomeLayout::published();
        if (! $src) {
            $this->error('مفيش نسخة منشورة أنسخ منها.');

            return self::FAILURE;
        }
        $name = trim((string) $this->option('name')) ?: 'التصميم الجديد — الخضري';
        if (HomeLayout::where('name', $name)->exists()) {
            $name .= ' ' . now()->format('Y-m-d H:i');
        }

        $rows = $src->rows()->with('boxes')->orderBy('sort_order')->get()
            ->reject(fn ($r) => $r->boxes->isEmpty() || $r->boxes->every(fn ($b) => $b->type === 'search'))->values();
        $type = fn ($r) => $r->boxes->sortBy('slot')->first()->type;

        $picked = [];
        $seenCats = false;
        foreach ($rows as $r) {
            if ($type($r) === 'categories') {
                if ($seenCats) {
                    continue;   // الأقسام المتكررة
                }
                $seenCats = true;
            }
            $picked[] = $r;
        }
        $rank = function ($r) use ($type, $picked) {
            $t = $type($r);
            $i = array_search($t, self::FIRST, true);
            $first = collect($picked)->first(fn ($x) => $type($x) === $t);   // أول صف من النوع ده بس اللي بيطلع لفوق

            return match (true) {
                $i !== false && $first === $r => $i,
                $t === 'contact' => 1000,
                default => 100 + array_search($r, $picked, true),
            };
        };
        usort($picked, fn ($a, $b) => $rank($a) <=> $rank($b));

        $layout = DB::transaction(function () use ($picked, $name) {
            $copy = HomeLayout::create(['name' => $name, 'is_template' => false, 'is_published' => false]);
            foreach ($picked as $n => $row) {
                $newRow = $copy->rows()->create(['preset' => $row->preset, 'background' => $row->background, 'sort_order' => $n + 1]);
                foreach ($row->boxes as $box) {
                    $data = $box->only(['slot', 'type', 'settings', 'devices', 'starts_at', 'ends_at', 'mobile_sort', 'is_visible']);
                    if ($box->type === 'categories') {
                        $s = (array) $data['settings'];
                        $urls = array_column((array) ($s['extra'] ?? []), 'url');
                        foreach (self::EXTRA as $x) {
                            if (! in_array($x['url'], $urls, true)) {
                                $s['extra'][] = $x;
                            }
                        }
                        $s['icon_size'] = 'md';
                        $data['settings'] = $s;
                    }
                    $newRow->boxes()->create($data);
                }
            }

            return $copy;
        });

        $this->info("✓ اتعملت نسخة \"{$layout->name}\" (رقم {$layout->id}) — مش منشورة.");
        foreach ($layout->rows()->with('boxes')->orderBy('sort_order')->get() as $r) {
            $this->line('  ' . $r->sort_order . '. ' . $r->boxes->pluck('type')->implode(' + '));
        }
        $this->line('عاينها: ' . rtrim(url('/'), '/') . '/?preview=' . $layout->id . '  (وإنت داخل اللوحة)');
        $this->line('وانشرها من: المحتوى > الرئيسية > زرار "النشر" جنب النسخة.');

        return self::SUCCESS;
    }
}
