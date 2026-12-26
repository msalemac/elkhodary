<?php

namespace Modules\Catalog\Support\Fitment;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\Catalog\Support\Storefront;
use Modules\Catalog\Support\TireMath;

/**
 * 🛞 محرك "اختار لعربيتك" (STEP 25/26 — الملف 01 §9.3، §9.4، §9.5):
 *
 * الدرجات (01 §9.3):  direct ✅ يركب مباشرة · alt 🔄 بديل مناسب · addon 🔧 يركب بإضافة · confirm 🟡 محتاج تأكيد
 * الجنط:  PCD مطابق (وإلا فلانشة تغيير أبعاد) · السنتر ≥ سنتر العربية (لو أكبر: رينج · لو أصغر: ما يركبش)
 *         · الأوفست في مدى العربية ± السماحية (أعلى: فلانشة طرد · أقل: بيطلع لبرّه ← ما يركبش) · ناقص سنتر/أوفست ← 🟡
 * الكاوتش: نفس المقاس الأصلي ← ✅ · فرق القطر ≤ الحد (3٪) ← 🔄 بالعداد والارتفاع · أكتر ← ما يظهرش
 * الربط بالمواصفات المسجّلة (StockIndex) مش بالكود. 🔒 مفيش تكلفة ولا تاجر.
 */
final class Engine
{
    public const RANK = ['direct' => 0, 'alt' => 1, 'addon' => 2, 'confirm' => 3];

    public static function settings(): FitmentSettings
    {
        return app(FitmentSettings::class);
    }

    // ───────────────────────────── بيانات العربية

    /** مقاسات الكاوتش الأصلية متفصّلة [[205,55,16], …] */
    public static function originalTires(Car $car): array
    {
        return collect((array) $car->tire_sizes)->map(fn ($s) => TireMath::parseSize((string) $s))->filter()->values()->all();
    }

    /** مدى الأوفست: من البيانات، أو من الجنوط الأصلية */
    public static function offsetRange(Car $car): ?array
    {
        if ($car->offset_min !== null && $car->offset_max !== null) {
            return [(int) $car->offset_min, (int) $car->offset_max];
        }
        $ets = collect((array) $car->oe_wheels)->pluck('et')->filter(fn ($x) => $x !== null);

        return $ets->isNotEmpty() ? [(int) $ets->min(), (int) $ets->max()] : null;
    }

    /** أقطار الجنط اللي ممكن تركب: [16 => true (أصلي), 17 => false, …] */
    public static function rimOptions(Car $car): array
    {
        $orig = collect((array) $car->oe_wheels)->pluck('d')->merge(collect(self::originalTires($car))->pluck(2))
            ->map(fn ($d) => (int) $d)->filter()->unique();
        $allowed = collect((array) $car->rim_sizes)->map(fn ($d) => (int) $d)->filter();
        if ($allowed->isEmpty() && $orig->isNotEmpty()) {
            $allowed = collect(range($orig->min() - 1, $orig->max() + 2));
        }
        $all = $allowed->merge($orig)->unique()->filter(fn ($d) => $d >= 13 && $d <= 24)->sort()->values();

        return $all->mapWithKeys(fn ($d) => [$d => $orig->contains($d)])->all();
    }

    /** ① مقاسات عربيتك الأصلية (بتظهر دايمًا) */
    public static function original(Car $car): array
    {
        $off = self::offsetRange($car);
        $oe = collect((array) $car->oe_wheels)->map(fn ($w) => trim(($w['d'] ?? '?') . '" · ' . ($w['w'] ?? '?') . 'J' . (isset($w['et']) ? ' · ET' . $w['et'] : '')))->unique()->values()->all();
        // F-81: الجنط من غير ET (الـ ET سطر لوحده)
        $rims = collect((array) $car->oe_wheels)->map(fn ($w) => ($w['d'] ?? '?') . 'x' . ($w['w'] ?? '?') . 'J')->unique()->values()->all();

        return [
            'pcd' => $car->bolt_pattern,
            'cb' => $car->center_bore,
            'oe' => $oe,
            'rims' => $rims,
            'lug_type' => $car->lug_type,
            'bolt_length' => $car->bolt_length,
            'offset' => $off ? ($off[0] === $off[1] ? "ET{$off[0]}" : "ET{$off[0]} – ET{$off[1]}") : null,
            'tires' => array_values((array) $car->tire_sizes),
            'thread' => $car->nut_thread,
            'seat' => $car->nut_seat ? (Car::SEATS[$car->nut_seat] ?? $car->nut_seat) : null,
            'tpms' => $car->has_tpms,
        ];
    }

