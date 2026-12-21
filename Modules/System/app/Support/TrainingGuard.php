<?php

namespace Modules\System\Support;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\System\Models\Concerns\HasTrainingFlag;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * TR-1: وضع التدريب لكل الأقسام.
 * وانت في التدريب: تشوف كل حاجة · تضيف أي حاجة تشغيلية (بتتعلّم تدريب) · تعدّل/تمسح التدريب بس.
 * البيانات الحقيقية والإعدادات وشاشات الإدارة: عرض بس. والمخزون الحقيقي ما بيتلمسش (StockLedger::move).
 */
final class TrainingGuard
{
    /** الجداول اللي ليها is_training غير items/item_variants (الترتيب = ترتيب المسح: الأبناء الأول) */
    public const TABLES = [
        'reservations', 'sale_returns', 'sales', 'purchase_invoices', 'stock_movements', 'stock_batches',
        'offers', 'notify_requests', 'bookings', 'fleet_jobs', 'fleet_prices', 'fleet_vehicles', 'fleet_requests', 'fleet_companies',
        'trade_ins', 'visits', 'customer_cars', 'inquiries', 'customers', 'suppliers',
    ];

    /** جداول من غير عمود: بتتبع أبوها (جدول الابن ← [جدول الأب، عمود الربط]) */
    private const CHILDREN = [
        'purchase_invoice_lines' => ['purchase_invoices', 'purchase_invoice_id'],
        'sale_lines' => ['sales', 'sale_id'],
        'sale_return_lines' => ['sale_returns', 'sale_return_id'],
        'item_attribute_values' => ['items', 'item_id'],
        'item_inspections' => ['items', 'item_id'],
        'item_units' => ['items', 'item_id'],
        'variant_attribute_values' => ['item_variants', 'variant_id'],
    ];

    /** شاشات إدارة: في التدريب للعرض بس (الدوال اللي بتنفّذ) */
    private const ADMIN_PAGES = [
        \Modules\System\Filament\Pages\FieldPermissions::class, \Modules\System\Filament\Pages\SetupWizard::class,
        \Modules\System\Filament\Pages\Maintenance::class, \Modules\System\Filament\Pages\DemoData::class,
        \Modules\System\Filament\Pages\DevAccess::class, \Modules\System\Filament\Pages\PreLaunch::class,
        \Modules\Catalog\Filament\Pages\CoverageSizes::class,
    ];

    private const RUNS = ['callMountedAction', 'save', 'finish', 'apply', 'toggleTick', 'seedGroupAction', 'runAction'];

    public static function register(): void
    {
        Event::listen(['eloquent.saving: *', 'eloquent.deleting: *'], function (string $event, array $data) {
            if (Training::active() && ($m = $data[0] ?? null) instanceof Model && ! self::allowed($m)) {
                throw new TrainingBlocked;
            }
        });

        // كل صفحات الإعدادات (19 صفحة) من مكان واحد
        Event::listen(SavingSettings::class, function () {
            if (Training::active()) {
                throw new TrainingBlocked('الإعدادات للعرض بس في وضع التدريب 🎓 — اقفل التدريب الأول لو عايز تغيّر حاجة حقيقية.');
            }
        });

        \Livewire\on('call', function ($component, string $method, $params, $context, $returnEarly) {
            if (Training::active() && in_array($method, self::RUNS, true) && in_array($component::class, self::ADMIN_PAGES, true)) {
                self::notify(new TrainingBlocked('الشاشة دي للعرض بس في وضع التدريب 🎓.'));
                $returnEarly();
            }
        });

        // المنع بيظهر إشعار للموظف بدل صفحة خطأ
        \Livewire\on('exception', function ($component, $e, $stopPropagation) {
            if ($e instanceof TrainingBlocked) {
                self::notify($e);
                $stopPropagation();
            }
        });
    }

    public static function trainable(string $class): bool
    {
        return in_array(HasTrainingFlag::class, class_uses_recursive($class), true);
    }

    public static function allowed(Model $m): bool
    {
        if ($m instanceof Activity || $m instanceof DatabaseNotification) {
            return true;   // سجل العمليات والإشعارات
        }
        if ($m instanceof \App\Models\User) {
            return $m->getKey() === auth()->id();   // حسابي (الباسورد · 2FA)
        }
        if ($m instanceof Media) {
            return ($owner = $m->model) instanceof Model && self::allowed($owner);
        }
        if (self::trainable($m::class)) {
            return ! $m->exists || (bool) $m->getOriginal('is_training');
        }
        if ($p = self::CHILDREN[$m->getTable()] ?? null) {
            return (bool) DB::table($p[0])->where('id', $m->getAttribute($p[1]) ?? $m->getOriginal($p[1]))->value('is_training');
        }
        if ($m->getTable() === 'sale_line_batches') {
            return (bool) DB::table('sale_lines as l')->join('sales as s', 's.id', '=', 'l.sale_id')->where('l.id', $m->getAttribute('sale_line_id'))->value('s.is_training');
        }
        if ($m->getTable() === 'item_inspection_wheels') {
            return (bool) DB::table('item_inspections as n')->join('items as i', 'i.id', '=', 'n.item_id')->where('n.id', $m->getAttribute('inspection_id'))->value('i.is_training');
        }

        return false;
    }

    /** مسح كل بيانات التدريب (الحقيقي ما بيتلمسش) — بيرجّع عدد الصفوف لكل جدول */
    public static function purge(): array
    {
        $done = [];
        DB::transaction(function () use (&$done) {
            $sales = DB::table('sales')->where('is_training', true)->pluck('id');
            $lines = DB::table('sale_lines')->whereIn('sale_id', $sales)->pluck('id');
            $returns = DB::table('sale_returns')->where('is_training', true)->pluck('id');
            $done['sale_line_batches'] = DB::table('sale_line_batches')->whereIn('sale_line_id', $lines)->delete();
            $done['sale_return_lines'] = DB::table('sale_return_lines')->whereIn('sale_return_id', $returns)->delete();
            $done['sale_lines'] = DB::table('sale_lines')->whereIn('id', $lines)->delete();
            $done['purchase_invoice_lines'] = DB::table('purchase_invoice_lines')
                ->whereIn('purchase_invoice_id', DB::table('purchase_invoices')->where('is_training', true)->select('id'))->delete();
            foreach (self::TABLES as $t) {
                $done[$t] = DB::table($t)->where('is_training', true)->delete();
            }
        });
        // الأصناف بالموديل (عشان الصور تتمسح معاها)
        $done['items'] = 0;
        \Modules\Catalog\Models\Item::onlyTraining()->withTrashed()->get()->each(function ($i) use (&$done) {
            $i->forceDelete();
            $done['items']++;
        });

        return array_filter($done);
    }

    private static function notify(TrainingBlocked $e): void
    {
        Notification::make()->warning()->title('🎓 وضع التدريب')->body($e->getMessage())->persistent()->send();
    }
}
