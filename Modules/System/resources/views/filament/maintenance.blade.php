{{-- 🛠 الصيانة (STEP 26b) --}}
@php
    $checks = $this->checks();
    $cmds = \Modules\System\Support\Maintenance::COMMANDS;
    $hasCars = class_exists(\Modules\Catalog\Settings\FitmentSettings::class);
    $musts = \Modules\System\Support\Maintenance::essentials();
@endphp
<x-filament-panels::page>
    <div class="mt-wrap">
        {{-- ① الحالة --}}
        <x-filament::section icon="heroicon-o-heart">
            <x-slot name="heading">حالة السيرفر</x-slot>
            <x-slot name="description">بتتحدّث كل ما تفتح الصفحة · ✅ تمام · ⚠ راجعه · ❌ محتاج تدخّل</x-slot>
            <div class="mt-checks">
                @foreach ($checks as $c)
                    <div class="mt-check">
                        <span class="mt-ic">{{ $c['ok'] === true ? '✅' : ($c['ok'] === false ? '❌' : '⚠️') }}</span>
                        <div>
                            <b>{{ $c['label'] }}</b>
                            <div class="mt-val" dir="auto">{{ $c['value'] }}</div>
                            @if ($c['hint'])<div class="mt-hint" dir="auto">{{ $c['hint'] }}</div>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- ⚠ إعدادات السيرفر الضرورية (FIX-49) — دايمًا ظاهرة وجاهزة للنسخ --}}
        <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning" collapsible>
            <x-slot name="heading">⚠ إعدادات السيرفر الضرورية</x-slot>
            <x-slot name="description">لازم تتعمل على أي نسخة (dev · الإنتاج · سيرفر جديد) — مكتوبة بمسارات النسخة دي، انسخها زي ما هي</x-slot>
            <div class="mt-musts">
                @foreach ($musts as $m)
                    <div class="mt-must">
                        <div class="mt-must-h">
                            <b>{{ $m['title'] }}</b>
                            <span>{{ $m['ok'] === true ? '✅ مظبوط' : ($m['ok'] === false ? '❌ محتاج يتعمل' : '⚠ راجعه') }}</span>
                        </div>
                        <div class="mt-where">📍 {{ $m['where'] }}</div>
                        @if ($m['code'])
                            <div class="mt-code" x-data="{ c: false }">
                                <pre dir="ltr">{{ $m['code'] }}</pre>
                                <x-filament::button size="xs" color="gray" icon="heroicon-o-clipboard"
                                    x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($m['code']) }}); c = true; setTimeout(() => c = false, 1500)">
                                    <span x-text="c ? 'اتنسخ ✓' : 'انسخ'"></span>
                                </x-filament::button>
                            </div>
                        @endif
                        <div class="mt-why">{{ $m['why'] }}</div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- ② الأوامر --}}
        <x-filament::section icon="heroicon-o-command-line">
            <x-slot name="heading">أوامر الترمينال بزرار</x-slot>
            <x-slot name="description">نفس الأوامر اللي بنكتبها بعد كل خطوة — بتشتغل جوه PHP (من غير exec)</x-slot>
            <div class="mt-cmds">
                @foreach ($cmds as $key => $c)
                    <div class="mt-cmd">
                        <x-filament::button :icon="$c['icon']" :color="$c['color']" wire:click="mountAction('run', { key: '{{ $key }}' })">{{ $c['label'] }}</x-filament::button>
                        <small>{{ $c['desc'] }}</small>
                    </div>
                @endforeach
            </div>
            <p class="mt-note">💡 بعد أي zip جديد بالترتيب: <b>تحديث قاعدة البيانات</b> ← <b>تحديث الصلاحيات</b> (لو فيه شاشات جديدة) ← <b>تحديث الشروحات والنصوص</b> ← <b>مسح الكاش</b>. والـ seeders الخاصة بكل خطوة لسه من الترمينال.</p>

            @if ($output !== null)
                <div class="mt-out {{ $outputOk ? 'ok' : 'bad' }}">
                    <b>{{ $outputOk ? '✅' : '❌' }} {{ $outputTitle }}</b>
                    <pre dir="ltr">{{ $output }}</pre>
                </div>
            @endif
        </x-filament::section>

        {{-- ③ في الخلفية --}}
        <x-filament::section icon="heroicon-o-clock" collapsible>
            <x-slot name="heading">مهام في الخلفية (من الـ cron)</x-slot>
            <x-slot name="description">الحاجات التقيلة ما بتشتغلش في المتصفح — بتتسجّل كطلب وتتنفّذ خلال دقيقة</x-slot>
            <div class="mt-cmds">
                @if ($hasCars)
                    <div class="mt-cmd"><x-filament::button icon="heroicon-o-clipboard-document-list" color="info" wire:click="mountAction('cars', { mode: 'plan' })">📋 ملخص تحديث العربيات</x-filament::button><small>هيتضاف كام / هيتحدث كام — من غير تغيير</small></div>
                    <div class="mt-cmd"><x-filament::button icon="heroicon-o-arrow-path" color="warning" wire:click="mountAction('cars', { mode: 'apply' })">🔄 حدّث بيانات العربيات</x-filament::button><small>بنسخة احتياطية · المقفول 🔒 ما بيتلمسش</small></div>
                @endif
                <div class="mt-cmd"><x-filament::button icon="heroicon-o-paint-brush" color="gray" wire:click="mountAction('assets')">بناء الواجهة (npm)</x-filament::button><small>بس لو اتغيّرت ملفات واجهة اللوحة</small></div>
            </div>
        </x-filament::section>

        {{-- ④ نقل النسخة --}}
        <x-filament::section icon="heroicon-o-key" collapsible>
            <x-slot name="heading">مفتاح GitHub لنسخة الإنتاج (نقل النسخة)</x-slot>
            <x-slot name="description">بيتعمل مرة واحدة على السيرفر — بيخلّي نسخة elkhodary.net تقدر تسحب الكود من GitHub (قراءة بس)</x-slot>
            @if ($deployKey)
                <ol class="mt-steps">
                    <li>انسخ المفتاح العام:
                        <div class="mt-key" x-data="{ c: false }">
                            <code dir="ltr">{{ $deployKey }}</code>
                            <x-filament::button size="xs" color="gray" icon="heroicon-o-clipboard"
                                x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($deployKey) }}); c = true; setTimeout(() => c = false, 1500)">
                                <span x-text="c ? 'اتنسخ ✓' : 'انسخ'"></span>
                            </x-filament::button>
                        </div>
                    </li>
                    <li>GitHub ← <b>msalemac/elkhodary</b> ← Settings ← <b>Deploy keys</b> ← Add deploy key ← العنوان: <code>elkhodary-prod</code> ← الصق ← <b>ما تعلّمش</b> على "Allow write access" ← Add key.</li>
                    <li>الـ alias جاهز في <code>~/.ssh/config</code>: <code dir="ltr">git@{{ \Modules\System\Support\Maintenance::KEY_ALIAS }}:msalemac/elkhodary.git</code> — {{ \Modules\System\Support\Maintenance::hasAlias() ? '✅ موجود' : '⚠ مش موجود — دوس الزرار تاني' }}</li>
                    <li>خطوات الإطلاق نفسها (clone · .env · migrate) هنعملها مع بعض في جلسة الإطلاق.</li>
                </ol>
            @endif
            <x-filament::button icon="heroicon-o-key" color="{{ $deployKey ? 'gray' : 'primary' }}" wire:click="mountAction('deployKey')">
                {{ $deployKey ? 'اعرض المفتاح تاني' : 'اعمل مفتاح الإنتاج' }}
            </x-filament::button>
            <p class="mt-note">🔒 المفتاح السري بيتكتب في <code>~/.ssh</code> بصلاحية 600 وما بيظهرش في اللوحة ولا بيتبعت لأي حد. لو المفتاح موجود، الزرار بيعرضه بس ومش بيعمل غيره.</p>
        </x-filament::section>
    </div>

    <style>
        .mt-wrap{display:flex;flex-direction:column;gap:1rem;max-width:72rem;margin-inline:auto;width:100%}
        .mt-checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:.75rem}
        .mt-check{display:flex;gap:.6rem;align-items:flex-start;padding:.6rem .75rem;border-radius:.75rem;background:rgba(0,0,0,.03);font-size:.875rem}
        .dark .mt-check{background:rgba(255,255,255,.04)}
        .mt-ic{font-size:1.1rem;line-height:1.3}.mt-val{opacity:.85;word-break:break-word}.mt-hint{font-size:.78rem;color:#b45309;}.dark .mt-hint{color:#fbbf24;}.mt-hint{margin-top:.2rem;word-break:break-word}
        .mt-cmds{display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:.75rem}
        .mt-cmd{display:flex;flex-direction:column;gap:.3rem}.mt-cmd small{opacity:.7;font-size:.78rem}
        .mt-note{font-size:.82rem;opacity:.8;margin-top:.9rem}
        .mt-out{margin-top:1rem;border-radius:.75rem;padding:.75rem;border:1px solid rgba(0,0,0,.1)}.mt-out.ok{border-color:#16a34a}.mt-out.bad{border-color:#dc2626}
        .mt-out pre{white-space:pre-wrap;font-size:.75rem;max-height:22rem;overflow:auto;margin-top:.4rem;text-align:left}
        .mt-steps{list-style:decimal;padding-inline-start:1.25rem;display:grid;gap:.6rem;font-size:.875rem;margin-bottom:1rem}
        .mt-musts{display:grid;gap:.75rem}
        .mt-must{border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.7rem .85rem;display:grid;gap:.35rem;font-size:.85rem}
        .mt-must-h{display:flex;justify-content:space-between;gap:1rem}.mt-must-h span{font-size:.8rem;white-space:nowrap}
        .mt-where{opacity:.85}.mt-why{font-size:.78rem;opacity:.75}
        .mt-code{display:flex;gap:.5rem;align-items:flex-start}
        .mt-code pre{flex:1;margin:0;font-size:.72rem;padding:.5rem .65rem;border-radius:.5rem;background:rgba(0,0,0,.06);white-space:pre-wrap;word-break:break-all;text-align:left}
        .dark .mt-code pre{background:rgba(255,255,255,.06)}
        .mt-key{display:flex;gap:.5rem;align-items:center;margin-top:.35rem}
        .mt-key code{flex:1;font-size:.72rem;padding:.4rem .6rem;border-radius:.5rem;background:rgba(0,0,0,.05);word-break:break-all}
        .dark .mt-key code{background:rgba(255,255,255,.06)}
    </style>
</x-filament-panels::page>
