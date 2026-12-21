<?php

namespace Modules\Reports\Reports\Stock;

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;
use Modules\Reports\Support\Reports;

/**
 * 💰 المبيعات والربح (R-2 — 02 §34): صافي المبيعات (بعد خصم البيعة والمرتجع) · عدد البيعات · متوسط البيعة · المرتجع
 * الربح والهامش بيظهروا بس لصلاحية "كارت الصنف" — بالطريقة اللي تختارها (المتوسط / FIFO / آخر سعر)
 * المرتجع بيتحسب على تاريخ البيعة الأصلية.
 */
class SalesReport extends Report
{
    public const METHODS = ['avg' => 'المتوسط المرجّح', 'fifo' => 'FIFO (الأقدم الأول)', 'last' => 'آخر سعر شراء'];

    public const BY = ['category' => 'القسم', 'brand' => 'الماركة', 'condition' => 'الحالة (جديد/استيراد/…)'];

    public static function key(): string
    {
        return 'sales';
    }

    public static function label(): string
    {
        return 'المبيعات والربح';
    }

    public static function description(): string
    {
        return 'صافي المبيعات بعد الخصم والمرتجع، حسب القسم والماركة والحالة — والربح بالطريقة اللي تختارها.';
    }

    public static function icon(): string
    {
        return 'currency-circle-dollar';
    }

    public static function group(): string
    {
        return 'المبيعات والمشتريات';
    }

    public static function sort(): int
    {
        return 10;
    }

    public static function filters(): array
    {
        $payments = class_exists(\Modules\Stock\Models\Sale::class) ? \Modules\Stock\Models\Sale::PAYMENTS : [];

        return [
            Select::make('f.method')->label('اعرض الربح بـ')->options(self::METHODS)->native(false)->selectablePlaceholder(false)->live()
                ->visible(fn () => Reports::canSeeCost())->withHelp('report.sales.method'),
            Select::make('f.by')->label('قسّم حسب')->options(self::BY)->native(false)->selectablePlaceholder(false)->live()->withHelp('report.sales.by'),
            Select::make('f.payment')->label('طريقة الدفع')->options($payments)->placeholder('الكل')->native(false)->live(),
            Select::make('f.user')->label('الموظف')->placeholder('الكل')->native(false)->searchable()->live()
                ->options(fn () => rescue(fn () => DB::table('users')->whereIn('id', DB::table('sales')->whereNotNull('user_id')->select('user_id'))->pluck('name', 'id')->all(), [], false)),
        ];
    }

    public static function filterDefaults(): array
    {
        return ['method' => rescue(fn () => app(\Modules\Stock\Settings\FinanceSettings::class)->cost_method, 'avg', false) ?: 'avg', 'by' => 'category'];
    }

    /** سطور البيع المتصفّية (alias: sl · s · v · i) */
    private function lines(array $f)
    {
        return DB::table('sale_lines as sl')
            ->join('sales as s', 's.id', '=', 'sl.sale_id')->where('s.is_training', false)
            ->join('item_variants as v', 'v.id', '=', 'sl.variant_id')
            ->join('items as i', 'i.id', '=', 'v.item_id')
            ->when(filled($f['payment'] ?? null), fn ($q) => $q->where('s.payment_method', $f['payment']))
            ->when(filled($f['user'] ?? null), fn ($q) => $q->where('s.user_id', $f['user']));
    }

    /** صافي الإيراد للسطر = إجماليه × (1 − خصم البيعة/قبل الخصم) × (الكمية − المرتجع)/الكمية */
    private const REV = 'sl.line_total * (1 - COALESCE(s.discount_amount / NULLIF(s.subtotal, 0), 0)) * (sl.base_qty - sl.returned_qty) / NULLIF(sl.base_qty, 0)';

    private static function cost(string $m): string
    {
        $col = 'sl.cost_' . (in_array($m, ['avg', 'fifo', 'last'], true) ? $m : 'avg');

        return "COALESCE({$col}, 0) * (sl.base_qty - sl.returned_qty)";
    }

