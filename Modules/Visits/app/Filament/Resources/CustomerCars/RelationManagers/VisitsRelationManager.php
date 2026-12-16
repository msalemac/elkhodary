<?php

namespace Modules\Visits\Filament\Resources\CustomerCars\RelationManagers;

use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Visits\Filament\Resources\Visits\VisitResource;
use Modules\Visits\Models\Visit;

/** 🧾 زيارات العربية */
class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'الزيارات';
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('visited_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('الرقم')->weight('bold')->description(fn (Visit $record) => $record->visited_at?->format('Y-m-d')),
                TextColumn::make('services.name')->label('الخدمات')->badge()->limitList(3),
                TextColumn::make('odometer')->label('العداد')->numeric()->placeholder('—'),
                TextColumn::make('technician')->label('الفني')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('open')->label('افتح')->icon('heroicon-o-pencil-square')->url(fn (Visit $record) => VisitResource::getUrl('edit', ['record' => $record])),
                Action::make('report')->label('التقرير')->icon('heroicon-o-document-text')->color('gray')->url(fn (Visit $record) => $record->reportUrl(), true),
            ]);
    }
}
