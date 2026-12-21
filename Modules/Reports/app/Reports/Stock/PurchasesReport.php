<?php

namespace Modules\Reports\Reports\Stock;

use Filament\Forms\Components\Select;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/**
 * 🚚 المشتريات والتجار (R-2 — 01 §18.5) 🔒: الفواتير المُرحّلة بس
 * المشتريات · خصم كل تاجر (متوسط/أعلى/أقل + الاتجاه عن الفترة اللي قبلها) · مقارنة التجار · تكلفة نفس المقاس بين التجار
 */
class PurchasesReport extends Report
{
    public static function key(): string
    {
        return 'purchases';
    }

    public static function label(): string
    {
        return 'المشتريات والتجار';
    }

    public static function description(): string
    {
        return 'المشتريات وخصم كل تاجر ومقارنة التجار، وتكلفة نفس المقاس عند كل تاجر.';
    }

    public static function icon(): string
    {
        return 'truck';
    }

    public static function group(): string
    {
        return 'المبيعات والمشتريات';
    }

    public static function sort(): int
    {
        return 20;
    }

    public static function sensitive(): bool
    {
        return true;
    }

    public static function filters(): array
    {
        return [
            Select::make('f.supplier')->label('التاجر')->placeholder('الكل')->native(false)->searchable()->live()->withHelp('report.purchases.supplier')
                ->options(fn () => rescue(fn () => DB::table('suppliers')->orderBy('name')->pluck('name', 'id')->all(), [], false)),
        ];
    }

    private function invoices(Period $p, array $f)
    {
        return $p->apply(DB::table('purchase_invoices as pi'), 'pi.invoice_date')->where('pi.status', 'posted')->where('pi.is_training', false)
            ->when(filled($f['supplier'] ?? null), fn ($q) => $q->where('pi.supplier_id', $f['supplier']));
    }

    private function totals(Period $p, array $f): array
    {
        $r = rescue(fn () => $this->invoices($p, $f)->selectRaw('COUNT(*) as n, SUM(pi.total) as total, SUM(pi.subtotal) as sub, SUM(pi.discount_amount) as disc, SUM(pi.vat_amount) as vat')->first(), null, false);

        return ['n' => (int) ($r->n ?? 0), 'total' => round((float) ($r->total ?? 0), 2), 'disc' => round((float) ($r->disc ?? 0), 2),
            'vat' => round((float) ($r->vat ?? 0), 2), 'pct' => (float) ($r->sub ?? 0) ? round((float) $r->disc / (float) $r->sub * 100, 1) : 0];
    }

    /** خصم كل تاجر في فترة ← [supplier_id => [n, total, avg, max, min]] */
    private function bySupplier(Period $p, array $f): Collection
    {
        return rescue(fn () => $this->invoices($p, $f)->groupBy('pi.supplier_id')
            ->selectRaw('pi.supplier_id as id, COUNT(*) as n, SUM(pi.total) as total, SUM(pi.discount_amount) as disc, SUM(pi.subtotal) as sub, MAX(pi.discount_pct) as mx, MIN(pi.discount_pct) as mn')
            ->get()->keyBy('id'), collect(), false);
    }

    /** المقاس من الخصائص: كاوتش 205/55R16 · جنط 17" (5x114.3) */
    private static function sizes(array $itemIds): array
    {
        if (! $itemIds) {
            return [];
        }
        $attrs = rescue(fn () => DB::table('attributes')->whereIn('key', ['tire_width', 'tire_ratio', 'tire_diameter', 'rim_diameter', 'pcd'])->pluck('key', 'id')->all(), [], false);
        if (! $attrs) {
            return [];
        }
        $vals = rescue(fn () => DB::table('item_attribute_values as av')->leftJoin('attribute_options as o', 'o.id', '=', 'av.option_id')
            ->whereIn('av.item_id', $itemIds)->whereIn('av.attribute_id', array_keys($attrs))
            ->get(['av.item_id', 'av.attribute_id', 'av.value_number', 'av.value_text', DB::raw('COALESCE(o.label, o.value) as opt')]), collect(), false);
        $by = [];
        foreach ($vals as $v) {
            $num = $v->value_number !== null ? rtrim(rtrim(number_format((float) $v->value_number, 1, '.', ''), '0'), '.') : null;
            $by[$v->item_id][$attrs[$v->attribute_id]] = $num ?? ($v->opt ?: $v->value_text);
        }
        $out = [];
        foreach ($by as $id => $a) {
            if (! empty($a['tire_width']) && ! empty($a['tire_ratio']) && ! empty($a['tire_diameter'])) {
                $out[$id] = "كاوتش {$a['tire_width']}/{$a['tire_ratio']}R{$a['tire_diameter']}";
            } elseif (! empty($a['rim_diameter'])) {
                $out[$id] = "جنط {$a['rim_diameter']}\"" . (! empty($a['pcd']) ? " ({$a['pcd']})" : '');
            }
        }

        return $out;
    }

