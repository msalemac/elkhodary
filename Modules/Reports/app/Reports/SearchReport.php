<?php

namespace Modules\Reports\Reports;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 🔎 بحث الموقع (R-1 — CLOSE-3): الناس كتبت إيه في 🔍 — واللي ملقاش نتيجة = مرادف ناقص أو صنف ناقص */
class SearchReport extends Report
{
    public const KINDS = ['code' => 'كودنا', 'supplier' => 'كود تاجر', 'size' => 'مقاس كاوتش', 'pcd' => 'PCD', 'rim' => 'جنط', 'name' => 'اسم / كلام'];

    public static function key(): string
    {
        return 'search';
    }

    public static function label(): string
    {
        return 'بحث الموقع 🔍';
    }

    public static function description(): string
    {
        return 'الكلمات اللي الناس كتبتها في البحث، واللي ملقتش نتيجة (ضيفها مرادف أو اشتريها).';
    }

    public static function icon(): string
    {
        return 'magnifying-glass';
    }

    public static function group(): string
    {
        return 'البحث والزوار';
    }

    public static function sort(): int
    {
        return 20;
    }

    public static function filters(): array
    {
        return [
            Select::make('f.kind')->label('نوع البحث')->options(self::KINDS)->placeholder('الكل')->native(false)->live()->withHelp('report.search.kind'),
            Toggle::make('f.staff')->label('احسب بحث الموظفين')->inline(false)->live()->withHelp('report.staff'),
        ];
    }

    private function raw(array $f)
    {
        return DB::table('search_logs')->when(empty($f['staff']), fn ($q) => $q->where('is_staff', false))
            ->when(filled($f['kind'] ?? null), fn ($q) => $q->where('kind', $f['kind']));
    }

    public function build(Period $p, array $f): array
    {
        $now = $p->apply($this->raw($f));
        $before = $p->previous()->apply($this->raw($f));
        $count = fn ($q) => (int) rescue(fn () => (clone $q)->count(), 0, false);
        $total = $count($now);
        $empty = $count((clone $now)->where('results', 0));
        $prevTotal = $count($before);
        $prevEmpty = $count((clone $before)->where('results', 0));
        $series = $p->series($this->raw($f));
        $prevSeries = $p->previous()->series($this->raw($f));

        $top = rescue(fn () => (clone $now)->groupBy('q')->selectRaw('q, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(25)->get(), collect(), false);
        $none = rescue(fn () => (clone $now)->where('results', 0)->groupBy('q')->selectRaw('q, COUNT(*) as n')->orderByDesc('n')->limit(25)->get(), collect(), false);
        $kinds = rescue(fn () => (clone $now)->groupBy('kind')->selectRaw('kind, COUNT(*) as n')->pluck('n', 'kind')->all(), [], false);

        return [
            'kpis' => [
                ['label' => 'عمليات بحث', 'value' => $total, 'prev' => $prevTotal, 'better' => 'up'],
                ['label' => 'ملقاش نتيجة', 'value' => $empty, 'prev' => $prevEmpty, 'better' => 'down'],
                ['label' => 'نسبة ملقاش', 'value' => self::pct($empty, $total), 'prev' => self::pct($prevEmpty, $prevTotal), 'fmt' => 'pct', 'better' => 'down'],
                ['label' => 'كلمات مختلفة', 'value' => $top->count() >= 25 ? '25+' : $top->count(), 'fmt' => 'text'],
            ],
            'chart' => ['title' => 'البحث ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => '⚠ ملقاش نتيجة', 'note' => 'ضيف الكلمة مرادف (كتالوج ← المرادفات) لو الصنف موجود باسم تاني — أو اشتريه.',
                    'columns' => ['q' => 'الكلمة', 'n' => 'مرات'], 'bar' => 'n', 'rows' => $none->map(fn ($r) => ['q' => $r->q, 'n' => (int) $r->n])->all()],
                ['title' => 'أكتر الكلمات', 'columns' => ['q' => 'الكلمة', 'n' => 'مرات', 'empty' => 'ملقاش'], 'bar' => 'n',
                    'rows' => $top->map(fn ($r) => ['q' => $r->q, 'n' => (int) $r->n, 'empty' => (int) $r->empty])->all()],
                ['title' => 'نوع البحث', 'columns' => ['label' => 'النوع', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => collect($kinds)->map(fn ($n, $k) => ['label' => self::KINDS[$k] ?? $k, 'n' => (int) $n])->sortByDesc('n')->values()->all()],
            ],
        ];
    }
}
