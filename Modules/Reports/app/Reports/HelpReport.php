<?php

namespace Modules\Reports\Reports;

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 💡 الشروحات (R-3 — CLOSE-4): أكتر ⓘ اتفتحت · 👍👎 · الشروحات اللي محتاجة تتعدّل */
class HelpReport extends Report
{
    public static function key(): string
    {
        return 'help';
    }

    public static function label(): string
    {
        return 'الشروحات ⓘ';
    }

    public static function description(): string
    {
        return 'أكتر الشروحات اللي اتفتحت، وتقييمها 👍👎 — واللي عليه 👎 كتير محتاج يتكتب أوضح.';
    }

    public static function icon(): string
    {
        return 'lightbulb';
    }

    public static function group(): string
    {
        return 'الفريق والشروحات';
    }

    public static function sort(): int
    {
        return 60;
    }

    public static function filters(): array
    {
        return [Select::make('f.audience')->label('مين')->options(['staff' => 'الموظفين (اللوحة)', 'customer' => 'العملاء (الموقع)'])->placeholder('الكل')->native(false)->live()];
    }

    private function base(array $f)
    {
        return DB::table('help_feedback as h')->when(filled($f['audience'] ?? null), fn ($q) => $q->where('h.audience', $f['audience']));
    }

    public function build(Period $p, array $f): array
    {
        $k = fn (Period $x, string $kind) => (int) rescue(fn () => $x->apply($this->base($f), 'h.created_at')->where('h.kind', $kind)->count(), 0, false);
        $series = $p->series($this->base($f)->where('h.kind', 'view'), 'h.created_at');
        $prevSeries = $p->previous()->series($this->base($f)->where('h.kind', 'view'), 'h.created_at');
        $rows = rescue(fn () => $p->apply($this->base($f), 'h.created_at')->groupBy('h.key')
            ->selectRaw("h.key as k, SUM(h.kind = 'view') as v, SUM(h.kind = 'up') as up, SUM(h.kind = 'down') as down")->get(), collect(), false);
        $titles = rescue(fn () => DB::table('help_entries')->whereIn('key', $rows->pluck('k'))->pluck('title', 'key')->all(), [], false);
        $map = fn ($r) => ['k' => $titles[$r->k] ?? $r->k, 'key' => $r->k, 'v' => (int) $r->v, 'up' => (int) $r->up, 'down' => (int) $r->down,
            'score' => ((int) $r->up + (int) $r->down) ? self::pct((int) $r->up, (int) $r->up + (int) $r->down) : null];
        $up = $k($p, 'up');
        $down = $k($p, 'down');

        return [
            'kpis' => [
                ['label' => 'مرات فتح ⓘ', 'value' => $k($p, 'view'), 'prev' => $k($p->previous(), 'view'), 'better' => 'none'],
                ['label' => '👍', 'value' => $up, 'prev' => $k($p->previous(), 'up')],
                ['label' => '👎', 'value' => $down, 'prev' => $k($p->previous(), 'down'), 'better' => 'down'],
                ['label' => 'الرضا', 'value' => ($up + $down) ? self::pct($up, $up + $down) : null, 'fmt' => 'pct'],
            ],
            'chart' => ['title' => 'فتح الشروحات ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => '👎 محتاجة تتكتب أوضح', 'note' => 'عدّلها من الإعدادات ← الشروحات.', 'columns' => ['k' => 'الشرح', 'key' => 'المفتاح', 'down' => '👎', 'up' => '👍'], 'bar' => 'down',
                    'rows' => $rows->filter(fn ($r) => (int) $r->down > 0)->sortByDesc('down')->take(20)->map($map)->values()->all()],
                ['title' => 'أكتر الشروحات اتفتحت', 'columns' => ['k' => 'الشرح', 'v' => 'فتح', 'up' => '👍', 'down' => '👎', 'score' => 'الرضا'], 'bar' => 'v', 'fmt' => ['score' => 'pct'],
                    'rows' => $rows->sortByDesc('v')->take(25)->map($map)->values()->all()],
            ],
        ];
    }
}