    // ───────────────────────────── النتيجة

    /** النتيجة كاملة لعربية واحدة وقطر جنط */
    public static function forCar(Car $car, ?int $rim = null): array
    {
        $opts = self::rimOptions($car);
        $origRim = (int) (array_search(true, $opts, true) ?: (self::originalTires($car)[0][2] ?? 0));
        $rim = ($rim && isset($opts[$rim])) ? $rim : ($origRim ?: (int) (array_key_first($opts) ?? 16));

        $rims = [];
        foreach (StockIndex::root('rims') as $x) {
            if ($r = self::evalRim($x, $car, $rim, $origRim)) {
                $rims[$x['id']] = $r;
            }
        }
        $tires = [];
        foreach (StockIndex::root('tires') as $x) {
            if ($r = self::evalTire($x, $car, $rim)) {
                $tires[$x['id']] = $r;
            }
        }

        return self::package($car, $opts, $rim, $origRim, $rims, $tires);
    }

    /** "مش متأكد" من الفئة: كل الفئات مع بعض — الصنف بياخد أسوأ درجة، واللي بيركب على فئة ومش التانية ← 🟡 */
    public static function forCars(Collection $cars, ?int $rim = null): array
    {
        $results = $cars->map(fn (Car $c) => self::forCar($c, $rim));
        $base = $results->first();
        foreach (['rims', 'tires'] as $kind) {
            $ids = $results->flatMap(fn ($r) => array_keys($r['items'][$kind]))->unique();
            $merged = [];
            foreach ($ids as $id) {
                $hits = $results->map(fn ($r) => $r['items'][$kind][$id] ?? null);
                $first = $hits->filter()->first();
                $worst = $hits->filter()->sortByDesc(fn ($h) => self::RANK[$h['status']])->first();
                $row = $worst;
                $row['notes'] = $hits->filter()->flatMap(fn ($h) => $h['notes'])->unique()->values()->all();
                if ($hits->contains(null)) {
                    $row['status'] = 'confirm';
                    $row['notes'][] = 'بيركب على فئة من الفئات ومش التانية — يتأكد بالمعاينة';
                }
                $merged[$id] = $row + ['card' => $first['card']];
            }
            $base['items'][$kind] = $merged;
        }
        $base['unsure'] = true;
        $base['originals'] = $cars->map(fn (Car $c) => ['label' => $c->trim ?: $c->label(), 'spec' => self::original($c)])->all();
        $base['groups'] = self::group($base['items']);
        $base['summary'] = self::summary($base['groups'], $cars->first()->label() . ' (كل الفئات)');

        return $base;
    }

    private static function package(Car $car, array $opts, int $rim, int $origRim, array $rims, array $tires): array
    {
        $items = ['rims' => $rims, 'tires' => $tires];
        $groups = self::group($items);

        return [
            'car' => $car,
            'original' => self::original($car),
            'rim_options' => $opts,
            'rim' => $rim,
            'orig_rim' => $origRim,
            'items' => $items,
            'groups' => $groups,
            'addons' => self::addons($car, $rims),
            'transforms' => self::transforms($car, $origRim),
            'summary' => self::summary($groups, $car->label()),
            'unsure' => false,
            'notify' => self::notifyLinks($car, $rim),
            'inspect_upsize' => $origRim && $rim - $origRim >= self::settings()->inspect_upsize,
        ];
    }

    /** ترتيب النتايج في 4 درجات لكل نوع */
    private static function group(array $items): array
    {
        $out = [];
        foreach ($items as $kind => $rows) {
            foreach (self::RANK as $st => $_) {
                $out[$kind][$st] = array_values(array_filter($rows, fn ($r) => $r['status'] === $st));
            }
        }

        return $out;
    }

