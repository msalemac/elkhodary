<?php

namespace Modules\System\Filament\Resources\CustomIcons\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\System\Filament\Resources\CustomIcons\CustomIconResource;

class ManageCustomIcons extends ManageRecords
{
    protected static string $resource = CustomIconResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('ارفع أيقونة')->icon('heroicon-o-arrow-up-tray')];
    }
}
