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
            // CLOSE-2: استفسار جديد من اللوحة (تليفون · زيارة · واتساب) — الاسم والرقم بيظهروا في الإنشاء بس
            \Filament\Forms\Components\TextInput::make('name')->label('اسم العميل')->required()->maxLength(100)
                ->visibleOn('create'),
            \Filament\Forms\Components\TextInput::make('phone')->label('الموبايل')->tel()->required()->maxLength(20)
                ->rule(fn () => fn ($attr, $value, $fail) => \Modules\Catalog\Support\Phone::valid((string) $value) ? null : $fail('رقم موبايل مصري صحيح (01xxxxxxxxx)'))
                ->visibleOn('create'),
            Select::make('channel')->label('جه منين؟')->options(Inquiry::CHANNELS)->default('phone')->required()->native(false)->withHelp('inq.channel'),
            Select::make('status')->label('الحالة')->options(Inquiry::STATUSES)->default('new')->required()->native(false)->live()->withHelp('inq.status'),
            Select::make('lost_reason')->label('ضاع ليه؟')->options(array_diff_key(Inquiry::LOST_REASONS, ['old' => 1]))->native(false)
                ->visible(fn ($get) => $get('status') === 'lost')->required(fn ($get) => $get('status') === 'lost'),
            Select::make('item_id')->label('الطقم (اختياري)')->searchable()->native(false)
                ->getSearchResultsUsing(fn (string $search) => \Modules\Catalog\Models\Item::query()->where(fn ($w) => $w->where('code', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%"))
                    ->limit(20)->get()->mapWithKeys(fn ($i) => [$i->id => $i->code . ' — ' . $i->title])->all())
                ->getOptionLabelUsing(fn ($value) => ($i = \Modules\Catalog\Models\Item::find($value)) ? $i->code . ' — ' . $i->title : null),
            \Filament\Forms\Components\TextInput::make('subject')->label('بخصوص')->maxLength(200)->placeholder('مثلًا: جنط 17 لتوسان'),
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
                TextColumn::make('subject')->label('بخصوص')->wrap()->lineClamp(2)->limit(90)->placeholder('—')->grow()
                    ->extraAttributes(['style' => 'min-width:16rem'])
                    ->description(fn (Inquiry $r) => $r->message ? \Illuminate\Support\Str::limit($r->message, 80) : null)
                    ->url(fn (Inquiry $r) => $r->item ? Storefront::itemUrl($r->item) : null, true),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->formatStateUsing(fn (string $state) => Inquiry::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => Inquiry::STATUS_COLORS[$state] ?? 'gray')
                    ->description(fn (Inquiry $r) => $r->handler ? $r->handler->name . ' · ' . $r->contacted_at?->diffForHumans() : null),
                TextColumn::make('channel')->label('القناة')->badge()->color('gray')->formatStateUsing(fn (?string $state) => Inquiry::CHANNELS[$state] ?? $state)
                    ->toggleable(),
                TextColumn::make('lost_reason')->label('ضاع ليه')->formatStateUsing(fn (?string $state) => Inquiry::LOST_REASONS[$state] ?? $state)
                    ->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')->label('من')->formatStateUsing(fn (?string $state) => Inquiry::SOURCES[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('governorate')->label('المحافظة')->options(array_combine(Egypt::GOVERNORATES, Egypt::GOVERNORATES)),
                SelectFilter::make('channel')->label('القناة')->options(Inquiry::CHANNELS),
                SelectFilter::make('lost_reason')->label('ضاع ليه')->options(Inquiry::LOST_REASONS),
                SelectFilter::make('handled_by')->label('الموظف')->relationship('handler', 'name'),
            ])
            ->recordActions([
                Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (Inquiry $r) => $r->whatsappUrl(), true)
                    ->after(fn (Inquiry $r) => $r->status === 'new' ? $r->markContacted() : null),
                Action::make('call')->label('اتصال')->icon('heroicon-o-phone')->color('gray')
                    ->url(fn (Inquiry $r) => 'tel:' . $r->phone),
                // FIX-47: أزرار الحالة في قايمة واحدة "غيّر الحالة ▾" — الجدول ما بقاش بيخرج برّه الشاشة
                \Filament\Actions\ActionGroup::make([
                    Action::make('contacted')->label('اتكلّمنا')->icon('heroicon-o-check')->color('warning')
                    ->visible(fn (Inquiry $r) => $r->status === 'new')
                    ->action(fn (Inquiry $r) => $r->markContacted()),
                    Action::make('priced')->label('اتسعّر')->icon('heroicon-o-currency-dollar')->color('info')
                    ->visible(fn (Inquiry $r) => in_array($r->status, ['new', 'contacted'], true))
                    ->action(fn (Inquiry $r) => $r->moveTo('priced')),
                    Action::make('won')->label('اتباع')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (Inquiry $r) => $r->isOpen())->requiresConfirmation()
                    ->action(fn (Inquiry $r) => $r->moveTo('won')),
                    Action::make('lose')->label('ضاع')->icon('heroicon-o-x-circle')->color('gray')
                    ->visible(fn (Inquiry $r) => $r->isOpen())
                    ->schema([
                        Select::make('reason')->label('ضاع ليه؟')->options(array_diff_key(Inquiry::LOST_REASONS, ['old' => 1]))->required()->native(false),
                        \Filament\Forms\Components\TextInput::make('note')->label('ملاحظة (اختياري)')->maxLength(300),
                    ])
                    ->action(fn (Inquiry $r, array $data) => $r->moveTo('lost', $data['reason'], $data['note'] ?? null)),
                    EditAction::make()->label('ملاحظات'),
                ])->label('غيّر الحالة')->icon('heroicon-m-chevron-down')->button()->size('sm')->color('gray'),
            ])
            ->toolbarActions([
                BulkAction::make('loseAll')->label('ضاع (المختار)')->icon('heroicon-o-x-circle')
                    ->schema([Select::make('reason')->label('ضاع ليه؟')->options(array_diff_key(Inquiry::LOST_REASONS, ['old' => 1]))->required()->native(false)])
                    ->action(fn (Collection $records, array $data) => $records->each(fn (Inquiry $r) => $r->moveTo('lost', $data['reason']))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInquiries::route('/')];
    }
}
