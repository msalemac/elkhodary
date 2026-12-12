<?php

namespace Modules\Catalog\Support\Fitment;

use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\FitmentWatch;

/**
 * 📊 تقرير تغطية عربيات مصر (STEP 24 — 01 §9.8 #6):
 *   ✅ كامل = موجودة وكل سطورها فيها PCD + سنتر + مقاس كاوتش أصلي + سن صواميل
 *   🟡 ناقص = موجودة وفيه سطر ناقصه حاجة من دول
 *   ❌ مش موجود = مفيش ولا سطر بيطابق
 */
final class Coverage
{
    public const STATUS = ['full' => '✅ كامل', 'partial' => '🟡 ناقص', 'missing' => '❌ مش موجود'];

    /** @return array{status:string,cars:int,missing:array<string,int>} */
    private static array $memo = [];

    public static function forWatch(FitmentWatch $w): array
    {
        return self::$memo[$w->id . ':' . $w->updated_at] ??= self::compute($w);
    }

    private static function compute(FitmentWatch $w): array
    {
        $cars = $w->carsQuery()->get(['id', 'bolt_pattern', 'center_bore', 'tire_sizes', 'nut_thread']);
        if ($cars->isEmpty()) {
            return ['status' => 'missing', 'cars' => 0, 'missing' => []];
        }
        $missing = [
            'tires' => $cars->filter(fn (Car $c) => empty($c->tire_sizes))->count(),
            'thread' => $cars->filter(fn (Car $c) => blank($c->nut_thread))->count(),
            'pcd' => $cars->filter(fn (Car $c) => blank($c->bolt_pattern) || $c->center_bore === null)->count(),
        ];

        return ['status' => array_sum($missing) ? 'partial' : 'full', 'cars' => $cars->count(), 'missing' => array_filter($missing)];
    }

    /** ملخص التقرير كله: [full => n, partial => n, missing => n] */
    public static function summary(bool $cached = false): array
    {
        if ($cached) {
            return \Illuminate\Support\Facades\Cache::remember('fitment:coverage', 600, fn () => self::summary());
        }
        $out = ['full' => 0, 'partial' => 0, 'missing' => 0];
        FitmentWatch::query()->where('is_active', true)->get()->each(function (FitmentWatch $w) use (&$out) {
            $out[self::forWatch($w)['status']]++;
        });

        return $out;
    }

    public static function missingLabel(array $missing): string
    {
        $names = ['tires' => 'مقاس كاوتش', 'thread' => 'سن صواميل', 'pcd' => 'PCD/سنتر'];

        return collect($missing)->map(fn ($n, $k) => ($names[$k] ?? $k) . " ({$n})")->implode(' · ');
    }
}
