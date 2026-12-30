<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-136: أزرار الدخول السريع — أقسام إدخال البيانات اليومية (بتظهر لكل واحد حسب صلاحياته) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $t = fn (string $c) => ['target' => $c, 'label' => null, 'icon' => null, 'color' => null, 'visible' => true];
        $this->migrator->add('dashboard.quick_enabled', true);
        $this->migrator->add('dashboard.quick_links', [
            $t('Modules\Catalog\Filament\Resources\Items\ItemResource'),
            $t('Modules\Catalog\Filament\Resources\Inquiries\InquiryResource'),
            $t('Modules\Catalog\Filament\Resources\Customers\CustomerResource'),
            $t('Modules\Stock\Filament\Resources\Sales\SaleResource'),
            $t('Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource'),
            $t('Modules\Services\Filament\Resources\InstalledJobs\InstalledJobResource'),
            $t('Modules\Booking\Filament\Resources\Bookings\BookingResource'),
            $t('Modules\Visits\Filament\Resources\Visits\VisitResource'),
        ]);
    }
};
