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
        try {
            return SalesService::sell($data, $lines);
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
