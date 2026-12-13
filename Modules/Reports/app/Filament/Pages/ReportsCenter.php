<?php

namespace Modules\Reports\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Modules\Reports\Support\Reports;
use Modules\System\Support\Nav;

/** 📊 مركز التقارير (R-1) — كروت التقارير اللي المستخدم ليه صلاحية عليها، متقسّمة مجموعات */
class ReportsCenter extends Page
{
    use HasPageShield;

    protected string $view = 'reports::filament.center';

    protected static ?string $slug = 'reports';

    public static function getNavigationLabel(): string
    {
        return 'مركز التقارير';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('reports');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('chart-line-up');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'مركز التقارير';
    }

    public function getSubheading(): ?string
    {
        return 'كل تقرير: فترة + مقارنة باللي قبلها + فلاتر + Excel وطباعة/PDF.';
    }

    /** @return array<string, list<array{key:string,label:string,desc:string,icon:string,url:string}>> */
    public function groups(): array
    {
        $out = [];
        foreach (Reports::visible() as $key => $class) {
            $out[$class::group()][] = ['key' => $key, 'label' => $class::label(), 'desc' => $class::description(), 'icon' => $class::icon(),
                'url' => ReportView::getUrl(['r' => $key]), 'cost' => $class::sensitive()];
        }

        return $out;
    }
}
