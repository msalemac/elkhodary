<x-filament-panels::page>
    @php($all = $this->sections())
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section compact>
            <span style="opacity:.75;font-size:.85rem">🟢 تمام · 🔴 لازم يتكمّل · 🟡 يستحسن · ℹ️ معلومة</span>
        </x-filament::section>
        @foreach ($all as $sec)
            <x-filament::section>
                <x-slot name="heading">{{ $sec['title'] }}</x-slot>
                <div style="display:flex;flex-direction:column;gap:.6rem">
                    @foreach ($sec['checks'] as $c)
                        @php($icon = $c['ok'] === null ? 'ℹ️' : ($c['ok'] ? '🟢' : (! empty($c['soft']) ? '🟡' : '🔴')))
                        <div style="border:1px solid rgba(127,127,127,.2);border-radius:.6rem;padding:.6rem .8rem">
                            <div style="display:flex;justify-content:space-between;gap:.75rem;align-items:center;flex-wrap:wrap">
                                <div><span>{{ $icon }}</span> <b>{{ $c['label'] }}</b></div>
                                @if (! empty($c['url']))
                                    <x-filament::button size="xs" tag="a" :href="$c['url']" color="gray" icon="heroicon-o-arrow-top-right-on-square">افتح</x-filament::button>
                                @endif
                            </div>
                            @if (! empty($c['detail']))<div style="opacity:.7;font-size:.85rem;margin-top:.25rem">{{ $c['detail'] }}</div>@endif
                            @if (! empty($c['items']))
                                <ul style="margin:.4rem 0 0;padding-inline-start:1.2rem;font-size:.85rem;max-height:14rem;overflow:auto">
                                    @foreach ($c['items'] as [$label, $url])
                                        <li dir="auto">@if ($url)<a href="{{ $url }}" style="text-decoration:underline">{{ $label }}</a>@else{{ $label }}@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
