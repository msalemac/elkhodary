<?php

namespace Modules\Reports\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Attributes\Url;
use Modules\Reports\Support\Excel;
use Modules\Reports\Support\Period;
use Modules\Reports\Support\Report;
use Modules\Reports\Support\Reports;
use Modules\System\Support\Help;

/** 📊 عرض تقرير (R-1): ?r=key — الفترة والمقارنة والفلاتر فوق ← أرقام ← رسم ← جداول · Excel · طباعة/PDF */
class ReportView extends Page
{
    protected string $view = 'reports::filament.report';

    protected static ?string $slug = 'reports/view';

    protected static bool $shouldRegisterNavigation = false;

    #[Url]
    public string $r = '';

    public ?array $data = [];

    private ?array $memo = null;

    private ?string $memoKey = null;

    /** shield:generate وأي أمر ترمينال بيعمل الصفحة من غير ?r= — ما يوقعش */
    public static function getNavigationLabel(): string
    {
        return 'عرض تقرير';
    }

    public static function canAccess(): bool
    {
        return ReportsCenter::canAccess();
    }

    /** @return class-string<Report> */
    public function reportClass(): string
    {
        $class = Reports::find($this->r);
        abort_unless($class && Reports::can($class), 403);

        return $class;
    }

    public function mount(): void
    {
        $class = $this->reportClass();
        $this->form->fill(['preset' => '30d', 'compare' => true, 'f' => $class::filterDefaults()]);
    }

    public function getTitle(): string
    {
        return ($c = Reports::find($this->r)) ? $c::label() : 'تقرير';
    }

    public function getSubheading(): ?string
    {
        return ($c = Reports::find($this->r)) ? ($c::description() ?: null) : null;
    }

    public function getBreadcrumbs(): array
    {
        return [ReportsCenter::getUrl() => 'التقارير', '#' => $this->getTitle()];
    }

    public function form(Schema $schema): Schema
    {
        if (! Reports::find($this->r)) {
            return $schema->statePath('data')->components([]);
        }
        $class = $this->reportClass();

        return $schema->statePath('data')->columns(['default' => 1, 'sm' => 2, 'lg' => 4])->components([
            Select::make('preset')->label('الفترة')->options(Period::PRESETS)->default('30d')->native(false)->selectablePlaceholder(false)->live()->withHelp('reports.period'),
            DatePicker::make('from')->label('من')->native(false)->displayFormat('Y-m-d')->maxDate(now())->live()->visible(fn (Get $get) => $get('preset') === 'custom'),
            DatePicker::make('to')->label('لحد')->native(false)->displayFormat('Y-m-d')->maxDate(now())->live()->visible(fn (Get $get) => $get('preset') === 'custom'),
            Toggle::make('compare')->label('قارن باللي قبلها')->default(true)->inline(false)->live()->withHelp('reports.compare'),
            ...$class::filters(),
        ]);
    }

    public function period(): Period
    {
        return Period::make($this->data['preset'] ?? '30d', $this->data['from'] ?? null, $this->data['to'] ?? null);
    }

    /** نتيجة التقرير (مرة واحدة لكل حالة فلاتر في الطلب) */
    public function result(): array
    {
        $key = md5(json_encode([$this->r, $this->data]));
        if ($this->memoKey !== $key) {
            $class = $this->reportClass();
            $this->memo = (new $class())->build($this->period(), (array) ($this->data['f'] ?? []));
            $this->memoKey = $key;
        }

        return $this->memo;
    }

    /** باراميترز الطباعة (نفس الفلاتر) */
    private function query(): array
    {
        return array_filter(['r' => $this->r, 'preset' => $this->data['preset'] ?? '30d', 'from' => $this->data['from'] ?? null, 'to' => $this->data['to'] ?? null,
            'compare' => empty($this->data['compare']) ? '0' : '1', 'f' => array_filter((array) ($this->data['f'] ?? []), fn ($v) => $v !== null && $v !== '' && $v !== false)],
            fn ($v) => $v !== null && $v !== []);
    }

    protected function getHeaderActions(): array
    {
        if (! Reports::find($this->r)) {
            return [];
        }
        $class = $this->reportClass();

        return array_values(array_filter([
            Action::make('excel')->label('Excel')->icon('heroicon-o-table-cells')->color('success')
                ->action(function () use ($class) {
                    $file = Excel::write($class::label(), $this->period(), $this->result(), Reports::filterLines($class, (array) ($this->data['f'] ?? [])));
                    rescue(fn () => activity('reports')->causedBy(auth()->user())->withProperties(['report' => $this->r, 'period' => $this->period()->label()])->log('تصدير Excel: ' . $class::label()), report: false);

                    return response()->download($file, 'تقرير-' . $class::key() . '-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
                }),
            Action::make('print')->label('طباعة / PDF')->icon('heroicon-o-printer')->color('gray')
                ->url(fn () => route('reports.print', $this->query()), true),
            Help::fieldAction($class::helpKey())?->label('شرح التقرير')->button()->outlined(),
        ]));
    }
}