    /** جملة التلخيص بالعامية (01 §9.3) */
    public static function summary(array $groups, string $carLabel): string
    {
        $r = $groups['rims'] ?? [];
        $t = $groups['tires'] ?? [];
        $parts = [];
        if ($n = count($r['direct'] ?? [])) {
            $parts[] = "{$n} " . ($n === 1 ? 'طقم جنوط' : 'أطقم جنوط') . ' تركب من غير تعديل';
        }
        if ($n = count($r['addon'] ?? [])) {
            $parts[] = "{$n} بإضافة (فلانشة أو رينج)";
        }
        if ($n = count($t['direct'] ?? []) + count($t['alt'] ?? [])) {
            $parts[] = "{$n} " . ($n === 1 ? 'طقم كاوتش' : 'أطقم كاوتش') . ' مناسبة';
        }
        $confirm = count($r['confirm'] ?? []) + count($t['confirm'] ?? []);

        if (! $parts) {
            return $confirm ? "لقينالك {$confirm} ممكن تركب على {$carLabel} بس محتاجة تأكيد بالمعاينة." : "مفيش حاجة متاحة دلوقتي تركب على {$carLabel} — سيب طلبك ونبلّغك أول ما ييجي.";
        }

        return 'لقينالك ' . implode('، و', $parts) . " على {$carLabel}" . ($confirm ? "، و{$confirm} محتاجة تأكيد." : '.');
    }

    // ───────────────────────────── تقييم صنف

    private static function card(array $x, ?int $variantId = null): array
    {
        $c = Storefront::card($x['item']);
        if ($variantId) {
            $c['url'] .= (str_contains($c['url'], '?') ? '&' : '?') . 'v=' . $variantId;
        }

        return $c;
    }

    /** جنط واحد على عربية وقطر ← null لو ما يركبش */
    public static function evalRim(array $x, Car $car, int $rim, int $origRim = 0): ?array
    {
        $s = self::settings();
        $d = StockIndex::get($x, 'rim_diameter');
        if ($d === null || (int) round((float) $d) !== $rim) {
            return null;
        }
        $pcd = StockIndex::pcd((string) StockIndex::get($x, 'pcd'));
        $cb = StockIndex::get($x, 'center_bore');
        $et = StockIndex::get($x, 'offset');
        $carPcd = StockIndex::pcd($car->bolt_pattern);
        $carCb = $car->center_bore;
        $off = self::offsetRange($car);

        $status = 'direct';
        $notes = [];
        $needs = [];
        $confirm = false;
        $inspect = false;

        if (! $carPcd) {
            $confirm = true;
            $notes[] = 'PCD عربيتك مش متسجل';
        } elseif (! $pcd) {
            $confirm = true;
            $notes[] = 'PCD الجنط مش متسجل';
        } elseif ($pcd !== $carPcd) {
            if (! $s->allow_adapters) {
                return null;
            }
            $status = 'addon';
            $needs[] = ['adapter', $carPcd, $pcd];
            $notes[] = "الجنط {$pcd} وعربيتك {$carPcd} ← فلانشة تغيير أبعاد";
            $inspect = true;
        }

        if ($cb === null || $carCb === null) {
            $confirm = true;
            $notes[] = 'السنتر مش متسجل';
        } elseif ((float) $cb + 0.05 < (float) $carCb) {
            return null;   // سنتر الجنط أصغر من صرّة العربية ← ما يدخلش
        } elseif ((float) $cb - 0.05 > (float) $carCb) {
            $status = 'addon';
            $needs[] = ['ring', (float) $cb, (float) $carCb];
            $notes[] = 'سنتر الجنط ' . self::n($cb) . ' وعربيتك ' . self::n($carCb) . ' ← رينج ' . self::n($cb) . ' ← ' . self::n($carCb);
        }

        if ($et === null || ! $off) {
            $confirm = true;
            $notes[] = 'الأوفست مش متسجل';
        } elseif ((float) $et < $off[0] - $s->offset_margin) {
            return null;   // بيطلع لبرّه أكتر من اللازم
        } elseif ((float) $et > $off[1] + $s->offset_margin) {
            if (! $s->allow_spacers) {
                return null;
            }
            $mm = (int) ceil((float) $et - $off[1]);
            $status = 'addon';
            $needs[] = ['spacer', $carPcd ?: $pcd, $mm];
            $notes[] = "الأوفست ET" . self::n($et) . " أعلى من مدى عربيتك ← فلانشة طرد حوالي {$mm} مم";
            $inspect = $inspect || $mm >= $s->inspect_spacer_mm;
        }

        if ($origRim && $rim - $origRim >= $s->inspect_upsize) {
            $inspect = true;
        }
        if ($confirm) {
            $status = 'confirm';
        }

        return ['status' => $status, 'card' => self::card($x), 'notes' => $notes, 'needs' => $needs, 'inspect' => $inspect, 'id' => $x['id']];
    }

