<?php

namespace Modules\Fleet\Filament\Resources\FleetCompanies\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Fleet\Filament\Resources\FleetCompanies\FleetCompanyResource;

class CreateFleetCompany extends CreateRecord
{
    protected static string $resource = FleetCompanyResource::class;
}
