<?php

namespace Modules\Catalog\Filament\Resources\Inquiries\Pages;

use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Modules\Catalog\Filament\Resources\Inquiries\InquiryResource;
use Modules\Catalog\Models\Inquiry;

class ManageInquiries extends ManageRecords
{
    protected static string $resource = InquiryResource::class;

    public function getSubheading(): ?string
    {
        return 'اللي طلبوا نكلّمهم من الموقع. "واتساب" بيفتح رسالة جاهزة وبيعلّم الاستفسار "اتكلّمنا معاه" باسمك.';
    }

    public function getTabs(): array
    {
        $tabs = [];
        foreach (Inquiry::STATUSES as $key => $label) {
            $tabs[$key] = Tab::make($label)->modifyQueryUsing(fn ($query) => $query->where('status', $key))
                ->badge(fn () => $key === 'new' ? (Inquiry::where('status', 'new')->count() ?: null) : null)->badgeColor('danger');
        }

        return $tabs + ['all' => Tab::make('الكل')];
    }
}
