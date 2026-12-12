<?php

namespace Modules\Catalog\Filament\Resources\NotifyRequests\Pages;

use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Modules\Catalog\Filament\Resources\NotifyRequests\NotifyRequestResource;
use Modules\Catalog\Models\NotifyRequest;

class ManageNotifyRequests extends ManageRecords
{
    protected static string $resource = NotifyRequestResource::class;

    public function getSubheading(): ?string
    {
        return 'أول ما صنف مطابق يتنشر، الطلب بيتحط في "وصل مطابق" وبيوصلك جرس. "بلّغه" بيفتح واتساب برسالة فيها رابط الصنف.';
    }

    public function getTabs(): array
    {
        return [
            'matched' => Tab::make('وصل مطابق')->modifyQueryUsing(fn ($query) => $query->where('status', 'matched'))
                ->badge(fn () => NotifyRequest::where('status', 'matched')->count() ?: null)->badgeColor('danger'),
            'waiting' => Tab::make('مستني')->modifyQueryUsing(fn ($query) => $query->active()),
            'notified' => Tab::make('اتبلّغ')->modifyQueryUsing(fn ($query) => $query->where('status', 'notified')),
            'expired' => Tab::make('انتهى')->modifyQueryUsing(fn ($query) => $query->where('status', 'waiting')->where('expires_at', '<=', now())),
            'all' => Tab::make('الكل'),
        ];
    }
}
