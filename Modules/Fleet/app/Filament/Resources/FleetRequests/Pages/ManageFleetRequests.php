<?php

namespace Modules\Fleet\Filament\Resources\FleetRequests\Pages;

use Filament\Resources\Pages\ManageRecords;
use Modules\Fleet\Filament\Resources\FleetRequests\FleetRequestResource;

class ManageFleetRequests extends ManageRecords
{
    protected static string $resource = FleetRequestResource::class;

    public function getSubheading(): ?string
    {
        return 'طلبات عرض الأسعار من صفحة /fleet — اتكلّم معاهم، ولما تتعاقد: "اعمله شركة متعاقدة".';
    }
}
