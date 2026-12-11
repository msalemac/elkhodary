<?php

namespace Modules\System\Filament\Resources\HelpEntries\RelationManagers;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\System\Models\HelpEntry;
use Modules\System\Models\HelpVersion;

/** النسخ القديمة من الشرح — "رجوع للنسخة دي" (والحالية بتتحفظ نسخة قبلها) */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    protected static bool $isLazy = true;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'النسخ السابقة';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('اتحفظت')->dateTime('Y-m-d H:i'),
                TextColumn::make('user.name')->label('قبل تعديل')->placeholder('النظام'),
                TextColumn::make('snapshot.title')->label('العنوان وقتها'),
                TextColumn::make('snapshot.short')->label('السطر وقتها')->limit(60),
            ])
            ->recordActions([
                Action::make('restore')->label('رجوع للنسخة دي')->icon('heroicon-o-arrow-uturn-right')
                    ->requiresConfirmation()
                    ->action(function (HelpVersion $record) {
                        /** @var HelpEntry $entry */
                        $entry = $this->getOwnerRecord();
                        $entry->fill(array_intersect_key($record->snapshot, array_flip(HelpEntry::CONTENT)))->save();
                        Notification::make()->success()->title('رجعت للنسخة دي')->send();
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([10, 25]);
    }
}
