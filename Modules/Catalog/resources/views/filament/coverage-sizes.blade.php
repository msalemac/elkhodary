<x-filament-panels::page>
    @php
        $rows = $this->rows();
        $left = collect($rows)->sum('missing');
    @endphp
    <div dir="rtl" style="display:flex;flex-direction:column;gap:.75rem">
        <x-filament::section compact>
            <b>{{ $left === 0 ? '✓ كل موديلات مصر ليها مقاسات' : "باقي {$left} عربية من غير مقاس في " . collect($rows)->where('missing', '>', 0)->count() . ' موديل' }}</b>
        </x-filament::section>
        @foreach ($rows as $r)
            <div style="border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.7rem .9rem;display:grid;grid-template-columns:minmax(12rem,1fr) minmax(14rem,1.4fr) auto;gap:.75rem;align-items:center"
                 wire:key="cs-{{ $r['id'] }}">
                <div>
                    <b>{{ $r['label'] }}</b>
                    <div style="font-size:.8rem;opacity:.75">
                        {{ $r['total'] }} عربية ·
                        @if ($r['missing'])<span style="color:#dc2626">ناقص {{ $r['missing'] }}</span>@else<span style="color:#16a34a">كاملة ✓</span>@endif
                        @if ($r['have']) · الموجود: <span dir="ltr">{{ implode(', ', $r['have']) }}</span>@endif
                    </div>
                </div>
                <input type="text" dir="ltr" wire:model="sizes.{{ $r['id'] }}" placeholder="{{ $r['have'] ? implode(', ', $r['have']) : '185/65R15, 195/55R16' }}"
                       style="width:100%;padding:.5rem .7rem;border-radius:.5rem;border:1px solid rgba(127,127,127,.35);background:transparent">
                <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                    <x-filament::button size="sm" wire:click="apply({{ $r['id'] }})" :disabled="! $r['missing']">طبّق على الناقص</x-filament::button>
                    <x-filament::button size="sm" color="gray" wire:click="apply({{ $r['id'] }}, true)" wire:confirm="هيكتب المقاسات دي فوق مقاسات كل عربيات الموديل — متأكد؟">على الكل</x-filament::button>
                </div>
            </div>
        @endforeach
        @if (! $rows)
            <x-filament::section>مفيش موديلات في "تغطية مصر" — من اختار لعربيتك ← تغطية عربيات مصر.</x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
