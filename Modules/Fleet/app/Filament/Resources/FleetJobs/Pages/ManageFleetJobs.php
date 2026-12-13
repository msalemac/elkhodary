<?php

namespace Modules\Fleet\Filament\Resources\FleetJobs\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Fleet\Filament\Resources\FleetJobs\FleetJobResource;

class ManageFleetJobs extends ManageRecords
{
    protected static string $resource = FleetJobResource::class;

    public function getSubheading(): ?string
    {
        return 'كل شغلانة لعربية شركة — اختار من أسعار التعاقد والمبلغ بيتكتب لوحده. التقرير الشهري من التقارير ← الأساطيل.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('شغلانة جديدة')->modalWidth('3xl')];
    }
}
