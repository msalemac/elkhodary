<?php

namespace Modules\Reports\Filament\Resources\PriceModeDevices;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Reports\Filament\Resources\PriceModeDevices\Pages\ManagePriceModeDevices;
use Modules\Reports\Models\PriceModeDevice;
use Modules\System\Support\Nav;

/** 📱 أجهزة المعرض (R-4) — بتتسجّل من الإعدادات ← وضع الأسعار ← "سجّل الجهاز ده" · ألغي أي جهاز */
class PriceModeDeviceResource extends Resource
{
    protected static ?string $model = PriceModeDevice::class;

    protected static ?string $slug = 'price-mode-devices';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return 'جهاز';
    }

    public static function getPluralModelLabel(): string
    {
        return 'أجهزة المعرض';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('الجهاز')->weight('bold')->description(fn (PriceModeDevice $r) => \Illuminate\Support\Str::limit((string) $r->user_agent, 60)),
                TextColumn::make('last_seen_at')->label('آخر استخدام')->since()->placeholder('—'),
                TextColumn::make('created_at')->label('اتسجّل')->date('d/m/Y'),
                TextColumn::make('revoked_at')->label('الحالة')->badge()
                    ->state(fn (PriceModeDevice $r) => $r->revoked_at ? 'ملغي' : 'شغال')->color(fn ($state) => $state === 'شغال' ? 'success' : 'danger'),
            ])
            ->recordActions([
                Action::make('revoke')->label('إلغاء')->icon('heroicon-o-no-symbol')->color('danger')->requiresConfirmation()
                    ->visible(fn (PriceModeDevice $r) => ! $r->revoked_at)
                    ->action(fn (PriceModeDevice $r) => $r->forceFill(['revoked_at' => now()])->save()),
                DeleteAction::make()->visible(fn (PriceModeDevice $r) => (bool) $r->revoked_at),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePriceModeDevices::route('/')];
    }
}
