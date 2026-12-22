<x-filament-panels::page>
    <style>.elk-ok{color:#15803d}.dark .elk-ok{color:#4ade80}</style>
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">إيه ده؟</x-slot>
            <div style="line-height:2">
                بيانات للتجربة والتدريب في كل الموديولات. <strong>كل سجل تجريبي بيتسجّل</strong>،
                فالمسح بيشيل التجريبي بس — وأي حاجة حقيقية ضفتها ما بتتلمسش. الإعدادات بتتملي بس لو كانت فاضية، وبترجع لأصلها مع المسح.
                <br>بعد المسح أرصدة المخزون بتتحسب من جديد لوحدها (<code>stock:rebuild</code>).
                <br>⚠ امسح التجريبي قبل الإطلاق.
                @if (app()->isProduction())
                    <br><strong>على الموقع الأساسي:</strong> الإضافة {!! $this->isAllowed() ? '<span class="elk-ok">شغالة ✓</span> — اقفلها وامسح التجريبي أول ما تخلّص.' : 'مقفولة 🔒 — شغّلها بزرار "تشغيل الإضافة" فوق.' !!}
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">المجموعات (للإحصائيات والتقارير والشروحات)</x-slot>
            <x-slot name="description">كل مجموعة بتتضاف وتتمسح لوحدها — نفس <code>demo:seed --only=اسمها</code> و <code>demo:clear --only=اسمها</code></x-slot>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr));gap:.75rem">
                @forelse ($this->getGroups() as $name => $g)
                    <div style="border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.75rem 1rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem">
                        <div style="min-width:0">
                            <div style="font-weight:700"><code>{{ $name }}</code> @if ($g['seeded'])<span class="elk-ok">✓ متضافة</span>@endif</div>
                            <div style="opacity:.7;font-size:.875rem">{{ $g['label'] }}</div>
                        </div>
                        <div style="flex:none;display:flex;gap:.35rem">
                            @if ($g['seeded']){{ ($this->clearGroupAction)(['name' => $name]) }}@endif
                            {{ ($this->seedGroupAction)(['name' => $name]) }}
                        </div>
                    </div>
                @empty
                    <div style="opacity:.7">مفيش مجموعات متسجّلة.</div>
                @endforelse
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">{{ $this->hasDemo() ? 'الموجود دلوقتي' : 'مفيش بيانات تجريبية' }}</x-slot>
            @if ($this->hasDemo())
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(10rem,1fr));gap:.75rem">
                    @foreach ($this->getCounts() as $type => $n)
                        @if ($n)
                            <div style="border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.75rem 1rem">
                                <div style="font-size:1.5rem;font-weight:700">{{ $n }}</div>
                                <div style="opacity:.7">{{ $type }}</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <div style="opacity:.7">اضغط "إضافة بيانات تجريبية" فوق، أو أضف مجموعة لوحدها.</div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
