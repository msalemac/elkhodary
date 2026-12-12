<?php

namespace Modules\Catalog\Support;

use Modules\Catalog\Filament\Resources\NotifyRequests\NotifyRequestResource;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\NotifyRequest;
use Modules\System\Support\Demo;

/**
 * 🔔 لما صنف يتنشر (متاح) ← بندوّر على طلبات "بلّغني" المستنية اللي بتطابقه (القسم وتحته · الحالة · الفلاتر)
 * ← الطلب بيبقى "وصل مطابق" + جرس للموظفين، والموظف بيبلّغ العميل على واتساب بزرار.
 */
final class NotifyMatcher
{
    public static function handle(Item $item): void
    {
        if (Demo::$running || $item->is_training || $item->status !== 'available' || ! ($item->wasRecentlyCreated || $item->wasChanged('status'))) {
            return;
        }

        rescue(function () use ($item) {
            $cat = $item->category;
            if (! $cat) {
                return;
            }
            $chain = array_map(fn ($c) => $c->id, array_merge($cat->ancestors(), [$cat]));
            $matched = 0;

            NotifyRequest::active()->whereIn('category_id', $chain)->get()->each(function (NotifyRequest $r) use ($item, &$matched) {
                if ($r->condition_id && $r->condition_id !== $item->condition_id) {
                    return;
                }
                $q = Storefront::query()->where('items.id', $item->id);
                foreach ((array) $r->filters as $key => $value) {
                    $attr = Attribute::query()->where('key', $key)->first();
                    if ($attr && filled($value)) {
                        CategoryListing::applyFilter($q, $attr, (string) $value);
                    }
                }
                if ($q->exists()) {
                    $r->update(['status' => 'matched', 'matched_item_id' => $item->id, 'matched_at' => now()]);
                    $matched++;
                }
            });

            if ($matched) {
                StaffAlerts::send('ViewAny:NotifyRequest', 'وصل صنف مطابق لطلبات "بلّغني" 🔔',
                    $item->code . ' — ' . $item->title . ' · ' . $matched . ' طلب',
                    NotifyRequestResource::getUrl('index', ['tab' => 'matched']), 'danger');
            }
        }, report: true);
    }
}
