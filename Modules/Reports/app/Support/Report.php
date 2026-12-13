<?php

namespace Modules\Reports\Support;

/**
 * 📊 تقرير (R-1) — كل موديول بيسجّل تقاريره: Reports::register(MyReport::class)
 *
 * build() بيرجّع:
 *   'kpis'   => [['label' => 'بحث', 'value' => 120, 'prev' => 95, 'fmt' => 'int|money|pct|text', 'better' => 'up|down|none', 'hint' => '…'], …]
 *   'chart'  => ['title' => '…', 'labels' => [...], 'series' => [['name' => 'الفترة دي', 'values' => [...]], ['name' => 'اللي قبلها', 'values' => [...]]]]
 *   'tables' => [['title' => '…', 'note' => '…', 'columns' => ['label' => 'العربية', 'n' => 'مرات'], 'bar' => 'n', 'fmt' => ['n' => 'int'], 'rows' => [[...], …]], …]
 * الفلاتر: Filament components باسم 'f.xxx' (بتتقري من $f['xxx']).
 */
abstract class Report
{
    abstract public static function key(): string;

    abstract public static function label(): string;

    public static function description(): string
    {
        return '';
    }

    /** أيقونة Phosphor */
    public static function icon(): string
    {
        return 'chart-bar';
    }

    /** عنوان المجموعة في مركز التقارير */
    public static function group(): string
    {
        return 'عام';
    }

    public static function sort(): int
    {
        return 50;
    }

    /** فيه تكلفة/ربح؟ ← محتاج كمان صلاحية "كارت الصنف" */
    public static function sensitive(): bool
    {
        return false;
    }

    /** مفتاح الشرح (ⓘ) */
    public static function helpKey(): string
    {
        return 'report.' . static::key();
    }

    /** @return list<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    public static function filters(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public static function filterDefaults(): array
    {
        return [];
    }

    abstract public function build(Period $p, array $f): array;

    // ── مساعدات

    /** نسبة التغيير (null لو مفيش أساس) */
    public static function change(float|int|null $now, float|int|null $prev): ?float
    {
        if ($prev === null || (float) $prev == 0.0) {
            return null;
        }

        return round(((float) $now - (float) $prev) / abs((float) $prev) * 100, 1);
    }

    public static function pct(float|int $part, float|int $whole): float
    {
        return $whole ? round($part / $whole * 100, 1) : 0.0;
    }
}
