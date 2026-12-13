<?php

namespace Modules\System\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\System\Support\Nav;
use Modules\System\Support\PreLaunch as Checks;

/** 🚀 قبل الإطلاق (PRE-1): البنود الأربعة بفحوصات حيّة وروابط للتصليح — ونسبة الإنجاز */
class PreLaunch extends Page
{
    use HasPageShield;

    protected string $view = 'system::filament.pre-launch';

    protected static ?string $slug = 'pre-launch';

    public static function getNavigationLabel(): string
    {
        return 'قبل الإطلاق';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('rocket-launch');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return '🚀 قبل الإطلاق';
    }

    public function getSubheading(): ?string
    {
        return 'البنود الأربعة اللي لازم تخلص قبل جلسة الإطلاق — كل سطر أحمر جنبه زرار يوديك للمكان اللي تصلّحه فيه.';
    }

    public function sections(): array
    {
        return Checks::all();
    }

    public function toggleTick(string $key): void
    {
        abort_unless(array_key_exists($key, Checks::MANUAL), 404);
        Checks::tick($key, ! isset(Checks::ticks()[$key]));
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([\Modules\System\Support\Help::fieldAction('system.launch')?->label('النسخ الاحتياطي')->button()->outlined()]),   // FIX-57: ⓘ
            Action::make('refresh')->label('افحص تاني')->icon('heroicon-o-arrow-path')->color('gray')->action(fn () => null),
            Action::make('copy_help')->label('انسخ قايمة الشروحات للمطوّر')->icon('heroicon-o-clipboard-document')->color('gray')
                ->modalHeading('الشروحات المكتوبة ومش مستخدمة')->modalSubmitAction(false)->modalCancelActionLabel('قفل')
                ->modalContent(function () {
                    $list = collect(Checks::help())->firstWhere('copy')['copy'] ?? '';

                    return new \Illuminate\Support\HtmlString('<p style="margin-bottom:.5rem">انسخ وابعت:</p><textarea readonly dir="ltr" style="width:100%;min-height:16rem;font-family:monospace;font-size:.8rem" onclick="this.select()">'
                        . e($list ?: '(مفيش)') . '</textarea>');
                }),
        ];
    }
}
