<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Car;
use Modules\System\Support\Nav;

/**
 * 📊 إحصائيات "اختار لعربيتك" (STEP 26 — 01 §9.8): أكتر عربيات ومقاسات اتدوّر عليها،
 * والبحث اللي ملقاش حاجة في المخزن = "اشتري ده" — من جدول fitment_searches.
 */
class FitmentStats extends Page
{
    use HasPageShield;

    protected string $view = 'catalog::pages.fitment-stats';

    /** الفترة بالأيام */
    public int $days = 30;

    /** يحسب بحث الموظفين ولا لا */
    public bool $staff = false;

    /** R-1: اتنقلت لمركز التقارير (اختار لعربيتك + بحث الموقع) — الرابط القديم بيحوّل */
    public static function shouldRegisterNavigation(): bool
    {
        return ! self::moved();
    }

    private static function moved(): bool
    {
        return (bool) rescue(fn () => \Nwidart\Modules\Facades\Module::isEnabled('Reports'), false, false);
    }

    public function mount(): void
    {
        if (self::moved()) {
            $this->redirect(\Modules\Reports\Filament\Pages\ReportView::getUrl(['r' => 'fitment']));
        }
    }

    public static function getNavigationLabel(): string
    {
        return 'إحصائيات البحث';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('fitment');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('chart-bar');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'إحصائيات البحث';
    }

    public function getSubheading(): ?string
    {
        return 'الناس بتدوّر على إيه (اختار لعربيتك + بحث الموقع) — و"ملقاش حاجة" معناها فرصة شراء أو مرادف ناقص.';
    }

    private function base()
    {
        return DB::table('fitment_searches')->where('created_at', '>=', now()->subDays(max(1, min(365, $this->days))))
            ->when(! $this->staff, fn ($query) => $query->where('is_staff', false));
    }

    public function stats(): array
    {
        return rescue(function () {
            $total = (clone $this->base())->count();
            $visitors = (clone $this->base())->distinct('visitor')->count('visitor');
            $empty = (clone $this->base())->where('results', 0)->count();
            $byMode = (clone $this->base())->groupBy('mode')->selectRaw('mode, COUNT(*) as n')->pluck('n', 'mode')->all();

            $cars = (clone $this->base())->whereNotNull('car_id')->groupBy('car_id')
                ->selectRaw('car_id, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(15)->get();
            $labels = Car::query()->with('make')->whereIn('id', $cars->pluck('car_id'))->get()->keyBy('id');
            $cars = $cars->map(fn ($r) => ['label' => $labels[$r->car_id]?->label() ?? '#' . $r->car_id, 'n' => (int) $r->n, 'empty' => (int) $r->empty]);

            $sizes = (clone $this->base())->where('mode', 'tire')->whereNotNull('query')->groupBy('query')
                ->selectRaw('query, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(15)->get()
                ->map(fn ($r) => ['label' => $r->query, 'n' => (int) $r->n, 'empty' => (int) $r->empty]);

            $rims = (clone $this->base())->whereNotNull('rim')->groupBy('rim')
                ->selectRaw('rim, COUNT(*) as n')->orderByDesc('n')->limit(8)->pluck('n', 'rim')->all();

            // ملقاش حاجة — مجمّعة (عربية أو مقاس) = "اشتري ده"
            $missingCars = (clone $this->base())->where('results', 0)->where('mode', 'car')->whereNotNull('car_id')->groupBy('car_id', 'rim')
                ->selectRaw('car_id, rim, COUNT(*) as n')->orderByDesc('n')->limit(15)->get();
            $ml = Car::query()->with('make')->whereIn('id', $missingCars->pluck('car_id'))->get()->keyBy('id');
            $missing = $missingCars->map(fn ($r) => ['label' => ($ml[$r->car_id]?->label() ?? '#' . $r->car_id) . ($r->rim ? " · جنط {$r->rim}\"" : ''), 'n' => (int) $r->n])
                ->merge((clone $this->base())->where('results', 0)->whereNull('car_id')->whereNotNull('query')->where('mode', '!=', 'check')
                    ->groupBy('query')->selectRaw('query, COUNT(*) as n')->orderByDesc('n')->limit(10)->get()
                    ->map(fn ($r) => ['label' => 'مقاس ' . $r->query, 'n' => (int) $r->n]))
                ->sortByDesc('n')->values()->take(20);

            // 🔎 بحث الموقع (CLOSE-3)
            $site = DB::table('search_logs')->where('created_at', '>=', now()->subDays(max(1, min(365, $this->days))))
                ->when(! $this->staff, fn ($query) => $query->where('is_staff', false));
            $siteTotal = (clone $site)->count();
            $siteEmpty = (clone $site)->where('results', 0)->count();
            $siteKinds = (clone $site)->groupBy('kind')->selectRaw('kind, COUNT(*) as n')->pluck('n', 'kind')->all();
            $siteTop = (clone $site)->groupBy('q')->selectRaw('q, COUNT(*) as n, SUM(results = 0) as empty')->orderByDesc('n')->limit(15)->get()
                ->map(fn ($r) => ['label' => $r->q, 'n' => (int) $r->n, 'empty' => (int) $r->empty]);
            $siteNone = (clone $site)->where('results', 0)->groupBy('q')->selectRaw('q, COUNT(*) as n')->orderByDesc('n')->limit(15)->get()
                ->map(fn ($r) => ['label' => $r->q, 'n' => (int) $r->n]);

            return compact('total', 'visitors', 'empty', 'byMode', 'cars', 'sizes', 'rims', 'missing', 'siteTotal', 'siteEmpty', 'siteKinds', 'siteTop', 'siteNone');
        }, ['total' => 0, 'visitors' => 0, 'empty' => 0, 'byMode' => [], 'cars' => collect(), 'sizes' => collect(), 'rims' => [], 'missing' => collect(),
            'siteTotal' => 0, 'siteEmpty' => 0, 'siteKinds' => [], 'siteTop' => collect(), 'siteNone' => collect()], false);
    }
}
