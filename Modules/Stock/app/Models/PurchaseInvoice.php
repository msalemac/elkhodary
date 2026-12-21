<?php

namespace Modules\Stock\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Catalog\Models\Supplier;
use Modules\Stock\Settings\FinanceSettings;
use Modules\Stock\Support\InvoiceMath;
use Modules\System\Models\Concerns\LogsChanges;

/** 🧾 فاتورة شراء (P-2) — مسودة ← مُرحّلة (P-3) ← ملغية */
class PurchaseInvoice extends Model
{
    use LogsChanges, \Modules\System\Models\Concerns\HasTrainingFlag;

    public const STATUSES = ['draft' => 'مسودة', 'posted' => 'مُرحّلة', 'cancelled' => 'ملغية'];

    public const STATUS_COLORS = ['draft' => 'warning', 'posted' => 'success', 'cancelled' => 'gray'];

    protected $fillable = ['number', 'supplier_id', 'supplier_ref', 'invoice_date', 'discount_type', 'discount_value', 'discount_pct',
        'vat_applied', 'vat_rate', 'vat_in_cost', 'subtotal', 'discount_amount', 'after_discount', 'vat_amount', 'total',
        'image', 'notes', 'status', 'posted_at', 'posted_by', 'created_by'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'posted_at' => 'datetime', 'vat_applied' => 'boolean', 'vat_in_cost' => 'boolean',
            'discount_value' => 'decimal:2', 'discount_pct' => 'decimal:6', 'vat_rate' => 'decimal:2', 'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2', 'after_discount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** إعادة الحساب من السطور (بعد كل حفظ) — المسودة بس */
    public function recalc(): void
    {
        if (! $this->isDraft()) {
            return;
        }
        $lines = $this->lines()->get();
        $r = InvoiceMath::compute($this->only(['discount_type', 'discount_value', 'vat_applied', 'vat_rate', 'vat_in_cost']),
            $lines->map(fn ($l) => ['qty' => $l->qty, 'unit_price' => $l->unit_price, 'factor' => $l->factor])->all());
        foreach ($lines->values() as $i => $l) {
            $l->forceFill($r['lines'][$i] + ['sort_order' => $i])->saveQuietly();
        }
        $this->forceFill(collect($r)->except('lines')->all())->saveQuietly();
    }

    public static function nextNumber(): string
    {
        $last = (int) static::query()->where('number', 'like', 'PI-%')->selectRaw('MAX(CAST(SUBSTRING(number, 4) AS UNSIGNED)) as n')->value('n');

        return 'PI-' . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    protected static function booted(): void
    {
        static::creating(function (PurchaseInvoice $i) {
            $i->number ??= static::nextNumber();
            $i->created_by ??= auth()->id();
            $s = rescue(fn () => app(FinanceSettings::class), null, false);
            if ($s && ! $s->vat_enabled) {
                $i->vat_applied = false;
            }
            $i->vat_rate = $i->vat_applied ? ($i->vat_rate ?: ($s->vat_rate ?? 14)) : 0;
            $i->vat_in_cost = (bool) ($s->vat_in_cost ?? false);
        });
        static::updating(function (PurchaseInvoice $i) {
            // الفاتورة المرحّلة ما بتتعدّلش (إلا الحالة نفسها من الترحيل/الإلغاء والملاحظات)
            if ($i->getOriginal('status') !== 'draft' && $i->isDirty(['supplier_id', 'discount_type', 'discount_value', 'vat_applied', 'vat_rate', 'invoice_date'])) {
                throw new \RuntimeException('الفاتورة المرحّلة ما بتتعدّلش — الغي الترحيل الأول');
            }
        });
    }
}
