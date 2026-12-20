{{-- F-1: صلاحيات الخانات --}}
<x-filament-panels::page>
    <form wire:submit="save" style="display:flex;flex-direction:column;gap:1rem;max-width:60rem;width:100%">
        {{ $this->form }}
        <div><x-filament::button type="submit" icon="heroicon-o-check">احفظ</x-filament::button></div>
    </form>
</x-filament-panels::page>
