<?php

namespace Modules\Catalog\Filament\Resources\Items\Pages;

use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\ItemAttributes;

/**
 * المشترك بين الإضافة والتعديل: الخانات اللي مش في جدول items
 * (attrs = المواصفات · dv = النسخة الافتراضية) بتتشال من البيانات وتتحفظ بعد الصنف.
 */
trait SavesItemExtras
{
    protected array $extraAttrs = [];

    protected array $extraVariant = [];

    protected function pullExtras(array $data): array
    {
        $this->extraAttrs = (array) ($data['attrs'] ?? []);
        $this->extraVariant = (array) ($data['dv'] ?? []);
        unset($data['attrs'], $data['dv']);

        // الاسم فاضي؟ ← المقترح من المواصفات
        if (blank($data['title'] ?? null)) {
            $data['title'] = ItemAttributes::suggestTitle($data['primary_category_id'] ?? null, null, $this->extraAttrs) ?: 'صنف';
        }

        return $data;
    }

    protected function saveExtras(Item $item): void
    {
        ItemAttributes::save($item, $this->extraAttrs);

        if (! $item->has_variants && $this->extraVariant) {
            $variant = $item->ensureDefaultVariant();
            $fields = ['storage_location_id', 'stock_qty', 'low_stock_threshold'];
            if (ItemResource::canSeeSupplier()) {
                $fields = array_merge($fields, ['supplier_id', 'supplier_code']);
            }
            $variant->fill(array_intersect_key($this->extraVariant, array_flip($fields)));
            $variant->stock_qty ??= 0;
            $variant->save();
        }
    }
}
