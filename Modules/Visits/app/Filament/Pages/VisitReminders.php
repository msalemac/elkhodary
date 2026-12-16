<?php

namespace Modules\Visits\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\System\Support\Help;
use Modules\System\Support\Nav;
use Modules\Visits\Filament\Resources\CustomerCars\CustomerCarResource;
use Modules\Visits\Filament\Resources\Visits\VisitResource;
use Modules\Visits\Models\CustomerCar;
use Modules\Visits\Settings\VisitsSettings;
use Modules\Visits\Support\FitmentFeed;

/**
 * 🔔 تذكيرات الضبط (V-2): العربيات اللي ميعاد ضبطها فات أو قرّب (خلال X يوم من الإعدادات).
 * "ابعت تذكير" ← واتساب العميل + يتعلّم إنه اتبعت · "أجّل شهر" · "شيل التذكير".
 */
class VisitReminders extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'visits::filament.reminders';

    protected static ?string $slug = 'visit-reminders';

    public static function shouldRegisterNavigation(): bool
    {
        return VisitsSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'تذكيرات الضبط';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('bell-ringing');
    }

    public static function getNavigationSort(): ?int
    {
        return 42;
    }

    /** البادچ: اللي جه ميعاده ولسه ما اتبعتلوش */
    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => static::dueQuery()->whereNull('reminded_at')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function getTitle(): string
    {
        return 'تذكيرات الضبط';
    }

    public function getSubheading(): ?string
    {
        $d = VisitsSettings::get()?->remind_days ?? 7;

        return "العربيات اللي ميعاد ضبطها فات أو فاضله {$d} أيام أو أقل. ابعت تذكير واتساب، وأي زيارة جديدة بتشيلها من هنا لوحدها.";
    }

    public static function dueQuery(): Builder
    {
        $d = max(0, (int) (VisitsSettings::get()?->remind_days ?? 7));

        return CustomerCar::query()->whereNotNull('next_due_date')->where('next_due_date', '<=', today()->addDays($d));
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([Help::fieldAction('visits.reminders')?->label('بتشتغل إزاي؟')->button()->outlined()]),
            Action::make('feed')->label('كمّل "اختار لعربيتك"')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => FitmentFeed::on())
                ->requiresConfirmation()
                ->modalDescription('بيعدّي على عربيات العملاء اللي مقاسها متعلّم "ده الأصلي" ويكمّل المقاس الناقص بس في بيانات "اختار لعربيتك" — مش بيكتب فوق حاجة.')
                ->action(function () {
                    $n = FitmentFeed::all();
                    Notification::make()->success()->title($n ? "اتكمّلت {$n} عربية في اختار لعربيتك ✓" : 'مفيش حاجة ناقصة تتكمّل')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(static::dueQuery()->with(['make', 'customer'])->withMax('visits', 'visited_at'))
            ->defaultSort('next_due_date')
            ->emptyStateHeading('مفيش تذكيرات دلوقتي ✓')
            ->emptyStateDescription('مفيش عربية ميعاد ضبطها قرّب.')
            ->columns([
                TextColumn::make('model')->label('العربية')->weight('bold')->wrap()
                    ->state(fn (CustomerCar $record) => $record->label())->description(fn (CustomerCar $record) => $record->plate())
                    ->searchable(query: fn (Builder $query, string $search) => $query->search($search)),
                TextColumn::make('customer.name')->label('العميل')->description(fn (CustomerCar $record) => $record->customer?->phone),
                TextColumn::make('next_due_date')->label('الميعاد')->date('Y-m-d')->sortable()
                    ->color(fn (CustomerCar $record) => $record->next_due_date?->lt(today()) ? 'danger' : 'warning')
                    ->description(fn (CustomerCar $record) => $record->next_due_date?->isPast() && ! $record->next_due_date->isToday()
                        ? 'فات من ' . $record->next_due_date->diffForHumans(null, true) : ($record->next_due_date?->isToday() ? 'النهارده' : 'فاضل ' . $record->next_due_date?->diffForHumans(null, true))),
                TextColumn::make('visits_max_visited_at')->label('آخر زيارة')->since()->placeholder('—'),
                TextColumn::make('reminded_at')->label('التذكير')->placeholder('ما اتبعتش')->since()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('when')->label('الميعاد')->options(['late' => 'فات', 'soon' => 'قرّب'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'late' => $query->where('next_due_date', '<', today()),
                        'soon' => $query->where('next_due_date', '>=', today()),
                        default => $query,
                    }),
                SelectFilter::make('sent')->label('التذكير')->options(['no' => 'ما اتبعتش', 'yes' => 'اتبعت'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'no' => $query->whereNull('reminded_at'),
                        'yes' => $query->whereNotNull('reminded_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('remind')->label('ابعت تذكير')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->visible(fn (CustomerCar $record) => (bool) $record->customer?->phone)
                    ->action(function (CustomerCar $record, $livewire) {
                        $record->forceFill(['reminded_at' => now()])->saveQuietly();
                        $livewire->js('window.open(' . json_encode($record->reminderUrl()) . ', "_blank")');
                    }),
                ActionGroup::make([
                    Action::make('visit')->label('زيارة جديدة')->icon('heroicon-o-plus')
                        ->url(fn (CustomerCar $record) => VisitResource::getUrl('create', ['car' => $record->id])),
                    Action::make('later')->label('أجّل شهر')->icon('heroicon-o-clock')
                        ->action(fn (CustomerCar $record) => $record->update(['next_due_date' => ($record->next_due_date?->isFuture() ? $record->next_due_date : today())->copy()->addMonth()])),
                    Action::make('drop')->label('شيل التذكير')->icon('heroicon-o-bell-slash')->color('danger')
                        ->requiresConfirmation()->modalDescription('العربية مش هتظهر هنا تاني لحد زيارة جديدة (مثلًا العميل باع العربية).')
                        ->action(fn (CustomerCar $record) => $record->update(['next_due_date' => null, 'next_due_km' => null])),
                    Action::make('open')->label('افتح العربية')->icon('heroicon-o-truck')
                        ->url(fn (CustomerCar $record) => CustomerCarResource::getUrl('edit', ['record' => $record])),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }
}
