{{-- 💳 زرار "بطاقة الصنف" في صفحة تعديل الصنف (P-4) — render hook من StockServiceProvider --}}
@php
    $lw = rescue(fn () => \Livewire\Livewire::current(), null, false);
    $item = $lw?->record ?? null;
    $vid = $item instanceof \Modules\Catalog\Models\Item
        ? (\Illuminate\Support\Facades\DB::table('item_variants')->where('item_id', $item->id)->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('sort_order')->orderBy('id')->value('id'))
        : null;
@endphp
@if ($vid && \Modules\Stock\Filament\Pages\VariantCard::canAccess())
    <x-filament::button tag="a" color="gray" icon="heroicon-o-identification" :href="\Modules\Stock\Filament\Pages\VariantCard::getUrl(['variant' => $vid])">
        💳 بطاقة الصنف
    </x-filament::button>
@endif