    public function build(Period $p, array $f): array
    {
        $now = $this->totals($p, $f);
        $before = $this->totals($p->previous(), $f);
        $base = DB::table('purchase_invoices as pi')->where('pi.status', 'posted')->where('pi.is_training', false)
            ->when(filled($f['supplier'] ?? null), fn ($q) => $q->where('pi.supplier_id', $f['supplier']));
        $series = $p->series(clone $base, 'pi.invoice_date', 'SUM(pi.total)');
        $prevSeries = $p->previous()->series(clone $base, 'pi.invoice_date', 'SUM(pi.total)');

        $names = rescue(fn () => DB::table('suppliers')->pluck('name', 'id')->all(), [], false);
        $cur = $this->bySupplier($p, $f);
        $prev = $this->bySupplier($p->previous(), $f);
        $suppliers = $cur->map(function ($r) use ($names, $prev) {
            $avg = (float) $r->sub ? round((float) $r->disc / (float) $r->sub * 100, 1) : 0;
            $pr = $prev[$r->id] ?? null;
            $pavg = $pr && (float) $pr->sub ? round((float) $pr->disc / (float) $pr->sub * 100, 1) : null;
            $trend = $pavg === null ? '—' : ($avg > $pavg ? '▲ ' . round($avg - $pavg, 1) . '%' : ($avg < $pavg ? '▼ ' . round($pavg - $avg, 1) . '%' : '■'));

            return ['name' => $names[$r->id] ?? '#' . $r->id, 'n' => (int) $r->n, 'total' => round((float) $r->total, 2), 'avg' => $avg,
                'mx' => round((float) $r->mx, 1), 'mn' => round((float) $r->mn, 1), 'trend' => $trend];
        })->sortByDesc('total')->values()->all();

        // ── تكلفة نفس المقاس بين التجار (صافي تكلفة الوحدة بعد الخصم)
        $lines = rescue(fn () => $this->invoices($p, $f)->join('purchase_invoice_lines as l', 'l.purchase_invoice_id', '=', 'pi.id')
            ->join('item_variants as v', 'v.id', '=', 'l.variant_id')
            ->get(['v.item_id', 'pi.supplier_id', 'pi.invoice_date', 'l.net_unit_cost', 'l.base_qty']), collect(), false);
        $sizes = self::sizes($lines->pluck('item_id')->unique()->values()->all());
        $cmp = $lines->filter(fn ($l) => isset($sizes[$l->item_id]))
            ->groupBy(fn ($l) => $sizes[$l->item_id] . '|' . $l->supplier_id)
            ->map(function ($g, $k) use ($names) {
                [$size, $sid] = explode('|', $k);
                $qty = $g->sum(fn ($l) => (float) $l->base_qty);

                return ['size' => $size, 'supplier' => $names[$sid] ?? '#' . $sid,
                    'avg' => $qty ? round($g->sum(fn ($l) => (float) $l->net_unit_cost * (float) $l->base_qty) / $qty, 2) : 0,
                    'min' => round((float) $g->min('net_unit_cost'), 2), 'qty' => round($qty, 3), 'last' => (string) $g->max('invoice_date')];
            })->values();
        $multi = $cmp->groupBy('size')->filter(fn ($g) => $g->count() > 1);
        $cmpRows = $multi->flatMap(function ($g) {
            $best = $g->min('avg');

            return $g->sortBy('avg')->map(fn ($r) => $r + ['best' => $r['avg'] == $best ? '✓ الأرخص' : '+' . round(($r['avg'] - $best) / max(0.01, $best) * 100, 1) . '%']);
        })->values()->take(60)->all();

        $money = ['total' => 'money', 'avg' => 'money', 'min' => 'money', 'qty' => 'dec'];

        return [
            'kpis' => [
                ['label' => 'فواتير مُرحّلة', 'value' => $now['n'], 'prev' => $before['n'], 'better' => 'none'],
                ['label' => 'إجمالي المشتريات', 'value' => $now['total'], 'prev' => $before['total'], 'fmt' => 'money', 'better' => 'none'],
                ['label' => 'الخصم اللي أخدناه', 'value' => $now['disc'], 'prev' => $before['disc'], 'fmt' => 'money'],
                ['label' => 'متوسط نسبة الخصم', 'value' => $now['pct'], 'prev' => $before['pct'], 'fmt' => 'pct'],
                ['label' => 'الضريبة', 'value' => $now['vat'], 'prev' => $before['vat'], 'fmt' => 'money', 'better' => 'none'],
            ],
            'chart' => ['title' => 'المشتريات ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'التجار: المشتريات والخصم', 'note' => 'الاتجاه = متوسط الخصم مقارنة بنفس التاجر في الفترة اللي قبلها.',
                    'columns' => ['name' => 'التاجر', 'n' => 'فواتير', 'total' => 'المشتريات', 'avg' => 'متوسط الخصم', 'mx' => 'أعلى', 'mn' => 'أقل', 'trend' => 'الاتجاه'],
                    'bar' => 'total', 'fmt' => ['total' => 'money', 'avg' => 'pct', 'mx' => 'pct', 'mn' => 'pct'], 'rows' => $suppliers],
                ['title' => 'نفس المقاس عند كذا تاجر', 'note' => 'صافي تكلفة الوحدة بعد الخصم — المقاسات اللي اشتريناها من أكتر من تاجر بس.',
                    'columns' => ['size' => 'المقاس', 'supplier' => 'التاجر', 'avg' => 'متوسط التكلفة', 'min' => 'أقل', 'qty' => 'الكمية', 'last' => 'آخر شراء', 'best' => 'المقارنة'],
                    'fmt' => $money, 'rows' => $cmpRows],
            ],
        ];
    }
}
