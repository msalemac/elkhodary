<?php

namespace Modules\Content\Filament\Resources\NotFoundLogs\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Content\Filament\Resources\NotFoundLogs\NotFoundLogResource;

class ListNotFoundLogs extends ListRecords
{
    protected static string $resource = NotFoundLogResource::class;

    public function getSubheading(): ?string
    {
        return 'روابط اتطلبت ومالهاش صفحة (لينك قديم، غلطة كتابة، صنف اتمسح…). الأكتر طلبًا فوق — اعمله "تحويل" لأقرب صفحة. محاولات السيرفرات المتطفلة (wp-، ‎.php…) مش بتتسجل.';
    }
}
