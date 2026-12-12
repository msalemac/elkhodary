<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Filament\Resources\Cars\CarResource;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\Catalog\Support\Fitment\Ankusi;
use Modules\Catalog\Support\StaffAlerts;
use Throwable;

/**
 * 🔔 فحص أسبوعي: فيه إصدار جديد من بيانات ANKUSI؟ (STEP 24 — 01 §9.8 #5)
 * بيقارن بصمة الملف الجديد بآخر استيراد ← لو مختلفة: شارة على "بيانات العربيات" + جرس للمطوّرين.
 * ما بيغيّرش أي بيانات — التحديث نفسه بزرار 🔄 بعد الملخص.
 *   php artisan fitment:check-update      (بيشتغل لوحده كل أحد 4 الفجر من schedule:run)
 */
class FitmentCheckUpdateCommand extends Command
{
    protected $signature = 'fitment:check-update';

    protected $description = 'فحص لو فيه إصدار جديد من بيانات العربيات (من غير تحديث)';

    public function handle(): int
    {
        $s = app(FitmentSettings::class);
        try {
            $path = Ankusi::fetch(fresh: true);
        } catch (Throwable $e) {
            $this->warn('✘ ' . $e->getMessage());

            return self::FAILURE;
        }
        $remote = substr(sha1_file($path) ?: '', 0, 12);
        $new = $remote !== '' && $remote !== (string) $s->last_import_version;
        $notify = $new && ! $s->update_available;

        $s->update_available = $new;
        $s->remote_checked_at = now()->toDateTimeString();
        $s->save();

        if ($notify) {
            StaffAlerts::send('Update:Car', 'فيه تحديث لبيانات العربيات 🔄', 'دوس "تحديث بيانات العربيات" عشان تشوف الملخص قبل التنفيذ.',
                CarResource::getUrl('index'), 'info');
        }
        $this->info($new ? "🔄 فيه إصدار جديد ({$remote}) — آخر استيراد: " . ($s->last_import_version ?: 'مفيش') : '✔ البيانات محدّثة');

        return self::SUCCESS;
    }
}
