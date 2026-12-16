<?php

namespace Modules\Visits\Filament\Resources\CustomerCars;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Models\Car;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Support\Phone;
use Modules\Catalog\Support\TireMath;
use Modules\System\Support\Nav;
use Modules\Visits\Filament\Resources\CustomerCars\Pages\CreateCustomerCar;
use Modules\Visits\Filament\Resources\CustomerCars\Pages\EditCustomerCar;
use Modules\Visits\Filament\Resources\CustomerCars\Pages\ListCustomerCars;
use Modules\Visits\Filament\Resources\CustomerCars\RelationManagers\VisitsRelationManager;
use Modules\Visits\Filament\Resources\Visits\VisitResource;
use Modules\Visits\Models\CustomerCar;
use Modules\Visits\Settings\VisitsSettings;

/** 🚗 عربيات العملاء (V-1) — بتظهر لما موديول الزيارات يتفعّل */
class CustomerCarResource extends Resource
{
    protected static ?string $model = CustomerCar::class;

    protected static ?string $slug = 'customer-cars';

    public static function shouldRegisterNavigation(): bool
    {
        return VisitsSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'عربيات العملاء';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('car-profile');
    }

    public static function getNavigationSort(): ?int
    {
        return 40;
    }

    public static function getModelLabel(): string
    {
        return 'عربية';
    }

    public static function getPluralModelLabel(): string
    {
        return 'عربيات العملاء';
    }

    /** موديلات الماركة من بيانات "اختار لعربيتك" (اقتراحات — وتقدر تكتب غيرها) */
    public static function modelOptions(?int $makeId): array
    {
        if (! $makeId) {
            return [];
        }

        return rescue(fn () => Car::query()->where('car_make_id', $makeId)->distinct()->orderBy('model')->pluck('model')->all(), [], false);
    }

