<?php

namespace Modules\Catalog\Filament\Resources\SearchSynonyms\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Catalog\Filament\Resources\SearchSynonyms\SearchSynonymResource;

class ManageSearchSynonyms extends ManageRecords
{
    protected static string $resource = SearchSynonymResource::class;

    public function getSubheading(): ?string
    {
        return 'العميل بيكتب بطرق مختلفة (جنوط · rim · اطار) — هنا بتقول للبحث إنهم نفس الحاجة. بص على "بحث ملقاش حاجة" في إحصائيات البحث.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('مرادف جديد')];
    }
}
