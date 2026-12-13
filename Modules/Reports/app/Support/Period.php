<?php

namespace Modules\Reports\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\DB;

/**
 * 📅 فترة التقرير (R-1): اليوم · 7 أيام · 30 يوم · الشهر ده · الشهر اللي فات · 90 يوم · السنة دي · مخصص
 * previous() = نفس الطول على طول قبلها (للمقارنة) · series() = أرقام الرسم مقسّمة يوم/أسبوع/شهر حسب الطول
 */
final class Period
{
    public const PRESETS = [
        'today' => 'النهارده',
        '7d' => 'آخر 7 أيام',
        '30d' => 'آخر 30 يوم',
        'month' => 'الشهر ده',
        'last_month' => 'الشهر اللي فات',
        '90d' => 'آخر 90 يوم',
        'year' => 'السنة دي',
        'custom' => 'فترة بإيدي',
    ];

    public function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to, public readonly string $preset = 'custom')
    {
    }

    public static function make(?string $preset, ?string $from = null, ?string $to = null): self
    {
        $now = CarbonImmutable::now();
        $preset = array_key_exists((string) $preset, self::PRESETS) ? $preset : '30d';

        [$a, $b] = match ($preset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'month' => [$now->startOfMonth(), $now->endOfDay()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            '90d' => [$now->subDays(89)->startOfDay(), $now->endOfDay()],
            'year' => [$now->startOfYear(), $now->endOfDay()],
            'custom' => [
                rescue(fn () => CarbonImmutable::parse((string) $from)->startOfDay(), $now->subDays(29)->startOfDay(), false),
                rescue(fn () => CarbonImmutable::parse((string) $to)->endOfDay(), $now->endOfDay(), false),
            ],
            default => [$now->subDays(29)->startOfDay(), $now->endOfDay()],
        };
        if ($a->gt($b)) {
            [$a, $b] = [$b->startOfDay(), $a->endOfDay()];
        }
        if ($a->diffInDays($b) > 1100) {   // 3 سنين بالكتير
            $a = $b->subDays(1100)->startOfDay();
        }

        return new self($a, $b, $preset);
    }

    /** نفس الطول على طول قبلها */
    public function previous(): self
    {
        $days = $this->days();

        return new self($this->from->subDays($days)->startOfDay(), $this->from->subDay()->endOfDay(), 'previous');
    }

    public function days(): int
    {
        return (int) $this->from->startOfDay()->diffInDays($this->to->startOfDay()) + 1;
    }

    public function label(): string
    {
        $f = $this->from->format('Y-m-d');
        $t = $this->to->format('Y-m-d');

        return $f === $t ? $f : "{$f} ← {$t}";
    }

    /** where بين البداية والنهاية */
    public function apply(QueryBuilder|EloquentBuilder $q, string $column = 'created_at'): QueryBuilder|EloquentBuilder
    {
        return $q->whereBetween($column, [$this->from->toDateTimeString(), $this->to->toDateTimeString()]);
    }

    /** day لحد 45 يوم · week لحد 200 · month بعد كده */
    public function bucket(): string
    {
        $d = $this->days();

        return $d <= 45 ? 'day' : ($d <= 200 ? 'week' : 'month');
    }

    /** تعبير SQL لمفتاح المجموعة (Y-m-d لأول اليوم/الأسبوع، أو Y-m) */
    public function bucketSql(string $column): string
    {
        $driver = DB::connection()->getDriverName();
        $b = $this->bucket();
        if ($driver === 'sqlite') {
            return match ($b) {
                'day' => "strftime('%Y-%m-%d', {$column})",
                'week' => "strftime('%Y-%m-%d', {$column}, 'weekday 1', '-7 days')",
                default => "strftime('%Y-%m', {$column})",
            };
        }

        return match ($b) {
            'day' => "DATE_FORMAT({$column}, '%Y-%m-%d')",
            'week' => "DATE_FORMAT(DATE_SUB({$column}, INTERVAL WEEKDAY({$column}) DAY), '%Y-%m-%d')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    /** مفاتيح الفترة بالترتيب (عشان الأيام الفاضية تبان صفر) ← [مفتاح => عنوان قصير] */
    public function keys(): array
    {
        $out = [];
        $b = $this->bucket();
        $cur = match ($b) {
            'day' => $this->from->startOfDay(),
            'week' => $this->from->startOfWeek(CarbonImmutable::MONDAY),
            default => $this->from->startOfMonth(),
        };
        while ($cur->lte($this->to)) {
            [$k, $label, $next] = match ($b) {
                'day' => [$cur->format('Y-m-d'), $cur->format('d/m'), $cur->addDay()],
                'week' => [$cur->format('Y-m-d'), $cur->format('d/m'), $cur->addWeek()],
                default => [$cur->format('Y-m'), $cur->format('m/Y'), $cur->addMonthNoOverflow()],
            };
            $out[$k] = $label;
            $cur = $next;
        }

        return $out;
    }

    /**
     * أرقام الرسم: series($query, 'created_at', 'COUNT(*)') ← ['labels' => [...], 'values' => [...]]
     * $query من غير select ولا where على التاريخ (الدالة بتحطهم)
     */
    public function series(QueryBuilder|EloquentBuilder $query, string $column = 'created_at', string $agg = 'COUNT(*)'): array
    {
        $keys = $this->keys();
        $expr = $this->bucketSql($column);
        $rows = rescue(fn () => $this->apply(clone $query, $column)->selectRaw("{$expr} as k, {$agg} as v")->groupBy(DB::raw($expr))
            ->pluck('v', 'k')->all(), [], false);

        return ['labels' => array_values($keys), 'values' => array_map(fn ($k) => round((float) ($rows[$k] ?? 0), 2), array_keys($keys))];
    }
}
