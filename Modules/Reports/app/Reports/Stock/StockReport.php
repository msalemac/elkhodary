<?php

namespace Modules\Reports\Reports\Stock;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;
use Modules\Reports\Support\Reports;

/**
 * 📦 المخزون (R-3): الرصيد دلوقتي (مش بالفترة) · الراكد · قلة المخزون · حسب المكان والقسم · 🔒 القيمة بمتوسط التكلفة
 * الفترة بتأثر على: الرسم (الكمية اللي اتصرفت) و"الراكد" بيتحسب بعدد الأيام اللي تختاره.
 */
class StockReport extends Report
{
    public static function key(): string
    {
        return 'stock';
    }

    public static function label(): string
    {
        return 'المخزون';
    }

    public static function description(): string
    {
        return 'الرصيد والراكد وقلة المخزون حسب المكان والقسم — وقيمة المخزون بالتكلفة 🔒.';
    }

    public static function icon(): string
    {
        return 'stack';
    }

    public static function group(): string
    {
        return 'المخزون';
    }

    public static function filters(): array
    {
        return [
            Select::make('f.location')->label('المكان')->placeholder('الكل')->native(false)->live()
                ->options(fn () => rescue(fn () => DB::table('storage_locations')->orderBy('name')->pluck('name', 'id')->all(), [], false)),
            Select::make('f.category')->label('القسم')->placeholder('الكل')->native(false)->searchable()->live()
                ->options(fn () => rescue(fn () => DB::table('categories')->orderBy('name')->pluck('name', 'id')->all(), [], false)),
            TextInput::make('f.stagnant')->label('راكد بعد كام يوم من غير بيع')->numeric()->minValue(7)->maxValue(720)->default(60)->live(onBlur: true)->withHelp('report.stock.stagnant'),
        ];
    }

    public static function filterDefaults(): array
    {
        return ['stagnant' => 60];
    }

    /** النسخ اللي في المخزن (alias v · i · c) — من غير المسودات والتدريب */
    private function variants(array $f)
    {
        return DB::table('item_variants as v')->join('items as i', 'i.id', '=', 'v.item_id')
            ->leftJoin('variant_cost_stats as c', 'c.variant_id', '=', 'v.id')
            ->whereNull('v.deleted_at')->whereNull('i.deleted_at')->where('i.is_training', false)->whereNotIn('i.status', ['draft'])
            ->when(filled($f['location'] ?? null), fn ($q) => $q->where('v.storage_location_id', $f['location']))
            ->when(filled($f['category'] ?? null), fn ($q) => $q->where('i.primary_category_id', $f['category']));
    }

