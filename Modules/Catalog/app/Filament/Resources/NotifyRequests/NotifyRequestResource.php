<?php

namespace Modules\Catalog\Filament\Resources\NotifyRequests;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Modules\Catalog\Filament\Resources\NotifyRequests\Pages\ManageNotifyRequests;
use Modules\Catalog\Models\NotifyRequest;
use Modules\Catalog\Support\Storefront;
use Modules\System\Support\Nav;

/** 🔔 طلبات "بلّغني لما ييجي" — بتتطابق لوحدها مع الأصناف اللي بتتنشر، والموظف بيبلّغ بزرار واتساب */
class NotifyRequestResource extends Resource
{
    protected static ?string $model = NotifyRequest::class;

    public static function getNavigationLabel(): string
    {
        return 'بلّغني لما ييجي';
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
        return 2;
    }

    public static function getNavigationBadge(): ?string
    {
        return rescue(fn () => ($n = NotifyRequest::where('status', 'matched')->count()) ? (string) $n : null, null, false);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getModelLabel(): string
    {
        return 'طلب بلّغني';
    }

    public static function getPluralModelLabel(): string
    {
        return 'طلبات بلّغني';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->label('الحالة')->options(NotifyRequest::STATUSES)->required()->native(false),
            Textarea::make('staff_notes')->label('ملاحظات الموظف')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'condition', 'matchedItem.category']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('اتطلب')->since()->sortable(),
                TextColumn::make('name')->label('العميل')->weight('bold')->searchable()->description(fn (NotifyRequest $r) => $r->governorate),
                TextColumn::make('phone')->label('الموبايل')->searchable()->copyable()->fontFamily('mono'),
                TextColumn::make('wanted')->label('عايز')->state(fn (NotifyRequest $r) => $r->wanted())->wrap(),
                TextColumn::make('matchedItem.code')->label('الصنف المطابق')->placeholder('—')->badge()->color('danger')
                    ->url(fn (NotifyRequest $r) => $r->matchedItem ? Storefront::itemUrl($r->matchedItem) : null, true),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn (string $state) => NotifyRequest::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => NotifyRequest::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('expires_at')->label('ساري لحد')->date('j M')->color(fn (NotifyRequest $r) => $r->expires_at?->isPast() ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('wa')->label('بلّغه')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->visible(fn (NotifyRequest $r) => in_array($r->status, ['matched', 'waiting'], true))
                    ->url(fn (NotifyRequest $r) => $r->whatsappUrl(), true)
                    ->after(fn (NotifyRequest $r) => $r->status === 'matched' ? $r->update(['status' => 'notified', 'notified_at' => now()]) : null),
                Action::make('notified')->label('اتبلّغ')->icon('heroicon-o-check')->color('warning')
                    ->visible(fn (NotifyRequest $r) => $r->status === 'matched')
                    ->action(fn (NotifyRequest $r) => $r->update(['status' => 'notified', 'notified_at' => now()])),
                Action::make('extend')->label('مدّد 30 يوم')->icon('heroicon-o-clock')->color('gray')
                    ->visible(fn (NotifyRequest $r) => $r->status === 'waiting')
                    ->action(fn (NotifyRequest $r) => $r->update(['expires_at' => now()->addDays(NotifyRequest::DAYS)])),
                EditAction::make()->label('ملاحظات'),
            ])
            ->toolbarActions([
                BulkAction::make('closeAll')->label('اقفل المختار')->icon('heroicon-o-archive-box')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['status' => 'closed'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotifyRequests::route('/')];
    }
}
