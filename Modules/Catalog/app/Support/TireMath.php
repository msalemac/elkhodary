<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Settings\FitmentSettings;

/**
 * 🧮 حسابات المقاسات (01 §9.4، §10) — نفس المعادلات في fitment.js (للحساب الفوري في المتصفح).
 *   القطر الكلي = قطر الجنط × 25.4 + 2 × (العرض × النسبة ÷ 100)
 *   العداد: سرعتك الحقيقية لما العداد يقول 100 = 100 × (القطر الجديد ÷ الأصلي)
 *   الارتفاع: (الفرق ÷ 2) مم
 */
final class TireMath
{
    /** مؤشر الحمل ← كجم للفردة */
    public const LOAD = [
        60 => 250, 61 => 257, 62 => 265, 63 => 272, 64 => 280, 65 => 290, 66 => 300, 67 => 307, 68 => 315, 69 => 325,
        70 => 335, 71 => 345, 72 => 355, 73 => 365, 74 => 375, 75 => 387, 76 => 400, 77 => 412, 78 => 425, 79 => 437,
        80 => 450, 81 => 462, 82 => 475, 83 => 487, 84 => 500, 85 => 515, 86 => 530, 87 => 545, 88 => 560, 89 => 580,
        90 => 600, 91 => 615, 92 => 630, 93 => 650, 94 => 670, 95 => 690, 96 => 710, 97 => 730, 98 => 750, 99 => 775,
        100 => 800, 101 => 825, 102 => 850, 103 => 875, 104 => 900, 105 => 925, 106 => 950, 107 => 975, 108 => 1000, 109 => 1030,
        110 => 1060, 111 => 1090, 112 => 1120, 113 => 1150, 114 => 1180, 115 => 1215, 116 => 1250, 117 => 1285, 118 => 1320, 119 => 1360,
        120 => 1400, 121 => 1450, 122 => 1500, 123 => 1550, 124 => 1600, 125 => 1650, 126 => 1700,
    ];

    /** حرف السرعة ← أقصى سرعة كم/س */
    public const SPEED = ['L' => 120, 'M' => 130, 'N' => 140, 'P' => 150, 'Q' => 160, 'R' => 170, 'S' => 180, 'T' => 190,
        'U' => 200, 'H' => 210, 'V' => 240, 'W' => 270, 'Y' => 300, 'Z' => 240];

    public static function settings(): FitmentSettings
    {
        return app(FitmentSettings::class);
    }

    /** "205/55 R16" بأي شكل ← [205, 55, 16] أو null */
    public static function parseSize(?string $s): ?array
    {
        $s = strtoupper(Phone::digits((string) $s));
        if (! preg_match('~(\d{3})\s*[/\\\\\-\s]\s*(\d{2})\s*(?:Z?R|-|/|\s)?\s*(\d{2})~u', $s, $m)) {
            return null;
        }
        [$w, $r, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        return ($w >= 125 && $w <= 355 && $r >= 25 && $r <= 85 && $d >= 12 && $d <= 26) ? [$w, $r, $d] : null;
    }

    public static function diameter(int $w, int $r, int $d): float
    {
        return $d * 25.4 + 2 * ($w * $r / 100);
    }

    /** المقاسات الموجودة فعلًا في الكاوتش الظاهر ← ["205/55/16" => رابط القسم بالفلاتر] */
    public static function stockSizes(): array
    {
        $tires = Category::query()->where('key', 'tires')->where('is_visible', true)->first();
        if (! $tires) {
            return [];
        }
        $base = Storefront::categoryUrl($tires);

        return rescue(function () use ($base) {
            $rows = DB::table('items as i')
                ->join('item_attribute_values as w', fn ($j) => $j->on('w.item_id', '=', 'i.id')->whereIn('w.attribute_id', DB::table('attributes')->select('id')->where('key', 'tire_width')))
                ->join('item_attribute_values as r', fn ($j) => $j->on('r.item_id', '=', 'i.id')->whereIn('r.attribute_id', DB::table('attributes')->select('id')->where('key', 'tire_ratio')))
                ->join('item_attribute_values as d', fn ($j) => $j->on('d.item_id', '=', 'i.id')->whereIn('d.attribute_id', DB::table('attributes')->select('id')->where('key', 'tire_diameter')))
                ->whereIn('i.status', Storefront::PUBLIC_STATUSES)->where('i.is_training', false)->whereNull('i.deleted_at')
                ->selectRaw('w.value_number as w, r.value_number as r, d.value_number as d, COUNT(DISTINCT i.id) as n')
                ->groupBy('w.value_number', 'r.value_number', 'd.value_number')->get();
            $out = [];
            foreach ($rows as $row) {
                [$w, $r, $d] = [(int) $row->w, (int) $row->r, (int) $row->d];
                $out["{$w}/{$r}/{$d}"] = ['n' => (int) $row->n, 'url' => $base . '?' . http_build_query(['f' => ['tire_width' => $w, 'tire_ratio' => $r, 'tire_diameter' => $d]])];
            }

            return $out;
        }, [], false);
    }

    /** رابط "بلّغني" لمقاس مش موجود = صفحة الكاوتش بالفلاتر (فاضية ← فورم بلّغني) */
    public static function notifyBase(): ?string
    {
        $tires = Category::query()->where('key', 'tires')->where('is_visible', true)->first();

        return $tires ? Storefront::categoryUrl($tires) : null;
    }
}
