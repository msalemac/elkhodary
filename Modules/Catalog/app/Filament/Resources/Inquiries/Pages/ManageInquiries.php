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
        return 'جديد ← اتكلّمنا ← اتسعّر ← اتباع / ضاع. "واتساب" بيفتح رسالة جاهزة وبيعلّم "اتكلّمنا" باسمك · والكانبان من "لوحة الاستفسارات".';
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('board')->label('لوحة الاستفسارات (كانبان)')->icon('heroicon-o-view-columns')->color('gray')
                ->url(fn () => \Modules\Catalog\Filament\Pages\InquiriesBoard::getUrl())
                ->visible(fn () => \Modules\Catalog\Filament\Pages\InquiriesBoard::canAccess()),
            \Filament\Actions\CreateAction::make()->label('استفسار جديد (تليفون / زيارة)')
                ->mutateDataUsing(function (array $data): array {
                    $customer = \Modules\Catalog\Models\Customer::touchFromContact($data['name'], $data['phone'], $data['governorate'] ?? null);
                    $item = ! empty($data['item_id']) ? \Modules\Catalog\Models\Item::find($data['item_id']) : null;

                    return $data + ['customer_id' => $customer->id, 'phone' => $customer->phone, 'source' => 'panel', 'handled_by' => auth()->id(),
                        'subject' => $data['subject'] ?? ($item ? $item->title . ' (' . $item->code . ')' : null),
                        'contacted_at' => ($data['status'] ?? 'new') !== 'new' ? now() : null,
                        'closed_at' => in_array($data['status'] ?? '', ['won', 'lost'], true) ? now() : null];
                }),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [];
        $tabs['open'] = Tab::make('المفتوح')->modifyQueryUsing(fn ($query) => $query->whereIn('status', ['new', 'contacted', 'priced']));
        foreach (Inquiry::STATUSES as $key => $label) {
            $tabs[$key] = Tab::make($label)->modifyQueryUsing(fn ($query) => $query->where('status', $key))
                ->badge(fn () => $key === 'new' ? (Inquiry::where('status', 'new')->count() ?: null) : null)->badgeColor('danger');
        }

        return $tabs + ['all' => Tab::make('الكل')];
    }
}
