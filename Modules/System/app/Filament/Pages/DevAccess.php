<?php

namespace Modules\System\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;
use Modules\System\Support\BasicAuthFile;

/**
 * 🔐 قفل نسخة التجربة (ACC-1): اسم وباسورد Basic Auth بتاع dev.elkhodary.net — للمطوّر بس
 * بيظهر بس لو .htaccess فيه AuthUserFile (على الموقع الأساسي مش هيظهر)
 */
class DevAccess extends Page
{
    protected string $view = 'system::filament.dev-access';

    protected static ?string $slug = 'dev-access';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && method_exists($u, 'isDeveloper') && $u->isDeveloper() && BasicAuthFile::path() !== null;
    }

    public function getTitle(): string
    {
        return 'قفل نسخة التجربة (dev)';
    }

    public function getSubheading(): ?string
    {
        return 'الاسم والباسورد اللي المتصفح بيطلبهم قبل ما dev يفتح. للمطوّر بس — والباسورد عمره ما بيتعرض.';
    }

    public function mount(): void
    {
        $this->form->fill(['user' => BasicAuthFile::users()[0] ?? null]);
    }

    public function form(Schema $schema): Schema
    {
        $users = BasicAuthFile::users();

        return $schema->statePath('data')->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('user')->label('الاسم الحالي')->options(array_combine($users, $users) ?: [])->native(false)->required()->selectablePlaceholder(false),
                TextInput::make('new_user')->label('الاسم الجديد (فاضي = زي ما هو)')->regex('/^[A-Za-z0-9_.\-]{3,40}$/')->maxLength(40)
                    ->validationMessages(['regex' => 'إنجليزي وأرقام بس (3–40).'])->withHelp('system.dev_access'),
                TextInput::make('password')->label('الباسورد الجديد')->password()->revealable()->required()
                    ->rule(Password::min(10)->letters()->numbers())->same('password_confirmation'),
                TextInput::make('password_confirmation')->label('الباسورد الجديد تاني')->password()->required(),
                TextInput::make('current')->label('كلمة مرور حسابك في اللوحة (للتأكيد)')->password()->required()->rule('current_password')->dehydrated(false),
            ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $new = filled($d['new_user'] ?? null) ? $d['new_user'] : $d['user'];
        try {
            BasicAuthFile::set($d['user'], $new, $d['password']);
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }
        rescue(fn () => activity('account')->causedBy(auth()->user())->withProperties(['from' => $d['user'], 'to' => $new])->log('غيّر قفل dev (Basic Auth)'), report: false);
        $this->form->fill(['user' => $new]);
        Notification::make()->success()->title('اتغيّر ✓')->body('المتصفح هيطلب الاسم والباسورد الجداد أول ما يتقفل ويتفتح تاني.')->persistent()->send();
    }
}