    /** كاوتش واحد على عربية وقطر ← null لو ما يناسبش */
    public static function evalTire(array $x, Car $car, int $rim): ?array
    {
        $w = StockIndex::get($x, 'tire_width');
        $r = StockIndex::get($x, 'tire_ratio');
        $d = StockIndex::get($x, 'tire_diameter');
        if (! $w || ! $r || ! $d || (int) $d !== $rim) {
            return null;
        }
        [$w, $r, $d] = [(int) $w, (int) $r, (int) $d];
        $orig = self::originalTires($car);
        if (! $orig) {
            return ['status' => 'confirm', 'card' => self::card($x), 'notes' => ['مقاس الكاوتش الأصلي لعربيتك مش متسجل عندنا — اسألنا'], 'needs' => [], 'inspect' => false, 'id' => $x['id']];
        }
        foreach ($orig as $o) {
            if ($o === [$w, $r, $d]) {
                return ['status' => 'direct', 'card' => self::card($x), 'notes' => ['المقاس الأصلي لعربيتك'], 'needs' => [], 'inspect' => false, 'id' => $x['id']];
            }
        }
        $ref = collect($orig)->first(fn ($o) => $o[2] === $rim) ?? $orig[0];

        return self::compareTire($x, $ref, [$w, $r, $d]);
    }

    /** مقارنة كاوتش بمقاس مرجعي (للعربية أو لتاب "بمقاس الكاوتش") */
    public static function compareTire(array $x, array $ref, array $size): ?array
    {
        $s = self::settings();
        $D0 = TireMath::diameter(...$ref);
        $D1 = TireMath::diameter(...$size);
        $pct = ($D1 - $D0) / $D0 * 100;
        if (abs($pct) > $s->tolerance_max) {
            return null;
        }
        if ($ref === $size) {
            return ['status' => 'direct', 'card' => self::card($x), 'notes' => [], 'needs' => [], 'inspect' => false, 'id' => $x['id']];
        }
        $h = ($D1 - $D0) / 2;

        return [
            'status' => 'alt', 'card' => self::card($x), 'needs' => [], 'inspect' => false, 'id' => $x['id'],
            'diff' => round($pct, 1), 'grade' => abs($pct) <= $s->tolerance_excellent ? 'ممتاز' : 'مقبول',
            'speedo' => round(100 * $D1 / $D0, 1), 'height' => round($h, 1),
            'notes' => [sprintf('فرق القطر %s%s٪ (%s) · العداد 100 = %s · العربية %s',
                $pct >= 0 ? '+' : '', self::n(round($pct, 1)), abs($pct) <= $s->tolerance_excellent ? 'ممتاز' : 'مقبول',
                self::n(round(100 * $D1 / $D0, 1)), abs($h) < 0.5 ? 'زي ما هي' : (($h > 0 ? 'بتعلى ' : 'بتوطى ') . self::n(abs(round($h, 1))) . ' مم'))],
        ];
    }

    // ───────────────────────────── الإضافات والتحويلات

    /** إكسسوار من المخزون بالمواصفات (بالنسخة المظبوطة) */
    public static function findAccessory(callable $match): ?array
    {
        foreach (StockIndex::root('accessories') as $x) {
            foreach ($x['variants'] ?: [['id' => null, 'values' => []]] as $v) {
                $vals = $v['values'] + $x['values'];
                if ($match($vals)) {
                    return self::card($x, $v['id']);
                }
            }
        }

        return null;
    }

    private static function eq(mixed $a, mixed $b, float $tol = 0.05): bool
    {
        return $a !== null && $b !== null && abs((float) $a - (float) $b) <= $tol;
    }

