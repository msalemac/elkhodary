<?php

namespace Modules\Catalog\Filament\Resources\SearchSynonyms;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Catalog\Filament\Resources\SearchSynonyms\Pages\ManageSearchSynonyms;
use Modules\Catalog\Models\SearchSynonym;
use Modules\System\Support\Nav;

/** 🔤 مرادفات البحث (CLOSE-3 — 01 §11): العميل يكتب "جنوط" أو "rim" يلاقي "جنط" */
class SearchSynonymResource extends Resource
{
    protected static ?string $model = SearchSynonym::class;

    public static function getNavigationLabel(): string
    {
        return 'مرادفات البحث';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('seo');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('text-aa');
    }

    public static function getNavigationSort(): ?int
    {
        return 30;
    }

    public static function getModelLabel(): string
    {
        return 'مرادف';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مرادفات البحث';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('term')->label('الكلمة')->required()->maxLength(60)->unique(ignoreRecord: true)->withHelp('search.synonyms'),
            TagsInput::make('words')->label('بنفس المعنى')->placeholder('اكتب كلمة ثم Enter')->required()->reorderable(false)
                ->formatStateUsing(fn ($state) => is_string($state) ? array_values(array_filter(array_map('trim', preg_split('/[,،]+/u', $state)))) : $state)
                ->dehydrateStateUsing(fn ($state) => implode(', ', array_filter(array_map('trim', (array) $state))))
                ->helperText('أي كلمة من دول (أو الكلمة نفسها) بتجيب نفس النتايج'),
            Toggle::make('is_active')->label('شغال')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('term')
            ->columns([
                TextColumn::make('term')->label('الكلمة')->weight('bold')->searchable(),
                TextColumn::make('words')->label('بنفس المعنى')->wrap()->searchable(),
                IconColumn::make('is_active')->label('شغال')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSearchSynonyms::route('/')];
    }
}
