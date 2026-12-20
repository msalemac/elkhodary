<?php

namespace Modules\System\Filament\Pages;

use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\System\Support\Fields;
use Modules\System\Support\Nav;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** F-1: صلاحيات الخانات — مين يشوف التاجر/التكلفة/الربح ومين يعدّل السعر (للمطوّر بس) */
class FieldPermissions extends Page
{
    protected string $view = 'system::filament.field-permissions';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u instanceof User && $u->isDeveloper();
    }

    public static function getNavigationLabel(): string
    {
        return 'صلاحيات الخانات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('eye-slash');
    }

    public static function getNavigationSort(): ?int
    {
        return 7;
    }

    public function getTitle(): string
    {
        return 'صلاحيات الخانات';
    }

    public function getSubheading(): ?string
    {
        return 'الشاشات بتتحدد من الأدوار — هنا الحاجات الحساسة جوه الشاشات. المطوّر بيشوف كله دايمًا.';
    }

    /** الأدوار (من غير المطوّر) */
    private static function roles(): array
    {
        return Role::query()->where('name', '!=', Roles::developer())->pluck('name')
            ->mapWithKeys(fn ($n) => [$n => Roles::label($n)])->all();
    }

    public function mount(): void
    {
        $state = [];
        foreach (Fields::LIST as $key => $f) {
            $state[$key] = Role::query()->whereHas('permissions', fn ($q) => $q->where('name', $f['perm']))->pluck('name')->all();
        }
        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(collect(Fields::LIST)->map(fn ($f, $key) => Section::make($f['label'])->description($f['where'])->compact()
            ->schema([CheckboxList::make($key)->hiddenLabel()->options(fn () => self::roles())->columns(['default' => 1, 'sm' => 3])->withHelp('system.fields')]))
            ->values()->all());
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $guard = config('auth.defaults.guard', 'web');
        foreach (Fields::LIST as $key => $f) {
            $perm = Permission::findOrCreate($f['perm'], $guard);
            foreach (array_keys(self::roles()) as $roleName) {
                $role = Role::findByName($roleName, $guard);
                in_array($roleName, $data[$key] ?? [], true) ? $role->givePermissionTo($perm) : $role->revokePermissionTo($perm);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        rescue(fn () => activity('system')->causedBy(auth()->user())->withProperties($data)->log('عدّل صلاحيات الخانات'), report: false);
        Notification::make()->success()->title('اتحفظ ✓')->body('بيتطبّق على طول — اللي فاتح الشاشة يعمل تحديث.')->send();
    }
}