    /** ④ الإضافات المناسبة — كل واحدة بسببها والنسخة المظبوطة من المخزون */
    public static function addons(Car $car, array $rims): array
    {
        $out = [];
        $carPcd = StockIndex::pcd($car->bolt_pattern);
        if ($car->nut_thread) {
            $seatAr = ['cone' => 'مخروطي', 'ball' => 'كروي', 'flat' => 'مسطّح'][$car->nut_seat] ?? null;
            $out[] = ['title' => 'صواميل ' . $car->nut_thread . ($seatAr ? " ({$seatAr})" : ''), 'why' => 'بالسن المناسب لعربيتك',
                'card' => self::findAccessory(fn ($v) => ($v['thread'] ?? null) === $car->nut_thread && (! $seatAr || ! isset($v['seat_type']) || $v['seat_type'] === $seatAr))];
        }
        $seen = [];
        foreach ($rims as $r) {
            foreach ($r['needs'] as $n) {
                $key = implode('|', $n);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $out[] = match ($n[0]) {
                    'ring' => ['title' => 'رينج ' . self::n($n[1]) . ' ← ' . self::n($n[2]), 'why' => 'سنتر الجنط أكبر من صرّة عربيتك — الرينج ضروري للثبات',
                        'card' => self::findAccessory(fn ($v) => self::eq($v['outer_diameter'] ?? null, $n[1]) && self::eq($v['inner_diameter'] ?? null, $n[2]))],
                    'adapter' => ['title' => "فلانشة تغيير أبعاد {$n[1]} ← {$n[2]}", 'why' => 'عشان جنط بأبعاد مختلفة يركب على عربيتك',
                        'card' => self::findAccessory(fn ($v) => StockIndex::pcd($v['pcd_from'] ?? null) === $n[1] && StockIndex::pcd($v['pcd_to'] ?? null) === $n[2])],
                    'spacer' => ['title' => "فلانشة طرد {$n[2]} مم" . ($n[1] ? " ({$n[1]})" : ''), 'why' => 'الأوفست بتاع الجنط عالي — الفلانشة بتطلّعه لمكانه الصح',
                        'card' => self::findAccessory(fn ($v) => StockIndex::pcd($v['pcd'] ?? null) === $n[1] && isset($v['thickness']) && (float) $v['thickness'] >= $n[2] && ! isset($v['pcd_from']))],
                };
            }
        }
        if ($car->has_tpms) {
            $out[] = ['title' => 'حساسات ضغط الإطارات (TPMS)', 'why' => 'عربيتك فيها حساسات — بتتنقل أو تتكوّد على الجنط الجديد في المركز', 'card' => null];
        }

        return $out;
    }

    /** ⑤ تعديلات وتحويلات (01 §9.3) — لكل تحويل: ينفع لعربيتك؟ وإيه المتاح */
    public static function transforms(Car $car, int $origRim): array
    {
        $s = self::settings();
        $orig = self::originalTires($car);
        $ref = collect($orig)->first(fn ($o) => $o[2] === $origRim) ?? ($orig[0] ?? null);
        $carPcd = StockIndex::pcd($car->bolt_pattern);
        $rimsIdx = StockIndex::root('rims');
        $out = [];

        foreach ([1, 2] as $up) {
            $d = $origRim + $up;
            if (! $origRim || $d > 24) {
                continue;
            }
            $sizes = $ref ? self::altSizes($ref, $d, 2) : [];
            $inStock = count(array_filter($rimsIdx, fn ($x) => (int) StockIndex::get($x, 'rim_diameter') === $d && StockIndex::pcd((string) StockIndex::get($x, 'pcd')) === $carPcd));
            $out[] = ['title' => "تكبير الجنط +{$up} ({$d}\")", 'how' => 'جنط أكبر وكاوتش جنبه أوطى بنفس القطر' . ($sizes ? ': ' . implode(' أو ', $sizes) : ''),
                'effect' => 'شكل رياضي وركوب أنشف', 'available' => $inStock ? "{$inStock} طقم جنوط {$d}\" عندنا" : null,
                'inspect' => $up >= $s->inspect_upsize, 'rim' => $d];
        }
        if ($ref) {
            $widths = collect([$ref[0] - 10, $ref[0] + 10, $ref[0] + 20])->filter(fn ($w) => $w >= 135)
                ->map(fn ($w) => self::altSizes([$ref[0], $ref[1], $ref[2]], $ref[2], 1, $w))->flatten()->filter()->unique()->values()->all();
            $out[] = ['title' => 'تغيير عرض الكاوتش', 'how' => 'في حدود عرض الجنط' . ($widths ? ': ' . implode(' · ', $widths) : ''), 'effect' => 'أعرض = مسكة أحسن · أضيق = استهلاك أقل', 'available' => null, 'inspect' => false];
        }
        $otherPcd = count(array_filter($rimsIdx, fn ($x) => ($p = StockIndex::pcd((string) StockIndex::get($x, 'pcd'))) && $p !== $carPcd));
        $out[] = ['title' => 'تغيير الـ PCD', 'how' => 'فلانشة تغيير أبعاد', 'effect' => 'جنوط أكتر قدامك', 'available' => $otherPcd ? "{$otherPcd} طقم بأبعاد تانية" : null, 'inspect' => true];
        $out[] = ['title' => 'تعديل الأوفست', 'how' => 'فلانشة طرد', 'effect' => 'الجنط يطلع لبرّه', 'available' => null, 'inspect' => false];
        $out[] = ['title' => 'فرق السنتر', 'how' => 'رينج', 'effect' => 'ضروري للثبات', 'available' => null, 'inspect' => false];

        return $out;
    }

