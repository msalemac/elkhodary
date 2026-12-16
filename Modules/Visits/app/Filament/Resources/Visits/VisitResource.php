<?php

namespace Modules\Visits\Filament\Resources\Visits;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\System\Support\Nav;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;
use Modules\Visits\Filament\Resources\Visits\Pages\CreateVisit;
use Modules\Visits\Filament\Resources\Visits\Pages\EditVisit;
use Modules\Visits\Filament\Resources\Visits\Pages\ListVisits;
use Modules\Visits\Models\CustomerCar;
use Modules\Visits\Models\Visit;
use Modules\Visits\Settings\VisitsSettings;
use Modules\Visits\Support\Readings;

/** 🧾 الزيارات (V-1) — الكاونتر/المدير بيسجّلوها · تقرير العميل /r/{token} */
class VisitResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static ?string $slug = 'visits';

    protected static ?string $recordTitleAttribute = 'number';

    public static function shouldRegisterNavigation(): bool
    {
        return VisitsSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'الزيارات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('clipboard-text');
    }

    public static function getNavigationSort(): ?int
    {
        return 41;
    }

    public static function getModelLabel(): string
    {
        return 'زيارة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الزيارات';
    }

    /** الفنيين من "الفريق" (اقتراحات) */
    private static function technicians(): array
    {
        return rescue(fn () => class_exists(\Modules\Services\Models\TeamMember::class)
            ? \Modules\Services\Models\TeamMember::query()->orderBy('sort_order')->pluck('name')->all() : [], [], false);
    }

    /** قراءات Hunter: لكل قراءة (شمال/يمين) قبل وبعد */
    private static function readingsTabs(): array
    {
        $unit = fn (string $key) => Readings::unit($key);
        $num = fn (string $side, string $key, string $label) => TextInput::make("readings.{$side}.{$key}")->label($label)
            ->numeric()->step(0.01)->minValue(-30)->maxValue(30)->suffix($unit($key))->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'decimal']);

        $tabs = [];
        foreach (Readings::groups() as $group => $rows) {
            $sets = [];
            foreach ($rows as $key => [$label, $kind]) {
                $fields = $kind === 'lr'
                    ? [$num('before', $key . '_l', 'شمال — قبل'), $num('after', $key . '_l', 'شمال — بعد'), $num('before', $key . '_r', 'يمين — قبل'), $num('after', $key . '_r', 'يمين — بعد')]
                    : [$num('before', $key, 'قبل'), $num('after', $key, 'بعد')];
                $sets[] = Fieldset::make($label)->columns(['default' => 2, 'md' => count($fields)])->schema($fields);
            }
            $tabs[] = Tab::make($group)->schema($sets);
        }

        return $tabs;
    }

    public static function form(Schema $schema): Schema
    {
        $s = VisitsSettings::get();

        return $schema->components([
            Section::make('العربية')->schema([
                Select::make('customer_car_id')->label('العربية')->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search) => CustomerCar::query()->with(['make', 'customer'])->search($search)->limit(30)->get()
                        ->mapWithKeys(fn (CustomerCar $c) => [$c->id => $c->fullLabel()])->all())
                    ->getOptionLabelUsing(fn ($value) => CustomerCar::query()->with(['make', 'customer'])->find($value)?->fullLabel())
                    ->createOptionForm([Section::make()->columns(['default' => 1, 'md' => 2])->schema(CustomerCarResource::carFields(true))])
                    ->createOptionUsing(fn (array $data) => CustomerCar::createWithCustomer($data)->id)
                    ->createOptionModalHeading('عربية جديدة (وعميل جديد لو الموبايل مش متسجّل)')
                    ->helperText('اكتب الموبايل أو اللوحة أو الاسم — أو "+" لعربية جديدة')
                    ->withHelp('visits.car_pick'),
            ]),
            Section::make('الزيارة')->columns(['default' => 1, 'md' => 3])->schema([
                DateTimePicker::make('visited_at')->label('التاريخ')->required()->default(now())->seconds(false)->native(false),
                TextInput::make('odometer')->label('العداد')->numeric()->minValue(0)->maxValue(2_000_000)->suffix('كم')->withHelp('visits.odometer'),
                TextInput::make('technician')->label('الفني')->maxLength(100)->datalist(fn () => self::technicians()),
                Select::make('services')->label('الخدمات اللي اتعملت')->relationship('services', 'name')->multiple()->preload()->searchable()
                    ->columnSpanFull()->withHelp('visits.services'),
            ]),
            Section::make('قراءات Hunter')->description('اكتب الأرقام زي ما هي على شاشة الجهاز. الفاضي ما بيظهرش في التقرير.')
                ->collapsible()->schema([Tabs::make('readings_tabs')->tabs(self::readingsTabs())])
                ->headerActions(array_filter([\Modules\System\Support\Help::fieldAction('visits.readings')])),
            Section::make('الملاحظات والملفات')->columns(['default' => 1, 'md' => 2])->schema([
                Textarea::make('customer_notes')->label('ملاحظة للعميل (بتظهر في التقرير)')->rows(3)->withHelp('visits.customer_notes'),
                Textarea::make('internal_notes')->label('ملاحظة داخلية (ما بتظهرش للعميل)')->rows(3)->withHelp('visits.internal_notes'),
                FileUpload::make('files')->label('تقرير Hunter (PDF) والصور')->multiple()->maxFiles(8)->maxSize(10240)
                    ->disk('local')->directory('visits')->visibility('private')->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                    ->openable()->downloadable()->panelLayout('grid')->columnSpanFull()->withHelp('visits.files'),
            ]),
            Section::make('الضبط الجاي')->columns(['default' => 1, 'md' => 2])
                ->description('لو سبتهم فاضيين: بعد ' . ($s?->next_months ?? 3) . ' شهور، أو العداد + ' . number_format($s?->next_km ?? 5000) . ' كم.')->schema([
                    DatePicker::make('next_due_date')->label('الميعاد')->native(false)->withHelp('visits.next_due'),
                    TextInput::make('next_due_km')->label('أو عند عداد')->numeric()->minValue(0)->suffix('كم'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('visited_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['car.make', 'customer', 'services']))
            ->searchPlaceholder('رقم الزيارة · موبايل · لوحة · اسم')
            ->columns([
                TextColumn::make('number')->label('الزيارة')->weight('bold')->description(fn (Visit $record) => $record->visited_at?->format('Y-m-d H:i'))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('car', fn ($c) => $c->search($search))),
                TextColumn::make('car_id')->label('العربية')->wrap()
                    ->state(fn (Visit $record) => $record->car?->label())
                    ->description(fn (Visit $record) => trim(($record->car?->plate() ?? '') . ' · ' . ($record->customer?->name ?? ''), ' ·')),
                TextColumn::make('services.name')->label('الخدمات')->badge()->limitList(2)->expandableLimitedList(),
                TextColumn::make('technician')->label('الفني')->placeholder('—')->toggleable(),
                TextColumn::make('report_sent_at')->label('التقرير')->placeholder('ما اتبعتش')
                    ->formatStateUsing(fn ($state) => 'اتبعت ✓')->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->filters([
                Filter::make('today')->label('النهارده')->query(fn (Builder $query) => $query->whereDate('visited_at', today())),
                SelectFilter::make('services')->label('الخدمة')->relationship('services', 'name')->searchable()->preload(),
            ])
            ->recordActions([
                self::sendAction(),
                ActionGroup::make([
                    EditAction::make()->label('افتح'),
                    Action::make('report')->label('افتح التقرير')->icon('heroicon-o-document-text')->url(fn (Visit $record) => $record->reportUrl(), true),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    /** 💬 ابعت التقرير للعميل على واتساب (ويتعلّم إنه اتبعت) */
    public static function sendAction(): Action
    {
        return Action::make('send')->label('ابعت التقرير')->icon('heroicon-o-chat-bubble-left-right')->color('success')
            ->visible(fn (Visit $record) => (bool) $record->customer?->phone)
            ->action(function (Visit $record, $livewire) {
                $record->forceFill(['report_sent_at' => now()])->saveQuietly();
                $livewire->js('window.open(' . json_encode($record->whatsappUrl()) . ', "_blank")');
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListVisits::route('/'), 'create' => CreateVisit::route('/create'), 'edit' => EditVisit::route('/{record}/edit')];
    }
}
