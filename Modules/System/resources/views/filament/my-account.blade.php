<x-filament-panels::page>
    <div dir="rtl" style="display:flex;flex-direction:column;gap:1.5rem">
        <form wire:submit="saveProfile" style="display:flex;flex-direction:column;gap:.75rem">
            {{ $this->profileForm }}
            <div><x-filament::button type="submit">احفظ البيانات</x-filament::button></div>
        </form>
        <form wire:submit="savePassword" style="display:flex;flex-direction:column;gap:.75rem">
            {{ $this->passForm }}
            <div><x-filament::button type="submit" color="danger">غيّر كلمة المرور</x-filament::button></div>
        </form>
        {{ $this->mfaForm }}
        @if (\Modules\System\Filament\Pages\DevAccess::canAccess())
            <x-filament::section>
                🔐 قفل نسخة التجربة (dev): <a href="{{ \Modules\System\Filament\Pages\DevAccess::getUrl() }}" style="text-decoration:underline">غيّر اسم وباسورد الدخول</a>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
