<?php

namespace Modules\Visits\Filament\Resources\Visits\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Visits\Filament\Resources\Visits\VisitResource;

class ListVisits extends ListRecords
{
    protected static string $resource = VisitResource::class;

    public function getSubheading(): ?string
    {
        return 'كل زيارة ليها تقرير للعميل من غير أسعار — "ابعت التقرير" بيفتح واتساب العميل باللينك.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('زيارة جديدة')];
    }
}