    /** أقرب مقاسات كاوتش على قطر جنط معيّن لنفس القطر الكلي */
    public static function altSizes(array $ref, int $d, int $limit = 2, ?int $width = null): array
    {
        $s = self::settings();
        $D0 = TireMath::diameter(...$ref);
        $c = [];
        foreach ($width ? [$width] : range(max(135, $ref[0] - 10), $ref[0] + 30, 10) as $w) {
            for ($r = 25; $r <= 85; $r += 5) {
                $pct = abs((TireMath::diameter($w, $r, $d) - $D0) / $D0 * 100);
                if ($pct <= $s->tolerance_max) {
                    $c["{$w}/{$r}R{$d}"] = $pct;
                }
            }
        }
        asort($c);

        return array_slice(array_keys($c), 0, $limit);
    }

    /** "بلّغني" بالمواصفات المحسوبة جاهزة (01 §9.3 لو مفيش نتيجة) */
    public static function notifyLinks(Car $car, int $rim): array
    {
        $links = [];
        $rims = \Modules\Catalog\Models\Category::query()->where('key', 'rims')->first();
        $tires = \Modules\Catalog\Models\Category::query()->where('key', 'tires')->first();
        if ($rims && $car->bolt_pattern) {
            $links['rims'] = Storefront::categoryUrl($rims) . '?' . http_build_query(['f' => ['rim_diameter' => $rim, 'pcd' => StockIndex::pcd($car->bolt_pattern)]]);
        }
        $ref = collect(self::originalTires($car))->first(fn ($o) => $o[2] === $rim);
        if ($tires && $ref) {
            $links['tires'] = Storefront::categoryUrl($tires) . '?' . http_build_query(['f' => ['tire_width' => $ref[0], 'tire_ratio' => $ref[1], 'tire_diameter' => $ref[2]]]);
        }

        return $links;
    }

    // ───────────────────────────── التابين التانيين

    /** تاب "بمقاس الكاوتش" — شغال من أول يوم بالحساب، من غير بيانات عربيات (01 §9.2) */
    public static function forTireSize(array $size): array
    {
        $tires = [];
        foreach (StockIndex::root('tires') as $x) {
            $w = StockIndex::get($x, 'tire_width');
            $r = StockIndex::get($x, 'tire_ratio');
            $d = StockIndex::get($x, 'tire_diameter');
            if ($w && $r && $d && ($row = self::compareTire($x, $size, [(int) $w, (int) $r, (int) $d]))) {
                $tires[$x['id']] = $row;
            }
        }
        $groups = self::group(['tires' => $tires]);
        $label = "{$size[0]}/{$size[1]} R{$size[2]}";
        $n = count($groups['tires']['direct']);
        $a = count($groups['tires']['alt']);

        return ['size' => $size, 'items' => ['tires' => $tires], 'groups' => $groups,
            'summary' => $n + $a ? "لقينالك {$n} طقم بنفس مقاس {$label}" . ($a ? " و{$a} بديل مناسب." : '.') : "مفيش كاوتش {$label} أو بديل قريب متاح دلوقتي — سيب طلبك ونبلّغك.",
            // بدائل على أقطار جنط تانية (للتكبير أو التصغير)
            'alternatives' => collect(range(max(13, $size[2] - 1), min(24, $size[2] + 2)))->reject(fn ($d) => $d === $size[2])
                ->mapWithKeys(fn ($d) => [$d => self::altSizes($size, $d, 2)])->filter()->all()];
    }

    /** تاب "بمقاس الجنط": القطر + PCD */
    public static function forRim(int $d, ?string $pcd): array
    {
        $pcd = StockIndex::pcd($pcd);
        $rims = [];
        foreach (StockIndex::root('rims') as $x) {
            if ((int) round((float) StockIndex::get($x, 'rim_diameter')) !== $d) {
                continue;
            }
            $p = StockIndex::pcd((string) StockIndex::get($x, 'pcd'));
            if ($pcd && $p && $p !== $pcd) {
                continue;
            }
            $rims[$x['id']] = ['status' => (! $pcd || $p === $pcd) && $p ? 'direct' : 'confirm', 'card' => self::card($x), 'notes' => $p ? [] : ['PCD الجنط مش متسجل'], 'needs' => [], 'inspect' => false, 'id' => $x['id']];
        }
        $groups = self::group(['rims' => $rims]);
        $n = count($rims);

        return ['rim' => $d, 'pcd' => $pcd, 'items' => ['rims' => $rims], 'groups' => $groups,
            'summary' => $n ? "لقينالك {$n} طقم جنوط {$d}\"" . ($pcd ? " بأبعاد {$pcd}." : '.') : "مفيش جنوط {$d}\"" . ($pcd ? " {$pcd}" : '') . ' متاحة دلوقتي — سيب طلبك ونبلّغك.'];
    }

