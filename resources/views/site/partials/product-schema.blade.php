{{-- SEO-1: Schema "Product" للصنف — الاسم والكود والصور والماركة، والسعر والتوفر لو السعر ظاهر للعميل (PV-1) --}}
@if (($public ?? false) && ($site['seo']->product_schema ?? true) && ($site['seo']->schema_enabled ?? false))
    @push('schema')
        @php
            $avail = ($sold ?? false) ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock';
            $prod = array_filter([
                '@' . 'context' => 'https://schema.org', '@type' => 'Product', 'name' => $item->title, 'sku' => $code, 'mpn' => $supplierCode ?? null,
                'url' => $url, 'image' => array_values(array_filter(array_map(fn ($g) => $g['large'] ?? ($g['web'] ?? null), array_slice($gallery ?? [], 0, 5)))) ?: null,
                'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($item->summary ?: $item->description)), 300) ?: null,
                'brand' => $item->brand ? ['@type' => 'Brand', 'name' => $item->brand->name] : null,
                'category' => $item->category?->name,
                'itemCondition' => 'https://schema.org/' . (in_array($item->condition?->key, ['new'], true) ? 'NewCondition' : 'UsedCondition'),
            ]);
            if (! empty($price) && preg_match('/[\d,]+/', $price['text'], $pm)) {
                $prod['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'EGP', 'price' => (float) str_replace(',', '', $pm[0]), 'availability' => $avail, 'url' => $url,
                    'seller' => ['@id' => url('/') . '#business']];
            }
        @endphp
        <script type="application/ld+json">{!! json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush
@endif
