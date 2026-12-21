<?php

namespace Modules\Reports\Reports;

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/**
 * 💬 الاستفسارات والتحويل (R-3 — CLOSE-2): الجديد · اتباع · ضاع · نسبة التحويل — حسب القناة والموظف
 * + أكتر الأصناف طلبًا (استفسارات + ضغطات واتساب من صفحته) + أسباب الضياع
 */
class InquiriesReport extends Report
{
    public static function key(): string
    {
        return 'inquiries';
    }

    public static function label(): string
    {
        return 'الاستفسارات والتحويل';
    }

    public static function description(): string
    {
        return 'كام استفسار جه، كام اتباع وكام ضاع وليه — حسب القناة والموظف، وأكتر الأصناف طلبًا.';
    }

    public static function icon(): string
    {
        return 'chats-circle';
    }

    public static function group(): string
    {
        return 'العملاء والاستفسارات';
    }

    private static function channels(): array
    {
        return class_exists(\Modules\Catalog\Models\Inquiry::class) ? \Modules\Catalog\Models\Inquiry::CHANNELS : [];
    }

    public static function filters(): array
    {
        return [
            Select::make('f.channel')->label('القناة')->options(self::channels())->placeholder('الكل')->native(false)->live(),
            Select::make('f.user')->label('الموظف')->placeholder('الكل')->native(false)->live()
                ->options(fn () => rescue(fn () => DB::table('users')->whereIn('id', DB::table('inquiries')->whereNotNull('handled_by')->select('handled_by'))->pluck('name', 'id')->all(), [], false)),
        ];
    }

    private function base(array $f)
    {
        return DB::table('inquiries as q')->where('q.is_training', false)
            ->when(filled($f['channel'] ?? null), fn ($x) => $x->where('q.channel', $f['channel']))
            ->when(filled($f['user'] ?? null), fn ($x) => $x->where('q.handled_by', $f['user']));
    }

