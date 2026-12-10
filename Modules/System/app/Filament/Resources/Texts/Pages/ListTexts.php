<?php

namespace Modules\System\Filament\Resources\Texts\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\System\Filament\Resources\Texts\TextResource;

class ListTexts extends ListRecords
{
    protected static string $resource = TextResource::class;

    public function getSubheading(): ?string
    {
        return 'أي نص في الموقع أو الإيميلات بيتعدّل من هنا ويظهر فورًا. النص الجديد بيتضاف هنا لوحده من الكود.';
    }
}
