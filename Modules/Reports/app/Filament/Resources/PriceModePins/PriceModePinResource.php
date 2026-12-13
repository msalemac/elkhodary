<?php

namespace Modules\Reports\Filament\Resources\PriceModePins;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Modules\Reports\Filament\Resources\PriceModePins\Pages\ManagePriceModePins;
use Modules\Reports\Models\PriceModePin;
use Modules\Reports\PriceMode\PriceMode;
use Modules\System\Support\Nav;

/** 🔑 رموز وضع الأسعار (R-4) — المدير يعمل/يغيّر/يقفل · الرمز مش بيتعرض تاني أبدًا */
class PriceModePinResource extends Resource
{
    protected static ?string $model = PriceModePin::class;

    protected static ?string $slug = 'price-mode-pins';

    public static function getNavigationLabel(): string
    {
        return 'رموز وضع الأسعار';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('settings');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('key');
    }

    public static function getNavigationSort(): ?int
    {
        return 9;
    }

    public static function getModelLabel(): string
    {
        return 'رمز';
    }

    public static function getPluralModelLabel(): string
    {
        return 'رموز وضع الأسعار';
    }

    /** خانتين الرمز + التأكيد + الفحوصات */
    public static function pinFields(): array
    {
        return [
            TextInput::make('pin')->label('الرمز (4 لـ 8 أرقام)')->password()->revealable()->required()->regex('/^\d{4,8}$/')
                ->validationMessages(['regex' => 'الرمز أرقام بس، من 4 لـ 8.'])->withHelp('pm.pin'),
            TextInput::make('pin_confirmation')->label('اكتب الرمز تاني')->password()->required()->same('pin'),
        ];
    }

    public static function checkPin(string $pin, ?int $userId): void
    {
        $err = PriceMode::weak($pin) ? 'الرمز سهل التخمين (1111 / 1234 …) — اختار غيره.'
            : (PriceMode::pinTaken($pin, $userId) ? 'الرمز ده مستخدم عند موظف تاني — كل موظف ليه رمز مختلف.' : null);
        if ($err) {
            Notification::make()->danger()->title($err)->send();

            throw new \Filament\Support\Exceptions\Halt();
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')->label('الموظف')->required()->searchable()->native(false)->unique(ignoreRecord: true)
                ->options(fn () => \App\Models\User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
            ...self::pinFields(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('last_used_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('الموظف')->weight('bold')->searchable(),
                ToggleColumn::make('is_active')->label('فعّال'),
                TextColumn::make('last_used_at')->label('آخر دخول')->since()->placeholder('لسه'),
                TextColumn::make('updated_at')->label('آخر تغيير للرمز')->date('d/m/Y'),
                TextColumn::make('setBy.name')->label('عمله')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('change')->label('غيّر الرمز')->icon('heroicon-o-key')->schema(self::pinFields())
                    ->action(function (PriceModePin $record, array $data) {
                        self::checkPin($data['pin'], $record->user_id);
                        $record->forceFill(['pin_hash' => Hash::make($data['pin']), 'set_by' => auth()->id()])->save();
                        rescue(fn () => activity('price_mode')->causedBy(auth()->user())->performedOn($record)->log('تغيير رمز وضع الأسعار: ' . $record->user?->name), report: false);
                        Notification::make()->success()->title('اتغيّر الرمز ✓')->send();
                    }),
                ActionGroup::make([DeleteAction::make()])->tooltip('المزيد')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePriceModePins::route('/')];
    }
}
