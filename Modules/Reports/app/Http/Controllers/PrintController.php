<?php

namespace Modules\Reports\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Reports;

/** 🖨 نسخة الطباعة / PDF (R-1): نفس التقرير بصفحة بيضا A4 من اليمين للشمال ← "احفظ PDF" من المتصفح (عربي سليم من غير باكدجات) */
class PrintController
{
    public function __invoke(Request $request)
    {
        $class = Reports::find((string) $request->query('r'));
        abort_unless($class && auth()->check() && \Modules\Reports\Filament\Pages\ReportsCenter::canAccess() && Reports::can($class), 403);

        $f = (array) $request->query('f', []);
        $period = Period::make($request->query('preset'), $request->query('from'), $request->query('to'));
        $data = (new $class())->build($period, $f);
        rescue(fn () => activity('reports')->causedBy(auth()->user())->withProperties(['report' => $class::key(), 'period' => $period->label()])->log('طباعة: ' . $class::label()), report: false);
        $site = rescue(fn () => \Modules\System\Support\Site::data(), [], false);

        return response()->view('reports::print', [
            'title' => $class::label(), 'period' => $period, 'data' => $data, 'compare' => $request->query('compare', '1') !== '0',
            'filters' => Reports::filterLines($class, $f), 'logo' => $site['logo'] ?? null, 'siteName' => $site['name'] ?? config('app.name'),
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
