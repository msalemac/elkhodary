{{-- 📱 الإضافة السريعة (FIX-42): عرض أوسع على الكمبيوتر · نفس الترتيب على الموبايل · أزرار الحفظ ثابتة تحت --}}
<x-filament-panels::page>
    <form wire:submit="save(true)" class="qa-form">
        {{ $this->form }}

        <div class="qa-bar">
            <x-filament::button type="submit" size="xl" icon="heroicon-o-plus" class="qa-main">
                احفظ وضيف غيره
            </x-filament::button>
            <x-filament::button type="button" wire:click="save(false)" size="xl" color="gray" icon="heroicon-o-arrow-top-right-on-square">
                احفظ وافتحه
            </x-filament::button>
        </div>
    </form>

    <style>
        .qa-form{max-width:72rem;margin-inline:auto;display:flex;flex-direction:column;gap:1rem;width:100%}
        .qa-bar{display:flex;gap:.75rem;flex-wrap:wrap;position:sticky;bottom:0;z-index:20;padding:.75rem;margin-inline:-.75rem;
            background:color-mix(in srgb,var(--gray-50,#f9fafb) 88%,transparent);backdrop-filter:blur(8px);border-top:1px solid rgba(0,0,0,.06)}
        .dark .qa-bar{background:color-mix(in srgb,var(--gray-950,#030712) 88%,transparent);border-color:rgba(255,255,255,.08)}
        .qa-bar .qa-main{flex:1}
    </style>
</x-filament-panels::page>
