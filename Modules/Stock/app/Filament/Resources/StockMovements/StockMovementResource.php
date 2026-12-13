<?php

namespace Modules\Stock\Filament\Resources\StockMovements;

use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Stock\Filament\Pages\VariantCard;
use Modules\Stock\Filament\Resources\StockMovements\Pages\ListStockMovements;
use Modules\Stock\Models\StockMovement;
use Modules\Stock\Support\StockLedger;
use Modules\System\Support\Nav;

/** 📒 دفتر حركات المخزون (P-6 — 01 §18.6) — للقراءة بس: كل تغيير في الكميات بييجي من فاتورة/بيعة/مرتجع/حجز/جرد */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    public static function getNavigationLabel(): string
    {
        return 'حركة المخزون';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('list-checks');
    }

    public static function getNavigationSort(): ?int
    {
        return 7;
    }

    public static function getModelLabel(): string
    {
        return 'حركة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'حركة المخزون';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variant.item', 'location', 'user']))
            ->columns([
                TextColumn::make('created_at')->label('إمتى')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('variant.sku')->label('الصنف')->weight('bold')->searchable()
                    ->description(fn (StockMovement $r) => \Illuminate\Support\Str::limit((string) $r->variant?->item?->title, 45)),
                TextColumn::make('type')->label('النوع')->badge()->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state)
                    ->color(fn ($state) => StockMovement::TYPE_COLORS[$state] ?? 'gray'),
                TextColumn::make('qty')->label('الكمية')->formatStateUsing(fn ($state) => ((float) $state > 0 ? '+' : '') . StockLedger::qty($state)),
                TextColumn::make('unit_cost')->label('التكلفة')->formatStateUsing(fn ($state) => $state === null ? '—' : number_format((float) $state, 2))
                    ->visible(fn () => VariantCard::canAccess())->toggleable(),
                TextColumn::make('location.name')->label('المكان')->placeholder('—')->toggleable(),
                TextColumn::make('note')->label('البيان')->wrap()->searchable(),
                TextColumn::make('user.name')->label('مين')->placeholder('النظام')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label('النوع')->options(StockMovement::TYPES)->multiple(),
                Filter::make('dates')->label('الفترة')->schema([
                    DatePicker::make('from')->label('من')->native(false),
                    DatePicker::make('to')->label('لحد')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
