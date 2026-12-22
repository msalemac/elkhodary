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
            ->disabled(fn () => ! Demo::allowed())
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

    /** FIX-78: زرار "امسح" جنب كل مجموعة — بيشيل تجريبي المجموعة دي بس */
    public function clearGroupAction(): Action
    {
        return Action::make('clearGroup')->label('امسح')->icon('heroicon-o-trash')->size('sm')->button()->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'مسح مجموعة: ' . ($arguments['name'] ?? ''))
            ->modalDescription('هيتمسح التجريبي اللي اتضاف مع المجموعة دي بس. لو مجموعة تانية معتمدة عليها (مثلًا المبيعات على فواتير الشراء) السجل ده بيفضل — امسح المعتمدة الأول.')
            ->action(function (array $arguments) {
                $result = Demo::clear((string) ($arguments['name'] ?? ''));
                self::rebuildStock();
                Notification::make()->success()->title("اتمسحت ✓ ({$result['deleted']} سجل)")
                    ->body($result['kept'] ? "⚠ فضل {$result['kept']} — فيه بيانات بتشاور عليه" : null)->send();
            });
    }

    public function isAllowed(): bool
    {
        return Demo::allowed();
    }

    private static function rebuildStock(): void
    {
        // FIX-50: أرصدة المخزون ترجع مظبوطة بعد مسح الحركات التجريبية
        if (array_key_exists('stock:rebuild', \Illuminate\Support\Facades\Artisan::all())) {
            rescue(fn () => \Illuminate\Support\Facades\Artisan::call('stock:rebuild'), report: false);
        }
    }

    public function hasDemo(): bool
    {
        return Demo::exists();
    }

    protected function getHeaderActions(): array
    {
        return [
            // FIX-78: مفتاح تشغيل/إيقاف (الصفحة للمطوّر بس) — على التطوير الإضافة مفتوحة دايمًا
            Action::make('toggle')
                ->label(fn () => Demo::allowed() ? 'إيقاف الإضافة' : 'تشغيل الإضافة')
                ->icon(fn () => Demo::allowed() ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
                ->color(fn () => Demo::allowed() ? 'gray' : 'warning')
                ->visible(fn () => app()->isProduction())
                ->requiresConfirmation()
                ->modalHeading(fn () => Demo::allowed() ? 'إيقاف البيانات التجريبية' : 'تشغيل البيانات التجريبية على الموقع الأساسي')
                ->modalDescription(fn () => Demo::allowed()
                    ? 'أزرار الإضافة هتتقفل. المسح بيفضل شغال — امسح التجريبي لو خلّصت تجربة.'
                    : 'هتقدر تضيف بيانات تجريبية على الموقع الحقيقي (هتظهر للزوار لحد ما تمسحها). اقفل المفتاح وامسح التجريبي أول ما تخلّص.')
                ->action(function () {
                    Demo::setAllowed($on = ! Demo::allowed());
                    Notification::make()->success()->title($on ? 'الإضافة اشتغلت ✓' : 'الإضافة اتقفلت ✓')->send();
                }),
            Action::make('seed')->label('إضافة بيانات تجريبية')->icon('heroicon-o-plus-circle')
                ->visible(fn () => ! Demo::exists())
                ->disabled(fn () => ! Demo::allowed())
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
                    self::rebuildStock();
                    Notification::make()->success()->title('اتمسحت ✓')->body("اتمسح {$result['deleted']} سجل" . ($result['kept'] ? " · ⚠ فضل {$result['kept']} — فيه بيانات حقيقية بتشاور عليه" : ''))->send();
                }),
        ];
    }
}
