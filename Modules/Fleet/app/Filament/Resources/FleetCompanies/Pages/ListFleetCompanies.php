<?php

namespace Modules\Fleet\Filament\Resources\FleetCompanies\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Fleet\Filament\Resources\FleetCompanies\FleetCompanyResource;

class ListFleetCompanies extends ListRecords
{
    protected static string $resource = FleetCompanyResource::class;

    public function getSubheading(): ?string
    {
        return 'الشركات المتعاقدة: بياناتها وتعاقدها وعربياتها وأسعارها — والشغل بيتسجّل في "شغل الأساطيل".';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('شركة جديدة')];
    }
}
