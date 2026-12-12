<?php

namespace Modules\System\Filament\Pages;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\System\Support\Maintenance as M;
use Modules\System\Support\Nav;
use Throwable;

/**
 * 🛠 الصيانة (STEP 26b) — للمطوّر بس:
 *  ① فحص الحالة (cron · الطابور · لينك الصور · البيئة · النسخ الاحتياطي · جدار الحماية)
 *  ② أوامر الترمينال المعتادة بزراير (مسح الكاش · الشروحات والنصوص · migrate · الصلاحيات · الطابور · لينك الصور)
 *  ③ مهام في الخلفية (بيانات العربيات · بناء الواجهة)
 *  ④ مفتاح GitHub لنسخة الإنتاج (نقل النسخة)
 */
class Maintenance extends Page
{
    protected string $view = 'system::filament.maintenance';

    public ?string $output = null;

    public ?bool $outputOk = null;

    public ?string $outputTitle = null;

    public ?string $deployKey = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    public static function getNavigationLabel(): string
    {
        return 'الصيانة';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('system');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('wrench');
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public function getTitle(): string
    {
        return 'الصيانة';
    }

    public function getSubheading(): ?string
    {
        return 'حالة السيرفر + أوامر الترمينال المعتادة بزرار — من غير ترمينال.';
    }

    public function mount(): void
    {
        $this->deployKey = M::publicKey();
    }

    public function checks(): array
    {
        return M::checks();
    }

    /** زرار لكل أمر: wire:click="mountAction('run', { key: '…' })" */
    public function runAction(): Action
    {
        return Action::make('run')
            ->requiresConfirmation(fn (array $arguments) => (bool) (M::COMMANDS[$arguments['key'] ?? '']['confirm'] ?? false))
            ->modalHeading(fn (array $arguments) => M::COMMANDS[$arguments['key'] ?? '']['label'] ?? 'أمر')
            ->modalDescription(fn (array $arguments) => M::COMMANDS[$arguments['key'] ?? '']['desc'] ?? null)
            ->modalSubmitActionLabel('شغّل')
            ->action(function (array $arguments) {
                $key = (string) ($arguments['key'] ?? '');
                try {
                    [$ok, $out] = M::run($key);
                } catch (Throwable $e) {
                    [$ok, $out] = [false, $e->getMessage()];
                }
                $this->outputTitle = M::COMMANDS[$key]['label'] ?? $key;
                $this->outputOk = $ok;
                $this->output = $out;
                Notification::make()->{$ok ? 'success' : 'danger'}()->title($ok ? 'اتنفّذ ✓' : 'فيه مشكلة ✘')->body($this->outputTitle)->send();
            });
    }

    /** بيانات العربيات: نفس طلب زرار 🔄 (FIX-44) ← بيتنفّذ في الخلفية والنتيجة في الجرس */
    public function carsAction(): Action
    {
        return Action::make('cars')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => ($arguments['mode'] ?? 'plan') === 'apply' ? '🔄 تحديث بيانات العربيات' : '📋 ملخص تحديث بيانات العربيات')
            ->modalDescription('بيتنفّذ في الخلفية خلال دقيقة (من الـ cron)، والنتيجة توصلك في الجرس 🔔.')
            ->visible(fn () => class_exists(\Modules\Catalog\Settings\FitmentSettings::class))
            ->action(function (array $arguments) {
                $s = app(\Modules\Catalog\Settings\FitmentSettings::class);
                $s->import_requested = ($arguments['mode'] ?? 'plan') === 'apply' ? 'apply' : 'plan';
                $s->import_requested_at = now()->toDateTimeString();
                $s->save();
                Notification::make()->success()->title('اتسجّل الطلب ✓')->body('النتيجة في الجرس 🔔 خلال دقيقة أو اتنين')->send();
            });
    }

    /** بناء الواجهة (npm) — نفس php artisan assets:build */
    public function assetsAction(): Action
    {
        return Action::make('assets')
            ->requiresConfirmation()
            ->modalHeading('بناء الواجهة (npm)')
            ->modalDescription('بس لو اتغيّر حاجة في ملفات resources/css أو js بتاعة اللوحة. بيتنفّذ من الـ cron خلال دقيقة.')
            ->action(function () {
                Notification::make()->{$this->runSimple('assets:build') ? 'success' : 'danger'}()->title('طلب بناء الواجهة')->body('المتابعة: كارت "الواجهة" في لوحة البداية')->send();
            });
    }

    /** مفتاح GitHub لنسخة الإنتاج (للقراءة بس) */
    public function deployKeyAction(): Action
    {
        return Action::make('deployKey')
            ->requiresConfirmation()
            ->modalHeading('مفتاح GitHub لنسخة الإنتاج')
            ->modalDescription(fn () => M::publicKey()
                ? 'المفتاح موجود — هيتعرض زي ما هو (مش هيتعمل جديد).'
                : 'هيتعمل مفتاح جديد في ~/.ssh/' . M::KEY_FILE . ' (السري ما بيتعرضش أبدًا) + سطر ' . M::KEY_ALIAS . ' في ~/.ssh/config.')
            ->modalSubmitActionLabel('اعمل / اعرض المفتاح')
            ->action(function () {
                try {
                    $this->deployKey = M::generateDeployKey();
                    Notification::make()->success()->title('المفتاح جاهز ✓')->body('انسخ المفتاح العام وضيفه في GitHub (Read-only)')->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('ما اتعملش')->body($e->getMessage())->persistent()->send();
                }
            });
    }

    private function runSimple(string $command): bool
    {
        try {
            return \Illuminate\Support\Facades\Artisan::call($command) === 0;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
