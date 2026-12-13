<?php

namespace Modules\Reports\Reports;

use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 🔒 وضع الأسعار (R-4): مين دخل وإمتى ومن أنهي جهاز · شاف أنهي أصناف · المحاولات الغلط */
class PriceModeReport extends Report
{
    public static function key(): string
    {
        return 'price_mode';
    }

    public static function label(): string
    {
        return 'وضع الأسعار';
    }

    public static function description(): string
    {
        return 'مين دخل وضع الأسعار في المعرض وإمتى ومن أنهي جهاز، وشاف أسعار أنهي أصناف، والمحاولات الغلط.';
    }

    public static function icon(): string
    {
        return 'lock-key';
    }

    public static function group(): string
    {
        return 'الفريق والشروحات';
    }

    public static function sort(): int
    {
        return 70;
    }

    public function build(Period $p, array $f): array
    {
        $s = fn (Period $x) => $x->apply(DB::table('price_mode_sessions as s'), 's.created_at');
        $a = fn (Period $x, bool $ok) => (int) rescue(fn () => $x->apply(DB::table('price_mode_attempts'))->where('success', $ok)->count(), 0, false);
        $n = fn (Period $x) => (int) rescue(fn () => $s($x)->count(), 0, false);
        $v = fn (Period $x) => (int) rescue(fn () => $x->apply(DB::table('price_mode_views'))->count(), 0, false);
        $series = $p->series(DB::table('price_mode_sessions as s'), 's.created_at');
        $prevSeries = $p->previous()->series(DB::table('price_mode_sessions as s'), 's.created_at');
        $locks = (int) rescue(fn () => $p->apply(DB::table('price_mode_attempts'))->where('note', 'locked')->count(), 0, false);

        $users = rescue(fn () => $s($p)->leftJoin('users as u', 'u.id', '=', 's.user_id')->groupBy('s.user_id', 'u.name')
            ->selectRaw('u.name as name, COUNT(*) as n, SUM(s.views) as views, MAX(s.created_at) as last')->orderByDesc('n')->get(), collect(), false);
        $items = rescue(fn () => $p->apply(DB::table('price_mode_views as w'), 'w.created_at')->join('items as i', 'i.id', '=', 'w.item_id')
            ->groupBy('w.item_id', 'i.code', 'i.title')->selectRaw('i.code as code, i.title as title, COUNT(*) as n')->orderByDesc('n')->limit(25)->get(), collect(), false);
        $log = rescue(fn () => $s($p)->leftJoin('users as u', 'u.id', '=', 's.user_id')->leftJoin('price_mode_devices as d', 'd.id', '=', 's.device_id')
            ->orderByDesc('s.created_at')->limit(40)->get(['u.name', 'd.name as device', 's.ip', 's.created_at', 's.ended_at', 's.end_reason', 's.views']), collect(), false);
        $bad = rescue(fn () => $p->apply(DB::table('price_mode_attempts as t'), 't.created_at')->where('t.success', false)
            ->leftJoin('price_mode_devices as d', 'd.id', '=', 't.device_id')->groupBy('t.ip', 'd.name', 't.note')
            ->selectRaw('COALESCE(d.name, t.ip) as src, t.note as note, COUNT(*) as n, MAX(t.created_at) as last')->orderByDesc('n')->limit(20)->get(), collect(), false);
        $notes = ['wrong' => 'رمز غلط', 'locked' => 'وهو مقفول', 'device' => 'جهاز مش مسموح', 'disabled' => 'والوضع مقفول'];
        $reasons = ['exit' => 'خروج', 'timeout' => 'المدة خلصت', 'revoked' => 'اتلغى'];

        return [
            'kpis' => [
                ['label' => 'مرات دخول', 'value' => $n($p), 'prev' => $n($p->previous()), 'better' => 'none'],
                ['label' => 'أصناف اتشاف سعرها', 'value' => $v($p), 'prev' => $v($p->previous()), 'better' => 'none'],
                ['label' => 'محاولات غلط', 'value' => $a($p, false), 'prev' => $a($p->previous(), false), 'better' => 'down'],
                ['label' => 'محاولات وهو مقفول', 'value' => $locks, 'better' => 'down'],
            ],
            'chart' => ['title' => 'مرات الدخول ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'حسب الموظف', 'columns' => ['name' => 'الموظف', 'n' => 'مرات', 'views' => 'أصناف', 'last' => 'آخر مرة'], 'bar' => 'n',
                    'rows' => $users->map(fn ($r) => ['name' => $r->name ?? '—', 'n' => (int) $r->n, 'views' => (int) $r->views, 'last' => substr((string) $r->last, 0, 16)])->all()],
                ['title' => 'أكتر أصناف اتسأل على سعرها', 'columns' => ['code' => 'الكود', 'title' => 'الصنف', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => $items->map(fn ($r) => ['code' => $r->code, 'title' => \Illuminate\Support\Str::limit((string) $r->title, 40), 'n' => (int) $r->n])->all()],
                ['title' => '⚠ المحاولات الغلط', 'columns' => ['src' => 'الجهاز / IP', 'note' => 'النوع', 'n' => 'مرات', 'last' => 'آخر مرة'], 'bar' => 'n',
                    'rows' => $bad->map(fn ($r) => ['src' => $r->src, 'note' => $notes[$r->note] ?? $r->note, 'n' => (int) $r->n, 'last' => substr((string) $r->last, 0, 16)])->all()],
                ['title' => 'السجل', 'columns' => ['at' => 'إمتى', 'name' => 'الموظف', 'device' => 'الجهاز', 'views' => 'أصناف', 'end' => 'الخروج'],
                    'rows' => $log->map(fn ($r) => ['at' => substr((string) $r->created_at, 0, 16), 'name' => $r->name ?? '—', 'device' => $r->device ?: $r->ip,
                        'views' => (int) $r->views, 'end' => $r->ended_at ? ($reasons[$r->end_reason] ?? $r->end_reason) : 'لسه / اتقفل المتصفح'])->all()],
            ],
        ];
    }
}
