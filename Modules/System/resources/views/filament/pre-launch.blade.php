<x-filament-panels::page>
    @php
        $all = $this->sections();
        $prog = \Modules\System\Support\PreLaunch::progress($all);
        $pct = $prog['total'] ? round($prog['done'] / $prog['total'] * 100) : 0;
    @endphp
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section compact>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
                <b style="font-size:1.1rem">{{ $prog['done'] }} من {{ $prog['total'] }} فحص إجباري خلص ({{ $pct }}%)</b>
                <span style="opacity:.7;font-size:.85rem">🟢 خلص · 🔴 لازم قبل الإطلاق · 🟡 يستحسن · ℹ️ معلومة</span>
            </div>
            <div style="height:.6rem;border-radius:1rem;background:rgba(127,127,127,.2);margin-top:.6rem;overflow:hidden">
                <div style="height:100%;width:{{ $pct }}%;background:{{ $pct === 100 ? '#16a34a' : '#dc2626' }}"></div>
            </div>
        </x-filament::section>

        @foreach ($all as $sec)
            <x-filament::section>
                <x-slot name="heading">{{ $sec['title'] }}</x-slot>
                <div style="display:flex;flex-direction:column;gap:.6rem">
                    @foreach ($sec['checks'] as $c)
                        @php
                            $icon = $c['ok'] === null ? 'ℹ️' : ($c['ok'] ? '🟢' : (! empty($c['soft']) ? '🟡' : '🔴'));
                        @endphp
                        <div style="border:1px solid rgba(127,127,127,.2);border-radius:.6rem;padding:.6rem .8rem">
                            <div style="display:flex;justify-content:space-between;gap:.75rem;align-items:center;flex-wrap:wrap">
                                <div><span>{{ $icon }}</span> <b>{{ $c['label'] }}</b></div>
                                <div style="display:flex;gap:.5rem">
                                    @if (! empty($c['tick']))
                                        <x-filament::button size="xs" :color="$c['ok'] ? 'success' : 'gray'" wire:click="toggleTick('{{ $c['tick'] }}')">{{ $c['ok'] ? '✓ اتأكدت' : 'علّم إنه اتأكد' }}</x-filament::button>
                                    @endif
                                    @if (! empty($c['url']))
                                        <x-filament::button size="xs" tag="a" :href="$c['url']" color="gray" icon="heroicon-o-arrow-top-right-on-square">افتح</x-filament::button>
                                    @endif
                                </div>
                            </div>
                            @if (! empty($c['detail']))<div style="opacity:.7;font-size:.85rem;margin-top:.25rem">{{ $c['detail'] }}</div>@endif
                            @if (! empty($c['items']))
                                <ul style="margin:.4rem 0 0;padding-inline-start:1.2rem;font-size:.85rem;max-height:12rem;overflow:auto">
                                    @foreach ($c['items'] as [$label, $url])
                                        <li>@if ($url)<a href="{{ $url }}" style="text-decoration:underline">{{ $label }}</a>@else<span dir="auto">{{ $label }}</span>@endif</li>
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
