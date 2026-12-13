<?php

namespace Modules\TradeIn\Filament\Resources\TradeIns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\System\Support\Nav;
use Modules\TradeIn\Filament\Resources\TradeIns\Pages\EditTradeIn;
use Modules\TradeIn\Filament\Resources\TradeIns\Pages\ListTradeIns;
use Modules\TradeIn\Models\TradeIn;
use Modules\TradeIn\Settings\TradeInSettings;
use Modules\TradeIn\Support\TradeInConvert;

/** ♻️ طلبات "بيع طقمك القديم" (L-1) — بتظهر في القايمة بس لما الموديول يتفعّل */
class TradeInResource extends Resource
{
    protected static ?string $model = TradeIn::class;

    protected static ?string $slug = 'trade-ins';

    public static function shouldRegisterNavigation(): bool
    {
        return TradeInSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'بيع طقمك القديم';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('recycle');
    }

    public static function getNavigationSort(): ?int
    {
        return 60;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => TradeIn::query()->where('status', 'new')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getModelLabel(): string
    {
        return 'طلب بيع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'بيع طقمك القديم';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('اللي العميل بعته')->columns(['default' => 1, 'md' => 3])->schema([
                TextInput::make('name')->label('الاسم')->disabled(),
                TextInput::make('phone')->label('الموبايل')->disabled()->suffixAction(
                    Action::make('wa')->icon('heroicon-o-chat-bubble-left-right')->url(fn (?TradeIn $record) => $record?->whatsapp(), true)),
                TextInput::make('governorate')->label('المحافظة')->disabled(),
                Select::make('kind')->label('النوع')->options(TradeIn::KINDS)->disabled(),
                TextInput::make('size')->label('المقاس')->disabled(),
                TextInput::make('brand')->label('الماركة')->disabled(),
                TextInput::make('qty')->label('العدد')->disabled(),
                TextInput::make('year')->label('سنة الصنع')->disabled(),
                TextInput::make('asking_price')->label('السعر اللي في دماغه')->disabled()->suffix('ج'),
                Textarea::make('notes')->label('حالته (من العميل)')->disabled()->columnSpanFull(),
                FileUpload::make('photos')->label('الصور')->multiple()->disk('local')->visibility('private')->image()->disabled()
                    ->panelLayout('grid')->openable()->downloadable()->columnSpanFull(),
            ]),
            Section::make('التقييم')->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('status')->label('الحالة')->options(TradeIn::STATUSES)->native(false)->required()->withHelp('tradein.status'),
                TextInput::make('offer_price')->label('عرض السعر')->numeric()->minValue(0)->suffix('ج')->withHelp('tradein.offer'),
                TextInput::make('offer_note')->label('ملاحظة العرض (بتتبعت للعميل)')->maxLength(300)->columnSpanFull(),
                Textarea::make('staff_notes')->label('ملاحظات داخلية')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('الرقم')->weight('bold')->searchable()->description(fn (TradeIn $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('name')->label('العميل')->searchable()->description(fn (TradeIn $r) => $r->phone),
                TextColumn::make('kind')->label('النوع')->formatStateUsing(fn ($state) => TradeIn::KINDS[$state] ?? $state)
                    ->description(fn (TradeIn $r) => trim($r->size . ' × ' . $r->qty)),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => TradeIn::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => TradeIn::COLORS[$state] ?? 'gray'),
                TextColumn::make('offer_price')->label('العرض')->money('EGP')->placeholder('—'),
                TextColumn::make('item.code')->label('الصنف')->badge()->color('success')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(TradeIn::STATUSES)])
            ->recordActions([
                EditAction::make()->label('افتح'),
                ActionGroup::make([
                    self::whatsappAction(),
                    self::convertAction(),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    /** 💬 ابعت العرض على واتساب */
    public static function whatsappAction(): Action
    {
        return Action::make('send_offer')->label('ابعت العرض واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
            ->visible(fn (TradeIn $record) => (float) $record->offer_price > 0)
            ->url(fn (TradeIn $record) => $record->whatsapp('أهلًا ' . $record->name . '، بخصوص طلب بيع ' . (TradeIn::KINDS[$record->kind] ?? '') . ' ' . $record->size
                . ' (' . $record->number . '): عرضنا ' . number_format((float) $record->offer_price) . ' ج.' . ($record->offer_note ? ' ' . $record->offer_note : '')), true)
            ->after(fn (TradeIn $record) => $record->status === 'reviewing' || $record->status === 'new'
                ? $record->forceFill(['status' => 'offered', 'offered_at' => now(), 'handled_by' => auth()->id()])->save() : null);
    }

    /** 📦 حوّل لمسودة صنف (بعد ما يوافق) */
    public static function convertAction(): Action
    {
        return Action::make('convert')->label('حوّل لمسودة صنف')->icon('heroicon-o-archive-box-arrow-down')->color('warning')
            ->visible(fn (TradeIn $record) => $record->status === 'accepted' && ! $record->item_id)
            ->requiresConfirmation()->modalDescription('هيتعمل صنف "مسودة" (استيراد) بالمقاس والعدد، والصور هتتنسخ له — كمّل بياناته وسعره وافحصه وانشره من الأصناف.')
            ->action(function (TradeIn $record) {
                try {
                    $item = TradeInConvert::toDraft($record);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('ما اتحوّلش')->body($e->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title('اتعمل مسودة ' . $item->code)
                    ->actions([Action::make('open')->label('افتح الصنف')->url(\Modules\Catalog\Filament\Resources\Items\ItemResource::getUrl('edit', ['record' => $item]))])->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListTradeIns::route('/'), 'edit' => EditTradeIn::route('/{record}/edit')];
    }
}