    private function totals(Period $p, array $f): array
    {
        $r = rescue(fn () => $p->apply($this->base($f), 'q.created_at')
            ->selectRaw("COUNT(*) as n, SUM(q.status = 'won') as won, SUM(q.status = 'lost') as lost, SUM(q.status IN ('new')) as fresh,
                AVG(CASE WHEN q.contacted_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, q.created_at, q.contacted_at) END) as mins")->first(), null, false);
        $won = (int) ($r->won ?? 0);
        $lost = (int) ($r->lost ?? 0);

        return ['n' => (int) ($r->n ?? 0), 'won' => $won, 'lost' => $lost, 'fresh' => (int) ($r->fresh ?? 0),
            'conv' => self::pct($won, $won + $lost), 'hours' => $r && $r->mins !== null ? round((float) $r->mins / 60, 1) : null];
    }

    public function build(Period $p, array $f): array
    {
        $now = $this->totals($p, $f);
        $before = $this->totals($p->previous(), $f);
        $series = $p->series($this->base($f), 'q.created_at');
        $prevSeries = $p->previous()->series($this->base($f), 'q.created_at');
        $ch = self::channels();
        $reasons = class_exists(\Modules\Catalog\Models\Inquiry::class) ? \Modules\Catalog\Models\Inquiry::LOST_REASONS : [];

        $grp = fn (string $col, ?string $join = null) => rescue(fn () => $p->apply($this->base($f), 'q.created_at')
            ->when($join, fn ($x) => $x->leftJoin('users as u', 'u.id', '=', 'q.handled_by'))
            ->groupBy(DB::raw($col))->selectRaw("{$col} as k, COUNT(*) as n, SUM(q.status = 'won') as won, SUM(q.status = 'lost') as lost")
            ->orderByDesc('n')->get(), collect(), false);
        $row = fn ($r, $label) => ['label' => $label, 'n' => (int) $r->n, 'won' => (int) $r->won, 'lost' => (int) $r->lost, 'conv' => self::pct((int) $r->won, (int) $r->won + (int) $r->lost)];

        $lost = rescue(fn () => $p->apply($this->base($f), 'q.created_at')->where('q.status', 'lost')->groupBy('q.lost_reason')
            ->selectRaw('q.lost_reason as k, COUNT(*) as n')->orderByDesc('n')->get(), collect(), false);

        // أكتر الأصناف طلبًا: استفسارات + ضغطات واتساب من صفحة الصنف
        $inq = rescue(fn () => $p->apply($this->base($f), 'q.created_at')->whereNotNull('q.item_id')->groupBy('q.item_id')->selectRaw('q.item_id as id, COUNT(*) as n')->pluck('n', 'id')->all(), [], false);
        $wa = empty($f['channel']) && empty($f['user']) ? rescue(fn () => $p->apply(DB::table('wa_clicks'))->whereNotNull('item_id')->groupBy('item_id')->selectRaw('item_id as id, COUNT(*) as n')->pluck('n', 'id')->all(), [], false) : [];
        $ids = collect(array_keys($inq + $wa))->sortByDesc(fn ($id) => ($inq[$id] ?? 0) * 3 + ($wa[$id] ?? 0))->take(20)->values();
        $items = rescue(fn () => DB::table('items')->whereIn('id', $ids)->get(['id', 'code', 'title', 'status'])->keyBy('id'), collect(), false);
        $demand = $ids->map(fn ($id) => ['code' => $items[$id]->code ?? '#' . $id, 'title' => \Illuminate\Support\Str::limit((string) ($items[$id]->title ?? ''), 40),
            'inq' => (int) ($inq[$id] ?? 0), 'wa' => (int) ($wa[$id] ?? 0), 'status' => ['sold' => 'اتباع', 'available' => 'متاح', 'reserved' => 'محجوز'][$items[$id]->status ?? ''] ?? '—'])->all();

        return [
            'kpis' => [
                ['label' => 'استفسارات', 'value' => $now['n'], 'prev' => $before['n']],
                ['label' => 'اتباع ✓', 'value' => $now['won'], 'prev' => $before['won']],
                ['label' => 'ضاع', 'value' => $now['lost'], 'prev' => $before['lost'], 'better' => 'down'],
                ['label' => 'نسبة التحويل', 'value' => $now['conv'], 'prev' => $before['conv'], 'fmt' => 'pct', 'hint' => 'اتباع ÷ (اتباع + ضاع)'],
                ['label' => 'لسه جديد (محدش رد)', 'value' => $now['fresh'], 'better' => 'down'],
                ['label' => 'متوسط وقت أول رد', 'value' => $now['hours'] === null ? null : $now['hours'] . ' ساعة', 'fmt' => 'text'],
            ],
            'chart' => ['title' => 'الاستفسارات ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'حسب القناة', 'columns' => ['label' => 'القناة', 'n' => 'استفسارات', 'won' => 'اتباع', 'lost' => 'ضاع', 'conv' => 'التحويل'], 'bar' => 'n', 'fmt' => ['conv' => 'pct'],
                    'rows' => $grp('q.channel')->map(fn ($r) => $row($r, $ch[$r->k] ?? $r->k))->all()],
                ['title' => 'حسب الموظف', 'columns' => ['label' => 'الموظف', 'n' => 'استفسارات', 'won' => 'اتباع', 'lost' => 'ضاع', 'conv' => 'التحويل'], 'bar' => 'won', 'fmt' => ['conv' => 'pct'],
                    'rows' => $grp('u.name', 'u')->map(fn ($r) => $row($r, $r->k ?? 'محدش استلمه'))->all()],
                ['title' => 'ضاع ليه؟', 'columns' => ['label' => 'السبب', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => $lost->map(fn ($r) => ['label' => $reasons[$r->k] ?? ($r->k ?: 'من غير سبب'), 'n' => (int) $r->n])->all()],
                ['title' => '🔥 أكتر الأصناف طلبًا', 'note' => 'الاستفسارات + ضغطات واتساب من صفحة الصنف (المشاهدات مش متسجّلة).',
                    'columns' => ['code' => 'الكود', 'title' => 'الصنف', 'inq' => 'استفسارات', 'wa' => 'واتساب', 'status' => 'حالته'], 'bar' => 'inq', 'rows' => $demand],
            ],
        ];
    }
}
