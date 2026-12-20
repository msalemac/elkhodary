{{-- W-2: معالج الإعداد --}}
<x-filament-panels::page>
    <form wire:submit="finish" style="max-width:64rem;width:100%;margin-inline:auto">
        {{ $this->form }}
    </form>

    @if ($result)
        <x-filament::section style="max-width:64rem;width:100%;margin-inline:auto" icon="heroicon-o-check-circle" icon-color="success">
            <x-slot name="heading">الموقع اتولّد ✓</x-slot>
            <ul style="list-style:none;padding:0;margin:0 0 .8rem">
                @foreach ($result['log'] as [$kind, $text])
                    <li style="margin:.2rem 0;{{ $kind === 'do' ? '' : 'opacity:.6' }}">{{ $kind === 'do' ? '✚' : '·' }} {{ $text }}</li>
                @endforeach
            </ul>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                <x-filament::button tag="a" :href="url('/')" target="_blank" icon="heroicon-o-globe-alt">افتح الموقع</x-filament::button>
                @if ($result['layout'])
                    <x-filament::button tag="a" color="gray" :href="\Modules\Content\Filament\Resources\HomeLayouts\HomeLayoutResource::getUrl()" icon="heroicon-o-home">
                        {{ $result['published'] ? 'الرئيسية (اتنشرت)' : 'راجع الرئيسية المسودة وانشرها' }}
                    </x-filament::button>
                @endif
            </div>
            <p style="margin-top:.8rem;opacity:.7;font-size:.85rem">نسخة احتياطية: <code dir="ltr">{{ $result['backup'] }}</code> — للرجوع: زرار "رجوع لنسخة سابقة" فوق.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
