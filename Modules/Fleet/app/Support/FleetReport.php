<?php

namespace Modules\Fleet\Support;

use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 🚚 تقرير الأساطيل (L-2) — الشغل والمبالغ لكل شركة وعربية · "الشهر اللي فات" + طباعة/PDF = التقرير الشهري للشركة */
class FleetReport extends Report
{
    public static function key(): string
    {
        return 'fleet';
    }

    public static function label(): string
    {
        return 'الشركات والأساطيل';
    }

    public static function description(): string
    {
        return 'الشغل اللي اتعمل لكل شركة وعربية والمبالغ — اختار شركة و"الشهر اللي فات" واطبعه = التقرير الشهري.';
    }

    public static function icon(): string
    {
        return 'truck';
    }

    public static function group(): string
    {
        return 'العملاء والاستفسارات';
    }

    public static function sort(): int
    {
        return 40;
    }

    public static function filters(): array
    {
        return [Select::make('f.company')->label('الشركة')->placeholder('كل الشركات')->native(false)->searchable()->live()->withHelp('fleet.report_company')
            ->options(fn () => rescue(fn () => DB::table('fleet_companies')->orderBy('name')->pluck('name', 'id')->all(), [], false))];
    }

    public static function filterDefaults(): array
    {
        return ['company' => request()->integer('company') ?: null];
    }

    private function base(array $f)
    {
        return DB::table('fleet_jobs as j')->where('j.is_training', false)->when(filled($f['company'] ?? null), fn ($q) => $q->where('j.fleet_company_id', $f['company']));
    }

    public function build(Period $p, array $f): array
    {
        $t = fn (Period $x) => rescue(fn () => $x->apply($this->base($f), 'j.done_at')->selectRaw('COUNT(*) as n, SUM(j.amount) as amt, COUNT(DISTINCT j.fleet_vehicle_id) as v')->first(), null, false);
        $now = $t($p);
        $prev = $t($p->previous());
        $series = $p->series($this->base($f), 'j.done_at', 'SUM(j.amount)');
        $prevSeries = $p->previous()->series($this->base($f), 'j.done_at', 'SUM(j.amount)');
        $companies = rescue(fn () => $p->apply($this->base($f), 'j.done_at')->join('fleet_companies as c', 'c.id', '=', 'j.fleet_company_id')
            ->groupBy('j.fleet_company_id', 'c.name')->selectRaw('c.name as name, COUNT(*) as n, SUM(j.amount) as amt')->orderByDesc('amt')->get(), collect(), false);
        $vehicles = rescue(fn () => $p->apply($this->base($f), 'j.done_at')->leftJoin('fleet_vehicles as v', 'v.id', '=', 'j.fleet_vehicle_id')
            ->groupBy('j.fleet_vehicle_id', 'v.label', 'v.plate')->selectRaw('v.label as label, v.plate as plate, COUNT(*) as n, SUM(j.amount) as amt, MAX(j.odometer) as km')
            ->orderByDesc('amt')->limit(40)->get(), collect(), false);
        $log = rescue(fn () => $p->apply($this->base($f), 'j.done_at')->leftJoin('fleet_vehicles as v', 'v.id', '=', 'j.fleet_vehicle_id')
            ->orderBy('j.done_at')->limit(200)->get(['j.done_at', 'v.label', 'v.plate', 'j.work', 'j.odometer', 'j.amount', 'j.invoice_ref']), collect(), false);

        return [
            'kpis' => [
                ['label' => 'شغلانات', 'value' => (int) ($now->n ?? 0), 'prev' => (int) ($prev->n ?? 0)],
                ['label' => 'المبلغ', 'value' => round((float) ($now->amt ?? 0), 2), 'prev' => round((float) ($prev->amt ?? 0), 2), 'fmt' => 'money'],
                ['label' => 'عربيات اتخدمت', 'value' => (int) ($now->v ?? 0), 'prev' => (int) ($prev->v ?? 0)],
            ],
            'chart' => ['title' => 'المبالغ ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'حسب الشركة', 'columns' => ['name' => 'الشركة', 'n' => 'شغلانات', 'amt' => 'المبلغ'], 'bar' => 'amt', 'fmt' => ['amt' => 'money'],
                    'rows' => $companies->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n, 'amt' => round((float) $r->amt, 2)])->all()],
                ['title' => 'حسب العربية', 'columns' => ['label' => 'العربية', 'plate' => 'النمرة', 'n' => 'شغلانات', 'km' => 'آخر عداد', 'amt' => 'المبلغ'], 'bar' => 'amt', 'fmt' => ['amt' => 'money'],
                    'rows' => $vehicles->map(fn ($r) => ['label' => $r->label ?? '—', 'plate' => $r->plate, 'n' => (int) $r->n, 'km' => $r->km, 'amt' => round((float) $r->amt, 2)])->all()],
                ['title' => 'كشف الشغل', 'columns' => ['d' => 'التاريخ', 'label' => 'العربية', 'work' => 'الشغل', 'km' => 'العداد', 'amt' => 'المبلغ', 'ref' => 'فاتورة'], 'fmt' => ['amt' => 'money'],
                    'rows' => $log->map(fn ($r) => ['d' => (string) $r->done_at, 'label' => trim(($r->label ?? '—') . ($r->plate ? ' · ' . $r->plate : '')), 'work' => $r->work,
                        'km' => $r->odometer, 'amt' => round((float) $r->amount, 2), 'ref' => $r->invoice_ref])->all()],
            ],
        ];
    }
}
