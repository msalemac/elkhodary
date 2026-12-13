<?php

namespace Modules\Services\Filament\Resources\TeamMembers\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\TeamMembers\TeamMemberResource;

class ManageTeamMembers extends ManageRecords
{
    protected static string $resource = TeamMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('عضو جديد')];
    }
}
