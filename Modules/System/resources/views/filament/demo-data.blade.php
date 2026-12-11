<x-filament-panels::page>
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">إيه ده؟</x-slot>
            <div style="line-height:2">
                بيانات للتجربة والتدريب في كل الموديولات. <strong>كل سجل تجريبي بيتسجّل</strong>،
                فالمسح بيشيل التجريبي بس — وأي حاجة حقيقية ضفتها ما بتتلمسش. الإعدادات بتتملي بس لو كانت فاضية، وبترجع لأصلها مع المسح.
                <br>⚠ امسح التجريبي قبل الإطلاق. (على الموقع الأساسي الإضافة مقفولة.)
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
                <div style="opacity:.7">اضغط "إضافة بيانات تجريبية" فوق.</div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
