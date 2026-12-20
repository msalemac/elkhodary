<?php

namespace Modules\System\Filament\Resources\Users;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use Modules\System\Filament\Resources\Users\Pages\CreateUser;
use Modules\System\Filament\Resources\Users\Pages\EditUser;
use Modules\System\Filament\Resources\Users\Pages\ListUsers;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Role;
use Modules\System\Support\Nav;

/**
 * المستخدمين.
 * الصلاحيات من Shield (ViewAny:User …) + قواعد ثابتة هنا (مش في الـ Policy،
 * لأن shield:generate بيعيد كتابة الـ Policies):
 *  - غير المطوّر: ما يشوفش حسابات المطوّرين ولا يقدر يدّي دور المطوّر.
 *  - محدش يمسح نفسه أو يوقف نفسه.
 *  - آخر مطوّر مفعّل: ما يتمسحش ولا يتوقف ولا يتشال منه الدور (وكمان محمي في الموديل).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return 'المستخدمين';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('users-three');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'مستخدم';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المستخدمين';
    }

    protected static function actorIsDeveloper(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && $actor->isDeveloper();
    }

    /** غير المطوّر ما يشوفش حسابات المطوّرين خالص */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('roles');

        if (! static::actorIsDeveloper()) {
            $query->whereDoesntHave('roles', fn (Builder $q) => $q->where('name', Roles::developer()));
        }

        return $query;
    }

    public static function canEdit($record): bool
    {
        if ($record instanceof User && $record->isDeveloper() && ! static::actorIsDeveloper()) {
            return false;
        }

        return parent::canEdit($record);
    }

    public static function canDelete($record): bool
    {
        if (! $record instanceof User) {
            return false;
        }
        if ($record->is(auth()->user())) {
            return false;                               // مش هتمسح نفسك
        }
        if ($record->isDeveloper() && (! static::actorIsDeveloper() || $record->isLastActiveDeveloper())) {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        $developer = Roles::developer();

        return $schema->components([
            Section::make('البيانات')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('الاسم')->required()->maxLength(100),
                    TextInput::make('username')->label('اسم المستخدم')
                        ->maxLength(30)
                        ->regex('/^[\p{L}\p{N}_.\-]{3,30}$/u')
                        ->unique(ignoreRecord: true)
                        ->helperText('عربي أو إنجليزي، من 3 لـ 30 حرف، من غير مسافات — للدخول بدل الإيميل (اختياري)'),
                    TextInput::make('email')->label('الإيميل')->email()->required()
                        ->maxLength(150)->unique(ignoreRecord: true),
                    Toggle::make('is_active')->label('الحساب مفعّل')->default(true)->inline(false)
                        ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false)
                        ->helperText(fn (?User $record) => $record?->is(auth()->user())
                            ? 'مش هتقدر توقف حسابك بنفسك'
                            : 'الموقوف ما يقدرش يدخل اللوحة، ولو داخل بيطلع فورًا')
                        ->rule(fn (?User $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            if ($record && ! $value && $record->isLastActiveDeveloper()) {
                                $fail('ده آخر مطوّر مفعّل — ما ينفعش يتوقف.');
                            }
                        }),
                ]),

            Section::make('الدور')
                ->schema([
                    Select::make('roles')->label('الأدوار')->withHelp('system.user.roles')
                        ->relationship(
                            'roles',
                            'name',
                            modifyQueryUsing: fn (Builder $query) => static::actorIsDeveloper()
                                ? $query
                                : $query->where('name', '!=', $developer),
                        )
                        ->getOptionLabelFromRecordUsing(fn (Role $role) => Roles::label($role->name))
                        ->multiple()
                        ->preload()
                        ->native(false)
                        ->helperText('من غير دور = ما يقدرش يدخل اللوحة · الصلاحيات نفسها من النظام ← الأدوار')
                        ->rule(fn (?User $record) => function (string $attribute, $value, \Closure $fail) use ($record, $developer) {
                            $developerId = Role::where('name', $developer)->value('id');
                            $selected = array_map('intval', (array) $value);
                            $hasDeveloper = $developerId && in_array((int) $developerId, $selected, true);

                            if ($hasDeveloper && ! static::actorIsDeveloper()) {
                                $fail('دور المطوّر بيدّيه مطوّر بس.');
                            }
                            if ($record && ! $hasDeveloper && $record->isLastActiveDeveloper()) {
                                $fail('ده آخر مطوّر مفعّل — ما ينفعش يتشال منه دور المطوّر.');
                            }
                        }),
                ]),

            Section::make('كلمة المرور')
                ->columns(2)
                ->schema([
                    TextInput::make('password')->label('كلمة المرور')
                        ->password()->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->rule(Password::min(8)->letters()->numbers())
                        ->same('password_confirmation')
                        ->dehydrated(fn (?string $state) => filled($state))
                        ->helperText(fn (string $operation) => $operation === 'edit'
                            ? 'سيبها فاضية لو مش عاوز تغيّرها'
                            : '8 حروف على الأقل، فيها حروف وأرقام'),
                    TextInput::make('password_confirmation')->label('تأكيد كلمة المرور')
                        ->password()->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable()->sortable(),
                TextColumn::make('username')->label('اسم المستخدم')->searchable()->placeholder('—'),
                TextColumn::make('email')->label('الإيميل')->searchable()->copyable(),
                TextColumn::make('roles.name')->label('الدور')->badge()
                    ->formatStateUsing(fn (?string $state) => Roles::label($state))
                    ->color(fn (?string $state) => match ($state) {
                        Roles::developer() => 'danger',
                        Roles::MANAGER => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->label('مفعّل')->boolean(),
                IconColumn::make('app_authentication_secret')->label('2FA')->boolean()->state(fn (User $r) => $r->hasTwoFactor())
                    ->trueIcon('heroicon-o-shield-check')->falseIcon('heroicon-o-minus')->trueColor('success')->falseColor('gray')
                    ->visible(fn () => \Modules\System\Settings\SecuritySettings::read()['enabled']),   // A-1
                TextColumn::make('last_login_at')->label('آخر دخول')->since()
                    ->dateTimeTooltip('Y-m-d H:i')->placeholder('ما دخلش')->sortable(),
                TextColumn::make('created_at')->label('اتعمل')->date('Y-m-d')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')->label('الدور')
                    ->relationship(
                        'roles',
                        'name',
                        fn (Builder $query) => static::actorIsDeveloper()
                            ? $query
                            : $query->where('name', '!=', Roles::developer()),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Role $role) => Roles::label($role->name)),
                TernaryFilter::make('is_active')->label('الحالة')
                    ->trueLabel('مفعّل')->falseLabel('موقوف'),
            ])
            ->recordActions([
                // الأزرار بتتخفي حسب القواعد اللي فوق (مش بس الـ Policy)
                EditAction::make()->visible(fn (User $record): bool => static::canEdit($record)),
                // A-1: الموبايل ضاع ← يلغي التحقق بخطوتين ويفعّله تاني من "حسابي" (للمطوّر بس)
                \Filament\Actions\Action::make('resetMfa')->label('إلغاء 2FA')->icon('heroicon-o-shield-exclamation')->color('warning')
                    ->visible(fn (User $record): bool => $record->hasTwoFactor() && (bool) auth()->user()?->isDeveloper())
                    ->requiresConfirmation()->modalDescription('الحساب ده هيدخل بالباسورد بس لحد ما صاحبه يفعّل التحقق تاني (ولو دوره إجباري، هيتطلب منه أول ما يدخل).')
                    ->action(function (User $record) {
                        $record->resetTwoFactor();
                        rescue(fn () => activity('account')->causedBy(auth()->user())->performedOn($record)->log('ألغى التحقق بخطوتين'), report: false);
                        \Filament\Notifications\Notification::make()->success()->title('اتلغى ✓')->send();
                    }),
                DeleteAction::make()->visible(fn (User $record): bool => static::canDelete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            // الحذف الجماعي: حسابك وآخر مطوّر (واللي مش مسموحلك تمسحه) ما بيتحددوش أصلًا
            ->checkIfRecordIsSelectableUsing(fn (User $record): bool => static::canDelete($record))
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
