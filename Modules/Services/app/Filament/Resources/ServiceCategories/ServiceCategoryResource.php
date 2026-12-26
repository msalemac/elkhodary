<?php

namespace Modules\Services\Filament\Resources\ServiceCategories;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\ServiceCategories\Pages\ManageServiceCategories;
use Modules\Services\Models\ServiceCategory;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Nav;

/** 🗂 أقسام الخدمات (S-1) */
class ServiceCategoryResource extends Resource
{
    protected static ?string $model = ServiceCategory::class;

    public static function getNavigationLabel(): string
    {
        return 'أقسام الخدمات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('folders');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'قسم خدمات';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أقسام الخدمات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            TextInput::make('slug')->withHelp('svc.slug')->label('الرابط')->maxLength(150)->unique(ignoreRecord: true)->helperText('فاضي = من الاسم'),
            IconPicker::make('icon'),
            TextInput::make('summary')->withHelp('svc.cat_summary')->label('سطر تعريف')->maxLength(300),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
            Toggle::make('is_visible')->withHelp('svc.visible')->label('ظاهر في الموقع')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->withCount('services'))
            ->columns([
                TextColumn::make('name')->label('القسم')->weight('bold')->searchable(),
                TextColumn::make('services_count')->label('خدمات')->badge()->color('info'),
                // F-82: لينك صفحة القسم — اضغط عليه يتنسخ
                TextColumn::make('link')->label('اللينك')->state(fn (ServiceCategory $r) => '/services/c/' . $r->slug)
                    ->icon('heroicon-o-link')->color('gray')->copyable()->copyableState(fn (ServiceCategory $r) => $r->url())
                    ->copyMessage('اللينك اتنسخ ✓')->extraAttributes(['dir' => 'ltr'])->tooltip('اضغط عشان تنسخ اللينك كامل'),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
            ])
            ->recordActions([EditAction::make(),
                \Filament\Actions\Action::make('view')->label('افتح')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (ServiceCategory $r) => $r->url(), true)->visible(fn (ServiceCategory $r) => $r->is_visible && $r->services_count > 0),
                DeleteAction::make()->visible(fn (ServiceCategory $r) => $r->services_count == 0)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageServiceCategories::route('/')];
    }
}
