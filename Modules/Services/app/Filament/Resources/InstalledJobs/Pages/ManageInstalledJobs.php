<?php

namespace Modules\Services\Filament\Resources\InstalledJobs\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\InstalledJobs\InstalledJobResource;

class ManageInstalledJobs extends ManageRecords
{
    protected static string $resource = InstalledJobResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('شغلانة جديدة')->modalWidth('4xl')];
    }
}
