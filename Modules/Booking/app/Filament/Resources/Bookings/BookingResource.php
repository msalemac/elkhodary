<?php

namespace Modules\Booking\Filament\Resources\Bookings;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Booking\Filament\Resources\Bookings\Pages\CreateBooking;
use Modules\Booking\Filament\Resources\Bookings\Pages\EditBooking;
use Modules\Booking\Filament\Resources\Bookings\Pages\ListBookings;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\BookingDay;
use Modules\Booking\Settings\BookingSettings;
use Modules\Catalog\Models\CarMake;
use Modules\Catalog\Support\Phone;
use Modules\System\Support\Nav;

/** 📅 طلبات الحجز (B-1) — جديد ← اتأكد (بميعاد + واتساب) ← جه ✓ (← زيارة) · اتلغى · ما جاش */
class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $slug = 'bookings';

    protected static ?string $recordTitleAttribute = 'number';

    public static function shouldRegisterNavigation(): bool
    {
        return BookingSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'الحجوزات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('calendar-check');
    }

    public static function getNavigationSort(): ?int
    {
        return 38;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => Booking::query()->where('status', 'new')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getModelLabel(): string
    {
        return 'حجز';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الحجوزات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('العميل')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('phone')->label('الموبايل')->required()->tel()->maxLength(20)
                    ->rules([fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                        if (! Phone::valid((string) $value)) {
                            $fail('رقم الموبايل مش مظبوط.');
                        }
                    }]),
                TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            ]),
            Section::make('الحجز')->columns(['default' => 1, 'md' => 3])->schema([
                Select::make('services')->label('الخدمات')->relationship('services', 'name')->multiple()->preload()->searchable()->required()->columnSpanFull(),
                DatePicker::make('preferred_date')->label('اليوم اللي العميل اختاره')->required()->native(false)->withHelp('booking.preferred'),
                Select::make('period')->label('الفترة')->options(BookingDay::PERIODS)->placeholder('أي وقت')->native(false),
                DateTimePicker::make('confirmed_for')->label('الميعاد اللي اتأكد')->seconds(false)->native(false)->minutesStep(15)->withHelp('booking.confirmed_for'),
                Select::make('status')->label('الحالة')->options(Booking::STATUSES)->required()->default('new')->native(false)->withHelp('booking.status'),
                Textarea::make('notes')->label('ملاحظة العميل')->rows(2)->columnSpanFull(),
                Textarea::make('staff_notes')->label('ملاحظات داخلية')->rows(2)->columnSpanFull(),
            ]),
            Section::make('العربية')->columns(['default' => 1, 'md' => 3])->collapsed(fn (?Booking $record) => (bool) $record?->customer_car_id)->schema([
                Select::make('car_make_id')->label('الماركة')->searchable()->native(false)
                    ->options(fn () => rescue(fn () => CarMake::query()->orderByDesc('is_popular')->orderBy('name')->get()->mapWithKeys(fn ($m) => [$m->id => $m->label()])->all(), [], false)),
                TextInput::make('model')->label('الموديل')->maxLength(120),
                TextInput::make('year')->label('السنة')->numeric()->minValue(1960)->maxValue((int) date('Y') + 1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderByRaw("FIELD(status, 'new', 'confirmed', 'no_show', 'done', 'cancelled')")->orderBy('preferred_date'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['services', 'make']))
            ->searchPlaceholder('رقم الحجز · الاسم · الموبايل')
            ->columns([
                TextColumn::make('number')->label('الحجز')->weight('bold')->searchable(['number', 'name', 'phone'])
                    ->description(fn (Booking $record) => $record->created_at?->diffForHumans() . ($record->source === 'phone' ? ' · تليفون' : '')),
                TextColumn::make('name')->label('العميل')->description(fn (Booking $record) => $record->phone),
                TextColumn::make('preferred_date')->label('الميعاد')->sortable()
                    ->state(fn (Booking $record) => $record->whenLabel())
                    ->color(fn (Booking $record) => $record->confirmed_for ? 'info' : null),
                TextColumn::make('services.name')->label('الخدمات')->badge()->limitList(2)->expandableLimitedList(),
                TextColumn::make('car')->label('العربية')->state(fn (Booking $record) => $record->carLabel())->placeholder('—')->toggleable(),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn ($state) => Booking::STATUSES[$state] ?? $state)->color(fn ($state) => Booking::COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label('الحالة')->options(Booking::STATUSES),
                Filter::make('today')->label('النهارده')->query(fn (Builder $query) => $query->whereDate('preferred_date', today())),
                Filter::make('tomorrow')->label('بكرة')->query(fn (Builder $query) => $query->whereDate('preferred_date', today()->addDay())),
            ])
            ->recordActions([
                self::confirmAction(),
                ActionGroup::make([
                    EditAction::make()->label('افتح'),
                    Action::make('wa')->label('واتساب العميل')->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn (Booking $record) => $record->whatsapp(), true),
                    self::doneAction(),
                    Action::make('no_show')->label('ما جاش')->icon('heroicon-o-user-minus')->color('warning')
                        ->visible(fn (Booking $record) => $record->status === 'confirmed')
                        ->action(fn (Booking $record) => $record->update(['status' => 'no_show'])),
                    Action::make('cancel')->label('إلغاء')->icon('heroicon-o-x-circle')->color('danger')
                        ->visible(fn (Booking $record) => in_array($record->status, ['new', 'confirmed'], true))
                        ->requiresConfirmation()->modalDescription('المكان بيرجع متاح للحجز في اليوم ده.')
                        ->action(fn (Booking $record) => $record->update(['status' => 'cancelled', 'handled_by' => auth()->id()])),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    /** ✅ أكّد الميعاد: الساعة ← واتساب برسالة التأكيد */
    public static function confirmAction(): Action
    {
        return Action::make('confirm')->label('أكّد')->icon('heroicon-o-check-badge')->color('success')
            ->visible(fn (Booking $record) => in_array($record->status, ['new', 'confirmed'], true))
            ->modalHeading(fn (Booking $record) => 'أكّد حجز ' . $record->number)
            ->modalDescription(fn (Booking $record) => $record->name . ' · طلب ' . $record->whenLabel())
            ->fillForm(fn (Booking $record) => ['confirmed_for' => $record->confirmed_for ?? $record->preferred_date->copy()->setTime(
                ['morning' => 10, 'noon' => 14, 'evening' => 18][$record->period] ?? 12, 0)])
            ->schema([
                DateTimePicker::make('confirmed_for')->label('الميعاد')->required()->seconds(false)->native(false)->minutesStep(15),
                \Filament\Forms\Components\Toggle::make('send')->label('افتح واتساب برسالة التأكيد')->default(true),
            ])
            ->action(function (Booking $record, array $data, $livewire) {
                $record->update(['confirmed_for' => $data['confirmed_for'], 'status' => 'confirmed', 'handled_by' => auth()->id()]);
                if ($data['send'] ?? false) {
                    $livewire->js('window.open(' . json_encode($record->fresh()->whatsapp($record->fresh()->confirmText())) . ', "_blank")');
                }
                Notification::make()->success()->title('اتأكد ✓ ' . $record->fresh()->whenLabel())->send();
            });
    }

    /** ✔️ جه: يتعلّم + (لو سجل العربية شغال) يفتح زيارة جديدة */
    public static function doneAction(): Action
    {
        return Action::make('done')->label('جه ✓')->icon('heroicon-o-check')->color('success')
            ->visible(fn (Booking $record) => in_array($record->status, ['new', 'confirmed', 'no_show'], true))
            ->action(function (Booking $record, $livewire) {
                $record->update(['status' => 'done', 'handled_by' => auth()->id()]);
                $visits = class_exists(\Modules\Visits\Settings\VisitsSettings::class) && \Modules\Visits\Settings\VisitsSettings::on();
                if ($visits) {
                    $url = \Modules\Visits\Filament\Resources\Visits\VisitResource::getUrl('create', array_filter(['car' => $record->customer_car_id, 'booking' => $record->id]));
                    Notification::make()->success()->title('اتعلّم إنه جه ✓')->body($record->customer_car_id ? 'سجّل الزيارة دلوقتي.' : 'العربية مش في سجل العربية — اعملها من "+" في الزيارة.')
                        ->actions([Action::make('visit')->label('سجّل الزيارة')->url($url)])->send();
                } else {
                    Notification::make()->success()->title('اتعلّم إنه جه ✓')->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/'), 'create' => CreateBooking::route('/create'), 'edit' => EditBooking::route('/{record}/edit')];
    }
}
