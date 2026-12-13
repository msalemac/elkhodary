<?php

namespace Modules\Reports\Reports;

use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** ✍️ الإدخال (R-3): الأصناف اللي اتضافت لكل موظف · اتنشر منها كام · المرجّع للتعديل دلوقتي وفي أنهي خانة */
class EntryReport extends Report
{
    public static function key(): string
    {
        return 'entry';
    }

    public static function label(): string
    {
        return 'الإدخال وشغل الفريق';
    }

    public static function description(): string
    {
        return 'كل موظف ضاف كام صنف، واتنشر منهم كام، واللي راجع للتعديل وفي أنهي خانة.';
    }

    public static function icon(): string
    {
        return 'pencil-simple-line';
    }

    public static function group(): string
    {
        return 'الفريق والشروحات';
    }

    private function items()
    {
        return DB::table('items as i')->whereNull('i.deleted_at')->where('i.is_training', false);
    }

    public function build(Period $p, array $f): array
    {
        $count = fn (Period $x, ?\Closure $w = null) => (int) rescue(fn () => $x->apply($this->items(), 'i.created_at')->when($w, $w)->count(), 0, false);
        $pub = fn ($q) => $q->whereIn('i.status', ['available', 'reserved', 'sold']);
        $series = $p->series($this->items(), 'i.created_at');
        $prevSeries = $p->previous()->series($this->items(), 'i.created_at');
        $returned = (int) rescue(fn () => $this->items()->where('i.status', 'returned')->count(), 0, false);
        $review = (int) rescue(fn () => $this->items()->where('i.status', 'in_review')->count(), 0, false);

        $users = rescue(fn () => $p->apply($this->items(), 'i.created_at')->leftJoin('users as u', 'u.id', '=', 'i.created_by')->groupBy('i.created_by', 'u.name')
            ->selectRaw("u.name as name, COUNT(*) as n, SUM(i.status IN ('available','reserved','sold')) as pub, SUM(i.status = 'returned') as ret, SUM(i.status IN ('draft','in_review')) as wip")
            ->orderByDesc('n')->get(), collect(), false);
        $fields = rescue(fn () => $this->items()->where('i.status', 'returned')->whereNotNull('i.review_note')->pluck('i.review_note')
            ->map(fn ($j) => (string) (json_decode((string) $j, true)['field'] ?? '') ?: 'عام')->countBy()->sortDesc(), collect(), false);
        $retList = rescue(fn () => $this->items()->where('i.status', 'returned')->leftJoin('users as u', 'u.id', '=', 'i.created_by')
            ->orderByDesc('i.updated_at')->limit(30)->get(['i.code', 'i.title', 'u.name', 'i.review_note']), collect(), false);

        return [
            'kpis' => [
                ['label' => 'أصناف اتضافت', 'value' => $count($p), 'prev' => $count($p->previous())],
                ['label' => 'اتنشر منها', 'value' => $count($p, $pub), 'prev' => $count($p->previous(), $pub)],
                ['label' => 'مستنية مراجعة (دلوقتي)', 'value' => $review, 'better' => 'down'],
                ['label' => 'راجعة للتعديل (دلوقتي)', 'value' => $returned, 'better' => 'down'],
            ],
            'chart' => ['title' => 'الأصناف المضافة ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'حسب الموظف', 'columns' => ['name' => 'الموظف', 'n' => 'ضاف', 'pub' => 'اتنشر', 'ret' => 'راجع للتعديل', 'wip' => 'مسودة/مراجعة'], 'bar' => 'n',
                    'rows' => $users->map(fn ($r) => ['name' => $r->name ?? '—', 'n' => (int) $r->n, 'pub' => (int) $r->pub, 'ret' => (int) $r->ret, 'wip' => (int) $r->wip])->all()],
                ['title' => 'المرجّع للتعديل: أنهي خانة؟', 'note' => 'الحالة دلوقتي (مش بالفترة) — الخانة اللي المراجع علّم عليها.', 'columns' => ['label' => 'الخانة', 'n' => 'أصناف'], 'bar' => 'n',
                    'rows' => $fields->map(fn ($n, $k) => ['label' => $k, 'n' => (int) $n])->values()->all()],
                ['title' => 'الأصناف الراجعة للتعديل', 'columns' => ['code' => 'الكود', 'title' => 'الصنف', 'name' => 'ضافه', 'msg' => 'الملاحظة'],
                    'rows' => $retList->map(fn ($r) => ['code' => $r->code, 'title' => \Illuminate\Support\Str::limit((string) $r->title, 35), 'name' => $r->name ?? '—',
                        'msg' => \Illuminate\Support\Str::limit((string) (json_decode((string) $r->review_note, true)['message'] ?? ''), 60)])->all()],
            ],
        ];
    }
}
