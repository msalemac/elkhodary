<?php

namespace Modules\Help\Filament\Resources\HelpEntries\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Help\Filament\Resources\HelpEntries\HelpEntryResource;

class ListHelpEntries extends ListRecords
{
    protected static string $resource = HelpEntryResource::class;

    public function getSubheading(): ?string
    {
        return 'الشرح اللي بيظهر في ⓘ جنب الخانات وفي زرار "شرح الصفحة" — وأي شرح للعميل في الموقع. 👷 = شرح الموظف · 👤 = شرح العميل. أي تعديل هنا بيتحفظ معاه نسخة من القديم، وما بيتلمسش لما الكود يتحدّث.';
    }
}
