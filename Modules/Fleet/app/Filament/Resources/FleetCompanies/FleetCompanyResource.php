<?php

namespace Modules\Fleet\Filament\Resources\FleetCompanies;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Fleet\Filament\Resources\FleetCompanies\Pages\CreateFleetCompany;
use Modules\Fleet\Filament\Resources\FleetCompanies\Pages\EditFleetCompany;
use Modules\Fleet\Filament\Resources\FleetCompanies\Pages\ListFleetCompanies;
use Modules\Fleet\Models\FleetCompany;
use Modules\Fleet\Settings\FleetSettings;
use Modules\System\Support\Nav;

/** 🏢 الشركات المتعاقدة (L-2): البيانات والتعاقد · العربيات · أسعار التعاقد */
class FleetCompanyResource extends Resource
{
    protected static ?string $model = FleetCompany::class;

    protected static ?string $slug = 'fleet-companies';

    public static function shouldRegisterNavigation(): bool
    {
        return FleetSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'الشركات والأساطيل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('buildings');
    }

    public static function getNavigationSort(): ?int
    {
        return 71;
    }

    public static function getModelLabel(): string
    {
        return 'شركة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الشركات والأساطيل';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('الشركة والتعاقد')->schema([
                    Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('name')->label('اسم الشركة')->required()->maxLength(150),
                        TextInput::make('contact_name')->label('المسؤول')->maxLength(100),
                        TextInput::make('phone')->label('الموبايل')->maxLength(20),
                        TextInput::make('email')->label('الإيميل')->email()->maxLength(150),
                        Select::make('governorate')->label('المحافظة')->native(false)
                            ->options(fn () => class_exists(\Modules\Catalog\Support\Egypt::class) ? array_combine(\Modules\Catalog\Support\Egypt::GOVERNORATES, \Modules\Catalog\Support\Egypt::GOVERNORATES) : []),
                        TextInput::make('tax_no')->label('البطاقة الضريبية')->maxLength(40),
                        Select::make('status')->label('الحالة')->options(FleetCompany::STATUSES)->native(false)->required()->default('active'),
                        TextInput::make('discount_pct')->label('خصم عام')->numeric()->minValue(0)->maxValue(90)->suffix('%')->default(0)->withHelp('fleet.discount'),
                        TextInput::make('payment_terms')->label('شروط الدفع')->maxLength(100)->placeholder('شهري · 30 يوم'),
                        DatePicker::make('contract_starts')->label('التعاقد من')->native(false),
                        DatePicker::make('contract_ends')->label('لحد')->native(false)->afterOrEqual('contract_starts'),
                        Select::make('account_manager')->label('مسؤول الحساب عندنا')->native(false)->searchable()
                            ->options(fn () => \App\Models\User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
                        Textarea::make('notes')->label('ملاحظات')->rows(2)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('العربيات')->schema([
                    Repeater::make('vehicles')->relationship()->hiddenLabel()->withHelp('fleet.vehicles')
                        ->schema([
                            TextInput::make('label')->label('العربية')->required()->maxLength(120)->placeholder('هايس 2021 — توزيع 1'),
                            TextInput::make('plate')->label('النمرة (داخلي)')->maxLength(30),
                            TextInput::make('driver')->label('السواق')->maxLength(100),
                            TextInput::make('tire_size')->label('مقاس الكاوتش')->maxLength(40),
                            Select::make('car_id')->label('من بيانات العربيات')->searchable()->native(false)
                                ->getSearchResultsUsing(fn (string $search) => \Modules\Catalog\Models\Car::query()->with('make')
                                    ->where(fn ($q) => $q->where('model', 'like', "%{$search}%")->orWhere('model_ar', 'like', "%{$search}%"))
                                    ->limit(30)->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all())
                                ->getOptionLabelUsing(fn ($value) => \Modules\Catalog\Models\Car::with('make')->find($value)?->label()),
                            Toggle::make('is_active')->label('شغالة')->default(true)->inline(false),
                        ])->columns(['default' => 1, 'md' => 3])->collapsible()->itemLabel(fn (array $state) => $state['label'] ?? null)->addActionLabel('عربية'),
                ]),
                Tab::make('أسعار التعاقد')->schema([
                    Repeater::make('prices')->relationship()->hiddenLabel()->withHelp('fleet.prices')
                        ->schema([
                            TextInput::make('label')->label('البند')->required()->maxLength(150),
                            Select::make('service_id')->label('الخدمة (اختياري)')->native(false)->searchable()
                                ->options(fn () => class_exists(\Modules\Services\Models\Service::class) ? \Modules\Services\Models\Service::query()->orderBy('name')->pluck('name', 'id')->all() : []),
                            TextInput::make('price')->label('السعر')->numeric()->required()->suffix('ج'),
                            TextInput::make('note')->label('ملاحظة')->maxLength(200),
                        ])->columns(['default' => 1, 'md' => 4])->itemLabel(fn (array $state) => $state['label'] ?? null)->addActionLabel('بند'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->withCount('vehicles')->withSum(['jobs' => fn ($j) => $j->where('done_at', '>=', now()->startOfMonth())], 'amount'))
            ->columns([
                TextColumn::make('name')->label('الشركة')->weight('bold')->searchable()->description(fn (FleetCompany $r) => $r->contact_name),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => FleetCompany::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['active' => 'success', 'paused' => 'warning', 'ended' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('vehicles_count')->label('عربيات'),
                TextColumn::make('jobs_sum_amount')->label('الشهر ده')->money('EGP')->placeholder('—'),
                TextColumn::make('contract_ends')->label('التعاقد لحد')->date('d/m/Y')->placeholder('—')
                    ->color(fn (FleetCompany $r) => $r->contract_ends && $r->contract_ends->lt(now()->addDays(30)) ? 'danger' : null),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(FleetCompany::STATUSES)])
            ->recordActions([
                EditAction::make(),
                Action::make('report')->label('التقرير الشهري')->icon('heroicon-o-chart-bar')->color('gray')
                    ->visible(fn () => class_exists(\Modules\Reports\Filament\Pages\ReportView::class))
                    ->url(fn (FleetCompany $r) => \Modules\Reports\Filament\Pages\ReportView::getUrl(['r' => 'fleet', 'company' => $r->id])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFleetCompanies::route('/'), 'create' => CreateFleetCompany::route('/create'), 'edit' => EditFleetCompany::route('/{record}/edit')];
    }
}
