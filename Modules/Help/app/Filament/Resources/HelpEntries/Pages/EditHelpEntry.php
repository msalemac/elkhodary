<?php

namespace Modules\Help\Filament\Resources\HelpEntries\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Help\Filament\Resources\HelpEntries\HelpEntryResource;

class EditHelpEntry extends EditRecord
{
    protected static string $resource = HelpEntryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
