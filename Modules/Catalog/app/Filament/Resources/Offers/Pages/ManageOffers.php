<?php

namespace Modules\Catalog\Filament\Resources\Offers\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\Offers\OfferResource;

class ManageOffers extends ManageRecords
{
    protected static string $resource = OfferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('page')->label('صفحة العروض')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(url('/offers'), true),
            CreateAction::make()->label('عرض جديد'),
        ];
    }
}