    // ───────────────────────────── STEP 26: صفحة الطقم

    /** "هيركب على عربيتي؟" — صنف واحد على عربية واحدة */
    public static function check(Item $item, Car $car): array
    {
        $x = StockIndex::all()[$item->id] ?? null;
        if (! $x) {
            return ['status' => 'confirm', 'title' => 'اسألنا', 'notes' => ['الصنف ده مش ظاهر دلوقتي']];
        }
        $opts = self::rimOptions($car);
        $origRim = (int) (array_search(true, $opts, true) ?: 0);
        $titles = ['direct' => '✅ يركب على عربيتك', 'alt' => '🔄 بديل مناسب لعربيتك', 'addon' => '🔧 يركب بإضافة', 'confirm' => '🟡 محتاج تأكيد بالمعاينة', 'no' => '❌ ما يركبش على عربيتك'];

        $res = match ($x['root']) {
            'rims' => (function () use ($x, $car, $opts, $origRim) {
                $d = (int) round((float) StockIndex::get($x, 'rim_diameter'));
                if ($opts && ! isset($opts[$d])) {
                    return ['status' => 'no', 'notes' => ["قطر الجنط {$d}\" مش من المقاسات اللي بتركب على عربيتك (" . implode('، ', array_map(fn ($k) => $k . '"', array_keys($opts))) . ')']];
                }

                return self::evalRim($x, $car, $d, $origRim) ?? ['status' => 'no', 'notes' => ['السنتر أصغر من صرّة عربيتك، أو الأوفست بيطلّع الجنط لبرّه أكتر من اللازم']];
            })(),
            'tires' => (function () use ($x, $car, $opts) {
                $d = (int) StockIndex::get($x, 'tire_diameter');
                if ($opts && ! isset($opts[$d])) {
                    return ['status' => 'no', 'notes' => ["الكاوتش ده لجنط {$d}\" — ومقاسات جنط عربيتك: " . implode('، ', array_map(fn ($k) => $k . '"', array_keys($opts)))]];
                }

                return self::evalTire($x, $car, $d) ?? ['status' => 'no', 'notes' => ['فرق القطر الكلي عن مقاس عربيتك الأصلي أكبر من الحدود الآمنة']];
            })(),
            default => self::checkAccessory($x, $car),
        };
        $res['title'] = $titles[$res['status']] ?? $titles['confirm'];
        if (! empty($res['inspect'])) {
            $res['notes'][] = 'يُفضّل معاينة في المركز';
        }

        return $res;
    }

    private static function checkAccessory(array $x, Car $car): array
    {
        $carPcd = StockIndex::pcd($car->bolt_pattern);
        $vals = fn (string $k) => collect([$x['values'][$k] ?? null])->merge(collect($x['variants'])->pluck("values.{$k}"))->filter(fn ($v) => $v !== null)->unique()->values();

        if ($vals('pcd_from')->isNotEmpty()) {
            return $vals('pcd_from')->map(fn ($p) => StockIndex::pcd($p))->contains($carPcd)
                ? ['status' => 'direct', 'notes' => ["بيتركب على أبعاد عربيتك {$carPcd}"]] : ['status' => 'no', 'notes' => ["أبعاد عربيتك {$carPcd}"]];
        }
        if ($vals('thread')->isNotEmpty()) {
            return ! $car->nut_thread ? ['status' => 'confirm', 'notes' => ['سن صواميل عربيتك مش متسجل']]
                : ($vals('thread')->contains($car->nut_thread) ? ['status' => 'direct', 'notes' => ["السن {$car->nut_thread} زي عربيتك"]] : ['status' => 'no', 'notes' => ["سن صواميل عربيتك {$car->nut_thread}"]]);
        }
        if ($vals('inner_diameter')->isNotEmpty()) {
            return $car->center_bore === null ? ['status' => 'confirm', 'notes' => ['سنتر عربيتك مش متسجل']]
                : ($vals('inner_diameter')->contains(fn ($v) => self::eq($v, $car->center_bore)) ? ['status' => 'direct', 'notes' => ['فيه نسخة بالقطر الداخلي ' . self::n($car->center_bore) . ' زي صرّة عربيتك']] : ['status' => 'no', 'notes' => ['صرّة عربيتك ' . self::n($car->center_bore)]]);
        }
        if ($vals('pcd')->isNotEmpty()) {
            return $vals('pcd')->map(fn ($p) => StockIndex::pcd($p))->contains($carPcd) ? ['status' => 'direct', 'notes' => ["أبعاد {$carPcd} زي عربيتك"]] : ['status' => 'no', 'notes' => ["أبعاد عربيتك {$carPcd}"]];
        }

        return ['status' => 'confirm', 'notes' => ['اسألنا وهنقولك']];
    }

