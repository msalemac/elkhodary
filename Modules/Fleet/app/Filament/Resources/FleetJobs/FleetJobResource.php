<?php

namespace Modules\Fleet\Filament\Resources\FleetJobs;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Fleet\Filament\Resources\FleetJobs\Pages\ManageFleetJobs;
use Modules\Fleet\Models\FleetCompany;
use Modules\Fleet\Models\FleetJob;
use Modules\Fleet\Models\FleetPrice;
use Modules\Fleet\Models\FleetVehicle;
use Modules\Fleet\Settings\FleetSettings;
use Modules\System\Support\Nav;

/** 🔧 شغل الأساطيل (L-2): كل شغلانة لعربية شركة ← التقرير الشهري */
class FleetJobResource extends Resource
{
    protected static ?string $model = FleetJob::class;

    protected static ?string $slug = 'fleet-jobs';

    public static function shouldRegisterNavigation(): bool
    {
        return FleetSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'شغل الأساطيل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('truck');
    }

    public static function getNavigationSort(): ?int
    {
        return 72;
    }

    public static function getModelLabel(): string
    {
        return 'شغلانة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'شغل الأساطيل';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'md' => 2])->components([
            Select::make('fleet_company_id')->label('الشركة')->required()->native(false)->searchable()->live()
                ->options(fn () => FleetCompany::query()->where('status', 'active')->orderBy('name')->pluck('name', 'id')->all())
                ->afterStateUpdated(fn (Set $set) => $set('fleet_vehicle_id', null)),
            Select::make('fleet_vehicle_id')->label('العربية')->native(false)->searchable()
                ->options(fn (Get $get) => $get('fleet_company_id') ? FleetVehicle::query()->where('fleet_company_id', $get('fleet_company_id'))->where('is_active', true)
                    ->get()->mapWithKeys(fn ($v) => [$v->id => $v->label . ($v->plate ? ' · ' . $v->plate : '')])->all() : []),
            DatePicker::make('done_at')->label('التاريخ')->required()->default(now())->native(false),
            Select::make('price_id')->label('من أسعار التعاقد')->native(false)->dehydrated(false)->live()->withHelp('fleet.job_price')
                ->options(fn (Get $get) => $get('fleet_company_id') ? FleetPrice::query()->where('fleet_company_id', $get('fleet_company_id'))
                    ->get()->mapWithKeys(fn ($p) => [$p->id => $p->label . ' — ' . number_format((float) $p->price) . ' ج'])->all() : [])
                ->afterStateUpdated(function ($state, Set $set) {
                    if ($p = FleetPrice::find($state)) {
                        $set('work', $p->label);
                        $set('amount', (float) $p->price);
                    }
                }),
            TextInput::make('work')->label('الشغل')->required()->maxLength(200)->columnSpanFull(),
            TextInput::make('amount')->label('المبلغ')->numeric()->minValue(0)->suffix('ج')->default(0),
            TextInput::make('odometer')->label('العداد (كم)')->numeric()->minValue(0),
            TextInput::make('invoice_ref')->label('رقم الفاتورة / البيعة')->maxLength(40),
            Textarea::make('notes')->label('ملاحظات')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('done_at', 'desc')
            ->columns([
                TextColumn::make('done_at')->label('التاريخ')->date('d/m/Y')->sortable(),
                TextColumn::make('company.name')->label('الشركة')->weight('bold')->searchable(),
                TextColumn::make('vehicle.label')->label('العربية')->description(fn (FleetJob $r) => $r->vehicle?->plate)->placeholder('—'),
                TextColumn::make('work')->label('الشغل')->wrap()->searchable(),
                TextColumn::make('amount')->label('المبلغ')->money('EGP')->summarize(\Filament\Tables\Columns\Summarizers\Sum::make()->money('EGP')),
            ])
            ->filters([
                SelectFilter::make('fleet_company_id')->label('الشركة')->relationship('company', 'name'),
                Filter::make('this_month')->label('الشهر ده')->query(fn ($q) => $q->where('done_at', '>=', now()->startOfMonth())),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFleetJobs::route('/')];
    }
}