    public function build(Period $p, array $f): array
    {
        $cost = Reports::canSeeCost();
        $days = max(7, min(720, (int) ($f['stagnant'] ?? 60) ?: 60));
        $lastOut = DB::table('stock_movements')->selectRaw('MAX(created_at)')->whereColumn('stock_movements.variant_id', 'v.id')->where('type', 'out');
        $inStock = fn () => $this->variants($f)->where('v.stock_qty', '>', 0);

        $t = rescue(fn () => $inStock()->selectRaw('COUNT(*) as n, SUM(v.stock_qty) as qty, SUM(v.reserved_qty) as res, SUM(v.stock_qty * COALESCE(c.avg_cost, 0)) as val, SUM(c.avg_cost IS NULL) as nocost')->first(), null, false);
        $low = (int) rescue(fn () => $this->variants($f)->whereNotNull('v.low_stock_threshold')->whereRaw('v.stock_qty - v.reserved_qty <= v.low_stock_threshold')->count(), 0, false);
        $neg = (int) rescue(fn () => $this->variants($f)->where('v.stock_qty', '<', 0)->count(), 0, false);
        $stagnantQ = fn () => $inStock()->whereNotExists(fn ($q) => $q->from('stock_movements')->whereColumn('stock_movements.variant_id', 'v.id')
            ->where('type', 'out')->where('created_at', '>=', now()->subDays($days)));
        $stagnantN = (int) rescue(fn () => $stagnantQ()->count(), 0, false);
        $stagnantVal = (float) rescue(fn () => $stagnantQ()->sum(DB::raw('v.stock_qty * COALESCE(c.avg_cost, 0)')), 0, false);

        $kpis = [
            ['label' => 'نسخ عندها رصيد', 'value' => (int) ($t->n ?? 0), 'better' => 'none'],
            ['label' => 'إجمالي الكمية', 'value' => (float) ($t->qty ?? 0), 'fmt' => 'dec', 'better' => 'none'],
            ['label' => 'محجوز', 'value' => (float) ($t->res ?? 0), 'fmt' => 'dec', 'better' => 'none'],
            ['label' => 'تحت حد القلة', 'value' => $low, 'better' => 'down'],
            ['label' => "راكد (+{$days} يوم)", 'value' => $stagnantN, 'better' => 'down'],
            ['label' => 'رصيد بالسالب', 'value' => $neg, 'better' => 'down'],
        ];
        if ($cost) {
            $kpis[] = ['label' => '🔒 قيمة المخزون (متوسط التكلفة)', 'value' => round((float) ($t->val ?? 0), 2), 'fmt' => 'money', 'better' => 'none',
                'hint' => ((int) ($t->nocost ?? 0)) . ' نسخة من غير تكلفة معروفة (رصيد افتتاحي) مش محسوبة'];
            $kpis[] = ['label' => '🔒 قيمة الراكد', 'value' => round($stagnantVal, 2), 'fmt' => 'money', 'better' => 'down'];
        }

        // الرسم: الكمية اللي اتصرفت (مبيعات) في الفترة
        $out = DB::table('stock_movements as m')->join('item_variants as v', 'v.id', '=', 'm.variant_id')->join('items as i', 'i.id', '=', 'v.item_id')->where('m.type', 'out')
            ->when(filled($f['location'] ?? null), fn ($q) => $q->where('v.storage_location_id', $f['location']))
            ->when(filled($f['category'] ?? null), fn ($q) => $q->where('i.primary_category_id', $f['category']));
        $series = $p->series(clone $out, 'm.created_at', 'SUM(-m.qty)');
        $prevSeries = $p->previous()->series(clone $out, 'm.created_at', 'SUM(-m.qty)');

        $val = $cost ? ['val' => '🔒 القيمة'] : [];
        $locs = rescue(fn () => $inStock()->leftJoin('storage_locations as l', 'l.id', '=', 'v.storage_location_id')->groupBy('v.storage_location_id', 'l.name')
            ->selectRaw('l.name as name, COUNT(*) as n, SUM(v.stock_qty) as qty, SUM(v.stock_qty * COALESCE(c.avg_cost, 0)) as val')->orderByDesc('qty')->get(), collect(), false);
        $cats = rescue(fn () => $inStock()->leftJoin('categories as g', 'g.id', '=', 'i.primary_category_id')->groupBy('i.primary_category_id', 'g.name')
            ->selectRaw('g.name as name, COUNT(*) as n, SUM(v.stock_qty) as qty, SUM(v.stock_qty * COALESCE(c.avg_cost, 0)) as val')->orderByDesc($cost ? 'val' : 'qty')->limit(25)->get(), collect(), false);
        $stagnant = rescue(fn () => $stagnantQ()->select('v.sku', 'i.title', 'v.stock_qty')
            ->selectSub($lastOut, 'last_out')->selectRaw('v.stock_qty * COALESCE(c.avg_cost, 0) as val')->orderByDesc('val')->orderByDesc('v.stock_qty')->limit(40)->get(), collect(), false);
        $lowRows = rescue(fn () => $this->variants($f)->whereNotNull('v.low_stock_threshold')->whereRaw('v.stock_qty - v.reserved_qty <= v.low_stock_threshold')
            ->select('v.sku', 'i.title', 'v.stock_qty', 'v.reserved_qty', 'v.low_stock_threshold')->orderBy('v.stock_qty')->limit(40)->get(), collect(), false);

        $g = fn ($r) => ['name' => $r->name ?? '—', 'n' => (int) $r->n, 'qty' => round((float) $r->qty, 3), 'val' => round((float) $r->val, 2)];
        $fmt = ['qty' => 'dec', 'val' => 'money'];

        return [
            'kpis' => $kpis,
            'chart' => ['title' => 'الكمية اللي اتصرفت (مبيعات) ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => "🐌 راكد — ما اتباعش من {$days} يوم", 'note' => 'فكّر في عرض أو تخفيض أو نقل لمكان أوضح في المعرض.',
                    'columns' => ['sku' => 'الكود', 'title' => 'الصنف', 'qty' => 'الرصيد', 'last' => 'آخر بيع'] + $val, 'fmt' => $fmt,
                    'rows' => $stagnant->map(fn ($r) => ['sku' => $r->sku, 'title' => \Illuminate\Support\Str::limit((string) $r->title, 40), 'qty' => round((float) $r->stock_qty, 3),
                        'last' => $r->last_out ? substr((string) $r->last_out, 0, 10) : 'ما اتباعش أبدًا', 'val' => round((float) $r->val, 2)])->all()],
                ['title' => '⚠ تحت حد القلة', 'columns' => ['sku' => 'الكود', 'title' => 'الصنف', 'avail' => 'المتاح', 'th' => 'الحد'], 'fmt' => ['avail' => 'dec', 'th' => 'dec'],
                    'rows' => $lowRows->map(fn ($r) => ['sku' => $r->sku, 'title' => \Illuminate\Support\Str::limit((string) $r->title, 40),
                        'avail' => round((float) $r->stock_qty - (float) $r->reserved_qty, 3), 'th' => round((float) $r->low_stock_threshold, 3)])->all()],
                ['title' => 'حسب المكان', 'columns' => ['name' => 'المكان', 'n' => 'نسخ', 'qty' => 'الكمية'] + $val, 'bar' => $cost ? 'val' : 'qty', 'fmt' => $fmt, 'rows' => $locs->map($g)->all()],
                ['title' => 'حسب القسم', 'columns' => ['name' => 'القسم', 'n' => 'نسخ', 'qty' => 'الكمية'] + $val, 'bar' => $cost ? 'val' : 'qty', 'fmt' => $fmt, 'rows' => $cats->map($g)->all()],
            ],
        ];
    }
}
