<x-filament-panels::page>
    <form wire:submit="save" dir="rtl" style="display:flex;flex-direction:column;gap:.75rem">
        @if (! \Modules\System\Support\BasicAuthFile::writable())
            <x-filament::section>⚠ ملف الباسورد مش قابل للكتابة من الموقع — غيّره من الترمينال (03 §15.2): <code>htpasswd -B ~/.htpasswds/elkhodary-dev/passwd الاسم</code></x-filament::section>
        @endif
        {{ $this->form }}
        <div><x-filament::button type="submit" color="danger">غيّر</x-filament::button></div>
    </form>
</x-filament-panels::page>
