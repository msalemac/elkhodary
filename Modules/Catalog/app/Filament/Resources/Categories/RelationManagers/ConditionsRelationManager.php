<?php

namespace Modules\Catalog\Filament\Resources\Categories\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Models\Condition;

/** الحالات المتاحة في القسم + بادئة الكود الخاصة بالقسم (لو مختلفة عن بادئة الحالة) */
class ConditionsRelationManager extends RelationManager
{
    protected static string $relationship = 'conditions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'الحالات';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([$this->prefixField()]);
    }

    protected function prefixField(): TextInput
    {
        return TextInput::make('code_prefix')->label('بادئة الكود في القسم ده')->maxLength(5)
            ->placeholder('لو فاضية ← بادئة الحالة نفسها')
            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? strtoupper(trim($state)) : null)
            ->helperText('مثلًا: جنوط جديدة NR · كاوتش جديد NT');
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('لو القسم مالوش حالات، بياخد حالات القسم اللي فوقه')
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('الحالة')->weight('bold'),
                TextColumn::make('code_prefix')->label('البادئة')->badge()
                    ->state(fn (Condition $record) => $record->pivot?->code_prefix ?: $record->code_prefix)
                    ->placeholder('—'),
            ])
            ->headerActions([
                AttachAction::make()->label('إضافة حالة')->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [$action->getRecordSelect()->label('الحالة'), $this->prefixField()]),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make()->label('شيل من القسم'),
            ]);
    }
}
