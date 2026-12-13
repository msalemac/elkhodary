<x-filament-panels::page>
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section compact>
            {{ $this->form }}
            @php
                $p = $this->period();
            @endphp
            <div style="margin-top:.5rem;opacity:.7;font-size:.85rem">
                📅 {{ $p->label() }} ({{ $p->days() }} يوم)
                @if ($this->data['compare'] ?? false) · مقارنة بـ {{ $p->previous()->label() }} @endif
            </div>
        </x-filament::section>

        <div wire:loading.delay.class="opacity-50">
            @include('reports::partials.body', ['data' => $this->result(), 'compare' => (bool) ($this->data['compare'] ?? false), 'period' => $p])
        </div>
    </div>
</x-filament-panels::page>
