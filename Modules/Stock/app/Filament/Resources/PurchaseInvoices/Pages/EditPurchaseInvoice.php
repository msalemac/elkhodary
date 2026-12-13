<?php

namespace Modules\Stock\Filament\Resources\PurchaseInvoices\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use Modules\Stock\Models\PurchaseInvoice;

class EditPurchaseInvoice extends EditRecord
{
    protected static string $resource = PurchaseInvoiceResource::class;

    public function getTitle(): string
    {
        return 'فاتورة ' . $this->record->number . ' — ' . (PurchaseInvoice::STATUSES[$this->record->status] ?? '');
    }

    protected function afterSave(): void
    {
        $this->record->recalc();
    }

    protected function getHeaderActions(): array
    {
        return [
            ...array_filter([\Modules\System\Support\Help::fieldAction('stock.post')?->label('الترحيل إزاي؟')->button()->outlined()]),   // FIX-57: ⓘ
            \Filament\Actions\Action::make('post')->label('رحّل للمخزون')->icon('heroicon-o-arrow-down-tray')->color('success')
                ->visible(fn () => $this->record->isDraft())->requiresConfirmation()
                ->modalDescription('احفظ التعديلات الأول. الكميات هتتضاف للمخزون وكل سطر هيعمل دفعة بتكلفته الصافية.')
                ->action(function () {
                    PurchaseInvoiceResource::runLedger(fn () => \Modules\Stock\Support\StockLedger::postInvoice($this->record), 'اترحّلت ✓');
                    $this->redirect(PurchaseInvoiceResource::getUrl('edit', ['record' => $this->record]));
                }),
            \Filament\Actions\Action::make('unpost')->label('إلغاء الترحيل')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->visible(fn () => $this->record->status === 'posted')->requiresConfirmation()
                ->modalDescription('بيشيل الكميات والدفعات ويرجّع الفاتورة مسودة — بس لو ما اتصرفش ولا حاجة منها.')
                ->action(function () {
                    PurchaseInvoiceResource::runLedger(fn () => \Modules\Stock\Support\StockLedger::unpostInvoice($this->record), 'رجعت مسودة ✓');
                    $this->redirect(PurchaseInvoiceResource::getUrl('edit', ['record' => $this->record]));
                }),
            DeleteAction::make()->visible(fn () => $this->record->isDraft()),
        ];
    }

    protected function getFormActions(): array
    {
        return $this->record->isDraft() ? parent::getFormActions() : [];
    }
}
