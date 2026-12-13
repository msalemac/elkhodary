<?php

namespace Modules\Reports\Reports;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 🛞 اختار لعربيتك (R-1 — اتنقل من "إحصائيات البحث" STEP 26): بيدوّروا على إيه؟ وإيه اللي ملقوهوش = اشتري ده */
class FitmentReport extends Report
{
    public const MODES = ['car' => 'بالعربية', 'tire' => 'بمقاس الكاوتش', 'rim' => 'بالجنط', 'check' => '"هيركب؟"'];

    public static function key(): string
    {
        return 'fitment';
    }

    public static function label(): string
    {
        return 'اختار لعربيتك';
    }

    public static function description(): string
    {
        return 'أكتر العربيات والمقاسات اللي اتدوّر عليها، والبحث اللي ملقاش حاجة في المخزن (= اشتري ده).';
    }

    public static function icon(): string
    {
        return 'steering-wheel';
    }

    public static function group(): string
    {
        return 'البحث والزوار';
    }

    public static function sort(): int
    {
        return 10;
    }

    public static function filters(): array
    {
        return [
            Select::make('f.mode')->label('طريقة البحث')->options(self::MODES)->placeholder('الكل')->native(false)->live()->withHelp('report.fitment.mode'),
            Toggle::make('f.staff')->label('احسب بحث الموظفين')->inline(false)->live()->withHelp('report.staff'),
        ];
    }

    private function base(Period $p, array $f)
    {
        return $p->apply(DB::table('fitment_searches'))
            ->when(empty($f['staff']), fn ($q) => $q->where('is_staff', false))
            ->when(filled($f['mode'] ?? null), fn ($q) => $q->where('mode', $f['mode']));
    }

    public function build(Period $p, array $f): array
    {
        $now = $this->base($p, $f);
        $before = $this->base($p->previous(), $f);
        $count = fn ($q) => (int) rescue(fn () => (clone $q)->count(), 0, false);
        $total = $count($now);
        $empty = $count((clone $now)->where('results', 0));
        $prevTotal = $count($before);
        $prevEmpty = $count((clone $before)->where('results', 0));
        $visitors = (int) rescue(fn () => (clone $now)->distinct('visitor')->count('visitor'), 0, false);

        $raw = DB::table('fitment_searches')->when(empty($f['staff']), fn ($q) => $q->where('is_staff', false))
            ->when(filled($f['mode'] ?? null), fn ($q) => $q->where('mode', $f['mode']));
        $series = $p->series(clone $raw);
        $prevSeries = $p->previous()->series(clone $raw);

        $carLabels = function ($ids) {
            $car = 'Modules\\Catalog\\Models\\Car';

            return class_exists($car) ? $car::query()->with('make')->whereIn('id', $ids)->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all() : [];
        };
        $cars = rescue(fn () => (clone $now)->whereNotNull('car_id')->groupBy('car_id')
            ->selectRaw('car_id, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(20)->get(), collect(), false);
        $cl = $carLabels($cars->pluck('car_id'));
        $sizes = rescue(fn () => (clone $now)->whereNotNull('query')->where('mode', 'tire')->groupBy('query')
            ->selectRaw('query, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(20)->get(), collect(), false);
        $rims = rescue(fn () => (clone $now)->whereNotNull('rim')->groupBy('rim')->selectRaw('rim, COUNT(*) as n')->orderByDesc('n')->limit(10)->get(), collect(), false);
        $modes = rescue(fn () => (clone $now)->groupBy('mode')->selectRaw('mode, COUNT(*) as n')->pluck('n', 'mode')->all(), [], false);

        $missCars = rescue(fn () => (clone $now)->where('results', 0)->where('mode', 'car')->whereNotNull('car_id')->groupBy('car_id', 'rim')
            ->selectRaw('car_id, rim, COUNT(*) as n')->orderByDesc('n')->limit(20)->get(), collect(), false);
        $ml = $carLabels($missCars->pluck('car_id'));
        $missing = $missCars->map(fn ($r) => ['what' => ($ml[$r->car_id] ?? '#' . $r->car_id) . ($r->rim ? " · جنط {$r->rim}\"" : ''), 'n' => (int) $r->n])
            ->merge(rescue(fn () => (clone $now)->where('results', 0)->whereNull('car_id')->whereNotNull('query')->where('mode', '!=', 'check')
                ->groupBy('query')->selectRaw('query, COUNT(*) as n')->orderByDesc('n')->limit(15)->get(), collect(), false)
                ->map(fn ($r) => ['what' => 'مقاس ' . $r->query, 'n' => (int) $r->n]))
            ->sortByDesc('n')->values()->take(25)->all();

        return [
            'kpis' => [
                ['label' => 'عمليات بحث', 'value' => $total, 'prev' => $prevTotal, 'better' => 'up'],
                ['label' => 'زوار بحثوا', 'value' => $visitors, 'fmt' => 'int', 'better' => 'up'],
                ['label' => 'ملقاش حاجة', 'value' => $empty, 'prev' => $prevEmpty, 'better' => 'down', 'hint' => 'فرصة شراء أو مقاس/مرادف ناقص'],
                ['label' => 'نسبة ملقاش', 'value' => self::pct($empty, $total), 'prev' => self::pct($prevEmpty, $prevTotal), 'fmt' => 'pct', 'better' => 'down'],
            ],
            'chart' => ['title' => 'البحث ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => '🛒 اشتري ده (ملقاش حاجة)', 'note' => 'عربيات ومقاسات الناس دوّرت عليها ومكانش عندنا حاجة تركب.',
                    'columns' => ['what' => 'اتدوّر على', 'n' => 'مرات'], 'bar' => 'n', 'rows' => $missing],
                ['title' => 'أكتر العربيات', 'columns' => ['label' => 'العربية', 'n' => 'مرات', 'empty' => 'ملقاش'], 'bar' => 'n',
                    'rows' => $cars->map(fn ($r) => ['label' => $cl[$r->car_id] ?? '#' . $r->car_id, 'n' => (int) $r->n, 'empty' => (int) $r->empty])->all()],
                ['title' => 'أكتر المقاسات', 'columns' => ['label' => 'المقاس', 'n' => 'مرات', 'empty' => 'ملقاش'], 'bar' => 'n',
                    'rows' => $sizes->map(fn ($r) => ['label' => $r->query, 'n' => (int) $r->n, 'empty' => (int) $r->empty])->all()],
                ['title' => 'أقطار الجنوط', 'columns' => ['label' => 'القطر', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => $rims->map(fn ($r) => ['label' => $r->rim . '"', 'n' => (int) $r->n])->all()],
                ['title' => 'طريقة البحث', 'columns' => ['label' => 'الطريقة', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => collect($modes)->map(fn ($n, $m) => ['label' => self::MODES[$m] ?? $m, 'n' => (int) $n])->sortByDesc('n')->values()->all()],
            ],
        ];
    }
}
