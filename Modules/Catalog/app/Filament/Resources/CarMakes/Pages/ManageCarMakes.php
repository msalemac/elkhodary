<?php

namespace Modules\Catalog\Filament\Resources\CarMakes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\CarMakes\CarMakeResource;

class ManageCarMakes extends ManageRecords
{
    protected static string $resource = CarMakeResource::class;

    public function getSubheading(): ?string
    {
        return 'الماركات بتتعمل لوحدها مع الاستيراد. اكتب الاسم العربي، وعلّم "مشهورة في مصر" عشان تظهر فوق للعميل.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('إضافة ماركة')];
    }
}