    /** "يركب على: كورولا 2014–2019، إلنترا 2016–2020…" (01 §9.6) — متخزّنة 6 ساعات */
    public static function fitsCars(Item $item, int $limit = 10): array
    {
        return Cache::remember("fitment:fits:{$item->id}:" . $item->updated_at?->timestamp, 21600, function () use ($item, $limit) {
            $x = StockIndex::all()[$item->id] ?? null;
            if (! $x || ! in_array($x['root'], ['rims', 'tires'], true)) {
                return [];
            }
            $q = Car::query()->with('make')->whereHas('make', fn ($m) => $m->where('is_visible', true));
            if ($x['root'] === 'rims') {
                $pcd = StockIndex::pcd((string) StockIndex::get($x, 'pcd'));
                $d = (int) round((float) StockIndex::get($x, 'rim_diameter'));
                $cb = StockIndex::get($x, 'center_bore');
                if (! $pcd || ! $d) {
                    return [];
                }
                $q->where('bolt_pattern', $pcd)->whereRaw('JSON_CONTAINS(rim_sizes, ?)', [json_encode($d)]);
                if ($cb !== null) {
                    $q->where(fn ($w) => $w->whereNull('center_bore')->orWhere('center_bore', '<=', (float) $cb + 0.05));
                }
                $et = StockIndex::get($x, 'offset');
                if ($et !== null) {
                    $m = self::settings()->offset_margin;
                    $q->where(fn ($w) => $w->whereNull('offset_min')->orWhere('offset_min', '<=', (float) $et + $m))
                        ->where(fn ($w) => $w->whereNull('offset_max')->orWhere('offset_max', '>=', (float) $et - $m));
                }
            } else {
                $w = (int) StockIndex::get($x, 'tire_width');
                $r = (int) StockIndex::get($x, 'tire_ratio');
                $d = (int) StockIndex::get($x, 'tire_diameter');
                if (! $w || ! $r || ! $d) {
                    return [];
                }
                $q->whereRaw('JSON_CONTAINS(tire_sizes, ?)', [json_encode("{$w}/{$r}R{$d}")]);
            }

            return $q->join('car_makes', 'car_makes.id', '=', 'cars.car_make_id')
                ->orderByDesc('car_makes.is_popular')->orderBy('car_makes.sort_order')
                ->select('cars.*')->limit(300)->get()
                ->groupBy(fn (Car $c) => $c->car_make_id . '|' . ($c->model_ar ?: $c->model))
                ->map(fn ($g) => trim($g->first()->make?->label() . ' ' . ($g->first()->model_ar ?: $g->first()->model)) . ' ' . $g->min('year_from') . '–' . ($g->contains(fn ($c) => $c->year_to === null) ? 'الآن' : $g->max('year_to')))
                ->take($limit)->values()->all();
        });
    }

    /** تنسيق رقم: 60.10 ← 60.1 · 45.0 ← 45 */
    public static function n(mixed $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }

    // ───────────────────────────── 📈 الإحصائيات

    public static function log(string $mode, ?Car $car, ?string $query, ?int $rim, int $results): void
    {
        rescue(fn () => DB::table('fitment_searches')->insert([
            'mode' => $mode, 'car_id' => $car?->id, 'query' => $query ? mb_substr($query, 0, 60) : null, 'rim' => $rim,
            'results' => $results, 'is_staff' => auth()->check(),
            'visitor' => substr(sha1(request()->ip() . '|' . date('Y-m-d') . '|' . config('app.key')), 0, 16), 'created_at' => now(),
        ]), report: false);
    }

    /** عدد اللي متاح فعلًا (مباشر + بديل + بإضافة) */
    public static function available(array $groups): int
    {
        return collect($groups)->sum(fn ($g) => count($g['direct'] ?? []) + count($g['alt'] ?? []) + count($g['addon'] ?? []));
    }
}
