<?php

namespace Modules\Stock\Filament\Resources\StockBalances;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\ItemVariant;
use Modules\Catalog\Models\StorageLocation;
use Modules\Stock\Filament\Pages\VariantCard;
use Modules\Stock\Filament\Resources\StockBalances\Pages\ListStockBalances;
use Modules\Stock\Support\StockLedger;
use Modules\System\Support\Nav;

/**
 * 📊 الرصيد (P-6 — 01 §18.6 · 02 §25): كل نسخة بمكانها ورصيدها والمحجوز والمتاح وقيمتها
 * الجرد (العدد الفعلي ← تسوية) · النقل بين الأماكن · حد قلة المخزون · فلاتر القلة والراكد
 */
class StockBalanceResource extends Resource
{
    protected static ?string $model = ItemVariant::class;

    protected static ?string $slug = 'stock-balances';

    public static function getNavigationLabel(): string
    {
        return 'الرصيد والجرد';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('purchasing');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('stack');
    }

    public static function getNavigationSort(): ?int
    {
        return 6;
    }

    public static function getModelLabel(): string
    {
        return 'رصيد';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الرصيد والجرد';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function lowCount(): int
    {
        return (int) rescue(fn () => ItemVariant::query()->whereNotNull('low_stock_threshold')->whereRaw('stock_qty - reserved_qty <= low_stock_threshold')
            ->whereHas('item', fn ($q) => $q->whereIn('status', ['available', 'reserved']))->count(), 0, false);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = self::lowCount();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'قلة مخزون';
    }

    public static function table(Table $table): Table
    {
        $cost = fn () => VariantCard::canAccess();

        return $table
            ->defaultSort('stock_qty', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['item.category', 'storageLocation'])
                ->whereHas('item', fn ($q) => $q->whereNotIn('status', ['draft']))
                ->leftJoin('variant_cost_stats as vcs', 'vcs.variant_id', '=', 'item_variants.id')
                ->select('item_variants.*', 'vcs.avg_cost', 'vcs.last_cost')
                ->selectSub(DB::table('stock_movements')->selectRaw('MAX(created_at)')->whereColumn('stock_movements.variant_id', 'item_variants.id')->where('type', 'out'), 'last_out_at'))
            ->columns([
                TextColumn::make('sku')->label('الكود')->weight('bold')->searchable()
                    ->description(fn (ItemVariant $r) => \Illuminate\Support\Str::limit((string) $r->item?->title, 50)),
                TextColumn::make('item.category.name')->label('القسم')->wrap()->toggleable(),
                TextColumn::make('storageLocation.name')->label('المكان')->placeholder('—')->wrap()->toggleable(),
                TextColumn::make('stock_qty')->label('الرصيد')->formatStateUsing(fn ($state) => StockLedger::qty($state))->sortable(),
                TextColumn::make('reserved_qty')->label('محجوز')->formatStateUsing(fn ($state) => (float) $state ? StockLedger::qty($state) : '—'),
                TextColumn::make('available')->label('متاح')->state(fn (ItemVariant $r) => StockLedger::qty((float) $r->stock_qty - (float) $r->reserved_qty))
                    ->badge()->color(fn (ItemVariant $r) => $r->low_stock_threshold !== null && (float) $r->stock_qty - (float) $r->reserved_qty <= (float) $r->low_stock_threshold ? 'danger' : 'gray'),
                TextColumn::make('low_stock_threshold')->label('حد القلة')->formatStateUsing(fn ($state) => $state === null ? '—' : StockLedger::qty($state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('avg_cost')->label('متوسط التكلفة')->formatStateUsing(fn ($state) => $state === null ? '—' : number_format((float) $state, 2))
                    ->visible($cost)->toggleable(),
                TextColumn::make('value')->label('القيمة')->state(fn (ItemVariant $r) => $r->avg_cost !== null ? number_format((float) $r->avg_cost * (float) $r->stock_qty, 2) : '—')
                    ->visible($cost)->toggleable(),
                TextColumn::make('last_out_at')->label('آخر صرف')->since()->placeholder('ما اتباعش')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('storage_location_id')->label('المكان')->options(fn () => StorageLocation::query()->where('is_active', true)->pluck('name', 'id')->all()),
                SelectFilter::make('category')->label('القسم')->options(fn () => \Modules\Catalog\Models\Category::query()->orderBy('tree_path')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('item', fn ($q) => $q->where('primary_category_id', $data['value'])) : $query),
                Filter::make('in_stock')->label('عنده رصيد')->query(fn (Builder $query) => $query->where('item_variants.stock_qty', '>', 0))->default(),
                Filter::make('low')->label('قلة مخزون')->query(fn (Builder $query) => $query->whereNotNull('low_stock_threshold')->whereRaw('item_variants.stock_qty - item_variants.reserved_qty <= item_variants.low_stock_threshold')),
                Filter::make('stagnant')->label('راكد (ما اتباعش من 60 يوم)')->query(fn (Builder $query) => $query->where('item_variants.stock_qty', '>', 0)
                    ->whereNotExists(fn ($q) => $q->from('stock_movements')->whereColumn('stock_movements.variant_id', 'item_variants.id')->where('type', 'out')->where('created_at', '>=', now()->subDays(60)))),
                Filter::make('negative')->label('رصيد بالسالب')->query(fn (Builder $query) => $query->where('item_variants.stock_qty', '<', 0)),
            ])
            ->recordActions([
                Action::make('count')->label('جرد')->icon('heroicon-o-clipboard-document-check')->color('warning')
                    ->modalHeading(fn (ItemVariant $r) => 'جرد ' . $r->sku)
                    ->modalDescription(fn (ItemVariant $r) => 'الرصيد في النظام: ' . StockLedger::qty($r->stock_qty) . ' — اكتب اللي عدّيته فعلًا. الفرق بيتسجّل حركة "تسوية" بسببها (الزيادة بالمتوسط · النقص من الأقدم).')
                    ->schema([
                        TextInput::make('actual')->withHelp('stock.count.actual')->label('العدد الفعلي')->numeric()->minValue(0)->required()->default(fn (ItemVariant $r) => (float) $r->stock_qty),
                        TextInput::make('note')->withHelp('stock.count.reason')->label('السبب')->required()->maxLength(200)->placeholder('جرد شهري · كسر · لقينا زيادة'),
                    ])
                    ->action(function (ItemVariant $r, array $data) {
                        try {
                            $diff = StockLedger::adjust($r->id, (float) $data['actual'], 'جرد: ' . $data['note']);
                            Notification::make()->success()->title($diff == 0 ? 'مطابق ✓ — مفيش فرق' : 'اتسجّلت تسوية ' . ($diff > 0 ? '+' : '') . StockLedger::qty($diff))->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->danger()->title('ما اتسجّلش')->body($e->getMessage())->send();
                        }
                    }),
                \Filament\Actions\ActionGroup::make([
                Action::make('transfer')->label('نقل لمكان تاني')->icon('heroicon-o-arrows-right-left')->color('gray')
                    ->schema([Select::make('to')->withHelp('stock.transfer')->label('للمكان')->required()->native(false)
                        ->options(fn (ItemVariant $record) => StorageLocation::query()->where('is_active', true)->where('id', '!=', $record->storage_location_id)->pluck('name', 'id')->all())])
                    ->action(function (ItemVariant $r, array $data) {
                        DB::transaction(function () use ($r, $data) {
                            $from = $r->storageLocation?->name ?? '—';
                            $to = StorageLocation::find($data['to']);
                            DB::table('stock_batches')->where('variant_id', $r->id)->where('qty_left', '>', 0)->update(['storage_location_id' => $to->id]);
                            DB::table('item_variants')->where('id', $r->id)->update(['storage_location_id' => $to->id, 'updated_at' => now()]);
                            StockLedger::move($r->id, 'transfer', 0, null, null, 'transfer', null, "نقل {$from} ← {$to->name} (" . StockLedger::qty($r->stock_qty) . ')', $to->id);
                        });
                        Notification::make()->success()->title('اتنقل ✓')->send();
                    }),
                Action::make('threshold')->label('حد القلة')->icon('heroicon-o-bell-alert')->color('gray')
                    ->schema([TextInput::make('t')->withHelp('stock.threshold')->label('نبّهني لما المتاح يوصل')->numeric()->minValue(0)->default(fn (ItemVariant $r) => $r->low_stock_threshold)
                        ->helperText('فاضي = من غير تنبيه')])
                    ->action(fn (ItemVariant $r, array $data) => DB::table('item_variants')->where('id', $r->id)
                        ->update(['low_stock_threshold' => filled($data['t']) ? (float) $data['t'] : null])),
                Action::make('card')->label('كارت الصنف')->icon('heroicon-o-identification')->color('gray')
                    ->visible(fn () => VariantCard::canAccess())->url(fn (ItemVariant $r) => VariantCard::getUrl(['variant' => $r->id])),
                ])->label('المزيد')->icon('heroicon-m-chevron-down')->button()->size('sm')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockBalances::route('/')];
    }
}
