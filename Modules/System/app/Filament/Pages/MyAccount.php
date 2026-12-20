<?php

namespace Modules\System\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * 👤 حسابي (ACC-1): أي موظف يغيّر اسمه واسم المستخدم والإيميل وكلمة المرور بنفسه
 * أي تغيير محتاج كلمة المرور الحالية · تغيير كلمة المرور بيخرّج الأجهزة التانية · بيتسجّل في سجل العمليات
 * (حسابات الموظفين التانيين: النظام ← المستخدمين — للمدير)
 */
class MyAccount extends Page
{
    protected string $view = 'system::filament.my-account';

    protected static ?string $slug = 'my-account';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $profile = [];

    public ?array $pass = [];

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public function getTitle(): string
    {
        return 'حسابي';
    }

    public function getSubheading(): ?string
    {
        return 'اسمك واسم الدخول والإيميل وكلمة المرور — أي تغيير محتاج كلمة المرور الحالية.';
    }

    public function mount(): void
    {
        $u = auth()->user();
        $this->profileForm->fill(['name' => $u->name, 'username' => $u->username, 'email' => $u->email]);
        $this->passForm->fill();
    }

    protected function getForms(): array
    {
        return ['profileForm', 'passForm', 'mfaForm'];
    }

    public function profileForm(Schema $schema): Schema
    {
        $id = auth()->id();

        return $schema->statePath('profile')->components([
            Section::make('البيانات')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('الاسم')->required()->maxLength(100),
                TextInput::make('username')->label('اسم المستخدم (للدخول)')->maxLength(30)->regex('/^[\p{L}\p{N}_.\-]{3,30}$/u')
                    ->unique('users', 'username', ignorable: auth()->user())->withHelp('system.account.username')
                    ->helperText('من 3 لـ 30 حرف من غير مسافات — تدخل بيه أو بالإيميل'),
                TextInput::make('email')->label('الإيميل')->email()->required()->maxLength(150)->unique('users', 'email', ignorable: auth()->user()),
                TextInput::make('current')->label('كلمة المرور الحالية (للتأكيد)')->password()->revealable()->required()->rule('current_password')->dehydrated(false),
            ]),
        ]);
    }

    public function passForm(Schema $schema): Schema
    {
        return $schema->statePath('pass')->components([
            Section::make('كلمة المرور')->columns(['default' => 1, 'md' => 3])->schema([
                TextInput::make('current')->label('الحالية')->password()->revealable()->required()->rule('current_password')->dehydrated(false),
                TextInput::make('password')->label('الجديدة')->password()->revealable()->required()
                    ->rule(Password::min(8)->letters()->numbers())->same('password_confirmation')->different('current')->withHelp('system.account.password')
                    ->helperText('8 حروف على الأقل، فيها حروف وأرقام'),
                TextInput::make('password_confirmation')->label('الجديدة تاني')->password()->revealable()->required(),
            ]),
        ]);
    }

    /** A-1: التحقق بخطوتين — أزرار Filament (تفعيل بالـ QR · أكواد احتياطية · إلغاء) لو الميزة شغالة من "الأمان" */
    public function mfaForm(Schema $schema): Schema
    {
        if (! \Modules\System\Settings\SecuritySettings::read()['enabled']) {
            return $schema->components([]);
        }

        return $schema->statePath('mfa')->components([
            Section::make('🔐 التحقق بخطوتين (2FA)')
                ->description('بعد الباسورد بيتطلب كود من تطبيق على موبايلك (Google Authenticator أو Microsoft Authenticator). لو الموبايل ضاع: استخدم كود من الأكواد الاحتياطية، أو المطوّر يلغيه من المستخدمين.')
                ->schema(collect(\Filament\Facades\Filament::getMultiFactorAuthenticationProviders())
                    ->map(fn ($p) => \Filament\Schemas\Components\Group::make($p->getManagementSchemaComponents())->statePath($p->getId()))->values()->all()),
        ]);
    }

    public function saveProfile(): void
    {
        $data = $this->profileForm->getState();
        $u = auth()->user();
        $before = $u->only(['name', 'username', 'email']);
        $u->forceFill(['name' => $data['name'], 'username' => filled($data['username']) ? $data['username'] : null, 'email' => $data['email']])->save();
        rescue(fn () => activity('account')->causedBy($u)->performedOn($u)->withProperties(['old' => $before, 'new' => $u->only(['name', 'username', 'email'])])->log('عدّل بيانات حسابه'), report: false);
        $this->profileForm->fill(['name' => $u->name, 'username' => $u->username, 'email' => $u->email]);
        Notification::make()->success()->title('اتحفظ ✓')->send();
    }

    public function savePassword(): void
    {
        $data = $this->passForm->getState();
        $u = auth()->user();
        $u->forceFill(['password' => Hash::make($data['password'])])->save();
        // باقي الأجهزة تخرج، والجهاز ده يفضل داخل
        rescue(fn () => Auth::logoutOtherDevices($data['password']), report: false);
        session()->put('password_hash_' . Auth::getDefaultDriver(), $u->getAuthPassword());
        rescue(fn () => activity('account')->causedBy($u)->performedOn($u)->log('غيّر كلمة المرور'), report: false);
        $this->passForm->fill();
        Notification::make()->success()->title('اتغيّرت كلمة المرور ✓')->body('أي جهاز تاني كان داخل بحسابك خرج.')->send();
    }
}
