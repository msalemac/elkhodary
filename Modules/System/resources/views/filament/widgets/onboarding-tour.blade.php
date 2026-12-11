{{-- 🧭 الجولة التعريفية — النصوص من مركز الشروحات (tour.*) --}}
<x-filament-widgets::widget>
    @if ($show && $current)
        <style>
            .elk-tour{position:relative;overflow:hidden;border-radius:var(--elk-rl,.875rem);padding:1.25rem 1.5rem;color:#fff;
                background:linear-gradient(135deg,var(--primary-600),var(--primary-800));box-shadow:0 10px 26px rgb(16 24 40/.18)}
            .elk-tour::after{content:"";position:absolute;inset-inline-start:-3rem;top:-3rem;width:12rem;height:12rem;border-radius:9999px;border:2rem solid rgb(255 255 255/.08)}
            .elk-tour-top{display:flex;justify-content:space-between;align-items:center;gap:1rem;font-size:.8rem;opacity:.9}
            .elk-tour-dots{display:flex;gap:.3rem}.elk-tour-dots i{width:.5rem;height:.5rem;border-radius:9999px;background:rgb(255 255 255/.35)}
            .elk-tour-dots i.on{background:#fff;width:1.25rem}
            .elk-tour h3{margin:.6rem 0 .3rem;font-size:1.25rem;font-weight:800}
            .elk-tour p{margin:0;line-height:1.8;opacity:.95;white-space:pre-line;max-width:60rem}
            .elk-tour-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem}
            .elk-tour-actions button,.elk-tour-actions a{min-height:2.5rem;padding:0 1rem;border-radius:var(--elk-r,.5rem);font-weight:700;font-size:.875rem;display:inline-flex;align-items:center;cursor:pointer}
            .elk-tour .b1{background:#fff;color:var(--primary-700)}
            .elk-tour .b2{background:rgb(255 255 255/.15);color:#fff}
            .elk-tour .b3{background:transparent;color:#fff;opacity:.8}
        </style>
        <div class="elk-tour">
            <div class="elk-tour-top">
                <span>🧭 الجولة التعريفية · خطوة {{ $step + 1 }} من {{ $total }}</span>
                <span class="elk-tour-dots">@for ($i = 0; $i < $total; $i++)<i class="{{ $i === $step ? 'on' : '' }}"></i>@endfor</span>
            </div>
            <h3>{{ $current['title'] }}</h3>
            <p>{{ $current['text'] }}</p>
            <div class="elk-tour-actions">
                @if ($step < $total - 1)
                    <button type="button" class="b1" wire:click="next">التالي ←</button>
                @else
                    <button type="button" class="b1" wire:click="finish">خلصت الجولة ✓</button>
                @endif
                @if ($current['url'])
                    <a href="{{ $current['url'] }}" class="b2">افتح الشاشة دي</a>
                @endif
                @if ($step > 0)
                    <button type="button" class="b2" wire:click="previous">→ السابق</button>
                @endif
                <button type="button" class="b3" wire:click="later">بعدين</button>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
