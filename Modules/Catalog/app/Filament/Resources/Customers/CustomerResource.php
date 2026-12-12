<?php

namespace Modules\Catalog\Filament\Resources\Customers;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\Customers\Pages\ManageCustomers;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Support\Egypt;
use Modules\System\Support\Nav;

/** 👥 العملاء — بيتعملوا لوحدهم من الاستفسارات و"بلّغني" (بالموبايل). بيانات شخصية: بصلاحية */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'العملاء';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('address-book');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function getModelLabel(): string
    {
        return 'عميل';
    }

    public static function getPluralModelLabel(): string
    {
        return 'العملاء';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->maxLength(100),
            TextInput::make('phone')->label('الموبايل')->required()->maxLength(20)->unique(ignoreRecord: true),
            Select::make('governorate')->label('المحافظة')->options(array_combine(Egypt::GOVERNORATES, Egypt::GOVERNORATES))->native(false),
            Textarea::make('notes')->label('ملاحظات')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['inquiries', 'notifyRequests']))
            ->defaultSort('last_contact_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('العميل')->weight('bold')->searchable()->placeholder('—'),
                TextColumn::make('phone')->label('الموبايل')->searchable()->copyable()->fontFamily('mono'),
                TextColumn::make('governorate')->label('المحافظة')->placeholder('—'),
                TextColumn::make('inquiries_count')->label('استفسارات')->badge()->color('info'),
                TextColumn::make('notify_requests_count')->label('بلّغني')->badge()->color('warning'),
                TextColumn::make('last_contact_at')->label('آخر تواصل')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (Customer $r) => $r->whatsappUrl(), true),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCustomers::route('/')];
    }
}
