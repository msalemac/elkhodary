<?php

namespace Modules\System\Filament\Pages;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\System\Support\Demo;
use Modules\System\Support\Nav;

/** البيانات التجريبية — للمطوّر بس */
class DemoData extends Page
{
    protected string $view = 'system::filament.demo-data';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    public static function getNavigationLabel(): string
    {
        return 'بيانات تجريبية';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('flask');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public function getTitle(): string
    {
        return 'البيانات التجريبية';
    }

    public function getCounts(): array
    {
        return Demo::counts();
    }

    public function hasDemo(): bool
    {
        return Demo::exists();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('seed')->label('إضافة بيانات تجريبية')->icon('heroicon-o-plus-circle')
                ->visible(fn () => ! Demo::exists())
                ->disabled(fn () => app()->isProduction())
                ->requiresConfirmation()
                ->modalDescription('هتتضاف بيانات تجريبية في كل الموديولات (ماركات، أماكن تخزين، صفحات، أصناف…). الإعدادات بتتملي بس لو فاضية.')
                ->action(function () {
                    $counts = Demo::seed();
                    Notification::make()->success()->title('اتضافت ✓')
                        ->body(collect($counts)->filter()->map(fn ($n, $t) => "{$t}: {$n}")->implode(' · '))->send();
                }),
            Action::make('clear')->label('مسح البيانات التجريبية')->icon('heroicon-o-trash')->color('danger')
                ->visible(fn () => Demo::exists())
                ->requiresConfirmation()
                ->modalDescription('هيتمسح التجريبي بس، والإعدادات ترجع لأصلها. أي حاجة ضفتها إنت ما بتتلمسش.')
                ->action(function () {
                    $result = Demo::clear();
                    Notification::make()->success()->title('اتمسحت ✓')->body("اتمسح {$result['deleted']} سجل")->send();
                }),
        ];
    }
}
