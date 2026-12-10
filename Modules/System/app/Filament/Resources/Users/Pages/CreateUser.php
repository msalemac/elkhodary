<?php

namespace Modules\System\Filament\Resources\Users\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\System\Filament\Concerns\LogsUserChanges;
use Modules\System\Filament\Resources\Users\UserResource;

class CreateUser extends CreateRecord
{
    use LogsUserChanges;

    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        $this->snapshotUser(null);
        $this->logUserChanges($this->record, 'created');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
