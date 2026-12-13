{{-- زرار "شرح الصفحة" جنب أزرار الصفحة (render hook) — Alpine من Filament، وستايل inline --}}
<div x-data="{ open: false }" style="display:inline-block">
    <button type="button" x-on:click="open = true; $dispatch('help-opened', @js($h['key'] ?? ''))"
            style="display:inline-flex;align-items:center;gap:.4rem;padding:.45rem .9rem;border-radius:.6rem;font-size:.85rem;font-weight:600;border:1px solid rgba(127,127,127,.3);background:transparent;cursor:pointer;color:inherit">
        <x-heroicon-o-light-bulb style="width:1.1rem;height:1.1rem;color:#f59e0b" />
        <span>شرح الصفحة</span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-transition.opacity x-on:keydown.escape.window="open = false"
             style="position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.55)"
             x-on:click.self="open = false">
            <div dir="rtl" class="fi-modal-window" style="width:100%;max-width:36rem;max-height:85vh;overflow:auto;border-radius:1rem;padding:1.5rem;background:var(--gray-50, #fff);color:var(--gray-950, #111);box-shadow:0 25px 50px -12px rgba(0,0,0,.4)"
                 x-bind:style="document.documentElement.classList.contains('dark') ? { background: '#18181b', color: '#f4f4f5' } : {}">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
                    <h2 style="font-size:1.15rem;font-weight:700;display:flex;align-items:center;gap:.5rem">
                        <x-heroicon-o-light-bulb style="width:1.4rem;height:1.4rem;color:#f59e0b" /> {{ $h['title'] }}
                    </h2>
                    <button type="button" x-on:click="open = false" style="background:none;border:0;cursor:pointer;font-size:1.4rem;line-height:1;color:inherit">×</button>
                </div>
                @include('system::help.modal', ['h' => $h, 'audience' => 'staff'])
            </div>
        </div>
    </template>
</div>
