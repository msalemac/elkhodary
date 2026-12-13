{{-- 📱 معاينة الرئيسية بالأجهزة (H-3) --}}
<x-filament-panels::page>
    <div dir="rtl" x-data="{ d: 'all', k: 0 }" style="display:flex;flex-direction:column;gap:1rem">
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            @foreach (['all' => 'الـ 3 جنب بعض', 'desktop' => '🖥 كمبيوتر', 'tablet' => '📱 تابلت', 'mobile' => '📱 موبايل'] as $key => $label)
                <button type="button" x-on:click="d = '{{ $key }}'" style="padding:.35rem .8rem;border-radius:.5rem;border:1px solid rgba(127,127,127,.35);font-weight:700;font-size:.85rem"
                        x-bind:style="d === '{{ $key }}' ? 'background:#dc2626;color:#fff;border-color:#dc2626' : ''">{{ $label }}</button>
            @endforeach
            <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-path" x-on:click="k++">تحديث</x-filament::button>
            <a href="{{ $this->src() }}" target="_blank" style="text-decoration:underline;opacity:.75">افتح في تاب</a>
            @if ($r = $this->record())
                <span style="opacity:.7">{{ $r->is_published ? '🟢 المنشورة' : '🟡 معاينة (مش منشورة)' }}</span>
            @endif
        </div>

        <div style="display:flex;gap:1.25rem;align-items:flex-start;overflow-x:auto;padding-bottom:1rem">
            @foreach (['desktop' => [1280, 800, 'كمبيوتر 1280'], 'tablet' => [820, 1100, 'تابلت 820'], 'mobile' => [390, 800, 'موبايل 390']] as $key => [$w, $h, $label])
                <div x-show="d === 'all' || d === '{{ $key }}'" style="flex:none">
                    <div style="font-size:.8rem;opacity:.7;margin-bottom:.35rem">{{ $label }}</div>
                    {{-- الـ 3 جنب بعض: بنصغّر الإطار بـ scale عشان يبان كله --}}
                    <div x-bind:style="d === 'all' ? 'width:{{ round($w * ($key === 'desktop' ? .45 : ($key === 'tablet' ? .4 : .62))) }}px;height:{{ round($h * ($key === 'desktop' ? .45 : ($key === 'tablet' ? .4 : .62))) }}px' : 'width:{{ $w }}px;height:{{ $h }}px'"
                         style="overflow:hidden;border:1px solid rgba(127,127,127,.35);border-radius:{{ $key === 'mobile' ? 28 : 12 }}px;background:#fff">
                        <iframe x-bind:key="k" x-bind:src="'{{ $this->src() }}' + ('{{ $this->src() }}'.includes('?') ? '&' : '?') + 'dv=' + k"
                                x-bind:style="d === 'all' ? 'transform:scale({{ $key === 'desktop' ? .45 : ($key === 'tablet' ? .4 : .62) }});transform-origin:top right' : ''"
                                style="width:{{ $w }}px;height:{{ $h }}px;border:0;display:block" loading="lazy" title="{{ $label }}"></iframe>
                    </div>
                </div>
            @endforeach
        </div>
        <div style="opacity:.6;font-size:.85rem">البوكسات اللي "يظهر على" بتاعها موبايل أو كمبيوتر بس بتتشاف في مكانها الصح. "تحديث" بعد ما تحفظ أي تعديل.</div>
    </div>
</x-filament-panels::page>
