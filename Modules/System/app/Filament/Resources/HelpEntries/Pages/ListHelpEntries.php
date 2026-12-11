<?php

namespace Modules\System\Filament\Resources\HelpEntries\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\System\Filament\Resources\HelpEntries\HelpEntryResource;

class ListHelpEntries extends ListRecords
{
    protected static string $resource = HelpEntryResource::class;

    public function getSubheading(): ?string
    {
        return 'الشرح اللي بيظهر في ⓘ جنب الخانات وفي زرار "شرح الصفحة" — وأي شرح للعميل في الموقع.';
    }
}