    private function totals(Period $p, array $f): array
    {
        $cost = self::cost($f['method'] ?? 'avg');
        $r = rescue(fn () => $p->apply($this->lines($f), 's.sale_date')
            ->selectRaw('SUM(' . self::REV . ') as rev, SUM(' . $cost . ') as cost, COUNT(DISTINCT s.id) as n, SUM(sl.base_qty - sl.returned_qty) as qty')->first(), null, false);
        $ret = (float) rescue(fn () => $p->apply(DB::table('sales as s')->where('s.is_training', false), 's.sale_date')
            ->when(filled($f['payment'] ?? null), fn ($q) => $q->where('s.payment_method', $f['payment']))
            ->when(filled($f['user'] ?? null), fn ($q) => $q->where('s.user_id', $f['user']))->sum('s.returned_amount'), 0, false);
        $rev = round((float) ($r->rev ?? 0), 2);
        $c = round((float) ($r->cost ?? 0), 2);

        return ['rev' => $rev, 'cost' => $c, 'profit' => round($rev - $c, 2), 'n' => (int) ($r->n ?? 0), 'qty' => (float) ($r->qty ?? 0), 'ret' => $ret,
            'avg' => ($r->n ?? 0) ? round($rev / $r->n, 2) : 0, 'margin' => $rev ? round(($rev - $c) / $rev * 100, 1) : 0];
    }

