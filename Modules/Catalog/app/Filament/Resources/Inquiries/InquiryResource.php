<?php

namespace Modules\Catalog\Filament\Resources\Inquiries;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Modules\Catalog\Filament\Resources\Inquiries\Pages\ManageInquiries;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Support\Egypt;
use Modules\Catalog\Support\Storefront;
use Modules\System\Support\Nav;

/** 📞 الاستفسارات من الموقع ("اطلب نكلمك") — رد بزرار واتساب/اتصال، والحالة بتتسجّل باسم الموظف */
class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    public static function getNavigationLabel(): string
    {
        return 'الاستفسارات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('phone-incoming');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getNavigationBadge(): ?string
    {
        return rescue(fn () => ($n = Inquiry::where('status', 'new')->count()) ? (string) $n : null, null, false);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getModelLabel(): string
    {
        return 'استفسار';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الاستفسارات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('status')->label('الحالة')->options(Inquiry::STATUSES)->required()->native(false),
            Select::make('governorate')->label('المحافظة')->options(array_combine(Egypt::GOVERNORATES, Egypt::GOVERNORATES))->native(false),
            Textarea::make('staff_notes')->label('ملاحظات الموظف')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item.category', 'handler']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('وصل')->since()->sortable(),
                TextColumn::make('name')->label('العميل')->weight('bold')->searchable()
                    ->description(fn (Inquiry $r) => $r->governorate),
                TextColumn::make('phone')->label('الموبايل')->searchable()->copyable()->fontFamily('mono')
                    ->description(fn (Inquiry $r) => $r->preferred_time ? '🕘 ' . (Inquiry::TIMES[$r->preferred_time] ?? $r->preferred_time) : null),
                TextColumn::make('subject')->label('بخصوص')->wrap()->limit(60)->placeholder('—')
                    ->description(fn (Inquiry $r) => $r->message ? \Illuminate\Support\Str::limit($r->message, 80) : null)
                    ->url(fn (Inquiry $r) => $r->item ? Storefront::itemUrl($r->item) : null, true),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn (string $state) => Inquiry::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => Inquiry::STATUS_COLORS[$state] ?? 'gray')
                    ->description(fn (Inquiry $r) => $r->handler ? $r->handler->name . ' · ' . $r->contacted_at?->diffForHumans() : null),
                TextColumn::make('source')->label('من')->formatStateUsing(fn (?string $state) => Inquiry::SOURCES[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('governorate')->label('المحافظة')->options(array_combine(Egypt::GOVERNORATES, Egypt::GOVERNORATES)),
            ])
            ->recordActions([
                Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (Inquiry $r) => $r->whatsappUrl(), true)
                    ->after(fn (Inquiry $r) => $r->status === 'new' ? $r->markContacted() : null),
                Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')
                    ->url(fn (Inquiry $r) => 'tel:' . $r->phone),
                Action::make('contacted')->label('اتكلّمنا')->icon('heroicon-o-check')->color('warning')
                    ->visible(fn (Inquiry $r) => $r->status === 'new')
                    ->action(fn (Inquiry $r) => $r->markContacted()),
                Action::make('close')->label('اقفل')->icon('heroicon-o-archive-box')->color('gray')
                    ->visible(fn (Inquiry $r) => $r->status !== 'closed')
                    ->action(fn (Inquiry $r) => $r->update(['status' => 'closed', 'handled_by' => $r->handled_by ?? auth()->id()])),
                EditAction::make()->label('ملاحظات'),
            ])
            ->toolbarActions([
                BulkAction::make('closeAll')->label('اقفل المختار')->icon('heroicon-o-archive-box')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['status' => 'closed'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInquiries::route('/')];
    }
}