    /** خانات العربية — $withCustomer: موبايل واسم (للإضافة السريعة من الزيارة) */
    public static function carFields(bool $withCustomer = false): array
    {
        $makes = fn () => rescue(fn () => CarMake::query()->orderByDesc('is_popular')->orderBy('name')->get()->mapWithKeys(fn ($m) => [$m->id => $m->label()])->all(), [], false);

        $customer = $withCustomer
            ? [
                TextInput::make('customer_phone')->label('موبايل العميل')->required()->tel()->maxLength(20)->withHelp('visits.customer')
                    ->rules([fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                        if (! Phone::valid((string) $value)) {
                            $fail('رقم الموبايل مش مظبوط.');
                        }
                    }]),
                TextInput::make('customer_name')->label('اسم العميل')->required()->maxLength(100),
            ]
            : [
                Select::make('customer_id')->label('العميل')->required()->searchable(['name', 'phone'])->preload(false)
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Customer $record) => $record->name . ' — ' . $record->phone)
                    ->createOptionForm([
                        TextInput::make('phone')->label('الموبايل')->required()->tel()->maxLength(20),
                        TextInput::make('name')->label('الاسم')->required()->maxLength(100),
                    ])
                    ->createOptionUsing(fn (array $data) => Customer::touchFromContact($data['name'], $data['phone'], null)->id)
                    ->withHelp('visits.customer')->columnSpan(2),
            ];

        return [
            ...$customer,
            Select::make('car_make_id')->label('الماركة')->required()->options($makes)->searchable()->live()->withHelp('visits.car'),
            TextInput::make('model')->label('الموديل')->required()->maxLength(120)
                ->datalist(fn (Get $get) => self::modelOptions((int) $get('car_make_id')))->live(onBlur: true),
            TextInput::make('year')->label('سنة الصنع')->required()->numeric()->minValue(1960)->maxValue((int) date('Y') + 1),
            TextInput::make('trim')->label('الفئة')->maxLength(120)->placeholder('لو الموديل ليه أكتر من فئة'),
            TextInput::make('plate_letters')->label('اللوحة — الحروف')->maxLength(12)->placeholder('ع ص ب')->withHelp('visits.plate'),
            TextInput::make('plate_numbers')->label('اللوحة — الأرقام')->maxLength(8)->placeholder('1234'),
            TextInput::make('color')->label('اللون')->maxLength(40),
            TextInput::make('tire_size')->label('مقاس الكاوتش اللي عليها')->maxLength(40)->placeholder('205/55R16')->withHelp('visits.tire_size')
                ->rules([fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                    if (filled($value) && ! TireMath::parseSize((string) $value)) {
                        $fail('اكتب المقاس زي 205/55R16');
                    }
                }]),
            // V-2: المقاس الأصلي بيكمّل "اختار لعربيتك"
            \Filament\Forms\Components\Toggle::make('tire_is_oe')->label('ده المقاس الأصلي (من المصنع)')->inline(false)->withHelp('visits.tire_is_oe'),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('العربية')->columns(['default' => 1, 'md' => 3])->schema(self::carFields()),
            Section::make('الضبط الجاي')->columns(['default' => 1, 'md' => 3])->collapsed(fn (?CustomerCar $record) => ! $record)->schema([
                TextInput::make('odometer_last')->label('آخر عداد')->numeric()->minValue(0)->suffix('كم'),
                \Filament\Forms\Components\DatePicker::make('next_due_date')->label('ميعاد الضبط الجاي')->native(false)->withHelp('visits.next_due'),
                TextInput::make('next_due_km')->label('أو عند عداد')->numeric()->minValue(0)->suffix('كم'),
                Textarea::make('notes')->label('ملاحظات داخلية على العربية')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['make', 'customer'])->withCount('visits')->withMax('visits', 'visited_at'))
            ->searchPlaceholder('موبايل · لوحة · اسم · موديل')
            ->columns([
                TextColumn::make('model')->label('العربية')->weight('bold')->wrap()
                    ->state(fn (CustomerCar $record) => $record->label())
                    ->description(fn (CustomerCar $record) => $record->plate() ?: 'من غير لوحة')
                    ->searchable(query: fn (Builder $query, string $search) => $query->search($search)),
                TextColumn::make('customer.name')->label('العميل')->description(fn (CustomerCar $record) => $record->customer?->phone),
                TextColumn::make('tire_size')->label('المقاس')->placeholder('—')->toggleable()
                    ->description(fn (CustomerCar $record) => $record->tire_is_oe ? 'الأصلي ✓' : null),
                TextColumn::make('visits_count')->label('زيارات')->badge()->color('gray'),
                TextColumn::make('visits_max_visited_at')->label('آخر زيارة')->since()->placeholder('—'),
                TextColumn::make('next_due_date')->label('الضبط الجاي')->date('Y-m-d')->placeholder('—')
                    ->color(fn (CustomerCar $record) => $record->next_due_date?->lte(today()) ? 'danger' : null)
                    ->description(fn (CustomerCar $record) => $record->next_due_km ? number_format($record->next_due_km) . ' كم' : null),
            ])
            ->filters([
                Filter::make('due')->label('جه ميعاد الضبط')->query(fn (Builder $query) => $query->whereNotNull('next_due_date')->where('next_due_date', '<=', today())),
                SelectFilter::make('car_make_id')->label('الماركة')->relationship('make', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('visit')->label('زيارة جديدة')->icon('heroicon-o-plus')->color('success')
                    ->url(fn (CustomerCar $record) => VisitResource::getUrl('create', ['car' => $record->id])),
                ActionGroup::make([
                    EditAction::make()->label('افتح'),
                    Action::make('wa')->label('واتساب العميل')->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn (CustomerCar $record) => $record->customer?->whatsappUrl(), true),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    public static function getRelations(): array
    {
        return [VisitsRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomerCars::route('/'), 'create' => CreateCustomerCar::route('/create'), 'edit' => EditCustomerCar::route('/{record}/edit')];
    }
}
