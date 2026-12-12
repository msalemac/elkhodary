<?php

namespace Modules\Catalog\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Models\Customer;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\NotifyRequest;

/**
 * 🧹 مسح العملاء والاستفسارات وطلبات بلّغني (STEP 21) — لما تنقل قاعدة التطوير للإنتاج، عشان تجاربك ما تبانش كعملاء حقيقيين.
 *   php artisan catalog:purge-contacts
 * ⚠ بيمسح كل اللي في الجداول التلاتة — ما تشغّلوش على الإنتاج بعد الفتح.
 */
class PurgeContactsCommand extends Command
{
    protected $signature = 'catalog:purge-contacts {--yes : من غير سؤال}';

    protected $description = 'مسح كل العملاء والاستفسارات وطلبات بلّغني (قبل الإطلاق بس)';

    public function handle(): int
    {
        $counts = [Inquiry::count(), NotifyRequest::count(), Customer::count()];
        $this->line("استفسارات: {$counts[0]} · بلّغني: {$counts[1]} · عملاء: {$counts[2]}");
        if (! array_sum($counts)) {
            $this->info('مفيش حاجة تتمسح.');

            return self::SUCCESS;
        }
        if (app()->isProduction() && ! $this->option('yes')) {
            $this->warn('⚠ ده الإنتاج — لو الموقع اتفتح خلاص، دول عملاء حقيقيين.');
        }
        if (! $this->option('yes') && ! $this->confirm('هيتمسحوا كلهم نهائيًا. تكمّل؟', false)) {
            return self::FAILURE;
        }

        Inquiry::query()->delete();
        NotifyRequest::query()->delete();
        Customer::query()->delete();
        $this->info('✔ اتمسحوا.');

        return self::SUCCESS;
    }
}
