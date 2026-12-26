<?php

namespace Modules\Stock\Filament\Resources\Sales\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Inquiry;
use Modules\Stock\Filament\Resources\Sales\SaleResource;
use Modules\Stock\Models\Reservation;
use Modules\Stock\Support\SalesService;

/** بيعة جديدة — ?inquiry=ID (من الكانبان) · ?reservation=ID (من الحجز) · ?variant=ID (من بطاقة الصنف) */
class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected static bool $canCreateAnother = false;

    protected function fillForm(): void
    {
        $data = ['sale_date' => now(), 'payment_method' => 'cash', 'discount_amount' => 0, 'lines' => [['qty' => 1]]];
        if ($inq = Inquiry::find(request()->integer('inquiry'))) {
            $data['inquiry_id'] = $inq->id;
            $data['customer_id'] = $inq->customer_id;
            if ($inq->item_id && ($vid = DB::table('item_variants')->where('item_id', $inq->item_id)->whereNull('deleted_at')->orderByDesc('is_default')->value('id'))) {
                $data['lines'] = [['variant_id' => $vid, 'qty' => 1, 'unit_price' => DB::table('item_variants')->where('id', $vid)->value('sale_price')]];
            }
        }
        if (($r = Reservation::find(request()->integer('reservation'))) && $r->isActive()) {
            $data['reservation_id'] = $r->id;
            $data['customer_id'] = $r->customer_id;
            $data['inquiry_id'] = $r->inquiry_id;
            $data['lines'] = [['variant_id' => $r->variant_id, 'qty' => (float) $r->qty, 'unit_price' => DB::table('item_variants')->where('id', $r->variant_id)->value('sale_price')]];
        }
        if ($vid = request()->integer('variant')) {
            $data['lines'] = [['variant_id' => $vid, 'qty' => 1, 'unit_price' => DB::table('item_variants')->where('id', $vid)->value('sale_price')]];
        }
        $this->form->fill($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $lines = self::enforcePrices(array_values((array) ($data['lines'] ?? [])));
        // F-84: أقل من أقصى خصم مسموح ← الموظف ممنوع · اللي معاه الصلاحية لازم يأكّد (وبيتسجّل)
        if ($c = \Modules\Catalog\Support\PriceFloor::check($lines, (float) ($data['discount_amount'] ?? 0))) {
            $money = fn ($v) => \Modules\Stock\Support\InvoiceMath::money($v);
            if (! \Modules\System\Support\Fields::can('below_min')) {
                Notification::make()->danger()->title('السعر أقل من المسموح')
                    ->body('أقل إجمالي للبيعة دي ' . $money($c['floor']) . ' — قلّل الخصم، أو خلي المدير يكمّلها.')->persistent()->send();

                throw new Halt;
            }
            if (empty($data['confirm_below_min'])) {
                Notification::make()->warning()->title('أكّد البيع بأقل من الحد')
                    ->body('علّم "موافق على البيع بأقل من الحد المسموح" تحت الحساب وبعدين احفظ.')->persistent()->send();

                throw new Halt;
            }
            $below = $c;
        }
        try {
            $sale = SalesService::sell($data, $lines);
            if (isset($below)) {
                rescue(fn () => activity('stock')->performedOn($sale)->causedBy(auth()->user())
                    ->withProperties(['floor' => $below['floor'], 'total' => $below['actual']])->log('بيع بأقل من الحد المسموح (بتأكيد)'), report: false);
            }

            return $sale;
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title('البيعة ما اتسجّلتش')->body($e->getMessage())->persistent()->send();

            throw new Halt;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'البيعة اتسجّلت ✓ — اتصرفت من المخزون';
    }

    protected function getRedirectUrl(): string
    {
        return SaleResource::getUrl('view', ['record' => $this->record]);
    }

    /** F-1: من غير صلاحية تعديل السعر ← سعر الصنف (أو الوحدة) حتى لو اتبعت سعر تاني */
    public static function enforcePrices(array $lines): array
    {
        if (\Modules\System\Support\Fields::can('price_edit')) {
            return $lines;
        }
        foreach ($lines as &$l) {
            $base = (float) \Illuminate\Support\Facades\DB::table('item_variants')->where('id', $l['variant_id'] ?? 0)->value('sale_price');
            $unit = ($l['item_unit_id'] ?? null) ? \Illuminate\Support\Facades\DB::table('item_units')->where('id', $l['item_unit_id'])->value('sale_price') : null;
            $l['unit_price'] = $unit ?: round($base * \Modules\Stock\Support\VariantPicker::factor(($l['item_unit_id'] ?? null) ? (int) $l['item_unit_id'] : null), 2);
        }
        unset($l);

        return $lines;
    }
}
