<x-filament-panels::page>
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1.25rem">
        @forelse ($this->groups() as $group => $reports)
            <div>
                <h2 style="font-weight:800;font-size:1.1rem;margin-bottom:.6rem">{{ $group }}</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr));gap:.75rem">
                    @foreach ($reports as $r)
                        <a href="{{ $r['url'] }}" style="display:flex;gap:.75rem;align-items:flex-start;border:1px solid rgba(127,127,127,.25);border-radius:.9rem;padding:.9rem 1rem;text-decoration:none">
                            <x-filament::icon :icon="\Modules\System\Support\Nav::icon($r['icon'])" style="width:2rem;height:2rem;flex:none;color:#dc2626" />
                            <span style="min-width:0">
                                <b style="display:block;font-size:1rem">{{ $r['label'] }} @if ($r['cost'])<span title="فيه تكلفة وربح — سري">🔒</span>@endif</b>
                                <span style="opacity:.7;font-size:.85rem">{{ $r['desc'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <x-filament::section>مفيش تقارير مسموحة ليك — اطلب الصلاحية من المدير (إدارة الوصول ← الأدوار ← View:Report…).</x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
