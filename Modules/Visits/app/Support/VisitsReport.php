<?php

namespace Modules\Visits\Support;

use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;

/** 🧾 تقرير الزيارات (V-2): عدد الزيارات والعربيات · الخدمات · الفنيين · الماركات · التقارير اللي اتبعتت · التذكيرات */
class VisitsReport extends Report
{
    public static function key(): string
    {
        return 'visits';
    }

    public static function label(): string
    {
        return 'الزيارات وسجل العربيات';
    }

    public static function description(): string
    {
        return 'كام زيارة وكام عربية، أكتر الخدمات، شغل كل فني، أكتر الماركات، ونسبة التقارير اللي اتبعتت للعملاء.';
    }

    public static function icon(): string
    {
        return 'clipboard-text';
    }

    public static function group(): string
    {
        return 'العملاء والاستفسارات';
    }

    public static function sort(): int
    {
        return 35;
    }

    public static function filters(): array
    {
        return [TextInput::make('f.technician')->label('الفني')->placeholder('كل الفنيين')->live(onBlur: true)->withHelp('visits.report_technician')];
    }

    public static function filterDefaults(): array
    {
        return ['technician' => null];
    }

    private function base(array $f)
    {
        return DB::table('visits as v')->where('v.is_training', false)->when(filled($f['technician'] ?? null), fn ($q) => $q->where('v.technician', 'like', '%' . $f['technician'] . '%'));
    }

    public function build(Period $p, array $f): array
    {
        $t = fn (Period $x) => rescue(fn () => $x->apply($this->base($f), 'v.visited_at')
            ->selectRaw('COUNT(*) as n, COUNT(DISTINCT v.customer_car_id) as cars, SUM(v.report_sent_at IS NOT NULL) as sent')->first(), null, false);
        $now = $t($p);
        $prev = $t($p->previous());
        $newCars = fn (Period $x) => (int) rescue(fn () => $x->apply(DB::table('customer_cars')->where('is_training', false), 'created_at')->count(), 0, false);
        $series = $p->series($this->base($f), 'v.visited_at');
        $prevSeries = $p->previous()->series($this->base($f), 'v.visited_at');

        $services = rescue(fn () => $p->apply($this->base($f), 'v.visited_at')->join('visit_service as vs', 'vs.visit_id', '=', 'v.id')
            ->join('services as s', 's.id', '=', 'vs.service_id')->groupBy('s.id', 's.name')->selectRaw('s.name as name, COUNT(*) as n')
            ->orderByDesc('n')->limit(20)->get(), collect(), false);
        $techs = rescue(fn () => $p->apply($this->base($f), 'v.visited_at')->groupBy('v.technician')
            ->selectRaw("COALESCE(NULLIF(v.technician, ''), '—') as name, COUNT(*) as n, COUNT(DISTINCT v.customer_car_id) as cars")->orderByDesc('n')->get(), collect(), false);
        $makes = rescue(fn () => $p->apply($this->base($f), 'v.visited_at')->join('customer_cars as c', 'c.id', '=', 'v.customer_car_id')
            ->join('car_makes as m', 'm.id', '=', 'c.car_make_id')->groupBy('m.id', 'm.name', 'm.name_ar', 'c.model')
            ->selectRaw("COALESCE(NULLIF(m.name_ar, ''), m.name) as make, c.model as model, COUNT(*) as n")->orderByDesc('n')->limit(20)->get(), collect(), false);
        $due = (int) rescue(fn () => DB::table('customer_cars')->where('is_training', false)->whereNotNull('next_due_date')->where('next_due_date', '<', today())->count(), 0, false);
        $reminded = (int) rescue(fn () => $p->apply(DB::table('customer_cars')->where('is_training', false), 'reminded_at')->count(), 0, false);

        $n = (int) ($now->n ?? 0);
        $sent = (int) ($now->sent ?? 0);

        return [
            'kpis' => [
                ['label' => 'زيارات', 'value' => $n, 'prev' => (int) ($prev->n ?? 0)],
                ['label' => 'عربيات اتخدمت', 'value' => (int) ($now->cars ?? 0), 'prev' => (int) ($prev->cars ?? 0)],
                ['label' => 'عربيات جديدة اتسجّلت', 'value' => $newCars($p), 'prev' => $newCars($p->previous())],
                ['label' => 'التقرير اتبعت للعميل', 'value' => $n ? round($sent / $n * 100) : 0, 'fmt' => 'pct'],
                ['label' => 'تذكيرات اتبعتت', 'value' => $reminded],
                ['label' => 'ميعادهم فات (دلوقتي)', 'value' => $due],
            ],
            'chart' => ['title' => 'الزيارات ' . ['day' => 'باليوم', 'week' => 'بالأسبوع', 'month' => 'بالشهر'][$p->bucket()], 'labels' => $series['labels'],
                'series' => [['name' => 'الفترة دي', 'values' => $series['values']], ['name' => 'اللي قبلها', 'values' => $prevSeries['values']]]],
            'tables' => [
                ['title' => 'أكتر الخدمات', 'columns' => ['name' => 'الخدمة', 'n' => 'مرات'], 'bar' => 'n',
                    'rows' => $services->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n])->all()],
                ['title' => 'الفنيين', 'columns' => ['name' => 'الفني', 'n' => 'زيارات', 'cars' => 'عربيات'], 'bar' => 'n',
                    'rows' => $techs->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n, 'cars' => (int) $r->cars])->all()],
                ['title' => 'أكتر الموديلات', 'columns' => ['make' => 'الماركة', 'model' => 'الموديل', 'n' => 'زيارات'], 'bar' => 'n',
                    'rows' => $makes->map(fn ($r) => ['make' => $r->make, 'model' => $r->model, 'n' => (int) $r->n])->all()],
            ],
        ];
    }
}
