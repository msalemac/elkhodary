<?php

namespace Modules\Stock\Filament\Resources\Reservations;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Catalog\Models\Customer;
use Modules\Stock\Filament\Resources\Reservations\Pages\ManageReservations;
use Modules\Stock\Filament\Resources\Sales\SaleResource;
use Modules\Stock\Models\Reservation;
use Modules\Stock\Support\SalesService;
use Modules\Stock\Support\StockLedger;
use Modules\Stock\Support\VariantPicker;
use Modules\System\Support\Nav;

/** 🔖 الحجوزات (P-5 — 01 §18.6): بتقلّل المتاح لحد البيع أو الفك — وبتتفك لوحدها بعد المدة */
class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    public static function getNavigationLabel(): string
    {
        return 'الحجوزات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('bookmark-simple');
    }

    public static function getNavigationSort(): ?int
    {
        return 4;
    }

    public static function getModelLabel(): string
    {
        return 'حجز';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الحجوزات';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => Reservation::where('status', 'active')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    /** فورم "حجز جديد" (الحفظ نفسه من SalesService::reserve في صفحة الإدارة) */
    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('variant_id')->withHelp('stock.line.variant')->label('الصنف')->required()->searchable()->columnSpanFull()
                ->getSearchResultsUsing(fn (string $search) => VariantPicker::search($search))
                ->getOptionLabelUsing(fn ($value) => VariantPicker::label((int) $value)),
            TextInput::make('qty')->withHelp('stock.res.qty')->label('الكمية')->numeric()->minValue(0.001)->default(1)->required(),
            TextInput::make('hours')->withHelp('stock.reservation')->label('لمدة')->numeric()->minValue(1)->maxValue(720)->suffix('ساعة')
                ->default(fn () => rescue(fn () => app(\Modules\Stock\Settings\FinanceSettings::class)->reservation_hours, 24, false)),
            Select::make('customer_id')->withHelp('stock.res.customer')->label('العميل')->searchable()
                ->getSearchResultsUsing(fn (string $search) => Customer::query()->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->limit(20)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name . ' — ' . $c->phone])->all())
                ->getOptionLabelUsing(fn ($value) => Customer::find($value)?->name),
            TextInput::make('note')->withHelp('stock.res.note')->label('ملاحظة')->maxLength(300),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['variant.item', 'customer', 'user']))
            ->columns([
                TextColumn::make('variant.sku')->label('الصنف')->weight('bold')->description(fn (Reservation $r) => $r->variant?->item?->title)->searchable(),
                TextColumn::make('qty')->label('الكمية')->formatStateUsing(fn ($state) => StockLedger::qty($state)),
                TextColumn::make('customer.name')->label('العميل')->placeholder('—')->description(fn (Reservation $r) => $r->customer?->phone),
                TextColumn::make('expires_at')->label('ينتهي')->since()->tooltip(fn (Reservation $r) => $r->expires_at?->format('Y-m-d H:i')),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => Reservation::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Reservation::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('user.name')->label('مين')->toggleable(),
                TextColumn::make('note')->label('ملاحظة')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(Reservation::STATUSES)->default('active')])
            ->recordActions([
                Action::make('sell')->label('اتباع ← بيعة')->icon('heroicon-o-shopping-cart')->color('success')
                    ->visible(fn (Reservation $r) => $r->isActive() && SaleResource::canCreate())
                    ->url(fn (Reservation $r) => SaleResource::getUrl('create', ['reservation' => $r->id])),
                \Filament\Actions\ActionGroup::make([
                Action::make('extend')->label('مدّ 24 ساعة')->icon('heroicon-o-clock')->color('gray')
                    ->visible(fn (Reservation $r) => $r->isActive())
                    ->action(fn (Reservation $r) => $r->update(['expires_at' => $r->expires_at->copy()->addDay()])),
                Action::make('release')->label('فك الحجز')->icon('heroicon-o-lock-open')->color('gray')->requiresConfirmation()
                    ->visible(fn (Reservation $r) => $r->isActive())
                    ->action(fn (Reservation $r) => \Illuminate\Support\Facades\DB::transaction(fn () => SalesService::release($r))),
                ])->label('المزيد')->icon('heroicon-m-chevron-down')->button()->size('sm')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReservations::route('/')];
    }
}