    public function build(Period $p, array $f): array
    {
        $seeCost = \Modules\System\Support\Fields::can('profit');   // F-1: الربح والهامش (خانة الربح)
        $cost = self::cost($f['method'] ?? 'avg');
        $now = $this->totals($p, $f);
        $before = $this->totals($p->previous(), $f);

        $kpis = [
            ['label' => 'صافي المبيعات', 'value' => $now['rev'], 'prev' => $before['rev'], 'fmt' => 'money', 'hint' => 'بعد خصم البيعة والمرتجع'],
            ['label' => 'عدد البيعات', 'value' => $now['n'], 'prev' => $before['n']],
            ['label' => 'متوسط البيعة', 'value' => $now['avg'], 'prev' => $before['avg'], 'fmt' => 'money'],
            ['label' => 'المرتجع', 'value' => $now['ret'], 'prev' => $before['ret'], 'fmt' => 'money', 'better' => 'down'],
        ];
        if ($seeCost) {
            $kpis[] = ['label' => '🔒 الربح (' . (self::METHODS[$f['method'] ?? 'avg'] ?? '') . ')', 'value' => $now['profit'], 'prev' => $before['profit'], 'fmt' => 'money'];
            $kpis[] = ['label' => '🔒 هامش الربح', 'value' => $now['margin'], 'prev' => $before['margin'], 'fmt' => 'pct'];
        }

        $series = $p->series($this->lines($f), 's.sale_date', 'SUM(' . self::REV . ')');
        $prevSeries = $p->previous()->series($this->lines($f), 's.sale_date', 'SUM(' . self::REV . ')');

        // ── حسب القسم/الماركة/الحالة
        [$join, $nameCol, $idCol] = match ($f['by'] ?? 'category') {
            'brand' => ['brands', 'g.name', 'i.brand_id'],
            'condition' => ['conditions', 'g.name', 'i.condition_id'],
            default => ['categories', 'g.name', 'i.primary_category_id'],
        };
        $cols = ['name' => self::BY[$f['by'] ?? 'category'] ?? 'القسم', 'qty' => 'الكمية', 'rev' => 'صافي المبيعات'];
        if ($seeCost) {
            $cols += ['profit' => '🔒 الربح', 'margin' => '🔒 الهامش'];
        }
        $groups = rescue(fn () => $p->apply($this->lines($f), 's.sale_date')->leftJoin("{$join} as g", 'g.id', '=', DB::raw($idCol))
            ->groupBy(DB::raw($idCol), DB::raw($nameCol))
            ->selectRaw("{$nameCol} as name, SUM(sl.base_qty - sl.returned_qty) as qty, SUM(" . self::REV . ") as rev, SUM({$cost}) as cost")
            ->orderByDesc('rev')->limit(30)->get(), collect(), false);
        $map = fn ($r) => ['name' => $r->name ?? '—', 'qty' => round((float) $r->qty, 3), 'rev' => round((float) $r->rev, 2),
            'profit' => round((float) $r->rev - (float) $r->cost, 2), 'margin' => (float) $r->rev ? round(((float) $r->rev - (float) $r->cost) / (float) $r->rev * 100, 1) : 0];

        // ── أكتر الأصناف
        $items = rescue(fn () => $p->apply($this->lines($f), 's.sale_date')->groupBy('v.id', 'v.sku', 'i.title')
            ->selectRaw("v.sku as name, i.title as title, SUM(sl.base_qty - sl.returned_qty) as qty, SUM(" . self::REV . ") as rev, SUM({$cost}) as cost")
            ->orderByDesc('rev')->limit(20)->get(), collect(), false);
        $itemCols = ['name' => 'الكود', 'title' => 'الصنف', 'qty' => 'الكمية', 'rev' => 'صافي المبيعات'] + ($seeCost ? ['profit' => '🔒 الربح'] : []);

        // ── الدفع والموظفين
        $pay = rescue(fn () => $p->apply($this->lines($f), 's.sale_date')->groupBy('s.payment_method')
            ->selectRaw('s.payment_method as m, COUNT(DISTINCT s.id) as n, SUM(' . self::REV . ') as rev')->orderByDesc('rev')->get(), collect(), false);
        $payments = class_exists(\Modules\Stock\Models\Sale::class) ? \Modules\Stock\Models\Sale::PAYMENTS : [];
        $users = rescue(fn () => $p->apply($this->lines($f), 's.sale_date')->leftJoin('users as u', 'u.id', '=', 's.user_id')->groupBy('s.user_id', 'u.name')
            ->selectRaw('u.name as name, COUNT(DISTINCT s.id) as n, SUM(' . self::REV . ') as rev')->orderByDesc('rev')->get(), collect(), false);

        $money = ['rev' => 'money', 'profit' => 'money', 'margin' => 'pct', 'qty' => 'dec'];

        return [
            'kpis' => $kpis,
            'chart' => ['title' => 'صافي المبيعات ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'حسب ' . (self::BY[$f['by'] ?? 'category'] ?? 'القسم'), 'columns' => $cols, 'bar' => 'rev', 'fmt' => $money,
                    'note' => 'المرتجع بيتخصم من البيعة الأصلية (بتاريخها).', 'rows' => $groups->map($map)->all()],
                ['title' => 'أكتر الأصناف مبيعًا', 'columns' => $itemCols, 'bar' => 'rev', 'fmt' => $money,
                    'rows' => $items->map(fn ($r) => $map($r) + ['title' => \Illuminate\Support\Str::limit((string) $r->title, 45)])->all()],
                ['title' => 'طرق الدفع', 'columns' => ['m' => 'الطريقة', 'n' => 'بيعات', 'rev' => 'صافي المبيعات'], 'bar' => 'rev', 'fmt' => $money,
                    'rows' => $pay->map(fn ($r) => ['m' => $payments[$r->m] ?? $r->m, 'n' => (int) $r->n, 'rev' => round((float) $r->rev, 2)])->all()],
                ['title' => 'الموظفين', 'columns' => ['name' => 'الموظف', 'n' => 'بيعات', 'rev' => 'صافي المبيعات'], 'bar' => 'rev', 'fmt' => $money,
                    'rows' => $users->map(fn ($r) => ['name' => $r->name ?? '—', 'n' => (int) $r->n, 'rev' => round((float) $r->rev, 2)])->all()],
            ],
        ];
    }
}
