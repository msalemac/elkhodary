<?php

namespace Modules\Services\Filament\Resources\Faqs\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Services\Filament\Resources\Faqs\FaqResource;

class ManageFaqs extends ManageRecords
{
    protected static string $resource = FaqResource::class;

    public function getSubheading(): ?string
    {
        return 'المسودات مش بتظهر في الموقع — راجع وانشر (ممكن تحدد كذا سؤال ← انشر).';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('سؤال جديد')->modalWidth('3xl')];
    }
}
