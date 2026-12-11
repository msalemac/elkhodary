<?php

namespace Modules\System\Filament\Resources\HelpEntries\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\System\Filament\Resources\HelpEntries\HelpEntryResource;

class EditHelpEntry extends EditRecord
{
    protected static string $resource = HelpEntryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
