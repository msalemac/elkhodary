<x-filament-panels::page>
    <form wire:submit="save(true)" style="max-width:40rem;margin-inline:auto;display:flex;flex-direction:column;gap:1rem">
        {{ $this->form }}

        <div style="display:flex;gap:.75rem;flex-wrap:wrap;position:sticky;bottom:.75rem">
            <x-filament::button type="submit" size="xl" icon="heroicon-o-plus" style="flex:1">
                احفظ وضيف غيره
            </x-filament::button>
            <x-filament::button type="button" wire:click="save(false)" size="xl" color="gray">
                احفظ وافتحه
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
