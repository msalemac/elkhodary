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

    /** أسماء عربي للعدّادات (FIX-50) */
    public const LABELS = [
        'Brand' => 'ماركات', 'StorageLocation' => 'أماكن تخزين', 'Page' => 'صفحات', 'Item' => 'أصناف', 'ItemVariant' => 'نسخ أصناف',
        'Category' => 'أقسام', 'Customer' => 'عملاء', 'Inquiry' => 'استفسارات', 'Supplier' => 'تجار', 'Car' => 'عربيات',
        'PurchaseInvoice' => 'فواتير شراء', 'PurchaseInvoiceLine' => 'سطور فواتير', 'StockBatch' => 'دفعات', 'StockMovement' => 'حركات مخزون',
        'SalePrice' => 'أسعار بيع', 'Reservation' => 'حجوزات', 'Sale' => 'مبيعات', 'SaleLine' => 'سطور مبيعات', 'SaleReturn' => 'مرتجعات',
        'Service' => 'خدمات', 'ServiceCategory' => 'أقسام خدمات', 'TeamMember' => 'فريق العمل', 'Faq' => 'أسئلة', 'FaqCategory' => 'أقسام أسئلة',
        'InstalledJob' => 'شغل ركّبناه', 'SearchLog' => 'سجل بحث', 'wa_clicks' => 'ضغطات واتساب', 'search_logs' => 'سجل بحث',
        'help_feedback' => 'تقييم الشروحات', 'stock_movements' => 'حركات مخزون', 'stock_batches' => 'دفعات',
    ];

    public function getCounts(): array
    {
        $out = [];
        foreach (Demo::counts() as $type => $n) {
            $out[self::LABELS[$type] ?? $type] = ($out[self::LABELS[$type] ?? $type] ?? 0) + $n;
        }

        return $out;
    }

    /** المجموعات (CLOSE-2 + P + S): الاسم ← [الوصف، اتضافت؟] */
    public function getGroups(): array
    {
        return collect(Demo::groups())->map(fn ($label, $name) => ['label' => $label, 'seeded' => rescue(fn () => Demo::groupSeeded($name), false, false)])->all();
    }

    /** زرار "أضف" جنب كل مجموعة */
    public function seedGroupAction(): Action
    {
        return Action::make('seedGroup')->label('أضف')->icon('heroicon-o-plus')->size('sm')->button()
            ->disabled(fn () => app()->isProduction())
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'إضافة مجموعة: ' . ($arguments['name'] ?? ''))
            ->modalDescription('بتتضاف لوحدها حتى لو فيه تجريبي قبل كده — والمسح بيشيلها مع الباقي.')
            ->action(function (array $arguments) {
                try {
                    $n = Demo::seedGroup((string) ($arguments['name'] ?? ''));
                    Notification::make()->success()->title("اتضافت ✓ ({$n} سجل)")->send();
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('ما اتضافتش')->body($e->getMessage())->send();
                }
            });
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
                ->modalDescription('هتتضاف بيانات تجريبية في كل الموديولات (ماركات، أماكن تخزين، صفحات، أصناف…) + كل المجموعات اللي تحت. الإعدادات بتتملي بس لو فاضية.')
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
                    // FIX-50: أرصدة المخزون ترجع مظبوطة بعد مسح الحركات التجريبية
                    if (array_key_exists('stock:rebuild', \Illuminate\Support\Facades\Artisan::all())) {
                        rescue(fn () => \Illuminate\Support\Facades\Artisan::call('stock:rebuild'), report: false);
                    }
                    Notification::make()->success()->title('اتمسحت ✓')->body("اتمسح {$result['deleted']} سجل" . ($result['kept'] ? " · ⚠ فضل {$result['kept']} — فيه بيانات حقيقية بتشاور عليه" : ''))->send();
                }),
        ];
    }
}
