<?php

namespace Modules\Services\Filament\Resources\FaqCategories;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\FaqCategories\Pages\ManageFaqCategories;
use Modules\Services\Models\FaqCategory;
use Modules\System\Filament\Forms\IconPicker;
use Modules\System\Support\Nav;

/** ❓ أقسام الأسئلة (S-4) */
class FaqCategoryResource extends Resource
{
    protected static ?string $model = FaqCategory::class;

    public static function getNavigationLabel(): string
    {
        return 'أقسام الأسئلة';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('list-bullets');
    }

    public static function getNavigationSort(): ?int
    {
        return 11;
    }

    public static function getModelLabel(): string
    {
        return 'قسم أسئلة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أقسام الأسئلة';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            TextInput::make('slug')->withHelp('services.faq.cat_slug')->label('الرابط (#)')->maxLength(150)->unique(ignoreRecord: true)->helperText('فاضي = من الاسم'),
            IconPicker::make('icon'),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->withCount(['faqs', 'faqs as published_count' => fn ($q) => $q->where('is_published', true)]))
            ->columns([
                TextColumn::make('name')->label('القسم')->weight('bold'),
                TextColumn::make('faqs_count')->label('أسئلة')->badge()->color('gray'),
                TextColumn::make('published_count')->label('منشور')->badge()->color('success'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFaqCategories::route('/')];
    }
}
